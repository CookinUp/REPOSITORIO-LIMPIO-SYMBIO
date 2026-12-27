<?php
/** Cron de licencias de SYMBIO. Compatible con el comando existente de cPanel. */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (array_diff(array_slice($argv, 1), ['--dry-run'])) {
    fwrite(STDERR, "Uso: php license-notifications.php [--dry-run]\n");
    exit(2);
}
define('CRON_MODE', true);
require_once __DIR__.'/../config/bootstrap.php';

function licenseCronDate(?string $value): ?DateTimeImmutable {
    if (!$value || str_starts_with($value, '0000-00-00')) return null;
    $format = strlen($value) === 10 ? 'Y-m-d' : 'Y-m-d H:i:s';
    $date = DateTimeImmutable::createFromFormat('!'.$format, $value, new DateTimeZone('UTC'));
    return $date && $date->format($format) === $value ? $date : null;
}

function licenseCronTransition(array $license, DateTimeImmutable $now): array {
    $status = $license['status'];
    $field = ['demo'=>'demo_ends_at','active'=>'current_period_end','grace_period'=>'grace_ends_at'][$status];
    $deadline = licenseCronDate($license[$field]);
    if (!$deadline) return [$status === 'grace_period' ? 'review' : 'none', null, null];
    if ($now >= $deadline) return [$status === 'grace_period' ? 'suspend' : 'grace', $deadline, null];
    // Misma hora civil que MySQL; los hitos son días de calendario, no bloques truncados de 24 h.
    $days = (int)$now->setTime(0,0)->diff($deadline->setTime(0,0))->format('%a');
    $milestones = ['demo'=>[3,2,1,0], 'active'=>[30,15,7,3], 'grace_period'=>[1]];
    return [in_array($days,$milestones[$status],true) ? 'reminder' : 'none', $deadline, $days];
}

function licenseCronMail(array $license, string $event, callable $send): string {
    $recipient = (string)($license['email']??'');
    if (!filter_var($recipient,FILTER_VALIDATE_EMAIL) || str_ends_with(strtolower($recipient),'@local')) return 'sin_destinatario';
    $client = (int)$license['client_id']; $id = (int)$license['id'];
    $action = 'license_cron_mail';
    if (Database::get("SELECT id FROM activity_log WHERE client_id=? AND entity_id=? AND entity_type='license' AND action=? AND details=? LIMIT 1",[$client,$id,$action,$event])) return 'ya_enviados';
    // Primero verificar que el registro es escribible; un fallo de correo revierte la marca.
    Database::beginTransaction();
    try {
        Database::run('INSERT INTO activity_log (user_id,client_id,action,entity_type,entity_id,details,ip_address) VALUES (?,?,?,?,?,?,?)',
            [(int)$license['admin_id'],$client,$action,'license',$id,$event,'']);
        if (!$send($recipient)) throw new RuntimeException('Correo no aceptado.');
        Database::commit();
        return 'enviados';
    } catch (Throwable $e) { Database::rollback(); throw $e; }
}

function licenseCronRun(bool $dry): int {
    $counts = array_fill_keys(['revisadas','gracia','suspendidas','gracia_sin_fecha','previstos','enviados','ya_enviados','sin_destinatario','fallos'],0);
    $lock = null; $locked = false;
    try {
        if (!$dry) {
            $schema = Database::get('SELECT DATABASE() AS db')['db'];
            $lock = 'symbio_licencias_'.substr(hash('sha256',$schema),0,32);
            $locked = (int)(Database::get('SELECT GET_LOCK(?,0) AS acquired',[$lock])['acquired']??0)===1;
            if (!$locked) { fwrite(STDERR,"Cron de licencias: otra ejecución ya está en curso.\n"); return 1; }
        }
        $clock=licenseCronDate(Database::get('SELECT NOW() AS checked_at')['checked_at']);
        if (!$clock) throw new RuntimeException('Fecha de base de datos no válida.');
        $rows=Database::all("SELECT l.id,l.client_id,l.status,l.billing_cycle,l.demo_ends_at,l.current_period_end,l.grace_ends_at,
                p.name AS plan_name,u.id AS admin_id,u.email,u.first_name,u.last_name
            FROM licenses l JOIN clients c ON c.id=l.client_id AND c.is_active=1
            JOIN plans p ON p.id=l.plan_id
            LEFT JOIN users u ON u.id=(SELECT a.id FROM users a WHERE a.client_id=c.id AND a.role='admin' AND a.is_active=1 AND a.email_verified=1 ORDER BY a.id LIMIT 1)
            WHERE l.status IN ('demo','active','grace_period')
              AND l.id=(SELECT latest.id FROM licenses latest WHERE latest.client_id=c.id ORDER BY latest.created_at DESC,latest.id DESC LIMIT 1)");
        // Comprobar dependencias de escritura antes de procesar cambios.
        Database::get('SELECT user_id,client_id,action,entity_type,entity_id,details,ip_address FROM activity_log WHERE 1=0');
        $mayPay = $clock->format('d')==='01';
        if ($mayPay) {
            try { Database::get('SELECT id,client_id,license_id,numero,total,fecha_vencimiento,estado,is_active FROM symbio_facturas WHERE 1=0'); }
            catch (Throwable $e) { $mayPay=false; ++$counts['fallos']; fwrite(STDERR,"Pagos omitidos: comprueba el esquema de facturación.\n"); }
        }
        $escape=static fn(string $v): string=>htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        foreach ($rows as $license) {
            ++$counts['revisadas']; $id=(int)$license['id'];
            $mailActions=[];
            try {
                [$step,$deadline,$days]=licenseCronTransition($license,$clock);
                $name=$escape(trim(($license['first_name']??'').' '.($license['last_name']??''))?:'');
                $plan=$escape($license['plan_name']);
                $status=$license['status'];
                if ($step==='review') {
                    ++$counts['gracia_sin_fecha'];
                    fwrite(STDERR,'Revisión manual: gracia sin fecha válida en licencia #'.$id.PHP_EOL);
                } elseif ($step==='grace' || $step==='suspend') {
                    $isGrace=$step==='grace';
                    $next=$isGrace?'grace_period':'suspended';
                    $column=$isGrace?($status==='demo'?'demo_ends_at':'current_period_end'):'grace_ends_at';
                    $graceEnd=$clock->modify('+3 days')->format('Y-m-d H:i:s');
                    if (!$dry) {
                        $n=Database::run("UPDATE licenses SET status=?,grace_ends_at=?,updated_at=NOW() WHERE id=? AND status=? AND $column=?",
                            [$next,$isGrace?$graceEnd:$license['grace_ends_at'],$id,$status,$license[$column]])->rowCount();
                        if ($n!==1) continue; // La licencia cambió mientras se comprobaba.
                    }
                    ++$counts[$isGrace?'gracia':'suspendidas'];
                    $mailActions[]=[$next.'|'.$deadline->format('Y-m-d H:i:s'),$isGrace
                        ? static fn(string $email)=>Email::sendLicenseExpired($email,$name,$plan)
                        : static fn(string $email)=>Email::sendLicenseSuspended($email,$name)];
                } elseif ($step==='reminder') {
                    $mailActions[]=['aviso|'.$status.'|'.$deadline->format('Y-m-d H:i:s').'|'.$days,$status==='grace_period'
                        ? static fn(string $email)=>Email::sendLicenseGracePeriodEnding($email,$name)
                        : static fn(string $email)=>Email::sendLicenseExpiringSoon($email,$name,$plan,$deadline->format('d/m/Y'),$days)];
                }
                // No calcular deudas a partir de tarifas. Solo facturas mensuales pendientes con vencimiento real.
                if ($mayPay && $status==='active' && $license['billing_cycle']==='monthly' && $deadline && $deadline>$clock && $step!=='grace') {
                    $invoices=Database::all("SELECT id,numero,total,fecha_vencimiento FROM symbio_facturas WHERE client_id=? AND license_id=? AND is_active=1
                        AND estado='pendiente' AND total>0 AND fecha_vencimiento>=CURRENT_DATE() AND fecha_vencimiento<LAST_DAY(CURRENT_DATE())+INTERVAL 1 DAY",[(int)$license['client_id'],$id]);
                    foreach ($invoices as $invoice) {
                        $due=licenseCronDate($invoice['fecha_vencimiento']);
                        if (!$due || !is_numeric($invoice['total'])) continue;
                        $invoiceName=$plan.' · Factura '.$escape($invoice['numero']);
                        $mailActions[]=['pago|'.(int)$invoice['id'],static fn(string $email)=>Email::sendPaymentReminder($email,$name,$invoiceName,(float)$invoice['total'],$due->format('d/m/Y'))];
                    }
                }
                foreach ($mailActions as [$event,$send]) {
                    if ($dry) { ++$counts['previstos']; continue; }
                    try { ++$counts[licenseCronMail($license,$event,$send)]; }
                    catch (Throwable $e) { ++$counts['fallos']; fwrite(STDERR,'Fallo de correo o registro para licencia #'.$id.PHP_EOL); }
                }
            } catch (Throwable $e) { ++$counts['fallos']; fwrite(STDERR,'No se pudo procesar la licencia #'.$id.PHP_EOL); }
        }
    } catch (Throwable $e) { ++$counts['fallos']; fwrite(STDERR,"No se pudo iniciar el cron de licencias. Revisa el esquema y el registro de PHP.\n"); }
    finally {
        if ($locked) {
            try { Database::get('SELECT RELEASE_LOCK(?)',[$lock]); }
            catch (Throwable $e) { ++$counts['fallos']; }
        }
    }
    echo ($dry?'Simulación sin cambios: ':'Cron de licencias: ').json_encode($counts,JSON_UNESCAPED_UNICODE).PHP_EOL;
    return $counts['fallos'] ? 1 : 0;
}

exit(licenseCronRun(in_array('--dry-run',$argv,true)));
