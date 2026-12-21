<?php

declare(strict_types=1);
final class AiDocument {
    public static function current(int $client): ?array {
        $row=Database::get('SELECT status, mode, monthly_price_eur, monthly_limit, daily_limit, concurrency_limit, starts_on, ends_on FROM ai_entitlements WHERE client_id=?',[$client]);
        if (!$row || $row['status']==='not_contracted') return null;
        $today=gmdate('Y-m-d');
        $row['mode']=$client===1?'test':$row['mode'];
        $row['tool']='Importador Inteligente de Recetas y ProductSync';
        $row['effective']=$row['status']==='active' && $row['starts_on'] && $row['starts_on'] <= $today && (!$row['ends_on'] || $row['ends_on'] >= $today);
        $row['payable_monthly_eur']=$row['mode']==='test' || !$row['effective']?'0.00':$row['monthly_price_eur'];
        return $row;
    }
    public static function snapshot(int $client,mixed $include,bool $sign): ?string {
        if (!in_array($include,[null,false,true,0,1,'0','1'],true)) throw new InvalidArgumentException('Selección de Cookin’Up AI no válida.');
        if (!$include) return null;
        if ($sign) throw new InvalidArgumentException('Guarda y revisa el borrador con Cookin’Up AI antes de marcarlo como firmado.');
        $row=self::current($client);
        if (!$row || !$row['effective']) throw new InvalidArgumentException('El cliente no tiene Cookin’Up AI activo y vigente para copiar al contrato.');
        return json_encode($row,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
    }
    public static function describe(array $row, mixed $vat=null): string {
        // El texto histórico permanece intacto; solo las condiciones nuevas incluyen ambas herramientas.
        $new=($row['tool']??null)==='Importador Inteligente de Recetas y ProductSync';
        $status=['active'=>'Activo','suspended'=>'Suspendido','cancelled'=>'Cancelado'];
        return ($row['tool']??'Importador Inteligente').' · '.($row['mode']==='test'?'Pruebas':'Comercial').' · '.($status[$row['status']]??'No disponible')
            .' · '.($row['effective']?'Vigente':'No vigente').' · '.number_format((float)$row['monthly_price_eur'],2,',','.').' €/mes de referencia sin IVA'
            .' · '.number_format((float)$row['payable_monthly_eur'],2,',','.').' €/mes de complemento sin IVA'.($new?' · Bolsa compartida':'')
            .($new && is_numeric($vat) ? ' · '.number_format(round((float)$row['monthly_price_eur']*(1+(float)$vat/100),2),2,',','.').' €/mes de referencia con IVA · '.number_format(round((float)$row['payable_monthly_eur']*(1+(float)$vat/100),2),2,',','.').' €/mes de complemento con IVA' : '')
            .' · '.$row['monthly_limit'].' interpretaciones/mes · '.$row['daily_limit'].'/día · '.$row['concurrency_limit'].' simultáneas'
            .' · '.($row['starts_on']??'Inicio no indicado').' → '.($row['ends_on']??'Sin fecha de fin');
    }
    public static function decode(mixed $snapshot): ?array {
        if (!is_string($snapshot) || $snapshot==='') return null;
        $row=json_decode($snapshot,true);
        return is_array($row) && isset($row['payable_monthly_eur'],$row['monthly_limit']) ? $row : null;
    }
    public static function contractSelection(int $client): array {
        $original=Database::get("SELECT * FROM symbio_contratos WHERE client_id=? AND parent_contract_id IS NULL ORDER BY (firmado=1) DESC,created_at DESC,id DESC LIMIT 1",[$client]);
        if (!$original) return [null,[]];
        $annexes=Database::all("SELECT id,numero,fecha_inicio,fecha_fin,fecha_firma FROM symbio_contratos WHERE client_id=? AND parent_contract_id=? AND firmado=1 ORDER BY fecha_inicio DESC,id DESC",[$client,$original['id']]);
        $current=Database::get("SELECT * FROM symbio_contratos WHERE client_id=? AND parent_contract_id=? AND firmado=1 AND fecha_inicio<=UTC_DATE() AND (fecha_fin IS NULL OR fecha_fin>=UTC_DATE()) ORDER BY fecha_inicio DESC,id DESC LIMIT 1",[$client,$original['id']]);
        if ($annexes) $annexes[] = array_intersect_key($original, array_flip(['id','numero','fecha_inicio','fecha_fin','fecha_firma']));
        return [$current??$original,$annexes];
    }
    public static function contractMoney(array $doc): array {
        $ai=self::decode($doc['cookinup_ai_snapshot']??null);
        $vat=$doc['iva_porcentaje']??null;
        $month=self::total($doc['precio_mensual']??null,$ai);
        $year=self::total($doc['precio_anual']??null,$ai,true);
        return ['monthly'=>$month,'annual'=>$year,'vat'=>$vat===null?null:(float)$vat,
            'monthly_with_vat'=>$month===null||$vat===null?null:round($month*(1+(float)$vat/100),2),
            'annual_with_vat'=>$year===null||$vat===null?null:round($year*(1+(float)$vat/100),2)];
    }
    public static function licenseMoney(array $lic, ?array $ai, ?array $doc): array {
        $baseMonth=$lic['effective_price_monthly']??$lic['price_monthly']??null;
        $baseYear=$lic['effective_price_yearly']??$lic['price_yearly']??null;
        $scope=(int)($doc['max_restaurantes']??$lic['effective_max_restaurants']??$lic['max_restaurants']??0);
        $enterprise=($lic['plan_code']??null)==='empresa_premium';
        $appcc=(int)($lic['mod_appcc_registros']??0)===1;
        $consult=$enterprise && (int)($lic['mod_consultoria']??0)===1;
        $known=(!$appcc&&!$enterprise)||$scope>0;
        $extras=$known?round(($appcc?(float)($lic['precio_appcc_registros']??25)*$scope:0)+($consult?(float)($lic['precio_consultoria']??18):0)+(float)($ai['payable_monthly_eur']??0),2):null;
        $factor=$enterprise?$scope:1;
        return ['base_monthly'=>$baseMonth,'base_annual'=>$baseYear,'monthly_addons'=>$extras,'restaurants'=>$scope>0?$scope:null,
            'monthly'=>$known&&$baseMonth!==null?round((float)$baseMonth*$factor+$extras,2):null,
            'annual'=>$known&&$baseYear!==null?round((float)$baseYear*$factor+12*$extras,2):null];
    }
    public static function total(mixed $base, ?array $ai, bool $annual=false): ?float {
        if ($base===null || $base==='') return null;
        return round((float)$base + (float)($ai['payable_monthly_eur']??0)*($annual?12:1),2);
    }
}
