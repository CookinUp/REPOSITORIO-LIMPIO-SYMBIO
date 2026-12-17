<?php

declare(strict_types=1);
require_once __DIR__.'/OpenAIUsageCost.php';
require_once __DIR__.'/EcbRates.php';
final class UsageCostRecorder {
    public const DIRECT = ['luna-standard-2026-12-17','mini-standard-2026-12-17'];
    public static function estimate(array $usage,string $model,string $tier,string $day,array $fx, ?string &$reason): ?array {
        $direct=OpenAIUsageCost::estimate($usage,$model,$tier,$day,(string)$fx['usd_per_eur'],$fx['rate_date'],$reason);
        if ($direct) return $direct+['method'=>'tokens','sample'=>null];
        if (!in_array($reason,['lecturas_cache_no_validos','escrituras_cache_no_validos'],true)) return null;
        $mini=in_array($model,['gpt-4.1-mini','gpt-4.1-mini-2025-04-14'],true);
        $tariff=self::DIRECT[$mini?1:0];
        $input=$usage['input_tokens']??null; $output=$usage['output_tokens']??null;
        if (!is_int($input)||!is_int($output)||$input<0||$output<0||$input>($mini?128000:272000)||$output>($mini?32768:128000)) return null;
        $details=$usage['input_tokens_details']??[];
        foreach (['cached_tokens','cache_write_tokens'] as $key) if (isset($details[$key]) && (!is_int($details[$key]) || $details[$key]<0 || $details[$key]>$input)) return null;
        if (($details['cached_tokens']??0)+($details['cache_write_tokens']??0)>$input || ($mini && !empty($details['cache_write_tokens']))) return null;
        $sample=Database::get("SELECT COUNT(*) n,SUM(input_tokens) i,SUM(cached_input_tokens) c,SUM(COALESCE(cache_write_tokens,0)) w FROM ai_usage_log WHERE model=? AND cost_tariff=? AND cost_service_tier=? AND cost_method='tokens' AND created_at>=DATE_SUB(?, INTERVAL 30 DAY) AND created_at<? AND cached_input_tokens IS NOT NULL AND input_tokens>0", [$model,$tariff,$tier,$day,$day]);
        $n=(int)($sample['n']??0); $sum=(float)($sample['i']??0);
        if ($n<10 || $sum<=0) { $reason='muestra_ponderada_insuficiente'; return null; }
        $cached=$details['cached_tokens']??null; $writes=$mini?0:($details['cache_write_tokens']??null);
        if ($cached===null && $writes===null) { $cached=$input*(float)$sample['c']/$sum; $writes=$input*(float)$sample['w']/$sum; }
        elseif ($cached===null) { $basis=$sum-(float)$sample['w']; if ($basis<=0) return null; $cached=($input-$writes)*(float)$sample['c']/$basis; }
        elseif ($writes===null) { $basis=$sum-(float)$sample['c']; if ($basis<=0) return null; $writes=($input-$cached)*(float)$sample['w']/$basis; }
        if ($cached<0 || $writes<0 || $cached+$writes>$input+0.00001) return null;
        $ordinary=max(0,$input-$cached-$writes);
        $usd=($ordinary*($mini?400:100)+$cached*($mini?100:10)+$writes*125+$output*($mini?1600:500))/1000000000;
        $reason=null;
        return ['method'=>'ponderado','sample'=>$n,'tariff'=>$tariff,'eur'=>number_format($usd/(float)$fx['usd_per_eur'],12,'.',''),'rate'=>$fx['usd_per_eur'],'date'=>$fx['rate_date']];
    }
    public static function apply(array $usage,string $model,string $tier,string $day,string $id,int $clientId,int $userId): ?string {
        $fx=EcbRates::forDay($day);
        if (!$fx) return 'sin_referencia_bce';
        $cost=self::estimate($usage,$model,$tier,$day,$fx,$reason);
        if (!$cost) return $reason;
        Database::run('UPDATE ai_usage_log SET cost_estimated_eur=?,cost_tariff=?,cost_fx_usd_per_eur=?,cost_fx_date=?,cost_method=?,cost_sample_count=? WHERE id=? AND client_id=? AND user_id=? AND cost_estimated_eur IS NULL',[$cost['eur'],$cost['tariff'],$cost['rate'],$cost['date'],$cost['method'],$cost['sample'],$id,$clientId,$userId]);
        return null;
    }
}
