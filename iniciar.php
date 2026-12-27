<?php
/**
 * Enciende el MySQL propio del proyecto y la página web (se abre con iniciar.bat).
 * La primera vez crea la base con el puerto y la clave de config/config.php. Los datos quedan en la
 * carpeta farmacia-mysql del usuario de Windows, porque MySQL falla si la ruta es muy larga.
 * No usa ni modifica los otros servidores MySQL del equipo.
 */
const WEB = '127.0.0.1:8000';

function salir(string $mensaje): never
{
    echo "\n$mensaje\n";
    exit(1);
}

function puertoAbierto(int $puerto): bool
{
    $conexion = @fsockopen('127.0.0.1', $puerto, $codigo, $texto, 1);
    return $conexion ? fclose($conexion) : false;
}

/** Abre un programa en segundo plano y guarda sus mensajes en un archivo. */
function encender(array $comando, string $registro)
{
    $salida = ['file', $registro, 'a'];
    return proc_open($comando, [['file', 'NUL', 'r'], $salida, $salida], $tubos, __DIR__);
}

function conectar(array $c, string $clave): PDO
{
    return new PDO("mysql:host=127.0.0.1;port={$c['puerto']};charset=utf8mb4", 'root', $clave,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
}

if (!is_file(__DIR__ . '/config/config.php')) {
    salir('Falta config/config.php: copia config.example.php y escribe puerto 3308, usuario root y una clave.');
}
$config = require __DIR__ . '/config/config.php';
if ($config['usuario'] !== 'root' || in_array($config['puerto'], [3306, 3307], true)) {
    salir('Este arranque usa un MySQL propio: en config/config.php escribe usuario root y puerto 3308.');
}
if (puertoAbierto(8000)) {
    salir('El puerto 8000 ya está en uso. Si la página ya está encendida, abre http://' . WEB);
}
if (puertoAbierto($config['puerto'])) {
    salir("El puerto {$config['puerto']} ya está en uso. Cierra la otra ventana de la farmacia e inténtalo de nuevo.");
}

$mysqld = glob('C:/Program Files/MySQL/MySQL Server 8.*/bin/mysqld.exe')[0]
    ?? salir('No se encontró MySQL Server 8 en C:/Program Files/MySQL.');
$carpeta = getenv('USERPROFILE') . '/farmacia-mysql';
$datos = "$carpeta/datos";
$registro = "$carpeta/mysql.log";
$listo = "$carpeta/lista.txt"; // marca que la instalación terminó bien
$primeraVez = !is_file($listo);

if ($primeraVez) {
    if (is_dir($datos)) {
        salir("La instalación anterior quedó incompleta. Borra la carpeta $carpeta y vuelve a intentarlo.");
    }
    is_dir($carpeta) || mkdir($carpeta);
    echo "Primera vez: creando la base de datos (puede tardar un minuto)...\n";
    proc_close(encender([$mysqld, '--no-defaults', '--initialize-insecure', '--console', "--datadir=$datos"], $registro));
}

echo "Encendiendo MySQL...\n";
$mysql = encender([$mysqld, '--no-defaults', "--datadir=$datos", "--port={$config['puerto']}",
    '--bind-address=127.0.0.1', '--mysqlx=OFF', '--console'], $registro);
for ($i = 0; !puertoAbierto($config['puerto']); $i++) {
    if ($i > 60 || !proc_get_status($mysql)['running']) {
        salir("MySQL no encendió. Revisa el archivo $registro.");
    }
    usleep(500000);
}

if ($primeraVez) {
    $bd = conectar($config, '');
    $consulta = $bd->query(file_get_contents(__DIR__ . '/database/farmacia.sql'));
    while ($consulta->nextRowset()) {
        // recorre todas las instrucciones del script; si una falla, lanza un error
    }
    $consulta = null;
    $bd->exec("ALTER USER 'root'@'localhost' IDENTIFIED BY " . $bd->quote($config['clave']));
    file_put_contents($listo, 'ok');
}

$web = encender([PHP_BINARY, '-S', WEB, '-t', 'public', 'public/index.php'], "$carpeta/web.log");
sleep(1);
exec('start "" http://' . WEB);
echo "\nLista: http://" . WEB . "\nDeja esta ventana abierta mientras uses la página.\n";
echo "Para apagar todo, presiona Enter aquí.\n";
fgets(STDIN);

echo "Apagando...\n";
proc_terminate($web);
conectar($config, $config['clave'])->exec('SHUTDOWN');
proc_close($mysql);
echo "Apagado.\n";
