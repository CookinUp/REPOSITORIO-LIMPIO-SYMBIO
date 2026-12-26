<?php
require_once __DIR__.'/../config/bootstrap.php';
require_once __DIR__.'/../market/MarketSettings.php';
header('Cache-Control: private, no-store');
$actor = Auth::authenticate();
if (($actor['role'] ?? null) !== 'superadmin' || !Database::get("SELECT id FROM users WHERE id=? AND is_active=1 AND role='superadmin'", [(int)$actor['id']])) {
    Response::forbidden('Solo SuperAdmin.');
}
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'PUT'], true)) Response::error('Método no permitido.', 405);
$id = static fn($value) => filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$clientId = $id(getParam('client_id'));
$byUser = $method === 'GET' && array_key_exists('user_id', $_GET);
try {
    if ($byUser) {
        $userId = $id(getParam('user_id'));
        if (!$userId) Response::error('Usuario no válido.', 422);
        $context = getUserWithLicense($userId);
        if (!$context) Response::notFound('Usuario no encontrado.');
        $clientId = (int)($context['client_id'] ?? 0);
        if (!$clientId) Response::success(['assigned' => false]);
    } elseif (!$clientId) {
        Response::error('Cliente no válido.', 422);
    }
    $client = Database::get('SELECT id, is_active FROM clients WHERE id=?', [$clientId]);
    if (!$client) Response::notFound('Cliente no encontrado.');
    $access = $byUser ? MarketSettings::access($context, true) : MarketSettings::organizationAccess($clientId);
    if ($method === 'GET') {
        Response::success(['assigned' => true, 'settings' => MarketSettings::read($clientId), 'access' => $access, 'editable' => !$byUser && !empty($client['is_active'])]);
    }
    $body = getBody();
    foreach (['library', 'community', 'editorial', 'blocked'] as $key) {
        if (!is_bool($body[$key] ?? null) || !is_bool($body['previous'][$key] ?? null)) Response::error('Selección de Market no válida.', 422);
    }
    $settings = array_intersect_key($body, array_flip(['library', 'community', 'editorial', 'blocked']));
    Database::beginTransaction();
    try {
        $locked = Database::get('SELECT id, is_active FROM clients WHERE id=? FOR UPDATE', [$clientId]);
        if (empty($locked['is_active'])) throw new DomainException('Cliente no activo.', 409);
        $current = MarketSettings::read($clientId);
        if ($current != $body['previous']) throw new DomainException('La configuración cambió. Vuelve a cargarla antes de guardar.', 409);
        if ($current != $settings) {
            $values = [(int)$settings['library'], (int)$settings['community'], (int)$settings['editorial'], (int)$settings['blocked']];
            Database::run('INSERT INTO market_access (client_id,library_enabled,community_enabled,editorial,superadmin_blocked) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE library_enabled=?,community_enabled=?,editorial=?,superadmin_blocked=?', [$clientId,...$values,...$values]);
            Database::run('INSERT INTO activity_log (user_id,client_id,action,entity_type,entity_id,details,ip_address) VALUES (?,?,?,?,?,?,?)',
                [(int)$actor['id'],$clientId,'market_settings_update','market_access',$clientId,json_encode(['before'=>$current,'after'=>$settings],JSON_THROW_ON_ERROR),getClientIp()]);
        }
        Database::commit();
    } catch (Throwable $error) {
        Database::rollback();
        throw $error;
    }
    Response::success(['assigned' => true, 'settings' => $settings, 'access' => $access, 'editable' => true]);
} catch (DomainException $error) {
    Response::error($error->getMessage(), 409);
} catch (PDOException $error) {
    error_log('[MARKET] Fallo al consultar o guardar la configuración de SuperAdmin.');
    Response::error('Symbio Market no disponible. Vuelve a intentarlo.', 503);
}
