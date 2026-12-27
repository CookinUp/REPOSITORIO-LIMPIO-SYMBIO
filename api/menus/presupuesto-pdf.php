<?php
require_once __DIR__.'/../config/bootstrap.php';
$tokenFromGet=getParam('token','');
if($tokenFromGet){$payload=JWT::decode($tokenFromGet,JWT_SECRET);if(!$payload||isset($payload['_expired']))Response::unauthorized('Token invalido');$user=$payload;}
else{$user=Auth::authenticate();}
$clientId=(int)($user['clientId']??$user['client_id']??0);$isSA=$user['role']==='superadmin';
$menuId=(int)($_GET['id']??0);if(!$menuId)Response::error('ID de menu requerido',400);

$q="SELECT me.*,r.name as restaurant_name,r.logo_url as restaurant_logo,r.address as restaurant_address,r.city as restaurant_city,r.phone as restaurant_phone,bc.name as client_name,bc.logo_url as client_logo,bc.nif as client_nif,bc.address as client_address,bc.city as client_city,bc.phone as client_phone,bc.email as client_email FROM menus_eventos me LEFT JOIN restaurants r ON me.restaurant_id=r.id LEFT JOIN business_clients bc ON me.business_client_id=bc.id WHERE me.id=? AND me.is_active=1";
$menu=$isSA?Database::get($q,[$menuId]):Database::get($q.' AND me.client_id=?',[$menuId,$clientId]);
if(!$menu)Response::notFound('Menu no encontrado');

$composicion=Database::all("SELECT mc.*,COALESCE(mc.pase,'principales') as pase,COALESCE(mc.es_compartir,0) as es_compartir,ft.name as ficha_name FROM menu_composicion mc JOIN fichas_tecnicas ft ON mc.ficha_id=ft.id WHERE mc.menu_id=? ORDER BY mc.sort_order",[$menuId]);
$copa=Database::get('SELECT * FROM menu_copa_bienvenida WHERE menu_id=? LIMIT 1',[$menuId]);

// Cálculos PVP
$costeBebidaCopa=(float)($copa['coste_bebida']??0);
$costeComidaMenu=0;
foreach($composicion as $c){$costeComidaMenu+=(float)($c['coste_pax']??0);}
$totalComida=$costeComidaMenu;
$asignBebidas=(float)($menu['asignacion_bebidas']??0);
$totalBebida=$costeBebidaCopa+$asignBebidas;
$pctComida=(float)($menu['coste_ingreso_comida']??21);
$pctBebida=(float)($menu['coste_ingreso_bebida']??50);
$precioComida=$pctComida>0?round($totalComida/($pctComida/100),2):0;
$precioBebida=$pctBebida>0?round($totalBebida/($pctBebida/100),2):0;
$ivaComida=(float)($menu['iva_alimentacion']??10);
$ivaBebida=(float)($menu['iva_bebidas']??21);
$pvpComida=round($precioComida*(1+$ivaComida/100),2);
$pvpBebida=round($precioBebida*(1+$ivaBebida/100),2);
$totalPvp=$pvpComida+$pvpBebida;
$descuento=(float)($menu['descuento']??0);
$pvpRecomendado=round($totalPvp*(1-$descuento/100),2);
$nPersonas=(int)($menu['n_personas']??1);
$totalEvento=round($pvpRecomendado*$nPersonas,2);

function f2m($v){return number_format((float)$v,2,',','.');}
function xem($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}

$logoSymbio='https://symbio.cookinup.es/logo-symbio.png';
$restaurantLogo=$menu['restaurant_logo']??'';
if($restaurantLogo&&!str_starts_with($restaurantLogo,'http'))$restaurantLogo='https://symbio.cookinup.es/uploads/'.$restaurantLogo;
$clientLogo=$menu['client_logo']??'';
if($clientLogo&&!str_starts_with($clientLogo,'http'))$clientLogo='https://symbio.cookinup.es/uploads/'.$clientLogo;

$PASES=['aperitivos'=>'🥂 Aperitivos','entrantes'=>'🥗 Entrantes','principales'=>'🍽️ Principales','postres'=>'🍮 Postres'];
$porPase=[];
foreach($composicion as $c){$porPase[$c['pase']??'principales'][]=$c;}

$fechaEvento=$menu['fecha_evento']?date('d/m/Y',strtotime($menu['fecha_evento'])):'—';
$fechaHoy=date('d/m/Y');

// Datos cliente
$clienteNombre=$menu['client_name']??$menu['cliente_nombre']??'';
$clienteNif=$menu['client_nif']??$menu['cliente_cif']??'';
$clienteDir=$menu['client_address']??$menu['cliente_direccion']??'';
$clienteCity=$menu['client_city']??'';
$clienteTel=$menu['client_phone']??$menu['cliente_telefono']??'';
$clienteEmail=$menu['client_email']??$menu['cliente_email']??'';

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Presupuesto — <?=xem($menu['nombre_evento'])?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@300;400;500;600;700&display=swap');
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Josefin Sans',Arial,sans-serif;font-size:11px;color:#1a1a1a;background:#fff;padding:28px;}
.header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:24px;padding-bottom:16px;border-bottom:3px solid #c0392b;}
.logos{display:flex;align-items:center;gap:12px;margin-bottom:8px;}
.logos img{height:36px;object-fit:contain;}
.doc-title{font-size:22px;font-weight:700;color:#1a1a1a;text-transform:uppercase;letter-spacing:1px;}
.doc-sub{font-size:11px;color:#c0392b;font-weight:700;margin-top:3px;text-transform:uppercase;letter-spacing:0.5px;}
.doc-ref{font-size:9px;color:#888;margin-top:4px;}
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;}
.info-box{background:#f9f6f3;border-radius:8px;padding:12px 16px;}
.info-box-title{font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;color:#888;margin-bottom:6px;}
.info-box p{font-size:10px;line-height:1.7;color:#1a1a1a;}
.info-box strong{font-weight:700;}
.section{margin-bottom:18px;}
.section-title{font-size:10px;font-weight:700;color:#c0392b;text-transform:uppercase;letter-spacing:0.8px;border-bottom:1px solid #eee;padding-bottom:4px;margin-bottom:10px;}
.pase-header{background:#1a1a1a;color:#fff;padding:5px 10px;font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:2px;border-radius:4px 4px 0 0;}
table{width:100%;border-collapse:collapse;font-size:10px;margin-bottom:8px;}
td{padding:5px 10px;border-bottom:1px solid #f0f0f0;}
tr:nth-child(even) td{background:#fafafa;}
.badge-compartir{display:inline-block;background:#e8f4fd;color:#2980b9;font-size:8px;font-weight:700;padding:1px 5px;border-radius:3px;margin-left:4px;}
.copa-box{background:#fffbf0;border:1px solid #f39c12;border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:10px;}
.price-section{background:#1a1a1a;border-radius:10px;padding:16px 20px;display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;}
.price-item .lbl{font-size:9px;color:#aaa;text-transform:uppercase;letter-spacing:0.5px;}
.price-item .val{font-size:20px;font-weight:700;color:#fff;margin-top:2px;}
.price-item .val-red{color:#e74c3c;}
.total-box{background:#c0392b;border-radius:8px;padding:12px 16px;display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;}
.total-box .lbl{font-size:10px;color:rgba(255,255,255,0.8);text-transform:uppercase;}
.total-box .val{font-size:24px;font-weight:700;color:#fff;}
.alergias-box{background:#fff8e1;border-left:3px solid #f39c12;padding:8px 12px;border-radius:0 6px 6px 0;font-size:10px;line-height:1.6;margin-bottom:16px;}
.notas-box{background:#f9f9f9;border-left:3px solid #bbb;padding:8px 12px;border-radius:0 6px 6px 0;font-size:10px;line-height:1.6;white-space:pre-wrap;margin-bottom:16px;}
.footer{margin-top:20px;border-top:1px solid #eee;padding-top:10px;display:flex;justify-content:space-between;align-items:center;}
.footer img{height:18px;opacity:0.4;}
.footer p{font-size:9px;color:#aaa;}
.validity{background:#f5f0eb;border-radius:6px;padding:8px 12px;font-size:9px;color:#888;text-align:center;margin-bottom:16px;}
@page{margin:1cm;size:A4;}@media print{body{padding:8px;-webkit-print-color-adjust:exact;print-color-adjust:exact;}}
@page{margin:1cm;}
html{-webkit-print-color-adjust:exact;print-color-adjust:exact;}
</style>
</head>
<body>

<div class="header">
  <div>
    <div class="logos">
      <?php if($restaurantLogo): ?><img src="<?=xem($restaurantLogo)?>" onerror="this.style.display='none'" alt=""><?php endif; ?>
      <?php if($clientLogo): ?><img src="<?=xem($clientLogo)?>" onerror="this.style.display='none'" alt=""><?php endif; ?>
    </div>
    <div class="doc-title">Presupuesto de Evento</div>
    <div class="doc-sub"><?=xem($menu['nombre_evento'])?></div>
    <div class="doc-ref">Ref: <?=xem($menuId)?> &nbsp;·&nbsp; Emitido: <?=$fechaHoy?></div>
  </div>
  <div style="text-align:right;">
    <?php if($menu['restaurant_name']): ?>
    <p style="font-weight:700;font-size:11px;"><?=xem($menu['restaurant_name'])?></p>
    <?php if($menu['restaurant_address']): ?><p style="font-size:9px;color:#888;"><?=xem($menu['restaurant_address'])?><?php if($menu['restaurant_city']): ?>, <?=xem($menu['restaurant_city'])?><?php endif; ?></p><?php endif; ?>
    <?php if($menu['restaurant_phone']): ?><p style="font-size:9px;color:#888;"><?=xem($menu['restaurant_phone'])?></p><?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<div class="two-col">
  <div class="info-box">
    <div class="info-box-title">Datos del evento</div>
    <p><strong>Fecha:</strong> <?=$fechaEvento?></p>
    <p><strong>Personas:</strong> <?=$nPersonas?></p>
    <?php if($menu['lugar_evento']): ?><p><strong>Lugar:</strong> <?=xem($menu['lugar_evento'])?></p><?php endif; ?>
    <?php if($menu['es_catering']): ?><p><strong>Tipo:</strong> Catering</p><?php endif; ?>
  </div>
  <?php if($clienteNombre): ?>
  <div class="info-box">
    <div class="info-box-title">Cliente</div>
    <p><strong><?=xem($clienteNombre)?></strong></p>
    <?php if($clienteNif): ?><p>CIF/NIF: <?=xem($clienteNif)?></p><?php endif; ?>
    <?php if($clienteDir): ?><p><?=xem($clienteDir)?><?php if($clienteCity): ?>, <?=xem($clienteCity)?><?php endif; ?></p><?php endif; ?>
    <?php if($clienteTel): ?><p><?=xem($clienteTel)?></p><?php endif; ?>
    <?php if($clienteEmail): ?><p><?=xem($clienteEmail)?></p><?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<!-- Copa -->
<?php if($copa && !empty($copa['bebida'])): ?>
<div class="copa-box">
  <strong>🥂 Copa de Bienvenida:</strong> <?=xem($copa['bebida'])?>
</div>
<?php endif; ?>

<!-- Composición por pases -->
<div class="section">
  <div class="section-title">Menú</div>
  <?php foreach($PASES as $paseId=>$paseLabel): ?>
    <?php if(empty($porPase[$paseId])) continue; ?>
    <div class="pase-header"><?=$paseLabel?></div>
    <table>
      <tbody>
        <?php foreach($porPase[$paseId] as $p): ?>
        <tr>
          <td><?=xem($p['ficha_name'])?><?php if($p['es_compartir']): ?><span class="badge-compartir">Compartir</span><?php endif; ?></td>
          <td style="text-align:right;color:#888;font-size:9px;"><?=(int)$p['n_pax']?> pax</td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endforeach; ?>
</div>

<!-- Precio -->
<div class="price-section">
  <div class="price-item">
    <div class="lbl">Precio por persona</div>
    <div class="val val-red"><?=f2m($pvpRecomendado)?> €</div>
    <div style="font-size:9px;color:#aaa;margin-top:2px;">IVA incluido</div>
    <?php if($descuento>0): ?><div style="font-size:9px;color:#aaa;margin-top:2px;">Descuento <?=(int)$descuento?>% aplicado</div><?php endif; ?>
  </div>
  <div class="price-item">
    <div class="lbl">Bebidas incluidas</div>
    <div class="val" style="font-size:14px;"><?=$asignBebidas>0?f2m($precioBebida).' €/pax':'Consultar'?></div>
  </div>
</div>

<div class="total-box">
  <div>
    <div class="lbl">Total evento (<?=$nPersonas?> personas)</div>
  </div>
  <div class="val"><?=f2m($totalEvento)?> €</div>
</div>

<div class="validity">Este presupuesto tiene una validez de 30 días desde la fecha de emisión. Todos los precios incluyen IVA.</div>

<!-- Alergias -->
<?php if(!empty($menu['alergias_restricciones'])): ?>
<div class="alergias-box"><strong>⚠️ Alergias / Restricciones:</strong> <?=xem($menu['alergias_restricciones'])?></div>
<?php endif; ?>

<!-- Notas -->
<?php if(!empty($menu['datos_adicionales'])): ?>
<div class="notas-box"><strong>Observaciones:</strong> <?=xem($menu['datos_adicionales'])?></div>
<?php endif; ?>

<div class="footer">
  <img src="<?=$logoSymbio?>" onerror="this.style.display='none'">
  <p>SYMBIO by Cookin'Up &mdash; Presupuesto generado el <?=$fechaHoy?></p>
</div>
<script>window.onload=function(){window.print();}</script>
</body>
</html>
