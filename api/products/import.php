<?php
require_once __DIR__.'/../config/bootstrap.php';

if($_SERVER['REQUEST_METHOD']!=='POST')Response::error('Metodo no permitido',405);
$user=Auth::requireAdmin();
Auth::requireActiveLicense($user);
Auth::requireModule($user,'products');
Auth::blockIfReadOnly();
if(function_exists('set_time_limit'))@set_time_limit(900);

$clientId=(int)($user['clientId']??$user['client_id']??0);
if(!$clientId)Response::error('Error: cliente no identificado',400);
if(!isset($_FILES['file']))Response::error('No se recibio ningun archivo',400);
$file=$_FILES['file'];
if($file['error']!==UPLOAD_ERR_OK)Response::error('Error al subir el archivo',400);
$handle=fopen($file['tmp_name'],'r');
if(!$handle)Response::error('No se pudo leer el archivo',500);

final class ProductImportValidationException extends RuntimeException {}

function importNumber(array $row,array $headerMap,string $field): ?float {
    if(!isset($headerMap[$field])||!array_key_exists($headerMap[$field],$row))return null;
    $value=trim((string)$row[$headerMap[$field]]);
    if($value==='')return null;
    $value=str_replace([' ',"\xC2\xA0"],'',$value);
    if(str_contains($value,',')&&!str_contains($value,'.'))$value=str_replace(',','.',$value);
    if(!is_numeric($value))throw new ProductImportValidationException("valor numérico no válido en $field");
    return (float)$value;
}

function importString(array $row,array $headerMap,string $field): ?string {
    if(!isset($headerMap[$field])||!array_key_exists($headerMap[$field],$row))return null;
    return sanitize($row[$headerMap[$field]]);
}

function importBoolean(array $row,array $headerMap,string $field): ?int {
    if(!isset($headerMap[$field])||!array_key_exists($headerMap[$field],$row))return null;
    $value=mb_strtolower(trim((string)$row[$headerMap[$field]]),'UTF-8');
    if($value==='')return null;
    if(in_array($value,['1','si','sí','yes','true','✓'],true))return 1;
    if(in_array($value,['0','no','false'],true))return 0;
    throw new ProductImportValidationException("valor lógico no válido en $field");
}

function valuesDiffer($current,$incoming): bool {
    if($current===null||$incoming===null)return $current!==$incoming;
    if(is_float($incoming)||is_int($incoming))return abs((float)$current-(float)$incoming)>0.000001;
    return (string)$current!==(string)$incoming;
}

function recalculateTenantCosts(int $clientId): array {
    $productCount=0;$recipeCount=0;$fichaCount=0;

    $products=Database::all('SELECT id,purchase_cost,format_quantity,waste_percent,vat_rate FROM products WHERE client_id=? AND is_active=1',[$clientId]);
    foreach($products as $product){
        $purchaseCost=$product['purchase_cost']!==null?(float)$product['purchase_cost']:null;
        $formatQuantity=$product['format_quantity']!==null?(float)$product['format_quantity']:null;
        $wastePercent=$product['waste_percent']!==null?(float)$product['waste_percent']:0.0;
        $vatRate=$product['vat_rate']!==null?(float)$product['vat_rate']:0.0;
        if($purchaseCost===null||$formatQuantity===null||$formatQuantity<=0||$wastePercent<0||$wastePercent>=100)continue;
        $unitCost=round($purchaseCost/$formatQuantity,4);
        $realUnitCost=round($purchaseCost/($formatQuantity*(1-$wastePercent/100)),4);
        $priceWithVat=round($purchaseCost*(1+$vatRate/100),4);
        Database::run('UPDATE products SET unit_cost=?,real_unit_cost=?,price_with_vat=?,updated_at=NOW() WHERE id=? AND client_id=?',[$unitCost,$realUnitCost,$priceWithVat,(int)$product['id'],$clientId]);
        $productCount++;
    }

    $recipes=Database::all('SELECT id FROM base_recipes WHERE client_id=? AND is_active=1 ORDER BY id',[$clientId]);
    $recipePasses=max(1,min(10,count($recipes)));
    for($pass=0;$pass<$recipePasses;$pass++){
        foreach($recipes as $recipeRow){
            $recipeId=(int)$recipeRow['id'];
            $recipe=Database::get('SELECT id,portions,net_quantity,waste_percent,weighted_waste FROM base_recipes WHERE id=? AND client_id=? AND is_active=1',[$recipeId,$clientId]);
            if(!$recipe)continue;
            $ingredients=Database::all("SELECT bri.id,bri.quantity,bri.waste_percent,bri.product_id,bri.sub_recipe_id,COALESCE(p.real_unit_cost,br.net_cost_per_unit,bri.unit_price,0) unit_cost,CASE WHEN p.family_id IN (38,39,40,41) THEN 1 ELSE 0 END is_nonfood FROM base_recipe_ingredients bri LEFT JOIN products p ON bri.product_id=p.id AND (p.client_id=? OR p.client_id IS NULL) LEFT JOIN base_recipes br ON bri.sub_recipe_id=br.id AND br.client_id=? WHERE bri.base_recipe_id=? ORDER BY bri.sort_order",[$clientId,$clientId,$recipeId]);
            $totalCost=0.0;$totalNetQty=0.0;
            foreach($ingredients as $ingredient){
                $qty=(float)($ingredient['quantity']??0);$waste=(float)($ingredient['waste_percent']??0);$unitCost=(float)($ingredient['unit_cost']??0);
                $grossQty=$waste>0&&$waste<100?$qty/(1-$waste/100):$qty;
                $lineCost=round($grossQty*$unitCost,4);$totalCost+=$lineCost;
                if(empty($ingredient['is_nonfood']))$totalNetQty+=$qty*(1-max(0,min(99.9999,$waste))/100);
                Database::run('UPDATE base_recipe_ingredients SET unit_price=?,cost=? WHERE id=?',[$unitCost,$lineCost,(int)$ingredient['id']]);
            }
            $recipeWaste=(float)($recipe['waste_percent']??$recipe['weighted_waste']??0);
            $finalNetQty=$recipeWaste>0&&$recipeWaste<100?$totalNetQty*(1-$recipeWaste/100):$totalNetQty;
            $costPerUnit=$finalNetQty>0?round($totalCost/$finalNetQty,4):0;
            $portions=max(1,(int)($recipe['portions']??1));
            Database::run('UPDATE base_recipes SET total_cost=?,cost_per_portion=?,net_cost_per_unit=?,net_quantity=?,weighted_waste=?,waste_percent=?,updated_at=NOW() WHERE id=? AND client_id=?',[$totalCost,round($totalCost/$portions,4),$costPerUnit,round($finalNetQty,4),$recipeWaste,$recipeWaste,$recipeId,$clientId]);
            if($pass===$recipePasses-1)$recipeCount++;
        }
    }

    $fichas=Database::all('SELECT id,portions,ratio_cost_income,vat_rate FROM fichas_tecnicas WHERE client_id=? AND is_active=1 ORDER BY id',[$clientId]);
    foreach($fichas as $ficha){
        $fichaId=(int)$ficha['id'];
        $ingredients=Database::all("SELECT fi.id,fi.quantity,fi.waste_percent,fi.product_id,COALESCE(p.real_unit_cost,br.net_cost_per_unit,fi.unit_cost,0) unit_cost,CASE WHEN p.family_id IN (38,39,40,41) THEN 1 ELSE 0 END is_nonfood FROM ficha_ingredients fi LEFT JOIN products p ON fi.product_id=p.id AND (p.client_id=? OR p.client_id IS NULL) LEFT JOIN base_recipes br ON fi.sub_recipe_id=br.id AND br.client_id=? WHERE fi.ficha_id=? ORDER BY fi.sort_order",[$clientId,$clientId,$fichaId]);
        $totalCost=0.0;
        foreach($ingredients as $ingredient){
            $qty=(float)($ingredient['quantity']??0);$waste=(float)($ingredient['waste_percent']??0);$unitCost=(float)($ingredient['unit_cost']??0);
            $grossQty=$waste>0&&$waste<100?$qty/(1-$waste/100):$qty;
            $lineCost=round($grossQty*$unitCost,4);$totalCost+=$lineCost;
            Database::run('UPDATE ficha_ingredients SET unit_cost=?,line_cost=? WHERE id=?',[$unitCost,$lineCost,(int)$ingredient['id']]);
        }
        $portions=max(1,(int)($ficha['portions']??1));$costPerPortion=round($totalCost/$portions,4);
        $ratio=(float)($ficha['ratio_cost_income']??25);$pvp=$ratio>0?round($costPerPortion/($ratio/100),2):0;
        $vatRate=(float)($ficha['vat_rate']??10);$pvpWithVat=round($pvp*(1+$vatRate/100),2);
        $grossMargin=$pvp>0?round((($pvp-$costPerPortion)/$pvp)*100,2):0;
        Database::run('UPDATE fichas_tecnicas SET total_cost=?,cost_per_portion=?,pvp=?,pvp_with_vat=?,gross_margin=?,updated_at=NOW() WHERE id=? AND client_id=?',[$totalCost,$costPerPortion,$pvp,$pvpWithVat,$grossMargin,$fichaId,$clientId]);
        $fichaCount++;
    }

    return ['products'=>$productCount,'baseRecipes'=>$recipeCount,'fichas'=>$fichaCount];
}

$created=0;$updated=0;$unchanged=0;$errors=[];$warnings=[];$warningCount=0;$lineNum=0;
$firstLine=fgets($handle);rewind($handle);$sep=strpos($firstLine,';')!==false?';':',';
$header=fgetcsv($handle,0,$sep);$lineNum++;
if($header===false){fclose($handle);Response::error('El archivo CSV está vacío',400);}
$headerMap=[];
$colNames=[
    'name'=>['nombre','name','producto'],'family'=>['familia','family'],'supplier'=>['proveedor','supplier'],
    'unit'=>['unidad','unit'],'format_quantity'=>['formato cantidad','format_quantity','formato_cantidad'],
    'format_unit'=>['formato unidad','format_unit','formato_unidad'],'conservation_code'=>['conservacion','conservación','conservation_code'],
    'purchase_cost'=>['coste compra','purchase_cost','coste_compra'],'waste_percent'=>['merma','merma %','waste_percent'],
    'unit_cost'=>['coste unitario','unit_cost'],'net_weight'=>['peso neto','net_weight'],'real_unit_cost'=>['coste real','real_unit_cost'],
    'vat_rate'=>['iva','iva %','vat_rate'],'is_vegan'=>['vegano','is_vegan'],'notes'=>['notas','notes']
];
foreach($header as $i=>$h){
    $normalizedHeader=preg_replace('/^\xEF\xBB\xBF/','',(string)$h);
    $hLower=mb_strtolower(trim($normalizedHeader),'UTF-8');
    foreach($colNames as $field=>$aliases)if(in_array($hLower,$aliases,true)){$headerMap[$field]=$i;break;}
}
if(!isset($headerMap['name'])){fclose($handle);Response::error('El archivo debe tener una columna "Nombre" o "name"',400);}

$families=[];
foreach(Database::all('SELECT id,name FROM product_families WHERE is_active=1') as $family)$families[mb_strtolower(trim($family['name']),'UTF-8')]=(int)$family['id'];
$suppliers=[];
foreach(Database::all('SELECT id,name,client_id FROM suppliers WHERE (client_id IS NULL OR client_id=?) AND is_active=1 ORDER BY client_id IS NULL DESC',[$clientId]) as $supplier)$suppliers[mb_strtolower(trim($supplier['name']),'UTF-8')]=(int)$supplier['id'];

while(($row=fgetcsv($handle,0,$sep))!==false){
    $lineNum++;
    if(empty(array_filter($row,fn($value)=>trim((string)$value)!=='')))continue;
    $name=sanitize($row[$headerMap['name']]??'');
    if(!$name){
        $rowText=mb_strtolower(implode(' ',array_map(fn($value)=>trim((string)$value),$row)),'UTF-8');
        if(str_contains($rowText,'conservaciones válidas'))continue;
        $errors[]="Línea $lineNum: nombre vacío, omitida";continue;
    }

    $lockKey='symbio_pi_'.$clientId.'_'.substr(hash('sha256',mb_strtolower(trim($name),'UTF-8')),0,40);
    $lockAcquired=false;
    try{
        $lockRow=Database::get('SELECT GET_LOCK(?,10) AS acquired',[$lockKey]);
        $lockAcquired=(int)($lockRow['acquired']??0)===1;
        if(!$lockAcquired)throw new ProductImportValidationException("no se pudo bloquear el nombre '$name' para evitar duplicados");
        $familyId=null;
        if(($familyName=importString($row,$headerMap,'family'))!==null){
            $familyKey=mb_strtolower(trim($familyName),'UTF-8');
            if(array_key_exists($familyKey,$families))$familyId=$families[$familyKey];
            else{$warningCount++;if(count($warnings)<100)$warnings[]="Línea $lineNum: familia '$familyName' no encontrada; se conserva la actual o se deja sin familia";}
        }
        $supplierId=null;
        if(($supplierName=importString($row,$headerMap,'supplier'))!==null){
            $supplierKey=mb_strtolower(trim($supplierName),'UTF-8');
            if(array_key_exists($supplierKey,$suppliers))$supplierId=$suppliers[$supplierKey];
            else{$warningCount++;if(count($warnings)<100)$warnings[]="Línea $lineNum: proveedor '$supplierName' no encontrado; se conserva el actual o se deja sin proveedor";}
        }
        $incoming=[
            'family_id'=>$familyId,'supplier_id'=>$supplierId,'conservation_code'=>importString($row,$headerMap,'conservation_code'),
            'unit'=>importString($row,$headerMap,'unit'),'format_quantity'=>importNumber($row,$headerMap,'format_quantity'),
            'format_unit'=>importString($row,$headerMap,'format_unit'),'purchase_cost'=>importNumber($row,$headerMap,'purchase_cost'),
            'waste_percent'=>importNumber($row,$headerMap,'waste_percent'),'unit_cost'=>importNumber($row,$headerMap,'unit_cost'),
            'net_weight'=>importNumber($row,$headerMap,'net_weight'),'real_unit_cost'=>importNumber($row,$headerMap,'real_unit_cost'),
            'vat_rate'=>importNumber($row,$headerMap,'vat_rate'),'is_vegan'=>importBoolean($row,$headerMap,'is_vegan'),
            'notes'=>importString($row,$headerMap,'notes')
        ];

        Database::beginTransaction();
        $matches=Database::all('SELECT * FROM products WHERE client_id=? AND TRIM(name)=? ORDER BY is_active DESC,id ASC LIMIT 2 FOR UPDATE',[$clientId,$name]);
        if(count($matches)>1)throw new ProductImportValidationException("hay varios productos existentes con el nombre '$name'; revisión manual necesaria");

        if(count($matches)===1){
            $existing=$matches[0];$sets=[];$params=[];$changedFields=[];
            foreach($incoming as $field=>$value){
                if($value===null)continue;
                if(valuesDiffer($existing[$field]??null,$value)){$sets[]="$field=?";$params[]=$value;$changedFields[]=$field;}
            }
            if((int)($existing['is_active']??1)!==1){$sets[]='is_active=1';$changedFields[]='is_active';}
            if(!$sets){$unchanged++;Database::commit();Database::get('SELECT RELEASE_LOCK(?) AS released',[$lockKey]);$lockAcquired=false;continue;}
            $sets[]='updated_at=NOW()';$params[]=(int)$existing['id'];$params[]=$clientId;
            Database::run('UPDATE products SET '.implode(',',$sets).' WHERE id=? AND client_id=?',$params);
            Database::commit();$updated++;
            Database::get('SELECT RELEASE_LOCK(?) AS released',[$lockKey]);$lockAcquired=false;
            continue;
        }

        Database::run("INSERT INTO products (client_id,family_id,supplier_id,name,conservation_code,unit,format_quantity,format_unit,purchase_cost,waste_percent,unit_cost,net_weight,real_unit_cost,vat_rate,is_vegan,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",[
            $clientId,$familyId,$supplierId,$name,$incoming['conservation_code']??'NESP',$incoming['unit']??'',
            $incoming['format_quantity'],$incoming['format_unit']??'',$incoming['purchase_cost'],$incoming['waste_percent']??0,
            $incoming['unit_cost'],$incoming['net_weight'],$incoming['real_unit_cost'],$incoming['vat_rate']??10,
            $incoming['is_vegan']??0,$incoming['notes']??'',$user['email']
        ]);
        Database::commit();$created++;
        Database::get('SELECT RELEASE_LOCK(?) AS released',[$lockKey]);$lockAcquired=false;
    }catch(ProductImportValidationException $e){
        Database::rollback();
        if($lockAcquired)Database::get('SELECT RELEASE_LOCK(?) AS released',[$lockKey]);
        $errors[]="Línea $lineNum: no se pudo procesar '$name' (".$e->getMessage().")";
    }catch(Throwable $e){
        Database::rollback();
        if($lockAcquired)Database::get('SELECT RELEASE_LOCK(?) AS released',[$lockKey]);
        error_log('[PRODUCT_IMPORT] Línea '.$lineNum.': '.$e->getMessage());
        $errors[]="Línea $lineNum: no se pudo procesar '$name' por un error interno";
    }
}
fclose($handle);

$processed=$created+$updated+$unchanged;
$recalculation=['success'=>true,'products'=>0,'baseRecipes'=>0,'fichas'=>0];
if($processed>0){
    Database::beginTransaction();
    try{
        $counts=recalculateTenantCosts($clientId);
        Database::commit();
        $recalculation=array_merge(['success'=>true],$counts);
    }catch(Throwable $e){
        Database::rollback();
        error_log('[PRODUCT_IMPORT_RECALC] client_id='.$clientId.': '.$e->getMessage());
        $recalculation=['success'=>false,'products'=>0,'baseRecipes'=>0,'fichas'=>0];
        $warningCount++;
        if(count($warnings)<100)$warnings[]='La importación terminó, pero no se pudieron recalcular los costes derivados';
    }
}
logActivity($user['id'],$clientId,'import_products','product',0);
$message="Importación completada: $created creados, $updated actualizados y $unchanged sin cambios";
Response::success(['imported'=>$created,'created'=>$created,'updated'=>$updated,'unchanged'=>$unchanged,'processed'=>$processed,'warningCount'=>$warningCount,'warnings'=>$warnings,'errors'=>$errors,'recalculation'=>$recalculation],$message);
