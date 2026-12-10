<?php
require_once __DIR__.'/../config/bootstrap.php';
$method=$_SERVER['REQUEST_METHOD'];
$user=Auth::authenticate();
Auth::requireActiveLicense($user);
if($method!=='GET')Response::error('Metodo no permitido',405);

$menuId=(int)($_GET['menu_id']??0);
if(!$menuId)Response::error('ID de menu requerido',400);
$clientId=(int)($user['clientId']??$user['client_id']??0);
$isSA=($user['role']??'')==='superadmin';
$menu=$isSA
    ?Database::get('SELECT id,n_personas FROM menus_eventos WHERE id=? AND is_active=1',[$menuId])
    :Database::get('SELECT id,n_personas FROM menus_eventos WHERE id=? AND client_id=? AND is_active=1',[$menuId,$clientId]);
if(!$menu)Response::notFound('Menu no encontrado');

$items=Database::all("SELECT mc.id AS composicion_id,mc.ficha_id,mc.n_pax,mc.n_platos,mc.es_compartir,mc.sort_order,ft.name AS ficha_name,ft.portions AS ficha_raciones FROM menu_composicion mc INNER JOIN fichas_tecnicas ft ON ft.id=mc.ficha_id AND ft.is_active=1 WHERE mc.menu_id=? ORDER BY mc.sort_order,mc.id",[$menuId]);
$produccion=[];
foreach($items as $item){
    $tareas=Database::all("SELECT id,tipo,elaboration,conservation,observations,sort_order FROM ficha_mise_en_place WHERE ficha_id=? ORDER BY sort_order,id",[(int)$item['ficha_id']]);
    $tareasNormalizadas=[];
    foreach($tareas as $tarea){
        $tareasNormalizadas[]=[
            'id'=>(int)$tarea['id'],
            'key'=>(int)$item['composicion_id'].'-'.(int)$tarea['id'],
            'nombre'=>$tarea['elaboration']??'',
            'tipo'=>$tarea['tipo']??'preparacion',
            'conservacion'=>$tarea['conservation']??'',
            'observaciones'=>$tarea['observations']??''
        ];
    }
    $nPax=max(1,(int)($item['n_pax']??$menu['n_personas']??1));
    $nPlatos=max(1,(int)($item['n_platos']??1));
    $produccion[]=[
        'composicion_id'=>(int)$item['composicion_id'],
        'ficha_id'=>(int)$item['ficha_id'],
        'ficha'=>$item['ficha_name']??'',
        'raciones_label'=>!empty($item['es_compartir'])?$nPlatos.' platos / '.$nPax.' pax':$nPax.' pax',
        'tareas'=>$tareasNormalizadas
    ];
}
Response::success(['produccion'=>$produccion]);
