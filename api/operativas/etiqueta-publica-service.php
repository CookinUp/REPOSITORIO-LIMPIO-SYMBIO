<?php
function etiquetaPublicBaseUrl(): string {
    $host=strtolower((string)($_SERVER['HTTP_HOST']??''));$host=preg_replace('/:\d+$/','',$host);
    if(in_array($host,['dev.symbio.cookinup.es','symbio.cookinup.es'],true))return 'https://'.$host;
    return rtrim((string)FRONTEND_URL,'/');
}
function etiquetaPublicToken(): string {return bin2hex(random_bytes(32));}
function etiquetaPublicColumns(): array {
    static $columns=null;if($columns!==null)return $columns;$columns=[];
    try{foreach(Database::all("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='etiquetas_generadas'") as $row)$columns[(string)$row['COLUMN_NAME']]=true;}catch(Throwable $e){}
    return $columns;
}
function etiquetaPublicSnapshot(array $task,int $clientId,int $quantity,?string $expiry,array $allergens): array {
    $lot=trim((string)($task['lote']??''));if($lot==='')throw new RuntimeException('Lote requerido');$columns=etiquetaPublicColumns();if(!$columns)throw new RuntimeException('Tabla etiquetas_generadas no disponible');
    $hasToken=isset($columns['public_token']);$select=$hasToken?'id,public_token':'id';$existing=Database::get("SELECT $select FROM etiquetas_generadas WHERE lote=? AND client_id=? LIMIT 1",[$lot,$clientId]);$token=$hasToken?trim((string)($existing['public_token']??'')):'';if($hasToken&&$token==='')$token=etiquetaPublicToken();
    $logo=(string)($task['restaurant_logo']??'');if($logo!==''&&!str_starts_with($logo,'http'))$logo=etiquetaPublicBaseUrl().'/uploads/'.ltrim($logo,'/');
    $json=json_encode(array_values(array_map(fn($a)=>['name'=>(string)($a['name']??'')],$allergens)),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    $values=['lote'=>$lot,'public_token'=>$token,'public_active'=>1,'public_expires_at'=>null,'client_id'=>$clientId,'restaurant_id'=>$task['restaurant_id']??null,'tarea_id'=>$task['id']??null,'nombre'=>$task['nombre']??'','elaborado'=>$task['op_fecha']??null,'caduca'=>$expiry,'conservacion'=>$task['conservacion']??null,'zona_conservacion'=>$task['ubicacion']??null,'temperatura_objetivo'=>$task['temperatura_objetivo']??null,'chef_turno'=>trim((string)($task['chef_turno_nombre']??'')),'restaurant_name'=>$task['restaurant_name']??null,'restaurant_logo'=>$logo,'alergenos_json'=>$json,'cantidad'=>$quantity];
    $values=array_filter($values,fn($v,$key)=>isset($columns[$key]),ARRAY_FILTER_USE_BOTH);
    if($existing){$updates=$values;unset($updates['lote'],$updates['client_id']);$sets=[];$params=[];foreach($updates as $name=>$value){$sets[]="`$name`=?";$params[]=$value;}$params[]=$existing['id'];$params[]=$clientId;Database::run('UPDATE etiquetas_generadas SET '.implode(',',$sets).' WHERE id=? AND client_id=?',$params);}
    else{$names=array_keys($values);$params=array_values($values);Database::run('INSERT INTO etiquetas_generadas (`'.implode('`,`',$names).'`) VALUES ('.implode(',',array_fill(0,count($names),'?')).')',$params);}
    $verificationSelect=$hasToken?'id,lote,public_token,public_active':'id,lote';
    $verified=Database::get("SELECT $verificationSelect FROM etiquetas_generadas WHERE lote=? AND client_id=? LIMIT 1",[$lot,$clientId]);
    if(!$verified)throw new RuntimeException('La etiqueta pública no quedó registrada');
    if($hasToken){
        $verifiedToken=trim((string)($verified['public_token']??''));
        if($verifiedToken===''||!hash_equals($token,$verifiedToken)||(int)($verified['public_active']??0)!==1)throw new RuntimeException('El token público no quedó consolidado');
    }
    $url=$hasToken&&$token!==''?etiquetaPublicBaseUrl().'/api/etiqueta-publica?token='.rawurlencode($token):etiquetaPublicBaseUrl().'/api/etiqueta-publica?lote='.rawurlencode($lot);
    return ['token'=>$token,'url'=>$url,'mode'=>$hasToken?'token':'lote'];
}
