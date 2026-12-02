<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Core\Math;

use PersisLabs\PersisTimes\Core\Dart;

/** Port `MathFunction` (persis_times/lib/src/core/math/math_utils.dart). */
class MathFunction
{
    /** Radian → derajat. */
    public function deg(float $x): float
    {
        return ($x * 180.0) / M_PI;
    }

    /** Derajat → radian. */
    public function rad(float $x): float
    {
        return ($x * M_PI) / 180.0;
    }

    /** Modulus ala `a - m * floor(a / m)`; 0 bila input tidak valid. */
    public function mod(float $a, float $m): float
    {
        if (!SafeMath::isValid($a) || !SafeMath::isValid($m) || $m == 0) {
            return 0.0;
        }
        $quotient = SafeMath::safeDiv($a, $m);
        return $a - $m * floor($quotient);
    }

    public function floor(float $value): float
    {
        if (!SafeMath::isValid($value)) {
            return 0.0;
        }
        return floor($value);
    }

    public function abs(float $x): float
    {
        return abs($x);
    }

    public function sign(float $x): int
    {
        return $x > 0 ? 1 : ($x < 0 ? -1 : 0);
    }

    public function roundDouble(float $value, int $decimals): string
    {
        return Dart::toFixed($value, $decimals);
    }

    public function trunc(float $value, int $decimals = 2): float
    {
        $mod = 10.0 ** $decimals;
        return Dart::trunc($value * $mod) / $mod;
    }

    /** Pembulatan manual ala RoundTo; hasil berupa string ala `double.toString()` Dart. */
    public function roundTo(float $xDec, int $place = 2): string
    {
        $a = 10.0 ** $place;
        $h = $xDec >= 0 ? $this->floor($xDec * $a + 0.5) / $a : -$this->floor($this->abs($xDec) * $a + 0.5) / $a;
        return Dart::str($h);
    }

    public function roundUp(float $value, int $decimals): float
    {
        $mod = 10.0 ** $decimals;
        return ceil($value * $mod) / $mod;
    }

    /** Format jam desimal → `HH:MM:SS` (atau `HHMMSS`, `MMSS`, `HH:MM`). */
    public function dhhms(
        float $dHrs,
        string $optResult = 'HH:MM:SS',
        int $secDecPlaces = 2,
        string $posNegSign = ''
    ): string {
        $uDHrs = $this->abs($dHrs);
        $uHrs = $this->floor($uDHrs);
        $uDMin = ($uDHrs - $uHrs) * 60.0;
        $uMin = $this->floor($uDMin);
        $uDSec = ($uDMin - $uMin) * 60.0;

        $uSec = Dart::toFixed($uDSec, $secDecPlaces);

        if ((float) $uSec === 60.0) {
            $uSec = Dart::toFixed(0.0, $secDecPlaces);
            $uMin += 1.0;
        }

        if ($uMin === 60.0) {
            $uMin = 0.0;
            $uHrs += 1.0;
        }

        $h = Dart::trunc($uHrs);
        $m = Dart::trunc($uMin);
        $sHrs = $h < 10 ? '0' . Dart::jsStr($h) : Dart::jsStr($h);
        $sMin = $m < 10 ? '0' . Dart::jsStr($m) : Dart::jsStr($m);
        $sSec = (float) $uSec < 10.0 ? "0$uSec" : $uSec;

        if ($posNegSign === '+-') {
            $pns = $dHrs > 0.0 ? '+' : ($dHrs < 0.0 ? '-' : '');
        } else {
            $pns = $dHrs < 0.0 ? '-' : '';
        }

        return match ($optResult) {
            'HHMMSS' => "{$pns}{$sHrs}h {$sMin}m {$sSec}s",
            'MMSS' => "{$pns}{$sMin}m {$sSec}s",
            'HH:MM' => "{$pns}{$sHrs}:{$sMin}",
            default => "{$pns}{$sHrs}:{$sMin}:{$sSec}",
        };
    }

    /** Format jam desimal → `HH:MM` dengan menit dibulatkan. */
    public function dhhm(
        float $dHrs,
        string $optResult = 'HH:MM',
        int $minDecPlaces = 0,
        string $posNegSign = ''
    ): string {
        $isNeg = $dHrs < 0;
        $uDHrs = abs($dHrs);

        $hrs = floor($uDHrs);
        $decMin = ($uDHrs - $hrs) * 60.0;

        $minsRounded = $minDecPlaces === 0 ? Dart::round($decMin) : (float) Dart::toFixed($decMin, $minDecPlaces);

        $hrs2 = $hrs;
        $mins = $minsRounded;
        if ($mins >= 60) {
            $mins -= 60;
            $hrs2 += 1;
        }

        $sHrs = str_pad(Dart::jsStr($hrs2), 2, '0', STR_PAD_LEFT);
        $sMin = $minDecPlaces === 0
            ? str_pad(Dart::jsStr(Dart::trunc($mins)), 2, '0', STR_PAD_LEFT)
            : str_pad(Dart::toFixed($mins, $minDecPlaces), 2 + 1 + $minDecPlaces, '0', STR_PAD_LEFT);

        $pns = '';
        if ($posNegSign === '+-') {
            if ($dHrs > 0) {
                $pns = '+';
            }
            if ($dHrs < 0) {
                $pns = '-';
            }
        } elseif ($isNeg) {
            $pns = '-';
        }

        return match ($optResult) {
            'HHMM' => "{$pns}{$sHrs}h {$sMin}m",
            default => "{$pns}{$sHrs}:{$sMin}",
        };
    }

    /**
     * Derajat desimal → Derajat, Menit, Detik (DMS).
     *
     * @param string $optResult format: `DMMSS` (default), `DDMMSS`, `DDDMMSS`, `[D]`, `[M]`, `[S]`, `D`, `M`, `S`,
     *   `MSS`, `DMM`, `DDMM`, `DDDMM`, `DD`, `DDD`, `MM`, `MMSS`, `MS`, `SS`, `DM`, `DMS`.
     * @param int|null $sdp jumlah desimal detik (default 3).
     * @param string $posNegSign `''`, `'+/-'`, `'B'`/`'BUJUR'` (BT/BB), `'L'`/`'LINTANG'` (LU/LS), `'LON'` (E/W),
     * `'LAT'` (N/S).
     */
    public function dddms(float $xDecDeg, string $optResult = '', ?int $sdp = null, string $posNegSign = ''): string
    {
        $absDecDeg = abs($xDecDeg);
        $absDeg = floor($absDecDeg);
        $absDecMin = ($absDecDeg - $absDeg) * 60.0;
        $absMin = floor($absDecMin);
        $absDecSec = ($absDecMin - $absMin) * 60.0;

        $places = $sdp ?? 3;
        if (abs($places) > 16) {
            $places = 3;
        }
        $places = abs($places);

        $secStrFixed = Dart::toFixed($absDecSec, $places);
        $absSec = (float) $secStrFixed;

        if ($absSec === 60.0) {
            $absMin += 1;
        }
        if ($absMin === 60.0) {
            $absMin = 0.0;
            $absDeg += 1;
        }

        $pns = '';
        $lls = '';
        $cleanPosNeg = strtoupper(str_replace(' ', '', $posNegSign));

        switch ($cleanPosNeg) {
            case '':
                $pns = $xDecDeg >= 0 ? '' : '-';
                break;
            case '+/-':
            case '-/+':
            case '+-':
            case '-+':
                $pns = $xDecDeg >= 0 ? '+' : '-';
                break;
            case 'B':
            case 'BUJUR':
                $lls = $xDecDeg >= 0 ? ' BT' : ' BB';
                break;
            case 'L':
            case 'LINTANG':
                $lls = $xDecDeg >= 0 ? ' LU' : ' LS';
                break;
            case 'LON':
            case 'LONG':
            case 'LONGITUDE':
                $lls = $xDecDeg >= 0 ? 'E' : 'W';
                break;
            case 'LAT':
            case 'LATITUDE':
                $lls = $xDecDeg >= 0 ? 'N' : 'S';
                break;
            default:
                $pns = $xDecDeg >= 0 ? '' : '-';
        }

        $deg0 = Dart::jsStr(Dart::trunc($absDeg));
        $deg00 = str_pad($deg0, 2, '0', STR_PAD_LEFT);
        $deg000 = str_pad($deg0, 3, '0', STR_PAD_LEFT);
        $min0 = Dart::jsStr(Dart::trunc($absMin));
        $min00 = str_pad($min0, 2, '0', STR_PAD_LEFT);

        $secWidth = $places === 0 ? 2 : $places + 3;
        $sec00x = str_pad($secStrFixed, $secWidth, '0', STR_PAD_LEFT);

        $cleanOpt = strtoupper(str_replace(' ', '', $optResult));

        return match ($cleanOpt) {
            '', 'DMMSS' => "{$pns}{$deg0}° {$min00}’ {$sec00x}”{$lls}",
            'DDMMSS' => "{$pns}{$deg00}° {$min00}’ {$sec00x}”{$lls}",
            'DDDMMSS' => "{$pns}{$deg000}° {$min00}’ {$sec00x}”{$lls}",
            '[D]' => "{$pns}{$deg0}",
            '[M]' => "{$pns}{$min0}",
            '[S]' => "{$pns}{$secStrFixed}",
            'D' => "{$pns}{$deg0}° {$lls}",
            'M' => "{$pns}{$min0}’ {$lls}",
            'S' => "{$pns}{$secStrFixed}”{$lls}",
            'MSS' => "{$pns}{$min0}’ {$sec00x}”{$lls}",
            'DMM' => "{$pns}{$deg0}° {$min00}’ {$lls}",
            'DDMM' => "{$pns}{$deg00}° {$min00}’ {$lls}",
            'DDDMM' => "{$pns}{$deg000}° {$min00}’ {$lls}",
            'DD' => "{$pns}{$deg00}° {$lls}",
            'DDD' => "{$pns}{$deg000}° {$lls}",
            'MM' => "{$pns}{$min00}’ {$lls}",
            'MMSS' => "{$pns}{$min00}’ {$sec00x}”{$lls}",
            'MS' => "{$pns}{$min0}’ {$secStrFixed}”{$lls}",
            'SS' => "{$pns}{$sec00x}”{$lls}",
            'DM' => "{$pns}{$deg0}° {$min0}’ {$lls}",
            'DMS' => "{$pns}{$deg0}° {$min0}’ {$secStrFixed}”{$lls}",
            default => "{$pns}{$deg0}° {$min00}’ {$sec00x}”{$lls}",
        };
    }

    /** Format derajat versi 2: `DDMMSS` (default), `MMSS`, `SS`, `BBBT`, `LULS`. */
    public function dddms2(float $dDeg, string $optResult = 'DDMMSS', int $sdp = 2, string $posNegSign = ''): string
    {
        $uDDeg = $this->abs($dDeg);
        $uDeg = Dart::toFixed($this->floor($uDDeg), 0);
        $uDMin = ($uDDeg - (float) $uDeg) * 60.0;
        $uMin = Dart::toFixed($this->floor($uDMin), 0);
        $uDSec = ($uDMin - (float) $uMin) * 60.0;
        $uSec = Dart::toFixed($uDSec, $sdp);

        if ((float) $uSec === 60.0) {
            $uSec = Dart::toFixed(0.0, $sdp);
            $uMin = Dart::toFixed((float) $uMin + 1.0, 0);
        }

        if ((float) $uMin === 60.0) {
            $uMin = '0';
            $uDeg = Dart::toFixed((float) $uDeg + 1.0, 0);
        }

        if ($posNegSign === '+-') {
            $pns = $dDeg > 0.0 ? '+' : ($dDeg < 0.0 ? '-' : '');
        } else {
            $pns = $dDeg < 0.0 ? '-' : '';
        }

        $bbbt = $dDeg > 0.0 ? 'BT' : 'BB';
        $luls = $dDeg > 0.0 ? 'LU' : 'LS';

        return match ($optResult) {
            'MMSS' => "{$pns}{$uMin}’ {$uSec}”",
            'SS' => "{$pns}{$uSec}”",
            'BBBT' => "{$pns}{$uDeg}° {$uMin}’ {$uSec}” {$bbbt}",
            'LULS' => "{$pns}{$uDeg}° {$uMin}’ {$uSec}” {$luls}",
            default => "{$pns}{$uDeg}° {$uMin}’ {$uSec}”",
        };
    }

    /** Interpolasi dari lima nilai tabular (`optResult` 0..4). */
    public function interp5(float $xM2, float $xM1, float $x00, float $xP1, float $xP2, int $optResult): float
    {
        return self::interp5Core($xM1 - $xM2, $x00 - $xM1, $xP1 - $x00, $xP2 - $xP1, $x00, $optResult);
    }

    /** Seperti {@see interp5()} untuk sudut (selisih dimodulo 360). */
    public function interp5Angle(float $xM2, float $xM1, float $x00, float $xP1, float $xP2, int $optResult): float
    {
        return self::interp5Core(
            $this->mod($xM1 - $xM2, 360),
            $this->mod($x00 - $xM1, 360),
            $this->mod($xP1 - $x00, 360),
            $this->mod($xP2 - $xP1, 360),
            $x00,
            $optResult,
        );
    }

    public function safeNum(mixed $v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return is_finite((float) $v) ? (float) $v : null;
        }
        return null;
    }

    private static function interp5Core(float $a, float $b, float $c, float $d, float $x00, int $optResult): float
    {
        $e = $b - $a;
        $f = $c - $b;
        $g = $d - $c;
        $h = $f - $e;
        $j = $g - $f;
        $k = $j - $h;
        return match ($optResult) {
            0 => $x00,
            1 => ($b + $c) / 2 - ($h + $j) / 12,
            2 => $f / 2 - $k / 24,
            3 => ($h + $j) / 12,
            4 => $k / 24,
            default => $x00,
        };
    }
}
