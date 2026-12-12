<?php
final class AppccV2Registry {
    public const SCHEMA_VERSION = 2;

    public static function types(): array {
        return [
            'camara_refrigerada'=>['name'=>'Cámara frigorífica','family'=>'temperatura','detailTable'=>'appcc_v2_temperaturas'],
            'camara_congelacion'=>['name'=>'Cámara de congelación','family'=>'temperatura','detailTable'=>'appcc_v2_temperaturas'],
            'bano_maria'=>['name'=>'Baño María','family'=>'temperatura','detailTable'=>'appcc_v2_temperaturas'],
            'horno'=>['name'=>'Horno','family'=>'temperatura','detailTable'=>'appcc_v2_temperaturas'],
            'plancha'=>['name'=>'Plancha','family'=>'temperatura','detailTable'=>'appcc_v2_temperaturas'],
            'servicio'=>['name'=>'Control de servicio','family'=>'temperatura','detailTable'=>'appcc_v2_temperaturas'],
            'abatidor'=>['name'=>'Abatimiento','family'=>'abatimiento','detailTable'=>'appcc_v2_abatimientos'],
            'aceite_fritura'=>['name'=>'Aceite de fritura','family'=>'aceite','detailTable'=>'appcc_v2_aceites'],
            'agua_cloro'=>['name'=>'Cloro del agua','family'=>'agua','detailTable'=>'appcc_v2_agua'],
            'limpieza_superficies'=>['name'=>'Limpieza de superficies','family'=>'limpieza','detailTable'=>'appcc_v2_limpiezas'],
            'limpieza_utensilios'=>['name'=>'Limpieza de utensilios','family'=>'limpieza','detailTable'=>'appcc_v2_limpiezas'],
            'lavavajillas'=>['name'=>'Control de lavavajillas','family'=>'lavavajillas','detailTable'=>'appcc_v2_lavavajillas'],
            'plagas'=>['name'=>'Control de plagas','family'=>'plagas','detailTable'=>'appcc_v2_plagas'],
            'formacion_personal'=>['name'=>'Formación del personal','family'=>'formacion','detailTable'=>'appcc_v2_formacion'],
            'trazabilidad'=>['name'=>'Trazabilidad','family'=>'trazabilidad','detailTable'=>'appcc_v2_trazabilidad'],
            'recepcion_mercancias'=>['name'=>'Recepción de mercancías','family'=>'recepcion','detailTable'=>'appcc_v2_recepcion'],
            'anisakis'=>['name'=>'Control de Anisakis','family'=>'anisakis','detailTable'=>'appcc_v2_anisakis'],
            'desinfeccion_verduras'=>['name'=>'Desinfección de verduras','family'=>'verduras','detailTable'=>'appcc_v2_verduras'],
            'produccion'=>['name'=>'Control de producción','family'=>'produccion','detailTable'=>'appcc_v2_produccion'],
        ];
    }

    public static function aliases(): array {
        return [
            'freidora'=>'aceite_fritura','aceite'=>'aceite_fritura',
            'agua'=>'agua_cloro',
            'superficie'=>'limpieza_superficies','utensilio'=>'limpieza_utensilios',
            'personal'=>'formacion_personal','plaga'=>'plagas','recepcion'=>'recepcion_mercancias',
        ];
    }

    public static function normalize(string $type): ?string {
        $key=trim($type);
        if(isset(self::types()[$key]))return $key;
        return self::aliases()[$key]??null;
    }

    public static function definition(string $type): ?array {
        $normalized=self::normalize($type);
        return $normalized?array_merge(['code'=>$normalized],self::types()[$normalized]):null;
    }

    public static function isCanonical(string $type): bool {return isset(self::types()[$type]);}
}
