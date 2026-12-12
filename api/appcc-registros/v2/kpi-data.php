<?php
function appccKpiScalar(string $sql,array $params=[]): int {
    try{$row=Database::get($sql,$params);return (int)($row['value']??0);}catch(Throwable $e){return 0;}
}
function appccKpiSeasonActive(array $restaurant,string $date): bool {
    if(empty($restaurant['es_temporada']))return true;
    $open=$restaurant['fecha_apertura_temporada']??null;$close=$restaurant['fecha_cierre_temporada']??null;if(!$open||!$close)return true;
    $md=substr($date,5);$openMd=substr($open,5);$closeMd=substr($close,5);
    return $openMd<=$closeMd?($md>=$openMd&&$md<=$closeMd):($md>=$openMd||$md<=$closeMd);
}
function appccKpiSnapshot(int $clientId,string $date): array {
    $month=substr($date,0,7);$day=(int)substr($date,8,2);$daysInMonth=(int)date('t',strtotime($date));$elapsed=max(0,min($day,$daysInMonth));
    $restaurants=[];try{$restaurants=Database::all("SELECT r.id,r.name,r.es_temporada,r.fecha_apertura_temporada,r.fecha_cierre_temporada FROM restaurants r WHERE r.client_id=? AND r.is_active=1 AND EXISTS (SELECT 1 FROM appcc_equipos ae WHERE ae.restaurant_id=r.id AND ae.client_id=r.client_id AND ae.activo=1) ORDER BY r.name",[$clientId]);}catch(Throwable $e){}
    $perRestaurant=[];$totalIncidents=0;$tenantDates=[];
    foreach($restaurants as $restaurant){
        $restaurantId=(int)$restaurant['id'];$active=appccKpiSeasonActive($restaurant,$date);
        $dates=[];
        try{$rows=Database::all("SELECT DISTINCT fecha FROM (SELECT fecha FROM appcc_registros WHERE client_id=? AND restaurant_id=? AND mes_anio=? UNION SELECT fecha FROM appcc_registros_v2 WHERE client_id=? AND restaurant_id=? AND mes_anio=?) x",[$clientId,$restaurantId,$month,$clientId,$restaurantId,$month]);foreach($rows as $row){$d=(string)$row['fecha'];$dates[$d]=true;$tenantDates[$d]=true;}}catch(Throwable $e){}
        $incidentsV1=appccKpiScalar("SELECT COUNT(*) value FROM appcc_registros WHERE client_id=? AND restaurant_id=? AND estado='incidencia' AND (accion_correctora IS NULL OR accion_correctora='')",[$clientId,$restaurantId]);
        $incidentsV2=appccKpiScalar("SELECT COUNT(*) value FROM appcc_registros_v2 WHERE client_id=? AND restaurant_id=? AND estado='incidencia' AND (accion_correctora IS NULL OR accion_correctora='')",[$clientId,$restaurantId]);
        $incidents=$incidentsV1+$incidentsV2;$totalIncidents+=$incidents;$daysWith=count($dates);$daysWithout=$active?max(0,$elapsed-$daysWith):0;$compliance=$daysInMonth>0?round($daysWith/$daysInMonth*100):0;
        $close=null;try{$close=Database::get('SELECT id,cerrado_at FROM appcc_cierres_mes WHERE client_id=? AND restaurant_id=? AND mes_anio=?',[$clientId,$restaurantId,$month]);}catch(Throwable $e){}
        $perRestaurant[]=['restaurant_id'=>$restaurantId,'restaurant_name'=>$restaurant['name'],'en_temporada'=>$active,'es_temporada'=>(bool)$restaurant['es_temporada'],'incidencias'=>$incidents,'cumplimiento'=>$compliance,'dias_con_reg'=>$daysWith,'dias_sin_reg'=>$daysWithout,'cierre_cerrado'=>(bool)$close,'cierre_fecha'=>$close['cerrado_at']??null,'tiene_registros'=>$daysWith>0];
    }
    $tenantDays=count($tenantDates);return ['incidenciasAppcc'=>$totalIncidents,'mesActual'=>$month,'appccCumplimiento'=>$daysInMonth>0?round($tenantDays/$daysInMonth*100):0,'appccDiasSin'=>max(0,$elapsed-$tenantDays),'appccDiasCon'=>$tenantDays,'appccPorRestaurante'=>$perRestaurant];
}
