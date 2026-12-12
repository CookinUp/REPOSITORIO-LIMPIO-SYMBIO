<?php
final class MenuShoppingListService {
    private int $clientId;
    private array $items=[];
    private array $fichaIngredients=[];
    private array $fichaRecipes=[];
    private array $recipes=[];
    private array $recipeIngredients=[];

    public function __construct(int $clientId){$this->clientId=$clientId;}

    public function build(array $menu): array {
        $menuId=(int)$menu['id'];
        $composition=Database::all("SELECT mc.*,ft.portions FROM menu_composicion mc JOIN fichas_tecnicas ft ON ft.id=mc.ficha_id AND ft.client_id=? AND ft.is_active=1 WHERE mc.menu_id=? ORDER BY mc.sort_order,mc.id",[$this->clientId,$menuId]);
        $fichaIds=array_values(array_unique(array_map(fn($row)=>(int)$row['ficha_id'],$composition)));
        $welcome=Database::get('SELECT * FROM menu_copa_bienvenida WHERE menu_id=? LIMIT 1',[$menuId]);if($welcome&&!empty($welcome['aperitivo_ficha_id']))$fichaIds[]=(int)$welcome['aperitivo_ficha_id'];
        $this->preload($fichaIds);
        foreach($composition as $item){
            $portions=max(1,(float)($item['portions']??1));
            $required=((int)($item['es_compartir']??0)===1)?max(1,(float)($item['n_platos']??1)):max(1,(float)($item['n_pax']??$menu['n_personas']??1));
            $this->extractFicha((int)$item['ficha_id'],$required/$portions,[]);
        }
        if($welcome&&!empty($welcome['aperitivo_ficha_id'])){
            $sheet=Database::get('SELECT id,portions FROM fichas_tecnicas WHERE id=? AND client_id=? AND is_active=1',[(int)$welcome['aperitivo_ficha_id'],$this->clientId]);
            if($sheet){$eventPax=max(1,(float)($menu['n_personas']??1));$this->extractFicha((int)$sheet['id'],$eventPax/max(1,(float)($sheet['portions']??1)),[]);}
        }
        $ingredients=array_values($this->items);
        foreach($ingredients as &$ingredient)$ingredient['total_qty']=round((float)$ingredient['total_qty'],3);
        usort($ingredients,fn($a,$b)=>strcmp($a['supplier_name']??'',$b['supplier_name']??'')?:strcmp($a['name']??'',$b['name']??''));
        $providers=[];foreach($ingredients as $ingredient){$key=$ingredient['supplier_name']?:'Sin proveedor';if(!isset($providers[$key]))$providers[$key]=['supplier_name'=>$key,'supplier_logo'=>$ingredient['supplier_logo']??'','items'=>[]];$providers[$key]['items'][]=$ingredient;}
        return ['ingredientes'=>$ingredients,'por_proveedor'=>array_values($providers),'total'=>count($ingredients),'generated_at'=>date(DATE_ATOM)];
    }

    private function preload(array $fichaIds): void {
        $fichaIds=array_values(array_unique(array_filter(array_map('intval',$fichaIds))));if(!$fichaIds)return;$marks=implode(',',array_fill(0,count($fichaIds),'?'));
        $params=array_merge([$this->clientId,$this->clientId,$this->clientId],$fichaIds);
        $rows=Database::all("SELECT fi.ficha_id,fi.product_id,fi.sub_recipe_id,fi.quantity,fi.unit,p.name product_name,p.unit product_unit,COALESCE(p.family_id,0) product_family_id,COALESCE(p.is_semi_processed,0) product_semi,s.id supplier_id,s.name supplier_name,s.logo_url supplier_logo FROM ficha_ingredients fi JOIN fichas_tecnicas ft ON ft.id=fi.ficha_id AND ft.client_id=? AND ft.is_active=1 LEFT JOIN products p ON p.id=fi.product_id AND p.client_id=? LEFT JOIN suppliers s ON s.id=p.supplier_id AND s.client_id=? WHERE fi.ficha_id IN ($marks) ORDER BY fi.ficha_id,fi.sort_order,fi.id",$params);foreach($rows as $row)$this->fichaIngredients[(int)$row['ficha_id']][]=$row;
        $linked=Database::all("SELECT fbr.ficha_id,fbr.base_recipe_id FROM ficha_base_recipes fbr JOIN fichas_tecnicas ft ON ft.id=fbr.ficha_id AND ft.client_id=? AND ft.is_active=1 JOIN base_recipes br ON br.id=fbr.base_recipe_id AND br.client_id=? AND br.is_active=1 WHERE fbr.ficha_id IN ($marks) ORDER BY fbr.ficha_id,fbr.sort_order,fbr.id",array_merge([$this->clientId,$this->clientId],$fichaIds));foreach($linked as $row)$this->fichaRecipes[(int)$row['ficha_id']][]=(int)$row['base_recipe_id'];
        $queue=[];foreach($this->fichaIngredients as $items)foreach($items as $item)if(!empty($item['sub_recipe_id']))$queue[]=(int)$item['sub_recipe_id'];foreach($this->fichaRecipes as $ids)$queue=array_merge($queue,$ids);$seen=[];
        while($queue){$batch=array_values(array_unique(array_filter(array_map('intval',$queue),fn($id)=>!isset($seen[$id]))));$queue=[];if(!$batch)break;foreach($batch as $id)$seen[$id]=true;$rm=implode(',',array_fill(0,count($batch),'?'));
            $recipes=Database::all("SELECT id,net_quantity FROM base_recipes WHERE client_id=? AND is_active=1 AND id IN ($rm)",array_merge([$this->clientId],$batch));foreach($recipes as $recipe)$this->recipes[(int)$recipe['id']]=$recipe;
            $ings=Database::all("SELECT bri.base_recipe_id,bri.product_id,bri.sub_recipe_id,bri.quantity,bri.unit,p.name product_name,p.unit product_unit,COALESCE(p.family_id,0) product_family_id,COALESCE(p.is_semi_processed,0) product_semi,s.id supplier_id,s.name supplier_name,s.logo_url supplier_logo FROM base_recipe_ingredients bri JOIN base_recipes br ON br.id=bri.base_recipe_id AND br.client_id=? AND br.is_active=1 LEFT JOIN products p ON p.id=bri.product_id AND p.client_id=? LEFT JOIN suppliers s ON s.id=p.supplier_id AND s.client_id=? WHERE bri.base_recipe_id IN ($rm) ORDER BY bri.base_recipe_id,bri.sort_order,bri.id",array_merge([$this->clientId,$this->clientId,$this->clientId],$batch));foreach($ings as $ing){$rid=(int)$ing['base_recipe_id'];$this->recipeIngredients[$rid][]=$ing;if(!empty($ing['sub_recipe_id'])&&!isset($seen[(int)$ing['sub_recipe_id']]))$queue[]=(int)$ing['sub_recipe_id'];}
        }
    }

    private function extractFicha(int $fichaId,float $factor,array $path): void {
        $key='f:'.$fichaId;if(isset($path[$key]))return;$path[$key]=true;
        $ingredients=$this->fichaIngredients[$fichaId]??[];
        foreach($ingredients as $ingredient){
            if(!empty($ingredient['product_id']))$this->addProduct($ingredient,(float)$ingredient['quantity']*$factor);
            elseif(!empty($ingredient['sub_recipe_id']))$this->extractRecipeUsage((int)$ingredient['sub_recipe_id'],(float)$ingredient['quantity']*$factor,$path);
        }
        foreach($this->fichaRecipes[$fichaId]??[] as $recipeId)$this->extractRecipeBatch((int)$recipeId,$factor,$path);
    }

    private function extractRecipeUsage(int $recipeId,float $requiredQuantity,array $path): void {
        $recipe=$this->recipes[$recipeId]??null;if(!$recipe)return;
        $yield=(float)($recipe['net_quantity']??0);$this->extractRecipeBatch($recipeId,$yield>0?$requiredQuantity/$yield:$requiredQuantity,$path);
    }

    private function extractRecipeBatch(int $recipeId,float $batchFactor,array $path): void {
        $key='r:'.$recipeId;if(isset($path[$key]))return;$path[$key]=true;
        $ingredients=$this->recipeIngredients[$recipeId]??[];
        foreach($ingredients as $ingredient){
            if(!empty($ingredient['product_id']))$this->addProduct($ingredient,(float)$ingredient['quantity']*$batchFactor);
            elseif(!empty($ingredient['sub_recipe_id']))$this->extractRecipeUsage((int)$ingredient['sub_recipe_id'],(float)$ingredient['quantity']*$batchFactor,$path);
        }
    }

    private function addProduct(array $ingredient,float $quantity): void {
        if(empty($ingredient['product_id'])||empty($ingredient['product_name']))return;
        if((int)($ingredient['product_semi']??0)===1||in_array((int)($ingredient['product_family_id']??0),[38,39,40,41],true))return;
        $id=(int)$ingredient['product_id'];if(!isset($this->items[$id]))$this->items[$id]=['product_id'=>$id,'name'=>$ingredient['product_name'],'unit'=>$ingredient['product_unit']?:($ingredient['unit']??''),'supplier_id'=>$ingredient['supplier_id']??null,'supplier_name'=>$ingredient['supplier_name']??'','supplier_logo'=>$ingredient['supplier_logo']??'','total_qty'=>0.0];
        $this->items[$id]['total_qty']+=(float)$quantity;
    }
}
