<?php
/** Punto de entrada único: arma las capas y envía la petición a la web o a la API. */

use App\Controladores\ApiControlador;
use App\Controladores\WebControlador;
use App\Nucleo\Conexion;
use App\Repositorios\MedicamentoRepositorio;
use App\Repositorios\MovimientoRepositorio;
use App\Repositorios\UsuarioRepositorio;
use App\Servicios\AutenticacionServicio;
use App\Servicios\MedicamentoServicio;
use App\Servicios\MovimientoServicio;

$ruta = strtok($_SERVER['REQUEST_URI'], '?') ?: '/';
if (PHP_SAPI === 'cli-server' && $ruta !== '/' && is_file(__DIR__ . $ruta)) {
    return false; // archivos estáticos (CSS)
}
$ruta = rtrim($ruta, '/') ?: '/';
$esApi = str_starts_with($ruta, '/api/');

ini_set('display_errors', '0');
date_default_timezone_set('America/Bogota');

// App\Servicios\X  ->  app/Servicios/X.php
spl_autoload_register(function (string $clase) {
    $archivo = __DIR__ . '/../app/' . str_replace('\\', '/', substr($clase, 4)) . '.php';
    if (is_file($archivo)) {
        require $archivo;
    }
});

try {
    $config = __DIR__ . '/../config/config.php';
    if (!is_file($config)) {
        throw new RuntimeException('Falta config/config.php: copia config.example.php y escribe tus datos de MySQL.');
    }
    $bd = new Conexion(require $config);

    $repoMedicamentos = new MedicamentoRepositorio($bd);
    $autenticacion = new AutenticacionServicio(new UsuarioRepositorio($bd));
    $movimientos = new MovimientoServicio($bd, $repoMedicamentos, new MovimientoRepositorio($bd));
    $medicamentos = new MedicamentoServicio($bd, $repoMedicamentos, $movimientos);

    $controlador = $esApi ? ApiControlador::class : WebControlador::class;
    (new $controlador($autenticacion, $medicamentos, $movimientos))->atender($_SERVER['REQUEST_METHOD'], $ruta);
} catch (Throwable $error) {
    error_log((string) $error); // el detalle queda en la consola, no en la página
    $mensaje = $error instanceof PDOException
        ? 'No se pudo usar la base de datos. Revisa que MySQL esté encendido y los datos de config/config.php.'
        : (is_file($config) ? 'Ocurrió un error inesperado.' : $error->getMessage());
    if ($esApi) {
        ApiControlador::responder(500, ['error' => $mensaje]);
    } else {
        http_response_code(500);
        echo '<!doctype html><meta charset="utf-8"><title>Error</title><p>' . htmlspecialchars($mensaje) . '</p>';
    }
}
