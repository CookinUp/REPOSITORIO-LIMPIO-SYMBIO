<?php

declare(strict_types=1);
final class EcbRates {
    public const URL = 'https://www.ecb.europa.eu/stats/eurofxref/eurofxref-hist-90d.xml';
    public static function parse(string $xml, string $today): array {
        if (strlen($xml)>1048576 || stripos($xml,'<!DOCTYPE')!==false) throw new RuntimeException('XML BCE inválido');
        $doc=new DOMDocument();
        if (!@$doc->loadXML($xml, LIBXML_NONET) || $doc->doctype) throw new RuntimeException('XML BCE inválido');
        $xpath=new DOMXPath($doc);
        $xpath->registerNamespace('ecb','http://www.ecb.int/vocabulary/2002-08-01/eurofxref');
        $rates=[];
        foreach ($xpath->query('//ecb:Cube[@time]/ecb:Cube[@currency="USD"]') as $node) {
            $day=$node->parentNode->getAttribute('time'); $rate=$node->getAttribute('rate');
            $date=DateTimeImmutable::createFromFormat('!Y-m-d',$day,new DateTimeZone('UTC'));
            if (!$date || $date->format('Y-m-d')!==$day || $day>$today || !preg_match('/\A[0-9]{1,3}(?:\.[0-9]{1,8})?\z/',$rate) || (float)$rate<=0) throw new RuntimeException('Referencia BCE inválida');
            if (isset($rates[$day])) throw new RuntimeException('Fecha BCE duplicada');
            $rates[$day]=$rate;
        }
        if (!$rates) throw new RuntimeException('Sin referencias BCE');
        ksort($rates); return $rates;
    }
    public static function fetch(): array {
        $ch=curl_init(self::URL); $xml='';
        curl_setopt_array($ch,[CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_WRITEFUNCTION=>static function($ch,string $part) use (&$xml): int {
            if (strlen($xml)+strlen($part)>1048576) return 0;
            $xml.=$part; return strlen($part);
        }]);
        if (!curl_exec($ch) || curl_getinfo($ch,CURLINFO_HTTP_CODE)!==200) throw new RuntimeException('No se pudo descargar la referencia BCE');
        return self::parse($xml,gmdate('Y-m-d'));
    }
    public static function forDay(string $day): ?array {
        $minimum=(new DateTimeImmutable($day,new DateTimeZone('UTC')))->modify('-4 days')->format('Y-m-d');
        return Database::get('SELECT rate_date,usd_per_eur FROM ai_ecb_usd_rates WHERE rate_date BETWEEN ? AND ? ORDER BY rate_date DESC LIMIT 1',[$minimum,$day]);
    }
}
