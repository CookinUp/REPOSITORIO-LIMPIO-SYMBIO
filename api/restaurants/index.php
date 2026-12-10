<?php
require_once __DIR__.'/../config/bootstrap.php';
$method=$_SERVER['REQUEST_METHOD'];$user=Auth::authenticate();Auth::requireActiveLicense($user);
$clientId=(int)($user['clientId']??$user['client_id']??0);

if($method==='GET'){
    $search=getParam('search','');$page=max(1,(int)getParam('page',1));$limit=min(100,max(1,(int)getParam('limit',20)));$offset=($page-1)*$limit;
    $where='WHERE r.client_id=? AND r.is_active=1';$params=[$clientId];
    if($search){$where.=' AND (r.name LIKE ? OR r.company_name LIKE ? OR r.city LIKE ?)';$params[]="%$search%";$params[]="%$search%";$params[]="%$search%";}
    $restaurants=Database::all("SELECT r.*,bc.name as business_client_name,(SELECT COUNT(*) FROM restaurant_spaces rs WHERE rs.restaurant_id=r.id) as space_count FROM restaurants r LEFT JOIN business_clients bc ON r.business_client_id=bc.id $where ORDER BY r.name ASC LIMIT $limit OFFSET $offset",$params);
    $total=Database::get("SELECT COUNT(*) as cnt FROM restaurants r $where",$params);
    Response::success(['restaurants'=>$restaurants,'total'=>(int)$total['cnt'],'page'=>$page,'limit'=>$limit]);
}

if($method==='POST'){
    Auth::requireAdmin();Auth::blockIfReadOnly();
    $body=getBody();$name=sanitize($body['name']??'');if(!$name)Response::error('El nombre del restaurante es requerido',400);
    // Verificar límite de restaurantes: primero override de licencia, luego del plan
    $license=Database::get('SELECT l.max_restaurants as lic_max, p.max_restaurants as plan_max FROM licenses l JOIN plans p ON l.plan_id=p.id WHERE l.client_id=? ORDER BY l.created_at DESC LIMIT 1',[$clientId]);
    $maxRest=$license['lic_max']!==null?(int)$license['lic_max']:(int)($license['plan_max']??1);
    $currentCount=Database::get('SELECT COUNT(*) as cnt FROM restaurants WHERE client_id=? AND is_active=1',[$clientId]);
    if($maxRest!==-1&&(int)$currentCount['cnt']>=$maxRest)Response::error("Has alcanzado el límite de $maxRest restaurante(s) de tu plan.",403,'RESTAURANT_LIMIT_REACHED');
    $uuid=generateUuid();
    $licenseId=Database::get('SELECT id FROM licenses WHERE client_id=? ORDER BY created_at DESC LIMIT 1',[$clientId]);
    if(!$licenseId)Response::error('Licencia no encontrada',400);
    $esTemporada=!empty($body['esTemporada'])?1:0;
    $fechaAperturaTemporada=$esTemporada&&!empty($body['fechaAperturaTemporada'])?$body['fechaAperturaTemporada']:null;
    $fechaCierreTemporada=$esTemporada&&!empty($body['fechaCierreTemporada'])?$body['fechaCierreTemporada']:null;
    Database::beginTransaction();
    try{
        Database::run("INSERT INTO restaurants (uuid,client_id,license_id,business_client_id,name,company_name,legal_name,tax_id,address,postal_code,city,province,country,phone,email,website,contact_name,contact_phone,contact_role,description,es_temporada,fecha_apertura_temporada,fecha_cierre_temporada,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",[$uuid,$clientId,$licenseId['id'],!empty($body['businessClientId'])?(int)$body['businessClientId']:null,$name,sanitize($body['companyName']??''),sanitize($body['legalName']??''),sanitize($body['taxId']??''),sanitize($body['address']??''),sanitize($body['postalCode']??''),sanitize($body['city']??''),sanitize($body['province']??''),sanitize($body['country']??'España'),sanitize($body['phone']??''),sanitize($body['email']??''),sanitize($body['website']??''),sanitize($body['contactName']??''),sanitize($body['contactPhone']??''),sanitize($body['contactRole']??''),sanitize($body['description']??''),$esTemporada,$fechaAperturaTemporada,$fechaCierreTemporada,$user['email']]);
        $newId=(int)Database::lastInsertId();
        if(isset($body['spaces'])&&is_array($body['spaces']))foreach($body['spaces'] as $space){
            if(empty($space['spaceTypeId']))continue;
            Database::run("INSERT INTO restaurant_spaces (restaurant_id,space_type_id,name,m2,assignable) VALUES (?,?,?,?,?)",[$newId,(int)$space['spaceTypeId'],sanitize($space['name']??''),(float)($space['m2']??0),!empty($space['assignable'])?1:0]);
        }
        Database::commit();
        logActivity($user['id'],$clientId,'create_restaurant','restaurant',$newId);
        Response::success(['id'=>$newId],'Restaurante creado correctamente',201);
    }catch(Throwable $e){Database::rollback();error_log('[RESTAURANT_CREATE] '.$e->getMessage());Response::error('No se pudo crear el restaurante',500);}
}
Response::error('Metodo no permitido',405);
