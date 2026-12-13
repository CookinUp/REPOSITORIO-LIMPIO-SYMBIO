<?php
// sanitize: elimina espacios y decodifica entidades HTML que puedan venir del frontend.
// htmlspecialchars es para OUTPUT en HTML, nunca para almacenamiento en BD.
function sanitize(?string $value): ?string {
    if ($value === null) return null;
    // Decodificar doble encoding (&#039; → ' y &amp; → &)
    $v = html_entity_decode(html_entity_decode(trim($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return $v === '' ? null : $v;
}

function isValidEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function isValidPassword(string $password): bool {
    return strlen($password) >= 8
        && preg_match('/[A-Z]/', $password)
        && preg_match('/[a-z]/', $password)
        && preg_match('/[0-9]/', $password);
}

function generateToken(int $length = 32): string {
    return bin2hex(random_bytes($length));
}

function generateUuid(): string {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function futureDate(int $days = 0, int $hours = 0): string {
    $ts = time() + ($days * 86400) + ($hours * 3600);
    return date('Y-m-d H:i:s', $ts);
}

function now(): string {
    return date('Y-m-d H:i:s');
}

function getBody(): array {
    $raw = file_get_contents('php://input');
    if (empty($raw)) return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function getParam(string $key, $default = null) {
    return $_GET[$key] ?? $default;
}

function logActivity(int $userId, ?int $clientId, string $action, string $entityType = '', int $entityId = 0): void {
    try {
        Database::run(
            'INSERT INTO activity_log (user_id, client_id, action, entity_type, entity_id) VALUES (?,?,?,?,?)',
            [$userId, $clientId, $action, $entityType, $entityId]
        );
    } catch (Exception $e) {
        // No interrumpir el flujo si falla el log
    }
}
