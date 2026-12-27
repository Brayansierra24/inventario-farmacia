<?php
namespace App\Controladores;

use App\Nucleo\ErrorNegocio;
use App\Servicios\AutenticacionServicio;
use App\Servicios\MedicamentoServicio;
use App\Servicios\MovimientoServicio;

/** API REST en JSON para las apps de escritorio y móvil. */
class ApiControlador
{
    public function __construct(
        private AutenticacionServicio $autenticacion,
        private MedicamentoServicio $medicamentos,
        private MovimientoServicio $movimientos,
    ) {}

    public function atender(string $metodo, string $ruta): void
    {
        // Se permite cualquier origen porque la API usa token y no cookies.
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Headers: Authorization, Content-Type');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
        if ($metodo === 'OPTIONS') {
            http_response_code(204);
            return;
        }
        try {
            [$estado, $datos] = $this->resolver($metodo, $ruta);
        } catch (ErrorNegocio $error) {
            [$estado, $datos] = [$error->getCode(), ['error' => $error->getMessage()]];
        }
        self::responder($estado, $datos);
    }

    public static function responder(int $estado, mixed $datos): void
    {
        http_response_code($estado);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /** Devuelve [estado HTTP, datos]. */
    private function resolver(string $metodo, string $ruta): array
    {
        if ("$metodo $ruta" === 'POST /api/login') {
            $usuario = $this->autenticacion->validar($this->cuerpo());
            return [200, ['token' => $this->autenticacion->crearToken($usuario['id']), 'usuario' => $usuario]];
        }

        // Desde aquí todo exige token.
        $token = preg_match('/^Bearer\s+(\S+)$/i', $_SERVER['HTTP_AUTHORIZATION'] ?? '', $m) ? $m[1] : '';
        $usuario = $this->autenticacion->usuarioDelToken($token);

        if (preg_match('#^/api/medicamentos/(\d{1,10})$#D', $ruta, $m)) {
            $id = (int) $m[1];
            switch ($metodo) {
                case 'GET':
                    return [200, $this->medicamentos->obtener($id)];
                case 'PUT':
                    return [200, $this->medicamentos->actualizar($id, $this->cuerpo())];
                case 'DELETE':
                    $this->medicamentos->eliminar($id);
                    return [200, ['mensaje' => 'Medicamento eliminado.']];
            }
        }

        switch ("$metodo $ruta") {
            case 'POST /api/logout':
                $this->autenticacion->cerrarToken($token);
                return [200, ['mensaje' => 'Sesión cerrada.']];
            case 'GET /api/categorias':
                return [200, $this->medicamentos->categorias()];
            case 'GET /api/alertas':
                return [200, $this->medicamentos->alertas()];
            case 'GET /api/medicamentos':
                $buscar = $_GET['buscar'] ?? '';
                return [200, $this->medicamentos->listar(is_string($buscar) ? $buscar : '')];
            case 'POST /api/medicamentos':
                return [201, $this->medicamentos->crear($this->cuerpo(), $usuario['id'])];
            case 'GET /api/movimientos':
                $id = isset($_GET['medicamento_id'])
                    ? \App\Servicios\Validador::entero($_GET, 'medicamento_id', 'El medicamento', 1, 4294967295)
                    : null;
                return [200, $this->movimientos->listar($id)];
            case 'POST /api/movimientos':
                return [201, $this->movimientos->registrar($this->cuerpo(), $usuario['id'])];
        }
        throw new ErrorNegocio('Ruta no encontrada.', 404);
    }

    private function cuerpo(): array
    {
        $datos = json_decode(file_get_contents('php://input'), true);
        return is_array($datos) ? $datos : throw new ErrorNegocio('El cuerpo debe ser un objeto JSON válido.', 400);
    }
}
