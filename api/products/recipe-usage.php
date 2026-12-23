<?php
require_once __DIR__.'/../config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    Response::error('Método no permitido', 405);
}
$user = Auth::authenticate();
Auth::requireActiveLicense($user);
Auth::requireModule($user, 'products');
Auth::requireModule($user, 'recipes');
$role = $user['role'] ?? '';
$clientId = (int)($user['clientId'] ?? 0);
if (!$clientId || !in_array($role, ['admin','chef_ejecutivo','management','chef','staff'], true)) {
    Response::forbidden('Sin permisos');
}
$productId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($productId === false) Response::error('ID de producto no válido', 400);
if (!Database::get('SELECT id FROM products WHERE id=? AND client_id=? AND is_active=1', [$productId,$clientId])) {
    Response::notFound('Producto no encontrado');
}

// Recorre las dependencias inversas solo entre recetas activas del cliente.
$affected = [];
$direct = [];
$parents = [];
$queue = [];
foreach (Database::all('SELECT r.id, i.product_id, i.sub_recipe_id FROM base_recipe_ingredients i
    JOIN base_recipes r ON r.id=i.base_recipe_id
    LEFT JOIN base_recipes child ON child.id=i.sub_recipe_id AND child.client_id=r.client_id AND child.is_active=1
    WHERE r.client_id=? AND r.is_active=1 AND (i.product_id=? OR child.id IS NOT NULL)', [$clientId,$productId]) as $line) {
    $id = (int)$line['id'];
    if ((int)$line['product_id'] === $productId && !isset($affected[$id])) {
        $direct[$id] = $affected[$id] = true;
        $queue[] = $id;
    }
    if (!empty($line['sub_recipe_id'])) $parents[(int)$line['sub_recipe_id']][$id] = true;
}
for ($i=0; $i<count($queue); ++$i) {
    foreach ($parents[$queue[$i]] ?? [] as $id => $_) {
        if (isset($affected[$id])) continue;
        $affected[$id] = true;
        $queue[] = $id;
    }
}

$restaurant = in_array($role, ['chef','staff'], true) ? (int)($user['restaurantId'] ?? 0) : 0;
$fichaFilter = $restaurant > 0 ? ' AND f.restaurant_id=?' : '';
$scope = $restaurant > 0 ? [$clientId,$restaurant] : [$clientId];
$baseResults = [];
if ($affected) {
    $allowed = null;
    if ($restaurant > 0) {
        $allowed = [];
        foreach (Database::all('SELECT DISTINCT l.base_recipe_id FROM ficha_base_recipes l
            JOIN fichas_tecnicas f ON f.id=l.ficha_id
            WHERE f.client_id=? AND f.is_active=1 AND f.restaurant_id=?', $scope) as $link) {
            $id = (int)$link['base_recipe_id'];
            $allowed[$id] = true;
        }
        // El listado existente permite al chef además las subrecetas inmediatas.
        if ($role === 'chef') {
            foreach (Database::all('SELECT DISTINCT i.sub_recipe_id FROM base_recipe_ingredients i
                JOIN base_recipes r ON r.id=i.base_recipe_id
                JOIN ficha_base_recipes l ON l.base_recipe_id=r.id
                JOIN fichas_tecnicas f ON f.id=l.ficha_id
                WHERE f.client_id=? AND f.is_active=1 AND f.restaurant_id=?
                  AND r.client_id=f.client_id AND r.is_active=1 AND i.sub_recipe_id IS NOT NULL', $scope) as $link) {
                $allowed[(int)$link['sub_recipe_id']] = true;
            }
        }
    }
    foreach (Database::all('SELECT id,name FROM base_recipes WHERE client_id=? AND is_active=1 ORDER BY name,id', [$clientId]) as $row) {
        $id = (int)$row['id'];
        if (isset($affected[$id]) && ($allowed === null || isset($allowed[$id]))) {
            $baseResults[] = ['id'=>$id,'name'=>$row['name'],'direct'=>isset($direct[$id])];
        }
    }
}

$fichaMatches = [];
foreach (Database::all('SELECT DISTINCT f.id,i.product_id,i.sub_recipe_id FROM ficha_ingredients i
    JOIN fichas_tecnicas f ON f.id=i.ficha_id
    WHERE f.client_id=? AND f.is_active=1'.$fichaFilter.' AND (i.product_id=? OR i.sub_recipe_id IS NOT NULL)',
    array_merge($scope,[$productId])) as $line) {
    $id = (int)$line['id'];
    if ((int)$line['product_id'] === $productId) $fichaMatches[$id] = true;
    elseif (isset($affected[(int)$line['sub_recipe_id']]) && !isset($fichaMatches[$id])) $fichaMatches[$id] = false;
}
if ($affected) {
    foreach (Database::all('SELECT DISTINCT f.id,l.base_recipe_id FROM ficha_base_recipes l
        JOIN fichas_tecnicas f ON f.id=l.ficha_id
        WHERE f.client_id=? AND f.is_active=1'.$fichaFilter, $scope) as $link) {
        $id = (int)$link['id'];
        if (isset($affected[(int)$link['base_recipe_id']]) && !isset($fichaMatches[$id])) $fichaMatches[$id] = false;
    }
}
$fichaResults = [];
if ($fichaMatches) {
    foreach (Database::all('SELECT f.id,f.name FROM fichas_tecnicas f WHERE f.client_id=? AND f.is_active=1'.$fichaFilter.' ORDER BY f.name,f.id', $scope) as $row) {
        $id = (int)$row['id'];
        if (isset($fichaMatches[$id])) $fichaResults[] = ['id'=>$id,'name'=>$row['name'],'direct'=>$fichaMatches[$id]];
    }
}
header('Cache-Control: private, no-store');
Response::success(['baseRecipes'=>$baseResults,'fichas'=>$fichaResults]);
