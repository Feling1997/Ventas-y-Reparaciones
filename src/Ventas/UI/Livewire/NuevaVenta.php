<?php

declare(strict_types=1);

namespace Ventas\Ventas\UI\Livewire;

use Ventas\Core\Domain\Servicios\Busqueda;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\UI\Livewire\ConImpresion;
use Ventas\Ventas\UI\NuevaVentaPantalla;

/**
 * Nueva venta en Livewire (UI-024), con la disposición de la referencia y manejo completo con teclado (DEC-2026-11-30-01).
 * Arriba: cliente y código de barras; debajo cantidad, descuento, precio, stock y Agregar; luego el carrito.
 * A la derecha, a todo el alto, el panel de cobro. Tab con el código vacío abre el listado de artículos (pestañas por campo,
 * flechas, letra que ubica, Enter elige). F4 abre la ventana de cobro: forma de pago (← →), monto recibido y vuelto, o
 * cuotas y vencimiento si es cuenta corriente; Enter confirma, Esc cancela y F4 repetido también confirma. F12 vacía.
 * El foco vuelve siempre al código de barras. El carrito sigue en la sesión; la ruta exige ventas.crear.
 */
final class NuevaVenta extends Component
{
    use ConImpresion;

    /** Medio de pago visible => [medio, tipo de tarjeta]. */
    public const MEDIOS = [
        'efectivo' => ['Efectivo', 'EFECTIVO', ''],
        'debito' => ['Tarjeta de débito', 'TARJETA', 'DEBITO'],
        'credito' => ['Tarjeta de crédito', 'TARJETA', 'CREDITO'],
        'transferencia' => ['Transferencia', 'TRANSFERENCIA', ''],
        'qr' => ['QR', 'QR', ''],
    ];

    /** Formas de pago de la ventana de cobro, en el orden de ← →. «cuenta» es el plan cuenta corriente. */
    public const FORMAS = [
        'efectivo' => 'Efectivo', 'debito' => 'Débito', 'credito' => 'Crédito',
        'transferencia' => 'Transferencia', 'qr' => 'QR', 'cuenta' => 'Cuenta corriente',
    ];

    /** Unidad del vencimiento => modificador de fecha. */
    public const UNIDADES = ['DIAS' => 'days', 'SEMANAS' => 'weeks', 'MESES' => 'months'];

    /** Pestañas del listado de artículos: campo => etiqueta. Se muestran solo las que tienen datos. */
    public const CAMPOS = ['nombre' => 'Por nombre', 'codigo' => 'Por código', 'codigo_barras' => 'Por código de barras'];

    #[Locked]
    public int $clienteId = 1;

    public string $clienteTexto = '';

    public bool $mostrarClientes = false;

    public string $lista = '';

    public string $codigo = '';

    public string $cantidad = '1';

    public string $descuento = '0';

    public string $precio = '';

    /** Producto preparado para agregar: id, nombre, codigo, codigo_barras, precio_texto, stock y sin_precio. */
    #[Locked]
    public ?array $producto = null;

    public bool $buscadorAbierto = false;

    public string $campo = 'nombre';

    public string $filtro = '';

    public string $tipoComprobante = '97';

    public string $planPago = 'CONTADO';

    public string $medio = 'efectivo';

    public string $cuotasTarjeta = '1';

    /** @var array<string, string> */
    public array $cc = [];

    public bool $cobrando = false;

    public string $recibido = '';

    #[Locked]
    public int $monedaId = 0;

    #[Locked]
    public string $monedaCodigo = '';

    #[Locked]
    public int $cuotasMaximas = 12;

    /** Resultado de la última operación confirmada: tipo, id y url de impresión. */
    #[Locked]
    public ?array $operacion = null;

    private ?NuevaVentaPantalla $pantalla = null;

    public function mount(): void
    {
        $contexto = $this->pantalla()->contexto();
        $this->monedaId = (int) $contexto->monedaId();
        $this->monedaCodigo = (string) $contexto->codigo();
        $this->aplicarPredeterminados();
    }

    public function updatedClienteTexto(): void
    {
        $this->clienteId = 1;
        $this->mostrarClientes = trim($this->clienteTexto) !== '';
    }

    public function updatedCodigo(): void
    {
        $this->resetErrorBag(['codigo', 'cantidad', 'descuento', 'precio']);
        $this->producto = null;
        $this->precio = '';
    }

    public function updatedLista(): void
    {
        $this->producto = null;
        $this->precio = '';
    }

    public function elegirCliente(int $id): void
    {
        foreach ($this->pantalla()->clientes($this->clienteTexto) as $cliente) {
            if ($cliente['id'] === $id) {
                $this->clienteId = $id > 0 ? $id : 1;
                $this->clienteTexto = $cliente['nombre'];
            }
        }

        $this->mostrarClientes = false;
        $this->enfocar('campo-codigo');
    }

    /** Enter en el cliente: toma la primera sugerencia y pasa al código de barras. */
    public function elegirPrimerCliente(): void
    {
        $clientes = $this->mostrarClientes ? $this->pantalla()->clientes($this->clienteTexto) : [];

        if ($clientes !== []) {
            $this->elegirCliente($clientes[0]['id']);
        } else {
            $this->mostrarClientes = false;
            $this->enfocar('campo-codigo');
        }
    }

    /** Código leído o escrito: «código» o «cantidad*código». Si el producto tiene precio se agrega enseguida. */
    public function procesarCodigo(): void
    {
        $entrada = trim($this->codigo);
        $codigo = $entrada;
        $error = '';

        if (preg_match('/^([1-9][0-9]*)\*([0-9A-Za-z]+)$/', $entrada, $partes) === 1) {
            $this->cantidad = $partes[1];
            $codigo = $partes[2];
        }

        $producto = $codigo !== '' ? $this->pantalla()->productoPorCodigo($codigo, (int) $this->lista) : null;

        if ($codigo !== '' && $producto === null) {
            $error = 'No se encontró un producto activo con el código ' . $codigo . '.';
        }

        $this->resetErrorBag(['codigo', 'cantidad', 'descuento', 'precio']);

        if ($error !== '') {
            $this->addError('codigo', $error);
            $this->enfocar('campo-codigo');
        } elseif ($producto !== null) {
            $this->preparar($producto);
            $this->codigo = $producto['codigo_barras'] !== '' ? $producto['codigo_barras'] : $producto['codigo'];

            if (! $producto['sin_precio']) {
                $this->agregar();
            }
        } else {
            $this->abrirBuscador();
        }
    }

    public function abrirBuscador(): void
    {
        $this->buscadorAbierto = true;
        $this->filtro = '';
        $this->enfocar('campo-filtro');
    }

    public function cerrarBuscador(): void
    {
        $this->buscadorAbierto = false;
        $this->enfocar('campo-codigo');
    }

    public function cambiarCampo(string $campo): void
    {
        $this->campo = array_key_exists($campo, self::CAMPOS) ? $campo : 'nombre';
        $this->enfocar('campo-filtro');
    }

    /** Pasa a la pestaña anterior o siguiente del listado. */
    public function moverCampo(int $paso): void
    {
        $campos = array_keys($this->camposConDatos($this->articulos()));
        $actual = array_search($this->campo, $campos, true);
        $indice = $actual === false ? 0 : ($actual + $paso + count($campos)) % count($campos);
        $this->campo = $campos[$indice];
        $this->enfocar('campo-filtro');
    }

    /** Elige un artículo del listado: con precio pasa a la cantidad; sin precio pide el precio. */
    public function elegirProducto(int $id): void
    {
        foreach ($this->articulos() as $producto) {
            if ($producto['id'] === $id) {
                $this->preparar($producto);
                $this->cantidad = '1';
                $this->codigo = $producto['codigo_barras'] !== '' ? $producto['codigo_barras'] : $producto['codigo'];
                $this->enfocar($producto['sin_precio'] ? 'campo-precio' : 'campo-cantidad');
            }
        }

        $this->buscadorAbierto = false;
    }

    public function elegirPrimero(): void
    {
        $articulos = $this->articulos();

        if ($articulos !== []) {
            $this->elegirProducto($articulos[0]['id']);
        }
    }

    public function agregar(): void
    {
        $producto = $this->producto;
        $cantidad = (float) str_replace(',', '.', $this->cantidad);
        $descuento = (float) str_replace(',', '.', $this->descuento);
        $precio = trim(str_replace(',', '.', $this->precio));
        $requierePrecio = (bool) ($producto['sin_precio'] ?? false);
        [$campoError, $error] = match (true) {
            $producto === null => ['codigo', 'Seleccioná o ingresá un producto activo antes de agregar.'],
            $cantidad <= 0 => ['cantidad', 'Ingresá una cantidad válida mayor que cero.'],
            $descuento < 0 || $descuento > 100 => ['descuento', 'Ingresá un descuento entre 0 y 100.'],
            $requierePrecio && (! is_numeric($precio) || (float) $precio < 0) => ['precio', 'Ingresá un precio válido para este producto.'],
            default => ['cantidad', ''],
        };
        $this->resetErrorBag(['codigo', 'cantidad', 'descuento', 'precio']);

        if ($error === '') {
            $resultado = $this->pantalla()->agregar(
                (int) $producto['id'],
                $this->cantidad,
                $this->descuento,
                $requierePrecio ? $precio : null,
                (string) ($producto['codigo_barras'] !== '' ? $producto['codigo_barras'] : $this->codigo),
                (int) $this->lista
            );
            $error = $resultado['ok'] ? '' : ($resultado['error'] !== '' ? $resultado['error'] : 'No se pudo agregar el producto.');
        }

        if ($error !== '') {
            // Sin aviso flotante: el mensaje queda en rojo debajo del campo (pedido del 2026-12-01).
            $this->addError($campoError, $error);
            $this->enfocar('campo-' . $campoError);
        } else {
            $this->limpiarCarga();
            $this->enfocar('campo-codigo');
        }
    }

    public function actualizarItem(int $idx, string $campo, string $valor): void
    {
        $actual = null;

        foreach ($this->pantalla()->carrito()['items'] as $item) {
            if ($item['idx'] === $idx) {
                $actual = $item;
            }
        }

        if ($actual !== null && in_array($campo, ['cantidad', 'precio_unit', 'descuento'], true)) {
            $actual[$campo] = $valor;
            $resultado = $this->pantalla()->actualizar($idx, $actual['cantidad'], $actual['precio_unit'], $actual['descuento']);

            if (! $resultado['ok']) {
                $this->addError('carrito', $resultado['error'] !== '' ? $resultado['error'] : 'No se pudo actualizar el carrito.');
            }
        }
    }

    public function quitar(int $idx): void
    {
        $this->pantalla()->quitar($idx);
        $this->enfocar('campo-codigo');
    }

    public function vaciar(): void
    {
        $this->resetValidation();
        $this->pantalla()->vaciar();
        $this->limpiarCarga();
        $this->enfocar('campo-codigo');
    }

    /** Forma de pago de la ventana de cobro; «cuenta» pasa al plan cuenta corriente. */
    public function elegirMedio(string $medio): void
    {
        $forma = array_key_exists($medio, self::FORMAS) ? $medio : 'efectivo';
        $this->medio = $forma;
        $this->planPago = $forma === 'cuenta' ? 'CUENTA_CORRIENTE' : 'CONTADO';
        $this->resetValidation();

        if ($this->cobrando) {
            $this->enfocar($this->campoDeCobro());
        }
    }

    /** ← → en la ventana de cobro: forma de pago anterior o siguiente. */
    public function moverMedio(int $paso): void
    {
        $formas = array_keys(self::FORMAS);
        $actual = array_search($this->medio, $formas, true);
        $indice = $actual === false ? 0 : ($actual + $paso + count($formas)) % count($formas);
        $this->elegirMedio($formas[$indice]);
    }

    /** Cuenta corriente: cambiar el «vence en» recalcula solo el primer vencimiento. */
    public function updatedCc(mixed $valor, string $clave): void
    {
        if (in_array($clave, ['intervalo_cantidad', 'intervalo_unidad'], true)) {
            $this->cc['fecha_inicio'] = $this->primerVencimiento();
        }
    }

    /** F4 o Cobrar: abre la ventana de cobro; si ya está abierta, confirma. */
    public function pedirCobro(): void
    {
        $carrito = $this->pantalla()->carrito();
        $error = $carrito['cantidad_items'] <= 0 ? 'Agregá al menos un producto antes de confirmar.' : '';

        if ($error !== '') {
            $this->addError('codigo', $error);
            $this->enfocar('campo-codigo');
        } elseif ($this->cobrando) {
            $this->cobrar();
        } else {
            $this->recibido = '';
            $this->resetValidation();
            $this->cobrando = true;
            $this->enfocar($this->campoDeCobro());
        }
    }

    /** F12: con la ventana de cobro abierta la cierra; si no, vacía la venta. */
    public function teclaCancelar(): void
    {
        if ($this->cobrando) {
            $this->cancelarCobro();
        } else {
            $this->vaciar();
        }
    }

    public function cancelarCobro(): void
    {
        $this->cobrando = false;
        $this->enfocar('campo-codigo');
    }

    /**
     * Confirma la venta. Si el monto recibido está vacío se toma como importe justo.
     * Al terminar: se abre la impresión del comprobante (diálogo de Chrome) y queda lista otra venta con el foco en el código.
     * Un monto recibido inválido se marca en rojo debajo del campo, sin aviso flotante.
     */
    public function cobrar(): void
    {
        $this->resetValidation();
        $pantalla = $this->pantalla();
        $carrito = $pantalla->carrito();
        $recibido = trim(str_replace(',', '.', $this->recibido));
        $error = $carrito['cantidad_items'] <= 0 ? 'Agregá al menos un producto antes de confirmar.' : '';

        if ($error === '' && $this->esEfectivo() && $recibido !== '' && (! is_numeric($recibido) || (float) $recibido < (float) $carrito['total'])) {
            $this->addError('recibido', 'El monto recibido es menor que el total.');
            $error = 'campo';
        }

        if ($error === '' && $this->planPago === 'CUENTA_CORRIENTE' && $pantalla->financiacion((string) $carrito['total'], $this->condicionesCuenta(), $this->cuotasMaximas)['error'] !== '') {
            // El error de las cuotas ya se ve en rojo en la ventana de cobro.
            $error = 'campo';
        }

        if ($error === '') {
            [, $medioPago, $tipoTarjeta] = self::MEDIOS[$this->medio] ?? self::MEDIOS['efectivo'];
            $resultado = $pantalla->confirmar(array_merge($this->condicionesCuenta(), [
                'id_cliente' => $this->clienteId,
                'id_lista_precio' => (int) $this->lista,
                'tipo_comprobante' => (int) $this->tipoComprobante,
                'plan_pago' => $this->planPago,
                'medio_pago' => $medioPago,
                'tipo_tarjeta' => $tipoTarjeta,
                'cuotas_tarjeta' => max(1, (int) $this->cuotasTarjeta),
                'cc_observaciones' => (string) ($this->cc['observaciones'] ?? ''),
                'moneda_id' => $this->monedaId,
                'moneda_codigo' => $this->monedaCodigo,
            ]));
            $error = $resultado['ok'] ? '' : $resultado['mensaje'];

            if ($resultado['ok']) {
                $this->cobrando = false;
                $this->operacion = ['tipo' => $resultado['tipo'], 'id' => $resultado['id'], 'url' => $resultado['url']];
                $this->reimprimir();
                $pantalla->vaciar();
                $this->aplicarPredeterminados();
                $this->limpiarCarga();
                $this->dispatch('aviso', tipo: 'exito', mensaje: $resultado['tipo'] === 'presupuesto' ? 'Presupuesto registrado correctamente.' : $resultado['mensaje']);
                $this->enfocar('campo-codigo');
            }
        }

        if ($error !== '' && $error !== 'campo') {
            $this->addError('general', $error);
        }

        if ($error !== '') {
            $this->enfocar($this->campoDeCobro());
        }
    }

    /** Imprime (o reimprime) el comprobante de la última operación en la misma ventana (UI-032); la dirección la arma el servidor. */
    public function reimprimir(): void
    {
        $id = (int) ($this->operacion['id'] ?? 0);

        if ($id > 0) {
            $url = ($this->operacion['tipo'] ?? '') === 'presupuesto' ? route('presupuestos.ticket', ['id' => $id]) : route('ventas.imprimir', ['id' => $id]);
            $this->mandarAImprimir($url, 'auto_print=1');
        }

        $this->enfocar('campo-codigo');
    }

    public function cerrarOperacion(): void
    {
        $this->operacion = null;
        $this->enfocar('campo-codigo');
    }

    /** Esc: cierra la ventana abierta y vuelve al código de barras. */
    public function escape(): void
    {
        $this->buscadorAbierto = false;
        $this->cobrando = false;
        $this->operacion = null;
        $this->mostrarClientes = false;
        $this->enfocar('campo-codigo');
    }

    public function render(): View
    {
        $pantalla = $this->pantalla();
        $carrito = $pantalla->carrito();
        $articulos = $this->buscadorAbierto ? $this->articulos() : [];
        $total = (float) $carrito['total'];
        $recibido = trim(str_replace(',', '.', $this->recibido));
        $vuelto = $this->cobrando && $recibido !== '' && is_numeric($recibido) ? max(0, (float) $recibido - $total) : 0.0;

        $vista = view('ventas::livewire.nueva-venta', [
            'carrito' => $carrito,
            'listas' => $pantalla->listasPrecios(),
            'tipos' => $pantalla->tiposComprobante(),
            'clientes' => $this->mostrarClientes ? $pantalla->clientes($this->clienteTexto) : [],
            'articulos' => $articulos,
            'campos' => $this->buscadorAbierto ? $this->camposConDatos($articulos) : [],
            'efectivo' => $this->esEfectivo(),
            'credito' => $this->planPago !== 'CUENTA_CORRIENTE' && $this->medio === 'credito',
            'vuelto' => $pantalla->importe((string) round($vuelto, 2)),
            'financiacion' => $this->planPago === 'CUENTA_CORRIENTE' ? $pantalla->financiacion((string) $carrito['total'], $this->condicionesCuenta(), $this->cuotasMaximas) : null,
        ])->extends('core::layouts.base', ['title' => 'Nueva venta'])->section('contenido');

        return $vista;
    }

    /**
     * Artículos activos del listado, filtrados por el campo de la pestaña y ordenados por él.
     *
     * @return list<array<string, mixed>>
     */
    private function articulos(): array
    {
        $filtro = mb_strtolower(trim($this->filtro));
        $campo = array_key_exists($this->campo, self::CAMPOS) ? $this->campo : 'nombre';
        $articulos = [];

        foreach ($this->pantalla()->productos($campo === 'nombre' ? $this->filtro : '', (int) $this->lista, NuevaVentaPantalla::LIMITE_LISTADO) as $producto) {
            if (Busqueda::coincide((string) $producto[$campo], $filtro)) {
                $articulos[] = $producto;
            }
        }

        usort($articulos, static fn (array $a, array $b): int => strnatcasecmp((string) $a[$campo], (string) $b[$campo]));

        return $articulos;
    }

    /**
     * @param  list<array<string, mixed>>  $articulos
     * @return array<string, string>
     */
    private function camposConDatos(array $articulos): array
    {
        $campos = [];

        foreach (self::CAMPOS as $campo => $etiqueta) {
            foreach ($articulos as $articulo) {
                if (trim((string) $articulo[$campo]) !== '') {
                    $campos[$campo] = $etiqueta;
                }
            }
        }

        return $campos !== [] ? $campos : ['nombre' => self::CAMPOS['nombre']];
    }

    /** Campo donde queda el cursor en la ventana de cobro según la forma de pago. */
    private function campoDeCobro(): string
    {
        $campo = match (true) {
            $this->planPago === 'CUENTA_CORRIENTE' => 'campo-cuotas',
            $this->medio === 'efectivo' => 'campo-recibido',
            $this->medio === 'credito' => 'campo-cuotas-tarjeta',
            default => 'boton-confirmar',
        };

        return $campo;
    }

    /** Hoy más «vence en» (cantidad y unidad) de la cuenta corriente. */
    private function primerVencimiento(): string
    {
        $cantidad = max(1, (int) ($this->cc['intervalo_cantidad'] ?? 1));
        $unidad = self::UNIDADES[(string) ($this->cc['intervalo_unidad'] ?? 'MESES')] ?? 'months';
        $fecha = (new \DateTimeImmutable('today'))->modify('+' . $cantidad . ' ' . $unidad)->format('Y-m-d');

        return $fecha;
    }

    private function esEfectivo(): bool
    {
        $efectivo = $this->planPago !== 'CUENTA_CORRIENTE' && $this->medio === 'efectivo';

        return $efectivo;
    }

    private function enfocar(string $id): void
    {
        $this->dispatch('enfocar', id: $id);
    }

    /** @param array<string, mixed> $producto */
    private function preparar(array $producto): void
    {
        $this->producto = [
            'id' => (int) $producto['id'],
            'nombre' => (string) $producto['nombre'],
            'codigo' => (string) $producto['codigo'],
            'codigo_barras' => (string) $producto['codigo_barras'],
            'precio_texto' => (string) $producto['precio_texto'],
            'stock' => (float) $producto['stock'],
            'sin_precio' => (bool) $producto['sin_precio'],
        ];
        $this->precio = '';

        if ($this->producto['sin_precio']) {
            $this->addError('precio', 'Sin precio en esta lista: ingresalo.');
            $this->enfocar('campo-precio');
        }
    }

    private function limpiarCarga(): void
    {
        $this->codigo = '';
        $this->cantidad = '1';
        $this->descuento = '0';
        $this->precio = '';
        $this->producto = null;
    }

    /** @return array<string, mixed> */
    private function condicionesCuenta(): array
    {
        $condiciones = [
            'cc_cuotas' => (int) ($this->cc['cuotas'] ?? 1),
            'cc_fecha_inicio' => (string) ($this->cc['fecha_inicio'] ?? ''),
            'cc_tipo_interes' => (string) ($this->cc['tipo_interes'] ?? 'TOTAL'),
            'cc_interes' => (string) ($this->cc['interes'] ?? '0'),
            'cc_modalidad_vencimiento' => (string) ($this->cc['modalidad'] ?? 'INTERVALO'),
            'cc_intervalo_cantidad' => (int) ($this->cc['intervalo_cantidad'] ?? 1),
            'cc_intervalo_unidad' => (string) ($this->cc['intervalo_unidad'] ?? 'MESES'),
            'cc_dia_fijo' => (int) ($this->cc['dia_fijo'] ?? 1),
        ];

        return $condiciones;
    }

    private function aplicarPredeterminados(): void
    {
        $predeterminados = $this->pantalla()->predeterminados();
        $this->clienteId = (int) $predeterminados['cliente_id'];
        $this->clienteTexto = (string) $predeterminados['cliente_nombre'];
        $this->mostrarClientes = false;
        $this->lista = (string) $predeterminados['lista_precio'];
        $this->tipoComprobante = (string) $predeterminados['tipo_comprobante'];
        $this->planPago = (string) $predeterminados['plan_pago'] === 'CUENTA_CORRIENTE' ? 'CUENTA_CORRIENTE' : 'CONTADO';
        $this->medio = $this->planPago === 'CUENTA_CORRIENTE' ? 'cuenta' : 'efectivo';
        $this->cuotasTarjeta = '1';
        $this->cuotasMaximas = (int) $predeterminados['cuotas_maximas'];
        $this->recibido = '';
        $this->cc = [
            'cuotas' => '1',
            'fecha_inicio' => date('Y-m-d'),
            'tipo_interes' => (string) $predeterminados['tipo_interes'],
            'interes' => (string) $predeterminados['interes'],
            'modalidad' => 'INTERVALO',
            'intervalo_cantidad' => '1',
            'intervalo_unidad' => 'MESES',
            'dia_fijo' => '1',
            'observaciones' => '',
        ];
        $this->cc['fecha_inicio'] = $this->primerVencimiento();
    }

    private function pantalla(): NuevaVentaPantalla
    {
        $this->pantalla ??= new NuevaVentaPantalla(app(Container::class));

        return $this->pantalla;
    }
}
