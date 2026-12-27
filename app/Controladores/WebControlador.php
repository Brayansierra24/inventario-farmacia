<?php
namespace App\Controladores;

use App\Nucleo\ErrorNegocio;
use App\Servicios\AutenticacionServicio;
use App\Servicios\MedicamentoServicio;
use App\Servicios\MovimientoServicio;

/** Páginas HTML del sitio. Usa los mismos servicios que la API. */
class WebControlador
{
    public function __construct(
        private AutenticacionServicio $autenticacion,
        private MedicamentoServicio $medicamentos,
        private MovimientoServicio $movimientos,
    ) {}

    public function atender(string $metodo, string $ruta): void
    {
        session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));

        // Protección CSRF: todo formulario debe traer el código de la sesión.
        if ($metodo === 'POST' && !hash_equals($_SESSION['csrf'], (string) $this->campo('csrf'))) {
            $this->avisar('El formulario venció. Inténtalo de nuevo.', 'error');
            $this->ir('/');
            return;
        }
        if ($ruta === '/login') {
            $this->login($metodo);
            return;
        }
        if (!isset($_SESSION['usuario'])) {
            $this->ir('/login');
            return;
        }

        try {
            if (preg_match('#^/medicamentos/(\d{1,10})/(editar|eliminar)$#D', $ruta, $m)) {
                if ($m[2] === 'editar') {
                    $this->formulario($metodo, (int) $m[1]);
                    return;
                }
                if ($metodo === 'POST') {
                    $this->medicamentos->eliminar((int) $m[1]);
                    $this->avisar('Medicamento eliminado.');
                    $this->ir('/medicamentos');
                    return;
                }
            }
            match ("$metodo $ruta") {
                'GET /'                                                  => $this->panel(),
                'GET /medicamentos'                                      => $this->listado(),
                'GET /medicamentos/nuevo', 'POST /medicamentos/nuevo'    => $this->formulario($metodo),
                'GET /movimientos', 'POST /movimientos'                  => $this->movimientos($metodo),
                'POST /logout'                                           => $this->logout(),
                default => throw new ErrorNegocio('La página no existe.', 404),
            };
        } catch (ErrorNegocio $error) {
            http_response_code($error->getCode());
            $this->vista('error', ['titulo' => 'No encontrado', 'mensaje' => $error->getMessage()]);
        }
    }

    private function login(string $metodo): void
    {
        $error = null;
        if ($metodo === 'POST') {
            try {
                $usuario = $this->autenticacion->validar($_POST);
                session_regenerate_id(true);
                $_SESSION['usuario'] = $usuario;
                $this->ir('/');
                return;
            } catch (ErrorNegocio $e) {
                http_response_code($e->getCode());
                $error = $e->getMessage();
            }
        }
        $this->vista('login', ['titulo' => 'Iniciar sesión', 'error' => $error]);
    }

    private function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        $this->ir('/login');
    }

    private function panel(): void
    {
        $this->vista('panel', [
            'titulo'  => 'Inicio',
            'total'   => count($this->medicamentos->listar()),
            'alertas' => $this->medicamentos->alertas(),
        ]);
    }

    private function listado(): void
    {
        $buscar = (string) $this->campo('buscar', $_GET);
        $this->vista('medicamentos', [
            'titulo' => 'Medicamentos', 'buscar' => $buscar,
            'medicamentos' => $this->medicamentos->listar($buscar),
        ]);
    }

    /** Sirve para crear (sin id) y para editar (con id). */
    private function formulario(string $metodo, ?int $id = null): void
    {
        $datos = $id ? $this->medicamentos->obtener($id) : [];
        $error = null;
        if ($metodo === 'POST') {
            try {
                $id ? $this->medicamentos->actualizar($id, $_POST)
                    : $this->medicamentos->crear($_POST, $_SESSION['usuario']['id']);
                $this->avisar($id ? 'Cambios guardados.' : 'Medicamento creado.');
                $this->ir('/medicamentos');
                return;
            } catch (ErrorNegocio $e) {
                http_response_code($e->getCode());
                $error = $e->getMessage();
                $datos = array_filter($_POST, 'is_string') + $datos;
            }
        }
        $this->vista('formulario', [
            'titulo' => $id ? 'Editar medicamento' : 'Nuevo medicamento',
            'id' => $id, 'm' => $datos, 'error' => $error,
            'categorias' => $this->medicamentos->categorias(),
        ]);
    }

    private function movimientos(string $metodo): void
    {
        $error = null;
        if ($metodo === 'POST') {
            try {
                $r = $this->movimientos->registrar($_POST, $_SESSION['usuario']['id']);
                $this->avisar(ucfirst($r['tipo']) . " registrada. Stock actual: {$r['stock_resultante']}.");
                $this->ir('/movimientos');
                return;
            } catch (ErrorNegocio $e) {
                http_response_code($e->getCode());
                $error = $e->getMessage();
            }
        }
        $this->vista('movimientos', [
            'titulo' => 'Entradas y salidas', 'error' => $error,
            'datos' => array_filter($metodo === 'POST' ? $_POST : $_GET, 'is_string'),
            'medicamentos' => $this->medicamentos->listar(),
            'movimientos' => $this->movimientos->listar(),
        ]);
    }

    private function campo(string $nombre, ?array $origen = null): string
    {
        $valor = ($origen ?? $_POST)[$nombre] ?? '';
        return is_string($valor) ? $valor : '';
    }

    private function avisar(string $texto, string $tipo = 'ok'): void
    {
        $_SESSION['aviso'] = ['texto' => $texto, 'tipo' => $tipo];
    }

    private function ir(string $ruta): void
    {
        header("Location: $ruta", true, 303);
    }

    /** Dibuja una vista dentro de la plantilla común. */
    private function vista(string $nombre, array $datos): void
    {
        require_once __DIR__ . '/../Vistas/funciones.php';
        $aviso = $_SESSION['aviso'] ?? null;
        unset($_SESSION['aviso']);
        extract($datos);
        ob_start();
        require __DIR__ . "/../Vistas/$nombre.php";
        $contenido = ob_get_clean();
        require __DIR__ . '/../Vistas/plantilla.php';
    }
}
