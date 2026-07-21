<?php

declare(strict_types=1);

namespace Ventas\Clientes\Domain\Entidades;

use InvalidArgumentException;
use Ventas\Clientes\Domain\Servicios\DocumentoCliente;

final class Cliente
{
    public const ID_CONSUMIDOR_FINAL = 1;

    public function __construct(
        private readonly ?int $id,
        private readonly string $nombre,
        private readonly ?string $numeroDocumento = null,
        private readonly string $tipoDocumento = 'DNI',
        private readonly string $condicionIva = 'Consumidor Final',
        private readonly ?string $email = null,
        private readonly ?string $telefono = null,
        private readonly ?string $direccion = null,
        private readonly ?int $idListaPrecio = null,
        private readonly ?string $listaPrecioNombre = null,
        private readonly ?string $creadoEn = null,
        private readonly string $apellido = '',
        private readonly ?string $razonSocial = null,
        private readonly ?string $celular = null,
        private readonly ?string $ciudad = null,
        private readonly ?string $provincia = null,
        private readonly ?string $codigoPostal = null,
        private readonly ?string $observaciones = null,
        private readonly string $condicionComercial = 'Contado',
        private readonly float $limiteCredito = 0.0,
        private readonly bool $activo = true,
        private readonly bool $esSistema = false
    ) {
        $this->validar();
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function nombre(): string
    {
        return $this->nombre;
    }

    public function apellido(): string
    {
        return $this->apellido;
    }

    public function nombreCompleto(): string
    {
        $nombreCompleto = trim($this->nombre.' '.$this->apellido);

        return $nombreCompleto;
    }

    public function razonSocial(): ?string
    {
        return $this->razonSocial;
    }

    public function documento(): ?string
    {
        return $this->numeroDocumento;
    }

    public function numeroDocumentoNormalizado(): ?string
    {
        $normalizado = DocumentoCliente::normalizar((string) $this->numeroDocumento);
        $resultado = $normalizado !== '' ? $normalizado : null;

        return $resultado;
    }

    public function tipoDocumento(): string
    {
        return strtoupper($this->tipoDocumento);
    }

    public function condicionIva(): string
    {
        return $this->condicionIva;
    }

    public function email(): ?string
    {
        return $this->email;
    }

    public function telefono(): ?string
    {
        return $this->telefono;
    }

    public function celular(): ?string
    {
        return $this->celular;
    }

    public function direccion(): ?string
    {
        return $this->direccion;
    }

    public function ciudad(): ?string
    {
        return $this->ciudad;
    }

    public function provincia(): ?string
    {
        return $this->provincia;
    }

    public function codigoPostal(): ?string
    {
        return $this->codigoPostal;
    }

    public function observaciones(): ?string
    {
        return $this->observaciones;
    }

    public function idListaPrecio(): ?int
    {
        return $this->idListaPrecio;
    }

    public function listaPrecioNombre(): ?string
    {
        return $this->listaPrecioNombre;
    }

    public function condicionComercial(): string
    {
        return $this->condicionComercial;
    }

    public function limiteCredito(): float
    {
        return $this->limiteCredito;
    }

    public function activo(): bool
    {
        return $this->activo;
    }

    public function esSistema(): bool
    {
        return $this->esSistema;
    }

    public function creadoEn(): ?string
    {
        return $this->creadoEn;
    }

    public function esConsumidorFinal(): bool
    {
        $resultado = $this->esSistema || $this->id === self::ID_CONSUMIDOR_FINAL;

        return $resultado;
    }

    public function puedeEditarse(): bool
    {
        $resultado = ! $this->esConsumidorFinal();

        return $resultado;
    }

    public function puedeEliminarse(): bool
    {
        $resultado = ! $this->esConsumidorFinal();

        return $resultado;
    }

    /**
     * @return array<string, mixed>
     */
    public function comoArray(): array
    {
        $datos = [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'apellido' => $this->apellido,
            'nombre_completo' => $this->nombreCompleto(),
            'razon_social' => $this->razonSocial,
            'tipo_documento' => $this->tipoDocumento(),
            'numero_documento' => $this->numeroDocumento,
            'numero_documento_normalizado' => $this->numeroDocumentoNormalizado(),
            'documento' => $this->numeroDocumento,
            'telefono' => $this->telefono,
            'celular' => $this->celular,
            'email' => $this->email,
            'direccion' => $this->direccion,
            'ciudad' => $this->ciudad,
            'provincia' => $this->provincia,
            'codigo_postal' => $this->codigoPostal,
            'observaciones' => $this->observaciones,
            'id_lista_precio' => $this->idListaPrecio,
            'lista_precio' => $this->listaPrecioNombre,
            'condicion_iva' => $this->condicionIva,
            'condicion_comercial' => $this->condicionComercial,
            'limite_credito' => $this->limiteCredito,
            'activo' => $this->activo,
            'es_sistema' => $this->esSistema,
            'creado_en' => $this->creadoEn,
        ];

        return $datos;
    }

    private function validar(): void
    {
        if (trim($this->nombre) === '') {
            throw new InvalidArgumentException('El nombre del cliente es obligatorio.');
        }

        if ($this->id !== null && $this->id < 1) {
            throw new InvalidArgumentException('El ID del cliente debe ser positivo.');
        }

        if ($this->idListaPrecio !== null && $this->idListaPrecio < 1) {
            throw new InvalidArgumentException('La lista de precios seleccionada no es válida.');
        }

        if ($this->limiteCredito < 0) {
            throw new InvalidArgumentException('El límite de crédito no puede ser negativo.');
        }

        DocumentoCliente::validar($this->tipoDocumento, $this->numeroDocumento, $this->esConsumidorFinal());
    }
}
