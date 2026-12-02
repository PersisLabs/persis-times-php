<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Core\Astronomy;

use PersisLabs\PersisTimes\Core\Dart;
use PersisLabs\PersisTimes\Core\Math\MathFunction;

/** Port `JulianDay` (persis_times/lib/src/core/astronomy/julian_day.dart). */
class JulianDay
{
    private const NM_HR_M = ['Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu', 'Ahad'];
    private const NM_BLN_M = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    private const NM_HR_H = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Ahad'];
    private const NM_PS_H = ['Legi', 'Pahing', 'Pon', 'Wage', 'Kliwon'];

    /** Nama bulan Hijriah (ejaan kanonik library). */
    public const NAMA_BULAN_HIJRIAH = [
        'Al-Muharram', 'Shafar', 'Rabiul Awwal', 'Rabiul Akhir', 'Jumadal Ula', 'Jumadal Akhirah',
        'Rajab', 'Syaban', 'Ramadhan', 'Syawal', 'Zulqadah', 'Zulhijjah',
    ];

    public readonly MathFunction $mf;

    public function __construct()
    {
        $this->mf = new MathFunction();
    }

    /** Kalender Masehi → Julian Day. `jamDes` = jam desimal lokal, `timeZone` = zona waktu (jam). */
    public function kmjd(float $tglM, float $blnM, float $thnM, float $jamDes = 0.0, float $timeZone = 0.0): float
    {
        $dd = $tglM + ($jamDes - $timeZone) / 24.0;
        if ($blnM > 2) {
            $mm = $blnM;
            $yy = $thnM;
        } else {
            $mm = $blnM + 12;
            $yy = $thnM - 1;
        }

        if ($thnM + $blnM / 100 + $tglM / 10000 >= 1582.1015) {
            $aa = floor($yy / 100);
            $bb = 2 - $aa + floor($aa / 4);
        } else {
            $bb = 0.0;
        }

        return floor(365.25 * ($yy + 4716)) + floor(30.6001 * ($mm + 1)) + $dd + $bb - 1524.5;
    }

    /**
     * Julian Day → Kalender Masehi.
     *
     * `optResult`: `TGLM`, `BLNM`, `THNM`, `NMBLNM`, `NMHRM`, `THNMHYNS`, `THNMAYNS`, `JAMDES`, `FRACDAY`;
     * default `"Hari, tgl Bulan tahun"`.
     */
    public function jdkm(float $jd, float $tmZn = 0.0, string $optResult = ''): string
    {
        $cjd = $jd + 0.5 + $tmZn / 24.0;
        $cjdn = floor($cjd);
        $fracD = $cjd - $cjdn;

        $alpha = floor(($cjdn - 1867216.25) / 36524.25);
        $beta = 1 + $alpha - floor($alpha / 4);
        $gc = $cjdn >= 2299161 ? $beta : 0.0;

        $a = $cjdn + $gc;
        $b = $a + 1524;
        $c = floor(($b - 122.1) / 365.25);
        $d = floor(365.25 * $c);
        $e = floor(($b - $d) / 30.6001);

        $tglM = $b - $d - floor(30.6001 * $e);
        $blnM = $e < 14 ? $e - 1 : $e - 13;
        $thnM = $blnM > 2 ? $c - 4716 : $c - 4715;

        $jamDes = $fracD * 24;

        $noHrM = $cjdn - 7 * floor($cjdn / 7);
        $nmHrM = self::NM_HR_M[(int) $noHrM];
        $nmBlnM = self::NM_BLN_M[(int) $blnM - 1];

        $tgl = (int) $tglM;
        $thn = (int) $thnM;
        if ($thnM > 0) {
            $thnMHYNS = "$nmHrM, $tgl $nmBlnM $thn M";
            $thnMAYNS = "$nmHrM, $tgl $nmBlnM +$thn";
        } else {
            $thnMHYNS = "$nmHrM, $tgl $nmBlnM " . ((int) abs($thnM) + 1) . ' SM';
            $thnMAYNS = "$nmHrM, $tgl $nmBlnM $thn";
        }

        return match (strtoupper(str_replace(' ', '', $optResult))) {
            'TGLM', 'TGL' => (string) $tgl,
            'BLNM', 'BLN' => (string) (int) $blnM,
            'THNM', 'THN' => (string) $thn,
            'NMBLNM', 'BULAN' => $nmBlnM,
            'NMHRM', 'HARI', 'HR' => $nmHrM,
            'THNMHYNS' => $thnMHYNS,
            'THNMAYNS' => $thnMAYNS,
            'JAMDES', 'JAMDESIMAL', 'JAMD' => Dart::str($jamDes),
            'FRACDAY', 'PECAHANHARI' => Dart::str($fracD),
            default => "$nmHrM, $tgl $nmBlnM $thn",
        };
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

    /** 1 → epoch Kamis 15 Juli 622 M; 2 (default) → Jumat 16 Juli 622 M. */
    private function epoch(int $hCalE): float
    {
        return $hCalE === 1 ? 1948439.0 : 1948440.0;
    }

    /** Koreksi tahun kabisat Hijriah (pola 1..4). */
    private function leapYearCorrection(int $hCalL): float
    {
        return match ($hCalL) {
            1 => 15.0,
            2 => 14.0,
            3 => 11.0,
            4 => 9.0,
            default => 14.0,
        };
    }

    /**
     * Julian Day → Kalender Hijriah (aritmetik/urfi).
     *
     * `optResult`: `''` (string lengkap), `HRH`/`NHRH`, `TGLH`, `BLNH`, `NMBLNH`, `THNH`.
     * Mengembalikan int untuk TGLH/BLNH/THNH, selain itu string.
     */
    public function jdkh(float $jd, float $timeZone, int $hCalE, int $hCalL, string $optResult = ''): string|int
    {
        $cjd = $jd + 0.5 + $timeZone / 24;
        $cjdn = floor($cjd);

        $dltD = $this->epoch($hCalE);
        $lyCor = $this->leapYearCorrection($hCalL);

        $hCalDN = $cjdn - $dltD;
        $x2 = floor((30 * $hCalDN + 29 - $lyCor) / 10631);
        $r2 = $this->mf->mod(30 * $hCalDN + 29 - $lyCor, 10631.0);
        $x1 = floor((11 * floor($r2 / 30) + 5) / 325);
        $r1 = $this->mf->mod(11 * floor($r2 / 30) + 5, 325.0);

        $hCalD = (int) floor($r1 / 11) + 1;
        $hCalM = (int) $x1 + 1;
        $hCalY = (int) $x2 + 1;

        $noHrH = (int) $this->mf->mod($cjdn, 7);
        $nmHrH = self::NM_HR_H[$noHrH];
        $nmBlnH = self::NAMA_BULAN_HIJRIAH[$hCalM - 1];

        return match (strtoupper(str_replace(' ', '', $optResult))) {
            'NHRH', 'HRH' => $nmHrH,
            'TGLH', 'TGL' => $hCalD,
            'BLNH', 'BLN' => $hCalM,
            'NMBLNH' => $nmBlnH,
            'THNH', 'THN' => $hCalY,
            default => "$nmHrH, $hCalD $nmBlnH $hCalY",
        };
    }

    /** Kalender Hijriah (aritmetik) → Chronological Julian Day Number. */
    public function khcjdn(float $hCalD, float $hCalM, float $hCalY, int $hCalE, int $hCalL): int
    {
        $dltD = $this->epoch($hCalE);
        $lyCor = $this->leapYearCorrection($hCalL);
        $hCalDN = floor((10631 * $hCalY - 10631 + $lyCor) / 30) + floor((325 * $hCalM - 320) / 11) + ($hCalD - 1);
        return (int) Dart::trunc($hCalDN + $dltD);
    }

    /**
     * Chronological Julian Day Number → Kalender Hijriah (aritmetik).
     *
     * `optResult`: `TGLH`, `BLNH`, `THNH` (int), `NMBLNH`, `NMHRH`, `PASARAN` (string).
     */
    public function cjdnkh(float $cjdn, int $hCalE = 2, int $hCalL = 2, string $optResult = ' '): string|int
    {
        $dltD = $this->epoch($hCalE);
        $lyCor = $this->leapYearCorrection($hCalL);

        $hCalDN = $cjdn - $dltD;
        $x2 = floor((30.0 * $hCalDN + 29.0 - $lyCor) / 10631);
        $r2 = $this->mf->mod(30 * $hCalDN + 29 - $lyCor, 10631);
        $x1 = floor((11 * floor($r2 / 30) + 5) / 325);
        $r1 = $this->mf->mod(11 * floor($r2 / 30) + 5, 325);

        $hCalD = (int) floor($r1 / 11) + 1;
        $hCalM = (int) $x1 + 1;
        $hCalY = (int) $x2 + 1;

        $nmBlnH = self::NAMA_BULAN_HIJRIAH[$hCalM - 1];
        $noHrH = (int) ($cjdn - 7 * floor($cjdn / 7));
        $noPsH = (int) ($cjdn - 5 * floor($cjdn / 5));
        $nmHrH = self::NM_HR_H[$noHrH];
        $nmPsH = self::NM_PS_H[$noPsH];

        return match (strtoupper(str_replace(' ', '', $optResult))) {
            'TGLH', 'TGL' => $hCalD,
            'BLNH', 'BLN' => $hCalM,
            'THNH', 'THN' => $hCalY,
            'NMBLNH', 'BULAN' => $nmBlnH,
            'NMHRH', 'HARI', 'HR' => $nmHrH,
            'NMPSM', 'PASARAN', 'PS' => $nmPsH,
            default => "$nmHrH, $hCalD, $nmBlnH, $hCalY",
        };
    }
}
