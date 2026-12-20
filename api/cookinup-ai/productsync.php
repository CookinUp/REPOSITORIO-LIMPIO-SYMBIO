<?php

declare(strict_types=1);
require_once __DIR__.'/../config/bootstrap.php';
require_once __DIR__.'/AiEntitlement.php';
require_once __DIR__.'/ProductSyncCostCascade.php';
require_once __DIR__.'/RecipeDocument.php';
require_once __DIR__.'/OpenAIService.php';
header('Cache-Control: no-store');
[$client,$actor,$user] = AiEntitlement::actor();
if (!AiEntitlement::get($client,$user) || !in_array($user['role'],['admin','management','chef_ejecutivo'],true)) Response::forbidden('ProductSync no está disponible para esta cuenta.');
Auth::requireModule($user,'products'); Auth::blockIfReadOnly($user);
$method=$_SERVER['REQUEST_METHOD']??'';
$catalog = static function() use ($client): array {
    return ['suppliers'=>Database::all('SELECT id,name FROM suppliers WHERE client_id=? AND is_active=1 ORDER BY name,id',[$client]),
        'products'=>Database::all('SELECT id,name,unit,supplier_id,purchase_cost,format_quantity,format_unit,vat_rate,waste_percent,updated_at FROM products WHERE client_id=? AND is_active=1 ORDER BY name,id',[$client])];
};
$sign = static fn(array $value): string => hash_hmac('sha256',json_encode([$client,$actor,$value],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),JWT_SECRET);
$clean = static function(mixed $value,int $limit,bool $required=false): ?string {
    if ($value===null || $value==='') { if(!$required)return null; throw new DomainException('Falta un dato obligatorio.',422); }
    if (!is_string($value) || mb_strlen(trim($value),'UTF-8')>$limit || ($required && trim($value)==='')) throw new DomainException('Revisa los campos de texto.',422);
    return trim($value) ?: null;
};
$number=static function(mixed $value,float $max,string $label,string $kind='number'): ?float {
    if($value===null || $value==='') return null;
    $fail=static function() use ($label): never {
        throw new DomainException($label.': revisa el importe. Usa un número no negativo con hasta cuatro decimales, sin unidades ni moneda distinta de EUR.',422);
    };
    if(!is_string($value) && !is_int($value) && !is_float($value)) $fail();
    $v=trim(str_replace(["\u{00A0}","\u{202F}"],' ',(string)$value));
    if($v==='') return null;
    if($kind==='eur') {
        $v=preg_replace('/^(?:€|EUR)\s*|\s*(?:€|EUR)$/iu','',$v);
    } elseif($kind==='percent') {
        $v=preg_replace('/\s*%$/u','',$v);
    }
    if(preg_match('/\A\d{1,3}(?:\.\d{3})+,\d{1,4}\z/',$v)) $v=str_replace(['.',','],['','.'],$v);
    elseif(preg_match('/\A\d{1,3}(?:,\d{3})+\.\d{1,4}\z/',$v)) $v=str_replace(',','',$v);
    elseif(preg_match('/\A\d{1,3}(?: \d{3})+(?:[,.]\d{1,4})?\z/',$v)) $v=str_replace([' ', ','],['','.'],$v);
    elseif(preg_match('/\A\d+[,.]\d{1,4}\z/',$v)) $v=str_replace(',','.',$v);
    if(!preg_match('/\A\d{1,7}(?:\.\d{1,4})?\z/',$v) || (float)$v>$max) $fail();
    return (float)$v;
};
$log=static function(string $action,string $entity,int $id,array $details) use ($client,$actor):void {
    Database::run('INSERT INTO activity_log (user_id,client_id,action,entity_type,entity_id,details) VALUES (?,?,?,?,?,?)',[$actor,$client,$action,$entity,$id,json_encode($details,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
};
if($method==='GET') {
    $data=$catalog();
    foreach($data['products'] as &$p) $p['version']=$sign($p);
    unset($p);
    $data['can_create_supplier']=!empty($user['mod_suppliers']);
    Response::success($data);
}
if($method!=='POST') Response::error('Método no permitido.',405);
$action=$_GET['action']??'';
$conflict=null; $issues=[];
try {
    if($action==='preview') {
        if(($_POST['consent']??'')!=='1')throw new DomainException('Confirma el tratamiento externo del documento.',422);
        $upload=$_FILES['document']??null;
        $id=AiEntitlement::uuid($_POST['request_id']??null);
        $path=$upload['tmp_name']??'';
        if (($upload['error']??null)===UPLOAD_ERR_INI_SIZE) throw new DomainException('El archivo supera el tamaño permitido.',413);
        if (($upload['error']??null)!==UPLOAD_ERR_OK || !is_uploaded_file($path)) throw new DomainException('No se recibió un archivo válido.',422);
        $size=filesize($path);
        $csv=strtolower(pathinfo($upload['name']??'',PATHINFO_EXTENSION))==='csv';
        if (!$size || $size > ($csv ? RecipeDocument::MAX_TEXT : RecipeDocument::MAX_BYTES)) throw new DomainException('El documento está vacío o supera el tamaño permitido.',413);
        $fileHash=hash_file('sha256',$path);
        if ($fileHash===false) throw new DomainException('No se pudo leer el documento.',422);
        $hash=hash('sha256','productsync:'.$fileHash);
        AiEntitlement::reserve($client,$actor,$id,'single',$hash);
        $ok=false;
        try {
            $text=$csv ? RecipeDocument::text(null,preg_replace('/^\xEF\xBB\xBF/','',file_get_contents($path))) : RecipeDocument::text($upload,'');
            $document=OpenAIService::normalizeProducts($text,$client,$actor);
            if(count($document->products)>100)throw new DomainException('Divide el documento en bloques de hasta 100 productos.',422);
            $ok=true;
        } finally { AiEntitlement::close($client,$id,$hash,$ok); }
        Response::success(['document'=>$document]);
    }
    $validateOnly=$action==='validate';
    if(!$validateOnly && $action!=='confirm')throw new DomainException('Acción inválida.',422);
    $raw=file_get_contents('php://input',false,null,0,100001);
    if(!is_string($raw)||strlen($raw)>100000)throw new DomainException('Solicitud demasiado grande.',413);
    $body=json_decode($raw,true);
    $operation=AiEntitlement::uuid($body['operation']??null);
    $lines=$body['products']??null;
    if(!is_array($lines)||!array_is_list($lines)||!$lines||count($lines)>100)throw new DomainException('Selecciona productos para guardar.',422);
    $fingerprint=hash('sha256',$raw);
    if($validateOnly) {
        // No ejecutar una simulación con escrituras sobre tablas sin rollback.
        $tables=['clients','suppliers','products','activity_log','base_recipe_ingredients','base_recipes','ficha_ingredients','fichas_tecnicas','ficha_base_recipes'];
        $checked=Database::all('SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('.implode(',',array_fill(0,count($tables),'?')).')',$tables);
        if(count($checked)!==count($tables) || array_filter($checked,static fn(array $row): bool => strcasecmp((string)$row['ENGINE'],'InnoDB')!==0)) throw new DomainException('La validación no está disponible: el administrador debe comprobar las tablas transaccionales de ProductSync. No se guardó el lote.',503);
        // Un trigger puede escribir en tablas no transaccionales o tener efectos externos.
        $triggers=Database::get('SELECT COUNT(*) AS total FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE IN ('.implode(',',array_fill(0,count($tables),'?')).')',$tables);
        if((int)($triggers['total']??0)>0) throw new DomainException('La validación no está disponible: el administrador debe revisar los disparadores de las tablas de ProductSync. No se guardó el lote.',503);
    }
    Database::beginTransaction();
    try {
        if(!Database::get('SELECT id FROM clients WHERE id=? AND is_active=1 FOR UPDATE',[$client]))throw new DomainException('Cuenta no disponible.',403);
        $prior=$validateOnly ? null : Database::get("SELECT details FROM activity_log WHERE client_id=? AND user_id=? AND action='productsync_confirm' AND JSON_UNQUOTE(JSON_EXTRACT(details,'$.operation'))=? LIMIT 1",[$client,$actor,$operation]);
        if($prior) {
            $previous=json_decode($prior['details'],true);
            if(!hash_equals($previous['hash'],$fingerprint))throw new DomainException('Esta confirmación ya se usó con otros datos.',409);
            Database::commit(); Response::success(['saved'=>$previous['saved'],'cascade'=>$previous['cascade']??null,'replayed'=>true]);
        }
        $supplier=filter_var($body['supplier_id']??0,FILTER_VALIDATE_INT);
        if($supplier===false || $supplier<0)throw new DomainException('Proveedor inválido.',422);
        if($supplier && !Database::get('SELECT id FROM suppliers WHERE id=? AND client_id=? AND is_active=1 FOR UPDATE',[$supplier,$client]))throw new DomainException('El proveedor seleccionado ya no está disponible. Actualiza el catálogo y elige otro proveedor.',422);
        if(!empty($body['new_supplier'])) {
            if(empty($user['mod_suppliers']) || $supplier)throw new DomainException('No puedes crear este proveedor.',403);
            $s=$body['new_supplier'];
            if(!is_array($s))throw new DomainException('Proveedor inválido.',422);
            $name=$clean($s['name']??null,150,true);
            if(Database::get('SELECT id FROM suppliers WHERE client_id=? AND name=? AND is_active=1 LIMIT 1',[$client,$name]))throw new DomainException('Ya existe un proveedor con ese nombre. Selecciónalo.',409);
            $email=$clean($s['email']??null,150);
            if($email && !filter_var($email,FILTER_VALIDATE_EMAIL))throw new DomainException('Correo del proveedor no válido.',422);
            Database::run('INSERT INTO suppliers (client_id,name,email,phone,address,created_by) VALUES (?,?,?,?,?,?)',[$client,$name,$email,$clean($s['phone']??null,40),$clean($s['address']??null,255),$user['email']]);
            $supplier=(int)Database::lastInsertId(); $log('productsync_supplier','supplier',$supplier,['operation'=>$operation]);
        }
        $saved=[]; $seen=[]; $rates=[]; $origins=[];
        foreach($lines as $index=>$line) {
            $name=null; $conflict=null;
            Database::run('SAVEPOINT productsync_row');
            try {
            if(!is_array($line) || !in_array($line['action']??'', ['create','update'],true))throw new DomainException('Decisión por producto no válida.',422);
            try { $name=$clean($line['name']??null,255,true); }
            catch(DomainException $e) { throw new DomainException('Escribe un nombre de producto de entre 1 y 255 caracteres, o marca la fila como Omitir.',422,$e); }
            $label='Producto «'.$name.'» (selección '.($index+1).')';
            $price=$number($line['price']??null,999999.9999,$label.' · Precio de compra','eur');
            $vat=$number($line['vat']??null,100,$label.' · IVA','percent');
            $discount=$number($line['discount']??null,100,$label.' · Descuento','percent');
            $quantity=$number($line['quantity']??null,999999.9999,$label.' · Cantidad');
            $format=$number($line['format_quantity']??null,999999.9999,$label.' · Cantidad por formato');
            if($format===0.0 || $quantity===0.0)throw new DomainException('La cantidad y el formato deben ser positivos.',422);
            $unit=$clean($line['unit']??null,20); $formatUnit=$clean($line['format_unit']??null,20);
            $ref=$clean($line['reference']??null,160);
            if($line['action']==='create') {
                if(Database::get('SELECT id FROM products WHERE client_id=? AND is_active=1 AND name=? LIMIT 1',[$client,$name])) {
                    $conflict=['index'=>$index,'name'=>$name];
                    throw new DomainException('Ya existe un producto con el nombre «'.$name.'». Selecciona Actualizar existente o cambia el nombre.',409);
                }
                Database::run('INSERT INTO products (client_id,name,supplier_id,unit,format_quantity,format_unit,conservation_code,created_by) VALUES (?,?,?,?,?,?,?,?)',[$client,$name,$supplier?:null,$unit,$format,$formatUnit,'NESP',$user['email']]);
                $id=(int)Database::lastInsertId(); $previous=null;
            } else {
                $id=filter_var($line['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                $p=$id?Database::get('SELECT id,name,unit,supplier_id,purchase_cost,format_quantity,format_unit,vat_rate,waste_percent,updated_at FROM products WHERE id=? AND client_id=? AND is_active=1 FOR UPDATE',[$id,$client]):null;
                if(!$id)throw new DomainException('Selecciona un producto existente como destino o cambia la decisión a Crear u Omitir.',422);
                if(!$p || isset($seen[$id]) || !is_string($line['version']??null) || !hash_equals($sign($p),$line['version']))throw new DomainException(isset($seen[$id]) ? 'Este producto ya está seleccionado en otra fila. Elige otro destino u omite una de las filas.' : 'El producto ya no está disponible o cambió. Actualiza el catálogo, comprueba el precio actual y vuelve a seleccionar el destino.',409);
                if(Database::get('SELECT id FROM products WHERE client_id=? AND is_active=1 AND name=? AND id<>? LIMIT 1',[$client,$name,$id])) {
                    $conflict=['index'=>$index,'name'=>$name];
                    throw new DomainException('Otro producto ya utiliza el nombre «'.$name.'». Revisa el destino o cambia el nombre.',409);
                }
                $previous=$p['purchase_cost'];
                // No replace purchasing units or master prices on existing products: these drive dependent recipes.
                Database::run('UPDATE products SET name=?,updated_at=NOW() WHERE id=? AND client_id=?',[$name,$id,$client]);
            }
            $master=null;
            if (($line['apply_master_price']??false)===true) {
                $basis=$line['price_basis']??null;
                $masterVat=$vat??($line['action']==='update' && $p['vat_rate']!==null ? (float)$p['vat_rate'] : null);
                $size=$format??($line['action']==='update' ? (float)($p['format_quantity']??0) : 0.0);
                $effectiveUnit=$formatUnit??($line['action']==='update' ? ($p['format_unit']?:$p['unit']) : $unit);
                $waste=$line['action']==='create' ? 0.0 : (float)($p['waste_percent']??0);
                if ($price===null || !in_array($basis,['net_format','gross_format'],true) || $masterVat===null || $masterVat<0 || $masterVat>100 || $size<=0 || !$effectiveUnit || $waste<0 || $waste>=100) throw new DomainException('Para cambiar el precio maestro, indica un precio por formato (no el total de línea), un IVA válido y un formato de compra con cantidad positiva y unidad. Si la merma del catálogo no es válida, corrígela en Productos o desmarca el cambio de precio.',422);
                if ($basis==='gross_format' && $vat===null) throw new DomainException('Para un precio con IVA, indica el IVA del documento antes de aplicar el cambio.',422);
                $discountBasis=$line['discount_basis']??null;
                if (($discount??0)>0 && !in_array($discountBasis,['before_discount','after_discount'],true)) throw new DomainException('Indica si el precio ya incluye el descuento.',422);
                $netPurchase=$basis==='gross_format' ? $price/(1+$masterVat/100) : $price;
                $master=round($netPurchase * ($discountBasis==='before_discount' ? 1-($discount??0)/100 : 1),4);
                $unitCost=round($master/$size,4); $realCost=round($master/($size*(1-$waste/100)),4); $withVat=round($master*(1+$masterVat/100),4);
                if(max($unitCost,$realCost,$withVat)>999999.9999)throw new DomainException('El coste calculado supera el límite del catálogo.',422);
                Database::run('UPDATE products SET purchase_cost=?,unit_cost=?,real_unit_cost=?,vat_rate=?,price_with_vat=?,format_quantity=?,format_unit=?,updated_at=NOW() WHERE id=? AND client_id=?',[$master,$unitCost,$realCost,$masterVat,$withVat,$size,$effectiveUnit,$id,$client]);
                $rates[$id]=['cost'=>$realCost,'unit'=>$effectiveUnit];
                $origins[$id]=['index'=>$index,'name'=>$name];
            }
            $seen[$id]=true; $saved[]=$id;
            $log('productsync_product','product',$id,['operation'=>$operation,'decision'=>$line['action'],'supplier_id'=>$supplier?:null,'reference'=>$ref,'quantity'=>$quantity,'document_unit'=>$unit,'document_format'=>$format,'document_format_unit'=>$formatUnit,'document_price'=>$price,'document_price_basis'=>$line['price_basis']??null,'discount_pct'=>$discount,'discount_basis'=>$line['discount_basis']??null,'document_vat'=>$vat,'previous_master_price'=>$previous,'new_master_price'=>$master, 'master_price_changed'=>$master!==null]);
            } catch (DomainException $e) {
                if (!in_array($e->getCode(),[409,422],true)) throw $e;
                Database::run('ROLLBACK TO SAVEPOINT productsync_row');
                $issues[]=['index'=>$index,'name'=>$name,'message'=>$e->getMessage()];
            }
            Database::run('RELEASE SAVEPOINT productsync_row');
        }
        $combinedError=null;
        if (!$issues) {
            Database::run('SAVEPOINT productsync_combined');
            try { $cascade=ProductSyncCostCascade::update($client,$rates); }
            catch (DomainException $e) {
                if (!in_array($e->getCode(),[409,422],true)) throw $e;
                Database::run('ROLLBACK TO SAVEPOINT productsync_combined');
                $combinedError=$e->getMessage();
            }
            Database::run('RELEASE SAVEPOINT productsync_combined');
        }
        if ($issues || $combinedError!==null) {
            $cascadeIssues=0;
            foreach($rates as $productId=>$rate) {
                Database::run('SAVEPOINT productsync_check');
                try { ProductSyncCostCascade::update($client,[$productId=>$rate]); }
                catch (DomainException $e) {
                    if (!in_array($e->getCode(),[409,422],true)) throw $e;
                    $issues[]=$origins[$productId]+['message'=>$e->getMessage()];
                    ++$cascadeIssues;
                }
                Database::run('ROLLBACK TO SAVEPOINT productsync_check');
                Database::run('RELEASE SAVEPOINT productsync_check');
            }
            if ($combinedError!==null && !$cascadeIssues) $issues[]=['index'=>null,'name'=>null,'message'=>'El lote no se puede recalcular en conjunto: '.$combinedError.' Corrige el escandallo indicado o desmarca los cambios de precio implicados.'];
            throw new DomainException('Corrige los problemas indicados. No se guardó el lote.',422);
        }
        if($validateOnly){
            Database::rollback();
            Response::success(['validated'=>true,'warnings'=>$cascade['warnings']??[]]);
        }
        $log('productsync_confirm','product',0,['operation'=>$operation,'hash'=>$fingerprint,'saved'=>$saved,'cascade'=>$cascade]);
        Database::commit(); Response::success(['saved'=>$saved,'cascade'=>$cascade]);
    } catch(Throwable $e){Database::rollback();throw $e;}
} catch(Throwable $e) {
    $code=(int)$e->getCode();
    if(!in_array($code,[403,409,413,415,422,429,502,503,504],true))$code=500;
    if($issues && in_array($code,[409,422],true)) Response::json(['success'=>false,'error'=>'No se guardó el lote. Corrige las incidencias que aparecen abajo y vuelve a validar.','issues'=>$issues],$code);
    if($code===409 && $conflict!==null) Response::json(['success'=>false,'error'=>$e->getMessage(),'code'=>'PRODUCT_NAME_CONFLICT','conflict'=>$conflict],409);
    Response::error($code===500?($action==='validate'?'No se pudo validar el lote. No se ha enviado a guardar. Reintenta la validación o avisa al administrador.':'No se pudo completar ProductSync. No reintentes con otro identificador si no conoces el resultado.'):$e->getMessage(),$code);
}
