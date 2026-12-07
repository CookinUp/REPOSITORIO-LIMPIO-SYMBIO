<?php
require_once __DIR__.'/../config/bootstrap.php';
$method=$_SERVER['REQUEST_METHOD'];$user=Auth::authenticate();Auth::requireActiveLicense($user);
$id=(int)($_GET['id']??0);if(!$id)Response::error('ID de cliente requerido',400);$clientId=(int)$user['clientId'];

if($method==='GET'){
    $client=Database::get('SELECT * FROM business_clients WHERE id=? AND client_id=? AND is_active=1',[$id,$clientId]);
    if(!$client)Response::notFound('Cliente no encontrado');
    $restaurants=Database::all('SELECT id,name,city,province,logo_url FROM restaurants WHERE business_client_id=? AND client_id=? AND is_active=1 ORDER BY name',[$id,$clientId]);
    Response::success(['client'=>$client,'restaurants'=>$restaurants]);
}

if($method==='PUT'){
    Auth::requireAdmin();Auth::blockIfReadOnly();
    $client=Database::get('SELECT * FROM business_clients WHERE id=? AND client_id=? AND is_active=1',[$id,$clientId]);
    if(!$client)Response::notFound('Cliente no encontrado');
    $body=getBody();
    Database::run("UPDATE business_clients SET nif=?,name=?,address=?,postal_code=?,city=?,province=?,country=?,phone=?,email=?,website=?,contact_name=?,contact_role=?,contact_phone=?,contact_email=?,payment_method=?,applies_vat=?,vat_rate=?,notes=?,updated_at=NOW() WHERE id=?",[(string)($body['nif']??$client['nif']??''),(string)($body['name']??$client['name']??''),(string)($body['address']??$client['address']??''),(string)($body['postalCode']??$client['postal_code']??''),(string)($body['city']??$client['city']??''),(string)($body['province']??$client['province']??''),(string)($body['country']??$client['country']??'España'),(string)($body['phone']??$client['phone']??''),(string)($body['email']??$client['email']??''),(string)($body['website']??$client['website']??''),(string)($body['contactName']??$client['contact_name']??''),(string)($body['contactRole']??$client['contact_role']??''),(string)($body['contactPhone']??$client['contact_phone']??''),(string)($body['contactEmail']??$client['contact_email']??''),(string)($body['paymentMethod']??$client['payment_method']??''),isset($body['appliesVat'])?(int)$body['appliesVat']:$client['applies_vat'],!empty($body['vatRate'])?(float)$body['vatRate']:$client['vat_rate'],(string)($body['notes']??$client['notes']??''),$id]);
    logActivity($user['id'],$clientId,'update_business_client','business_client',$id);
    Response::success([],'Cliente actualizado correctamente');
}

if($method==='DELETE'){
    Auth::requireAdmin();Auth::blockIfReadOnly();$hard=(int)getParam('hard',0);
    $client=Database::get('SELECT * FROM business_clients WHERE id=? AND client_id=?',[$id,$clientId]);
    if(!$client)Response::notFound('Cliente no encontrado');
    if(!$hard){Database::run('UPDATE business_clients SET is_active=0,updated_at=NOW() WHERE id=?',[$id]);logActivity($user['id'],$clientId,'archive_business_client','business_client',$id);Response::success(['archived'=>true],'Cliente archivado');}
    if((int)$client['is_active']===1)Response::error('Archiva el cliente antes de eliminarlo definitivamente',409);
    $deps=(int)(Database::get('SELECT (SELECT COUNT(*) FROM restaurants WHERE business_client_id=?)+(SELECT COUNT(*) FROM cartas WHERE business_client_id=?)+(SELECT COUNT(*) FROM menus_eventos WHERE business_client_id=?) AS cnt',[$id,$id,$id])['cnt']??0);
    if($deps>0)Response::error("No se puede eliminar definitivamente: tiene $deps registros relacionados",409);
    try{Database::run('DELETE FROM business_clients WHERE id=? AND client_id=?',[$id,$clientId]);}catch(Throwable $e){Response::error('No se puede eliminar definitivamente por relaciones existentes',409);}
    logActivity($user['id'],$clientId,'hard_delete_business_client','business_client',$id);Response::success(['deleted'=>true],'Cliente eliminado definitivamente');
}
Response::error('Metodo no permitido',405);
