<?php
require_once __DIR__.'/../config/bootstrap.php';
$method=$_SERVER['REQUEST_METHOD'];$user=Auth::authenticate();Auth::requireActiveLicense($user);
$id=(int)($_GET['id']??0);if(!$id)Response::error('ID de menú requerido',400);
$clientId=(int)($user['clientId']??0);$isSA=$user['role']==='superadmin';
$allowedRoles=['admin','chef_ejecutivo','management','chef'];

function getMenu(int $id, int $clientId, bool $isSA): ?array {
    $menu=$isSA?Database::get("SELECT me.*,r.name as restaurant_name,r.logo_url as restaurant_logo,r.address as restaurant_address,r.city as restaurant_city,r.phone as restaurant_phone,bc.name as client_name,bc.logo_url as client_logo,bc.nif as client_nif,bc.address as client_address,bc.city as client_city,bc.postal_code as client_postal,bc.country as client_country,bc.phone as client_phone,bc.email as client_email,bc.website as client_website FROM menus_eventos me LEFT JOIN restaurants r ON me.restaurant_id=r.id LEFT JOIN business_clients bc ON me.business_client_id=bc.id WHERE me.id=? AND me.is_active=1",[$id]):Database::get("SELECT me.*,r.name as restaurant_name,r.logo_url as restaurant_logo,r.address as restaurant_address,r.city as restaurant_city,r.phone as restaurant_phone,bc.name as client_name,bc.logo_url as client_logo,bc.nif as client_nif,bc.address as client_address,bc.city as client_city,bc.postal_code as client_postal,bc.country as client_country,bc.phone as client_phone,bc.email as client_email,bc.website as client_website FROM menus_eventos me LEFT JOIN restaurants r ON me.restaurant_id=r.id LEFT JOIN business_clients bc ON me.business_client_id=bc.id WHERE me.id=? AND me.client_id=? AND me.is_active=1",[$id,$clientId]);
    if(!$menu)return null;
    // Composición con pases y recálculo automático de costes
    $composicion=Database::all("SELECT mc.*,COALESCE(mc.pase,'principales') as pase,COALESCE(mc.es_compartir,0) as es_compartir,COALESCE(mc.n_platos,1) as n_platos,ft.name as ficha_name,ft.cost_per_portion,ft.pvp,ft.ratio_cost_income,p.name as partida_name FROM menu_composicion mc JOIN fichas_tecnicas ft ON mc.ficha_id=ft.id LEFT JOIN partidas p ON ft.partida_id=p.id WHERE mc.menu_id=? ORDER BY mc.sort_order,p.name,ft.name",[$id]);
    foreach($composicion as &$item){
        $precioPlato=(float)($item['cost_per_portion']??0);
        $nPax=(int)($item['n_pax']??1);
        $nPlatosItem=(int)($item['n_platos']??1);
        $esCompartirItem=(int)($item['es_compartir']??0);
        if($esCompartirItem && $nPlatosItem>0 && $nPax>0){
            $costePaxActual=round($precioPlato*$nPlatosItem/$nPax,4);
            $costeActual=round($costePaxActual*$nPax,4);
        } else {
            $costePaxActual=$precioPlato;
            $costeActual=round($precioPlato*$nPax,4);
        }
        if(abs($costeActual-(float)($item['coste']??0))>0.001 || abs($costePaxActual-(float)($item['coste_pax']??0))>0.001){
            try{Database::run('UPDATE menu_composicion SET coste_pax=?,coste=? WHERE id=?',[$costePaxActual,$costeActual,$item['id']]);}catch(Exception $e){}
            $item['coste_pax']=$costePaxActual;
            $item['coste']=$costeActual;
        }
    }
    unset($item);
    $menu['composicion']=$composicion;
    $menu['copa']=Database::get('SELECT * FROM menu_copa_bienvenida WHERE menu_id=? LIMIT 1',[$id]);
    return $menu;
}

if($method==='GET'){
    $menu=getMenu($id,$clientId,$isSA);
    if(!$menu)Response::notFound('Menú no encontrado');
    $userRole=$user['role']??'';$userRestId=!empty($user['restaurantId'])?(int)$user['restaurantId']:0;
    if($userRole==='staff')Response::forbidden('El rol staff no tiene acceso al módulo de menús');
    if($userRole==='chef'&&$userRestId>0&&(int)($menu['restaurant_id']??0)!==$userRestId)Response::notFound('Menú no encontrado');
    Response::success(['menu'=>$menu]);
}
if($method==='PUT'){
    if(!in_array($user['role']??'',$allowedRoles))Response::forbidden('Sin permisos');Auth::blockIfReadOnly();
    $menu=$isSA?Database::get('SELECT * FROM menus_eventos WHERE id=? AND is_active=1',[$id]):Database::get('SELECT * FROM menus_eventos WHERE id=? AND client_id=? AND is_active=1',[$id,$clientId]);
    if(!$menu)Response::notFound('Menú no encontrado');
    $body=getBody();
    Database::run("UPDATE menus_eventos SET restaurant_id=?,business_client_id=?,nombre_evento=?,fecha_evento=?,n_personas=?,lugar_evento=?,es_catering=?,coste_ingreso_comida=?,coste_ingreso_bebida=?,asignacion_bebidas=?,iva_alimentacion=?,iva_bebidas=?,descuento=?,datos_adicionales=?,alergias_restricciones=?,cliente_nombre=?,cliente_cif=?,cliente_telefono=?,cliente_email=?,cliente_direccion=?,updated_at=NOW() WHERE id=?",
        [!empty($body['restaurantId'])?(int)$body['restaurantId']:$menu['restaurant_id'],
         !empty($body['businessClientId'])?(int)$body['businessClientId']:null,
         sanitize($body['nombreEvento']??$menu['nombre_evento']),
         !empty($body['fechaEvento'])?$body['fechaEvento']:$menu['fecha_evento'],
         (int)($body['nPersonas']??$menu['n_personas']),
         sanitize($body['lugarEvento']??$menu['lugar_evento']??''),
         isset($body['esCatering'])?(int)$body['esCatering']:(int)$menu['es_catering'],
         (float)($body['costeIngresoComida']??$menu['coste_ingreso_comida']),
         (float)($body['costeIngresoBebida']??$menu['coste_ingreso_bebida']),
         (float)($body['asignacionBebidas']??$menu['asignacion_bebidas']),
         (float)($body['ivaAlimentacion']??$menu['iva_alimentacion']),
         (float)($body['ivaBebidas']??$menu['iva_bebidas']),
         (float)($body['descuento']??$menu['descuento']),
         sanitize($body['datosAdicionales']??$menu['datos_adicionales']??''),
         sanitize($body['alergias_restricciones']??$menu['alergias_restricciones']??''),
         sanitize($body['clienteNombre']??$menu['cliente_nombre']??''),
         sanitize($body['clienteCif']??$menu['cliente_cif']??''),
         sanitize($body['clienteTelefono']??$menu['cliente_telefono']??''),
         sanitize($body['clienteEmail']??$menu['cliente_email']??''),
         sanitize($body['clienteDireccion']??$menu['cliente_direccion']??''),
         $id]);
    // Actualizar estado_presupuesto si se envía
    if(isset($body['estadoPresupuesto'])){
        $estadoValido=in_array($body['estadoPresupuesto'],['borrador','enviado','aceptado','rechazado']);
        if($estadoValido){
            $fechaConf=$body['estadoPresupuesto']==='aceptado'||$body['estadoPresupuesto']==='rechazado'?date('Y-m-d H:i:s'):null;
            $notasConf=sanitize($body['notasConfirmacion']??'');
            try{Database::run('UPDATE menus_eventos SET estado_presupuesto=?,fecha_confirmacion=?,notas_confirmacion=? WHERE id=?',
                [$body['estadoPresupuesto'],$fechaConf,$notasConf,$id]);}catch(Exception $e){}
        }
    }
    // Calcular y guardar pvp_recomendado
    try {
        $menuUpd=Database::get('SELECT me.*,(SELECT SUM(mc.coste_pax) FROM menu_composicion mc WHERE mc.menu_id=me.id) as coste_comida_menu,(SELECT coste_bebida FROM menu_copa_bienvenida WHERE menu_id=me.id LIMIT 1) as coste_copa_bebida FROM menus_eventos me WHERE me.id=?',[$id]);
        if($menuUpd){
            $costeComida=(float)($menuUpd['coste_comida_menu']??0);
            $pctComida=(float)($menuUpd['coste_ingreso_comida']??21);
            $asignBebidas=(float)($menuUpd['asignacion_bebidas']??0);
            $costeBebidaCopa=(float)($menuUpd['coste_copa_bebida']??0);
            $pctBebida=(float)($menuUpd['coste_ingreso_bebida']??50);
            $ivaComida=(float)($menuUpd['iva_alimentacion']??10);
            $ivaBebida=(float)($menuUpd['iva_bebidas']??21);
            $descuento=(float)($menuUpd['descuento']??0);
            $precioComida=$pctComida>0?$costeComida/($pctComida/100):0;
            $totalBebida=$costeBebidaCopa+$asignBebidas;
            $precioBebida=$pctBebida>0?$totalBebida/($pctBebida/100):0;
            $pvpComida=$precioComida*(1+$ivaComida/100);
            $pvpBebida=$precioBebida*(1+$ivaBebida/100);
            $pvpTotal=($pvpComida+$pvpBebida)*(1-$descuento/100);
            try{Database::run('UPDATE menus_eventos SET pvp_recomendado=? WHERE id=?',[round($pvpTotal,2),$id]);}catch(Exception $e){}
        }
    } catch(Exception $e){}
    // Guardar snapshot de costes si se solicita
    if(!empty($body['guardarSnapshot'])){
        try{
            $menuSnap=Database::get('SELECT me.*,(SELECT SUM(mc.coste_pax) FROM menu_composicion mc WHERE mc.menu_id=me.id) as coste_comida_menu,(SELECT coste_bebida FROM menu_copa_bienvenida WHERE menu_id=me.id LIMIT 1) as coste_copa_bebida FROM menus_eventos me WHERE me.id=?',[$id]);
            if($menuSnap){
                $histActual=json_decode($menuSnap['historial_costes']??'[]',true)??[];
                $snapshot=[
                    'fecha'=>date('Y-m-d H:i:s'),
                    'pvp_recomendado'=>(float)($menuSnap['pvp_recomendado']??0),
                    'coste_comida'=>(float)($menuSnap['coste_comida_menu']??0),
                    'coste_copa'=>(float)($menuSnap['coste_copa_bebida']??0),
                    'n_personas'=>(int)($menuSnap['n_personas']??0),
                    'nota'=>sanitize($body['notaSnapshot']??''),
                    'usuario'=>trim(($user['firstName']??$user['first_name']??'').' '.($user['lastName']??$user['last_name']??'')),
                ];
                array_unshift($histActual,$snapshot);
                if(count($histActual)>10) $histActual=array_slice($histActual,0,10);
                Database::run('UPDATE menus_eventos SET historial_costes=? WHERE id=?',[json_encode($histActual),$id]);
            }
        }catch(Exception $e){}
    }
    logActivity($user['id'],$clientId,'update_menu','menu',$id);
    Response::success([],'Menú actualizado correctamente');
}
if($method==='DELETE'){
    if(!in_array($user['role']??'',$allowedRoles))Response::forbidden('Sin permisos');Auth::blockIfReadOnly();
    $menu=$isSA?Database::get('SELECT * FROM menus_eventos WHERE id=? AND is_active=1',[$id]):Database::get('SELECT * FROM menus_eventos WHERE id=? AND client_id=? AND is_active=1',[$id,$clientId]);
    if(!$menu)Response::notFound('Menú no encontrado');
    // Eliminar composición primero (FK)
    Database::run('DELETE FROM menu_composicion WHERE menu_id=?',[$id]);
    // Eliminar el menú de la BD
    Database::run('DELETE FROM menus_eventos WHERE id=?',[$id]);
    Response::success([],'Menú eliminado correctamente');
}
Response::error('Metodo no permitido',405);
