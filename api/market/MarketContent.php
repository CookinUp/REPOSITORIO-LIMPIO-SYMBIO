<?php
final class MarketContent {
    const TYPES = ['base'=>['base_recipes','recipes'],'ficha'=>['fichas_tecnicas','recipes'],'product'=>['products','products'],'supplier'=>['suppliers','suppliers']];
    const FIELDS = [
        'base'=>['name','description','elaboration','ingredients_text','net_quantity','net_unit','portions','waste_percent','is_vegan','is_vegetarian'],
        'ficha'=>['name','name_en','portions','composition','elaboration','vajilla','temp_service','is_vegan','is_vegetarian'],
        'product'=>['name','unit','format_quantity','format_unit','conservation_code','waste_percent','is_vegan','is_semi_processed'],
        'supplier'=>['name','website','country']
    ];
    public static function fail(string $message,int $status=422): never {throw new DomainException($message,$status);}
    public static function type(string $type): array {return self::TYPES[$type]??self::fail('Tipo no autorizado.');}
    public static function permitted(array $user,string $type): bool {return !empty($user['mod_'.self::type($type)[1]]);}
    public static function requireType(array $user,string $type): void {if(!self::permitted($user,$type))self::fail('No tienes acceso a este tipo.',403);}
    public static function id(mixed $value): int {$id=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id)self::fail('Identificador no válido.');return $id;}
    public static function row(string $type,int $client,int $id,bool $lock=false): array {
        $table=self::type($type)[0];
        return Database::get("SELECT * FROM $table WHERE id=? AND client_id=? AND is_active=1".($lock?' FOR UPDATE':''),[$id,$client])??self::fail('Contenido o dependencia no disponible.',404);
    }
    private static function project(array $row,array $fields): array {return array_intersect_key($row,array_flip($fields));}
    public static function snapshot(array $user,string $type,int $id): array {
        $client=(int)$user['client_id'];$nodes=[];$keys=[];$visiting=[];$lineCount=0;
        $visit=function(string $kind,int $id,int $depth)use(&$visit,&$nodes,&$keys,&$visiting,&$lineCount,$client,$user):string{
            if($depth>20||count($nodes)>=200)self::fail('La publicación supera el tamaño admitido.');
            self::requireType($user,$kind);
            $source="$kind:$id";
            if(isset($visiting[$source]))self::fail('Hay una dependencia circular de subrecetas.');
            if(isset($keys[$source]))return $keys[$source];
            $row=self::row($kind,$client,$id,true);
            $key='n'.(count($nodes)+1);$keys[$source]=$key;$visiting[$source]=true;
            $nodes[$key]=['type'=>$kind,'fields'=>self::project($row,self::FIELDS[$kind]),'lines'=>[],'links'=>[],'mise'=>[]];
            if($kind==='base')foreach(['family_id'=>'base_recipe_families','partida_id'=>'partidas'] as $column=>$table){
                if(!empty($row[$column])){
                    $label=Database::get("SELECT name FROM $table WHERE id=?",[(int)$row[$column]]);
                    if($label)$nodes[$key]['classification'][$column]=$label['name'];
                }
            }
            if($kind==='base'||$kind==='ficha') {
                $table=$kind==='base'?'base_recipe_ingredients':'ficha_ingredients';$parent=$kind==='base'?'base_recipe_id':'ficha_id';
                foreach(Database::all("SELECT * FROM $table WHERE $parent=? ORDER BY sort_order,id FOR UPDATE",[$id]) as $line){
                    if(++$lineCount>1200)self::fail('Hay demasiadas líneas en la publicación.');
                    $sub=(int)($line['sub_recipe_id']??0);$product=(int)($line['product_id']??0);
                    if(($sub>0)===($product>0))self::fail('Revisa las referencias de «'.$row['name'].'», línea '.(count($nodes[$key]['lines'])+1).'.');
                    if($sub){$ref=$visit('base',$sub,$depth+1);$name=$nodes[$ref]['fields']['name'];}
                    else {
                        self::requireType($user,'product');
                        $name=Database::get('SELECT name FROM products WHERE id=? AND (client_id=? OR client_id IS NULL) AND is_active=1 FOR UPDATE',[$product,$client])['name']??self::fail('Un producto vinculado no está disponible.');
                        $ref=null;
                    }
                    $nodes[$key]['lines'][]=['name'=>$name,'base'=>$ref]+self::project($line,['quantity','unit','waste_percent']);
                }
            }
            if($kind==='ficha'){
                foreach(Database::all('SELECT base_recipe_id FROM ficha_base_recipes WHERE ficha_id=? ORDER BY sort_order,id FOR UPDATE',[$id]) as $link)$nodes[$key]['links'][]=$visit('base',(int)$link['base_recipe_id'],$depth+1);
                $nodes[$key]['mise']=Database::all('SELECT tipo,elaboration,conservation,observations FROM ficha_mise_en_place WHERE ficha_id=? ORDER BY sort_order,id FOR UPDATE',[$id]);
            }
            if($kind==='product'&&!empty($row['supplier_id'])&&!empty($user['mod_suppliers'])){
                // Preserve the relationship as a name for local matching, never the supplier record or ID.
                $supplier=Database::get('SELECT name FROM suppliers WHERE id=? AND client_id=? AND is_active=1 FOR UPDATE',[(int)$row['supplier_id'],$client]);
                if($supplier)$nodes[$key]['supplier']=$supplier['name'];
            }
            unset($visiting[$source]);return $key;
        };
        $root=$visit($type,$id,0);return ['root'=>$root,'nodes'=>$nodes];
    }
    public static function encode(array $data): string {return json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);}
    public static function fingerprint(array $data): string {return hash('sha256',self::encode($data));}
    public static function checkPublicText(mixed $value): void {
        if(is_array($value)) {foreach($value as $entry) self::checkPublicText($entry);return;}
        if(!is_string($value))return;
        if(preg_match('/[\w.+-]+@[\w.-]+\.[a-z]{2,}|(?:€|\bEUR\b|\bIBAN\b)|https?:\/\/[^\s]*[?@#]/iu',$value)) self::fail('La copia contiene texto que parece incluir contactos privados, datos económicos o enlaces con parámetros. Corrígelo en el origen y vuelve a revisar.');
    }
    public static function insert(string $table,array $fields): int {
        $cols=implode(',',array_keys($fields));$params=implode(',',array_fill(0,count($fields),'?'));
        Database::run("INSERT INTO $table ($cols) VALUES ($params)",array_values($fields));return (int)Database::lastInsertId();
    }
}
