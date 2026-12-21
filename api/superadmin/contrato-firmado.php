<?php
require_once __DIR__.'/../config/bootstrap.php';
$user=Auth::requireSuperAdmin();
if (!Database::get("SELECT id FROM users WHERE id=? AND role='superadmin' AND is_active=1",[(int)($user['id']??0)])) Response::forbidden('Solo SuperAdmin.');
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if (!$id) Response::error('Selecciona un contrato o anexo.',422);
if (!Database::get('SELECT id FROM symbio_contratos WHERE id=? AND firmado=1',[$id])) Response::notFound('Documento contractual no encontrado.');
header('Cache-Control: private, no-store');
if ($_SERVER['REQUEST_METHOD']==='GET' && ($_GET['view']??'')==='status') {
    try { $row=Database::get('SELECT mime, OCTET_LENGTH(contenido) AS bytes, subido_en FROM symbio_contrato_copias WHERE contrato_id=?',[$id]); }
    catch (PDOException $e) { Response::error('No se pudo consultar el almacenamiento de copias firmadas.',503); }
    Response::success(['available'=>(bool)$row,'copy'=>$row ? ['mime'=>$row['mime'],'bytes'=>(int)$row['bytes'],'uploaded_at'=>$row['subido_en']] : null]);
}
if ($_SERVER['REQUEST_METHOD']==='GET') {
    try { $row=Database::get('SELECT mime,contenido,sha256 FROM symbio_contrato_copias WHERE contrato_id=?',[$id]); }
    catch (PDOException $e) { Response::error('No se pudo acceder al almacenamiento de copias firmadas.',503); }
    if (!$row) Response::notFound('Aún no hay una copia firmada.');
    $ext=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'][$row['mime']]??null;
    if (!$ext || !hash_equals($row['sha256'],hash('sha256',$row['contenido']))) Response::error('No se pudo comprobar la integridad de la copia.',500);
    header('Content-Type: application/octet-stream');
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: attachment; filename="copia-firmada-'.$id.'.'.$ext.'"');
    echo $row['contenido']; exit;
}
if ($_SERVER['REQUEST_METHOD']!=='POST') Response::error('Método no permitido.',405);
$f=$_FILES['document']??null;
if (($f['error']??null)===UPLOAD_ERR_INI_SIZE || (int)($_SERVER['CONTENT_LENGTH']??0)>9*1024*1024) Response::error('El archivo supera el tamaño permitido.',413);
if (($f['error']??null)!==UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) Response::error('Selecciona un PDF escaneado, JPG o PNG válido.',422);
$size=filesize($f['tmp_name']);
if (!$size || $size>8*1024*1024) Response::error('El archivo debe ocupar hasta 8 MiB. Escanéalo con compresión y verifica que las firmas se lean.',413);
$mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
if (!in_array($mime,['application/pdf','image/jpeg','image/png'],true)) Response::error('Formato no admitido. Usa PDF, JPG o PNG.',415);
$bytes=file_get_contents($f['tmp_name']);
if ($bytes===false || strlen($bytes)!==$size) Response::error('No se pudo leer el documento.',422);
if ($mime==='application/pdf' && !str_starts_with($bytes,'%PDF-')) Response::error('El PDF no es válido.',422);
if ($mime!=='application/pdf' && (getimagesize($f['tmp_name'])['mime']??null)!==$mime) Response::error('La imagen no se pudo leer.',422);
try {
    Database::run('INSERT INTO symbio_contrato_copias (contrato_id,mime,contenido,sha256,subido_por) VALUES (?,?,?,?,?)',[$id,$mime,$bytes,hash('sha256',$bytes),(int)$user['id']]);
} catch (PDOException $e) {
    if ((int)($e->errorInfo[1]??0)===1062) Response::error('Ya existe una copia firmada. No se ha sobrescrito.',409);
    if ((int)($e->errorInfo[1]??0)===1146) Response::error('El almacenamiento de copias todavía no está instalado.',503);
    error_log('[CONTRATO_COPIA] '.$e->getCode());
    Response::error('No se pudo guardar la copia. No se modificó el contrato.',500);
}
Response::success([], 'Copia guardada sin modificar el contrato.',201);
