<?php
require_once __DIR__.'/../config/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST')Response::error('Metodo no permitido',405);
$user=Auth::requireAdmin();Auth::requireActiveLicense($user);Auth::blockIfReadOnly();
$clientId=(int)($user['clientId']??$user['client_id']??0);if(!$clientId)Response::error('Error: cliente no identificado',400);
$id=(int)($_GET['id']??0);if(!$id)Response::error('ID de proveedor requerido',400);
$supplier=Database::get('SELECT * FROM suppliers WHERE id=? AND client_id IS NULL AND is_active=1',[$id]);if(!$supplier)Response::notFound('Proveedor global no encontrado');
$existing=Database::get('SELECT id FROM suppliers WHERE name=? AND client_id=?',[$supplier['name'],$clientId]);if($existing)Response::error('Ya tienes este proveedor en tu lista (id: '.$existing['id'].')',409);
Database::run("INSERT INTO suppliers (client_id,cif,name,products_desc,phone,address,postal_code,city,province,country,fax,email,website,contact_name,contact_phone,contact_email,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",[$clientId,$supplier['cif'],$supplier['name'],$supplier['products_desc'],$supplier['phone'],$supplier['address'],$supplier['postal_code'],$supplier['city'],$supplier['province'],$supplier['country'],$supplier['fax'],$supplier['email'],$supplier['website'],$supplier['contact_name'],$supplier['contact_phone'],$supplier['contact_email'],$supplier['notes'].' (Copiado de catálogo global)',$user['email']]);
$newId=(int)Database::lastInsertId();logActivity($user['id'],$clientId,'clone_supplier','supplier',$newId,"Clonado desde global id=$id");
Response::success(['id'=>$newId],'Proveedor copiado a tu lista correctamente. Ya puedes editarlo.');
