<?php
namespace App\Repositorios;

use App\Nucleo\Conexion;

class UsuarioRepositorio
{
    public function __construct(private Conexion $bd) {}

    public function buscarPorUsuario(string $usuario): ?array
    {
        return $this->bd->consultar('SELECT * FROM usuarios WHERE usuario = ?', [$usuario])->fetch() ?: null;
    }

    public function guardarToken(string $hash, int $usuarioId): void
    {
        $this->bd->consultar('DELETE FROM tokens_api WHERE expira_en < NOW()');
        $this->bd->consultar(
            'INSERT INTO tokens_api (token_hash, usuario_id, expira_en) VALUES (?, ?, NOW() + INTERVAL 12 HOUR)',
            [$hash, $usuarioId]
        );
    }

    public function buscarPorToken(string $hash): ?array
    {
        return $this->bd->consultar(
            'SELECT u.id, u.usuario, u.nombre FROM tokens_api t
             JOIN usuarios u ON u.id = t.usuario_id
             WHERE t.token_hash = ? AND t.expira_en > NOW()',
            [$hash]
        )->fetch() ?: null;
    }

    public function borrarToken(string $hash): void
    {
        $this->bd->consultar('DELETE FROM tokens_api WHERE token_hash = ?', [$hash]);
    }
}
