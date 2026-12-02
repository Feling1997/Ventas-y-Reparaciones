<?php

declare(strict_types=1);

namespace Tests\Feature\Calidad;

use Tests\TestCase;

/**
 * CAL-002 (DEC-2026-11-26-02): un solo inicio y un solo final. En src/ y app/ cada función tiene como mucho un return
 * y, si lo tiene, es la última instrucción. Tampoco se usan exit, die, goto, dd(), dump() ni abort*() (DEC-2026-11-26-05
 * permite throw y catch). El JavaScript propio lo controla SinJavascriptPropioTest.
 */
final class UnSoloFinalTest extends TestCase
{
    private const FUNCIONES_PROHIBIDAS = ['dd', 'dump', 'abort', 'abort_if', 'abort_unless'];

    public function test_src_y_app_cumplen_un_solo_final(): void
    {
        $hallazgos = [];
        $archivos = array_merge($this->archivos(base_path('src')), $this->archivos(base_path('app')));

        foreach ($archivos as $archivo) {
            $relativo = str_replace('\\', '/', substr($archivo, strlen(base_path()) + 1));
            $codigo = @file_get_contents($archivo);
            $hallazgos = array_merge($hallazgos, is_string($codigo) ? $this->analizar($codigo, $relativo) : [$relativo . ': no se puede leer']);
        }

        self::assertNotEmpty($archivos);
        self::assertSame([], $hallazgos, "Funciones con más de un final:\n" . implode("\n", $hallazgos));
    }

    public function test_detecta_los_casos_que_no_cumplen(): void
    {
        $codigo = <<<'PHP'
            <?php
            function dosReturn($x) { if ($x) { return 1; } return 2; }
            function returnNoFinal() { return 1; $y = 2; }
            function returnDentroDeIf($x) { if ($x) { return 1; } }
            function conExit() { exit; }
            function conDie() { die('x'); }
            function conGoto() { goto fin; fin: $x = 1; }
            function conDd($x) { dd($x); }
            function conAbort() { abort_unless(false, 403); }
            function argumento($a) { usort($a, function ($x, $y) { if ($x) { return 1; } return 0; }); return $a; }
            PHP;

        self::assertSame([
            'ejemplo.php:5 exit',
            'ejemplo.php:6 die',
            'ejemplo.php:7 goto',
            'ejemplo.php:8 dd()',
            'ejemplo.php:9 abort_unless()',
            'ejemplo.php:2 dosReturn: 2 return',
            'ejemplo.php:3 returnNoFinal: el return no es lo último',
            'ejemplo.php:4 returnDentroDeIf: el return no es lo último',
            'ejemplo.php:10 función anónima: 2 return',
        ], $this->analizar($codigo, 'ejemplo.php'));
    }

    public function test_acepta_los_casos_que_cumplen(): void
    {
        $codigo = <<<'PHP'
            <?php
            use function App\dd;
            interface Repositorio { public function buscar(int $id): array; }
            abstract class Base { abstract protected function nombre(): string; }
            final class Ejemplo
            {
                public function sinReturn(): void { $x = 1; }
                public function unReturn(int $x): int { $y = $x > 0 ? 1 : 2; return $y; }
                public function conClosure(): array
                {
                    $f = function (int $a) use (&$b): int { $c = "{$a}"; return $a; };
                    $g = fn (int $a): int => $a * 2;
                    $h = new class { public function valor(): int { return 1; } };
                    usort($b, static function (int $x, int $y): int { $orden = $x <=> $y; return $orden; });
                    return [$f(1), $g(2), $h->valor(), $this->dd(), Http::abort()];
                }
                public function dd(): array { return ['a' => ['b' => [1]]]; }
            }
            PHP;

        self::assertSame([], $this->analizar($codigo, 'ejemplo.php'));
    }

    public function test_un_archivo_que_no_se_puede_leer_es_un_hallazgo(): void
    {
        self::assertSame(['roto.php: no se puede leer'], $this->analizar("<?php\nfunction ( {", 'roto.php'));
    }

    /** @return list<string> */
    private function analizar(string $codigo, string $archivo): array
    {
        $hallazgos = [];

        try {
            $tokens = array_values(array_filter(\PhpToken::tokenize($codigo, TOKEN_PARSE), static fn (\PhpToken $token): bool => ! $token->isIgnorable()));
            $hallazgos = array_merge($this->prohibidos($tokens, $archivo), $this->returns($tokens, $archivo));
        } catch (\ParseError) {
            $hallazgos = [$archivo . ': no se puede leer'];
        }

        return $hallazgos;
    }

    /**
     * @param list<\PhpToken> $tokens
     * @return list<string>
     */
    private function prohibidos(array $tokens, string $archivo): array
    {
        $hallazgos = [];

        foreach ($tokens as $i => $token) {
            $anterior = $tokens[$i - 1]->text ?? '';
            $esLlamada = $token->is(T_STRING)
                && in_array(strtolower($token->text), self::FUNCIONES_PROHIBIDAS, true)
                && ($tokens[$i + 1]->text ?? '') === '('
                && ! in_array($anterior, ['->', '?->', '::', 'function'], true);

            if ($token->is([T_EXIT, T_GOTO])) {
                $hallazgos[] = $archivo . ':' . $token->line . ' ' . strtolower(rtrim($token->text, '(; '));
            } elseif ($esLlamada) {
                $hallazgos[] = $archivo . ':' . $token->line . ' ' . $token->text . '()';
            }
        }

        return $hallazgos;
    }

    /**
     * Recorre las llaves y asigna cada return a la función que lo contiene (las funciones anidadas tienen los suyos).
     *
     * @param list<\PhpToken> $tokens
     * @return list<string>
     */
    private function returns(array $tokens, string $archivo): array
    {
        $hallazgos = [];
        $abiertas = [];
        $pendiente = null;
        $parentesisPendiente = 0;
        $parentesis = 0;
        $llaves = 0;

        foreach ($tokens as $i => $token) {
            $texto = $token->text;

            if ($token->is(T_FUNCTION)) {
                $pendiente = $i;
                $parentesisPendiente = $parentesis;
            } elseif ($texto === '(') {
                $parentesis++;
            } elseif ($texto === ')') {
                $parentesis--;
            } elseif ($texto === ';' && $parentesis === $parentesisPendiente) {
                $pendiente = null;
            } elseif ($texto === '{' || $token->is([T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) {
                $llaves++;

                if ($pendiente !== null && $parentesis === $parentesisPendiente) {
                    $abiertas[] = ['funcion' => $pendiente, 'llaves' => $llaves, 'returns' => []];
                    $pendiente = null;
                }
            } elseif ($texto === '}') {
                if ($abiertas !== [] && end($abiertas)['llaves'] === $llaves) {
                    $hallazgos = array_merge($hallazgos, $this->revisarFuncion($tokens, array_pop($abiertas), $i, $archivo));
                }

                $llaves--;
            } elseif ($token->is(T_RETURN) && $abiertas !== []) {
                $abiertas[array_key_last($abiertas)]['returns'][] = $i;
            }
        }

        return $hallazgos;
    }

    /**
     * @param list<\PhpToken> $tokens
     * @param array{funcion: int, llaves: int, returns: list<int>} $funcion
     * @return list<string>
     */
    private function revisarFuncion(array $tokens, array $funcion, int $cierre, string $archivo): array
    {
        $hallazgos = [];
        $declaracion = $tokens[$funcion['funcion']];
        $siguiente = $tokens[$funcion['funcion'] + 1];
        $nombre = $siguiente->text === '&' ? $tokens[$funcion['funcion'] + 2]->text : $siguiente->text;
        $nombre = $nombre === '(' ? 'función anónima' : $nombre;
        $prefijo = $archivo . ':' . $declaracion->line . ' ' . $nombre . ': ';

        if (count($funcion['returns']) > 1) {
            $hallazgos[] = $prefijo . count($funcion['returns']) . ' return';
        } elseif (count($funcion['returns']) === 1 && $this->finDeInstruccion($tokens, $funcion['returns'][0]) + 1 !== $cierre) {
            $hallazgos[] = $prefijo . 'el return no es lo último';
        }

        return $hallazgos;
    }

    /** @param list<\PhpToken> $tokens */
    private function finDeInstruccion(array $tokens, int $desde): int
    {
        $nivel = 0;
        $fin = $desde;

        while (! ($nivel === 0 && $tokens[$fin]->text === ';') && $fin < count($tokens) - 1) {
            $texto = $tokens[$fin]->text;
            $nivel += in_array($texto, ['(', '[', '{'], true) || $tokens[$fin]->is([T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES]) ? 1 : 0;
            $nivel -= in_array($texto, [')', ']', '}'], true) ? 1 : 0;
            $fin++;
        }

        return $fin;
    }

    /** @return list<string> */
    private function archivos(string $carpeta): array
    {
        $archivos = [];

        if (is_dir($carpeta)) {
            $iterador = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($carpeta, \FilesystemIterator::SKIP_DOTS));

            foreach ($iterador as $archivo) {
                if ($archivo->isFile() && str_ends_with($archivo->getFilename(), '.php') && ! str_ends_with($archivo->getFilename(), '.blade.php')) {
                    $archivos[] = $archivo->getPathname();
                }
            }
        }

        return $archivos;
    }
}
