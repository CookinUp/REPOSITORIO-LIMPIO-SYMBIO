<?php

function cargarProduccionMenu(array $menu, int $clientId): array {
    $menuId=(int)$menu['id'];
    $states=Database::all('SELECT task_key,completada,completed_by,completed_at,updated_at FROM menu_produccion_tareas WHERE menu_id=?',[$menuId]);$stateMap=[];foreach($states as $state)$stateMap[$state['task_key']]=$state;
    $items=Database::all("SELECT mc.id composicion_id,mc.ficha_id,mc.n_pax,mc.n_platos,mc.es_compartir,mc.sort_order,ft.name ficha_name FROM menu_composicion mc JOIN fichas_tecnicas ft ON ft.id=mc.ficha_id AND ft.client_id=? AND ft.is_active=1 WHERE mc.menu_id=? ORDER BY mc.sort_order,mc.id",[$clientId,$menuId]);$production=[];
    foreach($items as $item){$tasks=Database::all('SELECT id,tipo,elaboration,conservation,observations,sort_order FROM ficha_mise_en_place WHERE ficha_id=? ORDER BY sort_order,id',[(int)$item['ficha_id']]);$normalized=[];foreach($tasks as $task){$key=(int)$item['composicion_id'].'-'.(int)$task['id'];$state=$stateMap[$key]??null;$normalized[]=['id'=>(int)$task['id'],'key'=>$key,'nombre'=>$task['elaboration']??'','tipo'=>$task['tipo']??'preparacion','conservacion'=>$task['conservation']??'','observaciones'=>$task['observations']??'','completada'=>(bool)($state['completada']??false),'completed_by'=>$state['completed_by']??null,'completed_at'=>$state['completed_at']??null,'updated_at'=>$state['updated_at']??null];}$pax=max(1,(int)($item['n_pax']??$menu['n_personas']??1));$plates=max(1,(int)($item['n_platos']??1));$production[]=['composicion_id'=>(int)$item['composicion_id'],'ficha_id'=>(int)$item['ficha_id'],'ficha'=>$item['ficha_name']??'','raciones_label'=>!empty($item['es_compartir'])?$plates.' platos / '.$pax.' pax':$pax.' pax','tareas'=>$normalized];}
    return $production;
}
