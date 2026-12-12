<?php
require_once __DIR__.'/../../config/bootstrap.php';
$user=Auth::authenticate();Auth::requireActiveLicense($user);
if($_SERVER['REQUEST_METHOD']!=='GET')Response::error('Metodo no permitido',405);
$clientId=(int)($user['clientId']??0);$restaurantId=(int)($_GET['restaurant_id']??0);if(!$restaurantId)Response::error('Restaurante requerido',400);
$restaurant=Database::get('SELECT id FROM restaurants WHERE id=? AND client_id=? AND is_active=1',[$restaurantId,$clientId]);if(!$restaurant)Response::notFound('Restaurante no encontrado');
if(in_array($user['role'],['chef','staff'],true)&&(int)($user['restaurantId']??0)!==$restaurantId)Response::forbidden('Solo puedes consultar tu restaurante');
$equipoId=(int)($_GET['equipo_id']??0);$mes=trim((string)($_GET['mes']??''));$fecha=trim((string)($_GET['fecha']??''));
$where1='WHERE ar.client_id=? AND ar.restaurant_id=?';$where2='WHERE r.client_id=? AND r.restaurant_id=?';$params1=[$clientId,$restaurantId];$params2=[$clientId,$restaurantId];
if($equipoId){$where1.=' AND ar.equipo_id=?';$where2.=' AND r.equipo_id=?';$params1[]=$equipoId;$params2[]=$equipoId;}
if($fecha){$where1.=' AND ar.fecha=?';$where2.=' AND r.fecha=?';$params1[]=$fecha;$params2[]=$fecha;}elseif($mes){$where1.=' AND ar.mes_anio=?';$where2.=' AND r.mes_anio=?';$params1[]=$mes;$params2[]=$mes;}
$legacy=Database::all("SELECT ar.*,ae.nombre equipo_nombre,ae.tipo equipo_tipo,1 source_version FROM appcc_registros ar JOIN appcc_equipos ae ON ae.id=ar.equipo_id $where1",$params1);
$v2=Database::all("SELECT r.*,ae.nombre equipo_nombre,ae.tipo equipo_tipo,t.nombre tipo_nombre,t.familia,2 source_version,
 tp.temperatura_c temperatura,
 COALESCE(ac.compuestos_polares_pct,ag.cloro_residual_mg_l,ab.duracion_minutos) valor_numerico,
 ab.producto nombre_item,
 ag.punto_medicion,
 ac.metodo_medicion metodo_limpieza
 FROM appcc_registros_v2 r JOIN appcc_v2_tipos t ON t.codigo=r.tipo_registro LEFT JOIN appcc_equipos ae ON ae.id=r.equipo_id
 LEFT JOIN appcc_v2_temperaturas tp ON tp.registro_id=r.id LEFT JOIN appcc_v2_abatimientos ab ON ab.registro_id=r.id
 LEFT JOIN appcc_v2_aceites ac ON ac.registro_id=r.id LEFT JOIN appcc_v2_agua ag ON ag.registro_id=r.id $where2",$params2);
$rows=array_merge($legacy,$v2);usort($rows,fn($a,$b)=>strcmp(($b['fecha']??'').' '.($b['hora']??''),($a['fecha']??'').' '.($a['hora']??'')));
Response::success(['registros'=>array_slice($rows,0,200),'sources'=>['v1'=>count($legacy),'v2'=>count($v2)]]);
