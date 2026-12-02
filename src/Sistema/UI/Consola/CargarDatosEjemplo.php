<?php

declare(strict_types=1);

namespace Ventas\Sistema\UI\Consola;

use DateTimeImmutable;
use PDO;
use Throwable;
use Ventas\Clientes\Application\CrearCliente;
use Ventas\Clientes\Domain\Entidades\Cliente;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Productos\UI\ProductosPantalla;
use Ventas\Stock\Application\SumarCantidadStock;
use Ventas\Ventas\UI\NuevaVentaPantalla;

/**
 * Carga un comercio de ejemplo con datos que parecen reales (pedido del usuario 2026-12-01 16:52):
 * productos de almacén, kiosco, limpieza y accesorios de celular con su stock, clientes y ventas repartidas
 * en los últimos meses. Usa los mismos caminos que las pantallas (alta de producto, ajuste de stock, alta de cliente,
 * carrito y confirmación de venta), así quedan bien el stock, las cuentas corrientes y las estadísticas.
 * Se ejecuta desde la consola: php artisan datos:ejemplo
 */
final class CargarDatosEjemplo
{
    private const NOMBRES = ['Juan', 'María', 'Carlos', 'Ana', 'Jorge', 'Laura', 'Luis', 'Silvia', 'Diego', 'Gabriela', 'Martín', 'Paula', 'Sergio', 'Valeria', 'Pablo', 'Claudia', 'Ricardo', 'Lorena', 'Fernando', 'Natalia', 'Gustavo', 'Romina', 'Alejandro', 'Florencia', 'Marcelo', 'Carolina', 'Hernán', 'Daniela', 'Sebastián', 'Mariana', 'Javier', 'Cecilia', 'Matías', 'Soledad', 'Lucas', 'Verónica', 'Nicolás', 'Andrea', 'Facundo', 'Julieta', 'Rodrigo', 'Agustina', 'Emiliano', 'Micaela', 'Ramón', 'Graciela', 'Héctor', 'Norma', 'Oscar', 'Beatriz', 'Walter', 'Susana', 'Ezequiel', 'Camila', 'Tomás', 'Lucía', 'Gonzalo', 'Milagros', 'Cristian', 'Rocío'];

    private const APELLIDOS = ['González', 'Rodríguez', 'Gómez', 'Fernández', 'López', 'Díaz', 'Martínez', 'Pérez', 'García', 'Sánchez', 'Romero', 'Sosa', 'Álvarez', 'Torres', 'Ruiz', 'Ramírez', 'Flores', 'Acosta', 'Benítez', 'Medina', 'Suárez', 'Herrera', 'Aguirre', 'Pereyra', 'Gutiérrez', 'Giménez', 'Molina', 'Silva', 'Castro', 'Rojas', 'Ortiz', 'Núñez', 'Luna', 'Juárez', 'Cabrera', 'Ríos', 'Ferreyra', 'Godoy', 'Morales', 'Domínguez', 'Moreno', 'Peralta', 'Vega', 'Carrizo', 'Quiroga', 'Castillo', 'Ledesma', 'Muñoz', 'Ojeda', 'Ponce', 'Vera', 'Vázquez', 'Villalba', 'Cardozo', 'Navarro', 'Ramos', 'Arias', 'Coronel', 'Córdoba', 'Figueroa'];

    private const CIUDADES = [['Posadas', 'Misiones', '3300'], ['Oberá', 'Misiones', '3360'], ['Eldorado', 'Misiones', '3380'], ['Apóstoles', 'Misiones', '3350'], ['Garupá', 'Misiones', '3304'], ['Corrientes', 'Corrientes', '3400'], ['Resistencia', 'Chaco', '3500'], ['Encarnación', 'Itapúa', '6000']];

    private const CALLES = ['Av. Uruguay', 'Bolívar', 'Colón', 'San Martín', 'Córdoba', 'Félix de Azara', 'Ayacucho', 'Junín', 'Buenos Aires', 'Sarmiento', 'Av. López y Planes', 'Santa Fe', 'Entre Ríos', 'Tucumán', 'Belgrano', 'Av. Mitre', 'Rivadavia', 'Catamarca'];

    /**
     * Rubros: [tipos de producto, marcas, variantes, tamaños, costo mínimo, costo máximo, stock mínimo, stock máximo].
     *
     * @var array<string, array{0: list<string>, 1: list<string>, 2: list<string>, 3: list<string>, 4: int, 5: int, 6: int, 7: int}>
     */
    private const RUBROS = [
        'yerba' => [['Yerba Mate'], ['Playadito', 'Taragüi', 'Rosamonte', 'Cruz de Malta', 'Unión', 'La Merced', 'Amanda', 'CBSé', 'Romance', 'Nobleza Gaucha'], ['', 'Suave', 'Barbacuá', 'Despalada', 'Compuesta'], ['500 g', '1 Kg'], 1400, 4200, 20, 120],
        'fideos' => [['Fideos'], ['Matarazzo', 'Lucchetti', 'Don Vicente', 'Terrabusi', 'Favorita', 'Knorr'], ['Spaghetti', 'Tirabuzón', 'Mostachol', 'Moño', 'Codito', 'Cinta', 'Fusilli', 'Dedalitos'], ['500 g'], 700, 1600, 30, 150],
        'arroz' => [['Arroz'], ['Gallo', 'Molinos Ala', 'Lucchetti', 'Dos Hermanos', 'Marolio'], ['Largo Fino', 'Doble Carolina', 'Integral', 'Parboil', 'Yamaní'], ['500 g', '1 Kg'], 900, 2600, 20, 100],
        'aceite' => [['Aceite'], ['Natura', 'Cocinero', 'Cañuelas', 'Lira', 'Ideal'], ['Girasol', 'Mezcla', 'Oliva'], ['900 ml', '1,5 L'], 1800, 9500, 10, 60],
        'galletitas' => [['Galletitas'], ['Bagley', 'Terrabusi', 'Arcor', 'Granix', 'Mauri'], ['Criollitas', 'Express', 'Variedad', 'Rex', 'Sonrisas', 'Chocolinas', 'Mana Vainilla', 'Cerealitas', 'Pepitos', 'Lincoln', 'Opera', 'Tentaciones'], ['118 g', '300 g'], 600, 2200, 20, 120],
        'gaseosa' => [['Gaseosa'], ['Coca Cola', 'Sprite', 'Fanta', 'Pepsi', '7Up', 'Manaos', 'Paso de los Toros', 'Schweppes'], ['', 'Zero', 'Sin Azúcar'], ['500 ml', '1,5 L', '2,25 L'], 800, 3200, 24, 144],
        'agua' => [['Agua Mineral'], ['Villavicencio', 'Villa del Sur', 'Glaciar', 'Eco de los Andes', 'Nestlé Pureza Vital'], ['Sin Gas', 'Con Gas'], ['500 ml', '1,5 L', '2 L'], 500, 1500, 24, 120],
        'cerveza' => [['Cerveza'], ['Quilmes', 'Brahma', 'Andes', 'Stella Artois', 'Patagonia', 'Corona', 'Heineken', 'Schneider', 'Imperial'], ['Rubia', 'Negra', 'Roja', 'IPA'], ['Lata 473 ml', 'Botella 1 L'], 900, 3500, 24, 144],
        'leche' => [['Leche'], ['La Serenísima', 'SanCor', 'Ilolay', 'Milkaut', 'Tregar'], ['Entera', 'Descremada', 'Larga Vida Entera', 'Sin Lactosa'], ['1 L'], 900, 1900, 12, 60],
        'yogur' => [['Yogur'], ['La Serenísima', 'SanCor', 'Ser', 'Yogurísimo', 'Ilolay'], ['Frutilla', 'Vainilla', 'Durazno', 'Natural', 'Bebible Frutilla'], ['190 g', '1 L'], 500, 2400, 10, 50],
        'dulce' => [['Dulce de Leche'], ['La Serenísima', 'Chimbote', 'SanCor', 'Havanna', 'Ilolay'], ['Clásico', 'Repostero'], ['400 g', '1 Kg'], 1500, 5200, 10, 60],
        'cafe' => [['Café'], ['La Virginia', 'Cabrales', 'Nescafé', 'Bonafide', 'Dolca', 'Arlistán'], ['Molido', 'Instantáneo', 'Torrado Intenso'], ['170 g', '250 g', '500 g'], 2500, 9800, 6, 40],
        'te' => [['Té'], ['Taragüi', 'La Virginia', 'Green Hills', 'Crysf', 'Inti Zen'], ['Común', 'Manzanilla', 'Boldo', 'Tilo', 'Verde', 'Frutos Rojos'], ['25 saquitos', '50 saquitos'], 500, 1800, 10, 60],
        'azucar' => [['Azúcar'], ['Ledesma', 'Chango', 'Domino', 'Mamá Cocina'], ['Común', 'Impalpable', 'Mascabo'], ['500 g', '1 Kg'], 800, 2400, 20, 120],
        'harina' => [['Harina'], ['Pureza', 'Blancaflor', 'Morixe', 'Favorita', 'Cañuelas'], ['000', '0000', 'Leudante', 'Integral'], ['1 Kg'], 700, 1600, 20, 100],
        'tomate' => [['Puré de Tomate', 'Tomate Perita', 'Salsa Pomarola'], ['Arcor', 'La Campagnola', 'Noel', 'Alco', 'Marolio'], [''], ['340 g', '520 g'], 500, 1500, 20, 100],
        'conservas' => [['Atún', 'Arvejas', 'Choclo Cremoso', 'Lentejas', 'Duraznos en Almíbar'], ['La Campagnola', 'Gomes da Costa', 'Arcor', 'Inca', 'Marolio'], [''], ['170 g', '300 g', '820 g'], 700, 3800, 10, 60],
        'detergente' => [['Detergente'], ['Magistral', 'Ala', 'Cif', 'Ayudín', 'Mr. Músculo'], ['Limón', 'Original', 'Ultra'], ['500 ml', '750 ml'], 900, 2800, 10, 60],
        'lavandina' => [['Lavandina'], ['Ayudín', 'Querubín', 'Odex'], ['Clásica', 'Gel'], ['1 L', '2 L'], 700, 2100, 10, 60],
        'jabonropa' => [['Jabón en Polvo', 'Jabón Líquido'], ['Ala', 'Skip', 'Ariel', 'Drive', 'Zorro'], ['Matic', 'Baja Espuma'], ['800 g', '3 L'], 2500, 12000, 6, 40],
        'papel' => [['Papel Higiénico', 'Rollo de Cocina'], ['Higienol', 'Elite', 'Campanita', 'Felpita', 'Sussex'], ['Simple Hoja', 'Doble Hoja'], ['x4', 'x12'], 1100, 7200, 10, 60],
        'higiene' => [['Shampoo', 'Acondicionador'], ['Sedal', 'Pantene', 'Dove', 'Head & Shoulders', 'Elvive', 'Plusbelle'], ['Ceramidas', 'Restauración', 'Control Caspa', 'Rizos', 'Liso'], ['350 ml', '750 ml'], 1800, 6500, 6, 40],
        'desodorante' => [['Desodorante'], ['Rexona', 'Axe', 'Dove', 'Nivea', 'Dove Men'], ['Aerosol', 'Roll On', 'Barra'], ['150 ml', '50 ml'], 1600, 4200, 6, 40],
        'dental' => [['Pasta Dental', 'Cepillo Dental'], ['Colgate', 'Kolynos', 'Sensodyne', 'Oral-B'], ['Total 12', 'Blanqueadora', 'Triple Acción', 'Medio', 'Suave'], ['90 g', 'x1'], 900, 4800, 10, 60],
        'alfajor' => [['Alfajor'], ['Jorgito', 'Guaymallén', 'Havanna', 'Cachafaz', 'Fantoche', 'Terrabusi', 'Milka', 'Aguila'], ['Chocolate', 'Blanco', 'Triple', 'Dulce de Leche', 'Mousse'], ['Unidad'], 350, 1900, 24, 200],
        'chocolate' => [['Chocolate'], ['Milka', 'Cofler', 'Arcor', 'Águila', 'Shot', 'Block'], ['con Leche', 'Almendras', 'Amargo 70%', 'Relleno Dulce de Leche'], ['55 g', '100 g', '170 g'], 600, 3800, 12, 100],
        'snacks' => [['Papas Fritas', 'Palitos Salados', 'Maní Salado', 'Chizitos'], ['Lays', 'Pringles', 'Krachitos', 'Pehuamar', 'Kesbun'], ['Clásicas', 'Jamón', 'Queso', 'Crema y Cebolla'], ['80 g', '150 g'], 700, 3600, 12, 80],
        'golosinas' => [['Caramelos', 'Chicles', 'Gomitas', 'Turrón'], ['Arcor', 'Beldent', 'Mogul', 'Misky', 'Butter Toffees', 'Topline'], ['Menta', 'Frutilla', 'Surtido', 'Ácidas'], ['Unidad', 'Bolsa 150 g'], 150, 2200, 20, 200],
        'funda' => [['Funda'], ['Samsung A10', 'Samsung A12', 'Samsung A14', 'Samsung A15', 'Samsung A24', 'Samsung A34', 'Samsung A54', 'Samsung S23', 'Motorola G13', 'Motorola G23', 'Motorola G34', 'Motorola E13', 'iPhone 11', 'iPhone 12', 'iPhone 13', 'iPhone 14', 'iPhone 15', 'Xiaomi Redmi 12', 'Xiaomi Redmi Note 12', 'Xiaomi Redmi Note 13'], ['Silicona', 'Antigolpe', 'Transparente', 'Tipo Libro'], [''], 1500, 6500, 2, 15],
        'vidrio' => [['Vidrio Templado'], ['Samsung A10', 'Samsung A12', 'Samsung A14', 'Samsung A15', 'Samsung A24', 'Samsung A34', 'Samsung A54', 'Motorola G13', 'Motorola G23', 'Motorola G34', 'Motorola E13', 'iPhone 11', 'iPhone 12', 'iPhone 13', 'iPhone 14', 'Xiaomi Redmi 12', 'Xiaomi Redmi Note 12', 'Xiaomi Redmi Note 13'], ['9D', 'Hidrogel', 'Privacidad'], [''], 800, 4200, 3, 25],
        'cargador' => [['Cargador', 'Cable'], ['Samsung', 'Motorola', 'Xiaomi', 'Apple', 'Noga', 'Kolke', 'Soul'], ['USB-C 25W', 'USB-C 20W', 'Micro USB 2A', 'Lightning 1 m', 'USB-C a USB-C 2 m', 'USB-C 1 m', 'Auto 2 USB'], [''], 1800, 18000, 2, 20],
        'audio' => [['Auriculares', 'Parlante Bluetooth'], ['JBL', 'Xiaomi', 'Samsung', 'Philips', 'Noga', 'Sony', 'Panacom'], ['Tune 110', 'Buds 4', 'In Ear', 'Vincha', 'Go 3', 'Mini', 'Sport'], [''], 4500, 65000, 1, 12],
        'memoria' => [['Memoria microSD', 'Pendrive'], ['Kingston', 'SanDisk', 'Samsung EVO', 'Verbatim'], ['32 GB', '64 GB', '128 GB', '256 GB'], [''], 3500, 32000, 2, 20],
    ];

    /** Formas de cobro y su peso (cuenta corriente solo con clientes con nombre). */
    private const FORMAS = [['efectivo', 'EFECTIVO', '', 44], ['debito', 'TARJETA', 'DEBITO', 20], ['credito', 'TARJETA', 'CREDITO', 11], ['transferencia', 'TRANSFERENCIA', '', 13], ['qr', 'QR', '', 7], ['cuenta', 'EFECTIVO', '', 5]];

    private readonly PDO $pdo;

    /** @var list<array<string, string>>|null */
    private ?array $columnasFecha = null;

    /** @var array<string, array<string, int>> */
    private array $tablasConId = [];

    public function __construct(private readonly Container $container)
    {
        $this->pdo = $container->get(PDO::class);
    }

    /**
     * @param  callable(string): void  $informar
     * @return array{productos: int, clientes: int, ventas: int, presupuestos: int, errores: list<string>}
     */
    public function ejecutar(int $productos, int $clientes, int $ventas, int $meses, callable $informar): array
    {
        mt_srand(20261201);
        // El carrito de Nueva venta vive en la sesión de PHP: en la consola se abre una sin cookies.
        ini_set('session.use_cookies', '0');

        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }

        $resultado = ['productos' => 0, 'clientes' => 0, 'ventas' => 0, 'presupuestos' => 0, 'errores' => []];

        $informar('Cargando productos y stock…');
        $resultado['productos'] = $this->cargarProductos($productos, $resultado['errores']);
        $informar('Productos nuevos: ' . $resultado['productos']);

        $informar('Cargando clientes…');
        $resultado['clientes'] = $this->cargarClientes($clientes, $resultado['errores']);
        $informar('Clientes nuevos: ' . $resultado['clientes']);

        $informar('Cargando ventas de los últimos ' . $meses . ' meses (puede tardar unos minutos)…');
        [$resultado['ventas'], $resultado['presupuestos']] = $this->cargarVentas($ventas, $meses, $resultado['errores'], $informar);
        $informar('Ventas nuevas: ' . $resultado['ventas'] . ' · Presupuestos: ' . $resultado['presupuestos']);
        $resultado['errores'] = array_slice(array_values(array_unique($resultado['errores'])), 0, 15);

        return $resultado;
    }

    /** @param list<string> $errores */
    private function cargarProductos(int $cantidad, array &$errores): int
    {
        $pantalla = new ProductosPantalla($this->container);
        $moneda = $pantalla->codigoMonedaPrincipal();
        $listas = $pantalla->listas();
        $existentes = array_flip(array_map('mb_strtolower', $this->pdo->query('SELECT nombre FROM productos')->fetchAll(PDO::FETCH_COLUMN)));
        $codigos = array_flip($this->pdo->query("SELECT cod_barras FROM productos WHERE cod_barras IS NOT NULL AND cod_barras <> ''")->fetchAll(PDO::FETCH_COLUMN));
        $candidatos = $this->catalogo();
        $sumar = $this->container->get(SumarCantidadStock::class);
        $buscarStock = $this->pdo->prepare('SELECT id_stock FROM productos WHERE cod_barras = ? ORDER BY id DESC LIMIT 1');
        $minimo = $this->pdo->prepare('UPDATE stock SET stock_minimo = ?, stock_maximo = ? WHERE id = ?');
        $creados = 0;

        foreach ($candidatos as [$nombre, $rubro, $factor]) {
            if ($creados < $cantidad && ! isset($existentes[mb_strtolower($nombre)])) {
                [, , , , $costoMin, $costoMax, $stockMin, $stockMax] = self::RUBROS[$rubro];
                $codigo = $this->codigoBarras($codigos);
                $costo = $this->redondear(mt_rand($costoMin, $costoMax) * $factor);
                $ganancia = (string) [25, 30, 35, 40, 45, 50, 60][mt_rand(0, 6)];
                $porListas = [];

                foreach ($listas as $lista) {
                    $esCosto = mb_strtolower((string) $lista['nombre']) === 'costo';
                    $esPublico = in_array(mb_strtolower((string) $lista['nombre']), ['público', 'publico'], true);
                    $porListas[(int) $lista['id']] = ['porcentaje' => $esCosto ? '0' : ($esPublico ? $ganancia : (string) max(10, (int) $ganancia - 15))];
                }

                try {
                    $guardado = $pantalla->guardar(null, [
                        'codigo_barras' => $codigo,
                        'nombre' => $nombre,
                        'precio_costo' => (string) $costo,
                        'moneda_costo' => $moneda,
                        'ganancia' => $ganancia,
                        'tipo_stock_producto' => 'unico',
                        'id_stock' => '',
                        'factor_conversion' => '1',
                        'activo' => '1',
                        'listas' => $porListas,
                    ]);

                    if ($guardado['ok']) {
                        $creados++;
                        $existentes[mb_strtolower($nombre)] = true;
                        $buscarStock->execute([$codigo]);
                        $idStock = (int) $buscarStock->fetchColumn();

                        if ($idStock > 0) {
                            $tope = mt_rand($stockMin, $stockMax);
                            $sumar->ejecutar($idStock, (float) $tope, 0, 'Compra a proveedor');
                            $minimo->execute([max(1, (int) round($tope * 0.15)), $tope * 2, $idStock]);
                        }
                    } else {
                        $errores[] = 'Producto ' . $nombre . ': ' . $guardado['mensaje'];
                    }
                } catch (Throwable $error) {
                    $errores[] = 'Producto ' . $nombre . ': ' . $error->getMessage();
                }
            }
        }

        return $creados;
    }

    /** @param list<string> $errores */
    private function cargarClientes(int $cantidad, array &$errores): int
    {
        $crear = $this->container->get(CrearCliente::class);
        $documentos = array_flip($this->pdo->query("SELECT numero_documento_normalizado FROM clientes WHERE numero_documento_normalizado IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN));
        $creados = 0;
        $intentos = 0;

        while ($creados < $cantidad && $intentos < $cantidad * 3) {
            $intentos++;
            $nombre = self::NOMBRES[mt_rand(0, count(self::NOMBRES) - 1)];
            $nombre .= mt_rand(1, 100) <= 25 ? ' ' . self::NOMBRES[mt_rand(0, count(self::NOMBRES) - 1)] : '';
            $apellido = self::APELLIDOS[mt_rand(0, count(self::APELLIDOS) - 1)];
            $dni = (string) mt_rand(18000000, 46999999);
            [$ciudad, $provincia, $postal] = self::CIUDADES[mt_rand(0, count(self::CIUDADES) - 1)];

            if (! isset($documentos[$dni])) {
                $usuarioCorreo = $this->sinAcentos(mb_strtolower(explode(' ', $nombre)[0] . '.' . $apellido));
                $credito = mt_rand(1, 100) <= 30;

                try {
                    $crear->ejecutar(new Cliente(
                        id: null,
                        nombre: $nombre,
                        numeroDocumento: $dni,
                        tipoDocumento: 'DNI',
                        email: mt_rand(1, 100) <= 60 ? $usuarioCorreo . mt_rand(1, 99) . ['@gmail.com', '@hotmail.com', '@yahoo.com.ar', '@outlook.com'][mt_rand(0, 3)] : null,
                        telefono: mt_rand(1, 100) <= 40 ? '0376 44' . mt_rand(10000, 99999) : null,
                        direccion: self::CALLES[mt_rand(0, count(self::CALLES) - 1)] . ' ' . mt_rand(100, 4800),
                        apellido: $apellido,
                        celular: '376 4' . mt_rand(100000, 999999),
                        ciudad: $ciudad,
                        provincia: $provincia,
                        codigoPostal: $postal,
                        condicionComercial: $credito ? 'Cuenta corriente' : 'Contado',
                        limiteCredito: $credito ? (float) (mt_rand(5, 40) * 10000) : 0.0,
                    ));
                    $documentos[$dni] = true;
                    $creados++;
                } catch (Throwable $error) {
                    $errores[] = 'Cliente ' . $nombre . ' ' . $apellido . ': ' . $error->getMessage();
                }
            }
        }

        return $creados;
    }

    /**
     * @param  list<string>  $errores
     * @param  callable(string): void  $informar
     * @return array{0: int, 1: int}
     */
    private function cargarVentas(int $cantidad, int $meses, array &$errores, callable $informar): array
    {
        $pantalla = new NuevaVentaPantalla($this->container);
        $predeterminados = $pantalla->predeterminados();
        $contexto = $pantalla->contexto();
        $lista = (int) $predeterminados['lista_precio'];
        $productos = array_map('intval', $this->pdo->query('SELECT p.id FROM productos p INNER JOIN stock s ON s.id = p.id_stock WHERE p.activo = 1 AND s.cantidad > 0')->fetchAll(PDO::FETCH_COLUMN));
        $populares = array_slice($productos, 0, max(1, (int) (count($productos) * 0.2)));
        $clientes = array_map('intval', $this->pdo->query('SELECT id FROM clientes WHERE activo = 1 AND es_sistema = 0')->fetchAll(PDO::FETCH_COLUMN));
        $fechas = $this->fechasVentas($cantidad, $meses);
        $ventas = 0;
        $presupuestos = 0;

        foreach ($fechas as $numero => $fecha) {
            $pantalla->vaciar();
            $items = mt_rand(1, 100) <= 55 ? 1 : mt_rand(2, 7);

            for ($i = 0; $i < $items && $productos !== []; $i++) {
                $id = mt_rand(1, 100) <= 60 ? $populares[mt_rand(0, count($populares) - 1)] : $productos[mt_rand(0, count($productos) - 1)];
                $pantalla->agregar($id, (string) (mt_rand(1, 100) <= 75 ? 1 : mt_rand(2, 4)), mt_rand(1, 100) <= 8 ? '10' : '0', null, '', $lista);
            }

            $forma = $this->elegirForma();
            $conCliente = $clientes !== [] && ($forma[0] === 'cuenta' || mt_rand(1, 100) <= 30);
            $presupuesto = $forma[0] !== 'cuenta' && mt_rand(1, 100) <= 3;
            $cuotas = [1, 2, 3, 3, 6, 6, 12][mt_rand(0, 6)];

            if ($pantalla->carrito()['cantidad_items'] > 0) {
                $confirmado = $pantalla->confirmar([
                    'id_cliente' => $conCliente ? $clientes[mt_rand(0, count($clientes) - 1)] : (int) $predeterminados['cliente_id'],
                    'id_lista_precio' => $lista,
                    'tipo_comprobante' => $presupuesto ? 99 : (int) $predeterminados['tipo_comprobante'],
                    'plan_pago' => $forma[0] === 'cuenta' ? 'CUENTA_CORRIENTE' : 'CONTADO',
                    'medio_pago' => $forma[1],
                    'tipo_tarjeta' => $forma[2],
                    'cuotas_tarjeta' => $forma[0] === 'credito' ? [1, 3, 6][mt_rand(0, 2)] : 1,
                    'cc_cuotas' => $cuotas,
                    'cc_fecha_inicio' => $fecha->modify('+1 month')->format('Y-m-d'),
                    'cc_tipo_interes' => 'TOTAL',
                    'cc_interes' => $cuotas > 3 ? '15' : '0',
                    'cc_modalidad_vencimiento' => 'INTERVALO',
                    'cc_intervalo_cantidad' => 1,
                    'cc_intervalo_unidad' => 'MESES',
                    'moneda_id' => (int) $contexto->monedaId(),
                    'moneda_codigo' => (string) $contexto->codigo(),
                ]);

                if ($confirmado['ok'] && $confirmado['id'] > 0) {
                    $this->fecharOperacion($presupuesto ? 'presupuestos' : 'ventas', $presupuesto ? 'id_presupuesto' : 'id_venta', $confirmado['id'], $fecha);
                    $presupuesto ? $presupuestos++ : $ventas++;
                } else {
                    $errores[] = 'Venta: ' . $confirmado['mensaje'];
                }
            }

            if (($numero + 1) % 250 === 0) {
                $informar('  ' . ($numero + 1) . ' de ' . count($fechas) . '…');
            }
        }

        $pantalla->vaciar();

        return [$ventas, $presupuestos];
    }

    /** Pone la fecha de la operación en la venta (o presupuesto) y en las tablas que la acompañan (pagos, cuenta corriente). */
    private function fecharOperacion(string $tabla, string $columnaId, int $id, DateTimeImmutable $fecha): void
    {
        $this->columnasFecha ??= $this->pdo->query(
            "SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME IN ('fecha', 'creado_en', 'created_at')"
        )->fetchAll(PDO::FETCH_ASSOC);
        $this->tablasConId[$columnaId] ??= array_flip($this->pdo->query(
            "SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = " . $this->pdo->quote($columnaId)
        )->fetchAll(PDO::FETCH_COLUMN));
        $texto = $fecha->format('Y-m-d H:i:s');

        foreach ($this->columnasFecha as $columna) {
            $nombreTabla = (string) $columna['TABLE_NAME'];
            $sql = match (true) {
                $nombreTabla === $tabla => 'UPDATE `' . $tabla . '` SET `' . $columna['COLUMN_NAME'] . '` = ? WHERE id = ?',
                isset($this->tablasConId[$columnaId][$nombreTabla]) => 'UPDATE `' . $nombreTabla . '` SET `' . $columna['COLUMN_NAME'] . '` = ? WHERE `' . $columnaId . '` = ?',
                default => '',
            };

            if ($sql !== '') {
                $this->pdo->prepare($sql)->execute([$texto, $id]);
            }
        }
    }

    /**
     * Fechas de las ventas: más movimiento en los meses recientes, de lunes a sábado y en horario de comercio.
     *
     * @return list<DateTimeImmutable>
     */
    private function fechasVentas(int $cantidad, int $meses): array
    {
        $hoy = new DateTimeImmutable('now');
        $dias = max(1, (int) $hoy->diff($hoy->modify('-' . $meses . ' months'))->days);
        $fechas = [];

        while (count($fechas) < $cantidad) {
            $atras = (int) floor($dias * (1 - sqrt(mt_rand(0, 1000000) / 1000000)));
            $dia = $hoy->modify('-' . $atras . ' days');
            $esDomingo = (int) $dia->format('N') === 7;
            $hora = mt_rand(1, 100) <= 55 ? mt_rand(8, 12) : mt_rand(16, 20);
            $momento = $dia->setTime($hora, mt_rand(0, 59), mt_rand(0, 59));

            if ((! $esDomingo || mt_rand(1, 100) <= 15) && $momento <= $hoy) {
                $fechas[] = $momento;
            }
        }

        usort($fechas, static fn (DateTimeImmutable $a, DateTimeImmutable $b): int => $a <=> $b);

        return $fechas;
    }

    /** @return array{0: string, 1: string, 2: string, 3: int} */
    private function elegirForma(): array
    {
        $tirada = mt_rand(1, array_sum(array_column(self::FORMAS, 3)));
        $elegida = null;

        foreach (self::FORMAS as $forma) {
            $tirada -= $forma[3];
            $elegida ??= $tirada <= 0 ? $forma : null;
        }

        return $elegida ?? self::FORMAS[0];
    }

    /**
     * Combinaciones de rubro, marca, variante y tamaño, mezcladas siempre igual. [nombre, rubro, factor de precio por tamaño].
     *
     * @return list<array{0: string, 1: string, 2: float}>
     */
    private function catalogo(): array
    {
        $catalogo = [];

        foreach (self::RUBROS as $rubro => [$tipos, $marcas, $variantes, $tamanos]) {
            foreach ($tipos as $tipo) {
                foreach ($marcas as $marca) {
                    foreach ($variantes as $variante) {
                        foreach ($tamanos as $posicion => $tamano) {
                            $nombre = trim(preg_replace('/\s+/', ' ', $tipo . ' ' . $marca . ' ' . $variante . ' ' . $tamano));
                            $catalogo[$nombre] = [$nombre, $rubro, 1 + $posicion * 0.8];
                        }
                    }
                }
            }
        }

        $catalogo = array_values($catalogo);
        $total = count($catalogo);

        for ($i = $total - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$catalogo[$i], $catalogo[$j]] = [$catalogo[$j], $catalogo[$i]];
        }

        return $catalogo;
    }

    /** Código EAN-13 argentino (779…) con dígito verificador, sin repetir. @param array<string, mixed> $usados */
    private function codigoBarras(array &$usados): string
    {
        $codigo = '';

        while ($codigo === '' || isset($usados[$codigo])) {
            $base = '779' . str_pad((string) mt_rand(0, 999999999), 9, '0', STR_PAD_LEFT);
            $suma = 0;

            foreach (str_split($base) as $posicion => $digito) {
                $suma += (int) $digito * ($posicion % 2 === 0 ? 1 : 3);
            }

            $codigo = $base . (string) ((10 - $suma % 10) % 10);
        }

        $usados[$codigo] = true;

        return $codigo;
    }

    private function redondear(float $importe): int
    {
        $paso = $importe >= 10000 ? 500 : ($importe >= 1000 ? 50 : 10);
        $redondeado = (int) max($paso, round($importe / $paso) * $paso);

        return $redondeado;
    }

    private function sinAcentos(string $texto): string
    {
        $limpio = strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'ü' => 'u', ' ' => '']);

        return $limpio;
    }
}
