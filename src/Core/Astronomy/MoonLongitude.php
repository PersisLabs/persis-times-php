<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Core\Astronomy;

use PersisLabs\PersisTimes\Core\DataStore;
use PersisLabs\PersisTimes\Core\Math\MathFunction;

/** Port `MoonLongitude` (persis_times/lib/src/core/astronomy/moon_longitude.dart). Bujur geosentrik Bulan ELPMPP02. */
class MoonLongitude
{
    public readonly array $l001;
    public readonly array $l002;
    public readonly array $l003;
    public readonly array $l004;
    public readonly array $l005;
    public readonly array $l006;
    public readonly array $l007;
    public readonly array $l008;
    public readonly array $l009;
    public readonly array $l010;
    public readonly array $l011;
    public readonly array $l012;
    public readonly array $l013;
    public readonly array $l101;
    public readonly array $l201;
    public readonly array $l301;
    public readonly MathFunction $mf;
    public readonly NutationAndObliquity $nt;
    public readonly JulianDay $julianDay;

    public function __construct()
    {
        $this->l001 = DataStore::table('MoonDataL001', 'elpMpp02MtL0');
        $this->l002 = DataStore::table('MoonDataL002', 'elpMpp02MtL0');
        $this->l003 = DataStore::table('MoonDataL003', 'elpMpp02MtL0');
        $this->l004 = DataStore::table('MoonDataL004', 'elpMpp02MtL0');
        $this->l005 = DataStore::table('MoonDataL005', 'elpMpp02MtL0');
        $this->l006 = DataStore::table('MoonDataL006', 'elpMpp02MtL0');
        $this->l007 = DataStore::table('MoonDataL007', 'elpMpp02MtL0');
        $this->l008 = DataStore::table('MoonDataL008', 'elpMpp02MtL0');
        $this->l009 = DataStore::table('MoonDataL009', 'elpMpp02MtL0');
        $this->l010 = DataStore::table('MoonDataL010', 'elpMpp02MtL0');
        $this->l011 = DataStore::table('MoonDataL011', 'elpMpp02MtL0');
        $this->l012 = DataStore::table('MoonDataL012', 'elpMpp02MtL0');
        $this->l013 = DataStore::table('MoonDataL013', 'elpMpp02MtL0');
        $this->l101 = DataStore::table('MoonDataL101', 'elpMpp02MtL1');
        $this->l201 = DataStore::table('MoonDataL201', 'elpMpp02MtL2');
        $this->l301 = DataStore::table('MoonDataL301', 'elpMpp02MtL3');
        $this->mf = new MathFunction();
        $this->nt = new NutationAndObliquity();
        $this->julianDay = new JulianDay();
    }

    // ═══════════════════════════════════════════════════════════════
    // ── CACHE ─────────────────────────────────────────────────────
    // Key cache HARUS menyertakan (jd, deltaT, opt) karena:
    // - jde = jd + deltaT/86400 menentukan nilai L0..L3
    // - opt ("True"/"Appa"/dst) menentukan POST-PROCESSING (nutasi,
    //   aberasi) yang diterapkan ke L0..L3, sehingga hasil akhir
    //   berbeda walau jde sama.
    // Karena computeEphemeris memanggil dengan opt="Appa" berulang
    // untuk jd yang sama, cache 1-slot berbasis (jde, opt) sudah
    // cukup efektif.
    // ═══════════════════════════════════════════════════════════════
    private ?float $_cacheJde = null;
    private ?string $_cacheOpt = null;
    private ?float $_cacheResult = null;

    public function moonGeocentricLongitude(float $jd, float $deltaT, string $opt): float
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

        $l001sum = 0.0;
        $tbl = $this->l001;
        for ($aa = 0; $aa < 1000; $aa++) {
            $row = $tbl[$aa];
            $l001sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $l002sum = 0.0;
        $tbl = $this->l002;
        for ($bb = 0; $bb < 1000; $bb++) {
            $row = $tbl[$bb];
            $l002sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $l003sum = 0.0;
        $tbl = $this->l003;
        for ($cc = 0; $cc < 1000; $cc++) {
            $row = $tbl[$cc];
            $l003sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $l004sum = 0.0;
        $tbl = $this->l004;
        for ($dd = 0; $dd < 1000; $dd++) {
            $row = $tbl[$dd];
            $l004sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $l005sum = 0.0;
        $tbl = $this->l005;
        for ($ee = 0; $ee < 1000; $ee++) {
            $row = $tbl[$ee];
            $l005sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $l006sum = 0.0;
        $tbl = $this->l006;
        for ($ff = 0; $ff < 1000; $ff++) {
            $row = $tbl[$ff];
            $l006sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $l007sum = 0.0;
        $tbl = $this->l007;
        for ($gg = 0; $gg < 1000; $gg++) {
            $row = $tbl[$gg];
            $l007sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $l008sum = 0.0;
        $tbl = $this->l008;
        for ($hh = 0; $hh < 1000; $hh++) {
            $row = $tbl[$hh];
            $l008sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $l009sum = 0.0;
        $tbl = $this->l009;
        for ($ii = 0; $ii < 1000; $ii++) {
            $row = $tbl[$ii];
            $l009sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $l010sum = 0.0;
        $tbl = $this->l010;
        for ($jj = 0; $jj < 1000; $jj++) {
            $row = $tbl[$jj];
            $l010sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $l011sum = 0.0;
        $tbl = $this->l011;
        for ($kk = 0; $kk < 1000; $kk++) {
            $row = $tbl[$kk];
            $l011sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $l012sum = 0.0;
        $tbl = $this->l012;
        for ($ll = 0; $ll < 1000; $ll++) {
            $row = $tbl[$ll];
            $l012sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $l013sum = 0.0;
        $tbl = $this->l013;
        for ($mm = 0; $mm < 337; $mm++) {
            $row = $tbl[$mm];
            $l013sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $l101sum = 0.0;
        $tbl = $this->l101;
        for ($nn = 0; $nn < 1199; $nn++) {
            $row = $tbl[$nn];
            $l101sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $l201sum = 0.0;
        $tbl = $this->l201;
        for ($qq = 0; $qq < 219; $qq++) {
            $row = $tbl[$qq];
            $l201sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $l301sum = 0.0;
        $tbl = $this->l301;
        for ($rr = 0; $rr < 2; $rr++) {
            $row = $tbl[$rr];
            $l301sum +=
                    $row[0] *
                    sin(
                        $row[1] +
                                $row[2] * $t1 +
                                $row[3] * $t2 +
                                $row[4] * $t3 +
                                $row[5] * $t4,
                    );
        }

        $l0 =
                $l001sum +
                $l002sum +
                $l003sum +
                $l004sum +
                $l005sum +
                $l006sum +
                $l007sum +
                $l008sum +
                $l009sum +
                $l010sum +
                $l011sum +
                $l012sum +
                $l013sum;
        $l1 = $l101sum;
        $l2 = $l201sum;
        $l3 = $l301sum;
        $l = $l0 + $l1 * $t1 + $l2 * $t2 + $l3 * $t3;

        // MoonMeanLongitude
        $w0 = 3.81034409083088;
        $w1 = 8399.68473007193;
        $w2 = -0.0000331895204255009;
        $w3 = 3.11024944910606E-08;
        $w4 = -2.03282376489228E-10;
        $w = $w0 + $w1 * $t1 + $w2 * $t2 + $w3 * $t3 + $w4 * $t4;

        // Presesi
        $p1 = 5029.0966 - 0.29965;
        $p2 = 1.112;
        $p3 = 0.000077;
        $p4 = -0.00002353;
        $p = $p1 * $t1 + $p2 * $t2 + $p3 * $t3 + $p4 * $t4;

        // TrueGeocentricEclipticLongitude
        $moonTrueLon = $this->mf->mod($this->mf->deg($w) + $l / 3600.0 + $p / 3600.0, 360.0);
        $nutation = $this->nt->nutationInLongitude($jd, $deltaT);

        // Aberasi
        $abr = -0.00019524 - 0.00001059 * sin($this->mf->rad(225 + 477198.9 * $t));

        // ApparentGeocentricEclipticLongitude
        $moonAppaLon = $moonTrueLon + $nutation + $abr;

        switch ($opt) {
            case "L0":
                $result = $l0;
                break;
            case "L1":
                $result = $l1;
                break;
            case "L2":
                $result = $l2;
                break;
            case "L3":
                $result = $l3;
                break;
            case "L":
                $result = $l;
                break;
            case "True":
                $result = $moonTrueLon;
                break;
            case "Appa":
                $result = $moonAppaLon;
                break;
            default:
                $result = $moonAppaLon;
        }

        // ✅ Simpan ke cache sebelum return
        $this->_cacheJde = $jde;
        $this->_cacheOpt = $opt;
        $this->_cacheResult = $result;
        return $result;
    }
}
