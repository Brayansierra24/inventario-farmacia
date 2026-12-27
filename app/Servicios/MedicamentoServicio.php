<?php
namespace App\Servicios;

use App\Nucleo\Conexion;
use App\Nucleo\ErrorNegocio;
use App\Repositorios\MedicamentoRepositorio;

class MedicamentoServicio
{
    public const DIAS_ALERTA = 30;

    public function __construct(
        private Conexion $bd,
        private MedicamentoRepositorio $medicamentos,
        private MovimientoServicio $movimientos,
    ) {}

    public function listar(string $buscar = ''): array
    {
        return $this->medicamentos->listar(trim($buscar));
    }

    public function obtener(int $id): array
    {
        return $this->medicamentos->buscar($id) ?? throw new ErrorNegocio('El medicamento no existe.', 404);
    }

    public function categorias(): array
    {
        return $this->medicamentos->categorias();
    }

    public function alertas(): array
    {
        return [
            'dias_alerta' => self::DIAS_ALERTA,
            'stock_bajo'  => $this->medicamentos->stockBajo(),
            'por_vencer'  => $this->medicamentos->porVencer(self::DIAS_ALERTA),
        ];
    }

    /** El stock inicial queda registrado como la primera entrada del historial. */
    public function crear(array $datos, int $usuarioId): array
    {
        $medicamento = $this->validar($datos);
        $stock = Validador::entero($datos + ['stock' => 0], 'stock', 'El stock inicial', 0);

        $id = $this->bd->transaccion(function () use ($medicamento, $stock, $usuarioId) {
            $id = $this->medicamentos->crear($medicamento);
            if ($stock > 0) {
                $this->movimientos->aplicar($id, $usuarioId, 'entrada', $stock, 'Stock inicial');
            }
            return $id;
        });
        return $this->obtener($id);
    }

    /** No cambia el stock: para eso están las entradas y salidas. */
    public function actualizar(int $id, array $datos): array
    {
        $this->obtener($id);
        $this->medicamentos->actualizar($id, $this->validar($datos, $id));
        return $this->obtener($id);
    }

    public function eliminar(int $id): void
    {
        $this->obtener($id);
        $this->medicamentos->eliminar($id);
    }

    private function validar(array $datos, int $id = 0): array
    {
        $medicamento = [
            'nombre'            => Validador::texto($datos, 'nombre', 'El nombre', 120),
            'categoria_id'      => Validador::entero($datos, 'categoria_id', 'La categoría', 1),
            'lote'              => Validador::texto($datos, 'lote', 'El lote', 40),
            'fecha_vencimiento' => Validador::fecha($datos, 'fecha_vencimiento', 'La fecha de vencimiento'),
            'precio'            => Validador::precio($datos),
            'stock_minimo'      => Validador::entero($datos, 'stock_minimo', 'El stock mínimo', 0),
        ];
        if (!in_array($medicamento['categoria_id'], array_column($this->categorias(), 'id'), true)) {
            throw new ErrorNegocio('La categoría no existe.');
        }
        if ($this->medicamentos->existeLote($medicamento['nombre'], $medicamento['lote'], $id)) {
            throw new ErrorNegocio('Ya existe ese medicamento con el mismo lote.', 409);
        }
        return $medicamento;
    }
}
