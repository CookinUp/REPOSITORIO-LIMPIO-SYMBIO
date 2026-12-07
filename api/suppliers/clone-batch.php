<?php
require_once __DIR__.'/../config/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST')Response::error('Metodo no permitido',405);
$user=Auth::requireAdmin();Auth::requireActiveLicense($user);Auth::blockIfReadOnly();
$clientId=(int)($user['clientId']??$user['client_id']??0);
$body=getBody();
$ids=$body['ids']??[];
if(empty($ids)||!is_array($ids))Response::error('IDs requeridos',400);

$copied=0;$skipped=0;$errors=[];
foreach($ids as $rawId){
    $id=(int)$rawId;if(!$id)continue;
    $supplier=Database::get('SELECT * FROM suppliers WHERE id=? AND (client_id IS NULL OR client_id=?) AND is_active=1',[$id,$clientId]);
    if(!$supplier){$errors[]=$id;continue;}
    // Verificar si ya existe una copia
    $existing=Database::get('SELECT id FROM suppliers WHERE client_id=? AND name=? AND is_active=1',[$clientId,$supplier['name']]);
    if($existing){$skipped++;continue;}
    Database::run("INSERT INTO suppliers (client_id,cif,name,products_desc,phone,address,postal_code,city,province,country,fax,email,website,contact_name,contact_phone,contact_email,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
        [$clientId,$supplier['cif'],$supplier['name'],$supplier['products_desc'],$supplier['phone'],$supplier['address'],$supplier['postal_code'],$supplier['city'],$supplier['province'],$supplier['country'],$supplier['fax'],$supplier['email'],$supplier['website'],$supplier['contact_name'],$supplier['contact_phone'],$supplier['contact_email'],$supplier['notes'],$user['email']]);
    $copied++;
}
$msg="$copied proveedores copiados".($skipped>0?" · $skipped ya existían":'');
Response::success(['copied'=>$copied,'skipped'=>$skipped],$msg);
