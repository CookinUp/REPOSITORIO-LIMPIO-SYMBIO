<?php
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/kpi-data.php';
if($_SERVER['REQUEST_METHOD']!=='GET')Response::error('Metodo no permitido',405);
$user=Auth::authenticate();Auth::requireActiveLicense($user);$clientId=(int)($user['clientId']??0);if(!$clientId)Response::error('Cliente no identificado',400);
$date=getParam('local_date',date('Y-m-d'));if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date))$date=date('Y-m-d');
$snapshot=appccKpiSnapshot($clientId,$date);
if(in_array($user['role'],['chef','staff'],true)){
    $restaurantId=(int)($user['restaurantId']??0);$snapshot['appccPorRestaurante']=array_values(array_filter($snapshot['appccPorRestaurante'],fn($row)=>(int)$row['restaurant_id']===$restaurantId));
    $row=$snapshot['appccPorRestaurante'][0]??null;if($row){$snapshot['incidenciasAppcc']=$row['incidencias'];$snapshot['appccCumplimiento']=$row['cumplimiento'];$snapshot['appccDiasSin']=$row['dias_sin_reg'];$snapshot['appccDiasCon']=$row['dias_con_reg'];}
}
Response::success($snapshot);
