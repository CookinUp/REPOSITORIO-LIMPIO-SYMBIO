<?php
require_once __DIR__.'/../config/bootstrap.php';
$method=$_SERVER['REQUEST_METHOD'];$user=Auth::authenticate();Auth::requireActiveLicense($user);
Auth::requireModule($user,'products');
$id=(int)($_GET['id']??0);if(!$id)Response::error('ID de producto requerido',400);$clientId=(int)$user['clientId'];

function numVal($v): ?float { return (isset($v) && $v !== '' && $v !== null) ? (float)$v : null; }
function intVal2($v): ?int { return (isset($v) && $v !== '' && $v !== null) ? (int)$v : null; }

if($method==='GET'){
    $product=Database::get("SELECT p.*,pf.name as family_name,s.name as supplier_name,s.logo_url as supplier_logo,ct.name as conservation_name,ct.icon as conservation_icon,ct.temp_min,ct.temp_max FROM products p LEFT JOIN product_families pf ON p.family_id=pf.id LEFT JOIN suppliers s ON p.supplier_id=s.id LEFT JOIN conservation_types ct ON p.conservation_code=ct.code WHERE p.id=? AND p.client_id=? AND p.is_active=1",[$id,$clientId]);
    if(!$product)Response::notFound('Producto no encontrado');
    $allergens=Database::all("SELECT pa.id,pa.allergen_id,a.name as allergen_name,a.icon_file,a.is_official,pa.contains,pa.traces,pa.may_contain FROM product_allergens pa JOIN allergens a ON pa.allergen_id=a.id WHERE pa.product_id=? ORDER BY a.sort_order",[$id]);
    Response::success(['product'=>$product,'allergens'=>$allergens]);
}
if($method==='PUT'){
    Auth::requireAdmin();Auth::blockIfReadOnly();
    $product=Database::get('SELECT * FROM products WHERE id=? AND client_id=? AND is_active=1',[$id,$clientId]);
    if(!$product)Response::notFound('Producto no encontrado');
    $body=getBody();
    $familyId=intVal2($body['familyId']??$product['family_id']);
    $supplierId=intVal2($body['supplierId']??$product['supplier_id']);
    $conservationCode=!empty($body['conservationCode'])?sanitize($body['conservationCode']):($product['conservation_code']??'NESP');
    $unit=sanitize($body['unit']??$product['unit']??'');
    $formatQuantity=numVal($body['formatQuantity']??$product['format_quantity']);
    $formatUnit=sanitize($body['formatUnit']??$product['format_unit']??'');
    $purchaseCost=numVal($body['purchaseCost']??$product['purchase_cost']);
    $wastePercent=numVal($body['wastePercent']??$product['waste_percent'])??0;
    $unitCost=numVal($body['unitCost']??$product['unit_cost']);
    $netWeight=numVal($body['netWeight']??$product['net_weight']);
    $realUnitCost=numVal($body['realUnitCost']??$product['real_unit_cost']);
    $vatRate=numVal($body['vatRate']??$product['vat_rate'])??10;
    $priceWithVat=numVal($body['priceWithVat']??$product['price_with_vat']);
    $isVegan=isset($body['isVegan'])?(int)$body['isVegan']:$product['is_vegan'];
    $isSemiProcessed=isset($body['isSemiProcessed'])?(int)$body['isSemiProcessed']:$product['is_semi_processed'];
    $notes=sanitize($body['notes']??$product['notes']??'');
    $name=sanitize($body['name']??$product['name']??'');
    
    Database::run(
        "UPDATE products SET family_id=?,supplier_id=?,name=?,conservation_code=?,unit=?,format_quantity=?,format_unit=?,purchase_cost=?,waste_percent=?,unit_cost=?,net_weight=?,real_unit_cost=?,vat_rate=?,price_with_vat=?,is_vegan=?,is_semi_processed=?,notes=?,updated_at=NOW() WHERE id=?",
        [$familyId,$supplierId,$name,$conservationCode,$unit,$formatQuantity,$formatUnit,$purchaseCost,$wastePercent,$unitCost,$netWeight,$realUnitCost,$vatRate,$priceWithVat,$isVegan,$isSemiProcessed,$notes,$id]
    );
    if(isset($body['allergens'])&&is_array($body['allergens'])){
        Database::run('DELETE FROM product_allergens WHERE product_id=?',[$id]);
        foreach($body['allergens'] as $alg){
            if(!empty($alg['allergenId']))Database::run(
                "INSERT IGNORE INTO product_allergens (product_id,allergen_id,contains,traces,may_contain) VALUES (?,?,?,?,?)",
                [$id,$alg['allergenId'],$alg['contains']?1:0,$alg['traces']?1:0,$alg['mayContain']?1:0]
            );
        }
    }

    // ── ACTUALIZACIÓN EN CASCADA DE PRECIOS ──────────────────────────────────
    // Si ha cambiado el real_unit_cost, actualizar todos los escandallos que usen este producto
    $oldRealUnitCost = (float)($product['real_unit_cost'] ?? 0);
    $newRealUnitCost = $realUnitCost ?? 0;
    if(abs($oldRealUnitCost - $newRealUnitCost) > 0.0001 && $newRealUnitCost > 0) {
        // 1. Actualizar unit_cost en ficha_ingredients
        Database::run(
            "UPDATE ficha_ingredients SET unit_cost=? WHERE product_id=?",
            [$newRealUnitCost, $id]
        );
        // 2. Recalcular line_cost en ficha_ingredients (qty * unit_cost considerando merma)
        Database::run(
            "UPDATE ficha_ingredients SET line_cost=ROUND(
                CASE WHEN waste_percent>0
                    THEN (quantity/(1-waste_percent/100))*?
                    ELSE quantity*?
                END, 4)
            WHERE product_id=?",
            [$newRealUnitCost, $newRealUnitCost, $id]
        );
        // 3. Actualizar unit_price en base_recipe_ingredients
        Database::run(
            "UPDATE base_recipe_ingredients SET unit_price=? WHERE product_id=?",
            [$newRealUnitCost, $id]
        );
        // 4. Recalcular cost en base_recipe_ingredients
        Database::run(
            "UPDATE base_recipe_ingredients SET cost=ROUND(
                CASE WHEN waste_percent>0
                    THEN (quantity/(1-waste_percent/100))*?
                    ELSE quantity*?
                END, 4)
            WHERE product_id=?",
            [$newRealUnitCost, $newRealUnitCost, $id]
        );
        // 5. Recalcular total_cost de fichas técnicas afectadas
        $fichasAfectadas = Database::all(
            "SELECT DISTINCT fi.ficha_id FROM ficha_ingredients fi WHERE fi.product_id=?",
            [$id]
        );
        foreach($fichasAfectadas as $fa) {
            $fichaId = (int)$fa['ficha_id'];
            $ings = Database::all(
                "SELECT fi.quantity, fi.waste_percent, fi.unit_cost,
                    COALESCE(p.real_unit_cost, br.net_cost_per_unit, fi.unit_cost) as uc
                 FROM ficha_ingredients fi
                 LEFT JOIN products p ON fi.product_id=p.id
                 LEFT JOIN base_recipes br ON fi.sub_recipe_id=br.id
                 WHERE fi.ficha_id=?",
                [$fichaId]
            );
            $totalCost = 0;
            foreach($ings as $ing) {
                $qty = (float)($ing['quantity'] ?? 0);
                $waste = (float)($ing['waste_percent'] ?? 0);
                $uc = (float)($ing['uc'] ?? $ing['unit_cost'] ?? 0);
                $gross = $waste > 0 ? $qty / (1 - $waste / 100) : $qty;
                $totalCost += round($gross * $uc, 4);
            }
            $ficha = Database::get("SELECT portions, ratio_cost_income FROM fichas_tecnicas WHERE id=?", [$fichaId]);
            $portions = max(1, (int)($ficha['portions'] ?? 1));
            $ratio = (float)($ficha['ratio_cost_income'] ?? 25);
            $costPerPortion = round($totalCost / $portions, 4);
            $pvp = $ratio > 0 ? round($totalCost / ($ratio / 100), 2) : 0;
            $pvpPerPortion = $portions > 0 ? round($pvp / $portions, 2) : $pvp;
            Database::run(
                "UPDATE fichas_tecnicas SET total_cost=?, cost_per_portion=?, pvp=? WHERE id=?",
                [$totalCost, $costPerPortion, $pvpPerPortion, $fichaId]
            );
        }
        // 6. Recalcular total_cost de recetas base afectadas
        $recetasAfectadas = Database::all(
            "SELECT DISTINCT bri.base_recipe_id FROM base_recipe_ingredients bri WHERE bri.product_id=?",
            [$id]
        );
        foreach($recetasAfectadas as $ra) {
            $recetaId = (int)$ra['base_recipe_id'];
            $ings2 = Database::all(
                "SELECT bri.quantity, bri.waste_percent,
                    COALESCE(p.real_unit_cost, br2.net_cost_per_unit, bri.unit_price) as uc
                 FROM base_recipe_ingredients bri
                 LEFT JOIN products p ON bri.product_id=p.id
                 LEFT JOIN base_recipes br2 ON bri.sub_recipe_id=br2.id
                 WHERE bri.base_recipe_id=?",
                [$recetaId]
            );
            $totalCost2 = 0;
            foreach($ings2 as $ing2) {
                $qty = (float)($ing2['quantity'] ?? 0);
                $waste = (float)($ing2['waste_percent'] ?? 0);
                $uc = (float)($ing2['uc'] ?? 0);
                $gross = $waste > 0 ? $qty / (1 - $waste / 100) : $qty;
                $totalCost2 += round($gross * $uc, 4);
            }
            $receta = Database::get("SELECT net_quantity FROM base_recipes WHERE id=?", [$recetaId]);
            $netQty = (float)($receta['net_quantity'] ?? 1);
            $netCostPerUnit = $netQty > 0 ? round($totalCost2 / $netQty, 4) : 0;
            Database::run(
                "UPDATE base_recipes SET total_cost=?, net_cost_per_unit=? WHERE id=?",
                [$totalCost2, $netCostPerUnit, $recetaId]
            );
        }
    }
    // ── FIN ACTUALIZACIÓN EN CASCADA ─────────────────────────────────────────

    logActivity($user['id'],$clientId,'update_product','product',$id);
    Response::success([],'Producto actualizado correctamente');
}
if($method==='DELETE'){
    Auth::requireAdmin();Auth::blockIfReadOnly();
    $product=Database::get('SELECT * FROM products WHERE id=? AND client_id=? AND is_active=1',[$id,$clientId]);
    if(!$product)Response::notFound('Producto no encontrado');

    // Verificar si el producto está en uso en escandallos
    $enFichas=Database::all(
        "SELECT ft.name as receta_name, 'ficha' as tipo FROM ficha_ingredients fi JOIN fichas_tecnicas ft ON fi.ficha_id=ft.id WHERE fi.product_id=? AND ft.client_id=? AND ft.is_active=1 LIMIT 20",
        [$id,$clientId]
    );
    $enRecetasBase=Database::all(
        "SELECT br.name as receta_name, 'receta_base' as tipo FROM base_recipe_ingredients bri JOIN base_recipes br ON bri.base_recipe_id=br.id WHERE bri.product_id=? AND br.client_id=? AND br.is_active=1 LIMIT 20",
        [$id,$clientId]
    );
    $enUso=array_merge($enFichas,$enRecetasBase);

    // Si está en uso y no se ha confirmado, devolver aviso
    $confirmado=!empty($_GET['confirm']) && $_GET['confirm']==='1';
    if(!empty($enUso)&&!$confirmado){
        Response::success([
            'requires_confirm'=>true,
            'recetas'=>$enUso,
            'count'=>count($enUso)
        ],'El producto está en uso en '.count($enUso).' receta(s). Confirma para eliminar.',200);
        exit;
    }

    // Borrado físico para optimizar BD
    Database::run('DELETE FROM product_allergens WHERE product_id=?',[$id]);
    Database::run('DELETE FROM products WHERE id=?',[$id]);
    logActivity($user['id'],$clientId,'delete_product','product',$id);
    Response::success([],'Producto eliminado correctamente');
}
Response::error('Metodo no permitido',405);
