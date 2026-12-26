<?php

declare(strict_types=1);
require_once __DIR__.'/../config/bootstrap.php';
require_once __DIR__.'/AiEntitlement.php';
header('Cache-Control: private, no-store');
if (($_SERVER['REQUEST_METHOD']??'')!=='GET') Response::error('Método no permitido.',405);
[$client,$id,$user]=AiEntitlement::actor();
if (Auth::isDemoLicense($user)) Response::success(['enabled'=>false,'can_request_contract'=>false,'contract_active'=>false,'demo'=>true]);
try {
    $e=AiEntitlement::get($client,$user);
    if (!$e) {
        $contract=Database::get('SELECT status FROM ai_entitlements WHERE client_id=?',[$client]);
        $status=$contract['status']??'not_contracted';
        Response::success(['enabled'=>false,'can_request_contract'=>$status==='not_contracted','contract_active'=>$status==='active']);
    }
    $at=AiEntitlement::clock(); $c=AiEntitlement::counts($client,$at);
    $m=(int)$e['monthly_limit']; $d=(int)$e['daily_limit']; $used=(int)$c['month_used']; $day=(int)$c['day_used'];
    Response::success(['enabled'=>true,'month_used'=>$used,'month_limit'=>$m,'month_remaining'=>max(0,$m-$used),'day_remaining'=>max(0,$d-$day),'reset'=>$at->modify('first day of next month')->format('Y-m-d'),'warn'=>$used*5 >= $m*4 || $day*5 >= $d*4]);
} catch(Throwable $error) { Response::error('No se pudo comprobar la cuota.',503); }
