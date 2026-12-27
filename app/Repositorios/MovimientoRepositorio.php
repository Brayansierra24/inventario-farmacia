<?php
namespace App\Repositorios;

use App\Nucleo\Conexion;

class MovimientoRepositorio
{
    public function __construct(private Conexion $bd) {}

    public function crear(int $medicamentoId, int $usuarioId, string $tipo, int $cantidad, int $stock, string $motivo): int
    {
        $this->bd->consultar(
            'INSERT INTO movimientos (medicamento_id, usuario_id, tipo, cantidad, stock_resultante, motivo)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$medicamentoId, $usuarioId, $tipo, $cantidad, $stock, $motivo]
        );
        return (int) $this->bd->pdo->lastInsertId();
    }

    /** Últimos movimientos, de todos los medicamentos o de uno solo. */
    public function listar(?int $medicamentoId = null, int $limite = 200): array
    {
        $filtro = $medicamentoId === null ? '' : 'WHERE v.medicamento_id = ?';
        $datos = $medicamentoId === null ? [$limite] : [$medicamentoId, $limite];
        return $this->bd->consultar(
            "SELECT v.id, v.fecha, v.tipo, v.cantidad, v.stock_resultante, v.motivo,
                    v.medicamento_id, m.nombre AS medicamento, m.lote, u.nombre AS usuario
             FROM movimientos v
             JOIN medicamentos m ON m.id = v.medicamento_id
             JOIN usuarios u ON u.id = v.usuario_id
             $filtro ORDER BY v.id DESC LIMIT ?",
            $datos
        )->fetchAll();
    }
}
