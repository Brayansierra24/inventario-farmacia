<?php
namespace App\Repositorios;

use App\Nucleo\Conexion;

class MedicamentoRepositorio
{
    private const SELECT = 'SELECT m.id, m.nombre, m.categoria_id, c.nombre AS categoria, m.lote,
            m.fecha_vencimiento, m.precio, m.stock, m.stock_minimo,
            DATEDIFF(m.fecha_vencimiento, CURDATE()) AS dias_para_vencer
        FROM medicamentos m JOIN categorias c ON c.id = m.categoria_id
        WHERE m.activo = 1';

    public function __construct(private Conexion $bd) {}

    /** Busca por nombre, lote o categoría. */
    public function listar(string $buscar = ''): array
    {
        $patron = '%' . addcslashes($buscar, '%_\\') . '%';
        return $this->filas(
            ' AND (m.nombre LIKE ? OR m.lote LIKE ? OR c.nombre LIKE ?) ORDER BY m.nombre, m.lote',
            [$patron, $patron, $patron]
        );
    }

    public function stockBajo(): array
    {
        return $this->filas(' AND m.stock <= m.stock_minimo ORDER BY m.stock, m.nombre');
    }

    /** Incluye los que ya vencieron. */
    public function porVencer(int $dias): array
    {
        return $this->filas(
            ' AND m.fecha_vencimiento <= CURDATE() + INTERVAL ? DAY ORDER BY m.fecha_vencimiento, m.nombre',
            [$dias]
        );
    }

    public function buscar(int $id): ?array
    {
        return $this->filas(' AND m.id = ?', [$id])[0] ?? null;
    }

    public function existeLote(string $nombre, string $lote, int $exceptoId): bool
    {
        return (bool) $this->bd->consultar(
            'SELECT 1 FROM medicamentos WHERE activo = 1 AND nombre = ? AND lote = ? AND id <> ? LIMIT 1',
            [$nombre, $lote, $exceptoId]
        )->fetch();
    }

    /** Se crea con stock 0: el stock solo cambia mediante movimientos. */
    public function crear(array $m): int
    {
        $this->bd->consultar(
            'INSERT INTO medicamentos (nombre, categoria_id, lote, fecha_vencimiento, precio, stock_minimo)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$m['nombre'], $m['categoria_id'], $m['lote'], $m['fecha_vencimiento'], $m['precio'], $m['stock_minimo']]
        );
        return (int) $this->bd->pdo->lastInsertId();
    }

    public function actualizar(int $id, array $m): void
    {
        $this->bd->consultar(
            'UPDATE medicamentos SET nombre = ?, categoria_id = ?, lote = ?, fecha_vencimiento = ?,
             precio = ?, stock_minimo = ? WHERE id = ?',
            [$m['nombre'], $m['categoria_id'], $m['lote'], $m['fecha_vencimiento'], $m['precio'], $m['stock_minimo'], $id]
        );
    }

    /** Borrado lógico: desaparece del inventario, pero su historial se conserva. */
    public function eliminar(int $id): void
    {
        $this->bd->consultar('UPDATE medicamentos SET activo = 0 WHERE id = ?', [$id]);
    }

    /** Lee el stock y bloquea la fila hasta terminar la transacción (evita ventas simultáneas del mismo stock). */
    public function stockParaActualizar(int $id): ?int
    {
        $stock = $this->bd->consultar(
            'SELECT stock FROM medicamentos WHERE id = ? AND activo = 1 FOR UPDATE',
            [$id]
        )->fetchColumn();
        return $stock === false ? null : (int) $stock;
    }

    public function guardarStock(int $id, int $stock): void
    {
        $this->bd->consultar('UPDATE medicamentos SET stock = ? WHERE id = ?', [$stock, $id]);
    }

    public function categorias(): array
    {
        return $this->bd->consultar('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();
    }

    private function filas(string $condicion, array $datos = []): array
    {
        $filas = $this->bd->consultar(self::SELECT . $condicion, $datos)->fetchAll();
        return array_map(fn($f) => array_replace($f, ['precio' => (float) $f['precio']]), $filas);
    }
}
