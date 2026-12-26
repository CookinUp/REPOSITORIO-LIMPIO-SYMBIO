<?php

declare(strict_types=1);

final class MarketSettings {
    public const BLOCK_MESSAGE = 'Symbio Market está bloqueado para tu organización. Contacta con admin@cookinup.es para solicitar la reactivación.';
    public const BLOCK_CODE = 'MARKET_SUPERADMIN_BLOCKED';
    public static function read(int $client): array {
        $row = Database::get('SELECT library_enabled, community_enabled, editorial, superadmin_blocked FROM market_access WHERE client_id=?', [$client]);
        return ['library' => (bool)($row['library_enabled'] ?? true), 'community' => !empty($row['community_enabled']), 'editorial' => !empty($row['editorial']), 'blocked' => !empty($row['superadmin_blocked'])];
    }

    public static function lockActiveClient(int $client): void {
        if (!Database::get('SELECT id FROM clients WHERE id=? AND is_active=1 FOR UPDATE', [$client])) {
            throw new DomainException('Cuenta no disponible.', 403);
        }
        if (self::read($client)['blocked']) throw new DomainException(self::BLOCK_MESSAGE, 403);
    }

    public static function allowsRole(?string $role): bool {
        return in_array($role, ['admin','management','chef_ejecutivo'], true);
    }

    public static function access(?array $context, bool $forUser = false): array {
        $activeLicense = ($context['license_status'] ?? null) === 'active';
        $modules = ['Productos' => 'mod_products', 'Proveedores' => 'mod_suppliers', 'Recetas y fichas' => 'mod_recipes'];
        $allowed = array_keys(array_filter($modules, static fn($field) => !empty($context[$field])));
        $eligible = !$forUser || (!empty($context['is_active']) && !empty($context['client_id']) && self::allowsRole($context['role'] ?? null));
        return ['active_license' => $activeLicense, 'eligible_user' => $eligible, 'modules' => $allowed, 'available' => $eligible && $activeLicense && $allowed !== []];
    }

    public static function organizationAccess(int $client): array {
        return self::access(Database::get("SELECT l.status AS license_status,p.mod_products,p.mod_suppliers,p.mod_recipes
            FROM licenses l LEFT JOIN plans p ON p.id=l.plan_id WHERE l.client_id=? AND l.status NOT IN ('cancelled','expired')
            ORDER BY l.created_at DESC LIMIT 1", [$client]));
    }

    public static function capture(int $client): string {
        $settings = self::read($client);
        return json_encode(['library' => $settings['library'], 'community' => $settings['community']], JSON_THROW_ON_ERROR);
    }

    public static function decode(mixed $snapshot): ?array {
        if (!is_string($snapshot)) return null;
        $row = json_decode($snapshot, true);
        if (!is_bool($row['library'] ?? null) || !is_bool($row['community'] ?? null)) return null;
        return ['library' => $row['library'], 'community' => $row['community']];
    }

    public static function describe(array $settings): string {
        return ($settings['library'] ? 'Biblioteca habilitada' : 'Biblioteca deshabilitada') . ' · ' .
            ($settings['community'] ? 'Comunidad habilitada' : 'Comunidad deshabilitada');
    }

    public static function operationalText(int $client): string {
        try {
            $settings = self::read($client);
            $access = self::organizationAccess($client);
            if ($settings['blocked']) return 'Acceso bloqueado por SuperAdmin. Preferencias guardadas: ' . self::describe($settings);
            return self::describe($settings) . ' · ' . ($access['available'] ? 'Licencia y módulos compatibles; el acceso concreto depende del usuario y del espacio.' : 'Acceso no disponible por licencia o módulos.');
        } catch (PDOException $error) {
            error_log('[MARKET] No se pudo consultar el estado para el informe.');
            return 'No disponible';
        }
    }
}
