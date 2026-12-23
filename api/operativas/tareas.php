<?php
require_once __DIR__.'/../config/bootstrap.php';
require_once __DIR__.'/horarios-tarea.php';
$method=$_SERVER['REQUEST_METHOD'];$user=Auth::authenticate();Auth::requireActiveLicense($user);
$operativaId=(int)($_GET['operativa_id']??0);if(!$operativaId)Response::error('ID de operativa requerido',400);
$clientId=(int)($user['clientId']??0);$isSA=$user['role']==='superadmin';
$userRestId=!empty($user['restaurantId'])?(int)$user['restaurantId']:0;
$op=$isSA?Database::get('SELECT * FROM operativas_diarias WHERE id=?',[$operativaId]):Database::get('SELECT * FROM operativas_diarias WHERE id=? AND client_id=?',[$operativaId,$clientId]);
if(!$op)Response::notFound('Operativa no encontrada');
if(in_array($user['role'],['chef','staff'])&&$userRestId>0&&(int)$op['restaurant_id']!==$userRestId)Response::notFound('Operativa no encontrada');

if($method==='POST'){
    Auth::blockIfReadOnly();
    $body=getBody();
    $tipo=sanitize($body['tipo']??'mise_en_place');
    $maxOrder=Database::get('SELECT MAX(sort_order) as mo FROM operativa_tareas WHERE operativa_id=?',[$operativaId]);
    $sortOrder=((int)($maxOrder['mo']??0))+1;
    Database::run("INSERT INTO operativa_tareas (operativa_id,tipo,nombre,descripcion,conservacion,cantidad,unidad,turno,responsable_id,responsable_nombre,estado,caducidad,envasado_vacio,abatido,congelado,temperatura_objetivo,es_critico,ficha_id,base_recipe_id,limpieza_cat_id,notas,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
        [$operativaId,$tipo,sanitize($body['nombre']??''),sanitize($body['descripcion']??''),sanitize($body['conservacion']??''),!empty($body['cantidad'])?(float)$body['cantidad']:null,sanitize($body['unidad']??''),sanitize($body['turno']??'ambos'),!empty($body['responsableId'])?(int)$body['responsableId']:null,sanitize($body['responsableNombre']??''),'pendiente',!empty($body['caducidad'])?$body['caducidad']:null,isset($body['envasadoVacio'])?(int)$body['envasadoVacio']:0,isset($body['abatido'])?(int)$body['abatido']:0,isset($body['congelado'])?(int)$body['congelado']:0,sanitize($body['temperaturaObjetivo']??''),isset($body['esCritico'])?(int)$body['esCritico']:0,!empty($body['fichaId'])?(int)$body['fichaId']:null,!empty($body['baseRecipeId'])?(int)$body['baseRecipeId']:null,!empty($body['limpiezaCatId'])?(int)$body['limpiezaCatId']:null,sanitize($body['notas']??''),$sortOrder]);
    $newId=(int)Database::lastInsertId();
    Response::success(['id'=>$newId],'Tarea creada',201);
}
if($method==='PUT'){
    Auth::blockIfReadOnly();
    $tareaId=(int)($_GET['tarea_id']??0);if(!$tareaId)Response::error('ID de tarea requerido',400);
    $body=getBody();
    Database::beginTransaction();
    try{
        $tarea=Database::get('SELECT * FROM operativa_tareas WHERE id=? AND operativa_id=? FOR UPDATE',[$tareaId,$operativaId]);
        if(!$tarea){Database::rollback();Response::notFound('Tarea no encontrada');}
        $nuevoEstado=sanitize($body['estado']??$tarea['estado']);
        if(!in_array($nuevoEstado,['pendiente','en_proceso','completado'],true)){Database::rollback();Response::error('Estado de tarea no válido',400);}
        $hora=(string)Database::get('SELECT CURRENT_TIME() AS hora')['hora'];
        [$horaInicio,$horaFin]=horariosEstadoOperativa($tarea,$nuevoEstado,$hora);
        $horaInicio=!empty($body['horaInicio'])?$body['horaInicio']:$horaInicio;
        $horaFin=!empty($body['horaFin'])?$body['horaFin']:$horaFin;
        Database::run("UPDATE operativa_tareas SET nombre=?,descripcion=?,conservacion=?,cantidad=?,unidad=?,turno=?,responsable_id=?,responsable_nombre=?,estado=?,hora_inicio=?,hora_fin=?,caducidad=?,envasado_vacio=?,abatido=?,congelado=?,temperatura_objetivo=?,temperatura_real=?,es_critico=?,medida_correctora=?,notas=?,updated_at=NOW() WHERE id=?",
            [sanitize($body['nombre']??$tarea['nombre']),sanitize($body['descripcion']??$tarea['descripcion']??''),sanitize($body['conservacion']??$tarea['conservacion']??''),isset($body['cantidad'])?(float)$body['cantidad']:$tarea['cantidad'],sanitize($body['unidad']??$tarea['unidad']??''),sanitize($body['turno']??$tarea['turno']),!empty($body['responsableId'])?(int)$body['responsableId']:$tarea['responsable_id'],sanitize($body['responsableNombre']??$tarea['responsable_nombre']??''),$nuevoEstado,$horaInicio,$horaFin,!empty($body['caducidad'])?$body['caducidad']:$tarea['caducidad'],isset($body['envasadoVacio'])?(int)$body['envasadoVacio']:(int)$tarea['envasado_vacio'],isset($body['abatido'])?(int)$body['abatido']:(int)$tarea['abatido'],isset($body['congelado'])?(int)$body['congelado']:(int)$tarea['congelado'],sanitize($body['temperaturaObjetivo']??$tarea['temperatura_objetivo']??''),isset($body['temperaturaReal'])?(float)$body['temperaturaReal']:$tarea['temperatura_real'],isset($body['esCritico'])?(int)$body['esCritico']:(int)$tarea['es_critico'],sanitize($body['medidaCorrectora']??$tarea['medida_correctora']??''),sanitize($body['notas']??$tarea['notas']??''),$tareaId]);
        $stockAdded=false;$stockQuantity=0.0;$stockUnit='';
        $becameCompleted=$nuevoEstado==='completado'&&($tarea['estado']??'')!=='completado';
        if($becameCompleted&&($tarea['tipo']??'')==='produccion'&&!empty($tarea['base_recipe_id'])&&(float)($tarea['cantidad']??0)>0){
            $alreadyMoved=Database::get("SELECT id FROM semielaborados_movimientos WHERE tarea_id=? AND tipo='entrada' LIMIT 1",[$tareaId]);
            if(!$alreadyMoved){
                $recipe=Database::get('SELECT id,name,net_unit FROM base_recipes WHERE id=? AND client_id=? AND is_active=1',[(int)$tarea['base_recipe_id'],$clientId]);
                if(!$recipe)throw new RuntimeException('Receta base no encontrada para añadir al stock');
                $cantidad=(float)$tarea['cantidad'];$unidad=sanitize($tarea['unidad']??$recipe['net_unit']??'kg');
                $conservacion=mb_strtolower((string)($tarea['conservacion']??''),'UTF-8');
                $ubicacion=!empty($tarea['congelado'])||str_contains($conservacion,'congel')?'congelador':'camara';
                $fecha=date('Y-m-d');$caducidad=!empty($tarea['caducidad'])?$tarea['caducidad']:null;
                $prefix=strtoupper(substr(preg_replace('/[^A-Za-z]/','',$op['restaurant_id']??'OP'),0,2));if($prefix==='')$prefix='OP';
                $lote=$prefix.'-'.date('Ymd').'-'.str_pad((string)$tareaId,4,'0',STR_PAD_LEFT);
                $stock=Database::get('SELECT * FROM semielaborados_stock WHERE base_recipe_id=? AND restaurant_id=? AND ubicacion=? AND is_active=1 FOR UPDATE',[(int)$recipe['id'],(int)$op['restaurant_id'],$ubicacion]);
                if($stock){
                    $anterior=(float)$stock['cantidad_disponible'];$posterior=$anterior+$cantidad;$stockId=(int)$stock['id'];
                    Database::run('UPDATE semielaborados_stock SET cantidad_disponible=?,fecha_produccion=?,fecha_caducidad=?,lote=?,notas=?,updated_at=NOW() WHERE id=?',[$posterior,$fecha,$caducidad,$lote,sanitize($tarea['conservacion']??''),$stockId]);
                }else{
                    $anterior=0.0;$posterior=$cantidad;
                    Database::run("INSERT INTO semielaborados_stock (client_id,restaurant_id,base_recipe_id,nombre,unidad,cantidad_disponible,cantidad_minima,ubicacion,fecha_produccion,fecha_caducidad,lote,notas,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)",[$clientId,(int)$op['restaurant_id'],(int)$recipe['id'],sanitize($recipe['name']),$unidad,$cantidad,0,$ubicacion,$fecha,$caducidad,$lote,sanitize($tarea['conservacion']??''),$user['email']??'']);
                    $stockId=(int)Database::lastInsertId();
                }
                Database::run("INSERT INTO semielaborados_movimientos (stock_id,operativa_id,tarea_id,tipo,cantidad,cantidad_anterior,cantidad_posterior,motivo,fecha,created_by) VALUES (?,?,?,?,?,?,?,?,?,?)",[$stockId,$operativaId,$tareaId,'entrada',$cantidad,$anterior,$posterior,'Producción completada: '.sanitize($recipe['name']),$fecha,$user['email']??'']);
                $stockAdded=true;$stockQuantity=$cantidad;$stockUnit=$unidad;
            }
        }
        Database::commit();
        Response::success(['stock_added'=>$stockAdded,'stock_quantity'=>$stockQuantity,'stock_unit'=>$stockUnit],'Tarea actualizada');
    }catch(Throwable $e){Database::rollback();error_log('[OPERATIVA_TAREA] '.$e->getMessage());Response::error('No se pudo actualizar la tarea',500);}
}
if($method==='DELETE'){
    Auth::blockIfReadOnly();
    $tareaId=(int)($_GET['tarea_id']??0);if(!$tareaId)Response::error('ID de tarea requerido',400);
    Database::run('DELETE FROM operativa_tareas WHERE id=? AND operativa_id=?',[$tareaId,$operativaId]);
    Response::success([],'Tarea eliminada');
}
Response::error('Metodo no permitido',405);
