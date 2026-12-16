<?php

declare(strict_types=1);

require_once __DIR__.'/WordRecipeSplitter.php';

final class RecipeDocument {
    public const MAX_BYTES = 7 * 1024 * 1024;
    public const MAX_TEXT = 24000;

    public static function text(?array $upload, mixed $pasted): string {
        $hasFile = $upload !== null && ($upload['error'] ?? null) !== UPLOAD_ERR_NO_FILE;
        if (!is_string($pasted) || ($hasFile && trim($pasted) !== '')) throw new RuntimeException('Selecciona un único origen.', 422);
        $text = trim($hasFile ? self::file($upload) : $pasted);
        if ($text === '' || !preg_match('//u', $text)) throw new RuntimeException('No se encontró texto legible. Prueba a pegarlo manualmente.', 422);
        if (strlen($text) > self::MAX_TEXT) throw new RuntimeException('El texto supera el límite del piloto. Divide el documento en bloques más pequeños.', 413);
        return $text;
    }

    private static function file(array $upload): string {
        if (($upload['error'] ?? null) === UPLOAD_ERR_INI_SIZE) throw new RuntimeException('El archivo supera el límite del servidor.', 413);
        $path = $upload['tmp_name'] ?? null;
        if (($upload['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path)) throw new RuntimeException('No se pudo recibir el archivo.', 422);
        $size = filesize($path);
        if (!$size || $size > self::MAX_BYTES) throw new RuntimeException('El archivo está vacío o supera 7 MiB.', 413);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        $ext = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
        $accepted = [
            'pdf' => ['application/pdf'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'],
            'docx' => ['application/zip', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'xlsx' => ['application/zip', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        ];
        if (!in_array($mime, $accepted[$ext] ?? [], true)) throw new RuntimeException('El formato real del archivo no coincide con un formato admitido.', 415);
        return match ($ext) {
            'docx', 'xlsx' => self::office($path, $ext),
            default => self::vision($path, $ext === 'pdf'),
        };
    }

    private static function vision(string $path, bool $pdf): string {
        $key = (defined('GOOGLE_VISION_KEY') ? GOOGLE_VISION_KEY : getenv('GOOGLE_VISION_KEY'))
            ?: (defined('GOOGLE_VISION_API_KEY') ? GOOGLE_VISION_API_KEY : getenv('GOOGLE_VISION_API_KEY'));
        if (!$key) throw new RuntimeException('Google Vision no está configurado en el servidor.', 503);
        $raw = file_get_contents($path);
        if ($raw === false) throw new RuntimeException('No se pudo leer el documento.', 422);
        $base64 = base64_encode($raw);
        $request = $pdf ? ['inputConfig' => ['content' => $base64, 'mimeType' => 'application/pdf']] : ['image' => ['content' => $base64]];
        $request['features'] = [['type' => 'DOCUMENT_TEXT_DETECTION']];
        $url = 'https://vision.googleapis.com/v1/'.($pdf ? 'files' : 'images').':annotate';
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 40,
            CURLOPT_POSTFIELDS => json_encode(['requests' => [$request]], JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Goog-Api-Key: '.$key]]);
        $body = curl_exec($ch);
        $result = is_string($body) ? json_decode($body, true) : null;
        $first = $result['responses'][0] ?? [];
        if (curl_getinfo($ch, CURLINFO_HTTP_CODE) !== 200 || !$first || !empty($first['error'])) {
            throw new RuntimeException('Google Vision no pudo leer el archivo. Revisa el servicio o prueba con texto pegado.', 502);
        }
        if ($pdf && (!isset($first['totalPages']) || $first['totalPages'] > 5 || count($first['responses'] ?? []) !== (int)$first['totalPages'])) {
            throw new RuntimeException('Usa un PDF de hasta cinco páginas que Google Vision pueda leer completo.', 422);
        }
        $parts = [];
        foreach ($pdf ? $first['responses'] : [$first] as $page) {
            if (!empty($page['error'])) throw new RuntimeException('Google Vision no pudo leer todas las páginas.', 502);
            $parts[] = $page['fullTextAnnotation']['text'] ?? '';
        }
        return implode("\n", $parts);
    }

    private static function xml(ZipArchive $zip, string $entry): DOMXPath {
        $stat = $zip->statName($entry);
        if (!$stat || $stat['size'] > 1024 * 1024) throw new RuntimeException('El documento contiene una sección no admitida o demasiado grande.', 422);
        $data = $zip->getFromName($entry, 1024 * 1024 + 1);
        if (!is_string($data) || strlen($data) > 1024 * 1024 || str_contains($data, "\0") || stripos($data, '<!DOCTYPE') !== false) throw new RuntimeException('No se pudo leer la estructura del documento.', 422);
        $dom = new DOMDocument();
        if (!@$dom->loadXML($data, LIBXML_NONET) || $dom->doctype !== null) throw new RuntimeException('El XML del documento no es válido.', 422);
        return new DOMXPath($dom);
    }

    private static function office(string $path, string $ext): string {
        if (!class_exists('ZipArchive') || !class_exists('DOMDocument')) throw new RuntimeException('El servidor necesita las extensiones PHP ZIP y DOM.', 503);
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) throw new RuntimeException('No se pudo abrir el documento de Office.', 422);
        try {
            if ($ext === 'docx') return self::wordText($zip, self::MAX_TEXT);
            $book = self::xml($zip, 'xl/workbook.xml');
            $sheets = $book->query('/*[local-name()="workbook"]/*[local-name()="sheets"]/*[local-name()="sheet"]');
            if ($sheets->length !== 1) throw new RuntimeException('Usa un XLSX con una sola hoja para este MVP.', 422);
            $rid = $sheets->item(0)->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
            $rels = self::xml($zip, 'xl/_rels/workbook.xml.rels');
            $entry = '';
            foreach ($rels->query('/*/*[local-name()="Relationship"]') as $rel) {
                if ($rid === '' || $rid !== $rel->getAttribute('Id') || $rel->getAttribute('TargetMode') === 'External') continue;
                $target = $rel->getAttribute('Target');
                $entry = str_starts_with($target, '/') ? substr($target, 1) : 'xl/'.$target;
            }
            if (!preg_match('~\Axl/worksheets/[A-Za-z0-9_-]+\.xml\z~', $entry)) throw new RuntimeException('No se pudo identificar la hoja del XLSX.', 422);
            $shared = [];
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                $table = self::xml($zip, 'xl/sharedStrings.xml');
                foreach ($table->query('/*/*[local-name()="si"]') as $item) $shared[] = self::cellText($table, $item);
            }
            $sheet = self::xml($zip, $entry);
            $output = '';
            foreach ($sheet->query('/*/*[local-name()="sheetData"]/*[local-name()="row"]') as $row) {
                $cells = [];
                foreach ($sheet->query('./*[local-name()="c"]', $row) as $cell) {
                    $type = $cell->getAttribute('t');
                    if (in_array($type, ['e', 'b'], true)) continue;
                    $value = $sheet->evaluate('string(./*[local-name()="v"])', $cell);
                    if ($type === 'inlineStr') $value = self::cellText($sheet, $cell);
                    if ($type === 's') {
                        if (!ctype_digit($value) || !array_key_exists((int)$value, $shared)) throw new RuntimeException('El XLSX contiene una referencia de texto inválida.', 422);
                        $value = $shared[(int)$value];
                    }
                    if ($value !== '') $cells[] = $value;
                }
                if ($cells) $output .= implode("\t", $cells)."\n";
                if (strlen($output) > self::MAX_TEXT) throw new RuntimeException('El XLSX es demasiado largo.', 413);
            }
            return $output;
        } finally {
            $zip->close();
        }
    }

    public static function reviewWord(array $upload): array {
        $path = $upload['tmp_name'] ?? null;
        if (($upload['error'] ?? null) === UPLOAD_ERR_INI_SIZE) throw new RuntimeException('El archivo supera el límite del servidor.', 413);
        if (!is_string($path) || !is_uploaded_file($path) || ($upload['error'] ?? null) !== UPLOAD_ERR_OK) throw new RuntimeException('No se recibió el DOCX.', 422);
        if (filesize($path) > self::MAX_BYTES) throw new RuntimeException('El DOCX supera 7 MiB.', 413);
        if (strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION)) !== 'docx') throw new RuntimeException('Selecciona un DOCX.', 415);
        if (!class_exists('ZipArchive') || !class_exists('DOMDocument')) throw new RuntimeException('El servidor necesita ZIP y DOM.', 503);
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) throw new RuntimeException('No se pudo abrir el DOCX.', 422);
        try {
            $text = self::wordText($zip, 120000, $positions);
            if (trim($text) === '') throw new RuntimeException('El DOCX no contiene texto legible en su cuerpo.', 422);
            $blocks = \CookinUpAI\splitWordRecipes($text);
            $sections = [];
            foreach ($blocks as $block) {
                $body = trim(implode("\n", $block['lines']));
                if ($block['title'] === '' || $body === '') continue;
                $sections[] = ['title'=>$block['title'], 'text'=>$block['title']."\n".$body, 'line'=>$block['start_line']];
            }
            return ['text'=>$text, 'photos'=>self::wordPhotos($zip, $positions), 'sections'=>$sections];
        } finally { $zip->close(); }
    }

    private static function wordPhotos(ZipArchive $zip, ?array $positions = null): array {
        if ($zip->locateName('word/_rels/document.xml.rels') === false) return [];
        $rels = self::xml($zip, 'word/_rels/document.xml.rels');
        $doc = self::xml($zip, 'word/document.xml');
        $doc->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
        $doc->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $doc->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $targets = [];
        foreach ($rels->query('/*/*[local-name()="Relationship"]') as $rel) {
            if (!str_ends_with($rel->getAttribute('Type'), '/image') || strtolower($rel->getAttribute('TargetMode')) === 'external') continue;
            $target = $rel->getAttribute('Target');
            if (preg_match('~\Amedia/[a-zA-Z0-9_.-]+\.(?:jpe?g|png)\z~i', $target)) $targets[$rel->getAttribute('Id')] = 'word/'.$target;
        }
        $photos = []; $seen = []; $total = 0;
        foreach (self::bodyPictures($doc) as [$paragraph, $id]) {
            $entry = $targets[$id->nodeValue] ?? null;
            if (!$entry || isset($seen[$entry])) continue;
            $seen[$entry] = true;
            $size = $zip->statName($entry)['size'] ?? 0;
            if (!$size || $size > 900 * 1024 || $total + $size > 3 * 1024 * 1024) continue;
            $raw = $zip->getFromName($entry, 900 * 1024 + 1);
            if (!is_string($raw) || strlen($raw) > 900 * 1024) continue;
            $info = @getimagesizefromstring($raw);
            if (!$info || !in_array($info['mime'], ['image/jpeg','image/png'], true) || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 12000000) continue;
            $total += strlen($raw);
            $photos[] = ['mime'=>$info['mime'], 'data'=>base64_encode($raw), 'line'=>$positions[$paragraph] ?? null];
            if (count($photos) >= 12) break;
        }
        return $photos;
    }

    private static function bodyPictures(DOMXPath $doc): iterable {
        foreach ($doc->query('/w:document/w:body//w:p') as $index => $paragraph) {
            foreach ($doc->query('.//a:blip/@r:embed', $paragraph) as $id) yield [$index, $id];
        }
    }

    private static function wordText(ZipArchive $zip, int $limit, ?array &$positions = null): string {
        $xml = self::xml($zip, 'word/document.xml');
        $xml->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $output = '';
        $positions = []; $line = 0;
        foreach ($xml->query('/w:document/w:body//w:p') as $index => $paragraph) {
            $positions[$index] = $line;
            foreach ($xml->query('.//w:t | .//w:br | .//w:tab', $paragraph) as $part) {
                $piece = match ($part->localName) {'br' => "\n", 'tab' => "\t", default => $part->textContent};
                $output .= $piece; $line += substr_count($piece, "\n");
                if (strlen($output) > $limit) throw new RuntimeException('El DOCX es demasiado largo.', 413);
            }
            $output .= "\n"; $line++;
            if (strlen($output) > $limit) throw new RuntimeException('El DOCX es demasiado largo.', 413);
        }
        return $output;
    }

    private static function cellText(DOMXPath $xml, DOMNode $node): string {
        $text = '';
        foreach ($xml->query('.//*[local-name()="t" and not(parent::*[local-name()="rPh"])]', $node) as $item) $text .= $item->textContent;
        return $text;
    }
}
