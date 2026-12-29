<?php
function menuDesiredPrice(mixed $value): ?string {
    if ($value===null || $value==='') return null;
    if ((!is_string($value) && !is_int($value) && !is_float($value)) || !preg_match('/\A\d{1,10}(?:\.\d{1,2})?\z/',(string)$value)) {
        Response::error('Introduce un precio deseado válido, con hasta dos decimales.',422);
    }
    return number_format((float)$value,2,'.','');
}

function menuPricing(array $menu, float $foodCost, float $welcomeCost): array {
    $assigned=(float)($menu['asignacion_bebidas']??0);
    $drinkCost=$welcomeCost+$assigned;
    $foodRatio=(float)($menu['coste_ingreso_comida']??21);
    $drinkRatio=(float)($menu['coste_ingreso_bebida']??50);
    $foodVat=(float)($menu['iva_alimentacion']??10);
    $drinkVat=(float)($menu['iva_bebidas']??21);
    $foodRate=1+$foodVat/100; $drinkRate=1+$drinkVat/100;
    $foodNet=$foodRatio>0?$foodCost/($foodRatio/100):0;
    $drinkNet=$drinkRatio>0?$drinkCost/($drinkRatio/100):0;
    $foodGross=$foodNet*$foodRate; $drinkGross=$drinkNet*$drinkRate;
    $gross=$foodGross+$drinkGross; $net=$foodNet+$drinkNet;
    $discount=(float)($menu['descuento']??0); $factor=1-$discount/100;
    $recommendedNet=$net*$factor; $cost=$foodCost+$drinkCost;
    $desired=isset($menu['pvp_deseado_iva'])?(float)$menu['pvp_deseado_iva']:null;
    // No inventar un reparto si hay bebida pero no existe una base recomendada para ella.
    $desiredNet=$desired===null?null:($drinkCost<=0 && $foodRate>0 ? $desired/$foodRate : ($gross>0 && $drinkNet>0 && ($foodCost<=0 || $foodNet>0) ? $desired*$net/$gross : null));
    $objective=$recommendedNet>0 && $cost>0 ? 100*$cost/$recommendedNet : null;
    $actual=$desiredNet>0 && $cost>0 ? 100*$cost/$desiredNet : null;
    $rating=$actual===null || $objective===null?'neutral':($actual<=$objective+1e-9?'green':($actual<=$objective*1.2+1e-9?'yellow':'red'));
    $pax=(int)($menu['n_personas']??1);
    return compact('foodCost','welcomeCost','assigned','drinkCost','foodRatio','drinkRatio','foodVat','drinkVat','foodNet','drinkNet','foodGross','drinkGross','gross','discount','recommendedNet','desired','desiredNet','objective','actual','rating','cost')+[
        'recommended'=>round($gross*$factor,2), 'eventTotal'=>$desired===null?null:round($desired*$pax,2),
    ];
}

function menuPricingForRows(array $menus): array {
    if (!$menus) return [];
    $ids=array_map(static fn($menu)=>(int)$menu['id'],$menus);
    $marks=implode(',',array_fill(0,count($ids),'?'));
    $foods=array_column(Database::all("SELECT mc.menu_id,SUM(COALESCE(ft.cost_per_portion,0)) AS cost FROM menu_composicion mc JOIN fichas_tecnicas ft ON ft.id=mc.ficha_id WHERE mc.menu_id IN ($marks) GROUP BY mc.menu_id",$ids),'cost','menu_id');
    $drinks=array_column(Database::all("SELECT menu_id,coste_bebida FROM menu_copa_bienvenida WHERE menu_id IN ($marks)",$ids),'coste_bebida','menu_id');
    foreach ($menus as &$menu) {
        $id=(int)$menu['id'];
        $menu['pricing']=menuPricing($menu,(float)($foods[$id]??0),(float)($drinks[$id]??0));
    }
    return $menus;
}
