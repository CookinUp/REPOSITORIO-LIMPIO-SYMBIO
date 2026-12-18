<?php
require_once __DIR__.'/../config/bootstrap.php';
require_once __DIR__.'/account-data-map.php';
if($_SERVER['REQUEST_METHOD']!=='POST')Response::error('Metodo no permitido',405);
$user=Auth::authenticate();
if(($user['role']??'')!=='admin')Response::forbidden('Solo el administrador puede exportar todos los datos del cliente');
RateLimit::check('account_export',2,3600);
$clientId=(int)($user['clientId']??0);if(!$clientId)Response::error('Cliente no identificado',400);
if(!class_exists('ZipArchive'))Response::error('La exportacion ZIP no esta disponible en el servidor',503);

function exportRows(string $table,string $column,int $clientId): array {
    if(!AccountDataMap::tableExists($table)||!AccountDataMap::hasColumn($table,$column))return [];
    $rows=Database::all('SELECT * FROM '.AccountDataMap::safeTable($table).' WHERE '.AccountDataMap::safeTable($column).'=?',[$clientId]);
    $sensitive=AccountDataMap::sensitiveColumns();
    if($table==='ai_usage_log')$sensitive=array_merge($sensitive,['cost','cost_estimated_eur','cost_tariff','cost_fx_usd_per_eur','cost_fx_date','cost_service_tier','cost_method','cost_sample_count']);
    foreach($rows as &$row)foreach($sensitive as $key)unset($row[$key]);
    return $rows;
}
function exportByParent(string $child,string $fk,string $parent,string $parentTenant,int $clientId): array {
    if(!AccountDataMap::tableExists($child)||!AccountDataMap::tableExists($parent))return [];
    if(!AccountDataMap::hasColumn($child,$fk)||!AccountDataMap::hasColumn($parent,$parentTenant))return [];
    $sql='SELECT c.* FROM '.AccountDataMap::safeTable($child).' c INNER JOIN '.AccountDataMap::safeTable($parent).' p ON p.id=c.'.AccountDataMap::safeTable($fk).' WHERE p.'.AccountDataMap::safeTable($parentTenant).'=?';
    return Database::all($sql,[$clientId]);
}

$tmp=tempnam(sys_get_temp_dir(),'symbio_export_');if($tmp===false)Response::error('No se pudo crear la exportacion',500);
$zip=new ZipArchive();if($zip->open($tmp,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true){@unlink($tmp);Response::error('No se pudo crear el ZIP',500);}
Database::beginTransaction();
try{
    $exportedTables=[];
    foreach(AccountDataMap::exportGroups() as $filename=>[$table,$column]){
        $zip->addFromString($filename,json_encode(exportRows($table,$column,$clientId),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT));
        $exportedTables[$table]=true;
    }
    $tenantTables=array_column(Database::all("SELECT DISTINCT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND COLUMN_NAME='client_id' ORDER BY TABLE_NAME"),'TABLE_NAME');
    foreach($tenantTables as $table){
        if(isset($exportedTables[$table])||in_array($table,['account_deletion_surveys','activity_log','ai_entitlements','ai_interpretations','ai_interpretation_steps'],true))continue;
        $zip->addFromString('entidades/'.$table.'.json',json_encode(exportRows($table,'client_id',$clientId),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT));
    }
    $derived=[
        'espacios_restaurantes.json'=>exportByParent('restaurant_spaces','restaurant_id','restaurants','client_id',$clientId),
        'ingredientes_recetas_base.json'=>exportByParent('base_recipe_ingredients','base_recipe_id','base_recipes','client_id',$clientId),
        'ingredientes_fichas.json'=>exportByParent('ficha_ingredients','ficha_id','fichas_tecnicas','client_id',$clientId),
        'mise_en_place.json'=>exportByParent('ficha_mise_en_place','ficha_id','fichas_tecnicas','client_id',$clientId),
        'appcc_fichas.json'=>exportByParent('ficha_appcc','ficha_id','fichas_tecnicas','client_id',$clientId),
        'appcc_v2_temperaturas.json'=>exportByParent('appcc_v2_temperaturas','registro_id','appcc_registros_v2','client_id',$clientId),
        'appcc_v2_abatimientos.json'=>exportByParent('appcc_v2_abatimientos','registro_id','appcc_registros_v2','client_id',$clientId),
        'appcc_v2_aceites.json'=>exportByParent('appcc_v2_aceites','registro_id','appcc_registros_v2','client_id',$clientId),
        'appcc_v2_agua.json'=>exportByParent('appcc_v2_agua','registro_id','appcc_registros_v2','client_id',$clientId),
        'appcc_v2_limpiezas.json'=>exportByParent('appcc_v2_limpiezas','registro_id','appcc_registros_v2','client_id',$clientId),
        'appcc_v2_lavavajillas.json'=>exportByParent('appcc_v2_lavavajillas','registro_id','appcc_registros_v2','client_id',$clientId),
        'appcc_v2_plagas.json'=>exportByParent('appcc_v2_plagas','registro_id','appcc_registros_v2','client_id',$clientId),
        'appcc_v2_formacion.json'=>exportByParent('appcc_v2_formacion','registro_id','appcc_registros_v2','client_id',$clientId),
        'appcc_v2_formacion_asistentes.json'=>exportByParent('appcc_v2_formacion_asistentes','registro_id','appcc_registros_v2','client_id',$clientId),
        'appcc_v2_trazabilidad.json'=>exportByParent('appcc_v2_trazabilidad','registro_id','appcc_registros_v2','client_id',$clientId),
        'appcc_v2_recepcion.json'=>exportByParent('appcc_v2_recepcion','registro_id','appcc_registros_v2','client_id',$clientId),
        'appcc_v2_anisakis.json'=>exportByParent('appcc_v2_anisakis','registro_id','appcc_registros_v2','client_id',$clientId),
        'appcc_v2_verduras.json'=>exportByParent('appcc_v2_verduras','registro_id','appcc_registros_v2','client_id',$clientId),
        'appcc_v2_produccion.json'=>exportByParent('appcc_v2_produccion','registro_id','appcc_registros_v2','client_id',$clientId),
        'appcc_v2_produccion_materias.json'=>exportByParent('appcc_v2_produccion_materias','registro_id','appcc_registros_v2','client_id',$clientId),
        'appcc_v2_produccion_pcc.json'=>exportByParent('appcc_v2_produccion_pcc','registro_id','appcc_registros_v2','client_id',$clientId),
        'platos_cartas.json'=>exportByParent('carta_fichas','carta_id','cartas','client_id',$clientId),
        'composicion_menus.json'=>exportByParent('menu_composicion','menu_id','menus_eventos','client_id',$clientId),
        'copa_menus.json'=>exportByParent('menu_copa_bienvenida','menu_id','menus_eventos','client_id',$clientId),
        'produccion_menus.json'=>exportByParent('menu_produccion_tareas','menu_id','menus_eventos','client_id',$clientId),
        'tareas_operativas.json'=>exportByParent('operativa_tareas','operativa_id','operativas_diarias','client_id',$clientId),
        'movimientos_semielaborados.json'=>exportByParent('semielaborados_movimientos','stock_id','semielaborados_stock','client_id',$clientId),
        'etiquetas_publicas.json'=>exportRows('etiquetas_generadas','client_id',$clientId)
    ];
    foreach($derived as $filename=>$rows)$zip->addFromString($filename,json_encode($rows,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT));
    $zip->addFromString('manifest.json',json_encode(['generatedAt'=>gmdate('c'),'format'=>'SYMBIO GDPR JSON export','productVersion'=>AccountDataMap::PRODUCT_VERSION,'files'=>array_merge(array_keys(AccountDataMap::exportGroups()),array_keys($derived))],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
    Database::commit();$zip->close();
}catch(Throwable $e){Database::rollback();$zip->close();@unlink($tmp);error_log('[ACCOUNT_EXPORT] '.$e->getMessage());Response::error('No se pudo generar la exportacion',500);}
header('Content-Type: application/zip');header('Content-Disposition: attachment; filename="symbio_export_'.date('Y-m-d').'.zip"');header('Content-Length: '.filesize($tmp));header('Cache-Control: no-store, no-cache, must-revalidate');header('Pragma: no-cache');header('X-Content-Type-Options: nosniff');readfile($tmp);@unlink($tmp);exit;
