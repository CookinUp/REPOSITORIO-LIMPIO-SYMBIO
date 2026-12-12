<?php
require_once __DIR__.'/../config/bootstrap.php';
$tokenFromGet=getParam('token','');
if($tokenFromGet){$payload=JWT::decode($tokenFromGet,JWT_SECRET);if(!$payload||isset($payload['_expired']))Response::unauthorized('Token invalido');$user=$payload;}
else{$user=Auth::authenticate();}
$clientId=(int)($user['clientId']??$user['client_id']??0);$isSA=$user['role']==='superadmin';
$menuId=(int)($_GET['menu_id']??0);if(!$menuId)Response::error('ID de menú requerido',400);

$menu=$isSA?Database::get('SELECT me.*,r.name as restaurant_name,r.logo_url as restaurant_logo FROM menus_eventos me LEFT JOIN restaurants r ON me.restaurant_id=r.id WHERE me.id=? AND me.is_active=1',[$menuId]):Database::get('SELECT me.*,r.name as restaurant_name,r.logo_url as restaurant_logo FROM menus_eventos me LEFT JOIN restaurants r ON me.restaurant_id=r.id WHERE me.id=? AND me.client_id=? AND me.is_active=1',[$menuId,$clientId]);
if(!$menu)Response::notFound('Menú no encontrado');

require_once __DIR__.'/shopping-list-service.php';
if($isSA)$clientId=(int)$menu['client_id'];
if(in_array($user['role']??'',['chef','staff'],true)&&(int)($user['restaurantId']??0)!==(int)($menu['restaurant_id']??0))Response::forbidden('Solo puedes consultar menus de tu restaurante');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');header('Pragma: no-cache');
$shopping=(new MenuShoppingListService($clientId))->build($menu);
$porProveedor=$shopping['por_proveedor'];$totalItems=$shopping['total'];
function xeip($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}

$logoSymbio='https://symbio.cookinup.es/logo-symbio.png';
$restaurantLogo=$menu['restaurant_logo']??'';
if($restaurantLogo&&!str_starts_with($restaurantLogo,'http'))$restaurantLogo='https://symbio.cookinup.es/uploads/'.$restaurantLogo;
$fechaHoy=date('d/m/Y');

// Generar filas por proveedor
$provRows='';
foreach($porProveedor as $prov){
    $logo=$prov['supplier_logo']??'';
    if($logo&&!str_starts_with($logo,'http'))$logo='https://symbio.cookinup.es/uploads/suppliers/'.$logo;
    $logoHtml=$logo?'<img src="'.xeip($logo).'" style="height:28px;object-fit:contain;vertical-align:middle;margin-right:8px" onerror="this.style.display=\'none\'">':'';
    $provRows.='<tr class="prov-header"><td colspan="3">'.$logoHtml.'<strong>'.xeip($prov['supplier_name']).'</strong></td></tr>';
    foreach($prov['items'] as $ing){
        $provRows.='<tr><td style="padding-left:20px">'.xeip($ing['name']).'</td><td style="text-align:right;font-weight:600">'.number_format($ing['total_qty'],3,',','.').'</td><td>'.xeip($ing['unit']).'</td></tr>';
    }
}

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html><html><head><meta charset="UTF-8">
<title>Listado de Compras — <?=xeip($menu['nombre_evento'])?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@300;400;500;600;700&display=swap');

*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Josefin Sans',Arial,sans-serif;font-size:11px;color:#1a1a1a;background:#fff;padding:20px;}
.header{border-bottom:3px solid #c0392b;padding-bottom:12px;margin-bottom:16px;display:flex;justify-content:space-between;align-items:flex-start;}
.logos{display:flex;align-items:center;gap:12px;}
.logos img{height:32px;object-fit:contain;}
.title-block h1{font-size:14px;font-weight:700;color:#c0392b;text-transform:uppercase;}
.title-block p{font-size:10px;color:#666;margin-top:3px;}
.title-block .evento{font-size:15px;font-weight:700;color:#1a1a1a;margin-top:2px;}
.stats{background:#f5f0eb;border-radius:8px;padding:8px 14px;text-align:center;font-size:10px;}
.stats strong{font-size:18px;display:block;color:#c0392b;}
table{width:100%;border-collapse:collapse;font-size:10px;}
th{background:#1a1a1a;color:#fff;padding:5px 8px;text-align:left;font-size:9px;text-transform:uppercase;}
td{padding:4px 8px;border-bottom:1px solid #f0f0f0;}
tr.prov-header td{background:#f5f0eb;font-size:11px;padding:7px 10px;border-top:2px solid #c0392b;}
tr:not(.prov-header):nth-child(even) td{background:#fafafa;}
.footer{margin-top:16px;border-top:1px solid #eee;padding-top:8px;display:flex;justify-content:space-between;}
.footer img{height:22px;opacity:0.6;}
.footer p{font-size:9px;color:#aaa;}
@media print{body{padding:8px;}@page{margin:1cm;}}
</style></head><body>
<div class="header">
  <div>
    <div class="logos">
      <img src="<?=$logoSymbio?>" onerror="this.style.display='none'">
      <?php if($restaurantLogo): ?><img src="<?=xeip($restaurantLogo)?>" onerror="this.style.display='none'"><?php endif; ?>
    </div>
    <div class="title-block" style="margin-top:8px">
      <h1>LISTADO DE COMPRAS</h1>
      <p><?=xeip($menu['restaurant_name']??'')?> &nbsp;|&nbsp; <?=date('d/m/Y',strtotime($menu['fecha_evento']??'now'))?></p>
      <div class="evento"><?=xeip($menu['nombre_evento'])?></div>
    </div>
  </div>
  <div class="stats"><strong><?=$totalItems?></strong>productos<br><?=count($porProveedor)?> proveedores</div>
</div>
<table>
  <thead><tr><th>Producto</th><th style="text-align:right;width:80px">Cantidad</th><th style="width:50px">Ud.</th></tr></thead>
  <tbody><?=$provRows?></tbody>
</table>
<div class="footer">
  <img src="<?=$logoSymbio?>" onerror="this.style.display='none'">
  <p>SYMBIO by CookinUp &mdash; <?=$fechaHoy?></p>
</div>
<script>window.onload=function(){window.print();}</script>
</body></html>
