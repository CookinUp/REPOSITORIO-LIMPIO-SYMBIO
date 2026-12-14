<?php
require_once __DIR__.'/../config/bootstrap.php';

$method=$_SERVER['REQUEST_METHOD'];
$user=Auth::authenticate();
Auth::requireActiveLicense($user);
$clientId=(int)($user['clientId']??$user['client_id']??0);
$operativaId=(int)($_GET['operativa_id']??0);
if(!$operativaId)Response::error('ID de operativa requerido',400);

$op=Database::get('SELECT id,client_id,restaurant_id,fecha FROM operativas_diarias WHERE id=? AND client_id=? AND is_active=1',[$operativaId,$clientId]);
if(!$op)Response::notFound('Operativa no encontrada');
$userRestId=(int)($user['restaurantId']??0);
if(in_array($user['role']??'', ['chef','staff'],true)&&$userRestId>0&&(int)$op['restaurant_id']!==$userRestId)Response::notFound('Operativa no encontrada');

function getActiveEventMenu(int $menuId,int $clientId,int $restaurantId): ?array {
    return Database::get("SELECT me.id,me.nombre_evento,me.fecha_evento,me.n_personas,me.restaurant_id,r.name restaurant_name
        FROM menus_eventos me
        JOIN restaurants r ON r.id=me.restaurant_id AND r.client_id=me.client_id
        WHERE me.id=? AND me.client_id=? AND me.restaurant_id=? AND me.is_active=1 AND me.estado_evento='activo'",[$menuId,$clientId,$restaurantId]);
}

function getEventTasks(int $menuId,int $clientId): array {
    $states=Database::all('SELECT task_key,completada,completed_by,completed_at FROM menu_produccion_tareas WHERE menu_id=?',[$menuId]);
    $stateMap=[];foreach($states as $state)$stateMap[$state['task_key']]=$state;
    $rows=Database::all("SELECT mc.id composicion_id,mc.ficha_id,mc.n_pax,mc.n_platos,mc.es_compartir,mc.sort_order composicion_order,
        ft.name ficha_name,fm.id task_id,fm.tipo,fm.elaboration,fm.conservation,fm.observations,fm.sort_order task_order
        FROM menu_composicion mc
        JOIN fichas_tecnicas ft ON ft.id=mc.ficha_id AND ft.client_id=? AND ft.is_active=1
        JOIN ficha_mise_en_place fm ON fm.ficha_id=mc.ficha_id
        WHERE mc.menu_id=? AND fm.elaboration IS NOT NULL AND fm.elaboration<>''
          AND NOT (
            fm.tipo='subreceta' AND EXISTS (
              SELECT 1 FROM ficha_base_recipes fbr_dedup
              JOIN base_recipes br_dedup ON br_dedup.id=fbr_dedup.base_recipe_id AND br_dedup.client_id=? AND br_dedup.is_active=1
              WHERE fbr_dedup.ficha_id=mc.ficha_id
                AND LOWER(TRIM(br_dedup.name))=LOWER(TRIM(fm.elaboration))
            )
          )
        ORDER BY mc.sort_order,mc.id,fm.sort_order,fm.id",[$clientId,$menuId,$clientId]);
    $tasks=[];
    foreach($rows as $row){
        $key=(int)$row['composicion_id'].'-'.(int)$row['task_id'];
        $state=$stateMap[$key]??null;
        $pax=max(1,(int)($row['n_pax']??1));$plates=max(1,(int)($row['n_platos']??1));
        $tasks[]=[
            'key'=>$key,'composicionId'=>(int)$row['composicion_id'],'taskId'=>(int)$row['task_id'],'fichaId'=>(int)$row['ficha_id'],
            'ficha'=>$row['ficha_name']??'','nombre'=>$row['elaboration']??'','tipo'=>$row['tipo']??'preparacion','operativaTipo'=>'mise_en_place',
            'baseRecipeId'=>null,'cantidad'=>null,'unidad'=>'','conservacion'=>$row['conservation']??'','observaciones'=>$row['observations']??'',
            'racionesLabel'=>!empty($row['es_compartir'])?$plates.' platos / '.$pax.' pax':$pax.' pax',
            'completada'=>(bool)($state['completada']??false),'completedBy'=>$state['completed_by']??null,'completedAt'=>$state['completed_at']??null,
        ];
    }
    $recipeRows=Database::all("SELECT mc.id composicion_id,mc.ficha_id,mc.n_pax,mc.n_platos,mc.es_compartir,
        ft.name ficha_name,ft.portions,fbr.base_recipe_id,br.name recipe_name,br.net_quantity,br.net_unit
        FROM menu_composicion mc
        JOIN fichas_tecnicas ft ON ft.id=mc.ficha_id AND ft.client_id=? AND ft.is_active=1
        JOIN ficha_base_recipes fbr ON fbr.ficha_id=mc.ficha_id
        JOIN base_recipes br ON br.id=fbr.base_recipe_id AND br.client_id=? AND br.is_active=1
        WHERE mc.menu_id=? ORDER BY mc.sort_order,mc.id,fbr.sort_order,fbr.id",[$clientId,$clientId,$menuId]);
    foreach($recipeRows as $row){
        $pax=max(1,(int)($row['n_pax']??1));$plates=max(1,(int)($row['n_platos']??1));
        $required=!empty($row['es_compartir'])?$plates:$pax;
        $portions=max(1,(float)($row['portions']??1));
        $quantity=round(max(0,(float)($row['net_quantity']??0))*($required/$portions),3);
        if($quantity<=0)continue;
        $baseRecipeId=(int)$row['base_recipe_id'];
        $key='sub-'.(int)$row['composicion_id'].'-'.$baseRecipeId;
        $tasks[]=[
            'key'=>$key,'composicionId'=>(int)$row['composicion_id'],'taskId'=>null,'fichaId'=>(int)$row['ficha_id'],
            'ficha'=>$row['ficha_name']??'','nombre'=>$row['recipe_name']??'','tipo'=>'subreceta','operativaTipo'=>'produccion',
            'baseRecipeId'=>$baseRecipeId,'cantidad'=>$quantity,'unidad'=>$row['net_unit']??'','conservacion'=>'','observaciones'=>'',
            'racionesLabel'=>!empty($row['es_compartir'])?$plates.' platos / '.$pax.' pax':$pax.' pax',
            'completada'=>false,'completedBy'=>null,'completedAt'=>null,
        ];
    }
    return $tasks;
}

if($method==='GET'){
    $menuId=(int)($_GET['menu_id']??0);
    if(!$menuId){
        $menus=Database::all("SELECT me.id,me.nombre_evento,me.fecha_evento,me.n_personas,me.lugar_evento,r.name restaurant_name,
            ((SELECT COUNT(*) FROM menu_composicion mc JOIN ficha_mise_en_place fm ON fm.ficha_id=mc.ficha_id WHERE mc.menu_id=me.id AND fm.elaboration IS NOT NULL AND fm.elaboration<>'')+
             (SELECT COUNT(*) FROM menu_composicion mc JOIN ficha_base_recipes fbr ON fbr.ficha_id=mc.ficha_id JOIN base_recipes br ON br.id=fbr.base_recipe_id AND br.client_id=me.client_id AND br.is_active=1 WHERE mc.menu_id=me.id)) task_count
            FROM menus_eventos me
            JOIN restaurants r ON r.id=me.restaurant_id AND r.client_id=me.client_id
            WHERE me.client_id=? AND me.restaurant_id=? AND me.is_active=1 AND me.estado_evento='activo'
            ORDER BY me.fecha_evento ASC,me.id ASC",[$clientId,(int)$op['restaurant_id']]);
        Response::success(['menus'=>$menus]);
    }
    $menu=getActiveEventMenu($menuId,$clientId,(int)$op['restaurant_id']);
    if(!$menu)Response::notFound('Menú de evento activo no encontrado para este restaurante');
    $tasks=getEventTasks($menuId,$clientId);
    $existing=Database::all('SELECT menu_task_key FROM operativa_tareas WHERE operativa_id=? AND menu_id=? AND menu_task_key IS NOT NULL',[$operativaId,$menuId]);
    $existingKeys=array_fill_keys(array_column($existing,'menu_task_key'),true);
    foreach($tasks as &$task)$task['alreadyImported']=isset($existingKeys[$task['key']]);unset($task);
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    Response::success(['menu'=>$menu,'tasks'=>$tasks]);
}

if($method==='POST'){
    Auth::blockIfReadOnly();
    if(!in_array($user['role']??'', ['admin','management','chef_ejecutivo','chef'],true))Response::forbidden('No puedes añadir tareas a la operativa');
    $body=getBody();$menuId=(int)($body['menuId']??0);$turno=sanitize($body['turno']??'ambos');
    if(!in_array($turno,['manana','tarde','ambos'],true))Response::error('Turno no válido',422);
    $selected=$body['taskKeys']??[];
    if(!$menuId||!is_array($selected)||count($selected)===0)Response::error('Selecciona un menú y al menos una tarea',422);
    if(count($selected)>500)Response::error('Demasiadas tareas seleccionadas',422);
    $menu=getActiveEventMenu($menuId,$clientId,(int)$op['restaurant_id']);
    if(!$menu)Response::notFound('Menú de evento activo no encontrado para este restaurante');
    $available=[];foreach(getEventTasks($menuId,$clientId) as $task){if(!$task['completada'])$available[$task['key']]=$task;}
    $keys=[];foreach($selected as $raw){$key=trim((string)$raw);if(isset($available[$key]))$keys[$key]=true;else Response::error('Una tarea seleccionada no pertenece al menú activo',422);}
    $maxOrder=(int)(Database::get('SELECT MAX(sort_order) mo FROM operativa_tareas WHERE operativa_id=?',[$operativaId])['mo']??0);
    $inserted=0;$skipped=0;
    Database::beginTransaction();
    try{
        foreach(array_keys($keys) as $key){
            $task=$available[$key];
            $exists=Database::get('SELECT id FROM operativa_tareas WHERE operativa_id=? AND menu_id=? AND menu_task_key=? LIMIT 1',[$operativaId,$menuId,$key]);
            if($exists){$skipped++;continue;}
            $maxOrder++;
            $description='Evento: '.$menu['nombre_evento'].' · Ficha: '.$task['ficha'].' · '.$task['racionesLabel'];
            if($task['observaciones']!=='')$description.=' · '.$task['observaciones'];
            try{
                Database::run("INSERT INTO operativa_tareas (operativa_id,tipo,nombre,descripcion,conservacion,cantidad,unidad,turno,estado,ficha_id,base_recipe_id,menu_id,menu_task_key,notas,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",[
                    $operativaId,$task['operativaTipo'],sanitize($task['nombre']),sanitize($description),sanitize($task['conservacion']),$task['cantidad'],sanitize($task['unidad']),$turno,'pendiente',(int)$task['fichaId'],$task['baseRecipeId'],$menuId,$key,
                    sanitize('Origen: menú de evento '.$menu['nombre_evento'].' ('.substr((string)$menu['fecha_evento'],0,10).')'),$maxOrder
                ]);$inserted++;
            }catch(Throwable $e){
                if(str_contains(strtolower($e->getMessage()),'duplicate')){$skipped++;continue;}
                throw $e;
            }
        }
        Database::commit();
    }catch(Throwable $e){Database::rollback();error_log('[OPERATIVA_MENU_IMPORT] '.$e->getMessage());Response::error('No se pudieron cargar las tareas del evento',500);}
    logActivity((int)$user['id'],$clientId,'load_event_tasks','operativa',$operativaId,json_encode(['menu_id'=>$menuId,'inserted'=>$inserted,'skipped'=>$skipped],JSON_UNESCAPED_UNICODE));
    Response::success(['inserted'=>$inserted,'skipped'=>$skipped,'menu'=>$menu],$inserted.' tareas de evento cargadas'.($skipped?' ('.$skipped.' ya existían)':''));
}

Response::error('Método no permitido',405);
