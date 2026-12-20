<?php

declare(strict_types=1);

require_once __DIR__.'/RecipeNameMatch.php';

final class RecipeImportWrite
{
    public static function lock(int $client): void
    {
        if (!Database::get('SELECT id FROM clients WHERE id=? AND is_active=1 FOR UPDATE', [$client])) {
            throw new DomainException('Cliente no disponible.', 403);
        }
    }

    public static function create(int $client, int $actor, string $type, string $source, string $name, mixed $token, array $recipe, callable $insert): array
    {
        if (!is_string($token) || !preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/', $token)) throw new DomainException('Identificador de guardado no válido.', 422);
        if (RecipeNameMatch::key($name) === '' || mb_strlen($name,'UTF-8') > 255) throw new DomainException('Nombre no válido.',422);
        $table = $type === 'base' ? 'base_recipes' : 'fichas_tecnicas';
        $hash = hash('sha256', serialize([$type,$source,$recipe]));
        Database::beginTransaction();
        try {
            self::lock($client);
            $prior = Database::get("SELECT entity_id, JSON_UNQUOTE(JSON_EXTRACT(details,'$.request_hash')) AS request_hash FROM activity_log WHERE client_id=? AND user_id=? AND action='create_imported_recipe' AND JSON_UNQUOTE(JSON_EXTRACT(details,'$.operation'))=? LIMIT 1",[$client,$actor,$token]);
            if ($prior) {
                if (!hash_equals((string)$prior['request_hash'],$hash)) throw new DomainException('El identificador ya corresponde a otro guardado.',409);
                Database::commit();
                return ['id'=>(int)$prior['entity_id'],'type'=>$type,'replayed'=>true];
            }
            if (RecipeNameMatch::candidates($name, Database::all("SELECT id,name FROM $table WHERE client_id=? AND is_active=1 ORDER BY id",[$client]))) {
                throw new DomainException('Ya hay un registro activo con ese nombre. Elige otro o vuelve a comparar.',409);
            }
            $id = $insert();
            Database::run('INSERT INTO activity_log (user_id,client_id,action,entity_type,entity_id,details) VALUES (?,?,?,?,?,?)',[$actor,$client,'create_imported_recipe',$type === 'base' ? 'base_recipe' : 'ficha_tecnica',$id,json_encode(['operation'=>$token,'request_hash'=>$hash,'source'=>$source],JSON_THROW_ON_ERROR)]);
            Database::commit();
            return ['id'=>$id,'type'=>$type];
        } catch (Throwable $e) { Database::rollback(); throw $e; }
    }
}
