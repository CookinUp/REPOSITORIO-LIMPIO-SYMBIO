<?php

declare(strict_types=1);

/** Called inside the ProductSync transaction, after all catalog prices are saved. */
final class ProductSyncCostCascade {
    private static function money(float $value): float {
        $value=round($value,4);
        if(!is_finite($value)||abs($value)>999999.9999) throw new DomainException('Un coste supera el rango del escandallo.',422);
        return $value;
    }

    public static function computeLine(array $line,float $rate): float {
        $waste=(float)($line['waste_percent']??0);
        $quantity=(float)$line['quantity'];
        if($quantity<0 || $waste<0 || $waste>=100 || $rate<0) throw new DomainException('Revisa la cantidad o merma de una línea dependiente.',422);
        return self::money($quantity/(1-$waste/100)*$rate);
    }

    private static function unit(string $raw): array {
        $u=mb_strtolower(trim($raw),'UTF-8');
        return match(rtrim($u,'.')) {
            'kg','kgs','kilo','kilos','kilogramo','kilogramos'=>['kg',1.0],
            'g','gr','grs','gramo','gramos'=>['kg',0.001],
            'l','lt','lit','litro','litros'=>['l',1.0],
            'ml','mililitro','mililitros'=>['l',0.001],
            'cl'=>['l',0.01], 'dl'=>['l',0.1],
            'ud','uds','unidad','unidades'=>['ud',1.0],
            default=>[$u,1.0],
        };
    }

    public static function update(int $client,array $rates): array {
        if(!$rates) return ['bases'=>0,'fichas'=>0,'lines'=>0,'warnings'=>[]];
        $bases=[]; $fichas=[]; $parents=[]; $direct=[]; $baseRates=[]; $changed=0; $warnings=[];
        $changedRates=static fn(array $line): bool => isset($rates[(int)($line['product_id']??0)]);
        foreach(Database::all('SELECT i.* FROM base_recipe_ingredients i JOIN base_recipes r ON r.id=i.base_recipe_id WHERE r.client_id=? AND r.is_active=1 ORDER BY i.id FOR UPDATE',[$client]) as $line){
            $id=(int)$line['base_recipe_id']; $bases[$id][]=$line;
            if($changedRates($line)) $direct[$id]=true;
            if(!empty($line['sub_recipe_id'])) $parents[(int)$line['sub_recipe_id']][$id]=true;
        }
        $affected=$direct; $queue=array_keys($direct);
        for($i=0;$i<count($queue);++$i){foreach($parents[$queue[$i]]??[] as $id=>$_){if(!isset($affected[$id])){$affected[$id]=true;$queue[]=$id;}}}
        $valueLine=static function(array $line,bool $base) use ($rates,&$baseRates,&$changed,&$warnings): float {
            $pid=(int)($line['product_id']??0); $bid=(int)($line['sub_recipe_id']??0);
            $reference=$rates[$pid]??$baseRates[$bid]??null;
            [$table,$rateField,$costField]=$base?['base_recipe_ingredients','unit_price','cost']:['ficha_ingredients','unit_cost','line_cost'];
            if($reference===null) return (float)($line[$costField]??0);
            $location=($base?'Receta base #'.(int)$line['base_recipe_id']:'Ficha técnica #'.(int)$line['ficha_id']).', línea #'.(int)$line['id'];
            if($pid && $bid) throw new DomainException($location.': la línea tiene producto y subreceta a la vez. Deja solo la referencia correcta en el escandallo.',422);
            [$from,$fromScale]=self::unit((string)($reference['unit']??''));
            [$to,$toScale]=self::unit((string)($line['unit']??''));
            $compatible=$from!=='' && $to!=='' && $from===$to;
            if(!$compatible) {
                $warnings[]='Se actualizó el coste sin conversión en '.($base ? 'la receta base #'.(int)$line['base_recipe_id'] : 'la ficha técnica #'.(int)$line['ficha_id']).', línea #'.(int)$line['id'].': tarifa en «'.($reference['unit'] ?: 'sin indicar').'», unidad del escandallo «'.($line['unit'] ?: 'sin indicar').'».';
            }
            try {
                $rate=self::money($reference['cost'] * ($compatible ? $toScale/$fromScale : 1));
                $cost=self::computeLine($line,$rate);
            } catch(DomainException $e) {
                throw new DomainException($location.': '.$e->getMessage(),422,$e);
            }
            Database::run("UPDATE $table SET $rateField=?, $costField=? WHERE id=?",[$rate,$cost,(int)$line['id']]);
            ++$changed;
            return $cost;
        };
        $pending=$affected;
        while($pending){
            $progress=false;
            foreach($pending as $id=>$_){
                foreach($bases[$id] as $line){if(isset($pending[(int)($line['sub_recipe_id']??0)]))continue 2;}
                $row=Database::get('SELECT portions,net_quantity,net_unit FROM base_recipes WHERE id=? AND client_id=? AND is_active=1 FOR UPDATE',[$id,$client]);
                if(!$row) throw new DomainException('Cambió una receta dependiente. Revisa el lote.',409);
                $total=0.0; foreach($bases[$id] as $line) $total+=$valueLine($line,true);
                $total=self::money($total); $yield=(float)$row['net_quantity'];
                if($yield<=0 && $total!=0.0) throw new DomainException('La receta base #'.$id.' necesita un rendimiento neto positivo para recalcular. No se guardó el lote.',422);
                $netCost=$yield>0?self::money($total/$yield):0.0;
                $baseRates[$id]=['cost'=>$netCost,'unit'=>$row['net_unit']];
                Database::run('UPDATE base_recipes SET total_cost=?,cost_per_portion=?,net_cost_per_unit=?,updated_at=NOW() WHERE id=? AND client_id=?',[$total,self::money($total/max(1,(int)$row['portions'])),$netCost,$id,$client]);
                unset($pending[$id]); $progress=true;
            }
            if(!$progress) throw new DomainException('Hay dependencias circulares entre las recetas base pendientes: #'.implode(', #',array_keys($pending)).'. Revisa los vínculos de subrecetas antes de reintentar.',422);
        }
        $fichaLines=[]; $pivots=[];
        foreach(Database::all('SELECT i.* FROM ficha_ingredients i JOIN fichas_tecnicas f ON f.id=i.ficha_id WHERE f.client_id=? AND f.is_active=1 ORDER BY i.id FOR UPDATE',[$client]) as $line){
            $id=(int)$line['ficha_id']; $fichaLines[$id][]=$line;
            if($changedRates($line)||isset($baseRates[(int)($line['sub_recipe_id']??0)])) $fichas[$id]=true;
        }
        // Los vínculos documentales indican dependencias, no cantidades de escandallo.
        if($baseRates) foreach(Database::all('SELECT l.ficha_id,l.base_recipe_id FROM ficha_base_recipes l JOIN fichas_tecnicas f ON f.id=l.ficha_id WHERE f.client_id=? AND f.is_active=1 ORDER BY l.id FOR UPDATE',[$client]) as $link){
            $id=(int)$link['ficha_id']; $baseId=(int)$link['base_recipe_id'];
            if(!isset($baseRates[$baseId])) continue;
            $pivots[$id][$baseId]=true;
            $fichas[$id]=true;
        }
        foreach($fichas as $id=>$_){
            $row=Database::get('SELECT portions,non_food_cost FROM fichas_tecnicas WHERE id=? AND client_id=? AND is_active=1 FOR UPDATE',[$id,$client]);
            if(!$row) throw new DomainException('Cambió una ficha dependiente. Revisa el lote.',409);
            $total=(float)($row['non_food_cost']??0);
            $basesConCantidad=[];
            foreach($fichaLines[$id]??[] as $line){
                $total+=$valueLine($line,false);
                $baseId=(int)($line['sub_recipe_id']??0);
                if($baseId && is_numeric($line['quantity']??null) && (float)$line['quantity']>0) $basesConCantidad[$baseId]=true;
            }
            foreach($pivots[$id]??[] as $baseId=>$_){
                if(!isset($basesConCantidad[$baseId])) $warnings[]='Ficha técnica #'.$id.', receta base #'.$baseId.': vínculo sin cantidad en el escandallo; no se añadió coste por ese vínculo.';
            }
            $total=self::money($total);
            Database::run('UPDATE fichas_tecnicas SET total_cost=?,cost_per_portion=?,updated_at=NOW() WHERE id=? AND client_id=?',[$total,self::money($total/max(1,(int)$row['portions'])),$id,$client]);
        }
        return ['bases'=>count($affected),'fichas'=>count($fichas),'lines'=>$changed,'warnings'=>$warnings];
    }
}
