<?php
require_once __DIR__.'/../config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    Response::error('Método no permitido', 405);
}
$user = Auth::authenticate();
Auth::requireActiveLicense($user);
Auth::requireModule($user, 'products');
$clientId = (int)($user['clientId'] ?? 0);
if (!$clientId || !in_array($user['role'] ?? '', ['admin','management','chef_ejecutivo'], true)) {
    Response::forbidden('Sin permisos');
}
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
if ($id === false) Response::error('ID de proveedor no válido', 400);
if (!Database::get('SELECT id FROM suppliers WHERE id=? AND client_id=? AND is_active=1', [$id,$clientId])) {
    Response::notFound('Proveedor no encontrado');
}
$products = Database::all('SELECT p.id,p.name FROM products p
    JOIN suppliers s ON s.id=p.supplier_id AND s.client_id=p.client_id AND s.is_active=1
    WHERE p.supplier_id=? AND p.client_id=? AND p.is_active=1 ORDER BY p.name,p.id', [$id,$clientId]);
header('Cache-Control: private, no-store');
Response::success(['products'=>$products]);
