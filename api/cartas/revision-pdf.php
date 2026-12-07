<?php
require_once __DIR__.'/../config/bootstrap.php';
$tokenFromGet=getParam('token','');
if($tokenFromGet){$payload=JWT::decode($tokenFromGet,JWT_SECRET);if(!$payload||isset($payload['_expired']))Response::unauthorized('Token invalido');$user=$payload;}
else{$user=Auth::authenticate();}
$clientId=(int)($user['clientId']??$user['client_id']??0);
$isSA=$user['role']==='superadmin';
$cartaId=(int)($_GET['carta_id']??0);
$revId=(int)($_GET['revision_id']??0);
if(!$cartaId||!$revId)Response::error('IDs requeridos',400);

// Cargar carta
$carta=$isSA
    ?Database::get('SELECT c.*,r.name as restaurant_name,r.logo_url as restaurant_logo,r.address as restaurant_address,r.city as restaurant_city,r.phone as restaurant_phone FROM cartas c LEFT JOIN restaurants r ON c.restaurant_id=r.id WHERE c.id=? AND c.is_active=1',[$cartaId])
    :Database::get('SELECT c.*,r.name as restaurant_name,r.logo_url as restaurant_logo,r.address as restaurant_address,r.city as restaurant_city,r.phone as restaurant_phone FROM cartas c LEFT JOIN restaurants r ON c.restaurant_id=r.id WHERE c.id=? AND c.client_id=? AND c.is_active=1',[$cartaId,$clientId]);
if(!$carta)Response::notFound('Carta no encontrada');

// Cargar revisión
$rev=Database::get('SELECT * FROM carta_revisiones WHERE id=? AND carta_id=?',[$revId,$cartaId]);
if(!$rev)Response::notFound('Revisión no encontrada');

// Cargar platos de la revisión
$platos=Database::all('SELECT crp.*,cs.nombre as seccion_nombre FROM carta_revision_platos crp LEFT JOIN carta_secciones cs ON crp.seccion_id=cs.id WHERE crp.revision_id=? ORDER BY COALESCE(cs.sort_order,9999),cs.nombre,crp.uds_vendidas DESC',[$revId]);

// Cargar secciones de la carta
$seccionesCarta=Database::all('SELECT * FROM carta_secciones WHERE carta_id=? ORDER BY sort_order,id',[$cartaId]);

// Calcular KPIs
$totalUds=array_sum(array_column($platos,'uds_vendidas'));
$facFood=0;$sumMargen=0;
foreach($platos as $p){
    $uds=(float)($p['uds_vendidas']??0);
    $pvp=(float)($p['pvp_sin_iva']??0);
    $fc=(float)($p['food_cost']??0);
    $facFood+=$uds*$pvp;
    $sumMargen+=($pvp-$fc);
}
$avgMargen=count($platos)>0?$sumMargen/count($platos):0;
$avgPop=count($platos)>0?100/count($platos):0;

$diasPeriodo=(int)($rev['dias_periodo']??1);
$cubTot=(int)($rev['cubiertos_periodo']??0);
$facTot=(float)($rev['facturacion_total']??0);
$facDia=$diasPeriodo>0?$facTot/$diasPeriodo:0;
$cubDia=$diasPeriodo>0?$cubTot/$diasPeriodo:0;
$platosPax=$cubTot>0?$totalUds/$cubTot:0;
$consumoMedio=$cubTot>0?$facTot/$cubTot:0;
$precSol=$cubTot>0?$facTot/$cubTot:0;
$precOf=$totalUds>0?$facFood/$totalUds:0;
$ratio=$precOf>0&&$precSol>0?$precSol/$precOf:0;

// Clasificaciones
$nEst=count(array_filter($platos,fn($p)=>$p['clasificacion']==='ESTRELLA'));
$nVac=count(array_filter($platos,fn($p)=>$p['clasificacion']==='VACA'));
$nPer=count(array_filter($platos,fn($p)=>$p['clasificacion']==='PERRO'));
$nPuz=count(array_filter($platos,fn($p)=>$p['clasificacion']==='PUZZLE'));
$totalClasif=$nEst+$nVac+$nPer+$nPuz;

// Logos
$logoSymbio='https://symbio.cookinup.es/logo-symbio.png';
$restaurantLogo=$carta['restaurant_logo']??'';
$restaurantName=$carta['restaurant_name']??'';
$restaurantAddr=trim(($carta['restaurant_address']??'').($carta['restaurant_city']?' · '.$carta['restaurant_city']:''));

// Número de revisión
$numRev=Database::get('SELECT COUNT(*) as n FROM carta_revisiones WHERE carta_id=? AND id<=?',[$cartaId,$revId]);
$nRevision=(int)($numRev['n']??1);

// Helper: generar filas de platos
function platosRowsHtml($platos, $udsRef) {
    $rows='';
    $clsStyles=['ESTRELLA'=>'background:#dcfce7;color:#166534','VACA'=>'background:#fef9c3;color:#854d0e','PERRO'=>'background:#fee2e2;color:#991b1b','PUZZLE'=>'background:#dbeafe;color:#1e40af'];
    $clsLabels=['ESTRELLA'=>'⭐ ESTRELLA','VACA'=>'🐄 VACA','PERRO'=>'🐕 PERRO','PUZZLE'=>'🧩 PUZZLE'];
    foreach($platos as $p){
        $uds=(float)($p['uds_vendidas']??0);
        $pvp=(float)($p['pvp_sin_iva']??0);
        $fc=(float)($p['food_cost']??0);
        $margen=$pvp-$fc;
        $popular=$udsRef>0?($uds/$udsRef*100):0;
        $facLinea=$uds*$pvp;
        $cls=$p['clasificacion']??'';
        $clsStyle=$clsStyles[$cls]??'background:#f3f4f6;color:#374151';
        $clsLabel=$clsLabels[$cls]??'—';
        $margenColor=$margen>=0?'color:#166534':'color:#991b1b';
        $rows.="<tr>
            <td>".htmlspecialchars($p['nombre_plato']??'')."</td>
            <td style='text-align:center'>".number_format($uds,0,',','.')."</td>
            <td style='text-align:right'>".number_format($pvp,2,',','.')." €</td>
            <td style='text-align:right'>".number_format($fc,2,',','.')." €</td>
            <td style='text-align:right;font-weight:600;$margenColor'>".number_format($margen,2,',','.')." €</td>
            <td style='text-align:center'>".number_format($popular,2,',','.')." %</td>
            <td style='text-align:right'>".number_format($facLinea,2,',','.')." €</td>
            <td style='text-align:center'><span style='padding:2px 8px;border-radius:12px;font-size:9px;font-weight:700;$clsStyle'>$clsLabel</span></td>
        </tr>";
    }
    return $rows;
}

// Filas de platos (global)
$platosRows=platosRowsHtml($platos, $totalUds);

// Filas por sección
$seccionesHtml='';
if(count($seccionesCarta)>0){
    $clsStyles=['ESTRELLA'=>'background:#dcfce7;color:#166534','VACA'=>'background:#fef9c3;color:#854d0e','PERRO'=>'background:#fee2e2;color:#991b1b','PUZZLE'=>'background:#dbeafe;color:#1e40af'];
    $clsLabels=['ESTRELLA'=>'⭐ ESTRELLA','VACA'=>'🐄 VACA','PERRO'=>'🐕 PERRO','PUZZLE'=>'🧩 PUZZLE'];
    $thead="<thead><tr><th>Plato</th><th style='text-align:center;width:50px'>Uds.</th><th style='text-align:right;width:70px'>PVP s/IVA</th><th style='text-align:right;width:70px'>Coste/p.</th><th style='text-align:right;width:70px'>Margen</th><th style='text-align:center;width:60px'>Popular.</th><th style='text-align:right;width:70px'>Facturac.</th><th style='text-align:center;width:90px'>Clasificación</th></tr></thead>";
    foreach($seccionesCarta as $sec){
        $platosSec=array_filter($platos,fn($p)=>$p['seccion_id']==$sec['id']);
        if(empty($platosSec))continue;
        $udsSec=array_sum(array_column($platosSec,'uds_vendidas'));
        $facSec=array_sum(array_map(fn($p)=>(float)$p['uds_vendidas']*(float)$p['pvp_sin_iva'],$platosSec));
        $avgMSec=count($platosSec)>0?array_sum(array_map(fn($p)=>(float)$p['pvp_sin_iva']-(float)$p['food_cost'],$platosSec))/count($platosSec):0;
        $nE=count(array_filter($platosSec,fn($p)=>$p['clasificacion']==='ESTRELLA'));
        $nV=count(array_filter($platosSec,fn($p)=>$p['clasificacion']==='VACA'));
        $nPe=count(array_filter($platosSec,fn($p)=>$p['clasificacion']==='PERRO'));
        $nPu=count(array_filter($platosSec,fn($p)=>$p['clasificacion']==='PUZZLE'));
        $rowsSec=platosRowsHtml(array_values($platosSec),$udsSec);
        $seccionesHtml.="
        <div style='margin-top:16px;'>
          <div style='background:#f5f0eb;border-left:4px solid #c0392b;padding:6px 10px;border-radius:0 6px 6px 0;margin-bottom:6px;display:flex;justify-content:space-between;align-items:center;'>
            <span style='font-weight:700;font-size:11px;'>📂 ".htmlspecialchars($sec['nombre'])." <span style='font-weight:400;color:#888;font-size:10px;'>(".count($platosSec)." platos)</span></span>
            <span style='font-size:10px;color:#555;'>Uds: <strong>".number_format($udsSec,0,',','.')."</strong> &nbsp;|&nbsp; Facturación: <strong>".number_format($facSec,2,',','.')." €</strong> &nbsp;|&nbsp; Margen medio: <strong style='color:#166534;'>".number_format($avgMSec,2,',','.')." €</strong></span>
          </div>
          <div style='font-size:10px;margin-bottom:6px;'>
            <span style='background:#dcfce7;color:#166534;padding:2px 8px;border-radius:12px;font-weight:700;margin-right:4px;'>⭐ {$nE}</span>
            <span style='background:#fef9c3;color:#854d0e;padding:2px 8px;border-radius:12px;font-weight:700;margin-right:4px;'>🐄 {$nV}</span>
            <span style='background:#dbeafe;color:#1e40af;padding:2px 8px;border-radius:12px;font-weight:700;margin-right:4px;'>🧩 {$nPu}</span>
            <span style='background:#fee2e2;color:#991b1b;padding:2px 8px;border-radius:12px;font-weight:700;'>🐕 {$nPe}</span>
          </div>
          <table>{$thead}<tbody>{$rowsSec}</tbody></table>
        </div>";
    }
    // Sin sección
    $sinSec=array_filter($platos,fn($p)=>!$p['seccion_id']);
    if(!empty($sinSec)){
        $udsSin=array_sum(array_column($sinSec,'uds_vendidas'));
        $rowsSin=platosRowsHtml(array_values($sinSec),$udsSin);
        $seccionesHtml.="
        <div style='margin-top:16px;'>
          <div style='background:#f3f4f6;border-left:4px solid #9ca3af;padding:6px 10px;border-radius:0 6px 6px 0;margin-bottom:6px;'>
            <span style='font-weight:700;font-size:11px;color:#555;'>📋 Sin sección <span style='font-weight:400;font-size:10px;'>(".count($sinSec)." platos)</span></span>
          </div>
          <table>{$thead}<tbody>{$rowsSin}</tbody></table>
        </div>";
    }
}

// Gráfico de barras SVG
$barChart='';
if($totalClasif>0){
    $bars=[['n'=>$nEst,'color'=>'#4ade80','label'=>'⭐','name'=>'ESTRELLA'],['n'=>$nVac,'color'=>'#facc15','label'=>'🐄','name'=>'VACA'],['n'=>$nPuz,'color'=>'#60a5fa','label'=>'🧩','name'=>'PUZZLE'],['n'=>$nPer,'color'=>'#f87171','label'=>'🐕','name'=>'PERRO']];
    $maxN=max(array_column($bars,'n'));
    $barChart='<svg width="200" height="80" xmlns="http://www.w3.org/2000/svg">';
    $x=10;
    foreach($bars as $b){
        if($b['n']===0)continue;
        $h=$maxN>0?($b['n']/$maxN)*55:0;
        $y=65-$h;
        $barChart.='<rect x="'.$x.'" y="'.$y.'" width="35" height="'.$h.'" fill="'.$b['color'].'" rx="3"/>';
        $barChart.='<text x="'.($x+17).'" y="'.($y-3).'" text-anchor="middle" font-size="10" font-weight="bold" fill="#374151">'.$b['n'].'</text>';
        $barChart.='<text x="'.($x+17).'" y="76" text-anchor="middle" font-size="9" fill="#374151">'.$b['name'].'</text>';
        $x+=45;
    }
    $barChart.='</svg>';
}

// Ratio color
$ratioColor=$ratio>=0.9&&$ratio<=1.1?'background:#dcfce7;color:#166534':($ratio<0.9?'background:#fee2e2;color:#991b1b':'background:#fef9c3;color:#854d0e');
$ratioMsg=$ratio>=0.9&&$ratio<=1.1?'✓ Relación calidad/precio correcta':($ratio<0.9?'⚠ Precio solicitado bajo':'⚠ Precio solicitado alto');

$fechaRev=date('d/m/Y',strtotime($rev['fecha_revision']));
$fechaIni=$rev['fecha_inicio']?date('d/m/Y',strtotime($rev['fecha_inicio'])):'—';
$fechaFin=$rev['fecha_fin']?date('d/m/Y',strtotime($rev['fecha_fin'])):'—';

header('Content-Type: text/html; charset=UTF-8');
echo "<!DOCTYPE html><html><head><meta charset='UTF-8'>
<title>Informe Revisión #{$nRevision} — ".htmlspecialchars($carta['name'])."</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@300;400;500;600;700&display=swap');

*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Josefin Sans',Arial,sans-serif;font-size:11px;color:#1a1a1a;background:#fff;padding:20px;}
.header{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:3px solid #c0392b;padding-bottom:14px;margin-bottom:18px;}
.header-left h1{font-size:18px;font-weight:700;color:#1a1a1a;}
.header-left p{font-size:10px;color:#666;margin-top:3px;}
.badge{display:inline-block;background:#c0392b;color:#fff;font-size:9px;font-weight:700;padding:2px 10px;border-radius:20px;margin-top:4px;}
.logos{display:flex;align-items:center;gap:12px;}
.logos img{height:32px;object-fit:contain;}
.section-title{font-size:10px;font-weight:700;color:#c0392b;text-transform:uppercase;letter-spacing:0.8px;border-bottom:1px solid #eee;padding-bottom:4px;margin-bottom:8px;margin-top:16px;}
table{width:100%;border-collapse:collapse;font-size:10px;}
th{background:#1a1a1a;color:#fff;padding:5px 7px;text-align:left;font-size:9px;text-transform:uppercase;}
td{padding:4px 7px;border-bottom:1px solid #f0f0f0;}
tr:nth-child(even) td{background:#fafafa;}
.kpis{display:grid;grid-template-columns:repeat(5,1fr);gap:8px;margin:12px 0;}
.kpi{background:#f9f6f3;border-radius:6px;padding:8px;text-align:center;}
.kpi-label{font-size:9px;color:#888;}
.kpi-value{font-size:16px;font-weight:700;color:#1a1a1a;margin-top:2px;}
.kpi-value.blue{color:#1d4ed8;}
.kpi-value.green{color:#166534;}
.panels{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-top:12px;}
.panel{background:#f9f6f3;border-radius:8px;padding:12px;}
.panel-title{font-size:9px;font-weight:700;color:#666;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px;}
.panel-row{display:flex;justify-content:space-between;font-size:10px;margin-bottom:4px;}
.panel-row.total{border-top:1px solid #ddd;padding-top:4px;margin-top:4px;font-weight:700;}
.ratio-badge{padding:2px 8px;border-radius:12px;font-size:11px;font-weight:700;}
.notas{background:#fffbf0;border-left:3px solid #f39c12;padding:8px 12px;border-radius:0 6px 6px 0;font-size:10px;color:#333;margin-top:12px;}
.footer{margin-top:24px;border-top:1px solid #eee;padding-top:8px;display:flex;justify-content:space-between;font-size:9px;color:#aaa;}
</style>
</head><body>

<div class='header'>
  <div class='header-left'>
    <h1>Informe Revisión #{$nRevision} — ".htmlspecialchars($carta['name'])."</h1>
    <p>Fecha revisión: <strong>{$fechaRev}</strong> &nbsp;|&nbsp; Período: <strong>{$fechaIni} → {$fechaFin}</strong> · <strong>{$diasPeriodo} días</strong></p>
    ".($restaurantName?"<p style='margin-top:3px'>Restaurante: <strong>".htmlspecialchars($restaurantName)."</strong>".($restaurantAddr?" · ".htmlspecialchars($restaurantAddr):"")."</p>":'')."
    <span class='badge'>INFORME DE REVISIÓN</span>
  </div>
  <div class='logos'>
    ".($restaurantLogo?"<img src='".htmlspecialchars($restaurantLogo)."' onerror=\"this.style.display='none'\">":"")."
    <img src='{$logoSymbio}' onerror=\"this.style.display='none'\">
  </div>
</div>

<div class='section-title'>Resumen del período</div>
<div class='kpis'>
  <div class='kpi'><div class='kpi-label'>Días</div><div class='kpi-value'>{$diasPeriodo}</div></div>
  <div class='kpi'><div class='kpi-label'>Cubiertos totales</div><div class='kpi-value'>".number_format($cubTot,0,',','.')."</div></div>
  <div class='kpi'><div class='kpi-label'>Uds. vendidas</div><div class='kpi-value'>".number_format($totalUds,0,',','.')."</div></div>
  <div class='kpi'><div class='kpi-label'>Popularidad media</div><div class='kpi-value blue'>".number_format($avgPop,2,',','.')." %</div></div>
  <div class='kpi'><div class='kpi-label'>Rentabilidad media</div><div class='kpi-value green'>".number_format($avgMargen,2,',','.')." €</div></div>
</div>

".($seccionesHtml ? "<div class='section-title'>Ventas por sección</div>{$seccionesHtml}<div style='margin-top:16px;'><div class='section-title'>Ventas globales (todos los platos)</div>" : "<div class='section-title'>Ventas por plato</div>")."
<table>
  <thead><tr><th>Plato</th><th style='text-align:center;width:50px'>Uds.</th><th style='text-align:right;width:70px'>PVP s/IVA</th><th style='text-align:right;width:70px'>Coste/p.</th><th style='text-align:right;width:70px'>Margen</th><th style='text-align:center;width:60px'>Popular.</th><th style='text-align:right;width:70px'>Facturac.</th><th style='text-align:center;width:90px'>Clasificación</th></tr></thead>
  <tbody>{$platosRows}</tbody>
  <tfoot><tr style='background:#f5f0eb;font-weight:700;border-top:2px solid #1a1a1a;'>
    <td colspan='6' style='text-align:right;padding-right:12px'>TOTAL FACTURACIÓN FOOD</td>
    <td style='text-align:right;color:#c0392b;font-size:12px'>".number_format($facFood,2,',','.')." €</td>
    <td></td>
  </tr></tfoot>
</table>
".($seccionesHtml ? "</div>" : "")."

<div class='panels'>
  <div class='panel'>
    <div class='panel-title'>Clasificación de platos</div>
    {$barChart}
    <div style='display:grid;grid-template-columns:1fr 1fr;gap:4px;margin-top:8px;font-size:10px;'>
      <div style='color:#166534'>⭐ ESTRELLA: <strong>{$nEst}</strong></div>
      <div style='color:#854d0e'>🐄 VACA: <strong>{$nVac}</strong></div>
      <div style='color:#1e40af'>🧩 PUZZLE: <strong>{$nPuz}</strong></div>
      <div style='color:#991b1b'>🐕 PERRO: <strong>{$nPer}</strong></div>
    </div>
  </div>
  <div class='panel'>
    <div class='panel-title'>Estudio Calidad/Precio</div>
    <div class='panel-row'><span>Facturación total food</span><strong>".number_format($facFood,2,',','.')." €</strong></div>
    <div class='panel-row'><span>Precio medio solicitado</span><strong>".number_format($precSol,2,',','.')." €</strong></div>
    <div class='panel-row'><span>Precio medio ofertado</span><strong>".number_format($precOf,2,',','.')." €</strong></div>
    <div class='panel-row total'><span>Ratio Calidad/Precio</span><span class='ratio-badge' style='{$ratioColor}'>".number_format($ratio,2,',','.')."</span></div>
    <p style='font-size:9px;color:#888;margin-top:4px'>{$ratioMsg}</p>
  </div>
  <div class='panel'>
    <div class='panel-title'>Consumos Medios</div>
    <div class='panel-row'><span>Facturación/día</span><strong>".number_format($facDia,2,',','.')." €</strong></div>
    <div class='panel-row'><span>Cubiertos/día</span><strong>".number_format($cubDia,1,',','.')."</strong></div>
    <div class='panel-row'><span>Platos/comensal</span><strong>".number_format($platosPax,2,',','.')."</strong></div>
    <div class='panel-row total'><span>Consumo medio/pax</span><strong style='color:#c0392b;font-size:13px'>".number_format($consumoMedio,2,',','.')." €</strong></div>
  </div>
</div>

".($rev['notas']?"<div class='notas'><strong>Notas:</strong> ".htmlspecialchars($rev['notas'])."</div>":'')."

<div class='footer'>
  <span>".htmlspecialchars($carta['name'])." · Revisión #{$nRevision} · {$fechaRev}</span>
  <span>SYMBIO by Cookin'Up · symbio.cookinup.es</span>
</div>

</body></html>";