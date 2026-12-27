<?php
namespace App\Servicios;

use App\Nucleo\ErrorNegocio;
use App\Repositorios\UsuarioRepositorio;

class AutenticacionServicio
{
    public function __construct(private UsuarioRepositorio $usuarios) {}

    /** Devuelve los datos del usuario (sin la clave) o lanza un error 401. */
    public function validar(array $datos): array
    {
        $usuario = is_string($datos['usuario'] ?? null) ? trim($datos['usuario']) : '';
        $clave = is_string($datos['clave'] ?? null) ? $datos['clave'] : '';
        $fila = $this->usuarios->buscarPorUsuario($usuario);
        if (!$fila || !password_verify($clave, $fila['clave_hash'])) {
            throw new ErrorNegocio('Usuario o contraseña incorrectos.', 401);
        }
        return ['id' => $fila['id'], 'usuario' => $fila['usuario'], 'nombre' => $fila['nombre']];
    }

    /** Token para las apps de escritorio y móvil. Dura 12 horas. */
    public function crearToken(int $usuarioId): string
    {
        $token = bin2hex(random_bytes(32));
        $this->usuarios->guardarToken(hash('sha256', $token), $usuarioId);
        return $token;
    }

    public function usuarioDelToken(string $token): array
    {
        return $this->usuarios->buscarPorToken(hash('sha256', $token))
            ?? throw new ErrorNegocio('Inicia sesión: falta el token o ya venció.', 401);
    }

    public function cerrarToken(string $token): void
    {
        $this->usuarios->borrarToken(hash('sha256', $token));
    }
}
