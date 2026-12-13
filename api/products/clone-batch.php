<?php
require_once __DIR__.'/../config/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST')Response::error('Metodo no permitido',405);
$user=Auth::requireAdmin();Auth::requireActiveLicense($user);Auth::requireModule($user,'products');Auth::blockIfReadOnly();
$clientId=(int)($user['clientId']??$user['client_id']??0);if(!$clientId)Response::error('Cliente no identificado',400);
$body=getBody();$ids=$body['ids']??[];if(!is_array($ids)||empty($ids))Response::error('IDs requeridos',400);
$ids=array_values(array_unique(array_filter(array_map('intval',$ids))));if(empty($ids))Response::error('IDs no validos',422);if(count($ids)>100)Response::error('Maximo 100 productos por lote',422);
$marks=implode(',',array_fill(0,count($ids),'?'));
$products=Database::all("SELECT * FROM products WHERE id IN ($marks) AND client_id IS NULL AND is_active=1 AND is_semi_processed=0 ORDER BY id",$ids);
$found=array_fill_keys(array_map(fn($product)=>(int)$product['id'],$products),true);$missing=array_values(array_filter($ids,fn($id)=>!isset($found[$id])));if($missing)Response::error('El lote contiene productos no globales o no disponibles',422);
$copied=0;$skipped=0;Database::beginTransaction();
try{
    foreach($products as $product){
        $existing=Database::get('SELECT id FROM products WHERE client_id=? AND name=? AND is_active=1 LIMIT 1',[$clientId,$product['name']]);if($existing){$skipped++;continue;}
        $supplierId=!empty($product['supplier_id'])?(int)$product['supplier_id']:null;if($supplierId&&!Database::get('SELECT id FROM suppliers WHERE id=? AND client_id IS NULL AND is_active=1',[$supplierId]))$supplierId=null;
        Database::run("INSERT INTO products (client_id,family_id,supplier_id,name,conservation_code,unit,format_quantity,format_unit,purchase_cost,waste_percent,unit_cost,net_weight,real_unit_cost,vat_rate,price_with_vat,is_vegan,is_semi_processed,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",[$clientId,$product['family_id'],$supplierId,$product['name'],$product['conservation_code'],$product['unit'],$product['format_quantity'],$product['format_unit'],$product['purchase_cost'],$product['waste_percent'],$product['unit_cost'],$product['net_weight'],$product['real_unit_cost'],$product['vat_rate'],$product['price_with_vat'],$product['is_vegan'],0,$product['notes'],$user['email']]);
        $newId=(int)Database::lastInsertId();$allergens=Database::all('SELECT allergen_id,contains,traces,may_contain FROM product_allergens WHERE product_id=?',[$product['id']]);foreach($allergens as $allergen)Database::run('INSERT INTO product_allergens (product_id,allergen_id,contains,traces,may_contain) VALUES (?,?,?,?,?)',[$newId,$allergen['allergen_id'],$allergen['contains'],$allergen['traces'],$allergen['may_contain']]);$copied++;
    }
    Database::commit();
}catch(Throwable $e){Database::rollback();error_log('[PRODUCT_CLONE_BATCH] '.$e->getMessage());Response::error('No se pudo copiar el lote. No se ha importado ningun producto de este lote.',500);}
logActivity($user['id'],$clientId,'clone_products_batch','product',null,"Copiados: $copied; omitidos: $skipped");
Response::success(['copied'=>$copied,'skipped'=>$skipped,'processed'=>count($products)],"$copied productos copiados".($skipped>0?" · $skipped ya existian":''));
