<?php
require_once __DIR__.'/../config/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST')Response::error('Metodo no permitido',405);
$user=Auth::authenticate();Auth::requireActiveLicense($user);Auth::blockIfReadOnly();
$clientId=(int)($user['clientId']??$user['client_id']??0);
$body=getBody();
$operativaId=(int)($_GET['operativa_id']??$body['operativaId']??$body['operativa_id']??0);if(!$operativaId)Response::error('ID de operativa requerido',400);
$turno=sanitize($body['turno']??'ambos');
$incluirMise=!empty($body['incluirMise']);
$incluirProduccion=!empty($body['incluirProduccion']);
$incluirAppcc=!empty($body['incluirAppcc']);
$incluirLimpiezas=!empty($body['incluirLimpiezas']);

$op=Database::get('SELECT * FROM operativas_diarias WHERE id=? AND client_id=?',[$operativaId,$clientId]);
if(!$op)Response::notFound('Operativa no encontrada');
$cartaId=(int)($body['cartaId']??$body['carta_id']??$op['carta_id']??0);
if(!$cartaId)Response::error('La operativa no tiene una carta seleccionada',400);
$carta=Database::get('SELECT id FROM cartas WHERE id=? AND client_id=? AND is_active=1',[$cartaId,$clientId]);
if(!$carta)Response::notFound('Carta no encontrada');
if((int)($op['carta_id']??0)!==$cartaId)Database::run('UPDATE operativas_diarias SET carta_id=?,updated_at=NOW() WHERE id=? AND client_id=?',[$cartaId,$operativaId,$clientId]);

// Obtener fichas de la carta
$fichas=Database::all("SELECT cf.ficha_id,ft.name as ficha_name,ft.portions FROM carta_fichas cf JOIN fichas_tecnicas ft ON cf.ficha_id=ft.id WHERE cf.carta_id=? AND cf.is_active=1",[$cartaId]);

$inserted=0;
$skipped=0;
$maxOrder=(int)(Database::get('SELECT MAX(sort_order) as mo FROM operativa_tareas WHERE operativa_id=?',[$operativaId])['mo']??0);

// Obtener tareas ya existentes para evitar duplicados
$existingMise=Database::all('SELECT ficha_id,nombre FROM operativa_tareas WHERE operativa_id=? AND tipo=\'mise_en_place\'',[$operativaId]);
$existingProd=Database::all('SELECT base_recipe_id FROM operativa_tareas WHERE operativa_id=? AND tipo=\'produccion\'',[$operativaId]);
$existingAppcc=Database::all('SELECT ficha_id,nombre FROM operativa_tareas WHERE operativa_id=? AND tipo=\'appcc\'',[$operativaId]);
$existingLimp=Database::all('SELECT limpieza_cat_id FROM operativa_tareas WHERE operativa_id=? AND tipo=\'limpieza\'',[$operativaId]);

// Índices para búsqueda rápida
$miseIdx=[];foreach($existingMise as $m){$miseIdx[mb_strtolower(trim((string)$m['nombre']),'UTF-8')]=true;}
$prodIdx=[];foreach($existingProd as $p){if($p['base_recipe_id'])$prodIdx[$p['base_recipe_id']]=true;}
$appccIdx=[];foreach($existingAppcc as $a){$appccIdx[$a['ficha_id'].'_'.$a['nombre']]=true;}
$limpIdx=[];foreach($existingLimp as $l){if($l['limpieza_cat_id'])$limpIdx[$l['limpieza_cat_id']]=true;}

foreach($fichas as $ficha){
    $fichaId=(int)$ficha['ficha_id'];

    // MISE EN PLACE - solo si se pasan nombres seleccionados
    // (se procesa fuera del bucle de fichas)

    // PRODUCCIÓN: se procesa fuera del bucle con lista seleccionada

    // APPCC — tabla correcta: ficha_appcc
    if($incluirAppcc){
        $appcc=Database::all("SELECT * FROM ficha_appcc WHERE ficha_id=? ORDER BY sort_order",[$fichaId]);
        foreach($appcc as $a){
            $nombre=sanitize($a['elaboration_name']??$a['step']??'Control APPCC');
            if(empty($nombre))continue;
            $key=$fichaId.'_'.$nombre;
            if(isset($appccIdx[$key])){$skipped++;continue;}
            $maxOrder++;
            $tempObj='';
            if(!empty($a['temperature']))$tempObj=sanitize($a['temperature']);
            Database::run("INSERT INTO operativa_tareas (operativa_id,tipo,nombre,descripcion,temperatura_objetivo,es_critico,turno,estado,ficha_id,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?)",
                [$operativaId,'appcc',$nombre,sanitize($a['step']??''),$tempObj,!empty($a['is_critical'])?1:0,$turno,'pendiente',$fichaId,$maxOrder]);
            $appccIdx[$key]=true;
            $inserted++;
        }
    }
}

// LIMPIEZAS del catálogo
if($incluirLimpiezas){
    $limpiezas=Database::all('SELECT * FROM operativa_limpiezas_cat WHERE client_id=? AND is_active=1 ORDER BY sort_order',[$clientId]);
    foreach($limpiezas as $l){
        $lid=(int)$l['id'];
        if(isset($limpIdx[$lid])){$skipped++;continue;}
        $maxOrder++;
        Database::run("INSERT INTO operativa_tareas (operativa_id,tipo,nombre,descripcion,turno,estado,limpieza_cat_id,sort_order) VALUES (?,?,?,?,?,?,?,?)",
            [$operativaId,'limpieza',sanitize($l['nombre']),sanitize($l['descripcion']??''),sanitize($l['turno']),'pendiente',$lid,$maxOrder]);
        $limpIdx[$lid]=true;
        $inserted++;
    }
}

// Resolver tareas desde la carta aunque el frontend no envíe selecciones.
$produccionesSeleccionadas=$body['produccionesSeleccionadas']??[];
if($incluirProduccion&&!array_key_exists('produccionesSeleccionadas',$body)){
    $autoProducciones=Database::all("SELECT DISTINCT br.id FROM carta_fichas cf JOIN ficha_base_recipes fbr ON fbr.ficha_id=cf.ficha_id JOIN base_recipes br ON br.id=fbr.base_recipe_id WHERE cf.carta_id=? AND cf.is_active=1 AND br.client_id=? AND br.is_active=1",[$cartaId,$clientId]);
    $produccionesSeleccionadas=array_column($autoProducciones,'id');
}
$miseEnPlaceSeleccionada=$body['miseEnPlaceSeleccionada']??[];
if($incluirMise&&!array_key_exists('miseEnPlaceSeleccionada',$body)){
    $autoMise=Database::all("SELECT DISTINCT fmp.elaboration FROM ficha_mise_en_place fmp JOIN carta_fichas cf ON cf.ficha_id=fmp.ficha_id WHERE cf.carta_id=? AND cf.is_active=1 AND fmp.elaboration IS NOT NULL AND fmp.elaboration<>'' ORDER BY fmp.elaboration",[$cartaId]);
    $miseEnPlaceSeleccionada=array_column($autoMise,'elaboration');
}

// PRODUCCIONES SELECCIONADAS (IDs de recetas base)
if(!empty($produccionesSeleccionadas)&&is_array($produccionesSeleccionadas)){
    foreach($produccionesSeleccionadas as $rawBrId){
        $brId=(int)$rawBrId;if(!$brId)continue;
        if(isset($prodIdx[$brId])){$skipped++;continue;}
        $br=Database::get('SELECT id,name,net_quantity,net_unit FROM base_recipes WHERE id=? AND client_id=? AND is_active=1',[$brId,$clientId]);
        if(!$br)continue;
        $maxOrder++;
        Database::run("INSERT INTO operativa_tareas (operativa_id,tipo,nombre,cantidad,unidad,turno,estado,base_recipe_id,sort_order) VALUES (?,?,?,?,?,?,?,?,?)",
            [$operativaId,'produccion',sanitize($br['name']),(float)($br['net_quantity']??0),sanitize($br['net_unit']??''),$turno,'pendiente',$brId,$maxOrder]);
        $prodIdx[$brId]=true;$inserted++;
    }
}
// MISE EN PLACE SELECCIONADA (nombres específicos pasados por el frontend)
if(!empty($miseEnPlaceSeleccionada)&&is_array($miseEnPlaceSeleccionada)){
    foreach($miseEnPlaceSeleccionada as $mNombre){
        $nombre=sanitize($mNombre);if(empty($nombre))continue;
        // Buscar en todas las fichas de la carta para obtener conservación y observaciones
        $miseData=Database::get("SELECT fmp.* FROM ficha_mise_en_place fmp JOIN carta_fichas cf ON cf.ficha_id=fmp.ficha_id WHERE cf.carta_id=? AND fmp.elaboration=? LIMIT 1",[$cartaId,$nombre]);
        $key=mb_strtolower(trim($nombre),'UTF-8');
        if(isset($miseIdx[$key])){$skipped++;continue;}
        $maxOrder++;
        Database::run("INSERT INTO operativa_tareas (operativa_id,tipo,nombre,descripcion,conservacion,turno,estado,sort_order) VALUES (?,?,?,?,?,?,?,?)",
            [$operativaId,'mise_en_place',$nombre,sanitize($miseData['observations']??''),sanitize($miseData['conservation']??''),$turno,'pendiente',$maxOrder]);
        $miseIdx[$key]=true;$inserted++;
    }
}
$msg="$inserted tareas cargadas".($skipped>0?" ($skipped ya existían, omitidas)":'');
Response::success(['inserted'=>$inserted,'skipped'=>$skipped,'fichas'=>count($fichas),'producciones_disponibles'=>count($produccionesSeleccionadas),'mise_disponibles'=>count($miseEnPlaceSeleccionada)],$msg);
