<?php
require_once __DIR__.'/../config/bootstrap.php';
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET')Response::error('Método no permitido',405);
$user=Auth::authenticate(); Auth::requireActiveLicense($user);
$clientId=(int)($user['clientId']??$user['client_id']??0);
$license=Database::get("SELECT l.*,COALESCE(l.mod_appcc_registros,0) as mod_appcc_registros,p.name as plan_name,p.code as plan_code,p.max_restaurants,p.max_users,p.max_devices,p.mod_products,p.mod_suppliers,p.mod_recipes,p.mod_menus_carta,p.mod_events,p.mod_operations,p.mod_inventory,p.mod_clients,p.mod_budgets,(SELECT COUNT(*) FROM users u WHERE u.client_id=l.client_id AND u.is_active=1) as current_users,(SELECT COUNT(*) FROM restaurants r WHERE r.client_id=l.client_id AND r.is_active=1) as current_restaurants FROM licenses l JOIN plans p ON l.plan_id=p.id WHERE l.client_id=? ORDER BY l.created_at DESC LIMIT 1",[$clientId]);
if(!$license)Response::notFound('Licencia no encontrada');
$licMax=Database::get('SELECT max_restaurants FROM licenses WHERE client_id=? ORDER BY created_at DESC LIMIT 1',[$clientId]);
if($licMax&&$licMax['max_restaurants']!==null)$license['max_restaurants']=$licMax['max_restaurants'];

$daysLeft=null;
if($license['status']==='demo'){
    $demoDays=7;
    $storedEnd=!empty($license['demo_ends_at'])?strtotime($license['demo_ends_at']):false;
    $startTimestamp=strtotime($license['verified_at']?:$license['created_at']);
    $defaultEnd=$startTimestamp?strtotime('+'.$demoDays.' days',$startTimestamp):false;
    $endTimestamp=$storedEnd&&$defaultEnd?max($storedEnd,$defaultEnd):($storedEnd?:$defaultEnd);
    if($endTimestamp){
        $secondsLeft=max(0,$endTimestamp-time());
        $daysLeft=(int)ceil($secondsLeft/86400);
        $license['demo_ends_at']=date('Y-m-d H:i:s',$endTimestamp);
    }else $daysLeft=0;
}elseif($license['status']==='active'&&$license['current_period_end']){
    $daysLeft=max(0,(int)ceil((strtotime($license['current_period_end'])-time())/86400));
}
$license['demo_days_total']=7;
$license['demo_days_left']=$license['status']==='demo'?$daysLeft:null;

require_once __DIR__.'/cookinup-ai-document.php';
[$contrato,$contractHistory]=AiDocument::contractSelection($clientId);
$cookinupAi=AiDocument::current($clientId);
Response::success(['cookinup_ai'=>$cookinupAi,'license'=>$license,'daysLeft'=>$daysLeft,'contrato'=>$contrato,'contract_money'=>$contrato?AiDocument::contractMoney($contrato):null,'contract_history'=>$contractHistory]);
