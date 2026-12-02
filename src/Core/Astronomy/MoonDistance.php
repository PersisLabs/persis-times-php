<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Core\Astronomy;

use PersisLabs\PersisTimes\Core\DataStore;
use PersisLabs\PersisTimes\Core\Math\MathFunction;

/** Port `MoonDistance` (persis_times/lib/src/core/astronomy/moon_distance.dart). Jarak geosentrik Bulan ELPMPP02. */
class MoonDistance
{
    public readonly array $r001;
    public readonly array $r002;
    public readonly array $r003;
    public readonly array $r004;
    public readonly array $r005;
    public readonly array $r006;
    public readonly array $r007;
    public readonly array $r008;
    public readonly array $r009;
    public readonly array $r010;
    public readonly array $r011;
    public readonly array $r012;
    public readonly array $r013;
    public readonly array $r101;
    public readonly array $r201;
    public readonly array $r301;
    public readonly MathFunction $mf;
    public readonly JulianDay $julianDay;

    public function __construct()
    {
        $this->r001 = DataStore::table('MoonDataR001', 'elpMpp02MtR0');
        $this->r002 = DataStore::table('MoonDataR002', 'elpMpp02MtR0');
        $this->r003 = DataStore::table('MoonDataR003', 'elpMpp02MtR0');
        $this->r004 = DataStore::table('MoonDataR004', 'elpMpp02MtR0');
        $this->r005 = DataStore::table('MoonDataR005', 'elpMpp02MtR0');
        $this->r006 = DataStore::table('MoonDataR006', 'elpMpp02MtR0');
        $this->r007 = DataStore::table('MoonDataR007', 'elpMpp02MtR0');
        $this->r008 = DataStore::table('MoonDataR008', 'elpMpp02MtR0');
        $this->r009 = DataStore::table('MoonDataR009', 'elpMpp02MtR0');
        $this->r010 = DataStore::table('MoonDataR010', 'elpMpp02MtR0');
        $this->r011 = DataStore::table('MoonDataR011', 'elpMpp02MtR0');
        $this->r012 = DataStore::table('MoonDataR012', 'elpMpp02MtR0');
        $this->r013 = DataStore::table('MoonDataR013', 'elpMpp02MtR0');
        $this->r101 = DataStore::table('MoonDataR101', 'elpMpp02MtR1');
        $this->r201 = DataStore::table('MoonDataR201', 'elpMpp02MtR2');
        $this->r301 = DataStore::table('MoonDataR301', 'elpMpp02MtR3');
        $this->mf = new MathFunction();
        $this->julianDay = new JulianDay();
    }

    // ═══════════════════════════════════════════════════════════════
    // ── CACHE ─────────────────────────────────────────────────────
    // Key cache: (jde, opt) — opt menentukan satuan output (KM/AU/ER/
    // R0/R1/dst), tapi seluruh series (r0,r1,r2,r3,abr) dihitung dari
    // jde yang sama. Karena opt mengubah HASIL AKHIR (konversi satuan
    // berbeda untuk KM vs AU vs R0 dst), key tetap menyertakan opt
    // agar aman.
    // ═══════════════════════════════════════════════════════════════
    private ?float $_cacheJde = null;
    private ?string $_cacheOpt = null;
    private ?float $_cacheResult = null;

    public function moonGeocentricDistance(float $jd, float $deltaT, string $opt): float
    {
        $jde = $jd + $deltaT / 86400.0;

        // ✅ Cek cache: jde DAN opt harus sama
        if ($this->_cacheJde === $jde && $this->_cacheOpt === $opt && $this->_cacheResult !== null) {
            return $this->_cacheResult;
        }

        $t = $this->julianDay->jc($jde);
        $t1 = pow($t, 1.0);
        $t2 = pow($t, 2.0);
        $t3 = pow($t, 3.0);
        $t4 = pow($t, 4.0);

        $r001sum = 0.0;
        $tbl = $this->r001;
        for ($i = 0; $i < 1000; $i++) {
            $row = $tbl[$i];
            $r001sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $r002sum = 0.0;
        $tbl = $this->r002;
        for ($i = 0; $i < 1000; $i++) {
            $row = $tbl[$i];
            $r002sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $r003sum = 0.0;
        $tbl = $this->r003;
        for ($i = 0; $i < 1000; $i++) {
            $row = $tbl[$i];
            $r003sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $r004sum = 0.0;
        $tbl = $this->r004;
        for ($i = 0; $i < 1000; $i++) {
            $row = $tbl[$i];
            $r004sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $r005sum = 0.0;
        $tbl = $this->r005;
        for ($i = 0; $i < 1000; $i++) {
            $row = $tbl[$i];
            $r005sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $r006sum = 0.0;
        $tbl = $this->r006;
        for ($i = 0; $i < 1000; $i++) {
            $row = $tbl[$i];
            $r006sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $r007sum = 0.0;
        $tbl = $this->r007;
        for ($i = 0; $i < 1000; $i++) {
            $row = $tbl[$i];
            $r007sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $r008sum = 0.0;
        $tbl = $this->r008;
        for ($i = 0; $i < 1000; $i++) {
            $row = $tbl[$i];
            $r008sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $r009sum = 0.0;
        $tbl = $this->r009;
        for ($i = 0; $i < 1000; $i++) {
            $row = $tbl[$i];
            $r009sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $r010sum = 0.0;
        $tbl = $this->r010;
        for ($i = 0; $i < 1000; $i++) {
            $row = $tbl[$i];
            $r010sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $r011sum = 0.0;
        $tbl = $this->r011;
        for ($i = 0; $i < 1000; $i++) {
            $row = $tbl[$i];
            $r011sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $r012sum = 0.0;
        $tbl = $this->r012;
        for ($i = 0; $i < 1000; $i++) {
            $row = $tbl[$i];
            $r012sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $r013sum = 0.0;
        $tbl = $this->r013;
        for ($i = 0; $i < 819; $i++) {
            $row = $tbl[$i];
            $r013sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $r101sum = 0.0;
        $tbl = $this->r101;
        for ($i = 0; $i < 1165; $i++) {
            $row = $tbl[$i];
            $r101sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $r201sum = 0.0;
        $tbl = $this->r201;
        for ($i = 0; $i < 210; $i++) {
            $row = $tbl[$i];
            $r201sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $r301sum = 0.0;
        $tbl = $this->r301;
        for ($i = 0; $i < 2; $i++) {
            $row = $tbl[$i];
            $r301sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $r0 =
                $r001sum +
                $r002sum +
                $r003sum +
                $r004sum +
                $r005sum +
                $r006sum +
                $r007sum +
                $r008sum +
                $r009sum +
                $r010sum +
                $r011sum +
                $r012sum +
                $r013sum;

        $r1 = $r101sum;
        $r2 = $r201sum;
        $r3 = $r301sum;

        $rp = $r0 + $r1 * $t1 + $r2 * $t2 + $r3 * $t3;
        $abr = 0.0708 * cos($this->mf->rad(225.0 + 477198.9 * $t));

        $r = $r0 + $r1 * $t1 + $r2 * $t2 + $r3 * $t3 + $abr;

        $rKM = $r;
        $rAU = $r / 149597870.7;
        $rER = $r / 6371.0;

        switch ($opt) {
            case "R0":
                $result = $r0;
                break;
            case "R1":
                $result = $r1;
                break;
            case "R2":
                $result = $r2;
                break;
            case "R3":
                $result = $r3;
                break;
            case "Rp":
                $result = $rp;
                break;
            case "R":
                $result = $r;
                break;
            case "KM":
                $result = $rKM;
                break;
            case "AU":
                $result = $rAU;
                break;
            case "ER":
                $result = $rER;
                break;
            default:
                $result = $rKM;
        }

        // ✅ Simpan ke cache sebelum return
        $this->_cacheJde = $jde;
        $this->_cacheOpt = $opt;
        $this->_cacheResult = $result;
        return $result;
    }
}
