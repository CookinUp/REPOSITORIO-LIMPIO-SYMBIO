<?php
require_once __DIR__.'/../config/bootstrap.php';
require_once __DIR__.'/MarketContent.php';
require_once __DIR__.'/MarketSettings.php';
require_once __DIR__.'/MarketImport.php';
header('Cache-Control: private, no-store');
$token=Auth::authenticate();
$user=getUserWithLicense((int)$token['id']);
$client=(int)($user['client_id']??0);$actor=(int)($user['id']??0);
if(!$client||empty($user['is_active'])||$client!==(int)($token['clientId']??0))Response::forbidden('Market requiere una cuenta de cliente activa.');
if (!MarketSettings::allowsRole($user['role']??null)) Response::forbidden('Solo Admin, Management y Chef Ejecutivo pueden usar Symbio Market.');
$action=$_GET['market_action']??'';$method=$_SERVER['REQUEST_METHOD'];
try {$access=MarketSettings::read($client);}
catch (PDOException $e) {error_log('[MARKET] No se pudo leer la configuración.');Response::error('Market no está disponible en este entorno.',503);}
$community=$access['community'];$library=$access['library'];$canManagePreferences=$user['role']==='admin';$editor=$canManagePreferences&&$access['editorial'];
$preferences=['community'=>$community,'library'=>$library,'editor'=>$editor,'canEdit'=>$canManagePreferences];
$demo=Auth::isDemoLicense($user);
$eligibleLicense=($user['license_status']??'')==='active';
$hasModules=!empty($user['mod_products'])||!empty($user['mod_suppliers'])||!empty($user['mod_recipes']);
$state=$demo?'demo':($access['blocked']?'blocked':(!$eligibleLicense?'inactive':(!$hasModules?'no_modules':'available')));
if ($state!=='available') {
    if ($action==='preferences' && $method==='GET') Response::success(['state'=>$state,'canEdit'=>false]);
    if ($state==='blocked') Response::error(MarketSettings::BLOCK_MESSAGE,403,MarketSettings::BLOCK_CODE);
    if ($state==='demo') Response::error('Symbio Market no está incluido en la licencia Demo.',403,'MARKET_DEMO');
    Response::error('Symbio Market requiere una licencia activa y módulos compatibles.',403,'MARKET_NOT_AVAILABLE');
}
$preferences['state']='available';
function marketAudit(?int $client,int $actor,int $id,int $version,string $action):void {
    MarketContent::insert('market_audit',['client_id'=>$client,'actor_id'=>$actor,'publication_id'=>$id,'version'=>$version,'action'=>$action]);
}
function marketVisibility(int $client,bool $community,bool $mine=false,bool $library=true):array {
    if($mine)return ['p.client_id=?',[$client]];
    $ownerAllowed='NOT EXISTS (SELECT 1 FROM market_access blocked_owner WHERE blocked_owner.client_id=p.client_id AND blocked_owner.superadmin_blocked=1)';
    if(!$community)return [$library?"p.status='published' AND $ownerAllowed AND p.audience='official'":"1=0",[]];
    $official=$library?"p.audience='official' OR ":'';
    return ["p.status='published' AND $ownerAllowed AND ({$official}(EXISTS (SELECT 1 FROM market_access owner_access WHERE owner_access.client_id=p.client_id AND owner_access.community_enabled=1) AND (p.audience='community' OR (p.audience='restricted' AND (p.client_id=? OR EXISTS (SELECT 1 FROM market_recipients mr WHERE mr.publication_id=p.id AND mr.client_id=?))))))",[$client,$client]];
}
function marketRead(int $id,int $client,bool $community,array $user,bool $lock=false,bool $library=true):array {
    [$scope,$params]=marketVisibility($client,$community,false,$library);
    $row=Database::get("SELECT p.id,p.title,p.kind,p.author_label,p.audience,p.current_version,v.payload FROM market_publications p JOIN market_versions v ON v.publication_id=p.id AND v.version=p.current_version WHERE p.id=? AND $scope".($lock?' FOR UPDATE':''),[$id,...$params]);
    if(!$row)MarketContent::fail('Publicación no disponible.',404);
    MarketContent::requireType($user,$row['kind']);
    $graph=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);unset($row['payload']);
    foreach($graph['nodes'] as $node){
        MarketContent::requireType($user,$node['type']);
        foreach($node['lines'] as $line)if(empty($line['base']))MarketContent::requireType($user,'product');
    }
    if(empty($user['mod_suppliers']))foreach($graph['nodes'] as &$node)unset($node['supplier']);
    unset($node);
    return [$row,$graph];
}
function marketTxn(callable $work):mixed {
    Database::beginTransaction();
    try{$value=$work();Database::commit();return $value;}catch(Throwable $e){Database::rollback();throw $e;}
}
try {
    if($action==='preferences'){
        if($method==='GET')Response::success($preferences);
        if($method!=='POST')Response::error('Método no permitido.',405);
        if(!$canManagePreferences)MarketContent::fail('Solo el administrador del cliente puede cambiar la participación.',403);
        $body=getBody();
        if(!is_bool($body['community']??null)||!is_bool($body['library']??null))MarketContent::fail('Selecciona las opciones de participación y vuelve a guardar.');
        marketTxn(function()use($client,$body){
            MarketSettings::lockActiveClient($client);
            Database::run('INSERT INTO market_access (client_id,community_enabled,library_enabled) VALUES (?,?,?) ON DUPLICATE KEY UPDATE community_enabled=?,library_enabled=?',[$client,(int)$body['community'],(int)$body['library'],(int)$body['community'],(int)$body['library']]);
        });
        Response::success(array_replace($preferences,['community'=>$body['community'],'library'=>$body['library']]));
    }
    if($method==='GET'&&$action==='catalog'){
        $mine=($_GET['space']??'')==='mine';
        [$scope,$params]=marketVisibility($client,$community,$mine,$library);
        $types=array_values(array_filter(array_keys(MarketContent::TYPES),static fn($t)=>MarketContent::permitted($user,$t)));
        $type=(string)($_GET['type']??'');if($type!==''){MarketContent::requireType($user,$type);$types=[$type];}
        $space=(string)($_GET['space']??'official');
        if(!$mine){if($space==='official')$scope.=" AND p.audience='official'";elseif($space==='community'&&$community)$scope.=" AND p.audience<>'official'";else $scope.=' AND 1=0';}
        $q=trim((string)($_GET['q']??''));if(mb_strlen($q)>100)MarketContent::fail('Búsqueda demasiado larga.');
        $after=max(0,(int)($_GET['after']??0));
        $items=$types?Database::all('SELECT p.id,p.kind,p.title,p.author_label,p.audience,p.status,p.current_version,(p.client_id=?) AS owned FROM market_publications p WHERE '.$scope.' AND p.kind IN ('.implode(',',array_fill(0,count($types),'?')).') AND p.id>? AND p.title LIKE ? ORDER BY p.id LIMIT 51',[$client,...$params,...$types,$after,'%'.$q.'%']):[];
        $more=count($items)>50;if($more)array_pop($items);
        Response::success(['items'=>$items,'next'=>$more?(int)end($items)['id']:null,'community'=>$community,'library'=>$library,'admin'=>true,'canManagePreferences'=>$canManagePreferences,'canWithdraw'=>$canManagePreferences,'editor'=>$editor,'types'=>array_values(array_filter(array_keys(MarketContent::TYPES),static fn($t)=>MarketContent::permitted($user,$t)))]);
    }
    if($method==='GET'&&$action==='official-managed'){
        if(!$editor)MarketContent::fail('Sin permisos.',403);
        $rows=Database::all("SELECT id,kind,title,author_label,audience,status,current_version,1 AS owned FROM market_publications WHERE audience='official' AND client_id=? ORDER BY id DESC LIMIT 100",[$client]);
        Response::success(['items'=>array_values(array_filter($rows,static fn($p)=>MarketContent::permitted($user,$p['kind'])))]);
    }
    if($method==='GET'&&$action==='preview'){
        [$item,$graph]=marketRead(MarketContent::id($_GET['id']??null),$client,$community,$user,false,$library);
        Response::success(['item'=>$item,'graph'=>$graph]);
    }
    if($method==='GET'&&$action==='recipients'){
        if(!$community)MarketContent::fail('Activa Comunidad desde Mi Perfil para elegir destinatarios.',403);
        $q=trim((string)($_GET['q']??''));if(mb_strlen($q)>100)MarketContent::fail('Búsqueda demasiado larga.');
        $offset=min(1000000,max(0,(int)($_GET['offset']??0)));
        $label="COALESCE(NULLIF(TRIM(c.nombre_comercial),''),NULLIF(TRIM(c.company_name),''))";
        $items=Database::all("SELECT c.id,$label AS name FROM market_access a JOIN clients c ON c.id=a.client_id
            WHERE a.community_enabled=1 AND a.superadmin_blocked=0 AND c.is_active=1 AND c.id<>? AND $label LIKE ?
            AND (SELECT l.status FROM licenses l WHERE l.client_id=c.id AND l.status NOT IN ('cancelled','expired') ORDER BY l.created_at DESC,l.id DESC LIMIT 1)='active'
            ORDER BY name,c.id LIMIT 51 OFFSET $offset",[$client,'%'.$q.'%']);
        $more=count($items)>50;if($more)array_pop($items);
        Response::success(['items'=>$items,'next'=>$more?$offset+50:null]);
    }
    if($method==='GET'&&$action==='sources'){
        if(!$editor&&!$community)MarketContent::fail('Sin permisos.',403);
        $kind=(string)($_GET['type']??'');MarketContent::requireType($user,$kind);$table=MarketContent::type($kind)[0];
        $q=trim((string)($_GET['q']??''));if(mb_strlen($q)>100)MarketContent::fail('Búsqueda demasiado larga.');
        Response::success(['items'=>Database::all("SELECT id,name FROM $table WHERE client_id=? AND is_active=1 AND name LIKE ? ORDER BY name,id LIMIT 50",[$client,'%'.$q.'%'])]);
    }
    if($method==='GET'&&$action==='local'){
        $kind=(string)($_GET['type']??'');if(!in_array($kind,['product','supplier','base'],true))MarketContent::fail('Tipo no autorizado.');
        MarketContent::requireType($user,$kind);$table=MarketContent::type($kind)[0];
        $q=trim((string)($_GET['q']??''));if(mb_strlen($q)>100)MarketContent::fail('Búsqueda demasiado larga.');
        Response::success(['items'=>Database::all("SELECT id,name FROM $table WHERE client_id=? AND is_active=1 AND name LIKE ? ORDER BY name,id LIMIT 40",[$client,'%'.$q.'%'])]);
    }
    if($method==='GET'&&$action==='drafts'){
        [$scope,$params]=marketVisibility($client,$community,false,$library);
        $rows=Database::all("SELECT i.id,i.publication_id,i.version,i.request_key,p.title,p.kind,p.status AS publication_status FROM market_imports i LEFT JOIN market_publications p ON p.id=i.publication_id AND p.current_version=i.version AND ($scope) WHERE i.client_id=? AND i.status='draft' ORDER BY i.id DESC LIMIT 100",[...$params,$client]);
        foreach($rows as &$row) if($row['kind']!==null&&!MarketContent::permitted($user,$row['kind'])) {$row['kind']=$row['title']=$row['publication_status']=null;}
        unset($row);
        Response::success(['items'=>$rows]);
    }
    if($method!=='POST')Response::error('Método no permitido.',405);
    if((int)($_SERVER['CONTENT_LENGTH']??0)>262144)MarketContent::fail('La solicitud supera el tamaño permitido.',413);
    $body=getBody();
    if(in_array($action,['review','publish'],true)){
        $kind=(string)($body['type']??'');$source=MarketContent::id($body['source']??null);$audience=(string)($body['audience']??'');
        if(!in_array($audience,['official','community','restricted'],true)||($audience==='official'?!$editor:!$community))MarketContent::fail('No tienes permiso para publicar en ese espacio.',403);
        $result=marketTxn(function()use($body,$action,$user,$kind,$source,$audience,$client,$actor){
            MarketSettings::lockActiveClient($client);
            $graph=MarketContent::snapshot($user,$kind,$source);
            MarketContent::checkPublicText($graph);
            $fingerprint=MarketContent::fingerprint($graph);
            if($action==='review')return ['graph'=>$graph,'fingerprint'=>$fingerprint];
            if(($body['approved']??false)!==true||!hash_equals($fingerprint,(string)($body['fingerprint']??'')))MarketContent::fail('Revisa de nuevo la copia y confirma que no incluye datos privados.',409);
            $recipients=$body['recipients']??[];if(!is_array($recipients)||count($recipients)>100)MarketContent::fail('Destinatarios no válidos.');
            $recipients=$audience==='restricted'?array_values(array_unique(array_map([MarketContent::class,'id'],$recipients))):[];
            if($audience==='restricted'&&!$recipients)MarketContent::fail('Selecciona al menos un destinatario habilitado.');
            foreach($recipients as $r)if($r===$client||!Database::get('SELECT a.client_id FROM market_access a JOIN clients c ON c.id=a.client_id AND c.is_active=1 WHERE a.client_id=? AND a.community_enabled=1 AND a.superadmin_blocked=0 AND (SELECT l.status FROM licenses l WHERE l.client_id=c.id AND l.status NOT IN (\'cancelled\',\'expired\') ORDER BY l.created_at DESC,l.id DESC LIMIT 1)=\'active\'',[$r]))MarketContent::fail('Uno o más destinatarios no están habilitados.');
            $title=$graph['nodes'][$graph['root']]['fields']['name'];
            $label=$audience==='official'?"Cookin’Up":trim((string)($body['author']??''));
            MarketContent::checkPublicText($label);
            if($label===''||mb_strlen($label)>120)MarketContent::fail('Indica el nombre comercial público del autor.');
            $owner=$client;
            if(!empty($body['publication'])){
                $id=MarketContent::id($body['publication']);
                $p=Database::get('SELECT * FROM market_publications WHERE id=? FOR UPDATE',[$id]);
                if(!$p||(int)$p['client_id']!==$owner||$p['kind']!==$kind||($p['audience']==='official')!==($audience==='official'))MarketContent::fail('Publicación no disponible.',404);
                $version=(int)$p['current_version']+1;
                Database::run("UPDATE market_publications SET title=?,author_label=?,audience=?,status='published',current_version=? WHERE id=?",[$title,$label,$audience,$version,$id]);
                Database::run('DELETE FROM market_recipients WHERE publication_id=?',[$id]);
            }else{
                $version=1;$id=MarketContent::insert('market_publications',['client_id'=>$owner,'kind'=>$kind,'title'=>$title,'author_label'=>$label,'audience'=>$audience,'status'=>'published','current_version'=>$version]);
            }
            MarketContent::insert('market_versions',['publication_id'=>$id,'version'=>$version,'payload'=>MarketContent::encode($graph)]);
            foreach($recipients as $r)MarketContent::insert('market_recipients',['publication_id'=>$id,'client_id'=>$r]);
            marketAudit($owner,$actor,$id,$version,'publish');return ['id'=>$id,'version'=>$version];
        });
        Response::success($result);
    }
    if($action==='withdraw'){
        if (!$canManagePreferences) MarketContent::fail('Solo el administrador de la organización autora puede retirar la publicación.',403);
        marketTxn(function()use($body,$client,$actor,$user){
            MarketSettings::lockActiveClient($client);
            $id=MarketContent::id($body['id']??null);$p=Database::get('SELECT * FROM market_publications WHERE id=? FOR UPDATE',[$id]);
            if(!$p||(int)$p['client_id']!==$client)MarketContent::fail('Publicación no disponible.',404);
            MarketContent::requireType($user,$p['kind']);
            if($p['status']!=='withdrawn'){
                Database::run("UPDATE market_publications SET status='withdrawn' WHERE id=?",[$id]);marketAudit($client,$actor,$id,(int)$p['current_version'],'withdraw');
            }
        });Response::success();
    }
    if(in_array($action,['plan','import'],true)){
        $id=MarketContent::id($body['id']??null);$version=MarketContent::id($body['version']??null);
        $request=(string)($body['request']??'');$choices=$body['choices']??[];
        if(!preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/D',$request)||!is_array($choices)||count($choices)>1400)MarketContent::fail('Solicitud de importación no válida.');
        $response=marketTxn(function()use($body,$action,$client,$actor,$community,$library,$user,$id,$version,$request,$choices){
            MarketSettings::lockActiveClient($client);
            $old=Database::get('SELECT * FROM market_imports WHERE client_id=? AND request_key=? FOR UPDATE',[$client,$request]);
            if($old&&((int)$old['publication_id']!==$id||(int)$old['version']!==$version))MarketContent::fail('Esta solicitud corresponde a otra publicación o versión.',409);
            if(($old['status']??'')==='imported')return ['state'=>'imported','result'=>json_decode($old['result'],true,512,JSON_THROW_ON_ERROR)];
            [$p,$graph]=marketRead($id,$client,$community,$user,true,$library);
            if((int)$p['current_version']!==$version)MarketContent::fail('La publicación ha cambiado. Abre y revisa la nueva versión.',409);
            $effective=$choices?:($old?json_decode($old['resolution'],true,512,JSON_THROW_ON_ERROR):[]);
            $plan=MarketImport::plan($graph,$user,$effective,$action==='import');
            $exposed=['issues'=>$plan['issues'],'requests'=>$plan['requests']];
            if($action==='plan')return $exposed+['state'=>'review','choices'=>$effective];
            $draft=($body['saveDraft']??false)===true;
            if(!$draft&&array_filter($plan['issues'],static fn($i)=>$i['severity']==='blocking'))return $exposed+['state'=>'blocked'];
            // Retain each resolved local product, including automatic matches, in a valuation draft.
            if($draft)foreach($plan['requests'] as $key=>$requestItem)if(!array_key_exists($key,$effective)&&!empty($requestItem['selected']))$effective[$key]=$requestItem['selected'];
            if(!$draft&&($body['confirm']??false)!==true)MarketContent::fail('Confirma la creación de copias independientes.',409);
            $result=$draft?null:MarketImport::write($graph,$plan,$user);
            $saved=['status'=>$draft?'draft':'imported','resolution'=>MarketContent::encode($effective),'result'=>$result?MarketContent::encode($result):null];
            if($old)Database::run('UPDATE market_imports SET status=?,resolution=?,result=? WHERE id=? AND client_id=?',[...array_values($saved),(int)$old['id'],$client]);
            else MarketContent::insert('market_imports',$saved+['client_id'=>$client,'publication_id'=>$id,'version'=>$version,'author_label'=>$p['author_label'],'request_key'=>$request]);
            marketAudit($client,$actor,$id,$version,$draft?'draft':'import');
            return $exposed+['state'=>$draft?'draft':'imported','result'=>$result,'choices'=>$effective];
        });
        Response::success($response);
    }
    Response::notFound('Acción no disponible.');
}catch(DomainException $e){$code=(int)$e->getCode();Response::error($e->getMessage(),in_array($code,[400,403,404,409,413,422],true)?$code:422,$e->getMessage()===MarketSettings::BLOCK_MESSAGE?MarketSettings::BLOCK_CODE:'');}
catch(Throwable $e){error_log('[MARKET] '.get_class($e).': '.$e->getMessage());Response::error('No se pudo completar la operación. No se han aplicado cambios parciales.',500);}
