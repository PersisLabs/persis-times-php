<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Core\Astronomy;

/** Port `DynamicalTime` (persis_times/lib/src/core/astronomy/dynamical_time.dart). */
class DynamicalTime
{
    /** ΔT (detik) awal tahun 1973–2027 dari IERS/USNO (2027: prediksi IERS Bulletin A). */
    private const IERS_FIRST = 1973;
    private const IERS_TABLE = [
        43.37, 44.49, 45.48, 46.46, 47.52, 48.53, 49.59, 50.54, 51.38, 52.17, 52.96, 53.79, 54.34, 54.87, 55.32,
        55.82, 56.3, 56.86, 57.57, 58.31, 59.12, 59.98, 60.78, 61.63, 62.29, 62.97, 63.47, 63.83, 64.09, 64.3, 64.47,
        64.57, 64.69, 64.85, 65.15, 65.46, 65.78, 66.07, 66.32, 66.6, 66.91, 67.28, 67.64, 68.1, 68.59, 68.97, 69.22,
        69.36, 69.36, 69.29, 69.2, 69.18, 69.2, 69.2, 69.2,
    ];
    private const IERS_LAST = self::IERS_FIRST + 54;
    /** Setelah tabel, selisih terhadap polinom diperkecil bertahap sampai tahun ini agar tidak melompat. */
    private const IERS_BLEND_END = 2050;

    private static DeltaTModel $activeModel = DeltaTModel::persis;

    /**
     * Pilih model ΔT untuk seluruh library (dipakai juga di dalam kalender, hisab, dan gerhana).
     * Bawaan `DeltaTModel::persis` = identik dengan aplikasi PERSIS TIMES. `DeltaTModel::koreksi` = koefisien NASA
     * yang benar + IERS. Menerima enum atau string (`'persis'` / `'koreksi'`).
     */
    public static function setModel(DeltaTModel|string $model): void
    {
        self::$activeModel = $model instanceof DeltaTModel ? $model : DeltaTModel::from($model);
    }

    /** Model ΔT yang sedang aktif. */
    public static function model(): DeltaTModel
    {
        return self::$activeModel;
    }

    /** ΔT (detik) dengan koreksi percepatan pasang-surut di luar 1955–2005. */
    public function deltaT(float $jd): float
    {
        if (self::$activeModel === DeltaTModel::koreksi) {
            return self::deltaTKoreksiModel($jd, true);
        }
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
        if (self::$activeModel === DeltaTModel::koreksi) {
            return self::deltaTKoreksiModel($jd, false);
        }
        return self::deltaTPolynomial($jd)[1];
    }

    /** ΔT (detik) model `koreksi`, tanpa mengubah model aktif. */
    public function deltaTKoreksi(float $jd): float
    {
        return self::deltaTKoreksiModel($jd, true);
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

    /**
     * Polinom Espenak–Meeus (NASA, https://eclipse.gsfc.nasa.gov/SEhelp/deltatpoly2004.html) dengan koefisien benar.
     * Versi Dart salah ketik di 1800–1860 (suku t⁶ ×10), 1860–1900 (suku t⁵ ×10), 1900–1920 (suku t⁴ hilang), dan
     * 1986–2005 (suku t⁴ ×10). Akibatnya ΔT 1800–1860 bernilai hingga −70.000 detik, sehingga awal bulan Hijriah
     * 1246–1276 H bergeser. Di luar 1600–2005 nilainya sama dengan versi Dart.
     *
     * @return array{0: float, 1: float} [dY, dltT]
     */
    private static function deltaTPolynomialKoreksi(float $jd): array
    {
        [$dY, $dltT] = self::deltaTPolynomial($jd);
        if ($dY > 1800 && $dY <= 1860) {
            $t = $dY - 1800;
            $dltT =
            13.72 -
            0.332447 * $t +
            0.0068612 * $t ** 2 +
            0.0041116 * $t ** 3 -
            0.00037436 * $t ** 4 +
            0.0000121272 * $t ** 5 -
            0.0000001699 * $t ** 6 +
            0.000000000875 * $t ** 7;
        } elseif ($dY > 1860 && $dY <= 1900) {
            $t = $dY - 1860;
            $dltT = 7.62 + 0.5737 * $t - 0.251754 * $t ** 2 + 0.01680668 * $t ** 3 - 0.0004473624 * $t ** 4
                + $t ** 5 / 233174;
        } elseif ($dY > 1900 && $dY <= 1920) {
            $t = $dY - 1900;
            $dltT = -2.79 + 1.494119 * $t - 0.0598939 * $t ** 2 + 0.0061966 * $t ** 3 - 0.000197 * $t ** 4;
        } elseif ($dY > 1986 && $dY <= 2005) {
            $t = $dY - 2000;
            $dltT = 63.86 + 0.3345 * $t - 0.060374 * $t ** 2 + 0.0017275 * $t ** 3 + 0.000651814 * $t ** 4
                + 0.00002373599 * $t ** 5;
        }
        return [$dY, (float) $dltT];
    }

    /** Interpolasi linear tabel IERS. */
    private static function iers(float $dY): float
    {
        $tbl = self::IERS_TABLE;
        $i = (int) min(floor($dY - self::IERS_FIRST), count($tbl) - 2);
        $f = $dY - self::IERS_FIRST - $i;
        return $tbl[$i] + ($tbl[$i + 1] - $tbl[$i]) * $f;
    }

    /** Koreksi percepatan pasang-surut yang dipakai `deltaT` di luar 1955–2005. */
    private static function tidal(float $dY): float
    {
        if ($dY < 1955 || $dY > 2005) {
            $diff = $dY - 1955;
            return -0.000012932 * ($diff * $diff);
        }
        return 0.0;
    }

    /** ΔT model `koreksi`; `$withTidal` = sertakan koreksi pasang-surut (seperti `deltaT`, bukan `deltaT2`). */
    private static function deltaTKoreksiModel(float $jd, bool $withTidal): float
    {
        [$dY, $dltT] = self::deltaTPolynomialKoreksi($jd);
        if ($dY >= self::IERS_FIRST && $dY <= self::IERS_LAST) {
            return self::iers($dY);
        }
        $model = $dltT + ($withTidal ? self::tidal($dY) : 0.0);
        if ($dY > self::IERS_LAST && $dY < self::IERS_BLEND_END) {
            $n = self::IERS_LAST - 2015;
            $modelAtLast = 67.62 + 0.3645 * $n + 0.0039755 * $n ** 2
                + ($withTidal ? self::tidal((float) self::IERS_LAST) : 0.0);
            $gap = self::IERS_TABLE[count(self::IERS_TABLE) - 1] - $modelAtLast;
            return $model + $gap * (1 - ($dY - self::IERS_LAST) / (self::IERS_BLEND_END - self::IERS_LAST));
        }
        return $model;
    }
}
