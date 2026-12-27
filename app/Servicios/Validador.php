<?php
namespace App\Servicios;

use App\Nucleo\ErrorNegocio;

/** Revisa los datos que llegan del formulario web o del JSON de la API. */
class Validador
{
    public static function texto(array $datos, string $campo, string $etiqueta, int $maximo, bool $obligatorio = true): string
    {
        $valor = $datos[$campo] ?? '';
        $valor = is_string($valor) || is_int($valor) ? trim((string) $valor) : '';
        if ($obligatorio && $valor === '') {
            throw new ErrorNegocio("$etiqueta es obligatorio.");
        }
        if (mb_strlen($valor) > $maximo) {
            throw new ErrorNegocio("$etiqueta admite máximo $maximo caracteres.");
        }
        return $valor;
    }

    public static function entero(array $datos, string $campo, string $etiqueta, int $minimo, int $maximo = 1000000): int
    {
        $valor = filter_var($datos[$campo] ?? null, FILTER_VALIDATE_INT);
        if ($valor === false || $valor < $minimo || $valor > $maximo) {
            throw new ErrorNegocio("$etiqueta debe ser un número entero entre $minimo y $maximo.");
        }
        return $valor;
    }

    public static function precio(array $datos): float
    {
        $valor = filter_var($datos['precio'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($valor === false || $valor < 0 || $valor > 99999999) {
            throw new ErrorNegocio('El precio debe ser un número entre 0 y 99999999.');
        }
        return round($valor, 2);
    }

    public static function fecha(array $datos, string $campo, string $etiqueta): string
    {
        $valor = is_string($datos[$campo] ?? null) ? $datos[$campo] : '';
        $fecha = preg_match('/^[1-9]\d{3}-\d{2}-\d{2}$/D', $valor) ? \DateTime::createFromFormat('!Y-m-d', $valor) : false;
        if (!$fecha || $fecha->format('Y-m-d') !== $valor) {
            throw new ErrorNegocio("$etiqueta debe ser una fecha válida (AAAA-MM-DD).");
        }
        return $valor;
    }
}
