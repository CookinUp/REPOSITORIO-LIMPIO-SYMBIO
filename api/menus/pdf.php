<?php
require_once __DIR__.'/../config/bootstrap.php';
require_once __DIR__.'/menu-pricing.php';
$tokenFromGet=getParam('token','');
if($tokenFromGet){$payload=JWT::decode($tokenFromGet,JWT_SECRET);if(!$payload||isset($payload['_expired']))Response::unauthorized('Token invalido');$user=$payload;}
else{$user=Auth::authenticate();}
$clientId=(int)($user['clientId']??$user['client_id']??0);$isSA=$user['role']==='superadmin';
$menuId=(int)($_GET['menu_id']??0);if(!$menuId)Response::error('ID de menu requerido',400);
$mode=getParam('mode','full');

$q="SELECT me.*,r.name as restaurant_name,r.logo_url as restaurant_logo,r.address as restaurant_address,r.city as restaurant_city,r.phone as restaurant_phone,bc.name as client_name,bc.logo_url as client_logo,bc.nif as client_nif,bc.address as client_address,bc.city as client_city,bc.postal_code as client_postal,bc.country as client_country,bc.phone as client_phone,bc.email as client_email,bc.website as client_website FROM menus_eventos me LEFT JOIN restaurants r ON me.restaurant_id=r.id LEFT JOIN business_clients bc ON me.business_client_id=bc.id WHERE me.id=? AND me.is_active=1";
$menu=$isSA?Database::get($q,[$menuId]):Database::get($q.' AND me.client_id=?',[$menuId,$clientId]);
if(!$menu)Response::notFound('Menu no encontrado');

// Composición con pases
$composicion=Database::all('SELECT mc.*,COALESCE(mc.pase,\'principales\') as pase,COALESCE(mc.es_compartir,0) as es_compartir,COALESCE(mc.n_platos,1) as n_platos,ft.name as ficha_name,ft.cost_per_portion,p.name as partida_name FROM menu_composicion mc JOIN fichas_tecnicas ft ON mc.ficha_id=ft.id LEFT JOIN partidas p ON ft.partida_id=p.id WHERE mc.menu_id=? ORDER BY mc.sort_order,p.name,ft.name',[$menuId]);
$copa=Database::get('SELECT * FROM menu_copa_bienvenida WHERE menu_id=? LIMIT 1',[$menuId]);

$foodCost=array_reduce($composicion,static fn($sum,$item)=>$sum+(float)($item['cost_per_portion']??0),0.0);
$pricing=menuPricing($menu,$foodCost,(float)($copa['coste_bebida']??0));
$nPersonas=(int)($menu['n_personas']??1);
$totalEvento=$pricing['eventTotal'];
$precioDeseado=$pricing['desired'];
$costeComidaMenu=$totalComida=$pricing['foodCost'];
$costeBebidaCopa=$pricing['welcomeCost'];$asignBebidas=$pricing['assigned'];$totalBebida=$pricing['drinkCost'];
$pctComida=$pricing['foodRatio'];$pctBebida=$pricing['drinkRatio'];
$precioComida=$pricing['foodNet'];$precioBebida=$pricing['drinkNet'];
$ivaComida=$pricing['foodVat'];$ivaBebida=$pricing['drinkVat'];
$pvpComida=$pricing['foodGross'];$pvpBebida=$pricing['drinkGross'];
$totalPvp=$pricing['gross'];$descuento=$pricing['discount'];$pvpRecomendado=$pricing['recommended'];

function f2m($v){return number_format((float)$v,2,',','.');}
function xem($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}

$logoSymbio='https://symbio.cookinup.es/logo-symbio.png';
$restaurantLogo=$menu['restaurant_logo']??'';
if($restaurantLogo&&!str_starts_with($restaurantLogo,'http'))$restaurantLogo='https://symbio.cookinup.es/uploads/'.$restaurantLogo;
$clientLogo=$menu['client_logo']??'';
if($clientLogo&&!str_starts_with($clientLogo,'http'))$clientLogo='https://symbio.cookinup.es/uploads/'.$clientLogo;

// Pases definidos
$PASES=[
    'aperitivos'=>['label'=>'🥂 Aperitivos','color'=>'#7d3c98'],
    'entrantes'=>['label'=>'🥗 Entrantes','color'=>'#1a7a4a'],
    'principales'=>['label'=>'🍽️ Principales','color'=>'#c0392b'],
    'postres'=>['label'=>'🍮 Postres','color'=>'#d4a017'],
];

// Agrupar composición por pase
$porPase=[];
foreach($composicion as $c){
    $pase=$c['pase']??'principales';
    $porPase[$pase][]=$c;
}

$fechaHoy=date('d/m/Y');
$fechaEvento=$menu['fecha_evento']?date('d/m/Y',strtotime($menu['fecha_evento'])):'—';

// Datos cliente (BC o manual)
$clienteHtml='';
if($menu['client_name']){
    $clienteHtml='<strong>'.xem($menu['client_name']).'</strong><br>';
    if($menu['client_nif'])$clienteHtml.='NIF: '.xem($menu['client_nif']).'<br>';
    if($menu['client_address'])$clienteHtml.=xem($menu['client_address']).'<br>';
    if($menu['client_postal']||$menu['client_city'])$clienteHtml.=xem(trim(($menu['client_postal']??'').' '.($menu['client_city']??''))).'<br>';
    if($menu['client_phone'])$clienteHtml.=xem($menu['client_phone']).'<br>';
    if($menu['client_email'])$clienteHtml.=xem($menu['client_email']).'<br>';
} elseif(!empty($menu['cliente_nombre'])) {
    $clienteHtml='<strong>'.xem($menu['cliente_nombre']).'</strong><br>';
    if(!empty($menu['cliente_cif']))$clienteHtml.='CIF/NIF: '.xem($menu['cliente_cif']).'<br>';
    if(!empty($menu['cliente_direccion']))$clienteHtml.=xem($menu['cliente_direccion']).'<br>';
    if(!empty($menu['cliente_telefono']))$clienteHtml.=xem($menu['cliente_telefono']).'<br>';
    if(!empty($menu['cliente_email']))$clienteHtml.=xem($menu['cliente_email']).'<br>';
}

// Logos
$logosHtml='<img src="'.$logoSymbio.'" style="height:32px;object-fit:contain" onerror="this.style.display=\'none\'">';
if($restaurantLogo)$logosHtml.=' <img src="'.xem($restaurantLogo).'" style="height:32px;object-fit:contain" onerror="this.style.display=\'none\'">';
if($clientLogo)$logosHtml.=' <img src="'.xem($clientLogo).'" style="height:32px;object-fit:contain" onerror="this.style.display=\'none\'">';

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title><?=xem($menu['nombre_evento'])?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@300;400;500;600;700&display=swap');
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Josefin Sans',Arial,sans-serif;font-size:11px;color:#1a1a1a;background:#fff;padding:20px;}
.header{border-bottom:3px solid #c0392b;padding-bottom:14px;margin-bottom:18px;display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start;}
.logos{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:8px;}
.title-block h1{font-size:12px;font-weight:700;color:#c0392b;text-transform:uppercase;letter-spacing:1px;}
.title-block .ref{font-size:9px;color:#666;margin-top:3px;}
.title-block .evento{font-size:16px;font-weight:700;color:#1a1a1a;margin-top:3px;}
.client-block{background:#f5f0eb;border-radius:8px;padding:10px 14px;font-size:10px;line-height:1.7;}
.section{margin-bottom:16px;}
.section-title{font-size:11px;font-weight:700;color:#c0392b;text-transform:uppercase;letter-spacing:0.8px;border-bottom:1px solid #eee;padding-bottom:4px;margin-bottom:8px;}
table{width:100%;border-collapse:collapse;font-size:10px;}
th{background:#1a1a1a;color:#fff;padding:5px 8px;text-align:left;font-size:9px;text-transform:uppercase;}
td{padding:4px 8px;border-bottom:1px solid #f0f0f0;}
tr:nth-child(even) td{background:#fafafa;}
.pase-header td{font-weight:700;font-size:10px;text-transform:uppercase;padding:6px 10px;letter-spacing:0.5px;color:#fff;}
.pase-subtotal td{background:#f5f0eb;font-weight:700;font-size:10px;}
.badge-compartir{display:inline-block;background:#e8f4fd;color:#2980b9;font-size:8px;font-weight:700;padding:1px 5px;border-radius:3px;margin-left:4px;}
.copa-section{background:#fffbf0;border:1px solid #f39c12;border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:10px;}
.copa-title{font-weight:700;color:#d68910;font-size:10px;text-transform:uppercase;margin-bottom:6px;}
.val-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;}
.val-box{background:#f9f9f9;border:1px solid #eee;border-radius:8px;padding:10px;}
.val-title{font-weight:700;font-size:10px;color:#c0392b;text-transform:uppercase;margin-bottom:6px;}
.val-row{display:flex;justify-content:space-between;padding:2px 0;font-size:10px;}
.val-row.total{border-top:1px solid #ddd;margin-top:4px;padding-top:4px;font-weight:700;}
.val-detail{display:flex;justify-content:space-between;padding:2px 0;font-size:9px;color:#666;margin-top:2px;}
.pvp{color:#c0392b;font-weight:700;}
.totalizacion{background:#f5f0eb;border-radius:8px;padding:12px;display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:8px;text-align:center;margin-bottom:8px;}
.totalizacion .lbl{font-size:9px;color:#666;text-transform:uppercase;}
.val-big{font-size:16px;font-weight:700;color:#1a1a1a;}
.pvp-rec{background:#c0392b;border-radius:6px;padding:6px;}
.pvp-rec .lbl{color:rgba(255,255,255,0.8);}
.val-big-red{font-size:18px;font-weight:700;color:#fff;}
.total-evento{background:#1a1a1a;border-radius:8px;padding:10px 14px;display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;}
.total-evento .lbl{font-size:10px;color:#aaa;text-transform:uppercase;}
.total-evento .val{font-size:22px;font-weight:700;color:#fff;}
.alergias-box{background:#fff8e1;border-left:3px solid #f39c12;padding:8px 12px;border-radius:0 6px 6px 0;font-size:10px;line-height:1.6;margin-bottom:16px;}
.notas-box{background:#f9f9f9;border-left:3px solid #bbb;padding:8px 12px;border-radius:0 6px 6px 0;font-size:10px;line-height:1.6;white-space:pre-wrap;}
.footer{margin-top:20px;border-top:1px solid #eee;padding-top:10px;display:flex;justify-content:space-between;align-items:center;}
.footer img{height:20px;opacity:0.5;}
.footer p{font-size:9px;color:#aaa;}
@page{margin:1cm;size:A4;}@media print{body{padding:8px;-webkit-print-color-adjust:exact;print-color-adjust:exact;}}
</style>
</head>
<body>

<!-- CABECERA -->
<div class="header">
  <div>
    <div class="logos"><?=$logosHtml?></div>
    <div class="title-block">
      <h1>MENÚ DE EVENTO<?=$menu['es_catering']?' · CATERING':''?></h1>
      <div class="ref">Ref: <?=xem($menu['id'])?> &nbsp;|&nbsp; <?=$fechaEvento?> &nbsp;|&nbsp; <?=$nPersonas?> personas<?=$menu['lugar_evento']?' &nbsp;|&nbsp; '.xem($menu['lugar_evento']):''?></div>
      <div class="evento"><?=xem($menu['nombre_evento'])?></div>
      <?php if($menu['restaurant_name']): ?>
      <div style="font-size:10px;color:#666;margin-top:4px;font-weight:600"><?=xem($menu['restaurant_name'])?><?php if($menu['restaurant_city']): ?> — <?=xem($menu['restaurant_city'])?><?php endif; ?></div>
      <?php endif; ?>
    </div>
  </div>
  <?php if($clienteHtml): ?>
  <div class="client-block"><?=$clienteHtml?></div>
  <?php endif; ?>
</div>

<!-- COPA DE BIENVENIDA -->
<?php if($copa && (float)($copa['coste_bebida']??0)>0 || !empty($copa['bebida'])): ?>
<div class="copa-section">
  <div class="copa-title">🥂 Copa de Bienvenida</div>
  <div style="display:flex;justify-content:space-between;align-items:center;">
    <span><?=xem($copa['bebida']??'—')?></span>
    <?php if($mode==='full'): ?>
    <span style="font-weight:700;color:#d68910;"><?=f2m($copa['coste_bebida']??0)?> €/pax</span>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<!-- COMPOSICIÓN POR PASES -->
<div class="section">
  <div class="section-title">Composición del Menú</div>
  <?php foreach($PASES as $paseId=>$paseInfo): ?>
    <?php if(empty($porPase[$paseId])) continue; ?>
    <table style="margin-bottom:8px;">
      <thead>
        <tr class="pase-header">
          <td colspan="<?=$mode==='full'?5:3?>" style="background:<?=$paseInfo['color']?>"><?=$paseInfo['label']?></td>
        </tr>
        <tr>
          <th>Plato</th>
          <th style="text-align:center;width:50px">Nº platos</th>
          <th style="text-align:center;width:50px">Pax</th>
          <?php if($mode==='full'): ?>
          <th style="text-align:right;width:80px">Coste/pax</th>
          <th style="text-align:right;width:80px">Coste total</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php $subtotalPase=0; foreach($porPase[$paseId] as $p): $subtotalPase+=(float)($p['coste_pax']??0); ?>
        <tr>
          <td><?=xem($p['ficha_name'])?><?php if($p['es_compartir']): ?><span class="badge-compartir">Compartir</span><?php endif; ?></td>
          <td style="text-align:center"><?=(int)($p['n_platos']??1)?></td>
          <td style="text-align:center"><?=(int)$p['n_pax']?></td>
          <?php if($mode==='full'): ?>
          <td style="text-align:right"><?=f2m($p['coste_pax'])?> €</td>
          <td style="text-align:right;font-weight:600"><?=f2m($p['coste'])?> €</td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
        <?php if($mode==='full'): ?>
        <tr class="pase-subtotal">
          <td colspan="<?=$mode==='full'?3:2?>" style="text-align:right;padding:4px 8px;">Subtotal <?=$paseInfo['label']?>/pax</td>
          <td colspan="2" style="text-align:right;padding:4px 8px;color:<?=$paseInfo['color']?>"><?=f2m($subtotalPase)?> €</td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  <?php endforeach; ?>
  <?php if($mode==='full'): ?>
  <div style="background:#1a1a1a;color:#fff;padding:6px 10px;border-radius:4px;display:flex;justify-content:space-between;font-weight:700;font-size:11px;">
    <span>COSTE TOTAL COMIDA/PAX</span>
    <span style="color:#e74c3c"><?=f2m($costeComidaMenu)?> €</span>
  </div>
  <?php endif; ?>
</div>

<!-- VALORACIÓN -->
<?php if($mode==='full'): ?>
<div class="section">
  <div class="section-title">Valoración Económica</div>
  <div class="val-grid">
    <div class="val-box">
      <p class="val-title">Coste Comida</p>
      <div class="val-row"><span>Copa bienvenida</span><span><?=f2m($costeBebidaCopa)?> €</span></div>
      <div class="val-row"><span>Menú (pases)</span><span><?=f2m($costeComidaMenu)?> €</span></div>
      <div class="val-row total"><span>Total comida</span><span><?=f2m($totalComida)?> €</span></div>
      <div class="val-detail"><span>Ratio food cost: <?=(int)$pctComida?>%</span><span>Precio: <?=f2m($precioComida)?> €</span></div>
      <div class="val-detail"><span>IVA: <?=(int)$ivaComida?>%</span><span class="pvp">PVP comida: <?=f2m($pvpComida)?> €</span></div>
    </div>
    <div class="val-box">
      <p class="val-title">Coste Bebida</p>
      <div class="val-row"><span>Copa bienvenida</span><span><?=f2m($costeBebidaCopa)?> €</span></div>
      <div class="val-row"><span>Asignación bebidas</span><span><?=f2m($asignBebidas)?> €</span></div>
      <div class="val-row total"><span>Total bebida</span><span><?=f2m($totalBebida)?> €</span></div>
      <div class="val-detail"><span>Ratio: <?=(int)$pctBebida?>%</span><span>Precio: <?=f2m($precioBebida)?> €</span></div>
      <div class="val-detail"><span>IVA: <?=(int)$ivaBebida?>%</span><span class="pvp">PVP bebida: <?=f2m($pvpBebida)?> €</span></div>
    </div>
  </div>
  <div class="totalizacion">
    <div><p class="lbl">Precio deseado/pax · IVA incluido</p><p class="val-big"><?=$precioDeseado===null?'Precio deseado no indicado':f2m($precioDeseado).' €'?></p></div>
    <div><p class="lbl">Descuento del recomendado</p><p class="val-big"><?=(int)$descuento?>%</p></div>
    <div class="pvp-rec"><p class="lbl">PVP Recomendado</p><p class="val-big-red"><?=f2m($pvpRecomendado)?> €</p></div>
    <div style="background:#2c3e50;border-radius:6px;padding:6px;"><p class="lbl" style="color:#aaa;">Food cost real</p><p class="val-big" style="color:<?= ['green'=>'#2ecc71','yellow'=>'#facc15','red'=>'#f87171','neutral'=>'#ddd'][$pricing['rating']] ?>;font-size:16px"><?=$pricing['actual']===null?'—':f2m($pricing['actual']).'%'?></p></div>
  </div>
  <div class="total-evento">
    <div><p class="lbl">Total evento (<?=$nPersonas?> pax)</p></div>
    <div class="val"><?=$totalEvento===null?'—':f2m($totalEvento).' €'?></div>
  </div>
</div>
<?php endif; ?>

<!-- ALERGIAS -->
<?php if(!empty($menu['alergias_restricciones'])): ?>
<div class="section">
  <div class="section-title">⚠️ Alergias y Restricciones Alimentarias</div>
  <div class="alergias-box"><?=xem($menu['alergias_restricciones'])?></div>
</div>
<?php endif; ?>

<!-- NOTAS -->
<?php if(!empty($menu['datos_adicionales'])): ?>
<div class="section">
  <div class="section-title">Datos Adicionales</div>
  <div class="notas-box"><?=xem($menu['datos_adicionales'])?></div>
</div>
<?php endif; ?>

<div class="footer">
  <img src="<?=$logoSymbio?>" onerror="this.style.display='none'">
  <p>SYMBIO by Cookin'Up &mdash; Generado el <?=$fechaHoy?></p>
</div>
<script>window.onload=function(){window.print();}</script>
</body>
</html>
