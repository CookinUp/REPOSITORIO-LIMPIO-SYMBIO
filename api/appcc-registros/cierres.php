<?php
require_once __DIR__.'/../config/bootstrap.php';
require_once __DIR__.'/v2/report-data.php';
$method=$_SERVER['REQUEST_METHOD'];$user=Auth::authenticate();Auth::requireActiveLicense($user);
$clientId=(int)($user['clientId']??0);$isAdmin=in_array($user['role'],['admin','management','chef_ejecutivo','superadmin'],true);$isChef=$user['role']==='chef';

if($method==='GET'){
    $restaurantId=(int)($_GET['restaurant_id']??0);$where='WHERE cm.client_id=?';$params=[$clientId];
    if($restaurantId){appccReportRestaurant($restaurantId,$clientId,$user);$where.=' AND cm.restaurant_id=?';$params[]=$restaurantId;}
    elseif(in_array($user['role'],['chef','staff'],true)){appccReportRestaurant((int)$user['restaurantId'],$clientId,$user);$where.=' AND cm.restaurant_id=?';$params[]=(int)$user['restaurantId'];}
    $cierres=Database::all("SELECT cm.id,cm.restaurant_id,cm.client_id,cm.mes_anio,cm.total_registros,cm.registros_correctos,cm.registros_incidencias,cm.porcentaje_cumplimiento,cm.cerrado_por_id,cm.cerrado_por_nombre,cm.cerrado_at,cm.notas,r.name restaurant_name FROM appcc_cierres_mes cm JOIN restaurants r ON r.id=cm.restaurant_id AND r.client_id=cm.client_id $where ORDER BY cm.cerrado_at DESC",$params);
    Response::success(['cierres'=>$cierres]);
}
if($method==='POST'){
    if(!$isAdmin&&!$isChef)Response::forbidden('Solo admin o chef pueden cerrar el mes');$body=getBody();$restaurantId=(int)($body['restaurantId']??0);if(!$restaurantId)Response::error('Restaurante requerido',400);appccReportRestaurant($restaurantId,$clientId,$user);
    $mes=(string)($body['mes']??date('Y-m'));if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$mes))Response::error('Mes no valido',422);
    if(Database::get('SELECT id FROM appcc_cierres_mes WHERE restaurant_id=? AND mes_anio=? AND client_id=?',[$restaurantId,$mes,$clientId]))Response::error('Este mes ya esta cerrado',409);
    $stats=appccReportStats(appccReportRows($restaurantId,$mes,$clientId,$user));$name=trim(($user['firstName']??$user['first_name']??'').' '.($user['lastName']??$user['last_name']??''));
    Database::beginTransaction();try{
        Database::run("INSERT INTO appcc_cierres_mes (restaurant_id,client_id,mes_anio,total_registros,registros_correctos,registros_incidencias,porcentaje_cumplimiento,cerrado_por_id,cerrado_por_nombre,notas) VALUES (?,?,?,?,?,?,?,?,?,?)",[$restaurantId,$clientId,$mes,$stats['total'],$stats['correctos'],$stats['incidencias'],$stats['pct'],$user['id'],$name,sanitize($body['notas']??'')]);
        Database::run('UPDATE appcc_registros SET mes_cerrado=1 WHERE restaurant_id=? AND mes_anio=? AND client_id=?',[$restaurantId,$mes,$clientId]);
        Database::run('UPDATE appcc_registros_v2 SET mes_cerrado=1 WHERE restaurant_id=? AND mes_anio=? AND client_id=?',[$restaurantId,$mes,$clientId]);Database::commit();
    }catch(Throwable $e){Database::rollback();error_log('[APPCC_CLOSE] '.$e->getMessage());Response::error('No se pudo cerrar el mes',500);}
    Response::success($stats,'Mes cerrado correctamente');
}
if($method==='DELETE'){
    if(!$isAdmin)Response::forbidden('Solo admin puede reabrir el mes');$id=(int)($_GET['id']??0);if(!$id)Response::error('ID requerido',400);$close=Database::get('SELECT * FROM appcc_cierres_mes WHERE id=? AND client_id=?',[$id,$clientId]);if(!$close)Response::notFound('Cierre no encontrado');appccReportRestaurant((int)$close['restaurant_id'],$clientId,$user);
    Database::beginTransaction();try{Database::run('DELETE FROM appcc_cierres_mes WHERE id=? AND client_id=?',[$id,$clientId]);Database::run('UPDATE appcc_registros SET mes_cerrado=0 WHERE restaurant_id=? AND mes_anio=? AND client_id=?',[$close['restaurant_id'],$close['mes_anio'],$clientId]);Database::run('UPDATE appcc_registros_v2 SET mes_cerrado=0 WHERE restaurant_id=? AND mes_anio=? AND client_id=?',[$close['restaurant_id'],$close['mes_anio'],$clientId]);Database::commit();}catch(Throwable $e){Database::rollback();Response::error('No se pudo reabrir el mes',500);}Response::success([],'Mes reabierto');
}
Response::error('Metodo no permitido',405);
