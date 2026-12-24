<?php
require_once __DIR__.'/../import/RecipeNameMatch.php';
require_once __DIR__.'/../cookinup-ai/ProductSyncCostCascade.php';
final class MarketImport {
    public static function quote(array $line,mixed $rate,string $catalogUnit): ?array {
        [$dim,$factor]=ProductSyncCostCascade::unit((string)$line['unit']);[$target,$targetFactor]=ProductSyncCostCascade::unit($catalogUnit);
        if($rate===null||!is_numeric($rate)||$rate<0||!in_array($dim,['kg','l','ud'],true)||$dim!==$target)return null;
        $price=round((float)$rate*$factor/$targetFactor,4);
        if(!is_finite($price)||$price>999999.9999)return null;
        return [$price,ProductSyncCostCascade::computeLine($line,$price)];
    }
    public static function plan(array $graph,array $user,array $choices,bool $lock=false): array {
        $client=(int)$user['client_id'];$result=[];$issues=[];$requests=[];$seen=[];$visiting=[];$order=[];
        $suffix=$lock?' FOR UPDATE':'';$reuseBases=($graph['nodes'][$graph['root']]['type']??'')==='ficha';
        $candidateCatalog=[];
        $candidates=function(string $type,string $name)use(&$candidateCatalog,$client,$suffix):array{
            if(!isset($candidateCatalog[$type])){
                $table=MarketContent::type($type)[0];
                $candidateCatalog[$type]=[];
                foreach(Database::all("SELECT id,name FROM $table WHERE client_id=? AND is_active=1 ORDER BY id".$suffix,[$client]) as $r)$candidateCatalog[$type][RecipeNameMatch::key($r['name'])][]=$r;
            }
            return $candidateCatalog[$type][RecipeNameMatch::key($name)]??[];
        };
        $issue=function($key,$element,$line,$reason,$action,$severity='blocking')use(&$issues){$issues[]=['key'=>$key,'element'=>$element,'line'=>$line,'reason'=>$reason,'action'=>$action,'severity'=>$severity];};
        $visit=function(string $key)use(&$visit,&$seen,&$visiting,&$result,&$requests,&$order,$graph,$user,$client,$choices,$suffix,$issue,$candidates,$reuseBases){
            if(isset($visiting[$key]))MarketContent::fail('La publicación contiene dependencias circulares.');
            if(isset($seen[$key]))return;
            $node=$graph['nodes'][$key]??MarketContent::fail('Falta una dependencia de la publicación.');
            $type=$node['type'];MarketContent::requireType($user,$type);$visiting[$key]=true;
            $fields=$node['fields'];$name=$fields['name'];$total=0.0;$complete=true;$resolved=[];$supplierId=null;
            if($reuseBases&&$type==='base'&&$key!==$graph['root']){
                $choiceKey="reuse:$key";$matches=$candidates('base',$name);
                $selected=$choices[$choiceKey]??(count($matches)===1?$matches[0]['id']:0);
                $requests[$choiceKey]=['kind'=>'base','element'=>$name,'line'=>null,'name'=>$name,'matches'=>array_slice($matches,0,40),'selected'=>!array_key_exists($choiceKey,$choices)&&count($matches)>1?'':(int)$selected];
                if(!array_key_exists($choiceKey,$choices)&&count($matches)>1)$issue($key,$name,null,'Hay varias recetas base locales con este nombre.','Elige cuál reutilizar o selecciona Crear copia nueva.');
                if((int)$selected>0){
                    $id=MarketContent::id($selected);
                    $local=Database::get('SELECT id,name,net_unit,net_cost_per_unit FROM base_recipes WHERE id=? AND client_id=? AND is_active=1'.$suffix,[$id,$client]);
                    if(!$local){$issue($key,$name,null,'La receta base elegida no está disponible.','Elige otra coincidencia o crea una copia nueva.');}
                    else {
                        $requests[$choiceKey]['localName']=$local['name'];
                        $result[$key]=['type'=>'base','fields'=>['name'=>$local['name'],'net_unit'=>$local['net_unit']],'netRate'=>$local['net_cost_per_unit'],'existingId'=>(int)$local['id']];
                        $order[]=$key;$seen[$key]=true;unset($visiting[$key]);return;
                    }
                }
            }
            if($type==='base')foreach(['family_id'=>'base_recipe_families','partida_id'=>'partidas'] as $column=>$table){
                $label=$node['classification'][$column]??null;
                if(!$label)continue;
                $matches=Database::all("SELECT id,name FROM $table WHERE name=? ORDER BY id LIMIT 2",[$label]);
                if(count($matches)===1)$fields[$column]=(int)$matches[0]['id'];
                else $issue($key,$name,null,'No hay una coincidencia única para «'.$label.'».','Asigna la familia o partida manualmente después de importar.','notice');
            }
            foreach($node['links'] as $ref)$visit($ref);
            foreach($node['lines'] as $idx=>$line){
                $lineNo=$idx+1;$lineKey="$key:$idx";$quote=null;$productId=null;
                if(($choices['omit:'.$lineKey]??null)===true)continue;
                if(!is_numeric($line['quantity']??null)||(float)$line['quantity']<0||!is_numeric($line['waste_percent']??0)||(float)($line['waste_percent']??0)<0||(float)($line['waste_percent']??0)>=100)MarketContent::fail("Cantidad o merma no válida en «{$name}», línea $lineNo.");
                if(!empty($line['base'])){
                    $visit($line['base']);$child=$result[$line['base']];
                    $quote=self::quote($line,$child['netRate'],(string)($child['fields']['net_unit']??''));
                } else {
                    MarketContent::requireType($user,'product');
                    $matches=$candidates('product',$line['name']);$selected=$choices[$lineKey]??(count($matches)===1?$matches[0]['id']:0);
                    $requests[$lineKey]=['kind'=>'product','element'=>$name,'line'=>$lineNo,'name'=>$line['name'],'unit'=>$line['unit'],'matches'=>array_slice($matches,0,40),'selected'=>(int)$selected];
                    if($selected!==0&&$selected!=='0'&&$selected!==''){
                        $productId=MarketContent::id($selected);
                        $product=Database::get('SELECT id,name,unit,real_unit_cost FROM products WHERE id=? AND client_id=? AND is_active=1'.$suffix,[$productId,$client]);
                        if(!$product){$productId=null;$issue($lineKey,$name,$lineNo,'El producto elegido no está disponible en tu catálogo.','Selecciona otro producto local.');}
                        else {
                            $requests[$lineKey]['localName']=$product['name'];
                            $requests[$lineKey]['catalogUnit']=$product['unit'];
                            $quote=self::quote($line,$product['real_unit_cost'],(string)$product['unit']);
                        }
                    } else $issue($lineKey,$name,$lineNo,count($matches)>1?'Hay varias coincidencias.':'No hay un producto local vinculado.','Selecciona o crea el producto en tu catálogo y vuelve a revisar.');
                }
                if(!$quote){$complete=false;if($productId||!empty($line['base']))$issue($lineKey,$name,$lineNo,'No hay un precio aplicable a la unidad técnica.','La cantidad y la unidad originales se conservan. Revisa el precio o la equivalencia en el catálogo receptor. No se ha estimado un coste.','valuation');}
                else $total+=$quote[1];
                $resolved[]=$line+['productId'=>$productId,'quote'=>$quote];
            }
            if(!empty($node['supplier'])&&MarketContent::permitted($user,'supplier')){
                $supplierKey="$key:supplier";$matches=$candidates('supplier',$node['supplier']);$selected=$choices[$supplierKey]??(count($matches)===1?$matches[0]['id']:0);
                $requests[$supplierKey]=['kind'=>'supplier','element'=>$name,'line'=>null,'name'=>$node['supplier'],'matches'=>array_slice($matches,0,40),'selected'=>(int)$selected];
                if($selected!==0&&$selected!=='0'&&$selected!==''){$supplierId=MarketContent::id($selected);MarketContent::row('supplier',$client,$supplierId,$lock);}
            }
            if($type==='base'&&((float)($fields['net_quantity']??0)<=0||trim((string)($fields['net_unit']??''))==='')){$complete=false;$issue($key,$name,null,'Falta un rendimiento verificable.','Corrige el rendimiento en la publicación de origen y solicita una nueva versión.');}
            if($total>999999.9999)MarketContent::fail("El coste en «{$name}» supera el rango admitido.");
            $result[$key]=['type'=>$type,'fields'=>$fields,'lines'=>$resolved,'links'=>$node['links'],'mise'=>$node['mise'],'supplierId'=>$supplierId,'total'=>$complete?round($total,4):null,'netRate'=>$type==='base'&&$complete?round($total/(float)$fields['net_quantity'],4):null];
            $order[]=$key;$seen[$key]=true;unset($visiting[$key]);
        };
        $visit($graph['root']);
        return ['issues'=>$issues,'requests'=>$requests,'nodes'=>$result,'order'=>$order];
    }
    public static function write(array $graph,array $plan,array $user): array {
        if(array_filter($plan['issues'],static fn($i)=>$i['severity']==='blocking'))MarketContent::fail('Resuelve las incidencias de vinculación antes de activar la copia.');
        $ids=[];$client=(int)$user['client_id'];
        foreach($plan['order'] as $key){
            $node=$plan['nodes'][$key];$kind=$node['type'];$fields=$node['fields'];
            if(isset($node['existingId'])){$ids[$key]=$node['existingId'];continue;}
            if($kind==='product')$fields['supplier_id']=$node['supplierId'];
            if($kind==='base'||$kind==='ficha'){
                $fields['total_cost']=$node['total'];$fields['cost_per_portion']=$node['total']===null?null:round($node['total']/max(1,(int)($fields['portions']??1)),4);
                if($kind==='base'){$fields['net_cost_per_unit']=$node['netRate'];if($node['netRate']>999999.9999)MarketContent::fail('El coste unitario supera el rango admitido.');}
            }
            $fields['client_id']=$client;$fields['created_by']=$user['email'];
            $id=MarketContent::insert(MarketContent::type($kind)[0],$fields);$ids[$key]=$id;
            if($kind!=='base'&&$kind!=='ficha')continue;
            $base=$kind==='base';
            foreach($node['lines'] as $i=>$line)MarketContent::insert($base?'base_recipe_ingredients':'ficha_ingredients',[
                ($base?'base_recipe_id':'ficha_id')=>$id,'product_id'=>$line['productId'],'sub_recipe_id'=>$line['base']?$ids[$line['base']]:null,
                'quantity'=>$line['quantity'],'unit'=>$line['unit'],'waste_percent'=>$line['waste_percent']??0,'sort_order'=>$i,
                ($base?'unit_price':'unit_cost')=>($line['quote'][0]??null),($base?'cost':'line_cost')=>($line['quote'][1]??null)
            ]);
            foreach($node['links'] as $i=>$ref)MarketContent::insert('ficha_base_recipes',['ficha_id'=>$id,'base_recipe_id'=>$ids[$ref],'sort_order'=>$i]);
            foreach($node['mise'] as $i=>$task)MarketContent::insert('ficha_mise_en_place',$task+['ficha_id'=>$id,'sort_order'=>$i]);
        }
        return ['type'=>$plan['nodes'][$graph['root']]['type'],'id'=>$ids[$graph['root']],'copies'=>$ids,'valuationPending'=>!empty(array_filter($plan['issues'],static fn($i)=>$i['severity']==='valuation'))];
    }
}
