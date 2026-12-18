<?php

declare(strict_types=1);

require_once __DIR__.'/../config/bootstrap.php';
require_once __DIR__.'/RecipeDocument.php';
require_once __DIR__.'/OpenAIService.php';

header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') Response::error('Método no permitido.', 405);
require_once __DIR__.'/AiEntitlement.php';
[$clientId,$userId,$user] = AiEntitlement::actor();
if (!AiEntitlement::get($clientId,$user)) Response::forbidden('El Importador Inteligente no está disponible para esta cuenta.');
if (!function_exists('curl_init') || !class_exists('finfo')) Response::error('El servidor necesita las extensiones cURL y Fileinfo.', 503);
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > RecipeDocument::MAX_BYTES + 65536) Response::error('La solicitud supera el tamaño permitido.', 413);
if (($_POST['confirm_external_processing'] ?? '') !== '1') Response::error('Confirma el envío del contenido para procesarlo.', 422);

if (($_GET['mode'] ?? '') === 'read-word') {
    try {
        $word=RecipeDocument::reviewWord($_FILES['document'] ?? []);
        $hex=bin2hex(random_bytes(16));
        $word['request_id']=substr($hex,0,8).'-'.substr($hex,8,4).'-'.substr($hex,12,4).'-'.substr($hex,16,4).'-'.substr($hex,20,12);
        $word['expires']=time()+7200;
        $word['text']=str_replace(["\r\n","\r"], "\n", $word['text']);
        $word['signature']=hash_hmac('sha256',implode(':',[$clientId,$userId,$word['request_id'],$word['expires'],hash('sha256',$word['text'])]),JWT_SECRET);
        Response::success($word);
    } catch (Throwable $e) {
        $code = $e instanceof RuntimeException && in_array($e->getCode(), [413,415,422,503], true) ? $e->getCode() : 500;
        Response::error($code === 500 ? 'No se pudo leer el DOCX.' : $e->getMessage(), $code);
    }
}

$status=500; $result=[]; $reserved=false; $ok=false;
try {
    $id=AiEntitlement::uuid($_POST['request_id']??null);
    $source='single';
    if (isset($_POST['word_signature'])) {
        $original=$_POST['word_original']??null; $block=$_POST['text']??null; $expires=$_POST['word_expires']??null; $signature=$_POST['word_signature'];
        if (!is_string($original)||strlen($original)>240000||!is_string($signature)||!is_string($expires)||!ctype_digit($expires)||(int)$expires<time()||!is_string($block)||trim($block)===''||!empty($_FILES['document'])) throw new RuntimeException('Vuelve a cargar el Word.',422);
        // FormData normaliza los saltos de línea a CRLF al enviar los campos.
        $original=str_replace(["\r\n","\r"], "\n", $original);
        if (strlen($original)>120000) throw new RuntimeException('El texto del Word supera el límite.',422);
        $expected=hash_hmac('sha256',implode(':',[$clientId,$userId,$id,$expires,hash('sha256',$original)]),JWT_SECRET);
        $normalize=static fn(string $s)=>preg_replace('/\s+/u',' ',trim($s))??'';
        if (!hash_equals($expected,$signature)) throw new RuntimeException('La validación del documento caducó o no coincide. Vuelve a leer el Word.',422);
        if ($normalize($block)===''||!str_contains($normalize($original),$normalize($block))) throw new RuntimeException('Selecciona texto del Word original, sin editarlo.',422);
        $source='word';
    }
    $upload=$_FILES['document']??null;
    if ($upload!==null) {
        $path=$upload['tmp_name']??null;
        if (($upload['error']??null)===UPLOAD_ERR_INI_SIZE) throw new RuntimeException('El archivo supera el límite del servidor.',413);
        if (!is_string($path)||!is_uploaded_file($path)||filesize($path)>RecipeDocument::MAX_BYTES) throw new RuntimeException('Archivo no válido.',422);
        $fileHash=hash_file('sha256',$path);
        if ($fileHash===false) throw new RuntimeException('No se pudo leer el archivo.',422);
        $hash=hash('sha256','file:'.$fileHash);
    } else {
        $text=RecipeDocument::text(null,$_POST['text']??'');
        $hash=hash('sha256','text:'.(preg_replace('/\s+/u',' ',$text)??$text));
    }
    AiEntitlement::reserve($clientId,$userId,$id,$source,$hash); $reserved=true;
    if ($upload!==null) $text=RecipeDocument::text($upload,$_POST['text']??'');
    $recipes=OpenAIService::normalize($text,$clientId,$userId);
    $result=['recipes'=>$recipes]; $ok=true; $status=200;
} catch (RuntimeException $e) {
    $status = in_array($e->getCode(), [403, 409, 413, 415, 422, 429, 502, 503, 504], true) ? $e->getCode() : 500;
    $result = ['error' => $status === 500 ? 'No se pudo procesar la solicitud. Verifica la migración y la configuración del piloto.' : $e->getMessage()];
} catch (Throwable $e) {
    $result = ['error' => 'No se pudo procesar el documento.'];
} finally {
    if ($reserved) {
        try { AiEntitlement::close($clientId,$id,$hash,$ok); }
        catch (Throwable $e) { error_log('[CookinUp AI] No se pudo cerrar una reserva.'); $status=503; $result=['error'=>'No se pudo confirmar la interpretación.']; }
    }
}
if ($status === 200) Response::success($result);
Response::error($result['error'], $status);
