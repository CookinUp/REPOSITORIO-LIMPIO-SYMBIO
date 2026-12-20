<?php

declare(strict_types=1);

require_once __DIR__.'/../config/bootstrap.php';
require_once __DIR__.'/RecipeNameMatch.php';
require_once __DIR__.'/RecipeStructure.php';
require_once __DIR__.'/RecipeImportWrite.php';

header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    Response::error('Método no permitido.', 405);
}

$tokenActor = Auth::authenticate();
$actor = getUserWithLicense((int)$tokenActor['id']);
$clientId = (int)($actor['client_id'] ?? 0);
if (!$actor || (int)($actor['is_active'] ?? 0) !== 1 || $clientId < 1 ||
    $clientId !== (int)($tokenActor['clientId'] ?? 0) || ($actor['role'] ?? null) !== ($tokenActor['role'] ?? null)) {
    Response::forbidden('No puedes buscar recetas para actualizar.');
}
Auth::requireActiveLicense($actor);
Auth::requireModule($actor, 'recipes');
Auth::blockIfReadOnly($actor);

// Preserve the original JSON contract and accept the explicit multipart field.
$encoded = $_POST['recipe_request'] ?? file_get_contents('php://input', false, null, 0, 65537);
if (!is_string($encoded) || $encoded === '') {
    Response::error('No se recibió la solicitud de receta.', 422);
}
if (strlen($encoded) > 65536) {
    Response::error('La consulta supera el tamaño permitido.', 413);
}
$body = json_decode($encoded, true);
if (!is_array($body)) {
    Response::error('No se pudo leer la solicitud de receta.', 422);
}
$type = $body['type'] ?? null;
$source = $body['source'] ?? null;
$name = $body['name'] ?? null;
if (!in_array($type, ['base', 'ficha'], true) || !in_array($source, ['standard', 'ai'], true) ||
    !is_string($name) || mb_strlen($name, 'UTF-8') > 255 || RecipeNameMatch::key($name) === '') {
    Response::error('Indica el destino, origen y nombre de la receta.', 422);
}
$roles = $type === 'base' ? ['admin', 'management', 'chef_ejecutivo', 'chef'] : ['admin', 'management', 'chef_ejecutivo'];
if (!in_array($actor['role'], $roles, true)) {
    Response::forbidden('No tienes permiso para actualizar ese tipo de receta.');
}
if ($source === 'ai') {
    require_once __DIR__.'/../cookinup-ai/AiEntitlement.php';
    if (!AiEntitlement::get($clientId, $actor)) {
        Response::forbidden('Importador no disponible.');
    }
}

$action = $body['action'] ?? 'matches';
if (!in_array($action, ['matches', 'compare', 'preview-structure', 'update'], true)) {
    Response::error('Acción no válida.', 422);
}
$params = [$clientId];
if ($type === 'base') {
    $sql = 'SELECT br.id, br.name FROM base_recipes br WHERE br.client_id=? AND br.is_active=1';
    $restaurantId = (int)($actor['restaurant_id'] ?? 0);
    if ($actor['role'] === 'chef' && $restaurantId > 0) {
        // Use the same direct and secondary scope as the base recipe list.
        $sql .= ' AND (EXISTS (SELECT 1 FROM ficha_base_recipes fbr JOIN fichas_tecnicas ft ON ft.id=fbr.ficha_id WHERE fbr.base_recipe_id=br.id AND ft.restaurant_id=? AND ft.client_id=? AND ft.is_active=1)'
            .' OR EXISTS (SELECT 1 FROM base_recipe_ingredients bri JOIN base_recipes parent ON parent.id=bri.base_recipe_id JOIN ficha_base_recipes fbr ON fbr.base_recipe_id=parent.id JOIN fichas_tecnicas ft ON ft.id=fbr.ficha_id WHERE bri.sub_recipe_id=br.id AND parent.client_id=br.client_id AND ft.restaurant_id=? AND ft.client_id=? AND ft.is_active=1))';
        array_push($params, $restaurantId, $clientId, $restaurantId, $clientId);
    }
    $sql .= ' ORDER BY br.id';
} else {
    $sql = 'SELECT ft.id, ft.name, r.name AS restaurant_name FROM fichas_tecnicas ft LEFT JOIN restaurants r ON r.id=ft.restaurant_id AND r.client_id=ft.client_id WHERE ft.client_id=? AND ft.is_active=1 ORDER BY ft.id';
}

$table = $type === 'base' ? 'base_recipes' : 'fichas_tecnicas';
$fields = $type === 'base' ? ['name', 'description', 'elaboration', 'notes', 'ingredients_text'] : ['name', 'elaboration', 'notes', 'composition'];
try {
    if ($action === 'update') { Database::beginTransaction(); RecipeImportWrite::lock($clientId); }
    $matches = RecipeNameMatch::candidates($name, Database::all($sql, $params));
    if ($action === 'matches') Response::success(['type' => $type, 'matches' => $matches]);
    $id = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id || !in_array($id, array_map(static fn(array $row): int => (int)$row['id'], $matches), true)) {
        throw new DomainException('La coincidencia ya no está disponible. Vuelve a buscar.', 409);
    }
    $row = Database::get("SELECT * FROM $table WHERE id=? AND client_id=? AND is_active=1"
        .($action === 'update' ? ' FOR UPDATE' : ''), [$id, $clientId]);
    if (!$row || RecipeNameMatch::key($row['name']) !== RecipeNameMatch::key($name)) {
        throw new DomainException('La receta cambió. Vuelve a buscar.', 409);
    }
    $snapshot = RecipeStructure::snapshot($type, $id, $action === 'update');
    $version = hash('sha256', serialize([$row, $snapshot]));
    if ($action === 'compare') Response::success(['current' => array_intersect_key($row, array_flip($fields)), 'version' => $version, 'lines' => $snapshot[0], 'links' => $snapshot[1], 'portions' => $row['portions'], 'yield' => $row['net_quantity'] ?? null, 'yield_unit' => $row['net_unit'] ?? null]);
    if (!is_string($body['version'] ?? null) || !hash_equals($version, $body['version'])) {
        throw new DomainException('La receta cambió. Vuelve a comparar antes de guardar.', 409);
    }
    $structure = $body['structure'] ?? [];
    if (!is_array($structure) || array_diff(array_keys($structure), ['lines','links','portions','yield'])) throw new DomainException('Propuesta estructurada no válida.', 422);
    $plan = $structure ? RecipeStructure::plan($type, $clientId, $row, $snapshot, $structure, $action === 'update') : null;
    $quote = $plan ? hash('sha256', serialize([$type, $version, $plan])) : null;
    if ($action === 'preview-structure') {
        if (!$plan) throw new DomainException('No hay cambios de escandallo para comparar.', 422);
        Response::success(['quote'=>$quote,'before'=>$plan['before'],'after'=>$plan['after'],'blocked'=>$plan['blocked'],'warnings'=>$plan['warnings'],'allergens'=>$plan['allergens'],'pvp'=>$type === 'ficha' && !$plan['preserve_pricing'] ? $plan['pvp'] : null]);
    }
    if ($plan && (!is_string($body['quote'] ?? null) || !hash_equals($quote, $body['quote']))) throw new DomainException('Cambió el presupuesto o el catálogo. Vuelve a calcular la vista previa.', 409);
    $changes = $body['changes'] ?? [];
    if (!is_array($changes) || array_diff(array_keys($changes), $fields)) {
        throw new DomainException('Selecciona campos válidos. Revisa la propuesta.', 422);
    }
    $parts = [];
    $values = [];
    $changedFields = [];
    foreach ($changes as $field => $value) {
        if (!is_string($value) || strlen($value) > 16000 || ($field === 'name' && (mb_strlen($value, 'UTF-8') > 255 || RecipeNameMatch::key($value) !== RecipeNameMatch::key($row['name'])))) {
            throw new DomainException('Revisa el valor del campo seleccionado.', 422);
        }
        if ($value === $row[$field]) continue;
        $parts[] = "$field=?";
        $values[] = $value;
        $changedFields[] = $field;
    }
    $hasWrites = $plan && ($plan['touched'] || $plan['added_links'] || $plan['removed_links'] || array_key_exists('portions',$structure) || array_key_exists('yield',$structure));
    if (!$parts && !$hasWrites) throw new DomainException('No hay cambios para guardar.', 422);
    if ($parts) {
        array_push($values, $id, $clientId);
        Database::run("UPDATE $table SET ".implode(', ', $parts).', updated_at=NOW() WHERE id=? AND client_id=? AND is_active=1', $values);
    }
    if ($hasWrites) {
        RecipeStructure::write($type, $id, $clientId, $plan);
        $changedFields[] = 'estructura';
    }
    Database::run('INSERT INTO activity_log (user_id,client_id,action,entity_type,entity_id,details) VALUES (?,?,?,?,?,?)', [
        (int)$actor['id'], $clientId, 'update_imported_recipe', $type === 'base' ? 'base_recipe' : 'ficha_tecnica', $id,
        json_encode(['source' => $source, 'result' => 'updated', 'fields' => $changedFields], JSON_THROW_ON_ERROR),
    ]);
    Database::commit();
    Response::success(['id' => $id, 'type' => $type]);
} catch (DomainException $e) {
    if ($action === 'update') Database::rollback();
    Response::error($e->getMessage(), $e->getCode());
} catch (Throwable $e) {
    if ($action === 'update') Database::rollback();
    Response::error('No se pudo confirmar la operación. Revisa el estado de la receta.', 500);
}
