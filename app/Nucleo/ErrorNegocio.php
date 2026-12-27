<?php
namespace App\Nucleo;

/** Regla de negocio incumplida. El código es el estado HTTP que devolverá la API. */
class ErrorNegocio extends \RuntimeException
{
    public function __construct(string $mensaje, int $codigoHttp = 422)
    {
        parent::__construct($mensaje, $codigoHttp);
    }
}
