<?php
/** Ayudas para las vistas. */

/** Escapa texto antes de mostrarlo (evita XSS). */
function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function dinero(float $valor): string
{
    return '$ ' . number_format($valor, floor($valor) === $valor ? 0 : 2, ',', '.');
}

function fecha(string $valor, string $formato = 'd/m/Y'): string
{
    return date($formato, strtotime($valor));
}

function csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

/** Etiqueta de color según los días que faltan para vencer. */
function etiquetaVencimiento(int $dias): string
{
    if ($dias < 0) {
        return '<span class="etiqueta rojo">Vencido</span>';
    }
    if ($dias > App\Servicios\MedicamentoServicio::DIAS_ALERTA) {
        return '';
    }
    $texto = $dias === 0 ? 'Vence hoy' : ($dias === 1 ? 'Vence mañana' : "Vence en $dias días");
    return "<span class=\"etiqueta ambar\">$texto</span>";
}
