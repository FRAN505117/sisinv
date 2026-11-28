<?php

declare(strict_types=1);

namespace App\Helpers;

class Entrada
{
    public static function json(): array
    {
        $contenido = file_get_contents('php://input');
        $entrada = $contenido === false ? null : json_decode($contenido);

        if (json_last_error() !== JSON_ERROR_NONE || !is_object($entrada)) {
            Respuesta::error('El cuerpo debe ser un objeto JSON válido', 400);
        }

        return json_decode($contenido, true);
    }

    public static function enteroPositivo(mixed $valor): ?int
    {
        if (!is_int($valor) && (!is_string($valor) || !preg_match('/^\d+$/D', $valor))) {
            return null;
        }

        $texto = (string) $valor;
        $entero = filter_var($texto, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $entero === false ? null : $entero;
    }

    public static function decimal(mixed $valor, int $escala, bool $permitirNegativo = false): ?string
    {
        if (is_float($valor)) {
            if (!is_finite($valor)) {
                return null;
            }
            $valor = json_encode($valor, JSON_PRESERVE_ZERO_FRACTION);
        } elseif (!is_int($valor) && !is_string($valor)) {
            return null;
        }

        $texto = trim((string) $valor);
        $signo = '';
        if ($permitirNegativo && str_starts_with($texto, '-')) {
            $signo = '-';
            $texto = substr($texto, 1);
        }

        if (!preg_match('/^\d+(?:\.\d+)?$/D', $texto)) {
            return null;
        }

        [$entero, $fraccion] = array_pad(explode('.', $texto, 2), 2, '');
        $entero = ltrim($entero, '0');
        $entero = $entero === '' ? '0' : $entero;
        if (strlen($entero) > 12 - $escala || strlen($fraccion) > $escala) {
            return null;
        }

        $fraccion = str_pad($fraccion, $escala, '0');
        return $signo . $entero . ($escala > 0 ? '.' . $fraccion : '');
    }

    public static function texto(mixed $valor, int $maximo): ?string
    {
        if (!is_string($valor) || !preg_match('//u', $valor)) {
            return null;
        }

        $texto = trim($valor);
        if (mb_strlen($texto, 'UTF-8') > $maximo) {
            return null;
        }
        return $texto;
    }

    public static function nombreValido(string $valor, int $minimo, int $maximo, int $letrasMinimas = 1): bool
    {
        $longitud = mb_strlen($valor, 'UTF-8');
        if ($longitud < $minimo || $longitud > $maximo
            || !preg_match('/^[\p{L}\p{M}0-9 .,&()\'\/+#_-]+$/u', $valor)
            || preg_match('/(\p{L})\1{3,}/iu', $valor)) {
            return false;
        }

        preg_match_all('/\p{L}/u', $valor, $letras);
        return count($letras[0]) >= $letrasMinimas;
    }

    public static function nombreFtpValido(string $nombre): bool
    {
        if (!preg_match('/^[A-Za-z0-9._\-() ]{1,120}$/D', $nombre)
            || trim($nombre) === ''
            || $nombre === '.'
            || $nombre === '..') {
            return false;
        }

        $base = strtoupper(rtrim(explode('.', $nombre, 2)[0], ' .'));
        return !preg_match('/^(CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])$/', $base);
    }
}
