<?php
require_once __DIR__.'/../config/bootstrap.php';
$method=$_SERVER['REQUEST_METHOD'];$user=Auth::authenticate();Auth::requireActiveLicense($user);
$cartaId=(int)($_GET['carta_id']??0);if(!$cartaId)Response::error('ID de carta requerido',400);
$clientId=(int)($user['clientId']??0);$isSA=$user['role']==='superadmin';
$carta=$isSA?Database::get('SELECT * FROM cartas WHERE id=? AND is_active=1',[$cartaId]):Database::get('SELECT * FROM cartas WHERE id=? AND client_id=? AND is_active=1',[$cartaId,$clientId]);
if(!$carta)Response::notFound('Carta no encontrada');
if($method==='POST'){
    Auth::requireAdmin();Auth::blockIfReadOnly();
    $body=getBody();$fichaId=(int)($body['fichaId']??0);if(!$fichaId)Response::error('ID de ficha requerido',400);
    $seccionId=!empty($body['seccionId'])?(int)$body['seccionId']:null;
    $existing=Database::get('SELECT id FROM carta_fichas WHERE carta_id=? AND ficha_id=?',[$cartaId,$fichaId]);
    if($existing){Database::run('UPDATE carta_fichas SET is_active=1,seccion_id=? WHERE carta_id=? AND ficha_id=?',[$seccionId,$cartaId,$fichaId]);}
    else{$count=Database::get('SELECT COUNT(*) as cnt FROM carta_fichas WHERE carta_id=? AND is_active=1',[$cartaId]);Database::run('INSERT INTO carta_fichas (carta_id,ficha_id,seccion_id,sort_order) VALUES (?,?,?,?)',[$cartaId,$fichaId,$seccionId,(int)$count['cnt']+1]);}
    Response::success([],'Ficha añadida a la carta');
}

if($method==='PUT'){
    Auth::requireAdmin();Auth::blockIfReadOnly();
    $body=getBody();
    $fichaId=(int)($body['fichaId']??0);
    $seccionId=!empty($body['seccionId'])?(int)$body['seccionId']:null;
    if(!$fichaId)Response::error('ID de ficha requerido',400);
    Database::run('UPDATE carta_fichas SET seccion_id=? WHERE carta_id=? AND ficha_id=? AND is_active=1',[$seccionId,$cartaId,$fichaId]);
    Response::success([],'Ficha movida a sección');
}

if($method==='DELETE'){
    Auth::requireAdmin();Auth::blockIfReadOnly();
    $fichaId=(int)($_GET['ficha_id']??0);if(!$fichaId)Response::error('ID de ficha requerido',400);
    Database::run('UPDATE carta_fichas SET is_active=0 WHERE carta_id=? AND ficha_id=?',[$cartaId,$fichaId]);
    Response::success([],'Ficha eliminada de la carta');
}
Response::error('Metodo no permitido',405);
