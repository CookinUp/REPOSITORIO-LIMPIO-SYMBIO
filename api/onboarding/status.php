<?php
require_once __DIR__.'/../config/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='GET')Response::error('Metodo no permitido',405);
$user=Auth::authenticate();
if(($user['role']??null)!=='admin')Response::success(['show'=>false]);
$clientId=(int)(($user['clientId']??$user['client_id']??0)??0);
if(!$clientId)Response::success(['show'=>false]);

// Verificar si el esquema de onboarding está instalado. Si no existe, no bloquear la aplicación.
try{
    $prog=Database::get('SELECT * FROM onboarding_progress WHERE client_id=?',[$clientId]);
    if($prog&&($prog['completed']||$prog['skipped']))Response::success(['show'=>false,'progress'=>$prog]);
    if(!$prog){
        $hasRestaurant=Database::get('SELECT id FROM restaurants WHERE client_id=? AND is_active=1 LIMIT 1',[$clientId]);
        if($hasRestaurant){
            Database::run('INSERT INTO onboarding_progress (client_id,completed,step_empresa,step_restaurante,step_productos,step_usuario) VALUES (?,1,1,1,1,1) ON DUPLICATE KEY UPDATE completed=1',[$clientId]);
            Response::success(['show'=>false]);
        }
        Database::run('INSERT IGNORE INTO onboarding_progress (client_id) VALUES (?)',[$clientId]);
        $prog=Database::get('SELECT * FROM onboarding_progress WHERE client_id=?',[$clientId]);
    }
}catch(Throwable $e){
    error_log('[ONBOARDING] '.$e->getMessage());
    Response::success(['show'=>false,'schema_available'=>false]);
}

// Calcular paso actual
$step=1;
if($prog['step_empresa'])$step=2;
if($prog['step_restaurante'])$step=3;
if($prog['step_productos'])$step=4;
if($prog['step_usuario'])$step=5;

Response::success(['show'=>true,'step'=>$step,'progress'=>$prog]);
