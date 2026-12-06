<?php
require_once __DIR__.'/../config/bootstrap.php';
$method=$_SERVER['REQUEST_METHOD'];
$user=Auth::authenticate();Auth::requireActiveLicense($user);
Auth::requireModule($user,'recipes');
$cartaId=(int)($_GET['carta_id']??0);
$clientId=(int)$user['clientId'];
if(!$cartaId)Response::error('carta_id requerido',400);
// Verificar que la carta pertenece al cliente
$carta=Database::get('SELECT id FROM cartas WHERE id=? AND client_id=? AND is_active=1',[$cartaId,$clientId]);
if(!$carta)Response::notFound('Carta no encontrada');

if($method==='GET'){
    $secciones=Database::all('SELECT * FROM carta_secciones WHERE carta_id=? AND client_id=? ORDER BY sort_order,id',[$cartaId,$clientId]);
    Response::success(['secciones'=>$secciones]);
}

if($method==='POST'){
    Auth::requireAdmin();Auth::blockIfReadOnly();
    $body=getBody();
    $nombre=sanitize($body['nombre']??'Nueva sección');
    $count=Database::get('SELECT COUNT(*) as cnt FROM carta_secciones WHERE carta_id=?',[$cartaId]);
    Database::run('INSERT INTO carta_secciones (carta_id,client_id,nombre,sort_order) VALUES (?,?,?,?)',
        [$cartaId,$clientId,$nombre,(int)$count['cnt']+1]);
    $id=(int)Database::lastInsertId();
    Response::success(['id'=>$id,'nombre'=>$nombre],'Sección creada',201);
}

if($method==='PUT'){
    Auth::requireAdmin();Auth::blockIfReadOnly();
    $id=(int)($_GET['id']??0);if(!$id)Response::error('ID requerido',400);
    $body=getBody();
    // Actualizar nombre
    if(isset($body['nombre'])){
        Database::run('UPDATE carta_secciones SET nombre=? WHERE id=? AND carta_id=? AND client_id=?',
            [sanitize($body['nombre']),$id,$cartaId,$clientId]);
    }
    // Reordenar
    if(isset($body['orden'])&&is_array($body['orden'])){
        foreach($body['orden'] as $i=>$sid){
            Database::run('UPDATE carta_secciones SET sort_order=? WHERE id=? AND carta_id=?',[$i+1,(int)$sid,$cartaId]);
        }
    }
    Response::success([],'Sección actualizada');
}

if($method==='DELETE'){
    Auth::requireAdmin();Auth::blockIfReadOnly();
    $id=(int)($_GET['id']??0);if(!$id)Response::error('ID requerido',400);
    // Desasignar fichas de esta sección
    Database::run('UPDATE carta_fichas SET seccion_id=NULL WHERE seccion_id=? AND carta_id=?',[$id,$cartaId]);
    Database::run('DELETE FROM carta_secciones WHERE id=? AND carta_id=? AND client_id=?',[$id,$cartaId,$clientId]);
    Response::success([],'Sección eliminada');
}
Response::error('Método no permitido',405);
