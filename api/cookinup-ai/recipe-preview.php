<?php

declare(strict_types=1);

require_once __DIR__.'/../config/bootstrap.php';
require_once __DIR__.'/RecipeDocument.php';
require_once __DIR__.'/OpenAIService.php';

header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') Response::error('Método no permitido.', 405);
$auth = Auth::authenticate();
$userId = (int)($auth['id'] ?? 0);
$user = getUserWithLicense($userId);
if (!$user || (int)($user['client_id'] ?? 0) !== 1 || ($user['role'] ?? '') === 'superadmin' || (int)($auth['clientId'] ?? 0) !== 1) {
    Response::forbidden('El Importador Inteligente no está disponible para esta cuenta.');
}
Auth::requireActiveLicense($user);
Auth::blockIfReadOnly($user);

$enabled = defined('COOKINUP_AI_IMPORT_ENABLED') ? COOKINUP_AI_IMPORT_ENABLED : getenv('COOKINUP_AI_IMPORT_ENABLED');
if (!in_array($enabled, [true, '1', 1], true)) Response::error('El piloto todavía no está habilitado en este servidor.', 503);
if (!function_exists('curl_init') || !class_exists('finfo')) Response::error('El servidor necesita las extensiones cURL y Fileinfo.', 503);
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > RecipeDocument::MAX_BYTES + 65536) Response::error('La solicitud supera el tamaño permitido.', 413);
if (($_POST['confirm_external_processing'] ?? '') !== '1') Response::error('Confirma el envío del contenido para procesarlo.', 422);

if (($_GET['mode'] ?? '') === 'read-word') {
    try {
        Response::success(RecipeDocument::reviewWord($_FILES['document'] ?? []));
    } catch (Throwable $e) {
        $code = $e instanceof RuntimeException && in_array($e->getCode(), [413,415,422,503], true) ? $e->getCode() : 500;
        Response::error($code === 500 ? 'No se pudo leer el DOCX.' : $e->getMessage(), $code);
    }
}

// El bloqueo limita el piloto a una operación concurrente por tenant.
$lockKey = 'symbio_ai_'.substr(hash('sha256', DB_NAME), 0, 32).'_1';
$status = 500;
$result = [];
$locked = false;
try {
    $locked = (int)(Database::get('SELECT GET_LOCK(?,0) AS acquired', [$lockKey])['acquired'] ?? 0) === 1;
    if (!$locked) throw new RuntimeException('Ya se está procesando una solicitud. Inténtalo al terminar.', 429);
    $count = Database::get('SELECT COUNT(*) AS n FROM ai_usage_log WHERE client_id=? AND created_at>=NOW()-INTERVAL 1 MINUTE', [1]);
    if ((int)($count['n'] ?? 0) >= 5) throw new RuntimeException('Límite de solicitudes del piloto. Espera un minuto.', 429);
    RateLimit::check('cookinup_ai_recipe_preview', 8, 60);
    $text = RecipeDocument::text($_FILES['document'] ?? null, $_POST['text'] ?? '');
    $recipes = OpenAIService::normalize($text, 1, $userId);
    $result = ['recipes' => $recipes];
    $status = 200;
} catch (RuntimeException $e) {
    $status = in_array($e->getCode(), [413, 415, 422, 429, 502, 503, 504], true) ? $e->getCode() : 500;
    $result = ['error' => $status === 500 ? 'No se pudo procesar la solicitud. Verifica la migración y la configuración del piloto.' : $e->getMessage()];
} catch (Throwable $e) {
    $result = ['error' => 'No se pudo procesar el documento.'];
} finally {
    if ($locked) {
        try { Database::get('SELECT RELEASE_LOCK(?)', [$lockKey]); } catch (Throwable $ignored) {}
    }
}
if ($status === 200) Response::success($result);
Response::error($result['error'], $status);
