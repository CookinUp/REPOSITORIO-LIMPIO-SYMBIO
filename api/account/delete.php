<?php
require_once __DIR__.'/../config/bootstrap.php';
require_once __DIR__.'/account-data-map.php';
if($_SERVER['REQUEST_METHOD']!=='DELETE')Response::error('Metodo no permitido',405);
$user=Auth::authenticate();
if(($user['role']??'')!=='admin')Response::forbidden('Solo el administrador de la cuenta puede eliminar el tenant');
RateLimit::check('account_delete',3,3600);
$clientId=(int)($user['clientId']??0);$userId=(int)($user['id']??0);if(!$clientId||!$userId)Response::error('Cuenta no identificada',400);
$body=getBody();
if(($body['confirmation']??'')!=='ELIMINAR')Response::error('La confirmacion no coincide',422);
$password=(string)($body['currentPassword']??'');if($password==='')Response::error('La contrasena actual es obligatoria',422);
$reasons=['no_uso','demasiado_caro','faltan_funcionalidades','otra_plataforma','problemas_tecnicos','cierre_negocio','otro'];
$reason=(string)($body['reason']??'');if(!in_array($reason,$reasons,true))Response::error('Motivo de baja no valido',422);
$dbUser=Database::get('SELECT * FROM users WHERE id=? AND client_id=? AND role=\'admin\' AND is_active=1',[$userId,$clientId]);
if(!$dbUser||!password_verify($password,$dbUser['password_hash']))Response::error('Contrasena incorrecta',401);
$client=Database::get('SELECT * FROM clients WHERE id=?',[$clientId]);if(!$client)Response::notFound('Cliente no encontrado');

$retention=[];foreach(AccountDataMap::legalRetentionTables() as $table)if(AccountDataMap::tableExists($table)&&AccountDataMap::hasColumn($table,'client_id'))$retention[$table]=(int)(Database::get('SELECT COUNT(*) AS n FROM '.AccountDataMap::safeTable($table).' WHERE client_id=?',[$clientId])['n']??0);
$copies=AccountDataMap::signedCopiesCount($clientId);
if ($copies>0) $retention['symbio_contrato_copias']=$copies;
if(array_sum($retention)>0)Response::json(['success'=>false,'error'=>'La supresion automatica esta bloqueada porque existen documentos sujetos a revision de conservacion legal. Contacta con admin@cookinup.es.','code'=>'LEGAL_RETENTION_REVIEW_REQUIRED','legalRetention'=>$retention],409);

$known=array_merge(AccountDataMap::directTables(),['clients']);
$actual=array_column(Database::all("SELECT DISTINCT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND COLUMN_NAME='client_id' ORDER BY TABLE_NAME"),'TABLE_NAME');
$unknown=array_values(array_diff($actual,$known));
if($unknown)Response::json(['success'=>false,'error'=>'El esquema contiene tablas de tenant no contempladas. La supresion se ha bloqueado.','code'=>'ACCOUNT_SCHEMA_COVERAGE_REQUIRED','tables'=>$unknown],409);

$counts=[];foreach(['restaurants','base_recipes','fichas_tecnicas','products'] as $table)$counts[$table]=AccountDataMap::tableExists($table)?(int)(Database::get('SELECT COUNT(*) n FROM '.AccountDataMap::safeTable($table).' WHERE client_id=?',[$clientId])['n']??0):0;
$license=Database::get("SELECT p.code AS plan_code FROM licenses l LEFT JOIN plans p ON p.id=l.plan_id WHERE l.client_id=? ORDER BY l.created_at DESC LIMIT 1",[$clientId]);
$created=strtotime($client['created_at']??'now');$days=max(0,(int)floor((time()-$created)/86400));
$comment=AccountDataMap::redactComment($body['comment']??null);
$fullName=trim(($dbUser['first_name']??'').' '.($dbUser['last_name']??''));$email=(string)($dbUser['email']??'');$company=(string)($client['company_name']??'');

$fileUrls=[];
foreach([
 ['users','avatar_url'],['clients','logo_url'],['restaurants','logo_url'],['restaurants','image_url'],['restaurants','floor_plan_sala'],['restaurants','floor_plan_cocina'],['restaurants','floor_plan_otros'],
 ['business_clients','logo_url'],['suppliers','logo_url'],['fichas_tecnicas','photo_url'],['appcc_registros','foto_url'],['consultoria_gastos','ticket_url']
] as [$table,$column]){
 if(!AccountDataMap::tableExists($table)||!AccountDataMap::hasColumn($table,$column))continue;
 if(AccountDataMap::hasColumn($table,'client_id'))$rows=Database::all('SELECT '.AccountDataMap::safeTable($column).' AS url FROM '.AccountDataMap::safeTable($table).' WHERE client_id=? AND '.AccountDataMap::safeTable($column).' IS NOT NULL',[$clientId]);
 elseif($table==='clients')$rows=Database::all('SELECT '.AccountDataMap::safeTable($column).' AS url FROM clients WHERE id=?',[$clientId]);else continue;
 foreach($rows as $row)if(!empty($row['url']))$fileUrls[]=$row['url'];
}

function delWhere(string $table,string $where,array $params): void {if(AccountDataMap::tableExists($table))Database::run('DELETE FROM '.AccountDataMap::safeTable($table).' WHERE '.$where,$params);}
function delChild(string $child,string $fk,string $parent,string $parentTenant,int $clientId): void {
 if(!AccountDataMap::tableExists($child)||!AccountDataMap::tableExists($parent)||!AccountDataMap::hasColumn($child,$fk))return;
 Database::run('DELETE c FROM '.AccountDataMap::safeTable($child).' c INNER JOIN '.AccountDataMap::safeTable($parent).' p ON p.id=c.'.AccountDataMap::safeTable($fk).' WHERE p.'.AccountDataMap::safeTable($parentTenant).'=?',[$clientId]);
}

Database::beginTransaction();
try{
 // Comprobar de nuevo dentro de la transacción; no borrar ni desvincular copias.
 Database::get('SELECT id FROM clients WHERE id=? FOR UPDATE',[$clientId]);
 if (AccountDataMap::signedCopiesCount($clientId)>0) {
     Database::rollback();
     Response::json(['success'=>false,'error'=>'La cuenta tiene copias firmadas pendientes de revisión de conservación. No se ha eliminado ningún dato.','code'=>'LEGAL_RETENTION_REVIEW_REQUIRED'],409);
 }
 if(!AccountDataMap::tableExists('account_deletion_surveys'))throw new RuntimeException('Falta ejecutar la migracion account_deletion_surveys');
 Database::run("INSERT INTO account_deletion_surveys (deletion_month,reason,comment_redacted,plan_category,product_version,usage_days_bucket,restaurants_bucket,recipes_bucket,products_bucket) VALUES (?,?,?,?,?,?,?,?,?)",[
  date('Y-m'),$reason,$comment,$license['plan_code']??null,AccountDataMap::PRODUCT_VERSION,
  AccountDataMap::bucket($days,[7,30,90,365],['0-7','8-30','31-90','91-365','365+']),
  AccountDataMap::bucket($counts['restaurants'],[0,1,5],['0','1','2-5','6+']),
  AccountDataMap::bucket($counts['base_recipes']+$counts['fichas_tecnicas'],[0,25,100,500],['0','1-25','26-100','101-500','500+']),
  AccountDataMap::bucket($counts['products'],[0,100,500,2000],['0','1-100','101-500','501-2000','2000+'])
 ]);

 delChild('appcc_formacion_asistentes','registro_id','appcc_registros','client_id',$clientId);
 foreach(['appcc_v2_formacion_asistentes','appcc_v2_produccion_materias','appcc_v2_produccion_pcc','appcc_v2_temperaturas','appcc_v2_abatimientos','appcc_v2_aceites','appcc_v2_agua','appcc_v2_limpiezas','appcc_v2_lavavajillas','appcc_v2_plagas','appcc_v2_formacion','appcc_v2_trazabilidad','appcc_v2_recepcion','appcc_v2_anisakis','appcc_v2_verduras','appcc_v2_produccion'] as $table)delChild($table,'registro_id','appcc_registros_v2','client_id',$clientId);
 delChild('budget_items','budget_id','budgets','client_id',$clientId);
 delChild('consultoria_albaran_lineas','albaran_id','consultoria_albaranes','client_id',$clientId);
 delChild('consultoria_presupuesto_detalle','presupuesto_id','consultoria_presupuestos','client_id',$clientId);
 delWhere('etiquetas_generadas','client_id=? OR tarea_id IN (SELECT ot.id FROM operativa_tareas ot JOIN operativas_diarias od ON od.id=ot.operativa_id WHERE od.client_id=?)',[$clientId,$clientId]);
 delWhere('semielaborados_movimientos','stock_id IN (SELECT id FROM semielaborados_stock WHERE client_id=?) OR operativa_id IN (SELECT id FROM operativas_diarias WHERE client_id=?) OR tarea_id IN (SELECT ot.id FROM operativa_tareas ot JOIN operativas_diarias od ON od.id=ot.operativa_id WHERE od.client_id=?)',[$clientId,$clientId,$clientId]);
 delChild('operativa_tareas','operativa_id','operativas_diarias','client_id',$clientId);
 delChild('menu_produccion_tareas','menu_id','menus_eventos','client_id',$clientId);delChild('menu_composicion','menu_id','menus_eventos','client_id',$clientId);delChild('menu_copa_bienvenida','menu_id','menus_eventos','client_id',$clientId);
 foreach(['carta_fichas','carta_revision_platos','carta_revisiones','carta_staff','carta_staff_detalle','carta_staff_estructura'] as $t)delChild($t,'carta_id','cartas','client_id',$clientId);
 foreach(['ficha_appcc','ficha_appcc_v2','ficha_base_recipes','ficha_ingredients','ficha_mise_en_place'] as $t)delChild($t,'ficha_id','fichas_tecnicas','client_id',$clientId);
 foreach(['base_recipe_appcc','base_recipe_appcc_v2','base_recipe_ingredients'] as $t)delChild($t,'base_recipe_id','base_recipes','client_id',$clientId);
 delChild('product_allergens','product_id','products','client_id',$clientId);delChild('restaurant_spaces','restaurant_id','restaurants','client_id',$clientId);
 delChild('symbio_factura_lineas','factura_id','symbio_facturas','client_id',$clientId);delChild('symbio_presupuesto_detalle','presupuesto_id','symbio_presupuestos','client_id',$clientId);
 delWhere('chat_lecturas','canal_id IN (SELECT id FROM chat_canales WHERE client_id=?)',[$clientId]);delWhere('chat_typing','canal_id IN (SELECT id FROM chat_canales WHERE client_id=?)',[$clientId]);
 delWhere('user_permissions','user_id IN (SELECT id FROM users WHERE client_id=?)',[$clientId]);delWhere('sessions','user_id IN (SELECT id FROM users WHERE client_id=?)',[$clientId]);delWhere('devices','user_id IN (SELECT id FROM users WHERE client_id=?)',[$clientId]);

 delWhere('activity_log','client_id=? OR user_id IN (SELECT id FROM users WHERE client_id=?)',[$clientId,$clientId]);
 if(AccountDataMap::tableExists('market_audit'))delWhere('market_audit','client_id=? OR actor_id IN (SELECT id FROM users WHERE client_id=?)',[$clientId,$clientId]);
 $deleteOrder=['market_recipients','market_publications','market_imports','market_access','ai_entitlements','ai_usage_log','notifications','push_subscriptions','chat_mensajes','chat_canales','appcc_cierres_mes','appcc_registros','appcc_registros_v2','appcc_equipos','stock_alertas','semielaborados_cierres','semielaborados_stock','operativas_diarias','operativa_limpiezas_cat','menus_eventos','carta_staff_revisiones','carta_secciones','cartas','ficha_cost_history','fichas_tecnicas','base_recipes','products','suppliers','services','payments','payment_advances','budgets','consultoria_visitas','consultoria_gastos','consultoria_trabajos','consultoria_presupuestos','consultoria_albaranes','consultoria_servicios','business_clients','etiquetas_generadas','onboarding_progress','restaurants','licenses','users'];
 foreach($deleteOrder as $table)if(AccountDataMap::tableExists($table)&&AccountDataMap::hasColumn($table,'client_id'))delWhere($table,'client_id=?',[$clientId]);
 $deleted=Database::run('DELETE FROM clients WHERE id=?',[$clientId]);if($deleted->rowCount()!==1)throw new RuntimeException('No se elimino el cliente');
 Database::commit();
}catch(Throwable $e){Database::rollback();error_log('[ACCOUNT_DELETE] '.$e->getMessage());Response::error('No se pudo completar la supresion. No se ha eliminado ningun dato.',500);}

foreach(array_unique($fileUrls) as $url){
 $path=str_replace(UPLOAD_URL,UPLOAD_DIR,$url);$real=realpath($path);$root=realpath(UPLOAD_DIR);
 if($real&&$root&&str_starts_with($real,$root.DIRECTORY_SEPARATOR)&&is_file($real))@unlink($real);
}
$emailSent=Email::sendAccountDeletionNotice('admin@cookinup.es',$fullName,$email,$company,date('Y-m-d H:i:s'),$reason,$comment??'');
Response::success(['deleted'=>true,'emailNotificationSent'=>$emailSent],'Cuenta y datos eliminados correctamente');
