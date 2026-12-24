<?php
require_once __DIR__.'/../config/bootstrap.php';
$user=Auth::authenticate();
if($user['role']!=='superadmin')Response::forbidden('Solo superadmin');
$method=$_SERVER['REQUEST_METHOD'];
require_once __DIR__.'/../licenses/cookinup-ai-document.php';
require_once __DIR__.'/../market/MarketSettings.php';
if(in_array($method,['POST','PUT'],true) && !Database::get("SELECT id FROM users WHERE id=? AND is_active=1 AND role='superadmin'",[(int)$user['id']])) Response::forbidden('Solo SuperAdmin');
function contractAi(array $body, ?array $old=null): ?string {
    $client=(int)($body['clientId']??0); $license=(int)($body['licenseId']??0);
    if ($client<1) Response::error('Selecciona un cliente.',422);
    $linked=$license ? Database::get('SELECT l.id,p.code FROM licenses l JOIN plans p ON p.id=l.plan_id WHERE l.id=? AND l.client_id=?',[$license,$client]) : null;
    if ($license && !$linked) Response::error('La licencia vinculada no pertenece al cliente seleccionado.',422);
    if (!empty($body['incluyeConsultoria']) && ($linked['code']??null)!=='empresa_premium') Response::error('Consultoría solo está disponible con una licencia Enterprise vinculada.',422);
    if (!array_key_exists('includeCookinupAi',$body)) {
        if (($old['cookinup_ai_snapshot']??null) && $client!==(int)$old['client_id']) Response::error('No se puede transferir el complemento de otro cliente.',422);
        return $old['cookinup_ai_snapshot']??null;
    }
    if (!empty($body['firmado'])) Response::error('Guarda y revisa el borrador antes de firmarlo.',422);
    try { return AiDocument::snapshot($client,$body['includeCookinupAi'],false); }
    catch(InvalidArgumentException $error) { Response::error($error->getMessage(),422); }
}


function contractMarketChange(array $body, ?array $old = null): array {
    $action = $body['marketAction'] ?? 'keep';
    if (!in_array($action, ['keep', 'capture', 'remove'], true)) Response::error('Selección de Market no válida.', 422);
    if ($action === 'keep') {
        if (($old['market_snapshot'] ?? null) !== null && (int)$old['client_id'] !== (int)$body['clientId']) {
            Response::error('Retira la instantánea de Market antes de cambiar el cliente.', 422);
        }
        return [];
    }
    if (!empty($body['firmado'])) Response::error('Guarda y revisa el borrador con el cambio de Market antes de firmarlo.', 422);
    try {
        // Solo se captura la configuración de la organización. No concede acceso ni cambia el contrato económico.
        if ($action === 'capture' && !Database::get('SELECT id FROM clients WHERE id=?', [(int)$body['clientId']])) {
            Response::notFound('Cliente no encontrado.');
        }
        Database::get('SELECT market_snapshot FROM symbio_contratos WHERE 1=0');
    } catch (PDOException $error) {
        error_log('[MARKET] No se pudo comprobar la columna de documentos.');
        if (($error->errorInfo[0] ?? (string)$error->getCode()) === '42S22') {
            Response::error('Falta la migración de Market para contratos en este entorno. Puedes guardar el borrador sin incluir Market, o pedir que apliquen la migración y volver a intentarlo.', 503, 'MARKET_DOCUMENT_SCHEMA');
        }
        Response::error('No se pudo comprobar el almacenamiento de Market. Reintenta o guarda el borrador sin aplicar cambios de Market.', 503, 'MARKET_DOCUMENT_STORAGE');
    }
    try {
        return [$action === 'capture' ? MarketSettings::capture((int)$body['clientId']) : null];
    } catch (PDOException $error) {
        error_log('[MARKET] No se pudo leer la configuración para el documento.');
        Response::error('No se pudieron consultar las preferencias de Market. Reintenta o guarda el borrador sin incluir estos datos.', 503, 'MARKET_DOCUMENT_READ');
    }
}

function contractDates(array $body): array {
    foreach (['fechaContrato','fechaInicio','fechaFin','fechaFirma'] as $key) {
        $v=$body[$key]??null;
        if ($v===null || $v==='') { $body[$key]=null; continue; }
        if (!is_string($v)||!preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/',$v,$m)||!checkdate((int)$m[2],(int)$m[3],(int)$m[1])) Response::error('Fecha no válida: '.$key,422);
    }
    if ($body['fechaFin'] && $body['fechaInicio'] && $body['fechaFin']<$body['fechaInicio']) Response::error('El fin no puede ser anterior al inicio.',422);
    foreach (['precioMensualBase','precioMensual','precioAnual','precioAppcc','precioConsultoriaMod','ivaPorcentaje'] as $key) {
        if (($body[$key]??null)==='') $body[$key]=null;
    }
    if (array_key_exists('permanenciaMeses',$body)) {
        $months=filter_var($body['permanenciaMeses'],FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>2147483647]]);
        if ($months===false) Response::error('La permanencia debe ser un número entero de meses, desde 0.',422);
        $body['permanenciaMeses']=$months;
    }
    return $body;
}

function nextNumero(){
    $year=date('Y');
    $last=Database::get("SELECT numero FROM symbio_contratos WHERE numero LIKE ? ORDER BY id DESC LIMIT 1",["SYM-$year-%"]);
    if($last){$n=(int)substr($last['numero'],-3)+1;}else{$n=1;}
    return "SYM-$year-".str_pad($n,3,'0',STR_PAD_LEFT);
}

if($method==='GET'){
    $id=getParam('id','');
    if($id&&is_numeric($id)){
        $c=Database::get("SELECT sc.*,c.company_name,c.nombre_comercial,c.tax_id,c.address,c.city,c.province,c.postal_code,c.country,c.phone,c.email,c.logo_url FROM symbio_contratos sc LEFT JOIN clients c ON sc.client_id=c.id WHERE sc.id=?",[(int)$id]);
        if(!$c)Response::notFound('Contrato no encontrado');
        Response::success(['contrato'=>$c]);
    }
    $clientId=getParam('client_id','');
    $firmado=getParam('firmado','');
    $search=getParam('search','');
    $page=max(1,(int)getParam('page',1));
    $limit=20;$offset=($page-1)*$limit;
    $where='WHERE 1=1';$params=[];
    if($clientId){$where.=' AND sc.client_id=?';$params[]=(int)$clientId;}
    if($firmado!==''){$where.=' AND sc.firmado=?';$params[]=(int)$firmado;}
    if($search){$where.=' AND (sc.numero LIKE ? OR c.company_name LIKE ?)';$params[]="%$search%";$params[]="%$search%";}
    $total=Database::get("SELECT COUNT(*) as n FROM symbio_contratos sc LEFT JOIN clients c ON sc.client_id=c.id $where",$params)['n'];
    $contratos=Database::all("SELECT sc.*,c.company_name FROM symbio_contratos sc LEFT JOIN clients c ON sc.client_id=c.id $where ORDER BY sc.created_at DESC LIMIT $limit OFFSET $offset",$params);
    Response::success(['contratos'=>$contratos,'total'=>$total,'page'=>$page,'pages'=>ceil($total/$limit)]);
}

if($method==='POST'){
    $body=contractDates(getBody());
    $parentId=(int)($body['parentContractId']??0);
    if ($parentId) {
        $parent=Database::get('SELECT id,client_id,firmado,parent_contract_id FROM symbio_contratos WHERE id=?',[$parentId]);
        if (!$parent || (int)$parent['client_id']!==(int)($body['clientId']??0) || (int)$parent['firmado']!==1 || $parent['parent_contract_id']!==null) Response::error('El anexo requiere un contrato original firmado del mismo cliente.',422);
        if (!empty($body['firmado'])) Response::error('Guarda y revisa el borrador del anexo antes de firmarlo.',422);
    }
    $snapshot=contractAi($body);
    if ($parentId && !array_key_exists('includeCookinupAi',$body)) {
        $sourceId=(int)($body['sourceContractId']??$parentId);
        $source=Database::get('SELECT id,cookinup_ai_snapshot FROM symbio_contratos WHERE client_id=? AND firmado=1 AND id=? AND (id=? OR parent_contract_id=?)',[(int)$body['clientId'],$sourceId,$parentId,$parentId]);
        if (!$source) Response::error('El documento de origen del anexo no es válido.',422);
        $snapshot=$source['cookinup_ai_snapshot']??null;
    }
    $market=contractMarketChange($body);
    $marketColumn=$market?',market_snapshot':'';
    $marketPlaceholder=$market?',?':'';
    $numero=nextNumero();
    try {
        Database::run("INSERT INTO symbio_contratos (numero,client_id,license_id,fecha_contrato,fecha_inicio,fecha_fin,plan_nombre,precio_mensual_base,precio_mensual,precio_anual,iva_porcentaje,max_restaurantes,incluye_appcc,incluye_consultoria,precio_appcc,precio_consultoria_mod,permanencia_meses,forma_pago,firmado,fecha_firma,firmado_por,firmado_cargo,firmado_dni,lugar_firma,notas,clausulas_adicionales,created_by,cookinup_ai_snapshot,parent_contract_id{$marketColumn}) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?{$marketPlaceholder})",
        [$numero,(int)($body['clientId']??0),!empty($body['licenseId'])?(int)$body['licenseId']:null,
         $body['fechaContrato']??date('Y-m-d'),$body['fechaInicio']??null,$body['fechaFin']??null,
         sanitize($body['planNombre']??''),$body['precioMensualBase']??null,$body['precioMensual']??null,$body['precioAnual']??null,
         $body['ivaPorcentaje']??21,
         !empty($body['maxRestaurantes'])?(int)$body['maxRestaurantes']:null,
         (int)($body['incluyeAppcc']??0),(int)($body['incluyeConsultoria']??0),
         $body['precioAppcc']??25,$body['precioConsultoriaMod']??18,
         (int)($body['permanenciaMeses']??12),sanitize($body['formaPago']??'Transferencia bancaria'),
         (int)($body['firmado']??0),$body['fechaFirma']??null,sanitize($body['firmadoPor']??''),
         sanitize($body['firmadoCargo']??''),sanitize($body['firmadoDni']??''),sanitize($body['lugarFirma']??''),
         sanitize($body['notas']??''),sanitize($body['clausulasAdicionales']??''),
         $user['email']??'superadmin',$snapshot,$parentId?:null,...$market]);
    } catch (PDOException $error) {
        error_log('[CONTRATOS] No se pudo crear el contrato. SQLSTATE: '.($error->errorInfo[0]??$error->getCode()));
        Response::error('No se pudo guardar el contrato. El formulario conserva tus cambios. Reintenta o comunica el código a soporte.', 503, 'CONTRACT_CREATE_FAILED');
    }
    $newId=(int)Database::lastInsertId();
    Response::success(['id'=>$newId,'numero'=>$numero],'Contrato creado',201);
}

if($method==='PUT'){
    $id=(int)($_GET['id']??0);if(!$id)Response::error('ID requerido',400);
    $body=contractDates(getBody());
    $old=Database::get('SELECT * FROM symbio_contratos WHERE id=?',[$id]);
    if(!$old)Response::notFound('Contrato no encontrado');
    if((int)$old['firmado']===1) Response::error('El contrato firmado no se puede modificar.',409);
    if (!empty($body['firmado']) && ($old['market_snapshot']??null)!==($body['expectedMarketSnapshot']??null)) {
        Response::error('La información de Market cambió. Vuelve a abrir el borrador y revisa el PDF antes de firmarlo.',409);
    }
    if ($old['parent_contract_id']!==null) {
        if ((int)$old['client_id']!==(int)($body['clientId']??0)) Response::error('No se puede cambiar el cliente del anexo.',422);
        if (!empty($body['firmado']) && (!$body['fechaInicio'] || !$body['fechaFirma'])) Response::error('Indica fecha de efecto y fecha de firma del anexo.',422);
    }
    $snapshot=contractAi($body,$old);
    $market=contractMarketChange($body,$old);
    $marketSet=$market?',market_snapshot=?':'';
    // Una actualización concurrente no puede firmar una instantánea diferente de la revisada.
    $marketGuard=array_key_exists('market_snapshot',$old)?' AND BINARY CAST(market_snapshot AS CHAR) <=> BINARY ?':'';
    $marketExpected=$marketGuard?[$old['market_snapshot']]:[];
    $updated=Database::run("UPDATE symbio_contratos SET client_id=?,license_id=?,fecha_contrato=?,fecha_inicio=?,fecha_fin=?,plan_nombre=?,precio_mensual_base=?,precio_mensual=?,precio_anual=?,iva_porcentaje=?,max_restaurantes=?,incluye_appcc=?,incluye_consultoria=?,precio_appcc=?,precio_consultoria_mod=?,permanencia_meses=?,forma_pago=?,firmado=?,fecha_firma=?,firmado_por=?,firmado_cargo=?,firmado_dni=?,lugar_firma=?,notas=?,clausulas_adicionales=?,cookinup_ai_snapshot=?{$marketSet},updated_at=NOW() WHERE id=? AND COALESCE(firmado,0)=0{$marketGuard}",
        [(int)($body['clientId']??0),!empty($body['licenseId'])?(int)$body['licenseId']:null,
         $body['fechaContrato']??date('Y-m-d'),$body['fechaInicio']??null,$body['fechaFin']??null,
         sanitize($body['planNombre']??''),$body['precioMensualBase']??null,$body['precioMensual']??null,$body['precioAnual']??null,
         $body['ivaPorcentaje']??21,
         !empty($body['maxRestaurantes'])?(int)$body['maxRestaurantes']:null,
         (int)($body['incluyeAppcc']??0),(int)($body['incluyeConsultoria']??0),
         $body['precioAppcc']??25,$body['precioConsultoriaMod']??18,
         (int)($body['permanenciaMeses']??12),sanitize($body['formaPago']??'Transferencia bancaria'),
         (int)($body['firmado']??0),$body['fechaFirma']??null,sanitize($body['firmadoPor']??''),sanitize($body['firmadoCargo']??''),sanitize($body['firmadoDni']??''),sanitize($body['lugarFirma']??''),
         sanitize($body['notas']??''),sanitize($body['clausulasAdicionales']??''),$snapshot,...$market,$id,...$marketExpected]);
    if (!$updated->rowCount()) {
        $latest=Database::get('SELECT * FROM symbio_contratos WHERE id=?',[$id]);
        if (!$latest || (int)$latest['firmado']===1 || ($latest['market_snapshot']??null)!==($old['market_snapshot']??null)) {
            Response::error('El documento cambió. Vuelve a cargarlo antes de guardar.',409);
        }
    }
    Response::success([],'Contrato actualizado');
}

if($method==='DELETE'){
    $id=(int)($_GET['id']??0);if(!$id)Response::error('ID requerido',400);
    $contrato=Database::get('SELECT id,numero,firmado FROM symbio_contratos WHERE id=?',[$id]);
    if(!$contrato)Response::notFound('Contrato no encontrado');
    if((int)$contrato['firmado']===1)Response::json(['success'=>false,'error'=>'No se puede eliminar un contrato firmado por obligaciones de conservación legal','code'=>'SIGNED_CONTRACT_PROTECTED'],409);
    $deleted=Database::run('DELETE FROM symbio_contratos WHERE id=? AND firmado=0',[$id]);
    if($deleted->rowCount()!==1)Response::error('No se pudo eliminar el contrato',409);
    logActivity((int)$user['id'],null,'delete_contract','symbio_contract',$id,json_encode(['numero'=>$contrato['numero']],JSON_UNESCAPED_UNICODE));
    Response::success(['deleted'=>true],'Contrato eliminado definitivamente');
}
Response::error('Método no permitido',405);
