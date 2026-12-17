<?php

declare(strict_types=1);

final class OpenAIUsageCost {
    // Standard, USD por millón: https://developers.openai.com/api/docs/models/gpt-6-luna
    private const TARIFFS = [
        'gpt-6-luna' => ['luna-standard-2026-12-17',100,10,125,500,272000,128000],
        'gpt-4.1-mini' => ['mini-standard-2026-12-17',400,100,0,1600,128000,32768],
    ];

    public static function estimate(array $usage, string $model, mixed $tier, string $day, mixed $rate, mixed $fxDate, ?string &$reason = null): ?array {
        if ($model === 'gpt-4.1-mini-2025-04-14') $model = 'gpt-4.1-mini';
        $reason = 'modelo_no_cubierto';
        if (!isset(self::TARIFFS[$model])) return null;
        $reason = $tier === null ? 'nivel_no_informado' : 'nivel_no_estandar';
        if (!in_array($tier, ['default','standard'], true)) return null;
        [$tariff,$inputRate,$cachedRate,$writeRate,$outputRate,$inputMax,$outputMax] = self::TARIFFS[$model];
        $input = $usage['input_tokens'] ?? null;
        $output = $usage['output_tokens'] ?? null;
        $cached = $usage['input_tokens_details']['cached_tokens'] ?? null;
        $writes = $usage['input_tokens_details']['cache_write_tokens'] ?? ($writeRate === 0 ? 0 : null);
        foreach (['tokens_entrada'=>$input,'tokens_salida'=>$output,'lecturas_cache'=>$cached,'escrituras_cache'=>$writes] as $label=>$value) {
            if (!is_int($value) || $value < 0) { $reason = $label.'_no_validos'; return null; }
        }
        $reason = 'tokens_fuera_de_tarifa_o_incoherentes';
        if ($input > $inputMax || $output > $outputMax || ($writeRate === 0 && $writes !== 0) || $cached > $input || $writes > $input - $cached) return null;
        // USD por EUR publicado por el BCE. Sin un dato vigente no se usa una tasa supuesta.
        $reason = 'cambio_no_configurado_o_invalido';
        if (!is_string($rate) || !preg_match('/\A[0-9]{1,3}(?:\.[0-9]{1,8})?\z/', $rate) || (float)$rate <= 0) return null;
        $reason = 'fecha_cambio_no_configurada_o_invalida';
        if (!is_string($fxDate) || !preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $fxDate)) return null;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $fxDate, new DateTimeZone('UTC'));
        if (!$date || $date->format('Y-m-d') !== $fxDate) return null;
        if ($fxDate > $day) { $reason = 'fecha_cambio_futura'; return null; }
        if ($date->modify('+4 days')->format('Y-m-d') < $day) { $reason = 'cambio_vencido'; return null; }
        $reason = null;
        $usd = (($input-$cached-$writes)*$inputRate + $cached*$cachedRate + $writes*$writeRate + $output*$outputRate) / 1000000000;
        return ['tariff'=>$tariff,'eur'=>number_format($usd / (float)$rate, 12, '.', ''), 'rate'=>$rate, 'date'=>$fxDate, 'cached'=>$cached, 'writes'=>$writes];
    }
}
