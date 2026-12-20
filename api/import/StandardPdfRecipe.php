<?php

/** Parses recognized parallel columns from pdftotext -layout. Other layouts fall back to the existing parser. */
function parseStandardLayoutPdf(string $text): array {
    $lines = preg_split('/\R|\f/u', $text);
    if (!$lines) return [];
    $compact = static fn(string $s): string => mb_strtoupper(preg_replace('/[^\p{L}]/u', '', $s), 'UTF-8');
    $headers = [];
    foreach ($lines as $i => $line) {
        if (preg_match('/^(\s*(?:INGREDIENTES?|COMPOSICI[ÓO]N)(?:\s*\(([^)]+)\))?)[ \t]{2,}(\S.+)$/iu', $line, $m, PREG_OFFSET_CAPTURE)
            && in_array($compact($m[3][0]), ['ELABORACION','ELABORACIÓN','PREPARACION','PREPARACIÓN'], true)) {
            $headers[$i] = [mb_strlen(substr($line, 0, $m[3][1]), 'UTF-8'), $m[2][0] ?? ''];
        }
    }
    if (!$headers) return [];
    $yieldPattern = '/^CANTIDAD\s+NETA\s+OBTENIDA\s*:?\s*(\d+(?:[,.]\d+)?)\s*(\p{L}+\.?)/iu';
    $units = 'kilogramos?|kilos?|kgs?|gramos?|grs?|g|mililitros?|ml|litros?|lit|lt|l|cl|dl|unidades?|uds?|piezas?|botes?|latas?';
    $quantity = '\d+(?:[,.]\d+)?';
    $starts = []; $prior = -1;
    foreach ($headers as $index => $_) {
        $start = null;
        if ($prior < 0) {
            foreach (array_slice($lines, 0, $index, true) as $i => $raw) {
                $t = trim($raw);
                if ($t === '' || !preg_match('/\p{L}/u', $t) || preg_match('/^(?:FICHA\s+T[ÉE]CNICA|SYMBI|REFERENCIA|RECETAS? BASE|ADMINISTRADOR|by\s+Cookin|J\\\\|FAMILIA\b|PARTIDA\b|RESTAURANTE\b|TIEMPO\b|FECHA\b|SERVINGS\b|PRECIO\b)/iu', $t)) continue;
                $start = $i; break;
            }
        } else {
            for ($i=$index-1; $i>$prior; --$i) {
                if (!preg_match($yieldPattern,trim($lines[$i]))) continue;
                for ($j=$i-1; $j>$prior; --$j) {
                    if (trim($lines[$j]) !== '') { $start = $j; break; }
                }
                break;
            }
            // An unknown multi-block layout should use the legacy segmentation.
            if ($start === null) return [];
        }
        if ($start === null) return [];
        $starts[$index] = $start; $prior = $index;
    }
    $out = []; $indices = array_keys($headers);
    foreach ($indices as $k => $index) {
        [$column,$default] = $headers[$index];
        $start = $starts[$index];
        $end = isset($indices[$k+1]) ? $starts[$indices[$k+1]] : count($lines);
        $r = ['name'=>trim(preg_replace('/\s{2,}-\s*$/u','',$lines[$start])),'portions'=>1,'elaboration'=>'','ingredients'=>[]];
        foreach (array_slice($lines,$start,$end-$start) as $raw) {
            if (preg_match('/\b(?:PERSONAS|PORCIONES|RACIONES|SERVINGS)\s*:\s*([1-9]\d{0,5})\b/iu',$raw,$m)) $r['portions']=(int)$m[1];
            if (preg_match($yieldPattern,trim($raw),$m)) {
                $value=(float)str_replace(',','.',$m[1]);
                $r['yield_unit']=normalizeUnit($m[2],$value); $r['yield_quantity']=$value;
            }
        }
        $section = ''; $steps = []; $last = null;
        for ($i=$index+1; $i<$end; ++$i) {
            $raw = $lines[$i]; $t=trim($raw);
            if ($t==='') continue;
            if (in_array($compact($t),['ESCANDALLO','ALÉRGENOS','ALERGENOS','FICHASDESUBRECETASBASE','DESCRIPCIÓN','DESCRIPCION','NOTAS'],true)
                || preg_match('/^(?:CANTIDAD NETA OBTENIDA|NOTAS DE CONSERVACI[ÓO]N|INFORMACI[ÓO]N SOBRE AL[ÉE]RGENOS|NON FOOD ITEMS|CONSERVACI[ÓO]N:|SYMBIO\b|\[.+\].+\|\s*Receta con costes)/iu',$t)) break;
            if (preg_match('/^\d+$/',$t)) continue;
            $left = $raw; $right = '';
            if (preg_match('/^(\s*\p{L}.*?) {2,}('.$quantity.')\s+('.$units.')\.?(?:\s+(.+))?\s*$/iu',$raw,$m)) {
                $left=$m[1].' '.$m[2].' '.$m[3]; $right=trim($m[4] ?? '');
            } elseif (preg_match('/^(.*\S) {2,}((?:PASO\s+\d+|\d+[.)]\s).*)$/iu',$raw,$m)) { $left=$m[1]; $right=$m[2]; }
            elseif (preg_match('/^\s{27,}\S/u',$raw)) { $left=''; $right=$t; }
            else {
                preg_match_all('/ {2,}(?=\S)/u',$raw,$gaps,PREG_OFFSET_CAPTURE);
                $best=null; $distance=PHP_INT_MAX;
                foreach ($gaps[0] as [$spaces,$offset]) {
                    $from=mb_strlen(substr($raw,0,$offset),'UTF-8'); $to=$from+strlen($spaces);
                    if ($from<3 || $to<min(34,$column-14)) continue;
                    $d=abs($to-$column);
                    if ($d<=16 && $d<$distance) { $distance=$d; $best=[$offset,$offset+strlen($spaces)]; }
                }
                if ($best) { $left=substr($raw,0,$best[0]); $right=trim(substr($raw,$best[1])); }
                elseif (preg_match('/^(.+?\b(?:'.$units.')\.?)\s+(\d+[.)]\s+.+)$/iu',$raw,$m)) { $left=$m[1]; $right=$m[2]; }
            }
            if ($right!=='') {
                if (!$steps || preg_match('/^(?:PASO\s+\d+|\d+[.)]\s|ACABADO:|MISE EN PLACE:)/iu',$right)) $steps[]=$right;
                else $steps[count($steps)-1].=' '.$right;
            }
            $left=trim($left); if ($left==='') continue;
            if (preg_match('/^PARA\s+.+:$/iu',$left)) { $section=rtrim($left,':'); $last=null; continue; }
            $n=$u=$name=null;
            if (preg_match('/^('.$quantity.')\s*('.$units.')\.?\s+(.+)$/iu',$left,$m)) [, $n,$u,$name]=$m;
            elseif (preg_match('/^(.+?)\s+('.$quantity.')\s+('.$units.')\.?$/iu',$left,$m)) [, $name,$n,$u]=$m;
            elseif (preg_match('/^('.$quantity.')\s+(\p{L}.+)$/u',$left,$m)) { [, $n,$name]=$m; $u=$default; }
            if ($name!==null) {
                $qty=(float)str_replace(',','.',$n); $unit=$u===''?'':(preg_match('/^lit\.?$/iu',$u)?'L.':(preg_match('/^kilos?$/iu',$u)?'Kg.':normalizeUnit($u,$qty)));
                $entry=['name'=>trim(preg_replace('/\s+/u',' ',$name)),'quantity'=>$qty,'unit'=>$unit];
                if ($section!=='') $entry['subsection']=$section;
                $r['ingredients'][]=$entry; $last=count($r['ingredients'])-1;
            } elseif ($last!==null && preg_match('/^(?:\p{L}[\p{L}\d .\/-]{0,30}|\d+\s*KG)$/u',$left)) {
                $r['ingredients'][$last]['name'].=' '.$left;
            }
        }
        if (!$r['ingredients'] || !$steps) return [];
        $r['elaboration']=implode("\n",$steps);
        $out[]=$r;
    }
    return $out;
}
