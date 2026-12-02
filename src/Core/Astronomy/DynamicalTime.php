<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Core\Astronomy;

/** Port `DynamicalTime` (persis_times/lib/src/core/astronomy/dynamical_time.dart). */
class DynamicalTime
{
    /** ΔT (detik) dengan koreksi percepatan pasang-surut di luar 1955–2005. */
    public function deltaT(float $jd): float
    {
        [$dY, $dltT] = self::deltaTPolynomial($jd);
        if ($dY < 1955 || $dY > 2005) {
            $diff = $dY - 1955;
            return $dltT + -0.000012932 * ($diff * $diff);
        }
        return $dltT;
    }

    /** ΔT (detik) tanpa koreksi percepatan pasang-surut. */
    public function deltaT2(float $jd): float
    {
        return self::deltaTPolynomial($jd)[1];
    }

    public function jde(float $jd, float $deltaT = 0.0): float
    {
        return $jd + $deltaT / 86400.0;
    }

    public function jc(float $jd): float
    {
        return ($jd - 2451545) / 36525;
    }

    public function jce(float $jde): float
    {
        return ($jde - 2451545) / 36525;
    }

    public function jm(float $jc): float
    {
        return $jc / 10.0;
    }

    public function jme(float $jce): float
    {
        return $jce / 10.0;
    }

    /**
     * Polinom ΔT Espenak–Meeus (NASA) tanpa koreksi percepatan pasang-surut.
     *
     * @return array{0: float, 1: float} [dY, dltT]
     */
    private static function deltaTPolynomial(float $jd): array
    {
        $julianDay = new JulianDay();
        $thnM = (int) $julianDay->jdkm($jd, 0.0, 'ThnM');
        $blnM = (int) $julianDay->jdkm($jd, 0.0, 'BlnM');
        $dY = $thnM + ($blnM - 0.5) / 12;

        $dltT = 0.0;

        if ($dY <= -500) {
            $ku = ($dY - 1820) / 100;
            $dltT = -20 + 32 * ($ku * $ku);
        } elseif ($dY > -500 && $dY <= 500) {
            $ku = $dY / 100;
            $ku2 = $ku * $ku;
            $ku3 = $ku2 * $ku;
            $ku4 = $ku3 * $ku;
            $ku5 = $ku4 * $ku;
            $ku6 = $ku5 * $ku;
            $dltT =
            10583.6 -
            1014.41 * $ku +
            33.78311 * $ku2 -
            5.952053 * $ku3 -
            0.1798452 * $ku4 +
            0.022174192 * $ku5 +
            0.0090316521 * $ku6;
        } elseif ($dY > 500 && $dY <= 1600) {
            $ku = ($dY - 1000) / 100;
            $ku2 = $ku * $ku;
            $ku3 = $ku2 * $ku;
            $ku4 = $ku3 * $ku;
            $ku5 = $ku4 * $ku;
            $ku6 = $ku5 * $ku;
            $dltT =
            1574.2 -
            556.01 * $ku +
            71.23472 * $ku2 +
            0.319781 * $ku3 -
            0.8503463 * $ku4 -
            0.005050998 * $ku5 +
            0.0083572073 * $ku6;
        } elseif ($dY > 1600 && $dY <= 1700) {
            $ku = ($dY - 1600) / 100;
            $ku2 = $ku * $ku;
            $ku3 = $ku2 * $ku;
            $dltT = 120 - 98.08 * $ku - 153.2 * $ku2 + $ku3 / 0.007129;
        } elseif ($dY > 1700 && $dY <= 1800) {
            $ku = ($dY - 1700) / 100;
            $ku2 = $ku * $ku;
            $ku3 = $ku2 * $ku;
            $ku4 = $ku3 * $ku;
            $dltT = 8.83 + 16.03 * $ku - 59.285 * $ku2 + 133.36 * $ku3 - $ku4 / 0.01174;
        } elseif ($dY > 1800 && $dY <= 1860) {
            $ku = ($dY - 1800) / 100;
            $ku2 = $ku * $ku;
            $ku3 = $ku2 * $ku;
            $ku4 = $ku3 * $ku;
            $ku5 = $ku4 * $ku;
            $ku6 = $ku5 * $ku;
            $ku7 = $ku6 * $ku;
            $dltT =
            13.72 -
            33.2447 * $ku +
            68.612 * $ku2 +
            4111.6 * $ku3 -
            37436 * $ku4 +
            121272 * $ku5 -
            1699000 * $ku6 +
            87500 * $ku7;
        } elseif ($dY > 1860 && $dY <= 1900) {
            $ku = ($dY - 1860) / 100;
            $ku2 = $ku * $ku;
            $ku3 = $ku2 * $ku;
            $ku4 = $ku3 * $ku;
            $ku5 = $ku4 * $ku;
            $dltT = 7.62 + 57.37 * $ku - 2517.54 * $ku2 + 16806.68 * $ku3 - 44736.24 * $ku4 + $ku5 / 0.00000233174;
        } elseif ($dY > 1900 && $dY <= 1920) {
            $ku = ($dY - 1900) / 100;
            $ku2 = $ku * $ku;
            $ku3 = $ku2 * $ku;
            $dltT = -2.79 + 149.4119 * $ku - 598.939 * $ku2 + 6196.6 * $ku3;
        } elseif ($dY > 1920 && $dY <= 1941) {
            $ku = ($dY - 1920) / 100;
            $ku2 = $ku * $ku;
            $ku3 = $ku2 * $ku;
            $dltT = 21.2 + 84.493 * $ku - 761.0 * $ku2 + 2093.6 * $ku3;
        } elseif ($dY > 1941 && $dY <= 1961) {
            $ku = ($dY - 1950) / 100;
            $ku2 = $ku * $ku;
            $ku3 = $ku2 * $ku;
            $dltT = 29.07 + 40.7 * $ku - $ku2 / 0.0233 + $ku3 / 0.002547;
        } elseif ($dY > 1961 && $dY <= 1986) {
            $ku = ($dY - 1975) / 100;
            $ku2 = $ku * $ku;
            $ku3 = $ku2 * $ku;
            $dltT = 45.45 + 106.7 * $ku - $ku2 / 0.026 - $ku3 / 0.000718;
        } elseif ($dY > 1986 && $dY <= 2005) {
            $ku = ($dY - 2000) / 100;
            $ku2 = $ku * $ku;
            $ku3 = $ku2 * $ku;
            $ku4 = $ku3 * $ku;
            $ku5 = $ku4 * $ku;
            $dltT = 63.86 + 33.45 * $ku - 603.74 * $ku2 + 1727.5 * $ku3 + 65181.4 * $ku4 + 237359.9 * $ku5;
        } elseif ($dY > 2005 && $dY <= 2015) {
            $ku = $dY - 2005;
            $dltT = 64.69 + 0.293 * $ku;
        } elseif ($dY > 2015 && $dY <= 3000) {
            $ku = $dY - 2015;
            $ku2 = $ku * $ku;
            $dltT = 67.62 + 0.3645 * $ku + 0.0039755 * $ku2;
        } else {
            $dltT = 0.0;
        }
        return [(float) $dY, (float) $dltT];
    }
}
