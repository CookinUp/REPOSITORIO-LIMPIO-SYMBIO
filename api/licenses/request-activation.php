<?php
require_once __DIR__.'/../config/bootstrap.php';

if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST')Response::error('Método no permitido',405);
$user=Auth::authenticate();
if(($user['role']??'')!=='admin')Response::forbidden('Solo el administrador de la cuenta puede solicitar la activación');
Auth::requireActiveLicense($user);
Auth::blockIfReadOnly($user);

$clientId=(int)($user['clientId']??$user['client_id']??0);
if(!$clientId)Response::error('Cliente no identificado',400);
$body=getBody();
$planId=(int)($body['planId']??0);
$billingCycle=in_array($body['billingCycle']??'monthly',['monthly','yearly'],true)?$body['billingCycle']:'monthly';
if(!$planId)Response::error('Selecciona un plan',422);

$license=Database::get("SELECT l.id,l.status,l.demo_ends_at,l.verified_at,l.created_at FROM licenses l WHERE l.client_id=? ORDER BY l.created_at DESC LIMIT 1",[$clientId]);
if(!$license||$license['status']!=='demo')Response::error('La solicitud de activación solo está disponible durante la demo',409);
$plan=Database::get("SELECT id,code,name,description,price_monthly,price_yearly,max_restaurants,max_users,max_devices FROM plans WHERE id=? AND is_active=1 AND code<>'demo'",[$planId]);
if(!$plan)Response::error('Plan no disponible',422);
$client=Database::get('SELECT id,company_name,nombre_comercial,tax_id,email,phone FROM clients WHERE id=? AND is_active=1',[$clientId]);
$requester=Database::get('SELECT id,first_name,last_name,email,phone FROM users WHERE id=? AND client_id=? AND is_active=1',[(int)$user['id'],$clientId]);
if(!$client||!$requester)Response::error('No se pudieron obtener los datos de la cuenta',404);

$recent=Database::get("SELECT id FROM activity_log WHERE client_id=? AND user_id=? AND action='request_license_activation' AND created_at>=DATE_SUB(NOW(),INTERVAL 10 MINUTE) ORDER BY id DESC LIMIT 1",[$clientId,(int)$user['id']]);
if($recent)Response::error('Ya se envió una solicitud recientemente. Espera unos minutos antes de repetirla.',429);

$price=$billingCycle==='yearly'?$plan['price_yearly']:$plan['price_monthly'];
$sent=Email::sendActivationRequest('admin@cookinup.es',$client,$requester,$plan,$billingCycle,$price);
if(!$sent)Response::error('No se pudo enviar la solicitud. Inténtalo de nuevo más tarde.',502);

logActivity((int)$user['id'],$clientId,'request_license_activation','license',(int)$license['id'],json_encode([
    'plan_id'=>(int)$plan['id'],'plan_code'=>$plan['code'],'billing_cycle'=>$billingCycle
],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
Response::success(['plan'=>['id'=>(int)$plan['id'],'name'=>$plan['name']],'billingCycle'=>$billingCycle],'Solicitud de activación enviada correctamente');
