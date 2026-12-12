<?php
require_once __DIR__.'/../config/bootstrap.php';
require_once __DIR__.'/shopping-list-service.php';
if($_SERVER['REQUEST_METHOD']!=='GET')Response::error('Metodo no permitido',405);
$user=Auth::authenticate();Auth::requireActiveLicense($user);$menuId=(int)($_GET['menu_id']??0);if(!$menuId)Response::error('ID de menu requerido',400);
$clientId=(int)($user['clientId']??0);$isSA=($user['role']??'')==='superadmin';
$menu=$isSA?Database::get('SELECT * FROM menus_eventos WHERE id=? AND is_active=1',[$menuId]):Database::get('SELECT * FROM menus_eventos WHERE id=? AND client_id=? AND is_active=1',[$menuId,$clientId]);
if(!$menu)Response::notFound('Menu no encontrado');if($isSA)$clientId=(int)$menu['client_id'];
if(in_array($user['role']??'',['chef','staff'],true)&&(int)($user['restaurantId']??0)!==(int)($menu['restaurant_id']??0))Response::forbidden('Solo puedes consultar menus de tu restaurante');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');header('Pragma: no-cache');
Response::success((new MenuShoppingListService($clientId))->build($menu));
