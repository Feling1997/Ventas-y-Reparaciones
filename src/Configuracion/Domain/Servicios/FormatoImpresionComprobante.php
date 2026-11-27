<?php

declare(strict_types=1);

namespace Ventas\Configuracion\Domain\Servicios;

final class FormatoImpresionComprobante
{
    private const FORMATOS = ['57', '58', '76', '80', '112', 'a4', 'a5', 'a6', 'carta', 'oficio'];

    public function normalizar(string $formato): string
    {
        $normalizado = in_array($formato, self::FORMATOS, true) ? $formato : '80';

        return $normalizado;
    }

    /**
     * @return array<string, array{page_size: string, page_margin: string, ticket_width: string, ticket_padding: string, body_width: string, actions_width: string, logo_max_width: string, logo_max_height: string}>
     */
    public function medidasDisponibles(): array
    {
        $medidas = [];

        foreach (self::FORMATOS as $formato) {
            $medidas[$formato] = $this->medidas($formato);
        }

        return $medidas;
    }

    /**
     * @return array{page_size: string, page_margin: string, ticket_width: string, ticket_padding: string, body_width: string, actions_width: string, logo_max_width: string, logo_max_height: string}
     */
    public function medidas(string $formato): array
    {
        $normalizado = $this->normalizar($formato);
        $medidas = [
            'page_size' => $normalizado.'mm auto',
            'page_margin' => '0',
            'ticket_width' => $normalizado.'mm',
            'ticket_padding' => '3mm 3mm 4mm',
            'body_width' => 'auto',
            'actions_width' => $normalizado.'mm',
        ];
        $hojas = [
            'a4' => ['A4 portrait', '190mm'],
            'a5' => ['A5 portrait', '136mm'],
            'a6' => ['A6 portrait', '93mm'],
            'carta' => ['letter portrait', '199mm'],
            'oficio' => ['legal portrait', '200mm'],
        ];

        if (isset($hojas[$normalizado])) {
            $medidas = [
                'page_size' => $hojas[$normalizado][0],
                'page_margin' => '8mm',
                'ticket_width' => $hojas[$normalizado][1],
                'ticket_padding' => '0',
                'body_width' => 'auto',
                'actions_width' => $hojas[$normalizado][1],
            ];
        }

        $anchoContenido = (float) rtrim($medidas['ticket_width'], 'mm');
        $anchoLogo = min(160.0, $anchoContenido);
        $altoLogo = max(14.0, min(28.0, $anchoContenido / 4));
        $medidas['logo_max_width'] = number_format($anchoLogo, 2, '.', '').'mm';
        $medidas['logo_max_height'] = number_format($altoLogo, 2, '.', '').'mm';

        return $medidas;
    }

    /**
     * @return string|array{0: int, 1: int, 2: float, 3: int}
     */
    public function papelPdf(string $formato): string|array
    {
        $normalizado = $this->normalizar($formato);
        $papeles = [
            'a4' => 'A4',
            'a5' => 'A5',
            'a6' => 'A6',
            'carta' => 'letter',
            'oficio' => 'legal',
        ];
        $anchosTicket = [
            '57' => 161.57,
            '58' => 164.41,
            '76' => 215.43,
            '80' => 226.77,
            '112' => 317.48,
        ];
        $papel = $papeles[$normalizado] ?? [0, 0, $anchosTicket[$normalizado] ?? 226.77, 900];

        return $papel;
    }
}
