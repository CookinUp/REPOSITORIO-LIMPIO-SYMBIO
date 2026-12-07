<?php
require_once __DIR__.'/../config/bootstrap.php';
$method=$_SERVER['REQUEST_METHOD'];$user=Auth::authenticate();Auth::requireActiveLicense($user);
$clientId=(int)($user['clientId']??$user['client_id']??0);
if($method==='GET'){
    $search=getParam('search','');$page=max(1,(int)getParam('page',1));$limit=min(200,max(1,(int)getParam('limit',25)));$offset=($page-1)*$limit;$type=getParam('type','all');
    if($type==='own'){$where='WHERE s.is_active=1 AND s.client_id=?';$params=[$clientId];}
    elseif($type==='global'){$where='WHERE s.is_active=1 AND s.client_id IS NULL';$params=[];}
    else{$where='WHERE s.is_active=1 AND (s.client_id IS NULL OR s.client_id=?)';$params=[$clientId];}
    if($search){$where.=' AND (s.name LIKE ? OR s.cif LIKE ? OR s.city LIKE ? OR s.products_desc LIKE ?)';$params[]="%$search%";$params[]="%$search%";$params[]="%$search%";$params[]="%$search%";}
    $suppliers=Database::all("SELECT s.id,s.cif,s.name,s.products_desc,s.phone,s.address,s.postal_code,s.city,s.province,s.country,s.email,s.website,s.contact_name,s.contact_phone,s.contact_email,s.logo_url,s.notes,s.is_active,s.created_at,s.client_id,(SELECT COUNT(*) FROM products p WHERE p.supplier_id=s.id AND p.client_id=?) as product_count FROM suppliers s $where ORDER BY s.client_id IS NULL ASC, s.name ASC LIMIT $limit OFFSET $offset",array_merge([$clientId],$params));
    $total=Database::get("SELECT COUNT(*) as cnt FROM suppliers s $where",$params);
    Response::success(['suppliers'=>$suppliers,'total'=>(int)$total['cnt'],'page'=>$page,'limit'=>$limit]);
}
if($method==='POST'){
    Auth::requireAdmin();Auth::blockIfReadOnly();
    $body=getBody();$name=sanitize($body['name']??'');if(!$name)Response::error('El nombre del proveedor es requerido',400);
    if(!$clientId)Response::error('Error: cliente no identificado',400);
    Database::run("INSERT INTO suppliers (client_id,cif,name,products_desc,phone,address,postal_code,city,province,country,fax,email,website,contact_name,contact_phone,contact_email,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",[$clientId,sanitize($body['cif']??''),$name,sanitize($body['productsDesc']??''),sanitize($body['phone']??''),sanitize($body['address']??''),sanitize($body['postalCode']??''),sanitize($body['city']??''),sanitize($body['province']??''),sanitize($body['country']??'España'),sanitize($body['fax']??''),sanitize($body['email']??''),sanitize($body['website']??''),sanitize($body['contactName']??''),sanitize($body['contactPhone']??''),sanitize($body['contactEmail']??''),sanitize($body['notes']??''),$user['email']]);
    $newId=(int)Database::lastInsertId();logActivity($user['id'],$clientId,'create_supplier','supplier',$newId);
    Response::success(['id'=>$newId],'Proveedor creado correctamente',201);
}
Response::error('Metodo no permitido',405);
