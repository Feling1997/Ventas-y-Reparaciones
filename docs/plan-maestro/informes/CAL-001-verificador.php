<?php
declare(strict_types=1);
// Verificador de "un solo inicio y un solo final" (DEC-2026-11-26-02).
// Uso: php reglas.php <raiz> [<raiz>...]  -> JSON con hallazgos por archivo.
$hallazgos = [];
$archivos = [];
foreach (array_slice($argv, 1) as $raiz) {
    $it = is_dir($raiz) ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz, FilesystemIterator::SKIP_DOTS)) : [new SplFileInfo($raiz)];
    foreach ($it as $f) { if (str_ends_with($f->getFilename(), '.php')) { $archivos[] = $f->getPathname(); } }
}
sort($archivos);
$prohibidasFn = ['dd','dump','abort','abort_if','abort_unless','var_dump','print_r','die','exit'];
foreach ($archivos as $archivo) {
    $codigo = file_get_contents($archivo);
    $tokens = token_get_all($codigo);
    $n = count($tokens);
    $sig = function (int $i) use ($tokens, $n): int { $j=$i+1; while ($j<$n && is_array($tokens[$j]) && in_array($tokens[$j][0],[T_WHITESPACE,T_COMMENT,T_DOC_COMMENT],true)) $j++; return $j; };
    $ant = function (int $i) use ($tokens): int { $j=$i-1; while ($j>=0 && is_array($tokens[$j]) && in_array($tokens[$j][0],[T_WHITESPACE,T_COMMENT,T_DOC_COMMENT],true)) $j--; return $j; };
    // pila de funciones: [inicio_llave_profundidad, linea, nombre, returns[], ultimoReturnEsFinal]
    $prof = 0; $pila = []; $pendiente = null;
    for ($i=0; $i<$n; $i++) {
        $t = $tokens[$i];
        if (is_array($t)) {
            [$id, $txt, $ln] = $t;
            if ($id === T_FUNCTION) {
                $j = $sig($i); $nombre = (is_array($tokens[$j]) && $tokens[$j][0]===T_STRING) ? $tokens[$j][1] : '{closure}';
                $pendiente = ['nombre'=>$nombre,'linea'=>$ln];
            } elseif ($id === T_FN) {
                // arrow fn: una sola expresión, cumple por definición
            } elseif ($id === T_RETURN) {
                if ($pila) { $pila[count($pila)-1]['returns'][] = ['linea'=>$ln,'i'=>$i,'prof'=>$prof]; }
            } elseif ($id === T_EXIT) {
                $hallazgos[] = [$archivo,$ln,'exit/die'];
            } elseif ($id === T_GOTO) {
                $hallazgos[] = [$archivo,$ln,'goto'];
            } elseif ($id === T_THROW) {
                $hallazgos[] = [$archivo,$ln,'throw'];
            } elseif (($id === T_BREAK || $id === T_CONTINUE)) {
                $j = $sig($i);
                if (is_array($tokens[$j]) && $tokens[$j][0]===T_LNUMBER && (int)$tokens[$j][1] > 1) $hallazgos[] = [$archivo,$ln,strtolower($txt).' '.$tokens[$j][1]];
                elseif ($id === T_CONTINUE) $hallazgos[] = [$archivo,$ln,'continue (salida alternativa)'];
            } elseif ($id === T_STRING && in_array(strtolower($txt), $prohibidasFn, true)) {
                $j = $sig($i); $k = $ant($i);
                $esLlamada = $tokens[$j] === '(';
                $esMetodo = $k>=0 && is_array($tokens[$k]) && in_array($tokens[$k][0],[T_OBJECT_OPERATOR,T_DOUBLE_COLON,T_NULLSAFE_OBJECT_OPERATOR,T_FUNCTION],true);
                if ($esLlamada && !$esMetodo) $hallazgos[] = [$archivo,$ln,$txt.'()'];
            }
        } else {
            if ($t === '{' || (is_array($t) && false)) {
                $prof++;
                if ($pendiente !== null) { $pila[] = $pendiente + ['prof'=>$prof,'returns'=>[]]; $pendiente = null; }
            } elseif ($t === ';' && $pendiente !== null) {
                $pendiente = null; // método abstracto o de interfaz
            } elseif ($t === '}') {
                if ($pila && $pila[count($pila)-1]['prof'] === $prof) {
                    $f = array_pop($pila);
                    $r = $f['returns'];
                    if (count($r) > 1) {
                        $hallazgos[] = [$archivo,$f['linea'],'función '.$f['nombre'].' con '.count($r).' return'];
                    } elseif (count($r) === 1) {
                        // el return debe ser la última sentencia del cuerpo y estar en el nivel del cuerpo
                        $rr = $r[0]; $fin = $rr['i']; $nivel = 0;
                        while ($fin < $i && !($tokens[$fin] === ';' && $nivel === 0)) {
                            $tk = $tokens[$fin];
                            if (in_array($tk, ['(', '[', '{'], true) || (is_array($tk) && in_array($tk[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true))) $nivel++;
                            elseif (in_array($tk, [')', ']', '}'], true)) $nivel--;
                            $fin++;
                        }
                        $j = $sig($fin);
                        if ($rr['prof'] !== $f['prof'] || $j !== $i) $hallazgos[] = [$archivo,$rr['linea'],'return que no es la última instrucción de '.$f['nombre']];
                    }
                }
                $prof--;
            }
        }
        if (is_array($t) && in_array($t[0],[T_CURLY_OPEN,T_DOLLAR_OPEN_CURLY_BRACES],true)) { $prof++; }
    }
}
echo json_encode(['archivos'=>count($archivos),'hallazgos'=>$hallazgos], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES), "\n";
