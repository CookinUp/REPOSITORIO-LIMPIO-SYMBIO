<?php
declare(strict_types=1);
namespace CookinUpAI;

// Reglas de splitIntoRecipes del importador estándar; solo se añade la posición de origen.
function splitWordRecipes(string $text): array {
    $lines = explode("\n", $text);
    $recipes = [];
    $currentRecipe = null;
    $prevEmpty = true;

    // Palabras que indican sección dentro de una receta (NO son títulos de receta nueva)
    $sectionKeywords = '/^(INGREDIENTES?|COMPOSICI[OÓ]N|ELABORACI[OÓ]N|PREPARACI[OÓ]N|PASE Y|Para\s+(el|la|los|las)\s+|OTROS\s+INGREDIENTES|CONSERVACI[OÓ]N|TIEMPO\s+DE|PARTIDA|FAMILIA|REFERENCIA|ADMINISTRADOR|PRECIO\s+APROXIMADO|OBSERVACIONES?|SOLUCION\s+PARA|PARA\s+EL\s+MOLDE|RECETAS?\s+BASE|SYMBID|SYMBIO|by\s+Cookin|ASESOR|FECHA:|SERVINGS?:|PRECIO\s+APROX|SUBRECETAS|FICHA\s+SEGURIDAD|ESCANDALLO|AL[EÉ]RGENOS|ÍNDICE|INDICE)/iu';

    $seenTitles = [];
    foreach ($lines as $lineIndex => $line) {
        $trimmed = trim($line);

        // Una línea es título de receta si:
        // 1. Está en MAYÚSCULAS completas (formato chef clásico)
        // 2. No empieza con * ni número
        // 3. No es una sección interna (ELABORACION, INGREDIENTES, etc.)
        // 4. Tiene longitud razonable (>5 chars, <150 chars)
        // Verbos de elaboración en imperativo que NO son títulos de receta
        $elaborationVerbs = '/^(SALPIMENTAR|CORTAR|POCHAR|MEZCLAR|AÑADIR|HERVIR|COCER|FREIR|ENVASAR|COCINAR|TRITURAR|COLAR|ENFRIAR|TEMPLAR|CALENTAR|ATEMPERAR|REALIZAR|SACAMOS|CLAVAMOS|CUBRIMOS|MEZCLAMOS|TEMPLAMOS|REALIZAMOS|NOTA:|COLOCAMOS|REMATAMOS|CALENTAMOS|POCHAMOS|PICAMOS|CORTAMOS|INTRODUCIMOS|LLEVAMOS|MONTAMOS|TOSTAMOS|MACHACAMOS|TRITURAMOS|SALPIMENTAMOS|ENVOLVEMOS|ASAMOS|HERVIMOS|COLAMOS|PONEMOS|DEJAMOS|RESERVAMOS|SERVIMOS|EMPLATAMOS|UNTAR|ESPOLVOREAR|TAMIZAR|BATIR|LAMINAR|ESCURRIR|RENOVAR|PELAR|RACIONAMOS|REENVASAMOS|ENVASAMOS|MARCAMOS|LAMINAMOS|ESCURRIMOS|AHUMAMOS|CLAVAMOS|CUBRIMOS|MEZCLAMOS|REALIZAMOS|CALENTAMOS|REMATAMOS|COLOCAMOS|POCHAMOS|PICAMOS|CORTAMOS|TEMPLAMOS|ATEMPERAR)/iu';

        $isAllCaps = strlen($trimmed) > 5
            && strlen($trimmed) < 150
            && mb_strtoupper($trimmed, 'UTF-8') === $trimmed
            && !preg_match('/^[\d\*\-\x{2022}\(]/u', $trimmed)  // No empieza con paréntesis
            && !preg_match($sectionKeywords, $trimmed)
            && !preg_match($elaborationVerbs, $trimmed)  // No es instrucción de elaboración
            && !in_array($trimmed, $seenTitles)  // No es un título ya visto (evita duplicados)
            && preg_match('/[A-ZÁÉÍÓÚÑ]{3,}/u', $trimmed) // Al menos 3 letras mayúsculas seguidas
            && !preg_match('/[\.:!]$/', $trimmed)  // No termina en punto, dos puntos o exclamación
            && !preg_match('/^NOTA:/iu', $trimmed);  // No es una nota (es instrucción)

        // También título si viene después de línea vacía y tiene formato título normal
        $isTitleCase = $prevEmpty
            && strlen($trimmed) > 3
            && strlen($trimmed) < 120
            && !preg_match('/^[\d\*\-\x{2022}]/u', $trimmed)
            && preg_match('/^[A-ZÁÉÍÓÚÑ]/', $trimmed)
            && !preg_match($sectionKeywords, $trimmed)
            && !preg_match('/^[A-ZÁÉÍÓÚÑ\s,\.]+$/', $trimmed); // No todo mayúsculas (eso ya lo cubre $isAllCaps)

        $isTitle = $isAllCaps || $isTitleCase;

        // Si ya tenemos una receta activa y encontramos un nuevo título en mayúsculas,
        // guardar la receta actual aunque no haya línea vacía previa
        if ($isTitle && $currentRecipe !== null && count($currentRecipe['lines']) > 2) {
            $recipes[] = $currentRecipe;
            $currentRecipe = ['title' => $trimmed, 'lines' => [], 'start_line' => $lineIndex];
            $seenTitles[] = $trimmed;
        } elseif ($isTitle && $currentRecipe === null) {
            $currentRecipe = ['title' => $trimmed, 'lines' => [], 'start_line' => $lineIndex];
            $seenTitles[] = $trimmed;
        } elseif ($currentRecipe !== null) {
            $currentRecipe['lines'][] = $line;
        }

        $prevEmpty = empty($trimmed);
    }
    if ($currentRecipe !== null && count($currentRecipe['lines']) > 2) $recipes[] = $currentRecipe;

    if (empty($recipes)) {
        $recipes[] = ['title' => '', 'lines' => $lines, 'start_line' => 0];
    }

    return $recipes;
}
