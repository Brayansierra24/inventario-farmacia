<?php
namespace App\Servicios;

use App\Nucleo\Conexion;
use App\Nucleo\ErrorNegocio;
use App\Repositorios\MedicamentoRepositorio;
use App\Repositorios\MovimientoRepositorio;

/** Entradas y salidas: la única forma de cambiar el stock. */
class MovimientoServicio
{
    private const STOCK_MAXIMO = 1000000;

    public function __construct(
        private Conexion $bd,
        private MedicamentoRepositorio $medicamentos,
        private MovimientoRepositorio $movimientos,
    ) {}

    public function listar(?int $medicamentoId = null): array
    {
        return $this->movimientos->listar($medicamentoId);
    }

    /** Actualiza el stock y guarda el historial en una sola transacción. */
    public function registrar(array $datos, int $usuarioId): array
    {
        $medicamentoId = Validador::entero($datos, 'medicamento_id', 'El medicamento', 1, 4294967295);
        $tipo = $datos['tipo'] ?? '';
        if (!in_array($tipo, ['entrada', 'salida'], true)) {
            throw new ErrorNegocio('El tipo debe ser "entrada" o "salida".');
        }
        $cantidad = Validador::entero($datos, 'cantidad', 'La cantidad', 1);
        $motivo = Validador::texto($datos, 'motivo', 'El motivo', 150, false);

        return $this->bd->transaccion(
            fn() => $this->aplicar($medicamentoId, $usuarioId, $tipo, $cantidad, $motivo)
        );
    }

    /** Debe llamarse dentro de una transacción. */
    public function aplicar(int $medicamentoId, int $usuarioId, string $tipo, int $cantidad, string $motivo): array
    {
        $actual = $this->medicamentos->stockParaActualizar($medicamentoId)
            ?? throw new ErrorNegocio('El medicamento no existe.', 404);

        $nuevo = $tipo === 'entrada' ? $actual + $cantidad : $actual - $cantidad;
        if ($nuevo < 0) {
            throw new ErrorNegocio("Stock insuficiente: hay $actual unidades y quieres sacar $cantidad.", 409);
        }
        if ($nuevo > self::STOCK_MAXIMO) {
            throw new ErrorNegocio('El stock no puede superar ' . self::STOCK_MAXIMO . ' unidades.', 409);
        }

        $this->medicamentos->guardarStock($medicamentoId, $nuevo);
        $id = $this->movimientos->crear($medicamentoId, $usuarioId, $tipo, $cantidad, $nuevo, $motivo);
        return [
            'id' => $id, 'medicamento_id' => $medicamentoId, 'tipo' => $tipo,
            'cantidad' => $cantidad, 'stock_resultante' => $nuevo, 'motivo' => $motivo,
        ];
    }
}
