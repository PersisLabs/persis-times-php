<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Core;

/**
 * Helper semantik Dart agar hasil port identik dengan package Dart `persis_times`.
 *
 * Perbedaan Dart vs PHP yang ditangani:
 * - `a % b` di Dart untuk bilangan = modulo Euclidean (hasil selalu >= 0). Di PHP `%` hanya untuk int
 *   (operand float dipotong!), dan `fmod` = remainder bertanda.
 * - `x.round()` Dart membulatkan .5 menjauhi nol (sama dengan `round()` PHP, tapi PHP mengembalikan float).
 * - `double.toString()` / interpolasi `"$x"` Dart mencetak representasi terpendek (`2.0`, `0.1`, `1e-7`);
 *   `(string)$x` di PHP memakai ini `precision` (14 digit) dan mencetak `2`.
 * - `a / b` dengan b = 0 di PHP 8 melempar DivisionByZeroError; Dart menghasilkan ±Infinity/NaN → pakai `fdiv`.
 * - `a ~/ b` (pembagian integer) memotong ke arah nol.
 */
final class Dart
{
    /** Dart `a % b` (Euclidean modulo, hasil selalu >= 0). */
    public static function mod(float|int $a, float|int $b): float
    {
        $r = fmod((float) $a, (float) $b);
        return $r < 0 ? $r + abs($b) : $r;
    }

    /** Dart `x.round()` / `roundToDouble()`: .5 menjauhi nol. */
    public static function round(float|int $x): float
    {
        if (is_nan($x) || is_infinite($x)) {
            return (float) $x;
        }
        $f = floor($x);
        $diff = $x - $f;
        if ($x >= 0) {
            return $diff >= 0.5 ? $f + 1.0 : $f;
        }
        $c = ceil($x);
        return ($c - $x) >= 0.5 ? $c - 1.0 : $c;
    }

    /** Dart `a ~/ b`. */
    public static function idiv(float|int $a, float|int $b): int
    {
        return (int) self::trunc(fdiv((float) $a, (float) $b));
    }

    /** Dart `x.truncate()` / `toInt()` sebagai float (dipotong ke arah nol). */
    public static function trunc(float|int $x): float
    {
        return $x < 0 ? ceil($x) : floor($x);
    }

    /** Dart `double.toString()` (juga interpolasi string `"$x"` untuk double). */
    public static function str(float|int $x): string
    {
        if (is_int($x)) {
            return (string) $x;
        }
        if (is_nan($x)) {
            return 'NaN';
        }
        if (is_infinite($x)) {
            return $x > 0 ? 'Infinity' : '-Infinity';
        }
        if ($x == 0.0) {
            return fdiv(1.0, $x) < 0 ? '-0.0' : '0.0';
        }
        [$neg, $digits, $n] = self::shortest($x);
        $k = strlen($digits);
        if ($k <= $n && $n <= 21) {
            $s = $digits . str_repeat('0', $n - $k) . '.0';
        } elseif (0 < $n && $n <= 21) {
            $s = substr($digits, 0, $n) . '.' . substr($digits, $n);
        } elseif (-6 < $n && $n <= 0) {
            $s = '0.' . str_repeat('0', -$n) . $digits;
        } else {
            $e = $n - 1;
            $s = $digits[0] . ($k > 1 ? '.' . substr($digits, 1) : '') . 'e' . ($e >= 0 ? '+' : '-') . abs($e);
        }
        return ($neg ? '-' : '') . $s;
    }

    /** JS `String(x)` / template `${x}` untuk number: seperti {@see str()} tetapi bilangan bulat tanpa ".0". */
    public static function jsStr(float|int $x): string
    {
        if (is_int($x)) {
            return (string) $x;
        }
        $s = self::str($x);
        if ($s === '-0.0') {
            return '0';
        }
        return str_ends_with($s, '.0') ? substr($s, 0, -2) : $s;
    }

    /** Bukan null, bukan NaN, bukan ±INF. */
    public static function isFiniteNum(float|int|null $x): bool
    {
        return $x !== null && is_finite((float) $x);
    }

    /**
     * Dart `x.toStringAsFixed(n)`: pembulatan dari nilai biner eksak (bukan "pre-rounding" PHP),
     * notasi eksponen untuk |x| >= 1e21.
     */
    public static function toFixed(float|int $x, int $n): string
    {
        $x = (float) $x;
        if (is_nan($x)) {
            return 'NaN';
        }
        if (is_infinite($x)) {
            return $x > 0 ? 'Infinity' : '-Infinity';
        }
        if (abs($x) >= 1e21) {
            return self::str($x);
        }
        $neg = $x < 0;
        $ax = abs($x);
        // sprintf PHP membulatkan nilai tepat-di-tengah ke genap; Dart/JS menjauhi nol. Nilai tengah
        // hanya mungkin bila ekspansi desimal eksaknya berakhir di digit ke-(n+1), yaitu bila
        // ax * 2^(n+1) bilangan bulat; pada kasus itu sprintf dengan n+1 digit sudah eksak.
        $scaled = $ax * 2 ** ($n + 1);
        $long = sprintf('%.' . ($n + 1) . 'F', $ax);
        if (is_finite($scaled) && floor($scaled) == $scaled && str_ends_with($long, '5')) {
            $s = self::incrementLastDigit(substr($long, 0, $n === 0 ? -2 : -1));
        } else {
            $s = sprintf('%.' . $n . 'F', $ax);
        }
        return ($neg ? '-' : '') . $s;
    }

    /** Tambah 1 pada digit terakhir string desimal positif ("94.62" → "94.63", "9.99" → "10.00"). */
    private static function incrementLastDigit(string $s): string
    {
        $chars = str_split($s);
        for ($i = count($chars) - 1; $i >= 0; $i--) {
            if ($chars[$i] === '.') {
                continue;
            }
            if ($chars[$i] !== '9') {
                $chars[$i] = (string) ((int) $chars[$i] + 1);
                return implode('', $chars);
            }
            $chars[$i] = '0';
        }
        return '1' . implode('', $chars);
    }

    /** Dart `NaN.clamp(lo, hi)` menghasilkan `hi`; selain itu clamp biasa. */
    public static function clamp(float|int $x, float|int $lo, float|int $hi): float|int
    {
        if (is_float($x) && is_nan($x)) {
            return $hi;
        }
        return $x < $lo ? $lo : ($x > $hi ? $hi : $x);
    }

    /** Digit terpendek yang round-trip (ECMAScript Number::toString): [negatif, digit, n] dengan x = 0.digit × 10^n. */
    private static function shortest(float $x): array
    {
        $neg = $x < 0;
        $repr = var_export(abs($x), true); // serialize_precision=-1 → terpendek, mis. "1.0E-7", "0.1", "123.0"
        $repr = strtolower($repr);
        $exp = 0;
        if (str_contains($repr, 'e')) {
            [$repr, $e] = explode('e', $repr);
            $exp = (int) $e;
        }
        [$int, $frac] = array_pad(explode('.', $repr), 2, '');
        $digits = ltrim($int . $frac, '0');
        $lead = strlen($int . $frac) - strlen($digits); // nol di depan
        $n = strlen($int) - $lead + $exp;
        $digits = rtrim($digits, '0');
        return [$neg, $digits === '' ? '0' : $digits, $n];
    }
}
