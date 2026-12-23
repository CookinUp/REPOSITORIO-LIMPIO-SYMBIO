<?php
require_once __DIR__.'/../config/bootstrap.php';
require_once __DIR__.'/../utils/auth-print.php';
require_once __DIR__.'/produccion-service.php';
$user=authenticatePrintRequest();
$clientId=(int)($user['clientId']??0);
$id=(int)($_GET['id']??0);
if($id<1)Response::error('ID de menú requerido',400);
$menu=Database::get('SELECT m.id,m.restaurant_id,m.nombre_evento,m.fecha_evento,m.n_personas,r.name AS restaurant_name FROM menus_eventos m LEFT JOIN restaurants r ON r.id=m.restaurant_id AND r.client_id=m.client_id WHERE m.id=? AND m.client_id=? AND m.is_active=1',[$id,$clientId]);
if(!$menu)Response::notFound('Menú no encontrado');
if(in_array($user['role']??'',['chef','staff'],true)&&(int)($user['restaurantId']??0)!==(int)($menu['restaurant_id']??0))Response::forbidden('Solo puedes consultar menús de tu restaurante');
$production=array_values(array_filter(cargarProduccionMenu($menu,$clientId),static fn($plato)=>!empty($plato['tareas'])));
$total=array_sum(array_map(static fn($plato)=>count($plato['tareas']),$production));
$esc=static fn($value)=>htmlspecialchars((string)$value, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8');
$fecha=static function($value): string {
    if(!preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:$| )/', (string)$value, $m))return '';
    if(!checkdate((int)$m[2],(int)$m[3],(int)$m[1]))return '';
    return "$m[3]/$m[2]/$m[1]";
};
$generado=date('d/m/Y');
header('Cache-Control: private, no-store');
header('Content-Type: text/html; charset=UTF-8');
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Producción — <?=$esc($menu['nombre_evento'])?></title><style>
@import url('https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@400;500;600;700&display=swap');
@page{size:A4;margin:12mm}
*{box-sizing:border-box}
body{font:11px/1.25 'Josefin Sans',Arial,sans-serif;color:#1a1a1a;margin:0}
header{border-bottom:3px solid #c0392b;padding-bottom:10px;margin-bottom:14px}
.top{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;min-height:32px}
.logo{width:71px;height:auto;display:block}.meta{text-align:right;color:#666}
h1{color:#c0392b;font-size:16px;font-weight:700;margin:4px 0 1px}.event,.restaurant{margin:0 0 2px}.restaurant{color:#666}
section{margin:0 0 12px}h2{display:flex;align-items:center;justify-content:space-between;gap:12px;background:#1a1a1a;color:#fff;font-size:12px;padding:7px 10px;margin:0;border-radius:6px 6px 0 0;break-after:avoid;overflow-wrap:anywhere}
.portions{background:#c0392b;color:#fff;font-size:10px;font-weight:700;border-radius:10px;padding:2px 7px;white-space:nowrap}
table{border-collapse:collapse;width:100%;table-layout:fixed}thead{display:table-header-group}tr{break-inside:avoid}th,td{border-bottom:1px solid #e0e0e0;padding:5px 7px;text-align:left;vertical-align:top;overflow-wrap:anywhere}th{background:#f5f0eb;font-size:9px;text-transform:uppercase}tbody tr:nth-child(even){background:#fbfbfb}
.check-col{width:30px}.type-col{width:100px}.date-col{width:126px}.center{text-align:center}.date,.date-heading{white-space:nowrap;font-variant-numeric:tabular-nums}
.box{display:inline-flex;width:14px;height:14px;align-items:center;justify-content:center;border:1.5px solid #aaa;border-radius:3px;font:700 12px/1 Arial,sans-serif;vertical-align:middle}.box.done{border-color:#237a43;color:#237a43}
.type{display:inline-block;border-radius:9px;padding:2px 6px;font-weight:700;font-size:9px;background:#f0f0f0}.type-subrecipe{background:#eaf2fa;color:#235577}.detail{margin-top:3px;color:#666;font-size:9px}.footer{border-top:1px solid #eee;padding-top:6px;text-align:right;color:#999;font-size:9px}
@media print{*{print-color-adjust:exact;-webkit-print-color-adjust:exact}}
</style></head><body>
<header>
<div class="top"><img src="/logo-symbio.png" class="logo" alt="SYMBIO"><div class="meta">Generado: <?=$generado?><br><?=count($production)?> platos &nbsp;·&nbsp; <?=$total?> tareas</div></div>
<h1>🍳 LISTA DE PRODUCCIÓN</h1>
<p class="event"><strong><?=$esc($menu['nombre_evento'])?></strong><?php if($fecha($menu['fecha_evento'])): ?> &nbsp;·&nbsp; <?=$fecha($menu['fecha_evento'])?><?php endif; ?> &nbsp;·&nbsp; <?=(int)$menu['n_personas']?> personas</p>
<?php if(!empty($menu['restaurant_name'])): ?><p class="restaurant"><?=$esc($menu['restaurant_name'])?></p><?php endif; ?>
</header>
<?php if(!$total): ?><p>No hay tareas de producción registradas para este menú.</p><?php endif; ?>
<?php foreach($production as $plato): ?>
<section>
<h2><span>🍽️ <?=$esc($plato['ficha'])?></span><span class="portions"><?=$esc(preg_replace('/^(\d+) pax$/D','$1 raciones',$plato['raciones_label']))?></span></h2>
<table><colgroup><col class="check-col"><col><col class="type-col"><col class="date-col"></colgroup>
<thead><tr><th scope="col" class="center" aria-label="Realizada">✓</th><th scope="col">Tarea / Mise en Place</th><th scope="col">Tipo</th><th scope="col" class="center date-heading">Fecha de realización</th></tr></thead><tbody>
<?php foreach($plato['tareas'] as $tarea): $done=$tarea['completada']; ?>
<tr><td class="center"><span class="box<?=$done?' done':''?>" role="img" aria-label="<?=$done?'Realizada':'Pendiente'?>"><?=$done?'✓':''?></span></td>
<td><strong><?=$esc($tarea['nombre'])?></strong>
<?php if($tarea['conservacion']!==''): ?><div class="detail">❄️ <?=$esc($tarea['conservacion'])?></div><?php endif; ?>
<?php if($tarea['observaciones']!==''): ?><div class="detail">💡 <?=$esc($tarea['observaciones'])?></div><?php endif; ?>
</td><td><span class="type<?=$tarea['tipo']==='subreceta'?' type-subrecipe':''?>"><?=$esc(strtoupper($tarea['tipo']))?></span></td>
<td class="center date"><?=$done?$fecha($tarea['completed_at']??null):''?></td></tr>
<?php endforeach; ?>
</tbody></table>
</section>
<?php endforeach; ?>
<footer class="footer">SYMBIO by Cookin’Up — Lista de producción — <?=$generado?></footer>
<script>window.addEventListener('load',()=>window.print());</script>
</body></html>
