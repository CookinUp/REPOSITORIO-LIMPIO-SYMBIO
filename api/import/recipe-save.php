<?php

declare(strict_types=1);
require_once __DIR__.'/../config/bootstrap.php';
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') Response::error('MÃ©todo no permitido.', 405);
require_once __DIR__.'/../cookinup-ai/AiEntitlement.php';
[$clientId,$userId,$user]=AiEntitlement::actor();
if (!AiEntitlement::get($clientId,$user)) Response::forbidden('Importador no disponible.');
$role = $user['role'] ?? '';
if (!in_array($role, ['admin','management','chef_ejecutivo','chef'], true)) Response::forbidden('Sin permiso para guardar recetas.');
Auth::requireActiveLicense($user);
Auth::requireModule($user, 'recipes');
Auth::blockIfReadOnly($user);
$enabled = defined('COOKINUP_AI_IMPORT_ENABLED') ? COOKINUP_AI_IMPORT_ENABLED : getenv('COOKINUP_AI_IMPORT_ENABLED');
if (!in_array($enabled, [true, '1', 1], true)) Response::error('El piloto no estÃ¡ habilitado.', 503);
$input = file_get_contents('php://input', false, null, 0, 131073);
if (!is_string($input) || strlen($input) > 131072) Response::error('La receta supera el tamaÃ±o permitido.', 413);
$body = json_decode($input, true);
$type = $body['type'] ?? null;
if (!in_array($type, ['base','ficha'], true)) Response::error('Selecciona un destino vÃ¡lido.', 422);
if ($type === 'ficha' && $role === 'chef') Response::forbidden('Sin permiso para crear fichas tÃ©cnicas.');
$r = $body['recipe'] ?? null;
if (!is_array($r)) Response::error('Falta la receta revisada.', 422);

function aiReviewedText(mixed $value, int $limit, string $label, bool $required = false): string {
    if (!is_string($value)) Response::error("Revisa: $label.", 422);
    $value = trim($value);
    if (mb_strlen($value, 'UTF-8') > $limit || ($required && $value === '')) Response::error("Revisa: $label.", 422);
    return $value;
}
$name = aiReviewedText($r['nombre_receta'] ?? '', 150, 'nombre de la receta', true);
$yield = aiReviewedText($r['rendimiento'] ?? '', 120, 'rendimiento');
$portions = aiReviewedText($r['porciones'] ?? '', 7, 'porciones', true);
if (!preg_match('/\A[1-9][0-9]{0,5}\z/', $portions)) Response::error('Indica el nÃºmero entero de porciones antes de guardar.', 422);
$steps = aiReviewedText($r['elaboracion'] ?? '', 12000, 'elaboraciÃ³n');
$notes = aiReviewedText($r['observaciones'] ?? '', 5000, 'observaciones');
$notes = trim(($yield !== '' ? 'Rendimiento: '.$yield."\n" : '').$notes);
$items = $r['ingredientes'] ?? null;
if (!is_array($items) || !array_is_list($items) || count($items) > 150) Response::error('La lista de ingredientes no es vÃ¡lida.', 422);
$lines = [];
foreach ($items as $i => $item) {
    if (!is_array($item)) Response::error('Ingrediente no vÃ¡lido.', 422);
    $label = 'ingrediente '.($i + 1);
    $ingredient = aiReviewedText($item['nombre'] ?? '', 160, $label, true);
    $quantity = aiReviewedText($item['cantidad'] ?? '', 20, 'cantidad del '.$label, true);
    $unit = aiReviewedText($item['unidad'] ?? '', 20, 'unidad del '.$label);
    $decimal = str_replace(',', '.', $quantity);
    if (!preg_match('/\A\d{1,6}(?:\.\d{1,4})?\z/', $decimal) || (float)$decimal <= 0) Response::error('Corrige la cantidad del '.$label.' con un nÃºmero positivo (hasta cuatro decimales).', 422);
    $lines[] = implode(' ', array_filter([$quantity, $unit, $ingredient], static fn($v) => $v !== ''));
}
$ingredients = implode("\n", $lines);
if (strlen($ingredients) > 16000) Response::error('La lista de ingredientes es demasiado larga.', 422);
require_once __DIR__.'/../import/RecipeImportWrite.php';
try {
    $result = RecipeImportWrite::create($clientId,$userId,$type,'ai',$name,$body['operation'] ?? null,$r,static function () use ($clientId,$type,$name,$steps,$portions,$ingredients,$notes,$user): int {
    // No asignar productos ni costes a partir de una inferencia de IA.
    if ($type === 'base') {
        Database::run('INSERT INTO base_recipes (client_id,name,elaboration,portions,ingredients_text,notes,created_by,is_active) VALUES (?,?,?,?,?,?,?,1)', [$clientId,$name,$steps,(int)$portions,$ingredients,$notes,$user['email']]);
    } else {
        Database::run('INSERT INTO fichas_tecnicas (client_id,name,elaboration,portions,composition,notes,created_by,is_active) VALUES (?,?,?,?,?,?,?,1)', [$clientId,$name,$steps,(int)$portions,$ingredients,$notes,$user['email']]);
    }
    return (int)Database::lastInsertId();
    });
} catch (DomainException $e) { Response::error($e->getMessage(), $e->getCode()); }
 catch (Throwable $e) {
    Response::error('No se pudo confirmar el guardado. Revisa el listado antes de intentarlo de nuevo.', 500);
}
Response::success($result, 'Receta guardada.', 201);

