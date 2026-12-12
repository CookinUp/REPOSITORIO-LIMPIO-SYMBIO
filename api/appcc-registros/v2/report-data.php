<?php
require_once __DIR__.'/../../config/bootstrap.php';

function appccReportRestaurant(int $restaurantId,int $clientId,array $user): array {
    $rest=Database::get('SELECT * FROM restaurants WHERE id=? AND client_id=? AND is_active=1',[$restaurantId,$clientId]);
    if(!$rest)Response::notFound('Restaurante no encontrado');
    if(in_array($user['role']??'',['chef','staff'],true)&&(int)($user['restaurantId']??0)!==$restaurantId)Response::forbidden('Solo puedes consultar tu restaurante');
    return $rest;
}
function appccReportDetail(array $r): string {
    if((int)($r['source_version']??1)===1){
        $parts=[];if($r['temperatura']!==null)$parts[]=$r['temperatura'].' °C';if($r['valor_numerico']!==null)$parts[]=$r['valor_numerico'];
        foreach(['nombre_item','punto_medicion','producto_limpieza','metodo_limpieza','superficie_zona'] as $k)if(!empty($r[$k]))$parts[]=$r[$k];
        return implode(' · ',$parts)?:'Registro histórico';
    }
    return match($r['familia']){
        'temperatura'=>"Temperatura: {$r['temperatura_c']} °C".($r['limite_min_c']!==null?" · mín. {$r['limite_min_c']} °C":'').($r['limite_max_c']!==null?" · máx. {$r['limite_max_c']} °C":''),
        'abatimiento'=>"{$r['producto']} · {$r['tipo_abatimiento']} · {$r['temperatura_entrada_c']} °C → {$r['temperatura_salida_c']} °C · {$r['duracion_minutos']} min",
        'aceite'=>$r['metodo_medicion']==='medidor'?"Polares: {$r['compuestos_polares_pct']} % · {$r['aceite_temperatura_c']} °C":"Visual: {$r['color_visual']}, {$r['turbidez_visual']}, {$r['olor_visual']}",
        'agua'=>"{$r['punto_medicion']} · Cloro: {$r['cloro_residual_mg_l']} mg/L".($r['ph']!==null?" · pH {$r['ph']}":''),
        'limpieza'=>"{$r['zona_elemento']} · {$r['producto_limpieza_v2']} · {$r['metodo_aplicacion']}",
        'lavavajillas'=>"Lavado {$r['temperatura_lavado_c']} °C · Aclarado {$r['temperatura_aclarado_c']} °C",
        'plagas'=>"Trampas: ".($r['trampas_revisadas']?'revisadas':'pendientes')." · Evidencias: ".($r['evidencias_ausentes']?'ausentes':'detectadas'),
        'formacion'=>"{$r['formador_nombre']} · {$r['contenido']}",
        'trazabilidad'=>"{$r['traza_producto']} · {$r['traza_proveedor']} · lote {$r['traza_lote']}",
        'recepcion'=>"{$r['recepcion_producto']} · {$r['recepcion_proveedor']} · {$r['tipo_producto']}".($r['recepcion_temperatura_c']!==null?" · {$r['recepcion_temperatura_c']} °C":''),
        'anisakis'=>"{$r['especie']} · lote {$r['lote_albaran']} · {$r['metodo_tratamiento']}",
        'verduras'=>"{$r['producto_variedad']} · {$r['concentracion_ppm']} ppm · {$r['tiempo_inmersion_min']} min",
        'produccion'=>"{$r['producto_final']} · lote {$r['lote_final']}",
        default=>'Registro APPCC V2'
    };
}
function appccReportRows(int $restaurantId,string $mes,int $clientId,array $user): array {
    appccReportRestaurant($restaurantId,$clientId,$user);
    $v1=Database::all("SELECT ar.*,ae.nombre equipo_nombre,ae.tipo equipo_tipo,1 source_version,NULL familia,NULL tipo_nombre FROM appcc_registros ar JOIN appcc_equipos ae ON ae.id=ar.equipo_id WHERE ar.restaurant_id=? AND ar.mes_anio=? AND ar.client_id=?",[$restaurantId,$mes,$clientId]);
    $v2=Database::all("SELECT r.*,ae.nombre equipo_nombre,ae.tipo equipo_tipo,t.nombre tipo_nombre,t.familia,2 source_version,
      tp.temperatura_c,tp.limite_min_c,tp.limite_max_c,ab.producto,ab.tipo_abatimiento,ab.temperatura_entrada_c,ab.temperatura_salida_c,ab.duracion_minutos,
      ac.metodo_medicion,ac.compuestos_polares_pct,ac.temperatura_c aceite_temperatura_c,ac.color_visual,ac.turbidez_visual,ac.olor_visual,
      ag.punto_medicion,ag.cloro_residual_mg_l,ag.ph,li.zona_elemento,li.producto_limpieza producto_limpieza_v2,li.metodo_aplicacion,
      lv.temperatura_lavado_c,lv.temperatura_aclarado_c,pl.trampas_revisadas,pl.evidencias_ausentes,
      fo.formador_nombre,fo.contenido,tr.producto traza_producto,tr.proveedor traza_proveedor,tr.lote traza_lote,
      re.producto recepcion_producto,re.proveedor recepcion_proveedor,re.tipo_producto,re.temperatura_c recepcion_temperatura_c,
      an.especie,an.lote_albaran,an.metodo_tratamiento,ve.producto_variedad,ve.concentracion_ppm,ve.tiempo_inmersion_min,pr.producto_final,pr.lote_final
      FROM appcc_registros_v2 r JOIN appcc_v2_tipos t ON t.codigo=r.tipo_registro LEFT JOIN appcc_equipos ae ON ae.id=r.equipo_id
      LEFT JOIN appcc_v2_temperaturas tp ON tp.registro_id=r.id LEFT JOIN appcc_v2_abatimientos ab ON ab.registro_id=r.id
      LEFT JOIN appcc_v2_aceites ac ON ac.registro_id=r.id LEFT JOIN appcc_v2_agua ag ON ag.registro_id=r.id
      LEFT JOIN appcc_v2_limpiezas li ON li.registro_id=r.id LEFT JOIN appcc_v2_lavavajillas lv ON lv.registro_id=r.id
      LEFT JOIN appcc_v2_plagas pl ON pl.registro_id=r.id LEFT JOIN appcc_v2_formacion fo ON fo.registro_id=r.id
      LEFT JOIN appcc_v2_trazabilidad tr ON tr.registro_id=r.id LEFT JOIN appcc_v2_recepcion re ON re.registro_id=r.id
      LEFT JOIN appcc_v2_anisakis an ON an.registro_id=r.id LEFT JOIN appcc_v2_verduras ve ON ve.registro_id=r.id
      LEFT JOIN appcc_v2_produccion pr ON pr.registro_id=r.id
      WHERE r.restaurant_id=? AND r.mes_anio=? AND r.client_id=?",[$restaurantId,$mes,$clientId]);
    $rows=array_merge($v1,$v2);foreach($rows as &$r)$r['detalle']=appccReportDetail($r);
    usort($rows,fn($a,$b)=>strcmp(($a['equipo_tipo']??$a['tipo_registro']??'').' '.($a['equipo_nombre']??'').' '.($a['fecha']??'').' '.($a['hora']??''),($b['equipo_tipo']??$b['tipo_registro']??'').' '.($b['equipo_nombre']??'').' '.($b['fecha']??'').' '.($b['hora']??'')));
    return $rows;
}
function appccReportStats(array $rows): array {
    $total=count($rows);$correct=count(array_filter($rows,fn($r)=>$r['estado']==='correcto'));$incidents=count(array_filter($rows,fn($r)=>$r['estado']==='incidencia'));
    return ['total'=>$total,'correctos'=>$correct,'incidencias'=>$incidents,'pct'=>$total?round($correct/$total*100,2):0];
}
