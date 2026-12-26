<?php
require_once __DIR__.'/../config/bootstrap.php';
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET')Response::error('Método no permitido',405);
$user=Auth::authenticate();
$adminView=($_GET['view']??'')==='tenant-admin';
if (!$adminView) Auth::requireActiveLicense($user);
elseif (($user['role']??null)!=='admin') Response::forbidden('Solo el administrador del cliente puede consultar esta vista.');
$clientId=(int)($user['clientId']??$user['client_id']??0);
if (!$clientId) Response::forbidden('No hay cliente asociado a la sesión.');
if ($adminView && !Database::get("SELECT id FROM users WHERE id=? AND client_id=? AND role='admin' AND is_active=1",[(int)($user['id']??0),$clientId])) Response::forbidden('No tienes acceso a esta licencia.');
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
$publicContractFields=array_flip(['id','parent_contract_id','numero','plan_nombre','precio_mensual_base','precio_mensual','precio_anual','iva_porcentaje','max_restaurantes','fecha_contrato','fecha_inicio','fecha_fin','permanencia_meses','forma_pago','firmado','firmado_por','firmado_cargo','firmado_dni','lugar_firma','fecha_firma','incluye_appcc','incluye_consultoria','precio_appcc','precio_consultoria_mod','clausulas_adicionales','cookinup_ai_snapshot']);
$legacyContract=$contrato;
unset($legacyContract['market_snapshot']);
$contractPayload=['contrato'=>$legacyContract,'contract_money'=>$contrato?AiDocument::contractMoney($contrato):null,'contract_history'=>$contractHistory];
$details=[];
if ($adminView) {
    require_once __DIR__.'/../market/MarketSettings.php';
    header('Cache-Control: private, no-store');
    $docs=Database::all('SELECT * FROM symbio_contratos WHERE client_id=? AND firmado=1 ORDER BY fecha_inicio DESC,id DESC',[$clientId]);
    if ($contrato && (int)$contrato['firmado']!==1) $contrato=null;
    $client=Database::get('SELECT company_name,nombre_comercial,tax_id,address,postal_code,city,province,country,email FROM clients WHERE id=?',[$clientId]);
    $effectivePlan=Database::get('SELECT COALESCE(l.price_monthly,p.price_monthly) AS effective_price_monthly, COALESCE(l.price_yearly,p.price_yearly) AS effective_price_yearly FROM licenses l JOIN plans p ON p.id=l.plan_id WHERE l.id=? AND l.client_id=?',[$license['id'],$clientId]);
    $details=['client'=>$client,'license_money'=>AiDocument::licenseMoney($license+($effectivePlan??[]),$cookinupAi,$contrato), 'market_current'=>null];
    try {
        $context=getUserWithLicense((int)$user['id']);
        if (!$context || (int)($context['client_id']??0)!==$clientId || ($context['role']??null)!=='admin' || empty($context['is_active'])) {
            Response::forbidden('No tienes acceso a esta licencia.');
        }
        $settings=MarketSettings::read($clientId);
        $access=MarketSettings::access($context,true);
        $details['market_current']=[
            'library'=>$settings['library'], 'community'=>$settings['community'], 'blocked'=>$settings['blocked'],
            'can_publish_official'=>!$settings['blocked'] && $access['active_license'] && $settings['editorial'] && $access['modules']!==[],
            'access'=>$access,
        ];
    } catch (PDOException $error) {
        error_log('[MARKET] No se pudo consultar el estado para Mi licencia.');
    }
    $license=array_intersect_key($license,array_flip(['id','status','plan_name','plan_code','billing_cycle','created_at','current_period_start','current_period_end','demo_ends_at','max_users','max_restaurants','max_devices','current_users','current_restaurants','mod_products','mod_suppliers','mod_recipes','mod_menus_carta','mod_events','mod_operations','mod_inventory','mod_clients','mod_budgets','mod_appcc_registros','mod_consultoria']));
    $contractPayload=['contrato'=>$contrato?array_intersect_key($contrato,$publicContractFields)+['market_document'=>MarketSettings::decode($contrato['market_snapshot']??null)]:null,'contract_money'=>$contrato?AiDocument::contractMoney($contrato):null,'contract_history'=>array_map(static fn($doc)=>array_intersect_key($doc,$publicContractFields)+['contract_money'=>AiDocument::contractMoney($doc),'market_document'=>MarketSettings::decode($doc['market_snapshot']??null)],$docs)];
}
Response::success(['cookinup_ai'=>$cookinupAi,'license'=>$license,'daysLeft'=>$daysLeft]+$contractPayload+$details);
