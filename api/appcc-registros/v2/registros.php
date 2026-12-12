<?php
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/registry.php';
$method=$_SERVER['REQUEST_METHOD'];
$user=Auth::authenticate();Auth::requireActiveLicense($user);
$clientId=(int)($user['clientId']??0);$userId=(int)($user['id']??0);
$isAdmin=in_array($user['role'],['admin','management','chef_ejecutivo','superadmin'],true);
$isChef=$user['role']==='chef';

function appccV2Restaurant(int $restaurantId,int $clientId): array {
    $row=Database::get('SELECT id,name FROM restaurants WHERE id=? AND client_id=? AND is_active=1',[$restaurantId,$clientId]);
    if(!$row)Response::notFound('Restaurante no encontrado para este cliente');return $row;
}
function appccV2RequireRestaurantAccess(int $restaurantId,int $clientId,array $user): void {
    appccV2Restaurant($restaurantId,$clientId);
    if(in_array($user['role'],['chef','staff'],true)&&(int)($user['restaurantId']??0)!==$restaurantId)Response::forbidden('Solo puedes gestionar registros de tu restaurante');
}
function appccV2Text(mixed $value,string $name,bool $required=true): ?string {
    $v=sanitize(is_scalar($value)?(string)$value:'');if($required&&!$v)Response::error("$name es obligatorio",422);return $v;
}
function appccV2Number(mixed $value,string $name,bool $required=true): ?float {
    if($value===''||$value===null){if($required)Response::error("$name es obligatorio",422);return null;}
    if(!is_numeric($value))Response::error("$name no es valido",422);return (float)$value;
}
function appccV2Bool(mixed $value): int {return filter_var($value,FILTER_VALIDATE_BOOLEAN)?1:0;}
function appccV2Minutes(string $start,string $end): int {
    foreach([$start,$end] as $time)if(!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$time))Response::error('Hora de abatimiento no valida',422);
    [$sh,$sm]=array_map('intval',explode(':',$start));[$eh,$em]=array_map('intval',explode(':',$end));
    $minutes=($eh*60+$em)-($sh*60+$sm);if($minutes<0)$minutes+=1440;return $minutes;
}
function appccV2Amount(mixed $value): array {
    $v=trim((string)$value);if($v==='')return [null,null];
    if(!preg_match('/^([0-9]+(?:[.,][0-9]+)?)\s*([^\d]*)$/u',$v,$m))return [null,mb_substr($v,0,30,'UTF-8')];
    return [(float)str_replace(',','.',$m[1]),trim($m[2])?:null];
}
function appccV2Header(array $body,array $eq,array $user,int $clientId,string $type,string $estado): int {
    $fecha=(string)($body['fecha']??date('Y-m-d'));$dt=DateTime::createFromFormat('Y-m-d',$fecha);
    if(!$dt||$dt->format('Y-m-d')!==$fecha)Response::error('Fecha no valida',422);
    $hora=!empty($body['hora'])?(string)$body['hora']:date('H:i');if(!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$hora))Response::error('Hora no valida',422);
    $mes=substr($fecha,0,7);if(Database::get('SELECT id FROM appcc_cierres_mes WHERE restaurant_id=? AND mes_anio=?',[$eq['restaurant_id'],$mes]))Response::error('Este mes ya esta cerrado',409);
    $name=trim(($user['firstName']??$user['first_name']??'').' '.($user['lastName']??$user['last_name']??''));$auto=in_array($user['role'],['admin','superadmin','chef'],true)?1:0;
    Database::run("INSERT INTO appcc_registros_v2 (uuid,client_id,restaurant_id,equipo_id,tipo_registro,schema_version,fecha,hora,estado,observaciones,accion_correctora,accion_fecha,firmado_por_id,firmado_por_nombre,firmado_at,validado,validado_por_id,validado_por_nombre,validado_at,mes_anio) VALUES (?,?,?,?,?,2,?,?,?,?,?,?,?,?,NOW(),?,?,?,?,?)",[
        generateUuid(),$clientId,$eq['restaurant_id'],$eq['id'],$type,$fecha,$hora,$estado,sanitize($body['observaciones']??''),sanitize($body['accionCorrectora']??''),!empty($body['accionFecha'])?$body['accionFecha']:null,$user['id'],$name,$auto,$auto?$user['id']:null,$auto?$name:null,$auto?date('Y-m-d H:i:s'):null,$mes
    ]);return (int)Database::lastInsertId();
}

if($method==='GET'){
    $restaurantId=(int)($_GET['restaurant_id']??0);if(!$restaurantId)Response::error('Restaurante requerido',400);appccV2RequireRestaurantAccess($restaurantId,$clientId,$user);
    $where='WHERE r.client_id=? AND r.restaurant_id=?';$params=[$clientId,$restaurantId];$equipoId=(int)($_GET['equipo_id']??0);
    if($equipoId){$where.=' AND r.equipo_id=?';$params[]=$equipoId;}$mes=trim((string)($_GET['mes']??''));$fecha=trim((string)($_GET['fecha']??''));
    if($fecha){$where.=' AND r.fecha=?';$params[]=$fecha;}elseif($mes){$where.=' AND r.mes_anio=?';$params[]=$mes;}
    $rows=Database::all("SELECT r.*,ae.nombre equipo_nombre,ae.tipo equipo_tipo,t.nombre tipo_nombre,t.familia,
      tp.temperatura_c,ab.producto abatimiento_producto,ab.temperatura_salida_c,ab.duracion_minutos,
      ac.compuestos_polares_pct,ac.temperatura_c aceite_temperatura_c,ag.punto_medicion,ag.cloro_residual_mg_l,
      li.zona_elemento,lv.temperatura_lavado_c,lv.temperatura_aclarado_c,pl.tipo_evidencia,
      fo.contenido formacion_contenido,tr.producto trazabilidad_producto,re.producto recepcion_producto,
      an.especie,ve.producto_variedad,pr.producto_final
      FROM appcc_registros_v2 r JOIN appcc_v2_tipos t ON t.codigo=r.tipo_registro
      LEFT JOIN appcc_equipos ae ON ae.id=r.equipo_id AND ae.client_id=r.client_id AND ae.restaurant_id=r.restaurant_id
      LEFT JOIN appcc_v2_temperaturas tp ON tp.registro_id=r.id LEFT JOIN appcc_v2_abatimientos ab ON ab.registro_id=r.id
      LEFT JOIN appcc_v2_aceites ac ON ac.registro_id=r.id LEFT JOIN appcc_v2_agua ag ON ag.registro_id=r.id
      LEFT JOIN appcc_v2_limpiezas li ON li.registro_id=r.id LEFT JOIN appcc_v2_lavavajillas lv ON lv.registro_id=r.id
      LEFT JOIN appcc_v2_plagas pl ON pl.registro_id=r.id LEFT JOIN appcc_v2_formacion fo ON fo.registro_id=r.id
      LEFT JOIN appcc_v2_trazabilidad tr ON tr.registro_id=r.id LEFT JOIN appcc_v2_recepcion re ON re.registro_id=r.id
      LEFT JOIN appcc_v2_anisakis an ON an.registro_id=r.id LEFT JOIN appcc_v2_verduras ve ON ve.registro_id=r.id
      LEFT JOIN appcc_v2_produccion pr ON pr.registro_id=r.id $where ORDER BY r.fecha DESC,r.hora DESC LIMIT 200",$params);
    foreach($rows as &$row){$row['source_version']=2;$row['temperatura']=$row['temperatura_c']??$row['temperatura_salida_c']??$row['aceite_temperatura_c']??$row['temperatura_lavado_c'];$row['valor_numerico']=$row['compuestos_polares_pct']??$row['cloro_residual_mg_l']??$row['duracion_minutos']??$row['temperatura_aclarado_c'];$row['nombre_item']=$row['abatimiento_producto']??$row['trazabilidad_producto']??$row['recepcion_producto']??$row['especie']??$row['producto_variedad']??$row['producto_final']??$row['zona_elemento']??null;}
    Response::success(['registros'=>$rows,'sourceVersion'=>2]);
}

if($method==='POST'){
    $body=getBody();$action=$body['action']??'create';
    if(in_array($action,['resolver','validar'],true)){
        $id=(int)($body['id']??0);$reg=Database::get('SELECT * FROM appcc_registros_v2 WHERE id=? AND client_id=?',[$id,$clientId]);if(!$reg)Response::notFound('Registro V2 no encontrado');appccV2RequireRestaurantAccess((int)$reg['restaurant_id'],$clientId,$user);if(!$isAdmin&&!$isChef)Response::forbidden('Solo admin o chef pueden realizar esta accion');
        if($action==='resolver'){$text=appccV2Text($body['accionCorrectora']??'','Accion correctora');Database::run('UPDATE appcc_registros_v2 SET accion_correctora=?,accion_fecha=?,updated_at=NOW() WHERE id=? AND client_id=?',[$text,$body['accionFecha']??date('Y-m-d'),$id,$clientId]);Response::success([],'Incidencia V2 resuelta');}
        $name=trim(($user['firstName']??$user['first_name']??'').' '.($user['lastName']??$user['last_name']??''));Database::run('UPDATE appcc_registros_v2 SET validado=1,validado_por_id=?,validado_por_nombre=?,validado_at=NOW(),updated_at=NOW() WHERE id=? AND client_id=?',[$userId,$name,$id,$clientId]);Response::success([],'Registro V2 validado');
    }
    $equipoId=(int)($body['equipoId']??0);if(!$equipoId)Response::error('Equipo requerido',422);$eq=Database::get('SELECT * FROM appcc_equipos WHERE id=? AND client_id=? AND activo=1',[$equipoId,$clientId]);if(!$eq)Response::notFound('Equipo no encontrado');appccV2RequireRestaurantAccess((int)$eq['restaurant_id'],$clientId,$user);
    $definition=AppccV2Registry::definition((string)$eq['tipo']);if(!$definition)Response::error('Tipo APPCC no reconocido',422);$type=$definition['code'];$family=$definition['family'];$estado=$body['estado']??'correcto';$conforme=1;
    Database::beginTransaction();
    try{
        if($family==='temperatura'){
            $v=appccV2Number($body['temperatura']??null,'Temperatura');$min=$eq['temperatura_min']!==null?(float)$eq['temperatura_min']:null;$max=$eq['temperatura_max']!==null?(float)$eq['temperatura_max']:null;$conforme=$type==='camara_congelacion'?($max===null||$v<=$max):(($min===null||$v>=$min)&&($max===null||$v<=$max));$estado=$conforme?'correcto':'incidencia';$id=appccV2Header($body,$eq,$user,$clientId,$type,$estado);$turnMap=['Mañana'=>'manana','Tarde'=>'tarde','Noche'=>'noche'];Database::run('INSERT INTO appcc_v2_temperaturas (registro_id,temperatura_c,limite_min_c,limite_max_c,turno,producto,punto_control,conforme) VALUES (?,?,?,?,?,?,?,?)',[$id,$v,$min,$max,$turnMap[$body['codigoEquipo']??'']??null,sanitize($body['nombreItem']??''),sanitize($body['puntoMedicion']??''),$conforme?1:0]);
        }elseif($family==='abatimiento'){
            $product=appccV2Text($body['nombreItem']??'','Producto abatido');$start=(string)($body['productoLimpieza']??'');$end=(string)($body['metodoLimpieza']??'');$minutes=appccV2Minutes($start,$end);$tin=appccV2Number($body['temperatura']??null,'Temperatura de entrada');$tout=appccV2Number($body['valorNumerico']??null,'Temperatura de salida');$kind=(string)($body['tipoAbatimiento']??'');if(!in_array($kind,['positivo','negativo'],true))Response::error('Selecciona el tipo de abatimiento',422);$conforme=$kind==='negativo'?($tout<=-18&&$minutes<=240):($tout<=10&&$minutes<=120);$estado=$conforme?'correcto':'incidencia';$id=appccV2Header($body,$eq,$user,$clientId,$type,$estado);Database::run('INSERT INTO appcc_v2_abatimientos (registro_id,producto,tipo_abatimiento,hora_entrada,hora_salida,temperatura_entrada_c,temperatura_salida_c,duracion_minutos,conforme) VALUES (?,?,?,?,?,?,?,?,?)',[$id,$product,$kind,$start,$end,$tin,$tout,$minutes,$conforme?1:0]);
        }elseif($family==='aceite'){
            $measurement=($body['metodoMedicionAceite']??'medidor')==='visual'?'visual':'medidor';$polar=$temp=$color=$turbidity=$odor=null;if($measurement==='medidor'){$polar=appccV2Number($body['valorNumerico']??null,'Compuestos polares');$temp=appccV2Number($body['temperatura']??null,'Temperatura');$conforme=$polar<=25&&$temp<=180;}else{$color=appccV2Text($body['colorAceite']??'','Color');$turbidity=appccV2Text($body['turbidezAceite']??'','Turbidez');$odor=appccV2Text($body['olorAceite']??'','Olor');$conforme=$color==='claro'&&$turbidity==='limpio'&&$odor==='normal';}$estado=$conforme?'correcto':'incidencia';$id=appccV2Header($body,$eq,$user,$clientId,$type,$estado);Database::run('INSERT INTO appcc_v2_aceites (registro_id,metodo_medicion,compuestos_polares_pct,temperatura_c,color_visual,turbidez_visual,olor_visual,aceite_cambiado,conforme) VALUES (?,?,?,?,?,?,?,?,?)',[$id,$measurement,$polar,$temp,$color,$turbidity,$odor,appccV2Bool($body['aceiteCambiado']??false),$conforme?1:0]);
        }elseif($family==='agua'){
            $point=appccV2Text($body['puntoMedicion']??'','Punto de medicion');$chlorine=appccV2Number($body['valorNumerico']??$body['temperatura']??null,'Cloro residual');$ph=appccV2Number($body['ph']??null,'pH',false);$temp=appccV2Number($body['temperaturaAgua']??null,'Temperatura del agua',false);$conforme=$chlorine>=0.2&&$chlorine<=1&&($ph===null||($ph>=6.5&&$ph<=9.5));$estado=$conforme?'correcto':'incidencia';$id=appccV2Header($body,$eq,$user,$clientId,$type,$estado);Database::run('INSERT INTO appcc_v2_agua (registro_id,punto_medicion,cloro_residual_mg_l,ph,temperatura_c,conforme) VALUES (?,?,?,?,?,?)',[$id,$point,$chlorine,$ph,$temp,$conforme?1:0]);
        }elseif($family==='limpieza'){
            $zone=appccV2Text($body['superficieZona']??'','Zona o elemento');$product=appccV2Text($body['productoLimpieza']??'','Producto de limpieza');$application=appccV2Text($body['metodoLimpieza']??'','Metodo de aplicacion');$conforme=$estado!=='incidencia';$estado=$conforme?'correcto':'incidencia';$id=appccV2Header($body,$eq,$user,$clientId,$type,$estado);Database::run('INSERT INTO appcc_v2_limpiezas (registro_id,zona_elemento,producto_limpieza,metodo_aplicacion,concentracion,tiempo_contacto_min,resultado_visual,verificado_por,conforme) VALUES (?,?,?,?,?,?,?,?,?)',[$id,$zone,$product,$application,sanitize($body['concentracion']??''),appccV2Number($body['tiempoContacto']??null,'Tiempo de contacto',false),$conforme?'correcto':'incorrecto',sanitize($body['verificadoPor']??''),$conforme?1:0]);
        }elseif($family==='lavavajillas'){
            $wash=appccV2Number($body['temperatura']??null,'Temperatura de lavado');$rinse=appccV2Number($body['valorNumerico']??null,'Temperatura de aclarado');$conforme=$wash>=55&&$rinse>=82;$estado=$conforme?'correcto':'incidencia';$id=appccV2Header($body,$eq,$user,$clientId,$type,$estado);Database::run('INSERT INTO appcc_v2_lavavajillas (registro_id,temperatura_lavado_c,temperatura_aclarado_c,detergente,dosis,abrillantador,filtros_limpios,conforme) VALUES (?,?,?,?,?,?,?,?)',[$id,$wash,$rinse,sanitize($body['productoLimpieza']??''),sanitize($body['dosis']??''),sanitize($body['abrillantador']??''),appccV2Bool($body['filtrosLimpios']??true),$conforme?1:0]);
        }elseif($family==='plagas'){
            $traps=($body['superficieZona']??'')==='Sí';$absent=($body['productoLimpieza']??'')==='Sí';$conforme=$traps&&$absent;$estado=$conforme?'correcto':'incidencia';$id=appccV2Header($body,$eq,$user,$clientId,$type,$estado);Database::run('INSERT INTO appcc_v2_plagas (registro_id,zona,trampas_revisadas,evidencias_ausentes,tipo_evidencia,empresa_control,aviso_empresa,conforme) VALUES (?,?,?,?,?,?,?,?)',[$id,sanitize($body['zona']??''),$traps?1:0,$absent?1:0,sanitize($body['verificadoPor']??''),sanitize($body['metodoLimpieza']??''),$conforme?0:1,$conforme?1:0]);
        }elseif($family==='formacion'){
            $trainer=appccV2Text($body['superficieZona']??'','Nombre del formador');$content=appccV2Text($body['verificadoPor']??'','Contenido de la formacion');$attendees=json_decode((string)($body['productoLimpieza']??'[]'),true);if(!is_array($attendees)||!array_filter($attendees,fn($a)=>trim($a['nombre']??'')!==''))Response::error('Añade al menos un asistente',422);$id=appccV2Header($body,$eq,$user,$clientId,$type,'correcto');Database::run('INSERT INTO appcc_v2_formacion (registro_id,formador_nombre,formador_empresa,formador_cif,formador_direccion,lugar,contenido,duracion_minutos,certificado_url) VALUES (?,?,?,?,?,?,?,?,?)',[$id,$trainer,sanitize($body['puntoMedicion']??''),sanitize($body['formadorCif']??''),sanitize($body['formadorDireccion']??''),sanitize($body['metodoLimpieza']??''),$content,appccV2Number($body['duracionMinutos']??null,'Duracion',false),null]);foreach($attendees as $i=>$a){$name=trim($a['nombre']??'');if($name==='')continue;$apt=($a['apto']??'')==='Apto'?1:(($a['apto']??'')==='No apto'?0:null);Database::run('INSERT INTO appcc_v2_formacion_asistentes (registro_id,nombre,dni,apto,sort_order) VALUES (?,?,?,?,?)',[$id,$name,sanitize($a['dni']??''),$apt,$i+1]);}
        }elseif($family==='trazabilidad'){
            $product=appccV2Text($body['nombreItem']??'','Producto');$supplier=appccV2Text($body['productoLimpieza']??'','Proveedor');$lot=appccV2Text($body['metodoLimpieza']??'','Lote');[$qty,$unit]=appccV2Amount($body['codigoEquipo']??'');$conforme=str_starts_with((string)($body['verificadoPor']??''),'Conforme');$estado=$conforme?'correcto':'incidencia';$id=appccV2Header($body,$eq,$user,$clientId,$type,$estado);Database::run('INSERT INTO appcc_v2_trazabilidad (registro_id,producto,proveedor,lote,albaran,fecha_caducidad,temperatura_recepcion_c,cantidad,unidad,etiqueta_url,conforme) VALUES (?,?,?,?,?,?,?,?,?,?,?)',[$id,$product,$supplier,$lot,sanitize($body['albaran']??''),!empty($body['fechaCaducidad'])?$body['fechaCaducidad']:null,appccV2Number($body['temperatura']??null,'Temperatura',false),$qty,$unit,null,$conforme?1:0]);
        }elseif($family==='recepcion'){
            $product=appccV2Text($body['nombreItem']??'','Producto');$supplier=appccV2Text($body['proveedor']??'','Proveedor');$kind=$body['tipoProducto']??'';if(!in_array($kind,['ambiente','refrigerado','congelado'],true))Response::error('Tipo de producto obligatorio',422);$temp=appccV2Number($body['temperatura']??null,'Temperatura',false);$package=str_starts_with((string)($body['productoLimpieza']??''),'Correcto')?'correcto':(str_starts_with((string)($body['productoLimpieza']??''),'Defectuoso')?'defectuoso':'reservas');$label=str_starts_with((string)($body['metodoLimpieza']??''),'Correcto')?'correcto':(str_starts_with((string)($body['metodoLimpieza']??''),'Caducado')?'caducado':'incompleto');$tempOk=$kind==='ambiente'||$temp===null||($kind==='congelado'?$temp<=-18:$temp<=5);$conforme=$package==='correcto'&&$label==='correcto'&&$tempOk;$estado=$conforme?'correcto':'incidencia';$id=appccV2Header($body,$eq,$user,$clientId,$type,$estado);Database::run('INSERT INTO appcc_v2_recepcion (registro_id,producto,proveedor,lote,tipo_producto,temperatura_c,envase_estado,etiquetado_estado,aceptado,conforme) VALUES (?,?,?,?,?,?,?,?,?,?)',[$id,$product,$supplier,sanitize($body['puntoMedicion']??''),$kind,$temp,$package,$label,$conforme?1:0,$conforme?1:0]);
        }elseif($family==='anisakis'){
            $species=appccV2Text($body['nombreItem']??'','Especie');$lot=appccV2Text($body['puntoMedicion']??'','Lote o albaran');$raw=str_starts_with((string)($body['superficieZona']??''),'Sí');$methodText=(string)($body['metodoLimpieza']??'');$method=str_contains($methodText,'origen')?'origen_certificado':(str_contains($methodText,'-35')?'congelacion_35_15':(str_contains($methodText,'-20')?'congelacion_20_24':'cocinado_60'));$temp=appccV2Number($body['temperatura']??null,'Temperatura',false);$hours=appccV2Number($body['valorNumerico']??null,'Duracion',false);$parasites=str_starts_with((string)($body['verificadoPor']??''),'Sí');$conforme=!$parasites&&(!$raw||$method==='origen_certificado'||$method==='cocinado_60'||($method==='congelacion_20_24'&&$temp!==null&&$temp<=-20&&$hours!==null&&$hours>=24)||($method==='congelacion_35_15'&&$temp!==null&&$temp<=-35&&$hours!==null&&$hours>=15));$estado=$conforme?'correcto':'incidencia';$id=appccV2Header($body,$eq,$user,$clientId,$type,$estado);Database::run('INSERT INTO appcc_v2_anisakis (registro_id,especie,proveedor,lote_albaran,consumo_crudo,metodo_tratamiento,temperatura_c,duracion_horas,parasitos_visibles,certificado_url,conforme) VALUES (?,?,?,?,?,?,?,?,?,?,?)',[$id,$species,sanitize($body['productoLimpieza']??''),$lot,$raw?1:0,$method,$temp,$hours,$parasites?1:0,null,$conforme?1:0]);
        }elseif($family==='verduras'){
            $product=appccV2Text($body['codigoEquipo']??'','Producto o variedad');$disinfectant=appccV2Text($body['productoLimpieza']??'','Desinfectante');$ppm=appccV2Number($body['temperatura']??null,'Concentracion');$minutes=appccV2Number($body['valorNumerico']??null,'Tiempo de inmersion');$washed=($body['metodoLimpieza']??'')==='Sí';$rinsed=($body['verificadoPor']??'')==='Sí';$conforme=$washed&&$rinsed&&$ppm>=50&&$ppm<=100&&$minutes>=5&&$minutes<=15;$estado=$conforme?'correcto':'incidencia';$id=appccV2Header($body,$eq,$user,$clientId,$type,$estado);Database::run('INSERT INTO appcc_v2_verduras (registro_id,producto_variedad,lote,lavado_previo,desinfectante,concentracion_ppm,tiempo_inmersion_min,aclarado_posterior,conforme) VALUES (?,?,?,?,?,?,?,?,?)',[$id,$product,sanitize($body['lote']??''),$washed?1:0,$disinfectant,$ppm,$minutes,$rinsed?1:0,$conforme?1:0]);
        }else{
            $product=appccV2Text($body['nombreItem']??'','Producto final');$lot=appccV2Text($body['codigoEquipo']??'','Lote final');[$qty,$unit]=appccV2Amount($body['productoLimpieza']??'');$materials=is_array($body['materiasPrimas']??null)?$body['materiasPrimas']:[];$pccs=is_array($body['puntosCriticos']??null)?$body['puntosCriticos']:[];if(!$materials)Response::error('Añade al menos una materia prima',422);$conforme=!array_filter($pccs,fn($p)=>($p['conforme']??'')==='❌ No');$estado=$conforme?'correcto':'incidencia';$id=appccV2Header($body,$eq,$user,$clientId,$type,$estado);Database::run('INSERT INTO appcc_v2_produccion (registro_id,producto_final,lote_final,cantidad_fabricada,unidad,fecha_caducidad,responsable_produccion,liberado) VALUES (?,?,?,?,?,?,?,?)',[$id,$product,$lot,$qty,$unit,!empty($body['metodoLimpieza'])?$body['metodoLimpieza']:null,sanitize($body['verificadoPor']??''),$conforme?1:0]);foreach($materials as $i=>$m){$mat=appccV2Text($m['materia']??'','Materia prima');$mLot=appccV2Text($m['lote']??'','Lote de materia prima');[$mQty,$mUnit]=appccV2Amount($m['cantidad']??'');Database::run('INSERT INTO appcc_v2_produccion_materias (registro_id,materia,proveedor,lote,cantidad,unidad,sort_order) VALUES (?,?,?,?,?,?,?)',[$id,$mat,sanitize($m['proveedor']??''),$mLot,$mQty,$mUnit,$i+1]);}foreach($pccs as $i=>$p){$stage=appccV2Text($p['etapa']??'','Etapa PCC');$parameter=appccV2Text($p['parametro']??'','Parametro PCC');$limit=appccV2Text($p['limite']??'','Limite critico');$value=appccV2Text($p['valor']??'','Valor PCC');Database::run('INSERT INTO appcc_v2_produccion_pcc (registro_id,hora,etapa,parametro,limite_critico,valor_obtenido,conforme,sort_order) VALUES (?,?,?,?,?,?,?,?)',[$id,!empty($p['hora'])?$p['hora']:null,$stage,$parameter,$limit,$value,($p['conforme']??'')==='✅ Sí'?1:0,$i+1]);}
        }
        Database::commit();Response::success(['id'=>$id,'sourceVersion'=>2,'tipoRegistro'=>$type,'conforme'=>(bool)$conforme],'Registro APPCC V2 creado',201);
    }catch(Throwable $e){Database::rollback();if($e instanceof PDOException)error_log('[APPCC_V2_CREATE] '.$e->getMessage());Response::error('No se pudo guardar el registro APPCC V2',500);}
}
Response::error('Metodo no permitido',405);
