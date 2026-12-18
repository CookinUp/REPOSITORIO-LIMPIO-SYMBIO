<?php
require_once __DIR__.'/../config/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='GET')Response::error('Metodo no permitido',405);
$user=Auth::requireSuperAdmin();
$clientId=(int)($_GET['clientId']??0);if(!$clientId)Response::error('ID de cliente requerido',400);

$client=Database::get('SELECT * FROM clients WHERE id=?',[$clientId]);
if(!$client)Response::notFound('Cliente no encontrado');

$license=Database::get("SELECT l.*,p.name as plan_name,p.code as plan_code,p.max_users,COALESCE(l.max_restaurants,p.max_restaurants) as effective_max_restaurants,COALESCE(l.price_monthly,p.price_monthly) as effective_price_monthly,COALESCE(l.price_yearly,p.price_yearly) as effective_price_yearly FROM licenses l JOIN plans p ON l.plan_id=p.id WHERE l.client_id=? ORDER BY l.created_at DESC LIMIT 1",[$clientId]);

require_once __DIR__.'/cookinup-ai-document.php';
$cookinupAi=AiDocument::current($clientId);
$contract=null;$contractDiscrepancies=[];$contractMoney=null;$licenseMoney=null;
try{
    [$contract,$contractHistory]=AiDocument::contractSelection($clientId);
    $contractMoney=$contract?AiDocument::contractMoney($contract):null;
    $licenseMoney=$license?AiDocument::licenseMoney($license,$cookinupAi,$contract):null;
    if($contract&&$license){
        $addDiscrepancy=function(string $field,string $label,$licenseValue,$contractValue)use(&$contractDiscrepancies):void{
            if($contractValue===null||$contractValue==='')return;
            $contractDiscrepancies[]=['field'=>$field,'label'=>$label,'licenseValue'=>$licenseValue,'contractValue'=>$contractValue];
        };
        $normalize=fn($value)=>mb_strtolower(trim(preg_replace('/\s+/u',' ',(string)$value)),'UTF-8');
        $moneyDifferent=fn($a,$b)=>abs((float)$a-(float)$b)>0.009;
        $dateOnly=fn($value)=>$value?substr((string)$value,0,10):null;

        if(!empty($contract['license_id'])&&(int)$contract['license_id']!==(int)$license['id'])$addDiscrepancy('license_id','Licencia vinculada',(int)$license['id'],(int)$contract['license_id']);
        if(!empty($contract['plan_nombre'])&&$normalize($contract['plan_nombre'])!==$normalize($license['plan_name']))$addDiscrepancy('plan','Plan',$license['plan_name'],$contract['plan_nombre']);
        foreach (['monthly'=>'mensual','annual'=>'anual'] as $key=>$label) {
            $left=$licenseMoney[$key]; $right=$contractMoney[$key];
            if ($left!==null && $right!==null && $moneyDifferent($left,$right)) $addDiscrepancy('price_'.$key,'Total '.$label.' sin IVA (con complementos)',$left,$right);
        }
        if($contract['max_restaurantes']!==null&&(int)$license['effective_max_restaurants']!==(int)$contract['max_restaurantes'])$addDiscrepancy('max_restaurants','Máximo de restaurantes',$license['effective_max_restaurants'],$contract['max_restaurantes']);
        if($contract['incluye_appcc']!==null&&(int)($license['mod_appcc_registros']??0)!==(int)$contract['incluye_appcc'])$addDiscrepancy('appcc','Módulo APPCC',(int)($license['mod_appcc_registros']??0),(int)$contract['incluye_appcc']);
        if($contract['incluye_consultoria']!==null&&(int)($license['mod_consultoria']??0)!==(int)$contract['incluye_consultoria'])$addDiscrepancy('consultoria','Módulo Consultoría',(int)($license['mod_consultoria']??0),(int)$contract['incluye_consultoria']);
        if(!empty($contract['fecha_inicio'])&&$dateOnly($license['current_period_start'])!==$dateOnly($contract['fecha_inicio']))$addDiscrepancy('start_date','Fecha de inicio',$dateOnly($license['current_period_start']),$dateOnly($contract['fecha_inicio']));
        if(!empty($contract['fecha_fin'])&&$dateOnly($license['current_period_end'])!==$dateOnly($contract['fecha_fin']))$addDiscrepancy('end_date','Fecha de fin',$dateOnly($license['current_period_end']),$dateOnly($contract['fecha_fin']));
    }
}catch(Throwable $e){error_log('[LICENSE_CONTRACT_DETAIL] '.$e->getMessage());}

$users=Database::all("SELECT u.id,u.first_name,u.last_name,u.email,u.role,u.phone,u.avatar_url,u.is_active,u.email_verified,u.last_login_at,u.created_at,r.name as restaurant_name FROM users u LEFT JOIN restaurants r ON u.restaurant_id=r.id WHERE u.client_id=? ORDER BY u.role,u.first_name",[$clientId]);
$restaurants=Database::all("SELECT r.id,r.name,r.address,r.city,r.province,r.phone,r.email,r.website,r.capacity_diners,r.is_active FROM restaurants r WHERE r.client_id=? ORDER BY r.name",[$clientId]);
$businessClients=Database::all("SELECT id,name,nif,email,phone,city,country FROM business_clients WHERE client_id=? ORDER BY name",[$clientId]);

$stats=[
    'total_suppliers'=>(int)(Database::get('SELECT COUNT(*) as cnt FROM suppliers WHERE client_id=? AND is_active=1',[$clientId])['cnt']??0),
    'total_products'=>(int)(Database::get('SELECT COUNT(*) as cnt FROM products WHERE client_id=? AND is_active=1',[$clientId])['cnt']??0),
    'total_recipes'=>(int)(Database::get('SELECT COUNT(*) as cnt FROM base_recipes WHERE client_id=? AND is_active=1',[$clientId])['cnt']??0),
    'total_fichas'=>(int)(Database::get('SELECT COUNT(*) as cnt FROM fichas_tecnicas WHERE client_id=? AND is_active=1',[$clientId])['cnt']??0),
    'total_cartas'=>(int)(Database::get('SELECT COUNT(*) as cnt FROM cartas WHERE client_id=? AND is_active=1',[$clientId])['cnt']??0),
    'total_menus'=>(int)(Database::get('SELECT COUNT(*) as cnt FROM menus_eventos WHERE client_id=? AND is_active=1',[$clientId])['cnt']??0),
    'total_restaurants'=>count($restaurants),'total_users'=>count($users),
];

Response::success(['cookinup_ai'=>$cookinupAi,'client'=>$client,'license'=>$license,'contract'=>$contract,'contract_money'=>$contractMoney,'license_money'=>$licenseMoney,'contract_history'=>$contractHistory??[],'contractDiscrepancies'=>$contractDiscrepancies,'users'=>$users,'restaurants'=>$restaurants,'businessClients'=>$businessClients,'stats'=>$stats]);
