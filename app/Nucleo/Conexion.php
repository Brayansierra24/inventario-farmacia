<?php
namespace App\Nucleo;

use PDO;

/** Única puerta de entrada a MySQL. */
class Conexion
{
    public readonly PDO $pdo;

    public function __construct(array $config)
    {
        $dsn = "mysql:host={$config['host']};port={$config['puerto']};dbname={$config['base']};charset=utf8mb4";
        $this->pdo = new PDO($dsn, $config['usuario'], $config['clave'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $this->pdo->exec("SET time_zone = '-05:00'"); // hora de Colombia
    }

    /** Ejecuta una consulta preparada. */
    public function consultar(string $sql, array $datos = []): \PDOStatement
    {
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($datos);
        return $consulta;
    }

    /** Todo lo que haga $accion se guarda completo o no se guarda. */
    public function transaccion(callable $accion): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $resultado = $accion();
            $this->pdo->commit();
            return $resultado;
        } catch (\Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }
}
