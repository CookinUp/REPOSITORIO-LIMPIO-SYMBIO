<?php

/** Llamar una vez después de confirmar el alta de la licencia. Los dos canales son independientes. */
function notifySuperAdminNewLicense(array $client, string $planName, string $status): void {
    $licenseId=(int)$client['license_id'];
    $company=(string)$client['company_name'];
    $email=(string)$client['email'];
    $label=['pending_verification'=>'Pendiente de verificación','demo'=>'Demo','active'=>'Activa'][$status]??$status;
    try {
        $admins=Database::all("SELECT id FROM users WHERE role='superadmin' AND is_active=1");
        if (!$admins) error_log('[LICENSE_NOTICE] Sin destinatario interno #'.$licenseId);
        $columns=array_column(Database::all('SHOW COLUMNS FROM notifications'),'Field');
        if (!in_array('read',$columns,true)) throw new RuntimeException('El panel de notificaciones requiere la columna read.');
        $fields=['user_id','type','title','message','`read`'];
        $hasData=in_array('data',$columns,true);
        $hasAction=in_array('action_url',$columns,true);
        $hasClient=in_array('client_id',$columns,true);
        if ($hasData) $fields[]='data';
        if ($hasAction) $fields[]='action_url';
        if ($hasClient) $fields[]='client_id';
        $sql='INSERT INTO notifications ('.implode(',',$fields).',created_at) VALUES ('.implode(',',array_fill(0,count($fields),'?')).',NOW())';
        foreach ($admins as $admin) {
            try {
                $params=[(int)$admin['id'],'new_license',mb_substr('Nueva licencia: '.$company,0,180),'#'.$licenseId.' · Plan: '.$planName.' · Estado: '.$label,0];
                if ($hasData) $params[]=json_encode(['license_id'=>$licenseId,'client_id'=>(int)$client['id']],JSON_THROW_ON_ERROR);
                if ($hasAction) $params[]='/superadmin/licenses';
                if ($hasClient) $params[]=(int)$client['id'];
                Database::run($sql,$params);
            } catch (Throwable $e) { error_log('[LICENSE_NOTICE] Fallo interno #'.$licenseId.' destinatario '.(int)$admin['id']); }
        }
    } catch (Throwable $e) { error_log('[LICENSE_NOTICE] No se pudo preparar el aviso interno #'.$licenseId); }
    try {
        if (!Email::sendNewLicenseToSuperAdmin($company,$email,$planName,$label,$licenseId)) error_log('[LICENSE_NOTICE] Correo no aceptado #'.$licenseId);
    } catch (Throwable $e) { error_log('[LICENSE_NOTICE] No se pudo enviar el correo #'.$licenseId); }
}
