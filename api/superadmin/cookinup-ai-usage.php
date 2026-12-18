<?php

declare(strict_types=1);
require_once __DIR__.'/../config/bootstrap.php';
header('Cache-Control: private, no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    Response::error('Método no permitido.', 405);
}

function aiUsageParam(string $key, int $max, string $default = ''): string {
    $value = $_GET[$key] ?? $default;
    if (!is_string($value) || strlen($value) > $max || preg_match('/[\x00-\x1F\x7F]/', $value)) throw new InvalidArgumentException('Parámetro inválido: '.$key);
    return trim($value);
}

function aiUsageDate(string $key): ?DateTimeImmutable {
    $value = aiUsageParam($key, 10);
    if ($value === '') return null;
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));
    if (!$date || $date->format('Y-m-d') !== $value || $value < '1970-01-01' || $value >= '9999-12-31') throw new InvalidArgumentException('Fecha inválida: '.$key);
    return $date;
}

function aiUsageNumber(string $key, string $default, int $max): int {
    $value = aiUsageParam($key, 10, $default);
    if (!ctype_digit($value) || (int)$value < 1 || (int)$value > $max) throw new InvalidArgumentException('Parámetro inválido: '.$key);
    return (int)$value;
}

try {
    $actor = Auth::requireSuperAdmin();
    $owner = Database::get("SELECT id FROM users WHERE id=? AND role='superadmin' AND is_active=1", [(int)($actor['id'] ?? 0)]);
    if (!$owner) Response::forbidden('Acceso restringido a SuperAdmin.');

    $from = aiUsageDate('from');
    $to = aiUsageDate('to');
    if ($from && $to && $from > $to) throw new InvalidArgumentException('La fecha inicial debe ser anterior o igual a la final.');
    $page = aiUsageNumber('page', '1', 100000);
    $limit = aiUsageNumber('limit', '25', 100);
    $sorts = ['date'=>'l.created_at', 'client'=>'l.client_id', 'model'=>'l.model', 'module'=>'l.module', 'status'=>'l.status', 'tokens'=>'l.total_tokens'];
    $sort = aiUsageParam('sort', 12, 'date');
    $dir = aiUsageParam('dir', 4, 'desc');
    if (!isset($sorts[$sort]) || !in_array($dir, ['asc','desc'], true)) throw new InvalidArgumentException('Orden inválido.');
    $clientQuota = aiUsageParam('client_id',10);
    $parts = []; $params = [];
    if ($from) { $parts[] = 'l.created_at >= ?'; $params[] = $from->format('Y-m-d'); }
    if ($to) { $parts[] = 'l.created_at < ?'; $params[] = $to->modify('+1 day')->format('Y-m-d'); }
    if (aiUsageParam('client_id', 10) !== '') { $parts[] = 'l.client_id = ?'; $params[] = aiUsageNumber('client_id', '1', 4294967295); }
    foreach (['model'=>100,'module'=>48,'status'=>24] as $key=>$max) {
        $value = aiUsageParam($key, $max);
        if ($value !== '') { $parts[] = 'l.'.$key.' = ?'; $params[] = $value; }
    }
    $where = $parts ? ' WHERE '.implode(' AND ', $parts) : '';
    $order = $sorts[$sort].' '.strtoupper($dir).', l.id '.strtoupper($dir);

    // Normalizar el calendario del TIMESTAMP solo en esta conexión; no se cambia ningún registro.
    $db = Database::connect();
    $db->exec("SET SESSION time_zone = '+00:00'");
    $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $db->exec('START TRANSACTION READ ONLY');
    $tokens = 'SUM(l.input_tokens) AS input_tokens, SUM(l.output_tokens) AS output_tokens, SUM(l.total_tokens) AS total_tokens, COUNT(l.input_tokens) AS input_known, COUNT(l.output_tokens) AS output_known, COUNT(l.total_tokens) AS total_known, SUM(l.cost_estimated_eur) AS cost_eur, AVG(l.cost_estimated_eur) AS avg_cost_eur, COUNT(l.cost_estimated_eur) AS cost_known, SUM(CASE WHEN l.cost_method=\'tokens\' THEN l.cost_estimated_eur END) AS cost_tokens, SUM(CASE WHEN l.cost_method=\'ponderado\' THEN l.cost_estimated_eur END) AS cost_weighted, SUM(CASE WHEN l.cost_method IS NULL THEN l.cost_estimated_eur END) AS cost_previous';
    $calendar = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $period = [];
    foreach (['all'=>null, 'month'=>[$calendar->format('Y-m-01'), $calendar->modify('first day of next month')->format('Y-m-d')], 'today'=>[$calendar->format('Y-m-d'), $calendar->modify('+1 day')->format('Y-m-d')]] as $key=>$bounds) {
        $period[$key] = Database::get('SELECT COUNT(*) AS operations, '.$tokens.' FROM ai_usage_log l'.($bounds ? ' WHERE l.created_at >= ? AND l.created_at < ?' : ''), $bounds ?? []);
    }
    $selection = Database::get('SELECT COUNT(*) AS operations, '.$tokens.' FROM ai_usage_log l'.$where, $params);
    $groups = [];
    foreach (['clients'=>['l.client_id AS label, c.company_name AS name', ' LEFT JOIN clients c ON c.id=l.client_id', 'l.client_id, c.company_name'], 'models'=>['l.model AS label', '', 'l.model'], 'modules'=>['l.module AS label', '', 'l.module']] as $key=>[$column,$join,$group]) {
        $groups[$key] = Database::all('SELECT '.$column.', COUNT(*) AS operations, '.$tokens.' FROM ai_usage_log l'.$join.$where.' GROUP BY '.$group.' ORDER BY operations DESC, label ASC LIMIT 21', $params);
    }
    $trend = Database::all('SELECT DATE(l.created_at) AS day, COUNT(*) AS operations, SUM(l.total_tokens) AS total_tokens, COUNT(l.total_tokens) AS total_known FROM ai_usage_log l'.$where.' GROUP BY DATE(l.created_at) ORDER BY day DESC LIMIT 30', $params);
    $total = (int)$selection['operations'];
    $pages = max(1, (int)ceil($total / $limit));
    $page = min($page, $pages);
    $offset = ($page-1)*$limit;
    $activity = Database::all('SELECT l.id,l.created_at,l.client_id,c.company_name,l.user_id,u.first_name,u.last_name,l.module,l.action,l.model,l.input_tokens,l.output_tokens,l.total_tokens,l.cost_estimated_eur,l.cost_tariff,l.cost_fx_date,l.cost_method,l.cost_sample_count,l.status FROM ai_usage_log l LEFT JOIN clients c ON c.id=l.client_id LEFT JOIN users u ON u.id=l.user_id AND u.client_id=l.client_id'.$where.' ORDER BY '.$order.' LIMIT '.$limit.' OFFSET '.$offset, $params);
    $fx = Database::get('SELECT MAX(rate_date) AS last_date FROM ai_ecb_usd_rates',[])['last_date'] ?? null;
    $quotaTable=Database::get("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='ai_interpretations'");
    $quotaRows=null;
    if ($quotaTable) {
        $month=$calendar->format('Y-m-01'); $today=$calendar->format('Y-m-d');
        $quotaRows=Database::all("SELECT c.id AS client_id,c.company_name,COALESCE(e.monthly_limit,200) AS monthly_limit,COALESCE(e.daily_limit,30) AS daily_limit,COALESCE(e.concurrency_limit,2) AS concurrency_limit,COALESCE(q.used,0) AS interpretations,COALESCE(q.reserved,0) AS reserved,COALESCE(q.today,0) AS today_used,COALESCE(q.blocked,0) AS blocked FROM clients c LEFT JOIN ai_entitlements e ON e.client_id=c.id LEFT JOIN (SELECT client_id,SUM(state='completed') AS used,SUM(state='reserved' AND updated_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 5 MINUTE)) AS reserved,SUM(reserved_at>=? AND (state='completed' OR (state='reserved' AND updated_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 5 MINUTE)))) AS today,SUM(state='rejected') AS blocked FROM ai_interpretations WHERE reserved_at>=? GROUP BY client_id) q ON q.client_id=c.id WHERE c.is_active=1 AND (e.client_id IS NOT NULL OR c.id=1)".($clientQuota!==''?' AND c.id=?':'')." ORDER BY (COALESCE(q.used,0)+COALESCE(q.reserved,0))/COALESCE(e.monthly_limit,200) DESC,c.id LIMIT 21",$clientQuota!==''?[$today,$month,(int)$clientQuota]:[$today,$month]);
    }
    $db->exec('COMMIT');
    $more = [];
    foreach ($groups as $key=>$rows) { $more[$key] = count($rows)>20; $groups[$key] = array_slice($rows,0,20); }
    Response::success(['period'=>$period,'selection'=>$selection,'groups'=>$groups,'more'=>$more,'trend'=>$trend,'activity'=>$activity,'page'=>$page,'pages'=>$pages,'limit'=>$limit,'timezone'=>'UTC','provider'=>'OpenAI','quota_clients'=>$quotaRows,'fx_date'=>$fx,'fx_stale'=>!$fx || $fx < $calendar->modify('-4 days')->format('Y-m-d')]);
} catch (InvalidArgumentException $error) {
    Response::error($error->getMessage(), 422);
} catch (Throwable $error) {
    if (isset($db)) { try { $db->exec('ROLLBACK'); } catch (Throwable $ignored) {} }
    error_log('[CookinUp AI] Error de lectura de métricas: '.$error::class);
    Response::error('No se pudieron leer los datos de consumo.', 503);
}
