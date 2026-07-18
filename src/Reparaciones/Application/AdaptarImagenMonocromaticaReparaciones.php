<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use GdImage;

final class AdaptarImagenMonocromaticaReparaciones
{
    /**
     * @return array{contenido: string, mime: string}
     */
    public function ejecutar(string $contenido, string $mime): array
    {
        $imagen = function_exists('imagecreatefromstring') ? @imagecreatefromstring($contenido) : false;
        $resultado = ['contenido' => $contenido, 'mime' => $mime];

        if ($imagen instanceof GdImage) {
            $preparada = $this->prepararLienzo($imagen);
            imagefilter($preparada, IMG_FILTER_GRAYSCALE);
            imageconvolution($preparada, [
                [-1, -1, -1],
                [-1, 9, -1],
                [-1, -1, -1],
            ], 1, 0);
            imagefilter($preparada, IMG_FILTER_CONTRAST, -38);
            imagefilter($preparada, IMG_FILTER_BRIGHTNESS, 6);
            $this->limpiarTonos($preparada);
            ob_start();
            imagepng($preparada, null, 6);
            $procesada = ob_get_clean();
            imagedestroy($preparada);

            if (is_string($procesada) && $procesada !== '') {
                $resultado = ['contenido' => $procesada, 'mime' => 'image/png'];
            }
        }

        return $resultado;
    }

    private function prepararLienzo(GdImage $origen): GdImage
    {
        $ancho = imagesx($origen);
        $alto = imagesy($origen);
        $factor = $ancho > 1600 ? 1600 / $ancho : 1;
        $anchoFinal = max(1, (int) round($ancho * $factor));
        $altoFinal = max(1, (int) round($alto * $factor));
        $lienzo = imagecreatetruecolor($anchoFinal, $altoFinal);
        $blanco = imagecolorallocate($lienzo, 255, 255, 255);
        imagefill($lienzo, 0, 0, $blanco);
        imagealphablending($lienzo, true);
        imagecopyresampled($lienzo, $origen, 0, 0, 0, 0, $anchoFinal, $altoFinal, $ancho, $alto);
        imagedestroy($origen);

        return $lienzo;
    }

    private function limpiarTonos(GdImage $imagen): void
    {
        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        $colores = [];

        for ($gris = 0; $gris <= 255; $gris++) {
            $ajustado = $gris >= 218 ? 255 : ($gris >= 165 ? min(255, $gris + 28) : max(0, (int) round($gris * 0.78)));
            $colores[$gris] = imagecolorallocate($imagen, $ajustado, $ajustado, $ajustado);
        }

        for ($y = 0; $y < $alto; $y++) {
            for ($x = 0; $x < $ancho; $x++) {
                $color = imagecolorat($imagen, $x, $y);
                $gris = $color & 0xFF;
                imagesetpixel($imagen, $x, $y, $colores[$gris]);
            }
        }
    }
}
