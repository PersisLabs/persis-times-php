<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Core\Astronomy;

use PersisLabs\PersisTimes\Core\DataStore;
use PersisLabs\PersisTimes\Core\Math\MathFunction;

/**
 * Port `SunFunction` (persis_times/lib/src/core/astronomy/sun_function.dart).
 * Posisi Matahari VSOP87D (Meeus, Astronomical Algorithms bab 25/32) dengan cache 1-slot per seri L/B/R.
 */
class SunFunction
{
    public readonly array $l00;
    public readonly array $l01;
    public readonly array $l02;
    public readonly array $l03;
    public readonly array $l04;
    public readonly array $l05;
    public readonly array $b00;
    public readonly array $b01;
    public readonly array $b02;
    public readonly array $b03;
    public readonly array $b04;
    public readonly array $r00;
    public readonly array $r01;
    public readonly array $r02;
    public readonly array $r03;
    public readonly array $r04;
    public readonly array $r05;
    public readonly MathFunction $mf;
    public readonly JulianDay $julianDay;
    public readonly NutationAndObliquity $nt;
    public readonly DynamicalTime $dt;

    public function __construct()
    {
        $this->l00 = DataStore::table('SunDataL00', 'vsop87MtL0');
        $this->l01 = DataStore::table('SunDataL01', 'vsop87MtL1');
        $this->l02 = DataStore::table('SunDataL02', 'vsop87MtL2');
        $this->l03 = DataStore::table('SunDataL03', 'vsop87MtL3');
        $this->l04 = DataStore::table('SunDataL04', 'vsop87MtL4');
        $this->l05 = DataStore::table('SunDataL05', 'vsop87MtL5');
        $this->b00 = DataStore::table('SunDataB00', 'vsop87MtB0');
        $this->b01 = DataStore::table('SunDataB01', 'vsop87MtB1');
        $this->b02 = DataStore::table('SunDataB02', 'vsop87MtB2');
        $this->b03 = DataStore::table('SunDataB03', 'vsop87MtB3');
        $this->b04 = DataStore::table('SunDataB04', 'vsop87MtB4');
        $this->r00 = DataStore::table('SunDataR00', 'vsop87MtR0');
        $this->r01 = DataStore::table('SunDataR01', 'vsop87MtR1');
        $this->r02 = DataStore::table('SunDataR02', 'vsop87MtR2');
        $this->r03 = DataStore::table('SunDataR03', 'vsop87MtR3');
        $this->r04 = DataStore::table('SunDataR04', 'vsop87MtR4');
        $this->r05 = DataStore::table('SunDataR05', 'vsop87MtR5');
        $this->mf = new MathFunction();
        $this->julianDay = new JulianDay();
        $this->nt = new NutationAndObliquity();
        $this->dt = new DynamicalTime();
    }

    // ── Data series VSOP87 (tetap field instance seperti semula) ────

    // ═══════════════════════════════════════════════════════════════
    // ── CACHE STORAGE (BARU) ─────────────────────────────────────────
    // Cache hanya menyimpan hasil TERAKHIR per method (L, B, R),
    // di-key berdasarkan jde = jd + deltaT/86400.
    // ═══════════════════════════════════════════════════════════════
    private ?float $cacheJdeL = null;
    private ?float $cacheL = null;

    private ?float $cacheJdeB = null;
    private ?float $cacheB = null;

    private ?float $cacheJdeR = null;
    private ?float $cacheR = null;

    // ═══════════════════════════════════════════════════════════════
    // earthHeliocentricLongitude — DENGAN CACHE
    // ═══════════════════════════════════════════════════════════════
    public function earthHeliocentricLongitude(float $jd, float $deltaT): float
    {
        $jde = $jd + $deltaT / 86400.0; // waktu dalam Dynamical Time (TD)

        // ✅ Cek cache dulu
        if ($this->cacheJdeL === $jde && $this->cacheL !== null) {
            return $this->cacheL;
        }

        $t = $this->julianDay->jc($jde);
        $tau = $this->julianDay->jm($t);

        // L0 = 559 terms
        $l000sum = 0.0;
        $tbl = $this->l00;
        for ($i = 0; $i < 559; $i++) {
            $row = $tbl[$i];
            $l000sum += $row[0] * cos($row[1] + $row[2] * $tau);
        }

        // L1 = 341 terms
        $l001sum = 0.0;
        $tbl = $this->l01;
        for ($i = 0; $i < 341; $i++) {
            $row = $tbl[$i];
            $l001sum += $row[0] * cos($row[1] + $row[2] * $tau);
        }

        // L2 = 142 terms
        $l002sum = 0.0;
        $tbl = $this->l02;
        for ($i = 0; $i < 142; $i++) {
            $row = $tbl[$i];
            $l002sum += $row[0] * cos($row[1] + $row[2] * $tau);
        }

        // L3 = 22 terms
        $l003sum = 0.0;
        $tbl = $this->l03;
        for ($i = 0; $i < 22; $i++) {
            $row = $tbl[$i];
            $l003sum += $row[0] * cos($row[1] + $row[2] * $tau);
        }

        // L4 = 11 terms
        $l004sum = 0.0;
        $tbl = $this->l04;
        for ($i = 0; $i < 11; $i++) {
            $row = $tbl[$i];
            $l004sum += $row[0] * cos($row[1] + $row[2] * $tau);
        }

        // L5 = 5 terms
        $l005sum = 0.0;
        $tbl = $this->l05;
        for ($i = 0; $i < 5; $i++) {
            $row = $tbl[$i];
            $l005sum += $row[0] * cos($row[1] + $row[2] * $tau);
        }

        $l = $this->mf->mod(
            $this->mf->deg(
                $l000sum +
                        $l001sum * $tau +
                        $l002sum * pow($tau, 2.0) +
                        $l003sum * pow($tau, 3.0) +
                        $l004sum * pow($tau, 4.0) +
                        $l005sum * pow($tau, 5.0),
            ),
            360.0,
        );

        // ✅ Simpan ke cache sebelum return
        $this->cacheJdeL = $jde;
        $this->cacheL = $l;
        return $l;
    }

    // ═══════════════════════════════════════════════════════════════
    // earthHeliocentricLatitude — DENGAN CACHE
    // ═══════════════════════════════════════════════════════════════
    public function earthHeliocentricLatitude(float $jd, float $deltaT): float
    {
        $jde = $jd + $deltaT / 86400.0;

        // ✅ Cek cache dulu
        if ($this->cacheJdeB === $jde && $this->cacheB !== null) {
            return $this->cacheB;
        }

        $t = $this->julianDay->jc($jde);
        $tau = $this->julianDay->jm($t);

        // b0 = 184 terms
        $b00sum = 0.0;
        $tbl = $this->b00;
        for ($i = 0; $i < 184; $i++) {
            $row = $tbl[$i];
            $b00sum += $row[0] * cos($row[1] + $row[2] * $tau);
        }

        // b1 = 99 terms
        $b01sum = 0.0;
        $tbl = $this->b01;
        for ($i = 0; $i < 99; $i++) {
            $row = $tbl[$i];
            $b01sum += $row[0] * cos($row[1] + $row[2] * $tau);
        }

        // b2 = 49 terms
        $b02sum = 0.0;
        $tbl = $this->b02;
        for ($i = 0; $i < 49; $i++) {
            $row = $tbl[$i];
            $b02sum += $row[0] * cos($row[1] + $row[2] * $tau);
        }

        // b3 = 11 terms
        $b03sum = 0.0;
        $tbl = $this->b03;
        for ($i = 0; $i < 11; $i++) {
            $row = $tbl[$i];
            $b03sum += $row[0] * cos($row[1] + $row[2] * $tau);
        }

        // b4 = 5 terms
        $b04sum = 0.0;
        $tbl = $this->b04;
        for ($i = 0; $i < 5; $i++) {
            $row = $tbl[$i];
            $b04sum += $row[0] * cos($row[1] + $row[2] * $tau);
        }

        $b = $this->mf->deg(
            $b00sum +
                    $b01sum * $tau +
                    $b02sum * pow($tau, 2) +
                    $b03sum * pow($tau, 3) +
                    $b04sum * pow($tau, 4),
        );

        // ✅ Simpan ke cache sebelum return
        $this->cacheJdeB = $jde;
        $this->cacheB = $b;
        return $b;
    }

    // ═══════════════════════════════════════════════════════════════
    // earthRadiusVector — DENGAN CACHE
    // ═══════════════════════════════════════════════════════════════
    public function earthRadiusVector(float $jd, float $deltaT): float
    {
        $jde = $jd + $deltaT / 86400;

        // ✅ Cek cache dulu
        if ($this->cacheJdeR === $jde && $this->cacheR !== null) {
            return $this->cacheR;
        }

        $t = $this->julianDay->jc($jde);
        $tau = $this->julianDay->jm($t);

        // R0 = 526 terms
        $r000sum = 0.0;
        $tbl = $this->r00;
        for ($i = 0; $i < 526; $i++) {
            $row = $tbl[$i];
            $r000sum += $row[0] * cos($row[1] + $row[2] * $tau);
        }

        // R1 = 292 terms
        $r001sum = 0.0;
        $tbl = $this->r01;
        for ($i = 0; $i < 292; $i++) {
            $row = $tbl[$i];
            $r001sum += $row[0] * cos($row[1] + $row[2] * $tau);
        }

        // R2 = 139 terms
        $r002sum = 0.0;
        $tbl = $this->r02;
        for ($i = 0; $i < 139; $i++) {
            $row = $tbl[$i];
            $r002sum += $row[0] * cos($row[1] + $row[2] * $tau);
        }

        // R3 = 27 terms
        $r003sum = 0.0;
        $tbl = $this->r03;
        for ($i = 0; $i < 27; $i++) {
            $row = $tbl[$i];
            $r003sum += $row[0] * cos($row[1] + $row[2] * $tau);
        }

        // R4 = 10 terms
        $r004sum = 0.0;
        $tbl = $this->r04;
        for ($i = 0; $i < 10; $i++) {
            $row = $tbl[$i];
            $r004sum += $row[0] * cos($row[1] + $row[2] * $tau);
        }

        // R5 = 3 terms
        $r005sum = 0.0;
        $tbl = $this->r05;
        for ($i = 0; $i < 3; $i++) {
            $row = $tbl[$i];
            $r005sum += $row[0] * cos($row[1] + $row[2] * $tau);
        }

        $r =
                $r000sum +
                $r001sum * $tau +
                $r002sum * pow($tau, 2) +
                $r003sum * pow($tau, 3) +
                $r004sum * pow($tau, 4) +
                $r005sum * pow($tau, 5);

        // ✅ Simpan ke cache sebelum return
        $this->cacheJdeR = $jde;
        $this->cacheR = $r;
        return $r;
    }

    public function sunGeocentricLongitude(float $jd, float $deltaT, string $optional): float
    {
        $l = $this->earthHeliocentricLongitude($jd, $deltaT);
        $b = $this->earthHeliocentricLatitude($jd, $deltaT);
        $theta = $this->mf->mod($l + 180, 360);
        $beta = -$b;

        $jde = $jd + $deltaT / 86400;
        $t = $this->julianDay->jc($jde);

        $lmbdP = $this->mf->mod($theta - 1.397 * $t - 0.00031 * $t * $t, 360.0);
        $dltTh =
                (-0.09033 +
                        0.03916 *
                                (cos($this->mf->rad($lmbdP)) + sin($this->mf->rad($lmbdP))) *
                                tan($this->mf->rad($beta))) /
                3600;
        $thtaFK5 = $theta + $dltTh;

        $dltPsi = $this->nt->nutationInLongitude($jd, $deltaT);
        $aberr = $this->sunAberration($jd, $deltaT) / 3600.0;
        $lambd = $this->mf->mod($thtaFK5 + $dltPsi + $aberr, 360.0);

        switch ($optional) {
            case "True":
                return $thtaFK5;
            case "Appa":
                return $lambd;
            default:
                return $lambd;
        }
    }

    public function sunGeocentricLatitude(float $jd, float $deltaT): float
    {
        $l = $this->earthHeliocentricLongitude($jd, $deltaT);
        $b = $this->earthHeliocentricLatitude($jd, $deltaT);
        $theta = $this->mf->mod($l + 180, 360);
        $beta = -$b;

        $jde = $jd + $deltaT / 86400;
        $t = $this->julianDay->jce($jde);

        $lambdP = $theta - 1.397 * $t - 0.00031 * $t * $t;
        $dltBta =
                (0.03916 * (cos($this->mf->rad($lambdP)) - sin($this->mf->rad($lambdP)))) /
                3600;

        $btaFk5 = $beta + $dltBta;
        return $btaFk5;
    }

    public function sunGeocentricDistance(float $jd, float $deltaT, string $opt): float
    {
        $r = $this->earthRadiusVector($jd, $deltaT);
        $rAU = $r;
        $rKM = $r * 149597870.7;
        $rER = $r * 149597870.7 / 6371;

        switch ($opt) {
            case "AU":
                return $rAU;
            case "KM":
                return $rKM;
            case "ER":
                return $rER;
            default:
                return $rAU;
        }
    }

    public function sunAberration(float $jd, float $deltaT): float
    {
        $jde = $jd + $deltaT / 86400.0;
        $t = $this->julianDay->jc($jde);
        $tau = $this->julianDay->jm($t);

        // dL (Δλ) dari VSOP87D, satuan arcseconds
        $dL =
                3548.330 +
                118.568 * sin($this->mf->rad(87.5287 + 359993.7286 * $tau)) +
                2.476 * sin($this->mf->rad(85.0561 + 719987.4571 * $tau)) +
                1.376 * sin($this->mf->rad(27.8502 + 4452671.1152 * $tau)) +
                0.119 * sin($this->mf->rad(73.1375 + 450368.8564 * $tau)) +
                0.114 * sin($this->mf->rad(337.2264 + 329644.6718 * $tau)) +
                0.086 * sin($this->mf->rad(222.5400 + 659289.3436 * $tau)) +
                0.078 * sin($this->mf->rad(162.8136 + 9224659.7915 * $tau)) +
                0.054 * sin($this->mf->rad(82.5823 + 1079981.1857 * $tau)) +
                0.052 * sin($this->mf->rad(171.5189 + 225184.4282 * $tau)) +
                0.034 * sin($this->mf->rad(30.3214 + 4092677.3866 * $tau)) +
                0.033 * sin($this->mf->rad(119.8105 + 337181.4711 * $tau)) +
                0.023 * sin($this->mf->rad(247.5418 + 299295.6151 * $tau)) +
                0.023 * sin($this->mf->rad(325.1526 + 315559.5560 * $tau)) +
                0.021 * sin($this->mf->rad(155.1241 + 675553.2846 * $tau)) +
                7.311 * $tau * sin($this->mf->rad(333.4515 + 359993.7286 * $tau)) +
                0.305 * $tau * sin($this->mf->rad(330.9814 + 719987.4571 * $tau)) +
                0.010 * $tau * sin($this->mf->rad(328.5170 + 1079981.1857 * $tau)) +
                0.309 * $tau * $tau * sin($this->mf->rad(241.4518 + 359993.7286 * $tau)) +
                0.021 * $tau * $tau * sin($this->mf->rad(205.0482 + 719987.4571 * $tau)) +
                0.004 * $tau * $tau * sin($this->mf->rad(297.8610 + 4452671.1152 * $tau)) +
                0.010 *
                        $tau *
                        $tau *
                        $tau *
                        sin($this->mf->rad(154.7066 + 359993.7286 * $tau));

        // jarak Matahari (dalam AU)
        $r = $this->sunGeocentricDistance($jd, $deltaT, "AU");

        // hasil dalam arcseconds
        $abr = -0.005775518 * $r * $dL;

        // kalau mau dijadikan derajat, tinggal abr / 3600
        return $abr;
    }

    public function sunGeocentricRightAscension(float $jd, float $deltaT): float
    {
        $lambda = $this->sunGeocentricLongitude($jd, $deltaT, "Appa");
        $beta = $this->sunGeocentricLatitude($jd, $deltaT);
        $epsilon = $this->nt->trueObliquityOfEcliptic($jd, $deltaT);

        $alphaFK5 = $this->mf->mod(
            $this->mf->deg(
                atan2(
                    sin($this->mf->rad($lambda)) * cos($this->mf->rad($epsilon)) -
                            tan($this->mf->rad($beta)) * sin($this->mf->rad($epsilon)),
                    cos($this->mf->rad($lambda)),
                ),
            ),
            360,
        );

        return $alphaFK5;
    }

    public function sunGeocentricDeclination(float $jd, float $deltaT): float
    {
        $lambda = $this->sunGeocentricLongitude($jd, $deltaT, "Appa");
        $beta = $this->sunGeocentricLatitude($jd, $deltaT);
        $epsilon = $this->nt->trueObliquityOfEcliptic($jd, $deltaT);

        $deltaFK5 = $this->mf->deg(
            asin(
                sin($this->mf->rad($beta)) * cos($this->mf->rad($epsilon)) +
                        cos($this->mf->rad($beta)) *
                                sin($this->mf->rad($epsilon)) *
                                sin($this->mf->rad($lambda)),
            ),
        );

        return $deltaFK5;
    }

    public function greenwichMeanSiderialTime(float $jd): float
    {
        $t = $this->julianDay->jc($jd);
        $gmst = $this->mf->mod(
            280.46061837 +
                    360.98564736629 * ($jd - 2451545.0) +
                    0.000387933 * pow($t, 2.0) -
                    (pow($t, 3) / 38710000),
            360,
        );
        return $gmst;
    }

    public function greenwichApparentSiderialTime(float $jd, float $deltaT): float
    {
        $gmst = $this->greenwichMeanSiderialTime($jd);
        $dPsi = $this->nt->nutationInLongitude($jd, $deltaT);
        $eps = $this->nt->trueObliquityOfEcliptic($jd, $deltaT);
        $gast = $this->mf->mod($gmst + $dPsi * cos($this->mf->rad($eps)), 360.0);
        return $gast;
    }

    public function localApparentSiderialTime(float $jd, float $deltaT, float $gLon): float
    {
        $gast = $this->greenwichApparentSiderialTime($jd, $deltaT);
        $last = $this->mf->mod($gast + $gLon, 360.0);
        return $last;
    }

    public function sunGeocentricGreenwichHourAngle(float $jd, float $deltaT): float
    {
        $gast = $this->greenwichApparentSiderialTime($jd, $deltaT);
        $alpha = $this->sunGeocentricRightAscension($jd, $deltaT);
        $gha = $this->mf->mod($gast - $alpha, 360.0);
        return $gha;
    }

    public function sunGeocentricLocalHourAngle(float $jd, float $deltaT, float $gLon): float
    {
        $gast = $this->greenwichApparentSiderialTime($jd, $deltaT);
        $alpha = $this->sunGeocentricRightAscension($jd, $deltaT);
        $lhaFK5 = $this->mf->mod($gast + $gLon - $alpha, 360.0);
        return $lhaFK5;
    }

    public function sunGeocentricAzimuth(float $jd, float $deltaT, float $gLon, float $gLat): float
    {
        $lha = $this->sunGeocentricLocalHourAngle($jd, $deltaT, $gLon);
        $dec = $this->sunGeocentricDeclination($jd, $deltaT);
        $azm = $this->mf->mod(
            $this->mf->deg(
                atan2(
                    sin($this->mf->rad($lha)),
                    cos($this->mf->rad($lha)) * sin($this->mf->rad($gLat)) -
                                    tan($this->mf->rad($dec)) * cos($this->mf->rad($gLat)),
                ),
            ) +
                    180,
            360,
        );
        return $azm;
    }

    public function sunGeocentricAltitude(float $jd, float $deltaT, float $gLon, float $gLat): float
    {
        $lha = $this->sunGeocentricLocalHourAngle($jd, $deltaT, $gLon);
        $dec = $this->sunGeocentricDeclination($jd, $deltaT);
        $alt = $this->mf->deg(
            asin(
                sin($this->mf->rad($gLat)) * sin($this->mf->rad($dec)) +
                        cos($this->mf->rad($gLat)) *
                                cos($this->mf->rad($dec)) *
                                cos($this->mf->rad($lha)),
            ),
        );
        return $alt;
    }

    public function sunGeocentricSemidiameter(float $jd, float $deltaT): float
    {
        $r = $this->earthRadiusVector($jd, $deltaT);
        $s0 = 15 + 59.63 / 60; // 15'59.63" dalam menit
        $s = fdiv($s0, $r) / 60; // hasil dalam derajat
        return $s;
    }

    public function sunEquatorialHorizontalParallax(float $jd, float $deltaT): float
    {
        $er = $this->earthRadiusVector($jd, $deltaT);
        $phi = fdiv(8.794, $er * 3600); // hasil dalam derajat
        return $phi;
    }

    public function termU(float $gLat): float
    {
        $u = atan(0.99664719 * tan($this->mf->rad($gLat)));
        return $u;
    }

    public function termX(float $gLat, float $elev): float
    {
        $u = $this->termU($gLat);
        $x = cos($u) + ($elev / 6378140) * cos($this->mf->rad($gLat));
        return $x;
    }

    public function termY(float $gLat, float $elev): float
    {
        $u = $this->termU($gLat);
        $y =
                0.99664719 * sin($u) + ($elev / 6378140) * sin($this->mf->rad($gLat));
        return $y;
    }

    public function termN(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $lambda = $this->sunGeocentricLongitude($jd, $deltaT, "Appa");
        $beta = $this->sunGeocentricLatitude($jd, $deltaT);
        $theta = $this->localApparentSiderialTime($jd, $deltaT, $gLon);
        $x = $this->termX($gLat, $elev);
        $phi = $this->sunEquatorialHorizontalParallax($jd, $deltaT);
        $n =
                cos($this->mf->rad($lambda)) * cos($this->mf->rad($beta)) -
                $x * sin($this->mf->rad($phi)) * cos($this->mf->rad($theta));
        return $n;
    }

    public function parallaxInTheSunRightAscension(
        float $jd,
        float $deltaT,
        float $gLon,
        float $gLat,
        float $elev
    ): float {
        $x = $this->termX($gLat, $elev);
        $phi = $this->sunEquatorialHorizontalParallax($jd, $deltaT);
        $ha = $this->sunGeocentricLocalHourAngle($jd, $deltaT, $gLon);
        $dec = $this->sunGeocentricDeclination($jd, $deltaT);
        $dAlpha = $this->mf->deg(
            atan2(
                -$x * sin($this->mf->rad($phi)) * sin($this->mf->rad($ha)),
                cos($this->mf->rad($dec)) -
                        $x * sin($this->mf->rad($phi)) * cos($this->mf->rad($ha)),
            ),
        );
        return $dAlpha;
    }

    public function parallaxInTheSunAltitude(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $h = $this->sunGeocentricAltitude($jd, $deltaT, $gLon, $gLat);
        $y = $this->termY($gLat, $elev);
        $x = $this->termX($gLat, $elev);
        $phi = $this->sunEquatorialHorizontalParallax($jd, $deltaT);
        // CATATAN: Dart memakai `math.sin` (bukan `asin` seperti versi Bulan); dipertahankan demi paritas.
        $P = $this->mf->deg(
            sin(
                sqrt($y * $y + $x * $x) * sin($this->mf->rad($phi)) * cos($this->mf->rad($h)),
            ),
        );
        return $P;
    }

    public function atmosphericRefractionFromAirlessAltitude(
        float $airlessAltitude,
        float $pressure,
        float $temperature
    ): float {
        $h = $airlessAltitude;
        $P = $pressure;
        $t = $temperature;
        return (fdiv(
            fdiv(1.02, tan($this->mf->rad($h + fdiv(10.3, $h + 5.11)))) * $P / 1010 * 283,
            273 + $t,
        ) + 0.0019279204034639303) / 60;
    }

    public function sunTopocentricLongitude(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $lambda = $this->sunGeocentricLongitude($jd, $deltaT, "Appa");
        $beta = $this->sunGeocentricLatitude($jd, $deltaT);
        $phi = $this->sunEquatorialHorizontalParallax($jd, $deltaT);
        $theta = $this->localApparentSiderialTime($jd, $deltaT, $gLon);
        $eps = $this->nt->trueObliquityOfEcliptic($jd, $deltaT);
        $x = $this->termX($gLat, $elev);
        $y = $this->termY($gLat, $elev);
        $n = $this->termN($jd, $deltaT, $gLon, $gLat, $elev);

        $lmbdP = $this->mf->mod(
            $this->mf->deg(
                atan2(
                    (sin($this->mf->rad($lambda)) * cos($this->mf->rad($beta)) -
                            sin($this->mf->rad($phi)) *
                                    ($y * sin($this->mf->rad($eps)) +
                                            $x * cos($this->mf->rad($eps)) * sin($this->mf->rad($theta)))),
                    $n,
                ),
            ),
            360,
        );
        return $lmbdP;
    }

    public function sunTopocentricLatitude(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $lmbdP = $this->sunTopocentricLongitude($jd, $deltaT, $gLon, $gLat, $elev);
        $beta = $this->sunGeocentricLatitude($jd, $deltaT);
        $phi = $this->sunEquatorialHorizontalParallax($jd, $deltaT);
        $theta = $this->localApparentSiderialTime($jd, $deltaT, $gLon);
        $eps = $this->nt->trueObliquityOfEcliptic($jd, $deltaT);
        $x = $this->termX($gLat, $elev);
        $y = $this->termY($gLat, $elev);
        $n = $this->termN($jd, $deltaT, $gLon, $gLat, $elev);

        $btaP = $this->mf->deg(
            atan(
                fdiv(
                    cos($this->mf->rad($lmbdP)) *
                        (sin($this->mf->rad($beta)) -
                                sin($this->mf->rad($phi)) *
                                        ($y * cos($this->mf->rad($eps)) -
                                                $x * sin($this->mf->rad($eps)) * sin($this->mf->rad($theta)))),
                    $n,
                ),
            ),
        );
        return $btaP;
    }

    public function sunTopocentricRightAscension(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $alpha = $this->sunGeocentricRightAscension($jd, $deltaT);
        $dAlpha = $this->parallaxInTheSunRightAscension(
            $jd,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
        );
        $alphP = $alpha + $dAlpha;
        return $alphP;
    }

    public function sunTopocentricDeclination(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $dec = $this->sunGeocentricDeclination($jd, $deltaT);
        $y = $this->termY($gLat, $elev);
        $x = $this->termX($gLat, $elev);
        $phi = $this->sunEquatorialHorizontalParallax($jd, $deltaT);
        $dAlph = $this->parallaxInTheSunRightAscension($jd, $deltaT, $gLon, $gLat, $elev);
        $ha = $this->sunGeocentricLocalHourAngle($jd, $deltaT, $gLon);

        $dltP = $this->mf->deg(
            atan2(
                (sin($this->mf->rad($dec)) - $y * sin($this->mf->rad($phi))) *
                        cos($this->mf->rad($dAlph)),
                cos($this->mf->rad($dec)) -
                        $x * sin($this->mf->rad($phi)) * cos($this->mf->rad($ha)),
            ),
        );

        return $dltP;
    }

    public function sunTopocentricGreenwichHourAngle(
        float $jd,
        float $deltaT,
        float $gLon,
        float $gLat,
        float $elev
    ): float {
        $gast = $this->greenwichApparentSiderialTime($jd, $deltaT);
        $alpha = $this->sunTopocentricRightAscension($jd, $deltaT, $gLon, $gLat, $elev);
        $gha = $this->mf->mod($gast - $alpha, 360.0);
        return $gha;
    }

    public function sunTopocentricLocalHourAngel(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $lha = $this->sunGeocentricLocalHourAngle($jd, $deltaT, $gLon);
        $dAlph = $this->parallaxInTheSunRightAscension($jd, $deltaT, $gLon, $gLat, $elev);
        $lhaP = $lha - $dAlph;
        return $lhaP;
    }

    public function sunTopocentricAzimuth(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $lhaP = $this->sunTopocentricLocalHourAngel($jd, $deltaT, $gLon, $gLat, $elev);
        $dltP = $this->sunTopocentricDeclination($jd, $deltaT, $gLon, $gLat, $elev);

        $azmP = $this->mf->mod(
            $this->mf->deg(
                atan2(
                    sin($this->mf->rad($lhaP)),
                    cos($this->mf->rad($lhaP)) * sin($this->mf->rad($gLat)) -
                                    tan($this->mf->rad($dltP)) * cos($this->mf->rad($gLat)),
                ),
            ) +
                    180,
            360,
        );

        return $azmP;
    }

    public function sunTopocentricAltitude(
        float $jd,
        float $deltaT,
        float $gLon,
        float $gLat,
        float $elev,
        float $pres,
        float $temp,
        string $opt
    ): float {
        $dec = $this->sunTopocentricDeclination($jd, $deltaT, $gLon, $gLat, $elev);
        $lha = $this->sunTopocentricLocalHourAngel($jd, $deltaT, $gLon, $gLat, $elev);
        $dip = 1.75 / 60 * sqrt($elev);
        $sdm = $this->sunTopocentricSemidiameter($jd, $deltaT, $gLon, $gLat, $elev);

        //let h = this.sunGeocentricAltitude(jd, deltaT, gLon, gLat);

        //Airless Altitude
        $htc = $this->mf->deg(
            asin(
                sin($this->mf->rad($gLat)) * sin($this->mf->rad($dec)) +
                        cos($this->mf->rad($gLat)) *
                                cos($this->mf->rad($dec)) *
                                cos($this->mf->rad($lha)),
            ),
        ); //center

        $htu = $htc + $sdm; //upper
        $htl = $htc - $sdm; //Lower

        //Refraksi Upper,Center dan Lower
        $rhtu = $this->atmosphericRefractionFromAirlessAltitude($htu, $pres, $temp);
        $rhtc = $this->atmosphericRefractionFromAirlessAltitude($htc, $pres, $temp);
        $rhtl = $this->atmosphericRefractionFromAirlessAltitude($htl, $pres, $temp);

        //Apparent Altitude
        $htau = $htu + $rhtu;
        $htac = $htc + $rhtc;
        $htal = $htl + $rhtl;

        //observered Altitude

        $htou = $htau + $dip;
        $htoc = $htac + $dip;
        $htol = $htal + $dip;

        switch ($opt) {
            case "htu":
                return $htu;
            case "htc":
                return $htc;
            case "htl":
                return $htl;

            case "htau":
                return $htau;
            case "htac":
                return $htac;
            case "htal":
                return $htal;

            case "htou":
                return $htou;
            case "htoc":
                return $htoc;
            case "htol":
                return $htol;
            default:
                return $htc;
        }
    }

    public function sunTopocentricSemidiameter(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $lmbdP = $this->sunTopocentricLongitude($jd, $deltaT, $gLon, $gLat, $elev);
        $betaP = $this->sunTopocentricLatitude($jd, $deltaT, $gLon, $gLat, $elev);
        $s = $this->sunGeocentricSemidiameter($jd, $deltaT);
        $n = $this->termN($jd, $deltaT, $gLon, $gLat, $elev);

        $sP = $this->mf->deg(
            asin(
                fdiv(
                    cos($this->mf->rad($lmbdP)) *
                        cos($this->mf->rad($betaP)) *
                        sin($this->mf->rad($s)),
                    $n,
                ),
            ),
        );

        return $sP;
    }

    public function equationOfTime(float $jd, float $deltaT): float
    {
        $jde = $jd + $deltaT / 86400;
        $t = $this->julianDay->jc($jde);
        $tau = $this->julianDay->jm($t);

        $alpha = $this->sunGeocentricRightAscension($jd, $deltaT);
        $dPsi = $this->nt->nutationInLongitude($jd, $deltaT);
        $epsln = $this->nt->trueObliquityOfEcliptic($jd, $deltaT);

        $lo = $this->mf->mod(
            280.4664567 +
                    360007.6982779 * $tau +
                    0.03032028 * pow($tau, 2.0) +
                    pow($tau, 3.0) / 49931 -
                    pow($tau, 4.0) / 15300 -
                    pow($tau, 5.0) / 2000000,
            360,
        );

        $e = $lo - 0.0057183 - $alpha + $dPsi * cos($this->mf->rad($epsln));

        if ((abs($e) * 4) < 20) {
            $e = $e / 15;
        } elseif ((abs($e) * 4 >= 20) && ($e > 0)) {
            $e = $e / 15 - 24;
        } elseif ((abs($e) * 4 >= 20) && ($e < 0)) {
            $e = $e / 15 + 24;
        } else {
            $e = $e / 15;
        }

        return $e;
    }

    public function jdGhurubSyams(float $jdNM, float $gLat, float $gLon, float $gAlt, float $tmZn): float
    {
        $jdGS = 0.0;
        $jSunSet = 17.0;

        // ✅ FIX: Konversi jdNM ke local calendar day
        $cjdn = floor($jdNM + 0.5 + $tmZn / 24.0);

        for ($itr = 1; $itr <= 2; $itr++) {
            // jdGS tetap dalam UT: LCT - tmZn
            $jdGS = $cjdn - 0.5 + ($jSunSet - $tmZn) / 24.0;
            $jdEGS = $jdGS + $this->dt->deltaT($jdGS) / 86400.0;

            $dltS = $this->sunGeocentricDeclination($jdEGS, 0);
            $sdS = $this->sunGeocentricSemidiameter($jdEGS, 0);
            $eot = $this->equationOfTime($jdEGS, 0);

            $rfS = 34.16 / 60.0;
            $dip = 2.1 * sqrt($gAlt) / 60.0;
            $altTS = -($sdS + $rfS + $dip - 0.0024);

            $coshaS =
                    fdiv(
                        sin($this->mf->rad($altTS)) -
                            sin($this->mf->rad($gLat)) * sin($this->mf->rad($dltS)),
                        cos($this->mf->rad($gLat)) * cos($this->mf->rad($dltS)),
                    );

            if (abs($coshaS) < 1) {
                $haS = $this->mf->deg(acos($coshaS));
                $kwd = $gLon / 15.0 - $tmZn;
                $jSunSet = $haS / 15.0 + 12.0 - $eot - $kwd;
                $jdGS = $cjdn - 0.5 + ($jSunSet - $tmZn) / 24.0;
            } else {
                $jdGS = 0.0;
            }
        }

        return $jdGS;
    }

    public function jdGhurubSyams2(float $jdNM, float $gLat, float $gLon, float $gAlt, float $tmZn): float
    {
        $jdGS = 0.0;
        $jSunSet = 17.0;

        // ✅ FIX: Konversi jdNM ke local calendar day
        $cjdn = floor($jdNM + 0.5 + 0.0 / 24.0);

        for ($itr = 1; $itr <= 2; $itr++) {
            // jdGS tetap dalam UT: LCT - tmZn
            $jdGS = $cjdn - 0.5 + ($jSunSet - $tmZn) / 24.0;
            $jdEGS = $jdGS + $this->dt->deltaT($jdGS) / 86400.0;

            $dltS = $this->sunGeocentricDeclination($jdEGS, 0);
            $sdS = $this->sunGeocentricSemidiameter($jdEGS, 0);
            $eot = $this->equationOfTime($jdEGS, 0);

            $rfS = 34.16 / 60.0;
            $dip = 2.1 * sqrt($gAlt) / 60.0;
            $altTS = -($sdS + $rfS + $dip - 0.0024);

            $coshaS =
                    fdiv(
                        sin($this->mf->rad($altTS)) -
                            sin($this->mf->rad($gLat)) * sin($this->mf->rad($dltS)),
                        cos($this->mf->rad($gLat)) * cos($this->mf->rad($dltS)),
                    );

            if (abs($coshaS) < 1) {
                $haS = $this->mf->deg(acos($coshaS));
                $kwd = $gLon / 15.0 - $tmZn;
                $jSunSet = $haS / 15.0 + 12.0 - $eot - $kwd;
                $jdGS = $cjdn - 0.5 + ($jSunSet - $tmZn) / 24.0;
            } else {
                $jdGS = 0.0;
            }
        }

        return $jdGS;
    }
}
