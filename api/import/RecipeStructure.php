<?php

declare(strict_types=1);

final class RecipeStructure
{
    public static function snapshot(string $type, int $id, bool $lock): array
    {
        $suffix = $lock ? ' FOR UPDATE' : '';
        if ($type === 'base') {
            return [Database::all('SELECT * FROM base_recipe_ingredients WHERE base_recipe_id=? ORDER BY id'.$suffix, [$id]), []];
        }
        return [Database::all('SELECT * FROM ficha_ingredients WHERE ficha_id=? ORDER BY id'.$suffix, [$id]),
            Database::all('SELECT * FROM ficha_base_recipes WHERE ficha_id=? ORDER BY id'.$suffix, [$id])];
    }

    private static function number(mixed $value, float $min, float $max, int $scale): float
    {
        if (!is_int($value) && !is_float($value) && !is_string($value)) throw new DomainException('Valor numérico no válido.', 422);
        if (!preg_match('/\A\d{1,9}(?:\.\d{1,'.$scale.'})?\z/', (string)$value) || (float)$value < $min || (float)$value > $max) {
            throw new DomainException('Cantidad, rendimiento o merma fuera de rango.', 422);
        }
        return (float)$value;
    }

    private static function unit(string $value): array
    {
        $key = RecipeNameMatch::key($value);
        return match ($key) {
            'kg','kg.' => ['kg',1], 'g','gr','gr.' => ['kg',0.001],
            'l','l.','lt','lt.','litro','litros' => ['l',1], 'ml','ml.' => ['l',0.001],
            'ud','ud.','uds','unidad','unidades' => ['ud',1],
            '' => throw new DomainException('Falta la unidad de catálogo o de la línea.', 422),
            default => [$key,1],
        };
    }

    private static function walkBase(int $id, int $client, string $suffix, array &$visiting, array &$visited, array &$products): void
    {
        if (isset($visiting[$id])) {
            $chain = array_keys($visiting);
            $start = array_search($id, $chain, true);
            $cycle = [...array_slice($chain, $start), $id];
            $labels = [];
            foreach (array_unique($cycle) as $baseId) {
                $base = Database::get('SELECT name FROM base_recipes WHERE id=? AND client_id=? AND is_active=1'.$suffix, [$baseId,$client]);
                $labels[$baseId] = !empty($base['name']) ? $base['name'].' (#'.$baseId.')' : '#'.$baseId;
            }
            throw new DomainException('Dependencia circular de subrecetas: '.implode(' → ', array_map(static fn(int $baseId): string => $labels[$baseId], $cycle)).'. Revisa los vínculos de esa cadena. Si el ciclo ya estaba en el escandallo, corrígelo en la receta base donde se cierra.', 422);
        }
        if (isset($visited[$id])) return;
        if (count($visited) + count($visiting) >= 500 || count($visiting) >= 64) throw new DomainException('La cadena de subrecetas supera el límite de revisión.', 422);
        if (!Database::get('SELECT id FROM base_recipes WHERE id=? AND client_id=? AND is_active=1'.$suffix, [$id,$client])) throw new DomainException('Una subreceta no está disponible.', 422);
        $visiting[$id] = true;
        foreach (Database::all('SELECT product_id,sub_recipe_id FROM base_recipe_ingredients WHERE base_recipe_id=? ORDER BY id'.$suffix, [$id]) as $line) {
            if ($line['sub_recipe_id']) self::walkBase((int)$line['sub_recipe_id'],$client,$suffix,$visiting,$visited,$products);
            if ($line['product_id']) $products[(int)$line['product_id']] = true;
        }
        unset($visiting[$id]);
        $visited[$id] = true;
    }

    public static function plan(string $type, int $client, array $row, array $snapshot, array $request, bool $lock): array
    {
        $id = (int)$row['id'];
        [$original, $links] = $snapshot;
        $suffix = $lock ? ' FOR UPDATE' : '';
        $lines = [];
        foreach ($original as $line) $lines[(int)$line['id']] = $line;
        $edits = $request['lines'] ?? [];
        if (!is_array($edits) || !array_is_list($edits) || count($edits) > 100) throw new DomainException('Lista de cambios no válida.', 422);
        $seen = [];
        $warnings = [];
        $stored = $lines;
        $next = -1;
        $submittedRefs = [];
        foreach ($edits as $edit) {
            if (!is_array($edit)) throw new DomainException('Línea no válida.', 422);
            $lineId = filter_var($edit['id'] ?? 0, FILTER_VALIDATE_INT);
            $op = $edit['op'] ?? null;
            if (!in_array($op, ['add','change','remove'], true) || ($op !== 'add' && ($lineId < 1 || !isset($lines[$lineId]) || isset($seen[$lineId])))) {
                throw new DomainException('La línea seleccionada no es válida.', 422);
            }
            if ($op === 'remove') { $seen[$lineId] = true; unset($lines[$lineId]); continue; }
            $product = filter_var($edit['product_id'] ?? 0, FILTER_VALIDATE_INT);
            $sub = filter_var($edit['sub_recipe_id'] ?? 0, FILTER_VALIDATE_INT);
            if ($product === false || $sub === false || $product < 0 || $sub < 0 || ($product > 0 && $sub > 0)) throw new DomainException('Selecciona solo un producto o una subreceta.', 422);
            if (!$product && !$sub) {
                $warnings[] = 'Se omitió una línea sin vincular (orden '.(int)($edit['sort_order'] ?? 0).').';
                continue;
            }
            $refKey = $product ? 'p:'.$product : 's:'.$sub;
            if (isset($submittedRefs[$refKey])) throw new DomainException('La propuesta repite el mismo producto o subreceta. Revisa las líneas antes de continuar.', 422);
            $submittedRefs[$refKey] = true;
            $same = array_keys(array_filter($stored, static fn(array $line): bool =>
                (int)$line['product_id'] === $product && (int)$line['sub_recipe_id'] === $sub));
            if ($op === 'add' && $same) {
                if (count($same) !== 1 || isset($seen[$same[0]])) throw new DomainException('Hay varias líneas posibles o la línea ya está seleccionada. Elige la línea exacta que quieres sustituir.', 422);
                $lineId = $same[0];
                $op = 'change';
            } elseif ($op === 'change' && !in_array($lineId,$same,true) && $same) {
                throw new DomainException('Ese producto o subreceta ya está en otra línea. Selecciona esa línea para no duplicarlo.', 422);
            }
            if ($op === 'add') $lineId = $next--;
            $seen[$lineId] = true;
            if ($sub && $type === 'base' && $sub === $id) throw new DomainException('Una receta no puede ser su propia subreceta.', 422);
            $unit = $edit['unit'] ?? null;
            if (!is_string($unit) || mb_strlen($unit, 'UTF-8') > 20) throw new DomainException('Unidad no válida.', 422);
            self::unit($unit);
            $order = filter_var($op === 'change' ? ($stored[$lineId]['sort_order'] ?? 0) : ($edit['sort_order'] ?? 0), FILTER_VALIDATE_INT);
            if ($order === false || $order < 0 || $order > 1000000) throw new DomainException('Orden no válido.', 422);
            $lines[$lineId] = ['id'=>$lineId,'product_id'=>$product ?: null,'sub_recipe_id'=>$sub ?: null,
                'quantity'=>self::number($edit['quantity'] ?? null,0.0001,999999.9999,4),'unit'=>trim($unit),
                'waste_percent'=>self::number($edit['waste_percent'] ?? 0,0,99.99,2),'sort_order'=>$order];
        }
        $portions = isset($request['portions']) ? filter_var($request['portions'], FILTER_VALIDATE_INT) : (int)$row['portions'];
        if (!$portions || $portions < 1 || $portions > 999999) throw new DomainException('Porciones no válidas.', 422);
        $yield = $type === 'base' ? (float)$row['net_quantity'] : 0;
        if (array_key_exists('yield', $request)) {
            if ($type !== 'base') throw new DomainException('La ficha no tiene rendimiento neto estructurado.', 422);
            $yield = self::number($request['yield'],0.0001,999999.9999,4);
        }
        $blocked = [];
        $deferred = [];
        $linkEdits = $request['links'] ?? [];
        if (!is_array($linkEdits) || !array_is_list($linkEdits) || count($linkEdits) > 100 || ($type !== 'ficha' && $linkEdits)) throw new DomainException('Vínculos no válidos.', 422);
        $pivot = [];
        foreach ($links as $entry) $pivot[(int)$entry['id']] = $entry;
        $removedLinks = []; $addedLinks = [];
        foreach ($linkEdits as $edit) {
            if (!is_array($edit)) throw new DomainException('Vínculo no válido.', 422);
            $target = filter_var($edit['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
            if (!$target) throw new DomainException('Selecciona una base o un vínculo válido.', 422);
            if (($edit['op'] ?? '') === 'remove' && isset($pivot[$target])) { unset($pivot[$target]); $removedLinks[] = $target; }
            elseif (($edit['op'] ?? '') === 'add' && !in_array($target,array_map('intval',array_column($pivot,'base_recipe_id')),true)) {
                $pivot[-1-count($addedLinks)] = ['base_recipe_id'=>$target]; $addedLinks[] = $target;
            } else throw new DomainException('El vínculo no es válido o está repetido.', 422);
        }

        if ($type === 'base') {
            if (!empty($row['product_id']) || !empty($row['is_converted_to_product'])) $deferred[] = 'Hay un producto derivado; no se recalcula automáticamente.';
            foreach (['SELECT id FROM base_recipe_ingredients WHERE sub_recipe_id=? LIMIT 1', 'SELECT id FROM ficha_ingredients WHERE sub_recipe_id=? LIMIT 1', 'SELECT id FROM ficha_base_recipes WHERE base_recipe_id=? LIMIT 1'] as $sql) {
                if (Database::get($sql.$suffix, [$id])) { $deferred[] = 'Hay recetas o fichas dependientes; no se recalcula la cascada.'; break; }
            }
        }
        $total = $type === 'ficha' ? (float)$row['non_food_cost'] : 0.0;
        if ($type === 'base' && (float)$row['non_food_cost'] !== 0.0) $deferred[] = 'Se conserva el coste no alimentario de la cabecera.';
        $quotes = [];
        $allergens = [];
        $nestedProducts = []; $visited = []; $visiting = $type === 'base' ? [$id=>true] : [];
        foreach ($pivot as $entry) {
            $linked = (int)$entry['base_recipe_id'];
            self::walkBase($linked,$client,$suffix,$visiting,$visited,$nestedProducts);
            $ref = Database::get('SELECT net_cost_per_unit FROM base_recipes WHERE id=? AND client_id=? AND is_active=1'.$suffix, [$linked,$client]);
            if (!$ref || $ref['net_cost_per_unit'] === null || (float)$ref['net_cost_per_unit'] < 0) throw new DomainException('La base vinculada no tiene coste verificable.', 422);
            // The base-edit cascade already values an explicit pivot at one net unit.
            $total += round((float)$ref['net_cost_per_unit'],4);
        }
        $calculatedYield = 0.0;
        foreach ($lines as $lineId => $line) {
            $product = (int)$line['product_id']; $sub = (int)$line['sub_recipe_id'];
            if (($product > 0) === ($sub > 0)) {
                if ($product || $sub) throw new DomainException('Una línea guardada tiene referencias incompatibles.',422);
                $total += (float)($line[$type === 'base' ? 'cost' : 'line_cost'] ?? 0);
                $warnings[] = 'Se conserva una línea existente sin vincular (#'.$lineId.').';
                continue;
            }
            if ($product) {
                $ref = Database::get('SELECT id,unit,real_unit_cost AS rate,family_id FROM products WHERE id=? AND (client_id=? OR client_id IS NULL) AND is_active=1'.$suffix, [$product,$client]);
                if ($ref) foreach (Database::all('SELECT allergen_id,contains,traces,may_contain FROM product_allergens WHERE product_id=? ORDER BY allergen_id'.$suffix, [$product]) as $allergen) {
                    $allergens[$product][] = $allergen;
                }
            } else {
                $ref = Database::get('SELECT id,net_unit AS unit,net_cost_per_unit AS rate FROM base_recipes WHERE id=? AND client_id=? AND is_active=1'.$suffix, [$sub,$client]);
                if ($ref) self::walkBase($sub,$client,$suffix,$visiting,$visited,$nestedProducts);
            }
            if (!$ref) {
                $warnings[] = 'Referencia no disponible en el catálogo autorizado (orden '.(int)$line['sort_order'].'). No se aplicó el cambio de esa línea.';
                unset($seen[$lineId]);
                if (isset($stored[$lineId])) {
                    $lines[$lineId] = $stored[$lineId];
                    $total += (float)($stored[$lineId][$type === 'base' ? 'cost' : 'line_cost'] ?? 0);
                    if ($type === 'base') $deferred[] = 'Hay una línea existente sin referencia disponible para valorar el rendimiento.';
                } else unset($lines[$lineId]);
                continue;
            }
            [$dim,$factor] = self::unit((string)$line['unit']);
            $catalogUnit = trim((string)($ref['unit'] ?? ''));
            [$refDim,$refFactor] = $catalogUnit === '' ? [null,1] : self::unit($catalogUnit);
            $waste = self::number($line['waste_percent'] ?? 0,0,99.99,2);
            $qty = self::number($line['quantity'],0.0001,999999.9999,4);
            if ($type === 'base' && !in_array((int)($ref['family_id'] ?? 0), [38,39,40,41], true)) {
                $yieldUnit = trim((string)($row['net_unit'] ?? ''));
                [$yieldDim,$yieldFactor] = $yieldUnit === '' ? [null,1] : self::unit($yieldUnit);
                if ($dim !== $yieldDim || $factor !== $yieldFactor) $deferred[] = 'Hay unidades distintas de la del rendimiento; se conservan las unidades de las líneas.';
                else $calculatedYield += $qty * $factor / $yieldFactor * (1 - $waste / 100);
            }
            $oldCost = $line[$type === 'base' ? 'cost' : 'line_cost'] ?? null;
            if (!isset($seen[$lineId])) { $total += (float)$oldCost; continue; }
            $rate = null; $cost = null;
            if ($ref['rate'] !== null && (float)$ref['rate'] >= 0 && $dim === $refDim) {
                $rate = round((float)$ref['rate'] * $factor/$refFactor,4);
                $cost = round($qty / (1 - $waste / 100) * $rate,4);
                if ($rate > 999999.9999 || $cost > 999999.9999) throw new DomainException('El coste de línea no cabe en el esquema actual.', 422);
            } else {
                $warnings[] = 'Línea de orden '.(int)$line['sort_order'].' guardada sin coste: falta un precio aplicable a la unidad elegida.';
            }
            $quotes[$lineId] = ['rate'=>$rate,'cost'=>$cost]; $total += (float)$cost;
        }
        foreach (array_keys($nestedProducts) as $product) {
            if (!Database::get('SELECT id FROM products WHERE id=? AND (client_id=? OR client_id IS NULL) AND is_active=1'.$suffix, [$product,$client])) { $warnings[] = 'Una subreceta contiene un producto no disponible; no se modificó esa subreceta.'; continue; }
            if (!isset($allergens[$product])) $allergens[$product] = Database::all('SELECT allergen_id,contains,traces,may_contain FROM product_allergens WHERE product_id=? ORDER BY allergen_id'.$suffix, [$product]);
        }
        if ($type === 'base' && $total > 0 && $yield <= 0) $deferred[] = 'Falta un rendimiento neto positivo para recalcular.';
        if ($type === 'base' && $total > 0 && $yield > 0) {
            $recipeWaste = self::number($row['waste_percent'] ?? $row['weighted_waste'] ?? 0,0,99.99,2);
            $calculatedYield *= 1 - $recipeWaste / 100;
            if ($calculatedYield <= 0 || abs($yield-$calculatedYield) >= 0.00005 || round($total/$yield,4) !== round($total/$calculatedYield,4)) {
                $deferred[] = 'El rendimiento guardado y el calculado no coinciden; no se recalcula el coste unitario.';
            }
        }
        if ($type === 'ficha' && ($pivot || $linkEdits)) $blocked[] = 'El guardado manual omite el pivote, pero la cascada lo valora. La vista previa usa la cascada; la escritura queda bloqueada mientras las dos rutas discrepen.';
        $preserveBaseCosts = $type === 'base' && (bool)($deferred || $warnings || array_filter($lines, static fn(array $line): bool => array_key_exists('cost',$line) && $line['cost'] === null));
        if ($preserveBaseCosts) {
            array_push($warnings, ...array_unique($deferred));
            $warnings[] = 'Se guardarán las líneas válidas. Los costes globales conservan su valor anterior: el recálculo queda pendiente.';
        }
        $cpp = round($total / $portions,4);
        if (!$preserveBaseCosts && $total > 999999.9999) throw new DomainException('El coste total no cabe en el esquema actual.', 422);
        // Use the active individual edit's monetary margin; the bulk operation is not called here.
        $ratio = (float)($row['ratio_cost_income'] ?? 0);
        $preservePricing = $type === 'ficha' && ($warnings || array_filter($lines, static fn(array $line): bool => array_key_exists('line_cost', $line) && $line['line_cost'] === null));
        $pvp = $ratio > 0 ? round($cpp / ($ratio / 100),2) : 0.0;
        $withVat = round($pvp * (1 + (float)($row['vat_rate'] ?? 10)/100),2);
        $margin = round($pvp - $cpp,2);
        if ($preservePricing) $warnings[] = 'Se conservan el PVP y el margen anteriores: la valoración del escandallo está incompleta.';
        if ($type === 'ficha' && max(abs($pvp),abs($withVat),abs($margin)) > 99999999.99) throw new DomainException('El precio calculado no cabe en el esquema actual.', 422);
        if ($blocked && $lock) throw new DomainException(implode(' ', array_unique($blocked)), 422);
        return ['before'=>['total'=>(float)$row['total_cost'],'portion'=>(float)$row['cost_per_portion']],
            'after'=>$preserveBaseCosts ? ['total'=>(float)$row['total_cost'],'portion'=>(float)$row['cost_per_portion']] : ['total'=>round($total,4),'portion'=>$cpp],'preserve_base_costs'=>$preserveBaseCosts,'pvp'=>$pvp,'with_vat'=>$withVat,'margin'=>$margin,'preserve_pricing'=>$preservePricing,'blocked'=>array_values(array_unique($blocked)),
            'warnings'=>array_values(array_unique($warnings)),'added_links'=>$addedLinks,'removed_links'=>$removedLinks,'pivot'=>$pivot,'allergens'=>$allergens,'unit_cost'=>$type === 'base' && $yield > 0 ? round($total/$yield,4) : 0,'portions'=>$portions,'yield'=>$yield,'lines'=>$lines,'quotes'=>$quotes,'touched'=>array_keys($seen)];
    }

    public static function write(string $type, int $id, int $client, array $plan): void
    {
        $base = $type === 'base';
        [$table,$parent,$rate,$cost] = $base ? ['base_recipe_ingredients','base_recipe_id','unit_price','cost'] : ['ficha_ingredients','ficha_id','unit_cost','line_cost'];
        foreach ($plan['touched'] as $lineId) {
            if (!isset($plan['lines'][$lineId])) {
                Database::run("DELETE FROM $table WHERE id=? AND $parent=?", [$lineId,$id]); continue;
            }
            $line = $plan['lines'][$lineId]; $quote = $plan['quotes'][$lineId];
            $params = [$line['product_id'],$line['sub_recipe_id'],$line['quantity'],$line['unit'],$line['waste_percent'],$line['sort_order'],$quote['rate'],$quote['cost']];
            if ($lineId > 0) Database::run("UPDATE $table SET product_id=?,sub_recipe_id=?,quantity=?,unit=?,waste_percent=?,sort_order=?,$rate=?,$cost=? WHERE id=? AND $parent=?", [...$params,$lineId,$id]);
            else Database::run("INSERT INTO $table (product_id,sub_recipe_id,quantity,unit,waste_percent,sort_order,$rate,$cost,$parent) VALUES (?,?,?,?,?,?,?,?,?)", [...$params,$id]);
        }
        if (!$base) {
            foreach ($plan['removed_links'] as $link) Database::run('DELETE FROM ficha_base_recipes WHERE id=? AND ficha_id=?',[$link,$id]);
            $order = max([0,...array_map('intval',array_column($plan['pivot'],'sort_order'))]);
            foreach ($plan['added_links'] as $link) Database::run('INSERT INTO ficha_base_recipes (ficha_id,base_recipe_id,sort_order) VALUES (?,?,?)',[$id,$link,++$order]);
        }
        if ($base && $plan['preserve_base_costs']) Database::run('UPDATE base_recipes SET portions=?,net_quantity=?,updated_at=NOW() WHERE id=? AND client_id=?', [$plan['portions'],$plan['yield'] ?: null,$id,$client]);
        elseif ($base) Database::run('UPDATE base_recipes SET portions=?,net_quantity=?,total_cost=?,cost_per_portion=?,net_cost_per_unit=?,updated_at=NOW() WHERE id=? AND client_id=?', [$plan['portions'],$plan['yield'] ?: null,$plan['after']['total'],$plan['after']['portion'],$plan['unit_cost'],$id,$client]);
        elseif ($plan['preserve_pricing']) Database::run('UPDATE fichas_tecnicas SET portions=?,total_cost=?,cost_per_portion=?,updated_at=NOW() WHERE id=? AND client_id=?', [$plan['portions'],$plan['after']['total'],$plan['after']['portion'],$id,$client]);
        else Database::run('UPDATE fichas_tecnicas SET portions=?,total_cost=?,cost_per_portion=?,pvp=?,pvp_with_vat=?,gross_margin=?,updated_at=NOW() WHERE id=? AND client_id=?', [$plan['portions'],$plan['after']['total'],$plan['after']['portion'],$plan['pvp'],$plan['with_vat'],$plan['margin'],$id,$client]);
    }
}
