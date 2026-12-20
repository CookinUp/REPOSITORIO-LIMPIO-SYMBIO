<?php
// Capturar TODO
ini_set('display_errors', 0);
error_reporting(E_ALL);
ob_start();

function sendError($msg, $code=500) {
    ob_end_clean();
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['error' => $msg]);
    exit;
}

$recipeImportBufferLevel = ob_get_level();
register_shutdown_function(static function () use ($recipeImportBufferLevel): void {
    $err = error_get_last();
    if (!$err || !in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR], true)) {
        return;
    }
    error_log('[RECIPES-V2] '.$err['message'].' en '.basename($err['file']).':'.$err['line']);
    while (ob_get_level() >= $recipeImportBufferLevel) {
        if (!ob_end_clean()) break;
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['error'=>'Error interno al procesar la receta']);
    }
});

require_once __DIR__.'/../config/bootstrap.php';
$user = Auth::authenticate();
Auth::requireActiveLicense($user);
$clientId = (int)($user['clientId'] ?? 0);
$method = $_SERVER['REQUEST_METHOD'];

// ── CONSTANTES ──────────────────────────────────────────────────────────────
if (!defined('GOOGLE_VISION_KEY')) define('GOOGLE_VISION_KEY', getenv('GOOGLE_VISION_KEY') ?: '');
if (!defined('MAX_IMPORT_SIZE')) define('MAX_IMPORT_SIZE', 10 * 1024 * 1024); // 10MB

// ── HELPERS ─────────────────────────────────────────────────────────────────

// ── FUNCIONES MEJORADAS DE PARSING ──────────────────────────────────────────

function normalizeUnit(string $unit, float &$qty): string {
    $u = strtolower(trim($unit));
    if (preg_match('/^g$|^gr\.?$|^grs?\.?$|^gramos?$/', $u)) { $qty = $qty / 1000; return 'Kg.'; }
    if (preg_match('/^kg\.?$|^kgs?\.?$|^kilogramos?$/', $u)) { return 'Kg.'; }
    if (preg_match('/^ml\.?$|^mililitros?$/', $u)) { $qty = $qty / 1000; return 'L.'; }
    if (preg_match('/^cl\.?$|^centilitros?$/', $u)) { $qty = $qty / 100; return 'L.'; }
    if (preg_match('/^dl\.?$/', $u)) { $qty = $qty / 10; return 'L.'; }
    if (preg_match('/^l\.?$|^lt\.?$|^litros?$/', $u)) { return 'L.'; }
    if (preg_match('/^k\.?$|^kgs?\.?$/', $u)) { return 'Kg.'; }
    if (preg_match('/^uds?\.?$|^unidades?$/', $u)) { return 'Unidad'; }
    return ucfirst($u);
}

function parseIngredientLine(string $line): ?array {
    // Detectar si la línea empieza con * (formato chef en mayúsculas)
    $hasBullet = preg_match('/^[\x{2022}\*\-\x{2013}\x{00b7}]+/u', trim($line));

    // Limpiar bullets y asteriscos al inicio
    $clean = preg_replace('/^[\x{2022}\*\-\x{2013}\x{00b7}\t\s]+/u', '', $line);
    $clean = trim($clean);
    if (strlen($clean) < 2) return null;

    $unitPat = 'g|gr|grs|gramos?|kg|kgs|k|kilogramos?|l|lt|litros?|ml|mililitros?|cl|dl|oz|lb|uds?|unidades?|piezas?|cucharadas?|cdas?|cucharaditas?|cdtas?|tazas?|vasos?|ramas?|hojas?|dientes?|cabezas?|latas?|botes?|paquetes?|sobres?|filetes?|lomos?|pechugas?|porciones?';

    // Patrón 1: 500 gr de aceite / 500gr aceite / 1,5 kg de X / 500 GR. DE ACEITE
    if (preg_match('/^(\d+[\.,]?\d*)\s*(' . $unitPat . ')\.?\s+(?:de\s+|del?\s+|DE\s+|DEL?\s+)?(.+)$/i', $clean, $m)) {
        $qty = (float)str_replace(',', '.', $m[1]);
        $unit = normalizeUnit($m[2], $qty);
        $name = trim($m[3]);
        // Limpiar paréntesis de notas como (LIMPIOS), (BASE), (COCINADO)
        $name = preg_replace('/\s*\([^)]*\)\s*$/', '', $name);
        return ['name' => ucfirst(mb_strtolower(trim($name), 'UTF-8')), 'quantity' => $qty, 'unit' => $unit, 'raw' => $line];
    }
    // Patrón 2: ½ kilo de X / 1/2 kilo de X
    if (preg_match('/^(½|¼|¾|1\/2|1\/4|3\/4)\s*(' . $unitPat . ')\.?\s+(?:de\s+|DE\s+)?(.+)$/i', $clean, $m)) {
        $fracMap = ['½'=>0.5,'¼'=>0.25,'¾'=>0.75,'1/2'=>0.5,'1/4'=>0.25,'3/4'=>0.75];
        $qty = $fracMap[$m[1]] ?? 0.5;
        $unit = normalizeUnit($m[2], $qty);
        $name = trim($m[3]);
        return ['name' => ucfirst(mb_strtolower($name, 'UTF-8')), 'quantity' => $qty, 'unit' => $unit, 'raw' => $line];
    }
    // Patrón 3: línea con bullet/asterisco sin cantidad → ingrediente sin cantidad
    // Ej: *SAL-PIMIENTA, *TOMILLO, *LAUREL, • Sal al gusto
    if ($hasBullet && strlen($clean) > 1) {
        // Excluir líneas que son secciones (todo mayúsculas largas o con "ELABORACION")
        if (preg_match('/^(ELABORACI[OÓ]N|PREPARACI[OÓ]N|PASE Y|Para (el|la|los|las))/iu', $clean)) return null;
        // Excluir si parece una instrucción (más de 60 chars y tiene verbos)
        if (strlen($clean) > 60 && preg_match('/\b(AÑADIR|MEZCLAR|COCER|HERVIR|FREIR|CORTAR|POCHAR|TRITURAR|ENVASAR|CALENTAR|COLOCAR)/i', $clean)) return null;
        $name = preg_replace('/\s*\([^)]*\)\s*$/', '', $clean);
        return ['name' => ucfirst(mb_strtolower(trim($name), 'UTF-8')), 'quantity' => 0, 'unit' => 'Kg.', 'raw' => $line];
    }
    return null;
}

function splitIntoRecipes(string $text): array {
    $lines = explode("\n", $text);
    $recipes = [];
    $currentRecipe = null;
    $prevEmpty = true;

    // Palabras que indican sección dentro de una receta (NO son títulos de receta nueva)
    $sectionKeywords = '/^(INGREDIENTES?|COMPOSICI[OÓ]N|ELABORACI[OÓ]N|PREPARACI[OÓ]N|PASE Y|Para\s+(el|la|los|las)\s+|OTROS\s+INGREDIENTES|CONSERVACI[OÓ]N|TIEMPO\s+DE|PARTIDA|FAMILIA|REFERENCIA|ADMINISTRADOR|PRECIO\s+APROXIMADO|OBSERVACIONES?|SOLUCION\s+PARA|PARA\s+EL\s+MOLDE|RECETAS?\s+BASE|SYMBID|SYMBIO|by\s+Cookin|ASESOR|FECHA:|SERVINGS?:|PRECIO\s+APROX|SUBRECETAS|FICHA\s+SEGURIDAD|ESCANDALLO|AL[EÉ]RGENOS|ÍNDICE|INDICE)/iu';

    $seenTitles = [];
    foreach ($lines as $line) {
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
            $currentRecipe = ['title' => $trimmed, 'lines' => []];
            $seenTitles[] = $trimmed;
        } elseif ($isTitle && $currentRecipe === null) {
            $currentRecipe = ['title' => $trimmed, 'lines' => []];
            $seenTitles[] = $trimmed;
        } elseif ($currentRecipe !== null) {
            $currentRecipe['lines'][] = $line;
        }

        $prevEmpty = empty($trimmed);
    }
    if ($currentRecipe !== null && count($currentRecipe['lines']) > 2) $recipes[] = $currentRecipe;

    if (empty($recipes)) {
        $recipes[] = ['title' => '', 'lines' => $lines];
    }

    return $recipes;
}

function parseRecipeBlock(string $title, array $lines): array {
    $recipe = [
        'name' => ucfirst(mb_strtolower($title, 'UTF-8')),
        'portions' => 1,
        'elaboration' => '',
        'ingredients' => [],
    ];

    $mode = 'header';
    $subSection = '';
    $elaborationLines = [];

    foreach ($lines as $rawLine) {
        $line = trim($rawLine);
        if (empty($line)) continue;

        if (preg_match('/(\d+)\s*(pax|personas|raciones|porciones|comensales)/i', $line, $m)) {
            $recipe['portions'] = (int)$m[1];
        }

        if (preg_match('/^Para\s+(el|la|los|las)\s+(.+?):\s*$/i', $line, $m)) {
            if ($mode !== 'elaboration') { $mode = 'ingredients'; $subSection = trim($m[2]); continue; }
        }
        if (preg_match('/^INGREDIENTES?\s*(PARA\s*\d+)?/i', $line)) { $mode = 'ingredients'; $subSection = ''; continue; }
        if (preg_match('/^ELABORACI[OÓ]N\s+DE[L]?\s+(.+)/iu', $line, $m)) { $mode = 'ingredients'; $subSection = trim($m[1]); continue; }
        if (preg_match('/^OTROS\s+INGREDIENTES/i', $line)) { $mode = 'ingredients'; $subSection = 'Otros'; continue; }

        if (preg_match('/^(Elaboraci[oó]n|ELABORACI[OÓ]N\s*$|PREPARACI[OÓ]N|Acabado\s+y\s+Presentaci[oó]n|PASE\s+Y)/iu', $line)) {
            $mode = 'elaboration'; continue;
        }
        if ($mode === 'elaboration' && preg_match('/^Para\s+(el|la|los|las)\s+(.+?):\s*$/i', $line, $m)) {
            $elaborationLines[] = "\n[" . ucfirst($m[2]) . "]";
            continue;
        }

        if ($mode === 'elaboration') {
            $clean = preg_replace('/^\t+/', '', $rawLine);
            if (!empty(trim($clean))) $elaborationLines[] = trim($clean);
            continue;
        }

        $ing = parseIngredientLine($rawLine);
        if ($ing) {
            if ($subSection) $ing['subsection'] = ucfirst(mb_strtolower($subSection, 'UTF-8'));
            $recipe['ingredients'][] = $ing;
        }
    }

    $recipe['elaboration'] = implode("\n", $elaborationLines);
    return $recipe;
}



function callVisionOCR_PDF(string $pdfBase64): string {
    if (!defined('GOOGLE_VISION_KEY') || empty(GOOGLE_VISION_KEY)) return '';

    // Estrategia 1: files:annotate (primeras 5 páginas, más rápido)
    $url = 'https://vision.googleapis.com/v1/files:annotate?key=' . GOOGLE_VISION_KEY;
    $body = json_encode([
        'requests' => [[
            'inputConfig' => ['content' => $pdfBase64, 'mimeType' => 'application/pdf'],
            'features' => [['type' => 'DOCUMENT_TEXT_DETECTION']],
            'pages' => [1, 2, 3, 4, 5]
        ]]
    ]);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT => 45, CURLOPT_SSL_VERIFYPEER => false
    ]);
    $res = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $text = '';
    if ($httpCode === 200) {
        $data = json_decode($res, true);
        foreach ($data['responses'][0]['responses'] ?? [] as $pageResp) {
            $text .= ($pageResp['fullTextAnnotation']['text'] ?? '') . "\n";
        }
    }

    // Si hay texto suficiente, intentar páginas 6-9 también
    if (strlen(trim($text)) > 100) {
        $body2 = json_encode([
            'requests' => [[
                'inputConfig' => ['content' => $pdfBase64, 'mimeType' => 'application/pdf'],
                'features' => [['type' => 'DOCUMENT_TEXT_DETECTION']],
                'pages' => [6, 7, 8, 9]
            ]]
        ]);
        $ch2 = curl_init($url);
        curl_setopt_array($ch2, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body2,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT => 30, CURLOPT_SSL_VERIFYPEER => false
        ]);
        $res2 = curl_exec($ch2);
        $httpCode2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
        curl_close($ch2);
        if ($httpCode2 === 200) {
            $data2 = json_decode($res2, true);
            foreach ($data2['responses'][0]['responses'] ?? [] as $pageResp) {
                $pageText = $pageResp['fullTextAnnotation']['text'] ?? '';
                if (!empty(trim($pageText))) $text .= $pageText . "\n";
            }
        }
    }

    return trim($text);
}


function parseOCRMultiRecipe(string $text): array {
    $lines = explode("\n", $text);
    $n = count($lines);

    // Buscar separadores clave en el texto completo
    $escandalloPos = -1;
    $subrecetasPos = -1;

    for ($i = 0; $i < $n; $i++) {
        $t = trim($lines[$i]);
        if ($escandalloPos < 0 && preg_match('/^ESCANDALLO$/iu', $t)) $escandalloPos = $i;
        if ($subrecetasPos < 0 && preg_match('/^FICHAS\s+DE\s+SUBRECETAS/iu', $t)) $subrecetasPos = $i;
    }

    // Si hay subrecetas (formato Symbio PDF con FICHAS DE SUBRECETAS BASE)
    if ($subrecetasPos > 0) {
        $recipes = [];

        // Ficha principal: desde inicio hasta ESCANDALLO (o hasta FICHAS si no hay ESCANDALLO)
        $mainEnd = $escandalloPos > 0 ? $escandalloPos : $subrecetasPos;
        $mainText = implode("\n", array_slice($lines, 0, $mainEnd));
        $mainRecipe = parseOCRText($mainText);
        if (!empty($mainRecipe['name'])) $recipes[] = $mainRecipe;

        // Subrecetas: desde después de FICHAS DE SUBRECETAS BASE
        $subLines = array_slice($lines, $subrecetasPos + 1);
        $subBlocks = [];
        $currentBlock = [];
        $currentTitle = '';

        foreach ($subLines as $line) {
            $t = trim($line);
            if (empty($t)) continue;

            // Nuevo bloque de subreceta: línea en MAYÚSCULAS que no es sección
            if (mb_strtoupper($t,'UTF-8') === $t && strlen($t) > 5
                && !preg_match('/^(INGREDIENTES?|ELABORACI[OÓ]N|COMPOSICI[OÓ]N|ESCANDALLO|AL[EÉ]RGENOS|PASO\s+\d|MISE\s+EN\s+PLACE)/iu', $t)
                && !preg_match('/^[\d\s€%\/\.,]+$/', $t)
                && preg_match('/[A-ZÁÉÍÓÚÑ]{3,}/u', $t)
                && !preg_match('/^(CANTIDAD|COSTE|TOTAL|RATIO|PVP|MARGEN|Contiene|Puede)/iu', $t)) {
                if (!empty($currentBlock) && !empty($currentTitle)) {
                    $subBlocks[] = ['title'=>$currentTitle, 'lines'=>$currentBlock];
                }
                $currentTitle = $t;
                $currentBlock = [$line];
            } else {
                $currentBlock[] = $line;
            }
        }
        if (!empty($currentBlock) && !empty($currentTitle)) {
            $subBlocks[] = ['title'=>$currentTitle, 'lines'=>$currentBlock];
        }

        foreach ($subBlocks as $block) {
            $blockText = implode("\n", $block['lines']);
            if (preg_match('/(INGREDIENTES?|COMPOSICI[OÓ]N)/iu', $blockText)
                && preg_match('/ELABORACI[OÓ]N/iu', $blockText)) {
                $r = parseOCRText($blockText);
                $cleanTitle = preg_replace('/^\[[^\]]+\]\s*/', '', $block['title']);
                $r['name'] = ucfirst(mb_strtolower(trim($cleanTitle),'UTF-8'));
                if (!empty($r['name'])) $recipes[] = $r;
            }
        }

        return empty($recipes) ? [parseOCRText($mainText)] : $recipes;
    }

    // Sin subrecetas: usar parseOCRText normal
    // Si hay ESCANDALLO, cortar antes
    if ($escandalloPos > 0) {
        $mainText = implode("\n", array_slice($lines, 0, $escandalloPos));
        return [parseOCRText($mainText)];
    }

    // Estrategia genérica: múltiples bloques INGREDIENTES
    $ingPositions = [];
    for ($i = 0; $i < $n; $i++) {
        $t = trim($lines[$i]);
        if (preg_match('/^(INGREDIENTES?\s*(\(KG\.?\))?|COMPOSICI[OÓ]N)$/iu', $t)) $ingPositions[] = $i;
    }
    if (count($ingPositions) <= 1) return [parseOCRText($text)];

    $recipes = [];
    for ($b = 0; $b < count($ingPositions); $b++) {
        $ingPos = $ingPositions[$b];
        $nextIngPos = isset($ingPositions[$b+1]) ? $ingPositions[$b+1] : $n;
        $blockLines = array_slice($lines, max(0,$ingPos-2), $nextIngPos - max(0,$ingPos-2));
        $blockText = implode("\n", $blockLines);
        if (preg_match('/ELABORACI[OÓ]N/iu', $blockText)) {
            $r = parseOCRText($blockText);
            if (!empty($r['name'])) $recipes[] = $r;
        }
    }
    return empty($recipes) ? [parseOCRText($text)] : $recipes;
}

function parseOCRText(string $text): array {
    // Cortar en marcadores de fin de receta
    $cutMarkers = '/^(NON FOOD ITEMS|P[AÁ]GINA\s+\d|SYMBIO\s+by|by C Cookin|lunes,|martes,|mi[eé]rcoles,|jueves,|viernes,|s[aá]bado,|domingo,)/iu';
    $textLines = explode("\n", $text);
    $cutAt = count($textLines);
    foreach ($textLines as $i => $line) {
        if (preg_match($cutMarkers, trim($line))) { $cutAt = $i; break; }
    }
    $text = implode("\n", array_slice($textLines, 0, $cutAt));

    $lines = array_values(array_filter(array_map('trim', explode("\n", $text))));
    $skipPatterns = '/^(SYMBID|RECETAS?\s+BASE|by\s+Cookin|REFERENCIA|FAMILIA|PARTIDA|ADMINISTRADOR|CATEGORIA|SALSAS?|P\.\s*Bruto|P\.\s*Neto|Formato|Cantidad\s+resultante|Chitec|Navarr|AL[EÉ]RGENOS?|Gluten|Crust[aá]ceos|F\.cascara|Apio|Mostaza|S[eé]samo|Altramuces|Sulfitos|Moluscos|Huevos|Pescado|Cacahuete|Soja|Leche|FECHA:|SERVINGS?:|PRECIO\s+APROX|CONSERVACI[OÓ]N|TIEMPO\s+DE|Asesor[ií]a|By\s+Rafa|By\s+[A-Z]|Cookin|COOKIN|P[AÁ]GINA|lunes|martes|mi[eé]rcoles|jueves|viernes|s[aá]bado|domingo|CANTIDAD\s+NETA|KILOS|NOTAS\s+DE|INFORMACI[OÓ]N\s+SOBRE|FICHA\s+SEGURIDAD|NON\s+FOOD|SYMBIO|APPCC|CONTIENE:|GLUTEN|L[AÁ]CTEOS|LACTEOS|SOLUCION\s+PARA|OBSERVACIONES?:|©|http|TIEMPO\s+MEDIO|Tiempo\s+hombre|Tiempo\s+de\s+envasado|Tiempo\s+de\s+abatidor|Tipo\s+de\s+elaboraci|Conservaci[oó]n:|P&G|HUB\b|ESCANDALLO|AL[EÉ]RGENOS\s+PRESENTES|Contiene:|Puede\s+contener:|FICHAS\s+DE\s+SUBRECETAS|TOTAL\s+INGREDIENTES|COSTE\s+TOTAL|COSTE\/PERSONA|RATIO\s+COSTE|PVP|MARGEN\s+BRUTO|Cantidad\s+neta\s+obtenida|Familia:|Fecha:|Cliente:|FICHA\s+T[EÉ]CNICA\s+COMPLETA|RECETA\s+CON\s+COSTES|metro\s+GRUPO|GRUPO\s+metro|BEACH|Looknup|SYMBIO\s+by\s+Cookin|COSTE\s+TOTAL|CANTIDAD\s+NETA|COSTE\/KG|TOTAL\s+ESCANDALLO)/iu';

    $recipe = ['name'=>'','portions'=>1,'elaboration'=>'','ingredients'=>[],'raw_text'=>$text];

    // Detectar formato dos columnas (INGREDIENTES y ELABORACION en líneas consecutivas)
    $ingLineIdx = -1; $elabLineIdx = -1;
    foreach ($lines as $i => $line) {
        if (preg_match('/^(INGREDIENTES?|COMPOSICI[OÓ]N)$/iu', $line)) $ingLineIdx = $i;
        if (preg_match('/^ELABORACI[OÓ]N$/iu', $line)) $elabLineIdx = $i;
    }
    $twoColumns = ($ingLineIdx >= 0 && $elabLineIdx >= 0 && abs($ingLineIdx - $elabLineIdx) <= 2);

    // Nombre: primera línea en MAYÚSCULAS que no sea metadata
    foreach ($lines as $line) {
        if (strlen($line) > 5 && !preg_match($skipPatterns, $line)
            && !preg_match('/^(Ingredientes?|Composici[oó]n|Elaboraci[oó]n|INGREDIENTES?|COMPOSICI[OÓ]N|ELABORACI[OÓ]N)/iu', $line)
            && mb_strtoupper($line, 'UTF-8') === $line
            && preg_match('/[A-ZÁÉÍÓÚÑ]{3,}/u', $line)) {
            $recipe['name'] = ucfirst(mb_strtolower($line, 'UTF-8')); break;
        }
    }
    if (empty($recipe['name'])) {
        foreach ($lines as $line) {
            if (strlen($line) > 5 && !preg_match($skipPatterns, $line)
                && !preg_match('/^(Ingredientes?|Elaboraci[oó]n)/iu', $line)) {
                $recipe['name'] = ucfirst(mb_strtolower($line, 'UTF-8')); break;
            }
        }
    }

    // Porciones
    foreach ($lines as $line) {
        if (preg_match('/(\d+)\s*(pax|personas|raciones|porciones|comensales)/i', $line, $m)) {
            $recipe['portions'] = (int)$m[1]; break;
        }
    }

    $mode = 'header'; $ingNames = []; $quantities = []; $elaborationLines = [];
    $unitWords = ['gramos','mililitros','litros','kilos','kg','gr','g','ml','l','unidades','piezas','cucharadas','tazas'];

    foreach ($lines as $line) {
        if (preg_match('/^(Ingredientes?|Composici[oó]n)$/i', $line)) { $mode = 'ingredients'; continue; }
        if (preg_match('/^Elaboraci[oó]n$/i', $line)) { $mode = 'elaboration'; continue; }
        if (preg_match('/^(INGREDIENTES?\s*(\(KG\.?\))?|COMPOSICI[OÓ]N|ELABORACI[OÓ]N)$/iu', $line)) {
            $mode = preg_match('/INGREDIENTES?/iu', $line) ? 'ingredients' : 'elaboration'; continue;
        }
        // PASO N: → siempre elaboración (ANTES del skip para que no se filtre)
        if (preg_match('/^PASO\s+\d+[:\.]?/iu', $line)) {
            $elaborationLines[] = $line; $mode = 'elaboration'; continue;
        }
        // Paso numerado con texto → elaboración
        if (preg_match('/^\d+[\)\.]\s+\S/i', $line)) {
            $elaborationLines[] = $line; $mode = 'elaboration'; continue;
        }
        // Paso solo sin texto → no cambia modo en ingredients
        if (preg_match('/^\d+[\)\.]\s*$/i', $line)) {
            if ($mode === 'elaboration') { $elaborationLines[] = $line; }
            continue;
        }

        if (preg_match($skipPatterns, $line)) continue;
        if (preg_match('/^[A-Z]\s*$/', $line)) continue;
        // Filtrar líneas de metadata con guión o bullet en modo header
        if ($mode === 'header' && preg_match('/^[-\x{2022}\x{25aa}\x{25cf}\x{2013}]/u', $line)) continue;

        // Formato dos columnas: ingrediente con cantidad decimal + nombre sin unidad en elaboración
        if ($mode === 'elaboration' && preg_match('/^(\d+[\.,]\d+)\s+([A-Za-záéíóúñÁÉÍÓÚÑ][^\d]{2,})$/u', $line, $im2)) {
            $qty2 = (float)str_replace(',', '.', $im2[1]);
            $ingName2 = trim($im2[2]);
            if ($qty2 > 0 && $qty2 < 100 && strlen($ingName2) > 2) {
                $recipe['ingredients'][] = ['name'=>ucfirst(mb_strtolower($ingName2,'UTF-8')),'quantity'=>$qty2,'unit'=>'Kg.','matched'=>false];
                continue;
            }
        }

        if ($mode === 'elaboration') {
            // Si es una cantidad sola en modo elaboración (formato dos columnas), añadir a quantities
            if (preg_match('/^(\d+[\.,]?\d*)\s*(kg|gr|g|ml|l|lt|kilos?|gramos?|litros?|mililitros?)\.?$/i', $line, $qm)) {
                $qty2 = (float)str_replace(',', '.', $qm[1]);
                $unit2 = strtolower($qm[2]);
                if (in_array($unit2,['g','gr','gramos'])) { $qty2/=1000; $unit2='Kg.'; }
                elseif (in_array($unit2,['kg','kilos'])) { $unit2='Kg.'; }
                elseif (in_array($unit2,['ml','mililitros'])) { $qty2/=1000; $unit2='L.'; }
                elseif (in_array($unit2,['l','lt','litros'])) { $unit2='L.'; }
                else { $unit2='Kg.'; }
                $quantities[] = ['value'=>$qty2,'unit'=>$unit2];
                continue;
            }
            // Continuación de elaboración
            if (!empty($elaborationLines) && !preg_match('/^\d+[\.,]?\d*$/', $line) && !in_array(strtolower($line), $unitWords)) {
                $elaborationLines[count($elaborationLines)-1] .= ' ' . $line;
            }
            continue;
        }

        // Patrón 1: cantidad + unidad + nombre (ej: "0,070 KG HUEVO", "1,5 L AGUA")
        if (preg_match('/^(\d+[\.,]?\d*)\s*(kg|gr|g|ml|l|lt|kilos?|gramos?|litros?|mililitros?)\.?\s+(.+)$/i', $line, $m) && !empty(trim($m[3]))) {
            $qty = (float)str_replace(',', '.', $m[1]);
            $unit = strtolower($m[2]);
            $ingName = trim($m[3]);
            if (in_array($unit,['g','gr','gramos','gramo'])) { $qty/=1000; $unit='Kg.'; }
            elseif (in_array($unit,['kg','kilos','kilo'])) { $unit='Kg.'; }
            elseif (in_array($unit,['ml','mililitros','mililitro'])) { $qty/=1000; $unit='L.'; }
            elseif (in_array($unit,['l','lt','litros','litro'])) { $unit='L.'; }
            else { $unit='Kg.'; }
            // Limpiar paréntesis del nombre
            $ingName = preg_replace('/\s*\([^)]*\)\s*$/', '', $ingName);
            if (mb_strtolower($ingName,'UTF-8') !== mb_strtolower($recipe['name'],'UTF-8')) {
                $recipe['ingredients'][] = ['name'=>ucfirst(mb_strtolower(trim($ingName),'UTF-8')),'quantity'=>$qty,'unit'=>$unit,'raw'=>$line];
            }
            continue;
        }
        // Patrón 1b: cantidad decimal + nombre sin unidad (ej: "0,450 Aceite de oliva")
        if (preg_match('/^(\d+[\.,]\d+)\s+([A-Za-záéíóúñÁÉÍÓÚÑ][^\d]{2,})$/u', $line, $m1b)) {
            $qty1b = (float)str_replace(',', '.', $m1b[1]);
            $ingName1b = trim($m1b[2]);
            if ($qty1b > 0 && $qty1b < 100 && strlen($ingName1b) > 2) {
                $ingName1b = preg_replace('/\s*\([^)]*\)\s*$/', '', $ingName1b);
                if (mb_strtolower($ingName1b,'UTF-8') !== mb_strtolower($recipe['name'],'UTF-8')) {
                    $recipe['ingredients'][] = ['name'=>ucfirst(mb_strtolower(trim($ingName1b),'UTF-8')),'quantity'=>$qty1b,'unit'=>'Kg.','matched'=>false];
                }
                continue;
            }
        }
        // Patrón 2: cantidad sola con unidad (ej: "1 Kg", "1000 ml", "60 GR")
        if (preg_match('/^(\d+[\.,]?\d*)\s*(kg|gr|g|ml|l|lt|kilos?|gramos?|litros?|mililitros?)\.?\b(.*)$/i', $line, $m)) {
            $qty = (float)str_replace(',', '.', $m[1]);
            $unit = strtolower($m[2]);
            if (in_array($unit,['g','gr','gramos','gramo'])) { $qty/=1000; $unit='Kg.'; }
            elseif (in_array($unit,['kg','kilos','kilo'])) { $unit='Kg.'; }
            elseif (in_array($unit,['ml','mililitros','mililitro'])) { $qty/=1000; $unit='L.'; }
            elseif (in_array($unit,['l','lt','litros','litro'])) { $unit='L.'; }
            else { $unit='Kg.'; }
            $quantities[] = ['value'=>$qty,'unit'=>$unit];
            continue;
        }

        // Nombre de ingrediente (MAYÚSCULAS, sin números)
        if (mb_strtoupper($line,'UTF-8') === $line && strlen($line) > 2 && !preg_match('/^\d/', $line)) {
            // No añadir si es el mismo que el nombre de la receta
            if (mb_strtolower($line,'UTF-8') !== mb_strtolower($recipe['name'],'UTF-8')) {
                $ingNames[] = $line;
            }
            continue;
        }
    }

    // Emparejar ingredientes con cantidades
    $validQty = array_values(array_filter($quantities, fn($q) => $q['value'] > 0));
    foreach ($ingNames as $i => $ingName) {
        $qty = isset($validQty[$i]) ? $validQty[$i]['value'] : 0;
        $unit = isset($validQty[$i]) ? $validQty[$i]['unit'] : 'Kg.';
        $recipe['ingredients'][] = [
            'name' => ucfirst(mb_strtolower($ingName, 'UTF-8')),
            'quantity' => $qty, 'unit' => $unit, 'raw' => $ingName
        ];
    }

    $recipe['elaboration'] = implode("\n", $elaborationLines);
    if (empty($recipe['ingredients']) && empty(trim($recipe['elaboration']))) $recipe['elaboration'] = $text;
    return $recipe;
}

function callVisionOCR(string $base64Image): string {
    if (!defined('GOOGLE_VISION_KEY') || empty(GOOGLE_VISION_KEY)) return '';
    $url = 'https://vision.googleapis.com/v1/images:annotate?key=' . GOOGLE_VISION_KEY;
    $body = json_encode(['requests' => [['image' => ['content' => $base64Image], 'features' => [['type' => 'DOCUMENT_TEXT_DETECTION', 'maxResults' => 1]]]]]);
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_TIMEOUT => 60, CURLOPT_SSL_VERIFYPEER => false]);
    $res = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);
    if ($curlErr) {
        error_log("Vision curl error: $curlErr");
        return "VISION_CURL_ERROR: $curlErr";
    }
    if ($httpCode !== 200) {
        error_log("Vision HTTP $httpCode: $res");
        $errData = json_decode($res, true);
        $errMsg = isset($errData['error']['message']) ? $errData['error']['message'] : substr($res, 0, 300);
        return "VISION_HTTP_ERROR: $httpCode - $errMsg";
    }
    $data = json_decode($res, true);
    if (isset($data['error'])) {
        error_log("Vision API error: " . json_encode($data['error']));
        return "VISION_API_ERROR: " . json_encode($data['error']);
    }
    if (isset($data['responses'][0]['error'])) {
        return "VISION_RESPONSE_ERROR: " . json_encode($data['responses'][0]['error']);
    }
    return $data['responses'][0]['fullTextAnnotation']['text']
        ?? $data['responses'][0]['textAnnotations'][0]['description']
        ?? '';
}

// Para PDFs: convertir primera página a imagen usando GD si está disponible
function pdfFirstPageToBase64(string $pdfPath): string {
    // Intentar con Imagick si está disponible
    if (class_exists('Imagick')) {
        try {
            $im = new Imagick();
            $im->setResolution(150, 150);
            $im->readImage($pdfPath . '[0]'); // Primera página
            $im->setImageFormat('jpeg');
            $im->setImageCompressionQuality(85);
            $jpeg = $im->getImageBlob();
            $im->destroy();
            if ($jpeg) return base64_encode($jpeg);
        } catch (Exception $e) {
            error_log("Imagick error: " . $e->getMessage());
        }
    }
    // Sin Imagick: enviar el PDF directamente a Vision (soporta PDF)
    return base64_encode(file_get_contents($pdfPath));
}

function extractTextFromFile(string $tmpPath, string $mime, string $ext): string {
    // TXT
    if ($mime === 'text/plain' || $ext === 'txt') return file_get_contents($tmpPath);

    // DOCX — es un ZIP, leer word/document.xml
    if ($ext === 'docx' || $mime === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') {
        $zip = new ZipArchive();
        if ($zip->open($tmpPath) === true) {
            $xml = $zip->getFromName('word/document.xml');
            $zip->close();
            if ($xml) {
                $xml = preg_replace('/<w:br[^>]*\/>/', "\n", $xml);
                $xml = preg_replace('/<\/w:p>/', "\n", $xml);
                return strip_tags($xml);
            }
        }
    }

    // XLSX — leer xl/worksheets/sheet1.xml con soporte para celdas combinadas y formato receta
    if ($ext === 'xlsx' || $mime === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') {
        $zip = new ZipArchive();
        if ($zip->open($tmpPath) === true) {
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            $sharedStrings = [];
            if ($sharedXml) {
                preg_match_all('/<t[^>]*>([^<]*)<\/t>/', $sharedXml, $m);
                $sharedStrings = $m[1];
            }
            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            $zip->close();
            if ($sheetXml) {
                // Extraer todas las celdas con referencia
                preg_match_all('/<c[^>]*\sr="([A-Z]+)(\d+)"[^>]*(?:t="([^"]*)")?[^>]*>(?:.*?<v>([^<]*)<\/v>)?<\/c>/s', $sheetXml, $cells, PREG_SET_ORDER);
                $grid = [];
                $maxSharedIdx = count($sharedStrings) - 1;
                foreach ($cells as $cell) {
                    $col = $cell[1]; $row = (int)$cell[2]; $type = $cell[3]; $val = $cell[4];
                    if ($val === '') continue;
                    if ($type === 's') {
                        // Shared string explícito
                        $idx = (int)$val;
                        $val = $sharedStrings[$idx] ?? '';
                    } elseif ($type === '' && is_numeric($val) && (int)$val == $val && (int)$val >= 0 && (int)$val <= $maxSharedIdx) {
                        // Puede ser índice de shared string (entero en rango válido)
                        // Solo si el valor es entero y está en rango de shared strings
                        $idx = (int)$val;
                        $resolved = $sharedStrings[$idx] ?? null;
                        // Si el shared string resuelto no es numérico, es un índice
                        if ($resolved !== null && !is_numeric($resolved)) {
                            $val = $resolved;
                        }
                        // Si es numérico o no resuelve, mantener como número
                    }
                    if ($val !== '') $grid[$row][$col] = $val;
                }
                if (empty($grid)) return '';

                // Detectar cabecera con INGREDIENTES/NOMBRE/CANTIDAD
                $headerRow = null; $nameCol = null; $qtyCol = null; $unitCol = null;
                $elaborationRow = null;
                foreach ($grid as $rowNum => $cols) {
                    foreach ($cols as $col => $val) {
                        $vUp = mb_strtoupper(trim($val), 'UTF-8');
                        if (in_array($vUp, ['INGREDIENTES','NOMBRE','INGREDIENT','PRODUCTO'])) { $headerRow = $rowNum; $nameCol = $col; }
                        if (in_array($vUp, ['CANTIDAD','CANT','QTY','GRAMOS','PESO'])) { $headerRow = $rowNum; $qtyCol = $col; }
                        if (in_array($vUp, ['UD','UDS','UNIDAD','UNIDADES','UNIT'])) { $unitCol = $col; }
                        if (in_array($vUp, ['ELABORACIÓN','ELABORACION','PREPARACIÓN','PREPARACION'])) { $elaborationRow = $rowNum; }
                    }
                }

                // Sin cabecera estructurada → texto plano
                if ($headerRow === null) {
                    $text = '';
                    foreach ($grid as $rowNum => $cols) { $text .= implode("\t", $cols) . "\n"; }
                    return $text;
                }

                // Nombre de receta: primera celda de texto antes de la cabecera
                $recipeName = '';
                foreach ($grid as $rowNum => $cols) {
                    if ($rowNum >= $headerRow) break;
                    foreach ($cols as $val) {
                        if (strlen(trim($val)) > 3 && !is_numeric($val)) { $recipeName = trim($val); break 2; }
                    }
                }
                // Fallback: primer shared string que parezca nombre
                if (empty($recipeName)) {
                    $skipWords = ['INGREDIENTES','CANTIDAD','UD','OBSERVACIONES','ELABORACIÓN','ELABORACION','NOMBRE','CANT'];
                    foreach ($sharedStrings as $s) {
                        if (strlen($s) > 3 && !in_array(mb_strtoupper(trim($s),'UTF-8'), $skipWords)) { $recipeName = $s; break; }
                    }
                }

                $text = ($recipeName ? $recipeName . "\n" : '') . "INGREDIENTES\n";
                $endRow = $elaborationRow ?? PHP_INT_MAX;
                foreach ($grid as $rowNum => $cols) {
                    if ($rowNum <= $headerRow) continue;
                    if ($rowNum >= $endRow) break;
                    $ingName = ($nameCol && isset($cols[$nameCol])) ? $cols[$nameCol] : '';
                    if (empty($ingName)) { foreach ($cols as $col => $val) { if (!is_numeric($val) && strlen($val) > 1) { $ingName = $val; break; } } }
                    if (empty($ingName)) continue;
                    $qty = ($qtyCol && isset($cols[$qtyCol])) ? $cols[$qtyCol] : '';
                    if (empty($qty)) { foreach ($cols as $col => $val) { if (is_numeric($val) && $col !== $nameCol) { $qty = $val; break; } } }
                    $unit = ($unitCol && isset($cols[$unitCol])) ? $cols[$unitCol] : '';
                    if ($qty && $unit) $text .= "* $qty $unit de $ingName\n";
                    elseif ($qty) $text .= "* $qty $ingName\n";
                    else $text .= "* $ingName\n";
                }
                if ($elaborationRow !== null) {
                    $text .= "ELABORACION\n";
                    foreach ($grid as $rowNum => $cols) {
                        if ($rowNum <= $elaborationRow) continue;
                        foreach ($cols as $val) { if (strlen(trim($val)) > 5) $text .= trim($val) . "\n"; }
                    }
                }
                return $text;
            }
        }
    }

    // XLS — formato binario, usar Vision OCR como fallback
    if ($ext === 'xls') {
        // Intentar leer como texto plano (funciona para algunos XLS simples)
        $raw = file_get_contents($tmpPath);
        $text = '';
        preg_match_all('/[\x20-\x7E\xC0-\xFF]{4,}/', $raw, $m);
        $text = implode(' ', $m[0]);
        if (strlen($text) > 50) return $text;
    }

    // Imágenes — Google Vision OCR (JPG, PNG, WEBP funcionan bien)
    if (in_array($ext, ['jpg','jpeg','png','webp'])) {
        $base64 = base64_encode(file_get_contents($tmpPath));
        return callVisionOCR($base64);
    }

    // PDF — usar files:annotate de Vision API que soporta PDFs directamente
    if ($ext === 'pdf') {
        // Primero intentar pdftotext si está disponible (más rápido)
        $output = [];
        $ret = 1;
        if (function_exists('exec')) {
            exec("pdftotext -layout " . escapeshellarg($tmpPath) . " - 2>/dev/null", $output, $ret);
        }
        if ($ret === 0 && trim(implode("\n", $output)) !== '') {
            return implode("\n", $output);
        }
        // Fallback: Google Vision files:annotate (soporta PDFs nativamente)
        $pdfBase64 = base64_encode(file_get_contents($tmpPath));
        return callVisionOCR_PDF($pdfBase64);
    }

    return '';
}

function parseRecipeText(string $text): array {
    $blocks = splitIntoRecipes($text);

    if (count($blocks) === 1) {
        $block = $blocks[0];
        $recipe = parseRecipeBlock($block['title'], $block['lines']);
        $recipe['raw_text'] = $text;
        $recipe['recipes_count'] = 1;
        // Si no se detectaron ingredientes ni elaboración, poner el texto completo en elaboración
        // para que el usuario pueda editarlo manualmente en el modal
        if (empty($recipe['ingredients']) && empty(trim($recipe['elaboration']))) {
            $recipe['elaboration'] = $text;
        }
        return $recipe;
    }

    // Múltiples recetas — devolver la primera y lista de todas
    $recipes = [];
    foreach ($blocks as $block) {
        $recipes[] = parseRecipeBlock($block['title'], $block['lines']);
    }
    $first = $recipes[0];
    $first['raw_text'] = $text;
    $first['recipes_count'] = count($recipes);
    $first['all_recipes'] = $recipes;
    return $first;
}

function parseRecipeText_OLD(string $text): array {
    $lines = array_filter(array_map('trim', explode("\n", $text)));
    $lines = array_values($lines);

    $recipe = [
        'name' => '',
        'portions' => 1,
        'elaboration' => '',
        'ingredients' => [],
        'raw_text' => $text
    ];

    // Detectar nombre — primera línea no vacía que no sea un ingrediente
    foreach ($lines as $i => $line) {
        if (strlen($line) > 3 && strlen($line) < 100 && !preg_match('/^\d/', $line)) {
            $recipe['name'] = ucfirst(strtolower($line));
            break;
        }
    }

    // Detectar porciones
    foreach ($lines as $line) {
        if (preg_match('/(\d+)\s*(pax|personas|raciones|porciones|comensales)/i', $line, $m)) {
            $recipe['portions'] = (int)$m[1];
            break;
        }
    }

    // Detectar ingredientes — líneas con cantidad + unidad + nombre
    $unitPatterns = 'g|gr|gramos?|kg|kilogramos?|l|lt|litros?|ml|mililitros?|cl|dl|kg|oz|lb|unidades?|uds?|piezas?|cucharadas?|cdas?|cucharaditas?|cdtas?|tazas?|vasos?|puñados?|ramas?|hojas?|dientes?|cabezas?|latas?|botes?|paquetes?|sobres?|rebanadas?|filetes?|lomos?|pechugas?';
    $ingredientPattern = '/^(\d+[\.,]?\d*)\s*(' . $unitPatterns . ')\.?\s+(.+)$/i';
    $ingredientPattern2 = '/^(.+?)\s*[:\-–]\s*(\d+[\.,]?\d*)\s*(' . $unitPatterns . ')\.?$/i';

    $elaborationLines = [];
    $inIngredients = false;
    $inElaboration = false;

    foreach ($lines as $line) {
        // Detectar sección ingredientes
        if (preg_match('/^(ingredientes?|composici[oó]n|escandallo|materias?\s*primas?)/i', $line)) {
            $inIngredients = true; $inElaboration = false; continue;
        }
        // Detectar sección elaboración
        if (preg_match('/^(elaboraci[oó]n|preparaci[oó]n|m[eé]todo|procedimiento|pasos?|instrucciones?)/i', $line)) {
            $inElaboration = true; $inIngredients = false; continue;
        }

        if ($inElaboration) {
            $elaborationLines[] = $line;
            continue;
        }

        // Intentar parsear como ingrediente
        if (preg_match($ingredientPattern, $line, $m)) {
            $qty = (float)str_replace(',', '.', $m[1]);
            $unit = strtolower($m[2]);
            $name = trim($m[3]);
            // Normalizar unidad a kg/l
            $qtyNorm = $qty;
            $unitNorm = $unit;
            if (preg_match('/^g$|^gr$|^gramos?$/i', $unit)) { $qtyNorm = $qty / 1000; $unitNorm = 'Kg.'; }
            elseif (preg_match('/^kg$|^kilogramos?$/i', $unit)) { $unitNorm = 'Kg.'; }
            elseif (preg_match('/^ml$|^mililitros?$/i', $unit)) { $qtyNorm = $qty / 1000; $unitNorm = 'L.'; }
            elseif (preg_match('/^cl$|^centilitros?$/i', $unit)) { $qtyNorm = $qty / 100; $unitNorm = 'L.'; }
            elseif (preg_match('/^l$|^lt$|^litros?$/i', $unit)) { $unitNorm = 'L.'; }
            else { $unitNorm = ucfirst($unit); }

            $recipe['ingredients'][] = [
                'name' => ucfirst(strtolower($name)),
                'quantity' => $qtyNorm,
                'unit' => $unitNorm,
                'raw' => $line
            ];
        } elseif (preg_match($ingredientPattern2, $line, $m)) {
            $name = trim($m[1]);
            $qty = (float)str_replace(',', '.', $m[2]);
            $unit = strtolower($m[3]);
            $recipe['ingredients'][] = [
                'name' => ucfirst(strtolower($name)),
                'quantity' => $qty,
                'unit' => ucfirst($unit),
                'raw' => $line
            ];
        } elseif ($inIngredients && strlen($line) > 2) {
            // Línea en sección ingredientes sin formato reconocido
            $recipe['ingredients'][] = [
                'name' => ucfirst(strtolower($line)),
                'quantity' => 0,
                'unit' => 'Kg.',
                'raw' => $line
            ];
        }
    }

    $recipe['elaboration'] = implode("\n", $elaborationLines);

    return $recipe;
}

function matchProducts(array $ingredients, int $clientId): array {
    foreach ($ingredients as &$ing) {
        if (empty($ing['name'])) continue;
        // Buscar por palabras clave (mínimo 4 chars) para evitar falsos positivos
        $searchName = $ing['name'];
        // Extraer palabras significativas (>3 chars, no artículos)
        $stopWords = ['de', 'del', 'la', 'el', 'los', 'las', 'con', 'sin', 'para', 'por', 'una', 'uno'];
        $words = array_filter(explode(' ', mb_strtolower($searchName, 'UTF-8')),
            fn($w) => strlen($w) > 3 && !in_array($w, $stopWords));

        $product = null;
        // Buscar por nombre completo primero
        $product = Database::get(
            "SELECT id, name, unit, real_unit_cost FROM products WHERE (client_id=? OR client_id IS NULL) AND is_active=1 AND LOWER(name) LIKE ? ORDER BY client_id DESC LIMIT 1",
            [$clientId, '%' . mb_strtolower($searchName, 'UTF-8') . '%']
        );
        // Si no encuentra, buscar por primera palabra significativa más larga
        if (!$product && !empty($words)) {
            usort($words, fn($a,$b) => strlen($b) - strlen($a)); // Ordenar por longitud desc
            $mainWord = reset($words);
            if (strlen($mainWord) >= 4) {
                $product = Database::get(
                    "SELECT id, name, unit, real_unit_cost FROM products WHERE (client_id=? OR client_id IS NULL) AND is_active=1 AND LOWER(name) LIKE ? ORDER BY client_id DESC LIMIT 1",
                    [$clientId, '%' . $mainWord . '%']
                );
                // Verificar que el match es razonable (no demasiado diferente)
                if ($product) {
                    $productNameLower = mb_strtolower($product['name'], 'UTF-8');
                    $ingNameLower = mb_strtolower($searchName, 'UTF-8');
                    // Rechazar si el nombre del producto es muy diferente al ingrediente
                    similar_text($ingNameLower, $productNameLower, $similarity);
                    if ($similarity < 30) $product = null; // Menos del 30% similar → descartar
                }
            }
        }
        if ($product) {
            $ing['product_id'] = $product['id'];
            $ing['product_name'] = $product['name'];
            $ing['unit_cost'] = $product['real_unit_cost'] ?? 0;
            $ing['matched'] = true;
        } else {
            $ing['product_id'] = null;
            $ing['matched'] = false;
        }
    }
    return $ingredients;
}



// ── ENDPOINT PRINCIPAL ───────────────────────────────────────────────────────
if ($method === 'GET') { Response::error('Método no permitido',405); }

if ($method === 'POST') {
    $action = $_GET['action'] ?? 'parse';

    // ── PARSE: recibir archivo y extraer receta ──
    if ($action === 'parse') {
        if (empty($_FILES['file'])) Response::error('No se recibió ningún archivo', 400);
        $file = $_FILES['file'];
        if ($file['size'] > MAX_IMPORT_SIZE) Response::error('Archivo demasiado grande (máx 10MB)', 400);

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $mime = $file['type'];
        $allowed = ['pdf','docx','doc','xlsx','xls','txt','jpg','jpeg','png','webp'];
        if (!in_array($ext, $allowed)) Response::error("Formato no soportado: .$ext", 400);

        // Extraer texto
        $text = extractTextFromFile($file['tmp_name'], $mime, $ext);
        if (empty(trim($text))) Response::error('No se pudo extraer texto del archivo. Prueba con otro formato.', 422);

        // Parsear receta — OCR para imágenes/PDFs, parser normal para DOCX/TXT
        $isOCR = in_array($ext, ['jpg','jpeg','png','webp','pdf','gif','tiff']);
        // Para OCR (PDF/imagen): usar parseOCRMultiRecipe
        if ($isOCR) {
            $allOcrRecipes = [];
            if ($ext === 'pdf') {
                require_once __DIR__.'/StandardPdfRecipe.php';
                $allOcrRecipes = parseStandardLayoutPdf($text);
            }
            if (!$allOcrRecipes) $allOcrRecipes = parseOCRMultiRecipe($text);
            if (count($allOcrRecipes) > 1) {
                foreach ($allOcrRecipes as &$r) {
                    $r['ingredients'] = matchProducts($r['ingredients'], $clientId);
                }
                unset($r);
                Response::success(['success'=>true,'message'=>count($allOcrRecipes).' recetas extraídas correctamente','recipes'=>$allOcrRecipes,'recipe'=>$allOcrRecipes[0]]);
                exit;
            }
            $recipe = $allOcrRecipes[0];
        } else {
            $recipe = parseRecipeText($text);
        }

        // Matching con catálogo
        $recipe['ingredients'] = matchProducts($recipe['ingredients'], $clientId);

        Response::success(['recipe' => $recipe, 'text_length' => strlen($text)], 'Receta extraída correctamente');
    }

    // ── SAVE: guardar receta revisada ──
    if ($action === 'save') {
        $body = getBody();
        $type = $body['type'] ?? 'base'; // 'base' o 'ficha'
        $recipe = $body['recipe'] ?? [];

        if (empty($recipe['name'])) Response::error('El nombre de la receta es obligatorio', 400);

        require_once __DIR__.'/RecipeImportWrite.php';
        Auth::requireModule($user,'recipes'); Auth::blockIfReadOnly($user);
        if (!in_array($type,['base','ficha'],true)) Response::error('Destino no válido.',422);
        if (!in_array($user['role'], $type === 'base' ? ['admin','management','chef_ejecutivo','chef'] : ['admin','management','chef_ejecutivo'],true)) Response::forbidden('No puedes crear este tipo de receta.');
        try {
            $result = RecipeImportWrite::create($clientId,(int)$user['id'],$type,'standard',trim($recipe['name']),$body['operation'] ?? null,$recipe,static function () use ($type,$recipe,$clientId,$user): int {
        if ($type === 'base') {
            // Guardar como Receta Base
            // Generar ingredients_text con los nombres de ingredientes
            $ingredientsText = implode("\n", array_map(fn($i) =>
                ($i['quantity'] > 0 ? number_format($i['quantity'], 3) . ' ' . $i['unit'] . ' ' : '') . $i['name'],
                $recipe['ingredients'] ?? []
            ));
            Database::run(
                "INSERT INTO base_recipes (client_id,name,elaboration,portions,net_unit,ingredients_text,created_by,is_active,created_at,updated_at) VALUES (?,?,?,?,?,?,?,1,NOW(),NOW())",
                [$clientId, sanitize($recipe['name']), sanitize($recipe['elaboration'] ?? ''), (int)($recipe['portions'] ?? 1), 'Kg.', $ingredientsText, $user['email'] ?? 'import']
            );
            $recipeId = (int)Database::lastInsertId();

            // Guardar ingredientes
            foreach ($recipe['ingredients'] ?? [] as $i => $ing) {
                if (empty($ing['name']) || ($ing['quantity'] ?? 0) == 0) continue;
                $productId = !empty($ing['product_id']) ? (int)$ing['product_id'] : null;
                $product = $productId ? Database::get('SELECT real_unit_cost FROM products WHERE id=? AND (client_id=? OR client_id IS NULL) AND is_active=1 FOR UPDATE',[$productId,$clientId]) : null;
                if ($productId && !$product) throw new DomainException('Producto no disponible.',422);
                $unitCost = (float)($product['real_unit_cost'] ?? 0);
                $lineCost = $unitCost * (float)($ing['quantity'] ?? 0);
                Database::run(
                    "INSERT INTO base_recipe_ingredients (base_recipe_id,product_id,sub_recipe_id,quantity,unit,unit_price,cost,waste_percent,sort_order) VALUES (?,?,?,?,?,?,?,0,?)",
                    [$recipeId, $productId, null, (float)($ing['quantity'] ?? 0), sanitize($ing['unit'] ?? 'Kg.'), $unitCost, $lineCost, $i + 1]
                );
            }
            return $recipeId;
        } else {
            // Guardar como Ficha Técnica
            // Generar ingredients_text con los nombres de ingredientes
            $ingredientsTextFicha = implode("\n", array_map(fn($i) =>
                ($i['quantity'] > 0 ? number_format($i['quantity'], 3) . ' ' . $i['unit'] . ' ' : '') . $i['name'],
                $recipe['ingredients'] ?? []
            ));
            // Guardar en fichas_tecnicas con campo composition (ingredientes redactados)
            Database::run(
                "INSERT INTO fichas_tecnicas (client_id,name,elaboration,portions,composition,created_by,is_active,created_at,updated_at) VALUES (?,?,?,?,?,?,1,NOW(),NOW())",
                [$clientId, sanitize($recipe['name']), sanitize($recipe['elaboration'] ?? ''), (int)($recipe['portions'] ?? 1), $ingredientsTextFicha, $user['email'] ?? 'import']
            );
            $fichaId = (int)Database::lastInsertId();

            // Actualizar composition si viene en el body
            if (!empty($recipe['ingredients_text'])) {
                Database::run("UPDATE fichas_tecnicas SET composition=? WHERE id=?",
                    [sanitize($recipe['ingredients_text']), $fichaId]);
            }

            foreach ($recipe['ingredients'] ?? [] as $i => $ing) {
                if (empty($ing['name']) || ($ing['quantity'] ?? 0) == 0) continue;
                $productId = !empty($ing['product_id']) ? (int)$ing['product_id'] : null;
                $product = $productId ? Database::get('SELECT real_unit_cost FROM products WHERE id=? AND (client_id=? OR client_id IS NULL) AND is_active=1 FOR UPDATE',[$productId,$clientId]) : null;
                if ($productId && !$product) throw new DomainException('Producto no disponible.',422);
                $unitCost = (float)($product['real_unit_cost'] ?? 0);
                $lineCost = $unitCost * (float)($ing['quantity'] ?? 0);
                Database::run(
                    "INSERT INTO ficha_ingredients (ficha_id,product_id,quantity,unit,unit_cost,line_cost,waste_percent,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,0,?,NOW(),NOW())",
                    [$fichaId, $productId, (float)($ing['quantity'] ?? 0), sanitize($ing['unit'] ?? 'Kg.'), $unitCost, $lineCost, $i + 1]
                );
            }
            return $fichaId;
        }
            });
            Response::success($result,'Receta guardada.',201);
        } catch (DomainException $e) { Response::error($e->getMessage(),$e->getCode()); }
        catch (Throwable $e) { Response::error('No se pudo confirmar el alta.',500); }
    }
}

Response::error('Método no permitido', 405);
