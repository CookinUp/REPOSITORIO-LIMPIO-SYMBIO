<?php
require_once __DIR__.'/../config/bootstrap.php';
$method=$_SERVER['REQUEST_METHOD'];$user=Auth::authenticate();Auth::requireActiveLicense($user);
$menuId=(int)($_GET['menu_id']??0);if(!$menuId)Response::error('ID de menu requerido',400);$clientId=(int)($user['clientId']??0);$isSA=($user['role']??'')==='superadmin';
$menu=$isSA?Database::get('SELECT id,client_id,restaurant_id,n_personas FROM menus_eventos WHERE id=? AND is_active=1',[$menuId]):Database::get('SELECT id,client_id,restaurant_id,n_personas FROM menus_eventos WHERE id=? AND client_id=? AND is_active=1',[$menuId,$clientId]);if(!$menu)Response::notFound('Menu no encontrado');if($isSA)$clientId=(int)$menu['client_id'];
if(in_array($user['role']??'',['chef','staff'],true)&&(int)($user['restaurantId']??0)!==(int)($menu['restaurant_id']??0))Response::forbidden('Solo puedes gestionar menus de tu restaurante');
if($method==='POST'){
    Auth::blockIfReadOnly();$body=getBody();$key=trim((string)($body['taskKey']??''));if($key===''||strlen($key)>191)Response::error('Clave de tarea no valida',422);$completed=filter_var($body['completada']??false,FILTER_VALIDATE_BOOLEAN)?1:0;
    $valid=false;$parts=explode('-',$key,2);if(count($parts)===2&&ctype_digit($parts[0])&&ctype_digit($parts[1])){$valid=(bool)Database::get('SELECT fm.id FROM menu_composicion mc JOIN ficha_mise_en_place fm ON fm.ficha_id=mc.ficha_id WHERE mc.id=? AND mc.menu_id=? AND fm.id=?',[(int)$parts[0],$menuId,(int)$parts[1]]);}if(!$valid)Response::error('La tarea no pertenece a este menu',422);
    Database::run("INSERT INTO menu_produccion_tareas (menu_id,task_key,completada,completed_by,completed_at) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE completada=VALUES(completada),completed_by=VALUES(completed_by),completed_at=VALUES(completed_at),updated_at=NOW()",[$menuId,$key,$completed,$completed?$user['id']:null,$completed?date('Y-m-d H:i:s'):null]);
    Response::success(['taskKey'=>$key,'completada'=>(bool)$completed],'Produccion sincronizada');
}
if($method!=='GET')Response::error('Metodo no permitido',405);
require_once __DIR__.'/produccion-service.php';
$production=cargarProduccionMenu($menu,$clientId);
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');Response::success(['produccion'=>$production]);
