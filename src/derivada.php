<?php
declare(strict_types=1);
function derivada(string $funcion_a_derivar, float $punto): float
{
    if (!is_finite($punto)) {
        throw new InvalidArgumentException('El parámetro $punto debe ser un número finito.');
    }
    $expresionNormalizada = prepararExpresionMatematica($funcion_a_derivar);
    $h = 1e-5;
    $yIzquierda = evaluarEnPunto($expresionNormalizada, $punto - $h);
    $yDerecha = evaluarEnPunto($expresionNormalizada, $punto + $h);
    if (!is_finite($yIzquierda) || !is_finite($yDerecha)) {
        throw new RuntimeException('La función no produce valores finitos alrededor del punto dado.');
    }
    return ($yDerecha - $yIzquierda) / (2.0 * $h);
}
function prepararExpresionMatematica(string $expr): string
{
    $limpia = strtolower(trim($expr));
    if ($limpia === '') {
        throw new InvalidArgumentException('La expresión matemática no puede estar vacía.');
    }
    $limpia = str_replace('^', '**', $limpia);
    $balance = 0;
    $len = strlen($limpia);
    for ($i = 0; $i < $len; $i++) {
        if ($limpia[$i] === '(') {
            $balance++;
        } elseif ($limpia[$i] === ')') {
            $balance--;
            if ($balance < 0) {
                throw new InvalidArgumentException('Paréntesis desbalanceados en la expresión.');
            }
        }
    }

    if ($balance !== 0) {
        throw new InvalidArgumentException('Paréntesis desbalanceados en la expresión.');
    }
    $sinFunciones = preg_replace(
        '/\b(sin|cos|tan|asin|acos|atan|exp|log|log10|sqrt|abs|pow|pi)\b/',
        '',
        $limpia
    );
    $sinVariableX = preg_replace('/\bx\b/', '', (string) $sinFunciones);

    if (!is_string($sinVariableX) || preg_match('/[^0-9+\-*\/().\s]/', $sinVariableX)) {
        throw new InvalidArgumentException('La expresión contiene caracteres o funciones no permitidos.');
    }
    return $limpia;
}
function evaluarEnPunto(string $expresionNormalizada, float $x): float
{
    if (!is_finite($x)) {
        throw new RuntimeException('El punto evaluado no es finito.');
    }
    $codigo = preg_replace('/\bx\b/', '(' . sprintf('%.17g', $x) . ')', $expresionNormalizada);

    if (!is_string($codigo) || $codigo === '') {
        throw new RuntimeException('No se pudo construir la expresión a evaluar.');
    }
    $codigo = preg_replace(
        ['/\blog\(/', '/\bpi\(\)/'],
        ['log(', 'M_PI'],
        $codigo
    );
    set_error_handler(static function (int $severity, string $message): bool {
        throw new RuntimeException('Error al evaluar la expresión: ' . $message, $severity);
    });
    try {
        $evaluado = eval('return ' . $codigo . ';');
    } finally {
        restore_error_handler();
    }
    if (!is_int($evaluado) && !is_float($evaluado)) {
        throw new RuntimeException('La evaluación no devolvió un valor numérico.');
    }
    return (float) $evaluado;
}