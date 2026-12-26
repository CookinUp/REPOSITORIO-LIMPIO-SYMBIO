<?php

declare(strict_types=1);
final class AiEntitlement {
    public const LIMIT_MESSAGE='Has alcanzado el límite de interpretaciones incluido en tu licencia. Contacta con el administrador para solicitar una ampliación.';
    public static function actor(): array {
        $auth=Auth::authenticate(); $id=(int)($auth['id']??0); $u=getUserWithLicense($id);
        $client=(int)($u['client_id']??0);
        if (!$u || $client<1 || $client!==(int)($auth['clientId']??0) || !self::allowsRole($u) || ($u['role']??'')!==($auth['role']??'')) Response::forbidden('El Importador Inteligente no está disponible para esta cuenta.');
        return [$client,$id,$u];
    }
    private static function allowsRole(array $user): bool {
        return in_array($user['role']??null,['admin','management','chef_ejecutivo'],true);
    }
    public static function get(int $client,array $user): ?array {
        if (!self::allowsRole($user) || Auth::isDemoLicense($user)) return null;
        $enabled=defined('COOKINUP_AI_IMPORT_ENABLED') ? COOKINUP_AI_IMPORT_ENABLED : getenv('COOKINUP_AI_IMPORT_ENABLED');
        if (!in_array($enabled,[true,1,'1'],true) || !in_array($user['license_status']??null,['active'],true)) return null;
        $e=Database::get('SELECT status,monthly_limit,daily_limit,concurrency_limit,starts_on,ends_on FROM ai_entitlements WHERE client_id=?',[$client]);
        if (!$e && $client===1) return ['monthly_limit'=>200,'daily_limit'=>30,'concurrency_limit'=>2];
        if (!$e || $e['status']!=='active') return null;
        $today=self::clock()->format('Y-m-d');
        if (!$e['starts_on'] || $e['starts_on']>$today || ($e['ends_on'] && $e['ends_on']<$today)) return null;
        return $e;
    }
    public static function clock(): DateTimeImmutable { return new DateTimeImmutable('now',new DateTimeZone('UTC')); }
    public static function uuid(mixed $v): string {
        if (!is_string($v)||!preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/',$v)) throw new RuntimeException('Identificador de interpretación inválido. Recarga la página.',422);
        return $v;
    }
    public static function counts(int $client,DateTimeImmutable $at): array {
        return Database::get("SELECT COUNT(*) AS month_used,COUNT(CASE WHEN reserved_at>=? THEN 1 END) AS day_used FROM ai_interpretations WHERE client_id=? AND reserved_at>=? AND (state='completed' OR (state='reserved' AND updated_at>=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 MINUTE)))",[$at->format('Y-m-d'),$client,$at->format('Y-m-01')])??[];
    }
    public static function rejected(int $client,int $user,string $id,string $source): void {
        Database::run("INSERT IGNORE INTO ai_interpretations (client_id,request_id,user_id,source_type,state,reserved_at,updated_at) VALUES (?,?,?,?,'rejected',UTC_TIMESTAMP(),UTC_TIMESTAMP())",[$client,$id,$user,$source]);
    }
    public static function reserve(int $client,int $user,string $id,string $source,string $hash): void {
        Database::beginTransaction();
        try {
            if (!Database::get('SELECT id FROM clients WHERE id=? AND is_active=1 FOR UPDATE',[$client])) throw new RuntimeException('Cliente no disponible.',403);
            $actor=getUserWithLicense($user); // Releer licencia principal dentro del bloqueo.
            $e=$actor && !empty($actor['is_active']) && (int)$actor['client_id']===$client ? self::get($client,$actor) : null;
            if (!$e) { self::rejected($client,$user,$id,$source); Database::commit(); throw new RuntimeException('El Importador Inteligente no está disponible para esta cuenta.',403); }
            Database::run("UPDATE ai_interpretation_steps SET state='failed',updated_at=UTC_TIMESTAMP() WHERE client_id=? AND state='running' AND updated_at<DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 MINUTE)",[$client]);
            Database::run("UPDATE ai_interpretations SET state='failed',updated_at=UTC_TIMESTAMP() WHERE client_id=? AND state='reserved' AND updated_at<DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 MINUTE)",[$client]);
            $existing=Database::get('SELECT user_id,source_type,state,reserved_at FROM ai_interpretations WHERE client_id=? AND request_id=?',[$client,$id]);
            if ($existing && ((int)$existing['user_id']!==$user || $existing['source_type']!==$source)) throw new RuntimeException('Interpretación no disponible.',409);
            $step=Database::get('SELECT state,attempts FROM ai_interpretation_steps WHERE client_id=? AND request_id=? AND payload_hash=?',[$client,$id,$hash]);
            if ($step && ($step['state']!=='failed' || (int)$step['attempts']>=3)) throw new RuntimeException('La misma solicitud ya se procesó, está en curso o agotó sus reintentos.',409);
            if ($existing && $source==='single' && !$step && $existing['state']!=='rejected') throw new RuntimeException('Identificador asociado a otra interpretación.',409);
            $at=self::clock();
            if ($existing && $existing['state']==='completed' && $existing['reserved_at']<$at->modify('-2 hours')->format('Y-m-d H:i:s')) throw new RuntimeException('El documento caducó. Vuelve a cargarlo para iniciar otra interpretación.',409);
            $running=Database::get("SELECT COUNT(*) n FROM ai_interpretation_steps WHERE client_id=? AND state='running'",[$client]);
            $steps=Database::get('SELECT COUNT(*) n FROM ai_interpretation_steps WHERE client_id=? AND request_id=?',[$client,$id]);
            $counts=self::counts($client,$at);
            $charged=$existing && in_array($existing['state'],['reserved','completed'],true);
            if ((!$charged && ((int)$counts['month_used'] >= (int)$e['monthly_limit'] || (int)$counts['day_used'] >= (int)$e['daily_limit'])) || (int)$running['n'] >= (int)$e['concurrency_limit'] || (!$step && (int)$steps['n']>=100)) {
                self::rejected($client,$user,$id,$source); Database::commit();
                if ((int)$running['n'] >= (int)$e['concurrency_limit']) throw new RuntimeException('Hay demasiadas interpretaciones en curso. Espera a que termine alguna.',429);
                if (!$step && (int)$steps['n']>=100) throw new RuntimeException('El documento ya alcanzó su límite de bloques.',429);
                throw new RuntimeException(self::LIMIT_MESSAGE,429);
            }
            if (!$existing) Database::run("INSERT INTO ai_interpretations (client_id,request_id,user_id,source_type,state,reserved_at,updated_at) VALUES (?,?,?,?,'reserved',UTC_TIMESTAMP(),UTC_TIMESTAMP())",[$client,$id,$user,$source]);
            elseif (!$charged) Database::run("UPDATE ai_interpretations SET state='reserved', reserved_at=UTC_TIMESTAMP(),updated_at=UTC_TIMESTAMP() WHERE client_id=? AND request_id=?",[$client,$id]);
            else Database::run('UPDATE ai_interpretations SET updated_at=UTC_TIMESTAMP() WHERE client_id=? AND request_id=?',[$client,$id]);
            Database::run("INSERT INTO ai_interpretation_steps (client_id,request_id,payload_hash,state,attempts,updated_at) VALUES (?,?,?,'running',1,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE state='running',attempts=attempts+1,updated_at=UTC_TIMESTAMP()",[$client,$id,$hash]);
            Database::commit();
        } catch (Throwable $e) { Database::rollback(); throw $e; }
    }
    public static function close(int $client,string $id,string $hash,bool $ok): void {
        Database::beginTransaction();
        try {
            Database::get('SELECT id FROM clients WHERE id=? FOR UPDATE',[$client]);
            Database::run("UPDATE ai_interpretation_steps SET state=?,updated_at=UTC_TIMESTAMP() WHERE client_id=? AND request_id=? AND payload_hash=? AND state='running'",[$ok?'completed':'failed',$client,$id,$hash]);
            if ($ok) Database::run("UPDATE ai_interpretations SET state='completed',updated_at=UTC_TIMESTAMP() WHERE client_id=? AND request_id=? AND state='reserved'",[$client,$id]);
            else Database::run("UPDATE ai_interpretations i SET state='failed',updated_at=UTC_TIMESTAMP() WHERE i.client_id=? AND i.request_id=? AND i.state='reserved' AND NOT EXISTS (SELECT 1 FROM ai_interpretation_steps s WHERE s.client_id=i.client_id AND s.request_id=i.request_id AND s.state='running')",[$client,$id]);
            Database::commit();
        } catch(Throwable $e){Database::rollback();throw $e;}
    }
}
