<?php

declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/UsageCostRecorder.php';
try {
    $rates=EcbRates::fetch();
    $today=gmdate('Y-m-d');
    if (array_key_last($rates)<gmdate('Y-m-d',time()-4*86400)) throw new RuntimeException('Fuente BCE desactualizada');
    Database::connect()->exec("SET SESSION time_zone = '+00:00'");
    Database::beginTransaction();
    foreach ($rates as $date=>$rate) Database::run('INSERT INTO ai_ecb_usd_rates (rate_date,usd_per_eur) VALUES (?,?) ON DUPLICATE KEY UPDATE usd_per_eur=?',[$date,$rate,$rate]);
    Database::commit();
    $enabled=defined('OPENAI_COST_STANDARD_VERIFIED') ? OPENAI_COST_STANDARD_VERIFIED : getenv('OPENAI_COST_STANDARD_VERIFIED');
    $filled=0;
    if (in_array($enabled,[true,1,'1'],true)) {
        $cursor='0';
        for ($batch=0;$batch<10;$batch++) {
            $rows=Database::all("SELECT id,client_id,user_id,model,input_tokens,output_tokens,cached_input_tokens,cache_write_tokens,cost_service_tier,DATE(created_at) AS operation_day FROM ai_usage_log WHERE id>? AND cost_estimated_eur IS NULL AND cost_service_tier IS NOT NULL AND input_tokens IS NOT NULL AND output_tokens IS NOT NULL AND created_at>=DATE_SUB(?, INTERVAL 90 DAY) ORDER BY id LIMIT 100",[$cursor,$today]);
            if (!$rows) break;
            foreach ($rows as $row) {
                $cursor=(string)$row['id'];
                $details=[];
                foreach (['cached_tokens'=>'cached_input_tokens','cache_write_tokens'=>'cache_write_tokens'] as $key=>$column) if ($row[$column]!==null) $details[$key]=(int)$row[$column];
                $usage=['input_tokens'=>(int)$row['input_tokens'],'output_tokens'=>(int)$row['output_tokens'],'input_tokens_details'=>$details];
                if (UsageCostRecorder::apply($usage,$row['model'],$row['cost_service_tier'],$row['operation_day'],$cursor,(int)$row['client_id'],(int)$row['user_id'])===null) $filled++;
            }
        }
    }
    echo 'BCE actualizado hasta '.array_key_last($rates).'; estimaciones recuperadas: '.$filled.PHP_EOL;
} catch (Throwable $e) {
    try { Database::rollback(); } catch (Throwable $ignored) {}
    fwrite(STDERR,'CookinUp AI: no se pudo completar la sincronización BCE. Se mantienen las referencias guardadas.'.PHP_EOL);
    exit(1);
}
