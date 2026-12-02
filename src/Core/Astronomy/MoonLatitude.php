<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Core\Astronomy;

use PersisLabs\PersisTimes\Core\DataStore;
use PersisLabs\PersisTimes\Core\Math\MathFunction;

/** Port `MoonLatitude` (persis_times/lib/src/core/astronomy/moon_latitude.dart). Lintang geosentrik Bulan ELPMPP02. */
class MoonLatitude
{
    public readonly JulianDay $julianDay;
    public readonly array $b001;
    public readonly array $b002;
    public readonly array $b003;
    public readonly array $b004;
    public readonly array $b005;
    public readonly array $b006;
    public readonly array $b007;
    public readonly array $b008;
    public readonly array $b101;
    public readonly array $b201;
    public readonly MathFunction $mf;
    public readonly JulianDay $jd;

    public function __construct()
    {
        $this->julianDay = new JulianDay();
        $this->b001 = DataStore::table('MoonDataB001', 'elpMpp02MtB0');
        $this->b002 = DataStore::table('MoonDataB002', 'elpMpp02MtB0');
        $this->b003 = DataStore::table('MoonDataB003', 'elpMpp02MtB0');
        $this->b004 = DataStore::table('MoonDataB004', 'elpMpp02MtB0');
        $this->b005 = DataStore::table('MoonDataB005', 'elpMpp02MtB0');
        $this->b006 = DataStore::table('MoonDataB006', 'elpMpp02MtB0');
        $this->b007 = DataStore::table('MoonDataB007', 'elpMpp02MtB0');
        $this->b008 = DataStore::table('MoonDataB008', 'elpMpp02MtB0');
        $this->b101 = DataStore::table('MoonDataB101', 'elpMpp02MtB1');
        $this->b201 = DataStore::table('MoonDataB201', 'elpMpp02MtB2');
        $this->mf = new MathFunction();
        $this->jd = new JulianDay();
    }

    // ═══════════════════════════════════════════════════════════════
    // ── CACHE ─────────────────────────────────────────────────────
    // Key cache: (jde, opt) — sama seperti MoonLongitude, karena
    // "Appa" vs "True" mengubah hasil akhir (ada/tidaknya term abr).
    // ═══════════════════════════════════════════════════════════════
    private ?float $_cacheJde = null;
    private ?string $_cacheOpt = null;
    private ?float $_cacheResult = null;

    public function moonGeocentricLatitude(float $jd, float $deltaT, string $opt): float
    {
        $jde = $jd + $deltaT / 86400.0;

        // ✅ Cek cache: jde DAN opt harus sama
        if ($this->_cacheJde === $jde && $this->_cacheOpt === $opt && $this->_cacheResult !== null) {
            return $this->_cacheResult;
        }

        // waktu Julian Century
        $t = $this->julianDay->jc($jde);
        $t1 = pow($t, 1.0);
        $t2 = pow($t, 2.0);
        $t3 = pow($t, 3.0);
        $t4 = pow($t, 4.0);

        $b001sum = 0.0;
        $tbl = $this->b001;
        for ($aa = 0; $aa < 1000; $aa++) {
            $row = $tbl[$aa];
            $b001sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $b002sum = 0.0;
        $tbl = $this->b002;
        for ($bb = 0; $bb < 1000; $bb++) {
            $row = $tbl[$bb];
            $b002sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $b003sum = 0.0;
        $tbl = $this->b003;
        for ($cc = 0; $cc < 1000; $cc++) {
            $row = $tbl[$cc];
            $b003sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $b004sum = 0.0;
        $tbl = $this->b004;
        for ($dd = 0; $dd < 1000; $dd++) {
            $row = $tbl[$dd];
            $b004sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $b005sum = 0.0;
        $tbl = $this->b005;
        for ($ee = 0; $ee < 1000; $ee++) {
            $row = $tbl[$ee];
            $b005sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $b006sum = 0.0;
        $tbl = $this->b006;
        for ($ff = 0; $ff < 1000; $ff++) {
            $row = $tbl[$ff];
            $b006sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $b007sum = 0.0;
        $tbl = $this->b007;
        for ($gg = 0; $gg < 1000; $gg++) {
            $row = $tbl[$gg];
            $b007sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $b008sum = 0.0;
        $tbl = $this->b008;
        for ($hh = 0; $hh < 380; $hh++) {
            $row = $tbl[$hh];
            $b008sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $b101sum = 0.0;
        $tbl = $this->b101;
        for ($ii = 0; $ii < 516; $ii++) {
            $row = $tbl[$ii];
            $b101sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $b201sum = 0.0;
        $tbl = $this->b201;
        for ($jj = 0; $jj < 52; $jj++) {
            $row = $tbl[$jj];
            $b201sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $b0 =
                $b001sum +
                $b002sum +
                $b003sum +
                $b004sum +
                $b005sum +
                $b006sum +
                $b007sum +
                $b008sum;
        $b1 = $b101sum;
        $b2 = $b201sum;

        $b = $b0 + $b1 * $t1 + $b2 * $t2;

        $abr = -0.00001754 * sin($this->mf->rad(183.3 + 483202.0 * $t));

        $moonLat = $b / 3600.0 + $abr;

        switch ($opt) {
            case "Appa":
                $result = $moonLat;
                break;
            case "True":
                $result = $b / 3600.0;
                break;
            default:
                $result = $moonLat;
        }

        // ✅ Simpan ke cache sebelum return
        $this->_cacheJde = $jde;
        $this->_cacheOpt = $opt;
        $this->_cacheResult = $result;
        return $result;
    }
}
