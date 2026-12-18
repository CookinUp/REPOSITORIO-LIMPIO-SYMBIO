<?php
require_once __DIR__.'/../config/bootstrap.php';
$method=$_SERVER['REQUEST_METHOD'];$user=Auth::requireSuperAdmin();
$id=(int)($_GET['id']??0);if(!$id)Response::error('ID de licencia requerido',400);
$license=Database::get('SELECT * FROM licenses WHERE id=?',[$id]);if(!$license)Response::notFound('Licencia no encontrada');

if($method==='PUT'){
    $body=getBody();
    $ai=null;
    if(array_key_exists('cookinupAi',$body)){
        require_once __DIR__.'/cookinup-ai-settings.php';
        if(!Database::get("SELECT id FROM users WHERE id=? AND role='superadmin' AND is_active=1", [(int)$user['id']])) Response::forbidden('Solo SuperAdmin puede modificar Cookin’Up AI.');
        try{$ai=AiLicenseSettings::validate($body['cookinupAi'],(int)$license['client_id']);}
        catch(InvalidArgumentException $e){Response::error($e->getMessage(),422);}
    }
    $planCode=sanitize($body['planCode']??'');
    $status=sanitize($body['status']??$license['status']);
    $allowedStatuses=['demo','active','grace_period','suspended','pending_verification','cancelled','expired'];
    if(!in_array($status,$allowedStatuses,true))Response::error('Estado no valido',400);
    $billingCycle=in_array($body['billingCycle']??'monthly',['monthly','yearly'],true)?$body['billingCycle']:'monthly';
    $notes=sanitize($body['notes']??'');
    $demoEndsAt=!empty($body['demoEndsAt'])?$body['demoEndsAt']:null;
    $isPerpetual=!empty($body['isPerpetual'])&&$body['isPerpetual']!=='false';
    $currentPeriodEnd=$isPerpetual?null:(!empty($body['currentPeriodEnd'])?$body['currentPeriodEnd']:null);

    $planId=(int)$license['plan_id'];
    if($planCode){
        $plan=Database::get('SELECT id FROM plans WHERE code=?',[$planCode]);
        if(!$plan)Response::error('Plan no valido',400);
        $planId=(int)$plan['id'];
    }

    $maxRestaurants=$license['max_restaurants'];
    if(array_key_exists('maxRestaurants',$body)){
        if($body['maxRestaurants']===''||$body['maxRestaurants']===null)$maxRestaurants=null;
        else{$maxRestaurants=(int)$body['maxRestaurants'];if($maxRestaurants===0)$maxRestaurants=1;if($maxRestaurants < -1)Response::error('Limite de restaurantes no valido',400);}
    }
    $modConsultoria=!empty($body['modConsultoria'])?1:0;
    $precioConsultoria=isset($body['precioConsultoria'])?(float)$body['precioConsultoria']:(float)($license['precio_consultoria']??18);
    $modAppcc=!empty($body['modAppccRegistros'])?1:0;
    $precioAppcc=isset($body['precioAppccRegistros'])?(float)$body['precioAppccRegistros']:(float)($license['precio_appcc_registros']??25);
    $priceMonthly=($body['priceMonthly']??'')===''?null:(float)$body['priceMonthly'];
    $priceYearly=($body['priceYearly']??'')===''?null:(float)$body['priceYearly'];

    Database::beginTransaction();
    try{
        if($status==='suspended')Database::run('UPDATE sessions SET is_revoked=1 WHERE user_id IN (SELECT id FROM users WHERE client_id=?)',[$license['client_id']]);
        Database::run("UPDATE licenses SET plan_id=?,status=?,billing_cycle=?,notes=?,demo_ends_at=?,current_period_end=?,max_restaurants=?,mod_consultoria=?,precio_consultoria=?,mod_appcc_registros=?,precio_appcc_registros=?,price_monthly=?,price_yearly=?,activated_at=CASE WHEN ?='active' THEN COALESCE(activated_at,NOW()) ELSE activated_at END,updated_at=NOW() WHERE id=?",[
            $planId,$status,$billingCycle,$notes,$demoEndsAt,$currentPeriodEnd,$maxRestaurants,$modConsultoria,$precioConsultoria,$modAppcc,$precioAppcc,$priceMonthly,$priceYearly,$status,$id
        ]);
        if($ai!==null) AiLicenseSettings::save((int)$license['client_id'],$id,(int)$user['id'],$ai);
        Database::commit();
    }catch(Throwable $e){
        Database::rollback();error_log('[LICENSE_UPDATE] '.$e->getMessage());Response::error('No se pudo actualizar la licencia',500);
    }
    logActivity($user['id'],null,'update_license','license',$id);
    Response::success([],'Licencia actualizada correctamente');
}
Response::error('Metodo no permitido',405);
