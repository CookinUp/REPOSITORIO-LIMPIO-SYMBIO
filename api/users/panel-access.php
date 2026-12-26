<?php

function requireUsersPanelAccess(bool $allowSuperAdmin = false): array {
    $session = Auth::authenticate();
    $account = Database::get('SELECT role, client_id, is_active FROM users WHERE id=?', [(int)$session['id']]);
    if (!$account || (int)$account['is_active'] !== 1) Response::forbidden('Usuario no disponible.');
    $role = $account['role'];
    if ($allowSuperAdmin && $role === 'superadmin' && ($session['role'] ?? null) === 'superadmin') return $session;
    if (!in_array($role, ['admin','chef_ejecutivo','management'], true)) Response::forbidden('El listado y la gestión de usuarios están restringidos.');
    if (!(int)$account['client_id'] || (int)$account['client_id'] !== (int)($session['clientId'] ?? $session['client_id'] ?? 0)) {
        Response::forbidden('No tienes acceso a esta organización.');
    }
    $session['role'] = $role;
    $session['clientId'] = (int)$account['client_id'];
    return $session;
}
