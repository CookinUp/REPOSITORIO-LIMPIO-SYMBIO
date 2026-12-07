<?php
require_once __DIR__.'/../config/bootstrap.php';
$tokenFromGet=getParam('token','');
if($tokenFromGet){$payload=JWT::decode($tokenFromGet,JWT_SECRET);if(!$payload||isset($payload['_expired']))Response::unauthorized('Token invalido');$user=$payload;}
else{$user=Auth::authenticate();}
$clientId=(int)($user['clientId']??$user['client_id']??0);$isSA=$user['role']==='superadmin';
$cartaId=(int)($_GET['carta_id']??0);if(!$cartaId)Response::error('ID de carta requerido',400);

$carta=$isSA?Database::get("SELECT c.*,r.name as restaurant_name,r.logo_url as restaurant_logo,bc.name as business_client_name,bc.logo_url as business_client_logo FROM cartas c LEFT JOIN restaurants r ON c.restaurant_id=r.id LEFT JOIN business_clients bc ON c.business_client_id=bc.id WHERE c.id=? AND c.is_active=1",[$cartaId]):Database::get("SELECT c.*,r.name as restaurant_name,r.logo_url as restaurant_logo,bc.name as business_client_name,bc.logo_url as business_client_logo FROM cartas c LEFT JOIN restaurants r ON c.restaurant_id=r.id LEFT JOIN business_clients bc ON c.business_client_id=bc.id WHERE c.id=? AND c.client_id=? AND c.is_active=1",[$cartaId,$clientId]);
if(!$carta)Response::notFound('Carta no encontrada');

// Fichas con foto y notas, agrupadas por partida
$fichas=Database::all("SELECT cf.*,ft.name as ficha_name,ft.partida_id,ft.photo_url,ft.notes,ft.composition,ft.temp_service,ft.vajilla,ft.is_vegan,ft.is_vegetarian,ft.no_official_allergens,p.name as partida_name FROM carta_fichas cf JOIN fichas_tecnicas ft ON cf.ficha_id=ft.id LEFT JOIN partidas p ON ft.partida_id=p.id WHERE cf.carta_id=? AND cf.is_active=1 ORDER BY p.name,cf.sort_order,ft.name",[$cartaId]);

// Alérgenos por ficha — productos directos + subrecetas (igual que manage.php)
$fichaIds=array_column($fichas,'ficha_id');
$alergenosPorFicha=[];
if(!empty($fichaIds)){
    foreach($fichaIds as $fichaId){
        $seen=[];
        $ings=Database::all("SELECT fi.product_id,fi.sub_recipe_id FROM ficha_ingredients fi WHERE fi.ficha_id=?",[$fichaId]);
        foreach($ings as $ing){
            // Alérgenos de producto directo
            if(!empty($ing['product_id'])){
                $pas=Database::all("SELECT pa.allergen_id,pa.contains,pa.traces,pa.may_contain,a.name as allergen_name,a.icon_file FROM product_allergens pa JOIN allergens a ON pa.allergen_id=a.id WHERE pa.product_id=? AND (pa.contains=1 OR pa.traces=1)",[$ing['product_id']]);
                foreach($pas as $pa){$aid=$pa['allergen_id'];if(!isset($seen[$aid])){$seen[$aid]=$pa;$seen[$aid]['contains']=0;$seen[$aid]['traces']=0;}if($pa['contains'])$seen[$aid]['contains']=1;elseif($pa['traces']&&!$seen[$aid]['contains'])$seen[$aid]['traces']=1;}
            }
            // Alérgenos de subreceta en escandallo
            if(!empty($ing['sub_recipe_id'])){
                $subIngs=Database::all("SELECT bri.product_id FROM base_recipe_ingredients bri WHERE bri.base_recipe_id=? AND bri.product_id IS NOT NULL",[$ing['sub_recipe_id']]);
                foreach($subIngs as $si){
                    $pas=Database::all("SELECT pa.allergen_id,pa.contains,pa.traces,pa.may_contain,a.name as allergen_name,a.icon_file FROM product_allergens pa JOIN allergens a ON pa.allergen_id=a.id WHERE pa.product_id=? AND (pa.contains=1 OR pa.traces=1)",[$si['product_id']]);
                    foreach($pas as $pa){$aid=$pa['allergen_id'];if(!isset($seen[$aid])){$seen[$aid]=$pa;$seen[$aid]['contains']=0;$seen[$aid]['traces']=0;}if($pa['contains'])$seen[$aid]['contains']=1;elseif($pa['traces']&&!$seen[$aid]['contains'])$seen[$aid]['traces']=1;}
                }
            }
            // Alérgenos de subrecetas vinculadas (ficha_base_recipes)
            $linkedSubs=Database::all("SELECT fbr.base_recipe_id FROM ficha_base_recipes fbr WHERE fbr.ficha_id=?",[$fichaId]);
            foreach($linkedSubs as $ls){
                $subIngs=Database::all("SELECT bri.product_id FROM base_recipe_ingredients bri WHERE bri.base_recipe_id=? AND bri.product_id IS NOT NULL",[$ls['base_recipe_id']]);
                foreach($subIngs as $si){
                    $pas=Database::all("SELECT pa.allergen_id,pa.contains,pa.traces,pa.may_contain,a.name as allergen_name,a.icon_file FROM product_allergens pa JOIN allergens a ON pa.allergen_id=a.id WHERE pa.product_id=? AND (pa.contains=1 OR pa.traces=1)",[$si['product_id']]);
                    foreach($pas as $pa){$aid=$pa['allergen_id'];if(!isset($seen[$aid])){$seen[$aid]=$pa;$seen[$aid]['contains']=0;$seen[$aid]['traces']=0;}if($pa['contains'])$seen[$aid]['contains']=1;elseif($pa['traces']&&!$seen[$aid]['contains'])$seen[$aid]['traces']=1;}
                }
            }
        }
        if(!empty($seen)) $alergenosPorFicha[$fichaId]=array_values($seen);
    }
}

function xes($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}

$logoSymbio='https://symbio.cookinup.es/logo-symbio.png';
$restaurantLogo=$carta['restaurant_logo']??'';
if($restaurantLogo&&!str_starts_with($restaurantLogo,'http'))$restaurantLogo='https://symbio.cookinup.es/uploads/'.$restaurantLogo;
$clientLogo=$carta['business_client_logo']??'';
if($clientLogo&&!str_starts_with($clientLogo,'http'))$clientLogo='https://symbio.cookinup.es/uploads/'.$clientLogo;
$baseAlergUrl='https://symbio.cookinup.es/assets/alergenos/';
$fechaHoy=date('d/m/Y');

// Agrupar por partida
$porPartida=[];
foreach($fichas as $f){
    $partida=$f['partida_name']??'Sin partida';
    $porPartida[$partida][]=$f;
}

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Formación Sala — <?=xes($carta['name'])?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@300;400;500;600;700&display=swap');
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Josefin Sans',Arial,sans-serif;font-size:11px;color:#1a1a1a;background:#fff;}

/* PORTADA */
.cover{padding:60px 40px 40px;min-height:100vh;display:flex;flex-direction:column;justify-content:center;align-items:center;text-align:center;border-bottom:4px solid #c0392b;position:relative;}
.cover-logos{display:flex;align-items:center;justify-content:center;gap:24px;margin-bottom:48px;}
.cover-logos img{height:50px;object-fit:contain;}
.cover-divider{width:60px;height:4px;background:#c0392b;margin:20px auto;}
.cover-title{font-size:40px;font-weight:700;color:#1a1a1a;line-height:1.1;margin-bottom:10px;}
.cover-subtitle{font-size:20px;color:#c0392b;font-weight:600;margin-bottom:4px;}
.cover-meta{font-size:12px;color:#888;margin-top:20px;}
.cover-desc{font-size:11px;color:#888;max-width:380px;margin:20px auto 0;line-height:1.7;}
.cover-footer{position:absolute;bottom:24px;left:40px;right:40px;display:flex;justify-content:space-between;align-items:center;}
.cover-footer img{height:18px;opacity:0.35;}
.cover-footer p{font-size:9px;color:#aaa;}

/* CABECERA PÁGINAS */
.page-header{display:flex;justify-content:space-between;align-items:center;padding:8px 20px;border-bottom:2px solid #c0392b;margin-bottom:0;}
.page-header .logos{display:flex;align-items:center;gap:10px;}
.page-header .logos img{height:22px;object-fit:contain;}
.page-header .info{font-size:9px;color:#888;text-align:right;}

/* PARTIDA */
.partida-header{background:#1a1a1a;color:#fff;padding:8px 20px;font-size:12px;font-weight:700;letter-spacing:1px;text-transform:uppercase;margin-bottom:0;}

/* PLATO */
.plato{display:grid;grid-template-columns:180px 1fr;gap:0;border-bottom:1px solid #e8ddd4;page-break-inside:avoid;}
.plato-foto{width:180px;height:140px;overflow:hidden;background:#f5f0eb;flex-shrink:0;}
.plato-foto img{width:100%;height:100%;object-fit:cover;}
.plato-foto-empty{width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#ccc;font-size:28px;}
.plato-info{padding:14px 16px;display:flex;flex-direction:column;gap:6px;}
.plato-nombre{font-size:15px;font-weight:700;color:#1a1a1a;line-height:1.2;}
.plato-badges{display:flex;gap:4px;flex-wrap:wrap;margin-top:2px;}
.badge{display:inline-block;font-size:9px;font-weight:700;padding:2px 7px;border-radius:10px;}
.badge-vegan{background:#27ae60;color:#fff;}
.badge-veg{background:#84cc16;color:#fff;}
.badge-temp{background:#f5f0eb;color:#888;border:1px solid #e8ddd4;}
.badge-vajilla{background:#f5f0eb;color:#888;border:1px solid #e8ddd4;}
.plato-composicion{font-size:10px;color:#555;line-height:1.5;font-style:italic;}
.plato-notas{font-size:10px;color:#1a1a1a;line-height:1.5;background:#fffbf0;border-left:3px solid #f39c12;padding:6px 8px;border-radius:0 4px 4px 0;}
.plato-notas-label{font-size:9px;font-weight:700;color:#e67e22;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:2px;}
.plato-alergenos{display:flex;flex-wrap:wrap;gap:3px;margin-top:4px;}
.alerg-item{display:inline-flex;align-items:center;gap:2px;font-size:8px;color:#555;background:#f5f0eb;padding:1px 5px;border-radius:8px;}
.alerg-item img{height:12px;width:12px;object-fit:contain;}
.alerg-contains{color:#c0392b;font-weight:700;}
.alerg-traces{color:#e67e22;}
.sin-alergenos{font-size:9px;color:#27ae60;font-weight:600;}

/* PIE */
.page-footer{padding:6px 20px;border-top:1px solid #e8ddd4;display:flex;justify-content:space-between;align-items:center;}
.page-footer img{height:14px;opacity:0.35;}
.page-footer p{font-size:8px;color:#aaa;}

@page{margin:0;size:A4;}
@media print{
  body{-webkit-print-color-adjust:exact;print-color-adjust:exact;}
  .cover{page-break-after:always;}
  .partida-header{page-break-after:avoid;}
}
</style>
</head>
<body>

<!-- PORTADA -->
<div class="cover">
  <div>
    <div class="cover-logos">
      <?php if($restaurantLogo): ?><img src="<?=xes($restaurantLogo)?>" onerror="this.style.display='none'" alt=""><?php endif; ?>
      <?php if($clientLogo&&$clientLogo!==$restaurantLogo): ?><img src="<?=xes($clientLogo)?>" onerror="this.style.display='none'" alt=""><?php endif; ?>
    </div>
    <div class="cover-title"><?=xes($carta['name'])?></div>
    <div class="cover-subtitle">Guía de Formación para Sala</div>
    <div class="cover-meta">
      <?php if($carta['restaurant_name']): ?><?=xes($carta['restaurant_name'])?> &nbsp;·&nbsp; <?php endif; ?>
      <?=count($fichas)?> platos &nbsp;·&nbsp; <?=$fechaHoy?>
    </div>
    <div style="margin-top:24px;font-size:11px;color:#888;max-width:400px;line-height:1.6;">
      Este documento contiene la descripción y notas de servicio de cada plato de la carta. 
      Úsalo como referencia para la formación del equipo de sala.
    </div>
  </div>
  <div class="cover-footer">
    <img src="<?=$logoSymbio?>" onerror="this.style.display='none'" alt="SYMBIO">
    <p>SYMBIO by Cookin'Up &mdash; Guía de Sala &mdash; <?=$fechaHoy?></p>
  </div>
</div>

<!-- CABECERA PÁGINAS -->
<div class="page-header">
  <div class="logos">
    <?php if($restaurantLogo): ?><img src="<?=xes($restaurantLogo)?>" onerror="this.style.display='none'" alt=""><?php endif; ?>
    <span style="font-size:11px;font-weight:700;color:#1a1a1a;"><?=xes($carta['name'])?></span>
  </div>
  <div class="info">Guía de Formación Sala &nbsp;·&nbsp; <?=$fechaHoy?></div>
</div>

<!-- PLATOS POR PARTIDA -->
<?php foreach($porPartida as $partida=>$platos): ?>
<div class="partida-header"><?=xes($partida)?></div>

<?php foreach($platos as $p):
    $foto=$p['photo_url']??'';
    if($foto&&!str_starts_with($foto,'http'))$foto='https://symbio.cookinup.es/uploads/'.$foto;
    $algs=$alergenosPorFicha[$p['ficha_id']]??[];
?>
<div class="plato">
  <div class="plato-foto">
    <?php if($foto): ?>
      <img src="<?=xes($foto)?>" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'" alt="<?=xes($p['ficha_name'])?>">
      <div class="plato-foto-empty" style="display:none">🍽️</div>
    <?php else: ?>
      <div class="plato-foto-empty">🍽️</div>
    <?php endif; ?>
  </div>
  <div class="plato-info">
    <div>
      <div class="plato-nombre"><?=xes($p['ficha_name'])?></div>
      <div class="plato-badges">
        <?php if($p['is_vegan']??0): ?><span class="badge badge-vegan">🌱 Vegano</span><?php endif; ?>
        <?php if($p['is_vegetarian']??0): ?><span class="badge badge-veg">🥦 Vegetariano</span><?php endif; ?>
        <?php if($p['temp_service']??''): ?><span class="badge badge-temp">🌡️ <?=xes($p['temp_service'])?></span><?php endif; ?>
        <?php if($p['vajilla']??''): ?><span class="badge badge-vajilla">🍽️ <?=xes($p['vajilla'])?></span><?php endif; ?>
      </div>
    </div>

    <?php if($p['composition']??''): ?>
    <div class="plato-composicion"><?=xes($p['composition'])?></div>
    <?php endif; ?>

    <?php if($p['notes']??''): ?>
    <div class="plato-notas">
      <div class="plato-notas-label">💡 Notas para sala</div>
      <?=xes($p['notes'])?>
    </div>
    <?php endif; ?>

    <!-- Alérgenos -->
    <div class="plato-alergenos">
      <?php if(empty($algs)&&($p['no_official_allergens']??0)): ?>
        <span class="sin-alergenos">✓ Sin alérgenos oficiales</span>
      <?php elseif(empty($algs)): ?>
        <span class="sin-alergenos">✓ Sin alérgenos detectados</span>
      <?php else: ?>
        <?php foreach($algs as $a):
          $icon=$a['icon_file']?'<img src="'.$baseAlergUrl.xes($a['icon_file']).'" onerror="this.style.display=\'none\'"> ':'';
          $cls=$a['contains']?'alerg-contains':'alerg-traces';
        ?>
        <span class="alerg-item <?=$cls?>"><?=$icon?><?=xes($a['allergen_name'])?><?=$a['traces']?' (trazas)':''?></span>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php endforeach; ?>
<?php endforeach; ?>

<!-- PIE -->
<div class="page-footer">
  <img src="<?=$logoSymbio?>" onerror="this.style.display='none'" alt="SYMBIO">
  <p>SYMBIO by Cookin'Up &mdash; Guía de Formación Sala &mdash; <?=$fechaHoy?></p>
</div>

<script>window.onload=function(){window.print();}</script>
</body>
</html>
