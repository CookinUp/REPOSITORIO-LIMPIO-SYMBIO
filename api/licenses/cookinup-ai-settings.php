<?php

declare(strict_types=1);
final class AiLicenseSettings {
    public static function validate(mixed $data,int $client): array {
        if (!is_array($data)) throw new InvalidArgumentException('Configuración Cookin’Up AI inválida.');
        $status=$data['status']??null; $mode=$data['mode']??null;
        if (!in_array($status,['not_contracted','active','suspended','cancelled'],true) || !in_array($mode,['commercial','test'],true)) throw new InvalidArgumentException('Estado o modalidad no válidos.');
        if ($client===1) $mode='test';
        $price=$data['monthly_price_eur']??null;
        if (!is_string($price)||!preg_match('/\A[0-9]{1,7}(?:\.[0-9]{1,2})?\z/',$price)) throw new InvalidArgumentException('Precio mensual inválido; usa hasta dos decimales.');
        $limits=[];
        foreach (['monthly_limit'=>100000,'daily_limit'=>10000,'concurrency_limit'=>20] as $key=>$max) {
            $value=$data[$key]??null;
            if ((!is_string($value)&&!is_int($value)) || !ctype_digit((string)$value) || (int)$value<1 || (int)$value>$max) throw new InvalidArgumentException('Límite inválido: '.$key);
            $limits[$key]=(int)$value;
        }
        if ($limits['daily_limit']>$limits['monthly_limit']) throw new InvalidArgumentException('El límite diario no puede superar el mensual.');
        $dates=[];
        foreach (['starts_on','ends_on'] as $key) {
            $v=$data[$key]??'';
            if ($v==='') { $dates[$key]=null; continue; }
            if (!is_string($v)||!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/',$v)||$v<'1000-01-01') throw new InvalidArgumentException('Fecha inválida.');
            $date=DateTimeImmutable::createFromFormat('!Y-m-d',$v,new DateTimeZone('UTC'));
            if (!$date||$date->format('Y-m-d')!==$v) throw new InvalidArgumentException('Fecha inválida.');
            $dates[$key]=$v;
        }
        if (($dates['ends_on'] && !$dates['starts_on']) || ($dates['starts_on']&&$dates['ends_on']&&$dates['ends_on']<$dates['starts_on'])) throw new InvalidArgumentException('Vigencia inválida.');
        if ($status==='active'&&!$dates['starts_on']) throw new InvalidArgumentException('Indica el inicio del servicio activo.');
        return ['status'=>$status,'mode'=>$mode,'monthly_price_eur'=>$price]+$limits+$dates;
    }

    public static function save(int $client,int $license,int $actor,array $values): void {
        $owner=Database::get('SELECT id FROM clients WHERE id=? AND is_active=1 FOR UPDATE',[$client]);
        if (!$owner) throw new InvalidArgumentException('El cliente ya no está activo.');
        $old=Database::get('SELECT status,mode,monthly_price_eur,monthly_limit,daily_limit,concurrency_limit,starts_on,ends_on FROM ai_entitlements WHERE client_id=?',[$client]);
        Database::run('INSERT INTO ai_entitlements (client_id,status,mode,monthly_price_eur,monthly_limit,daily_limit,concurrency_limit,starts_on,ends_on,updated_by,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE status=?,mode=?,monthly_price_eur=?,monthly_limit=?,daily_limit=?,concurrency_limit=?,starts_on=?,ends_on=?,updated_by=?,updated_at=UTC_TIMESTAMP()',array_merge([$client],array_values($values),[$actor],array_values($values),[$actor]));
        Database::run('INSERT INTO activity_log (user_id,client_id,action,entity_type,entity_id,details,ip_address) VALUES (?,?,?,?,?,?,?)',[$actor,$client,'update_ai_entitlement','license',$license,json_encode(['before'=>$old,'after'=>$values],JSON_THROW_ON_ERROR),getClientIp()]);
    }
}
