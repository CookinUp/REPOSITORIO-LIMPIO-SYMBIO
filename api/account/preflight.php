<?php
require_once __DIR__.'/../config/bootstrap.php';
require_once __DIR__.'/account-data-map.php';
if($_SERVER['REQUEST_METHOD']!=='GET')Response::error('Metodo no permitido',405);
$user=Auth::authenticate();
if(($user['role']??'')!=='admin')Response::forbidden('Solo el administrador de la cuenta puede solicitar la supresion');
$clientId=(int)($user['clientId']??0);if(!$clientId)Response::error('Cliente no identificado',400);
$counts=[];
foreach(['users','restaurants','products','suppliers','base_recipes','fichas_tecnicas','cartas','menus_eventos','operativas_diarias'] as $table){
    if(AccountDataMap::tableExists($table)&&AccountDataMap::hasColumn($table,'client_id'))$counts[$table]=(int)(Database::get('SELECT COUNT(*) AS n FROM '.AccountDataMap::safeTable($table).' WHERE client_id=?',[$clientId])['n']??0);
}
$retention=[];
foreach(AccountDataMap::legalRetentionTables() as $table){
    if(AccountDataMap::tableExists($table)&&AccountDataMap::hasColumn($table,'client_id'))$retention[$table]=(int)(Database::get('SELECT COUNT(*) AS n FROM '.AccountDataMap::safeTable($table).' WHERE client_id=?',[$clientId])['n']??0);
}
$copies=AccountDataMap::signedCopiesCount($clientId);
if ($copies>0) { $counts['symbio_contrato_copias']=$copies; $retention['symbio_contrato_copias']=$copies; }
$blocking=array_sum($retention)>0;
Response::success(['canDeleteTenant'=>!$blocking,'counts'=>$counts,'legalRetention'=>$retention,'blockedByLegalRetention'=>$blocking,'requiresPassword'=>true,'confirmation'=>'ELIMINAR']);
