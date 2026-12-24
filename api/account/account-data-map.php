<?php
final class AccountDataMap {
    public const PRODUCT_VERSION = '2026.12';

    public static function tableExists(string $table): bool {
        return (bool)Database::get('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',[$table]);
    }

    public static function columns(string $table): array {
        return array_column(Database::all('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION',[$table]),'COLUMN_NAME');
    }

    public static function hasColumn(string $table,string $column): bool {
        return (bool)Database::get('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?',[$table,$column]);
    }

    public static function safeTable(string $table): string {
        if(!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/',$table))throw new RuntimeException('Nombre de tabla no valido');
        return '`'.$table.'`';
    }

    public static function directTables(): array {
        return [
            'market_access','market_publications','market_recipients','market_imports','market_audit',
            'activity_log','ai_entitlements','ai_interpretations','ai_interpretation_steps','ai_usage_log','appcc_cierres_mes','appcc_equipos','appcc_registros','appcc_registros_v2','base_recipes','budgets','business_clients',
            'carta_secciones','carta_staff_revisiones','cartas','chat_canales','chat_mensajes','consultoria_albaranes',
            'consultoria_facturas','consultoria_gastos','consultoria_presupuestos','consultoria_servicios','consultoria_trabajos',
            'consultoria_visitas','etiquetas_generadas','ficha_cost_history','fichas_tecnicas','licenses','menus_eventos',
            'notifications','onboarding_progress','operativa_limpiezas_cat','operativas_diarias','payment_advances','payments',
            'products','push_subscriptions','restaurants','semielaborados_cierres','semielaborados_stock','services','stock_alertas',
            'suppliers','symbio_contratos','symbio_facturas','symbio_presupuestos','users'
        ];
    }

    public static function exportGroups(): array {
        return [
            'usuario.json'=>['users','client_id'], 'empresa.json'=>['clients','id'], 'licencias.json'=>['licenses','client_id'],
            'restaurantes.json'=>['restaurants','client_id'], 'productos.json'=>['products','client_id'], 'proveedores.json'=>['suppliers','client_id'],
            'recetas_base.json'=>['base_recipes','client_id'], 'fichas_tecnicas.json'=>['fichas_tecnicas','client_id'], 'cartas.json'=>['cartas','client_id'],
            'secciones_cartas.json'=>['carta_secciones','client_id'], 'eventos.json'=>['menus_eventos','client_id'], 'operativas.json'=>['operativas_diarias','client_id'],
            'appcc_equipos.json'=>['appcc_equipos','client_id'], 'appcc_registros.json'=>['appcc_registros','client_id'], 'appcc_registros_v2.json'=>['appcc_registros_v2','client_id'],
            'clientes_negocio.json'=>['business_clients','client_id'], 'configuracion.json'=>['onboarding_progress','client_id'],
            'inventario.json'=>['semielaborados_stock','client_id'], 'consultoria.json'=>['consultoria_trabajos','client_id']
        ];
    }

    public static function sensitiveColumns(): array {
        return ['password_hash','email_verify_token','email_verify_expires_at','reset_token','reset_token_expires_at','refresh_token','fingerprint','user_agent','ip_address','internal_notes'];
    }

    public static function legalRetentionTables(): array {
        return ['symbio_contratos','symbio_facturas','symbio_presupuestos','consultoria_facturas'];
    }

    public static function signedCopiesExist(): bool {
        return self::tableExists('symbio_contrato_copias') && self::tableExists('symbio_contratos');
    }

    public static function signedCopiesCount(int $clientId): int {
        if (!self::signedCopiesExist()) return 0;
        return (int)(Database::get('SELECT COUNT(*) AS n FROM symbio_contrato_copias cp JOIN symbio_contratos co ON co.id=cp.contrato_id WHERE co.client_id=?',[$clientId])['n']??0);
    }

    public static function bucket(int $value,array $limits,array $labels): string {
        foreach($limits as $i=>$limit)if($value<=$limit)return $labels[$i];
        return $labels[count($labels)-1];
    }

    public static function redactComment(?string $comment): ?string {
        $value=trim((string)$comment);if($value==='')return null;
        $value=preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i','[email eliminado]',$value);
        $value=preg_replace('/\b(?:\+?\d[\d\s().-]{7,}\d)\b/','[telefono eliminado]',$value);
        $value=preg_replace('/\b(?:[ABCDEFGHJNPQRSUVW]\d{7}[0-9A-J]|\d{8}[A-Z])\b/i','[identificador eliminado]',$value);
        $value=preg_replace('#https?://\S+#i','[url eliminada]',$value);
        return mb_substr($value,0,500,'UTF-8');
    }
}
