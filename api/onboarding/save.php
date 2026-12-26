<?php
require_once __DIR__.'/../config/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST')Response::error('Metodo no permitido',405);
$user=Auth::authenticate();
$clientId=(int)(($user['clientId']??$user['client_id']??0)??0);
if(!$clientId)Response::error('Cliente no identificado',400);
if (($user['role']??null)!=='admin' || !Database::get("SELECT id FROM users WHERE id=? AND client_id=? AND role='admin' AND is_active=1", [(int)$user['id'],$clientId])) Response::forbidden('Solo el administrador puede configurar su organización.');
$context=getUserWithLicense((int)$user['id']);
Auth::requireActiveLicense($context??[]);
Auth::blockIfReadOnly($context);
$body=getBody();
$action=sanitize($body['action']??'');

// Asegurar que existe el registro
Database::run('INSERT IGNORE INTO onboarding_progress (client_id) VALUES (?)',[$clientId]);

switch($action){
    case 'save_company':
        $data=$body['company']??null;
        if (!is_array($data)) Response::error('Datos de empresa no válidos.',422);
        $fields=['company_name','nombre_comercial','tax_id','phone','email','address','city','province','postal_code','country','website'];
        $values=[];
        foreach ($fields as $field) {
            if (!array_key_exists($field,$data)) continue;
            if (!is_string($data[$field]) || strlen($data[$field])>500) Response::error('Revisa los campos de empresa.',422);
            $values[$field]=sanitize($data[$field]);
        }
        if (empty($values['company_name'])) Response::error('El nombre de empresa es obligatorio.',422);
        if (!empty($values['email']) && !isValidEmail($values['email'])) Response::error('El email de empresa no es válido.',422);
        $sets=implode(',',array_map(static fn($field)=>$field.'=?',array_keys($values)));
        Database::run('UPDATE clients SET '.$sets.',updated_at=NOW() WHERE id=?',[...array_values($values),$clientId]);
        Response::success([], 'Datos de empresa guardados');
    case 'complete_step':
        $step=sanitize($body['step']??'');
        $allowed=['step_empresa','step_restaurante','step_productos','step_usuario'];
        if(!in_array($step,$allowed))Response::error('Paso no válido',400);
        Database::run("UPDATE onboarding_progress SET $step=1,updated_at=NOW() WHERE client_id=?",[$clientId]);
        Response::success([],'Paso completado');
    case 'complete':
        Database::run('UPDATE onboarding_progress SET completed=1,step_empresa=1,step_restaurante=1,step_productos=1,step_usuario=1,updated_at=NOW() WHERE client_id=?',[$clientId]);
        Response::success([],'Onboarding completado');
    case 'skip':
        Database::run('UPDATE onboarding_progress SET skipped=1,updated_at=NOW() WHERE client_id=?',[$clientId]);
        Response::success([],'Onboarding omitido');
    default:
        Response::error('Acción no válida',400);
}
