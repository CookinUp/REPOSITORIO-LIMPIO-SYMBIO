<?php
require_once __DIR__.'/../config/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='GET')Response::error('Método no permitido',405);
$user=Auth::authenticate();Auth::requireActiveLicense($user);
$clientId=(int)($user['clientId']??0);
$id=(int)($_GET['id']??0);
if(!$id)Response::error('ID de ficha requerido',400);

// Verificar que la ficha pertenece al cliente
$ficha=Database::get('SELECT id,name FROM fichas_tecnicas WHERE id=? AND client_id=? AND is_active=1',[$id,$clientId]);
if(!$ficha)Response::notFound('Ficha no encontrada');

// Obtener historial ordenado por fecha desc
try{
    $historial=Database::all(
        'SELECT id,fecha,coste_anterior,coste_nuevo,pvp_anterior,pvp_nuevo,pvp_deseado_anterior,pvp_deseado_nuevo,fc_anterior,fc_nuevo,usuario,notas,created_at FROM ficha_cost_history WHERE ficha_id=? AND client_id=? ORDER BY created_at DESC LIMIT 50',
        [$id,$clientId]
    );
}catch(Exception $e){
    // Tabla no existe aún
    $historial=[];
}

Response::success(['historial'=>$historial,'ficha'=>$ficha]);
