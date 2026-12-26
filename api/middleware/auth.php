<?php
class Auth {
    public static function authenticate(): array {
        $token=self::getBearerToken();if(!$token)Response::unauthorized('Token de autenticacion requerido');
        $payload=JWT::decode($token,JWT_SECRET);if(!$payload)Response::unauthorized('Token invalido o expirado');
        if(isset($payload['_expired']))Response::json(['error'=>'Token expirado','code'=>'TOKEN_EXPIRED'],401);
        $userId=(int)($payload['id']??0);if(!$userId)Response::unauthorized('Token invalido');
        $dbUser=Database::get('SELECT id,client_id,role,is_active FROM users WHERE id=?',[$userId]);
        if(!$dbUser||(int)$dbUser['is_active']!==1)Response::unauthorized('Usuario eliminado o inactivo');
        if(($dbUser['role']??'')!=='superadmin'){
            $tokenClient=(int)($payload['clientId']??0);$dbClient=(int)($dbUser['client_id']??0);
            if(!$tokenClient||$tokenClient!==$dbClient||!Database::get('SELECT id FROM clients WHERE id=? AND is_active=1',[$dbClient]))Response::unauthorized('Cuenta eliminada o inactiva');
        }
        return $payload;
    }
    public static function requireAdmin(): array {
        $user=self::authenticate();
        if(!in_array($user['role'],['admin','management','chef_ejecutivo'],true))Response::forbidden('Se requiere rol administrativo');
        return $user;
    }
    public static function requireSuperAdmin(): array {
        $user=self::authenticate();if($user['role']!=='superadmin')Response::forbidden('Acceso restringido a SuperAdmin');return $user;
    }
    public static function requireAdminOrSuperAdmin(): array {
        $user=self::authenticate();if(!in_array($user['role'],['admin','management','chef_ejecutivo','superadmin'],true))Response::forbidden('Se requiere rol de administrador');return $user;
    }
    public static function isDemoLicense(?array $user): bool {
        return ($user['license_status']??$user['licenseStatus']??null)==='demo' || ($user['plan_code']??$user['planCode']??null)==='demo';
    }
    public static function requireActiveLicense(array $user): void {
        if($user['role']==='superadmin')Response::forbidden('SuperAdmin no tiene acceso a modulos de datos');
        $status=$user['licenseStatus']??$user['license_status']??null;
        if(in_array($status,['active','demo','grace_period']))return;
        Response::json(['error'=>'Tu licencia no esta activa.','code'=>'LICENSE_INACTIVE','status'=>$status],403);
    }
    public static function blockIfReadOnly(?array $user=null): void {
        if($user===null)$user=self::authenticate();if($user['role']==='superadmin')return;
        $status=$user['licenseStatus']??$user['license_status']??null;
        if($status==='grace_period')Response::json(['error'=>'Tu licencia esta en periodo de gracia. Solo lectura.','code'=>'READ_ONLY_MODE'],403);
    }
    public static function requireModule(array $user, string $module): void {
        if($user['role']==='superadmin')Response::forbidden('SuperAdmin no tiene acceso a modulos de datos');
        $key='mod_'.$module;if(empty($user[$key]))Response::forbidden("No tienes acceso al modulo: $module");
    }
    private static function getBearerToken(): ?string {
        $h=$_SERVER['HTTP_AUTHORIZATION']??$_SERVER['REDIRECT_HTTP_AUTHORIZATION']??'';
        if(preg_match('/Bearer\s+(.+)/i',$h,$m))return $m[1];return null;
    }
}
