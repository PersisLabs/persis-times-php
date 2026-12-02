<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Service;

use PersisLabs\PersisTimes\Core\Astronomy\DynamicalTime;
use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Astronomy\MoonFunction;
use PersisLabs\PersisTimes\Core\Astronomy\SunFunction;
use PersisLabs\PersisTimes\Core\Astronomy\TimeScale;
use PersisLabs\PersisTimes\Core\Dart;
use PersisLabs\PersisTimes\Core\Math\MathFunction;
use PersisLabs\PersisTimes\Model\HelperEclipse\EclipseEphemerisBody;
use PersisLabs\PersisTimes\Model\LunarEclipse\LunarBesselianResult;
use PersisLabs\PersisTimes\Model\LunarEclipse\LunarEclipseGlobalResult;
use PersisLabs\PersisTimes\Model\LunarEclipse\LunarEclipseGlobalSummary;
use PersisLabs\PersisTimes\Model\LunarEclipse\LunarEclipseLocalResult;
use PersisLabs\PersisTimes\Model\LunarEclipse\LunarEclipseLocalSummary;

/**
 * Port `LunarEclipseService` (persis_times/lib/src/service/lunar_eclipse_service.dart). Hisab gerhana Bulan dengan
 * elemen Besselian.
 */
final class LunarEclipseService
{
    public readonly JulianDay $julDay;
    public readonly DynamicalTime $dyTme;

    public readonly SunFunction $sn;
    public readonly MathFunction $mf;
    public readonly MoonFunction $mo;

    public function __construct()
    {
        $this->julDay = new JulianDay();
        $this->dyTme = new DynamicalTime();
        $this->sn = new SunFunction();
        $this->mf = new MathFunction();
        $this->mo = new MoonFunction();
    }

    /** Elemen Besselian gerhana Bulan untuk bulan Hijriah `blnH`/`thnH`; `null` bila tidak ada gerhana. */
    public function lBesselian(int $blnH, int $thnH): ?LunarBesselianResult
    {
        $mf = $this->mf;
        $sn = $this->sn;
        $mo = $this->mo;

        $jdEclipse1 = $mo->jdeEclipseModified($blnH, $thnH, 2);
        if ($jdEclipse1 <= 0) {
            return null;
        }

        $jdEclipse2 = $mf->floor($jdEclipse1) + Dart::round(($jdEclipse1 - $mf->floor($jdEclipse1)) * 24) / 24.0;

        $t0 = $mf->mod(Dart::round((($jdEclipse2 + 0.5) - $mf->floor($jdEclipse2 + 0.5)) * 24), 24.0);

        $dT = $this->dyTme->deltaT($jdEclipse2);

        // Titik tabel: M2, M1, 00, P1, P2 (jdEclipse2 - 2/24 ... jdEclipse2 + 2/24).
        $jds = [
            $jdEclipse2 - 2 / 24,
            $jdEclipse2 - 1 / 24,
            $jdEclipse2,
            $jdEclipse2 + 1 / 24,
            $jdEclipse2 + 2 / 24,
        ];

        // ---------------- Data Matahari ----------------
        $aRs = array_map(fn (float $j) => $sn->sunGeocentricRightAscension($j, 0), $jds);
        $ds = array_map(fn (float $j) => $sn->sunGeocentricDeclination($j, 0), $jds);
        $ss = array_map(fn (float $j) => $sn->sunGeocentricSemidiameter($j, 0), $jds);
        $hps = array_map(fn (float $j) => $sn->sunEquatorialHorizontalParallax($j, 0), $jds);

        // ---------------- Data Bulan ----------------
        $aRm = array_map(fn (float $j) => $mo->moonGeocentricRightAscension($j, 0), $jds);
        $dm = array_map(fn (float $j) => $mo->moonGeocentricDeclination($j, 0), $jds);
        $sm = array_map(fn (float $j) => $mo->moonGeocentricSemidiameter($j, 0), $jds);
        $mu = array_map(fn (float $j) => $mo->moonGeocentricGreenwichHourAngle($j, 0), $jds);
        $hpm = array_map(fn (float $j) => $mo->moonEquatorialHorizontalParallax($j, 0), $jds);

        // -----Transformasi Equatorial ke Rektangular/Kartesius 3d: (x,y,z)-----
        $a = array_map(fn (float $v) => $mf->mod($v + 180, 360), $aRs);

        $d = array_map(fn (float $v) => -$v, $ds);

        $e = [];
        $f1 = [];
        $f2 = [];
        $x = [];
        $y = [];
        for ($k = 0; $k < 5; $k++) {
            $e[$k] = 0.25 * ($aRm[$k] - $a[$k]) * sin($mf->rad(2 * $d[$k])) * sin($mf->rad($aRm[$k] - $a[$k]));
            $f1[$k] = 1.01 * $hpm[$k] + $hps[$k] + $ss[$k];
            $f2[$k] = 1.01 * $hpm[$k] + $hps[$k] - $ss[$k];
            $x[$k] = ($aRm[$k] - $a[$k]) * cos($mf->rad($dm[$k]));
            $y[$k] = $dm[$k] - $d[$k] + $e[$k];
        }

        $i5 = fn (array $v): array => [
            $mf->interp5($v[0], $v[1], $v[2], $v[3], $v[4], 0),
            $mf->interp5($v[0], $v[1], $v[2], $v[3], $v[4], 1),
            $mf->interp5($v[0], $v[1], $v[2], $v[3], $v[4], 2),
            $mf->interp5($v[0], $v[1], $v[2], $v[3], $v[4], 3),
            $mf->interp5($v[0], $v[1], $v[2], $v[3], $v[4], 4),
        ];

        return new LunarBesselianResult(
            jde: $jdEclipse2,
            deltaT: $dT,
            t0: $t0,
            x: $i5($x),
            y: $i5($y),
            d: $i5($d),
            f1: $i5($f1),
            f2: $i5($f2),
            hp: $i5($hpm),
            dm: $i5($dm),
            sm: $i5($sm),
            mu: $i5($mu),
        );
    }

    /**
     * Gerhana Bulan untuk lokasi pengamat (kontak, azimut & altitude Bulan toposentrik).
     * CATATAN: `tmZn` tidak dipakai di Dart, dan `ada` selalu `true` walaupun Bulan di bawah ufuk.
     */
    public function lunarEclipseLocal(
        int $blnH,
        int $thnH,
        float $gLon,
        float $gLat,
        float $elev,
        float $pres,
        float $temp,
        float $tmZn,
    ): ?LunarEclipseLocalResult {
        $c = $this->contacts($blnH, $thnH);
        if ($c === null) {
            return null;
        }
        [
            'bessel' => $bessel, 'dt' => $dt, 'p1' => $p1, 'u1' => $u1, 'u2' => $u2, 'mx' => $mx,
            'u3' => $u3, 'u4' => $u4, 'p4' => $p4, 'durP' => $durP, 'durU' => $durU, 'durT' => $durT,
            'magPen' => $magPen, 'magUmb' => $magUmb, 'radPen' => $radPen, 'radUmb' => $radUmb,
            'hasUmbral' => $hasUmbral, 'hasTotal' => $hasTotal,
        ] = $c;

        $jenis = $hasTotal
            ? 'GERHANA BULAN TOTAL'
            : ($hasUmbral
                ? 'GERHANA BULAN SEBAGIAN'
                : 'GERHANA BULAN PENUMBRAL');

        // Dart membuat instance lokal baru (menutupi field kelas).
        $mo = new MoonFunction();
        $sn = new SunFunction();

        // =====================================
        // AZIMUTH & ALTITUDE (pakai pres & temp)
        // =====================================

        $alt = fn (?float $jd): ?float => $jd === null
            ? null
            : $mo->moonTopocentricAltitude($jd, $dt, $gLon, $gLat, $elev, $pres, $temp, 'htoc');

        $az = fn (?float $jd): ?float => $jd === null
            ? null
            : $mo->moonTopocentricAzimuth($jd, $dt, $gLon, $gLat, $elev);

        $azmP1 = $az($p1);
        $azmU1 = $az($u1);
        $azmU2 = $az($u2);
        $azmMax = $az($mx);
        $azmU3 = $az($u3);
        $azmU4 = $az($u4);
        $azmP4 = $az($p4);

        $altP1 = $alt($p1);
        $altU1 = $alt($u1);
        $altU2 = $alt($u2);
        $altMax = $alt($mx);
        $altU3 = $alt($u3);
        $altU4 = $alt($u4);
        $altP4 = $alt($p4);

        // =====================================
        // DATA EPHEMERIS SAAT PUNCAK
        // =====================================

        [$sunData, $moonData] = $this->ephemerisAtMax($mx, $sn, $mo);

        return new LunarEclipseLocalResult(
            isValid: true,
            ada: true,
            jenis: $jenis,
            p1: $p1,
            u1: $u1,
            u2: $u2,
            mx: $mx,
            u3: $u3,
            u4: $u4,
            p4: $p4,
            azmP1: $azmP1,
            azmU1: $azmU1,
            azmU2: $azmU2,
            azmMx: $azmMax,
            azmU3: $azmU3,
            azmU4: $azmU4,
            azmP4: $azmP4,
            altP1: $altP1,
            altU1: $altU1,
            altU2: $altU2,
            altMx: $altMax,
            altU3: $altU3,
            altU4: $altU4,
            altP4: $altP4,
            durasiPenumbral: $durP,
            durasiUmbral: $durU,
            durasiTotal: $durT,
            magnitudePenumbral: $magPen,
            magnitudeUmbral: $magUmb,
            radiusPenumbral: $radPen,
            radiusUmbral: $radUmb,
            deltaT: $dt,
            besselian: $bessel,
            sun: $sunData,
            moon: $moonData,
        );
    }

    /** Gerhana Bulan global (geosentrik) untuk bulan Hijriah `blnH`/`thnH`; `null` bila tidak ada gerhana. */
    public function lunarEclipseGlobal(int $blnH, int $thnH): ?LunarEclipseGlobalResult
    {
        $c = $this->contacts($blnH, $thnH);
        if ($c === null) {
            return null;
        }
        [
            'bessel' => $bessel, 'p1' => $p1, 'u1' => $u1, 'u2' => $u2, 'mx' => $mx,
            'u3' => $u3, 'u4' => $u4, 'p4' => $p4, 'durP' => $durP, 'durU' => $durU, 'durT' => $durT,
            'magPen' => $magPen, 'magUmb' => $magUmb, 'radPen' => $radPen, 'radUmb' => $radUmb,
            'hasUmbral' => $hasUmbral, 'hasTotal' => $hasTotal,
        ] = $c;

        if ($hasTotal) {
            $jenis = 'GERHANA BULAN TOTAL';
        } elseif ($hasUmbral) {
            $jenis = 'GERHANA BULAN SEBAGIAN';
        } else {
            $jenis = 'GERHANA BULAN PENUMBRAL';
        }

        // =====================================
        // DATA EPHEMERIS SAAT PUNCAK
        // =====================================

        [$sunData, $moonData] = $this->ephemerisAtMax($mx, $this->sn, $this->mo);

        return new LunarEclipseGlobalResult(
            isValid: true,
            jenis: $jenis,
            p1: $p1,
            u1: $u1,
            u2: $u2,
            mx: $mx,
            u3: $u3,
            u4: $u4,
            p4: $p4,
            durasiPenumbral: $durP,
            durasiUmbral: $durU,
            durasiTotal: $durT,
            magnitudePenumbral: $magPen,
            magnitudeUmbral: $magUmb,
            radiusPenumbral: $radPen,
            radiusUmbral: $radUmb,
            besselian: $bessel,
            sun: $sunData,
            moon: $moonData,
        );
    }

    // HISAB GERHANA BULAN GLOBAL PER RENTANG TAHUN

    /**
     * Daftar gerhana Bulan global untuk tahun Hijriah `tahunAwalH`..`tahunAkhirH` (inklusif).
     *
     * @return list<LunarEclipseGlobalSummary>
     */
    public function lunarEclipseGlobalRangeHijri(int $tahunAwalH, int $tahunAkhirH): array
    {
        $hasil = [];

        for ($thn = $tahunAwalH; $thn <= $tahunAkhirH; $thn++) {
            for ($bln = 1; $bln <= 12; $bln++) {
                $eclipse = $this->lunarEclipseGlobal(blnH: $bln, thnH: $thn);

                if ($eclipse === null || $eclipse->isValid !== true) {
                    continue;
                }

                $hasil[] = new LunarEclipseGlobalSummary(
                    tahunHijri: $thn,
                    bulanHijri: $bln,
                    p1: $eclipse->p1,
                    u1: $eclipse->u1,
                    u2: $eclipse->u2,
                    mx: $eclipse->mx,
                    u3: $eclipse->u3,
                    u4: $eclipse->u4,
                    p4: $eclipse->p4,
                    durasiUmbral: $eclipse->durasiUmbral,
                    durasiPenumbral: $eclipse->durasiPenumbral,
                    durasiTotal: $eclipse->durasiTotal,
                    besselian: $eclipse->besselian,
                    sun: $eclipse->sun,
                    moon: $eclipse->moon,
                    jenis: $eclipse->jenis,
                );
            }
        }

        return $hasil;
    }

    // GERHANA BULAN LOKAL PER RENTANG TAHUN

    /**
     * Daftar gerhana Bulan lokal untuk tahun Hijriah `tahunAwalH`..`tahunAkhirH` (inklusif).
     * Kontak dikonversi sesuai `timeScale`; azimut/altitude tidak ikut dikonversi.
     *
     * @return list<LunarEclipseLocalSummary>
     */
    public function lunarEclipseLocalRangeHijri(
        int $tahunAwalH,
        int $tahunAkhirH,
        float $gLon,
        float $gLat,
        float $elev,
        float $pres,
        float $temp,
        float $tmZn,
        TimeScale $timeScale,
    ): array {
        $hasil = [];

        for ($thn = $tahunAwalH; $thn <= $tahunAkhirH; $thn++) {
            for ($bln = 1; $bln <= 12; $bln++) {
                $eclipse = $this->lunarEclipseLocal(
                    blnH: $bln,
                    thnH: $thn,
                    gLon: $gLon,
                    gLat: $gLat,
                    elev: $elev,
                    pres: $pres,
                    temp: $temp,
                    tmZn: $tmZn,
                );

                if ($eclipse === null || $eclipse->ada !== true) {
                    continue;
                }

                // ============================
                // Tentukan JD sesuai TimeScale
                // ============================
                // CATATAN: nilai kontak dari lunarEclipseLocal sudah dikurangi ΔT (UT), tetapi Dart
                // menganggapnya TD sehingga jdUT mengurangi ΔT sekali lagi. Dipertahankan demi paritas.
                $convert = fn (?float $jd): ?float => $jd === null
                    ? null
                    : match ($timeScale) {
                        TimeScale::jdTD => $jd, // sudah TD
                        TimeScale::jdUT => $jd - ($eclipse->deltaT ?? 0) / 86400.0,
                    };

                $hasil[] = new LunarEclipseLocalSummary(
                    tahunHijri: $thn,
                    bulanHijri: $bln,
                    // Kontak (JD) - sudah dikonversi TimeScale
                    p1: $convert($eclipse->p1),
                    u1: $convert($eclipse->u1),
                    u2: $convert($eclipse->u2),
                    mx: $convert($eclipse->mx),
                    u3: $convert($eclipse->u3),
                    u4: $convert($eclipse->u4),
                    p4: $convert($eclipse->p4),
                    // Altitude (nilai sebenarnya, TIDAK ikut TimeScale)
                    altP1: $eclipse->altP1,
                    altU1: $eclipse->altU1,
                    altU2: $eclipse->altU2,
                    altMx: $eclipse->altMx,
                    altU3: $eclipse->altU3,
                    altU4: $eclipse->altU4,
                    altP4: $eclipse->altP4,
                    // Azimuth (nilai sebenarnya, TIDAK ikut TimeScale)
                    azmP1: $eclipse->azmP1,
                    azmU1: $eclipse->azmU1,
                    azmU2: $eclipse->azmU2,
                    azmMx: $eclipse->azmMx,
                    azmU3: $eclipse->azmU3,
                    azmU4: $eclipse->azmU4,
                    azmP4: $eclipse->azmP4,
                    // Durasi
                    durasiUmbral: $eclipse->durasiUmbral,
                    durasiPenumbral: $eclipse->durasiPenumbral,
                    durasiTotal: $eclipse->durasiTotal,
                    // Magnitudo
                    magnitudeUmbral: $eclipse->magnitudeUmbral,
                    magnitudePenumbral: $eclipse->magnitudePenumbral,
                    // Radius
                    radiusUmbral: $eclipse->radiusUmbral,
                    radiusPenumbral: $eclipse->radiusPenumbral,
                    // Delta T
                    deltaT: $eclipse->deltaT,
                    // Elemen Besselian
                    besselian: $eclipse->besselian,
                    // Ephemeris saat puncak
                    sunData: $eclipse->sun,
                    moonData: $eclipse->moon,
                    // Jenis gerhana
                    jenis: $eclipse->jenis,
                );
            }
        }

        return $hasil;
    }

    /**
     * Iterasi tengah gerhana, kontak, durasi, magnitudo & radius: bagian yang identik (baris per baris) di Dart
     * `lunarEclipseLocal` & `lunarEclipseGlobal`. `null` bila tidak ada gerhana.
     *
     * @return array<string, mixed>|null
     */
    private function contacts(int $blnH, int $thnH): ?array
    {
        $mf = $this->mf;
        $bessel = $this->lBesselian($blnH, $thnH);
        if ($bessel === null || !$bessel->isValid()) {
            return null;
        }

        $dt = $bessel->deltaT;
        $jdE2 = $bessel->jde;
        $t0 = $bessel->t0;

        $x = $bessel->x;
        $y = $bessel->y;
        $f1c = $bessel->f1;
        $f2c = $bessel->f2;
        $smc = $bessel->sm;

        $t = 0.0;
        $tx = 0.0;

        $xVal = null;
        $yVal = null;
        $xDer = null;
        $yDer = null;
        $f1 = null;
        $f2 = null;
        $sm = null;

        // =====================================
        // ITERASI TENGAH GERHANA
        // =====================================

        for ($i = 0; $i < 3; $i++) {
            $t += $tx;

            $t2 = $t * $t;
            $t3 = $t2 * $t;
            $t4 = $t2 * $t2;

            $xVal = $x[0] + $x[1] * $t + $x[2] * $t2 + $x[3] * $t3 + $x[4] * $t4;
            $yVal = $y[0] + $y[1] * $t + $y[2] * $t2 + $y[3] * $t3 + $y[4] * $t4;

            $xDer = $x[1] + 2 * $x[2] * $t + 3 * $x[3] * $t2 + 4 * $x[4] * $t3;
            $yDer = $y[1] + 2 * $y[2] * $t + 3 * $y[3] * $t2 + 4 * $y[4] * $t3;

            $f1 = $f1c[0] + $f1c[1] * $t + $f1c[2] * $t2 + $f1c[3] * $t3 + $f1c[4] * $t4;
            $f2 = $f2c[0] + $f2c[1] * $t + $f2c[2] * $t2 + $f2c[3] * $t3 + $f2c[4] * $t4;
            $sm = $smc[0] + $smc[1] * $t + $smc[2] * $t2 + $smc[3] * $t3 + $smc[4] * $t4;

            $n2 = $xDer * $xDer + $yDer * $yDer;
            if ($n2 == 0.0) {
                return null;
            }

            $tx = fdiv(-($xVal * $xDer + $yVal * $yDer), $n2);
        }

        if (
            $xVal === null || $yVal === null || $xDer === null || $yDer === null || $f1 === null || $f2 === null
            || $sm === null
        ) {
            return null;
        }

        $n = sqrt($xDer * $xDer + $yDer * $yDer);
        if ($n == 0.0) {
            return null;
        }

        $d = sqrt($xVal * $xVal + $yVal * $yVal);

        $l1 = $f1 + $sm;
        $l2 = $f2 + $sm;
        $l3 = $f2 - $sm;

        $testP = $l1 * $l1 - $d * $d;
        if ($testP <= 0) {
            return null;
        }

        $testU = $l2 * $l2 - $d * $d;
        $testT = $l3 * $l3 - $d * $d;

        $hasUmbral = $testU > 0;
        $hasTotal = $testT > 0;

        $tm1 = $testP > 0 ? sqrt($testP) / $n : null;
        $tm2 = $hasUmbral ? sqrt($testU) / $n : null;
        $tm3 = $hasTotal ? sqrt($testT) / $n : null;

        // =====================================
        // KONVERSI JD
        // =====================================

        $jdBase = $mf->floor($jdE2 + 0.5) - 0.5;
        $mx = $jdBase + ($t0 + $t) / 24 - $dt / 86400;

        $p1 = null;
        $p4 = null;
        $u1 = null;
        $u2 = null;
        $u3 = null;
        $u4 = null;

        if ($tm1 !== null) {
            $p1 = $jdBase + ($t0 + $t - $tm1) / 24 - $dt / 86400;
            $p4 = $jdBase + ($t0 + $t + $tm1) / 24 - $dt / 86400;
        }

        if ($tm2 !== null) {
            $u1 = $jdBase + ($t0 + $t - $tm2) / 24 - $dt / 86400;
            $u4 = $jdBase + ($t0 + $t + $tm2) / 24 - $dt / 86400;
        }

        if ($tm3 !== null) {
            $u2 = $jdBase + ($t0 + $t - $tm3) / 24 - $dt / 86400;
            $u3 = $jdBase + ($t0 + $t + $tm3) / 24 - $dt / 86400;
        }

        // =====================================
        // DURASI
        // =====================================

        $durP = $tm1 !== null ? 2 * $tm1 : null;
        $durU = $tm2 !== null ? 2 * $tm2 : null;
        $durT = $tm3 !== null ? 2 * $tm3 : null;

        // =====================================
        // MAGNITUDE
        // =====================================

        $magPen = fdiv($l1 - $d, 2 * $sm);
        $magUmb = $hasUmbral ? fdiv($l2 - $d, 2 * $sm) : null;

        $radPen = $l1 - $sm;
        $radUmb = $hasUmbral ? $l2 - $sm : null;

        return [
            'bessel' => $bessel,
            'dt' => $dt,
            'p1' => $p1,
            'u1' => $u1,
            'u2' => $u2,
            'mx' => $mx,
            'u3' => $u3,
            'u4' => $u4,
            'p4' => $p4,
            'durP' => $durP,
            'durU' => $durU,
            'durT' => $durT,
            'magPen' => $magPen,
            'magUmb' => $magUmb,
            'radPen' => $radPen,
            'radUmb' => $radUmb,
            'hasUmbral' => $hasUmbral,
            'hasTotal' => $hasTotal,
        ];
    }

    /**
     * Bagian "DATA EPHEMERIS SAAT PUNCAK" yang identik di Dart `lunarEclipseLocal` & `lunarEclipseGlobal`.
     *
     * @return array{0: ?EclipseEphemerisBody, 1: ?EclipseEphemerisBody} [sunData, moonData]
     */
    private function ephemerisAtMax(float $mx, SunFunction $sn, MoonFunction $mo): array
    {
        $safe = static function (?float $v): ?float {
            if ($v === null) {
                return null;
            }
            if (is_nan($v) || !is_finite($v)) {
                return null;
            }
            return $v;
        };

        $sunData = null;
        $moonData = null;

        if (is_finite($mx)) {
            $raS = $safe($sn->sunGeocentricRightAscension($mx, 0));
            $dcS = $safe($sn->sunGeocentricDeclination($mx, 0));
            $sdS = $safe($sn->sunGeocentricSemidiameter($mx, 0));
            $hpS = $safe($sn->sunEquatorialHorizontalParallax($mx, 0));

            $raM = $safe($mo->moonGeocentricRightAscension($mx, 0));
            $dcM = $safe($mo->moonGeocentricDeclination($mx, 0));
            $sdM = $safe($mo->moonGeocentricSemidiameter($mx, 0));
            $hpM = $safe($mo->moonEquatorialHorizontalParallax($mx, 0));

            $sunData = new EclipseEphemerisBody(
                ra: $raS !== null ? $raS / 15.0 : null, // konversi ke jam
                dec: $dcS,
                sd: $sdS,
                hp: $hpS,
            );

            $moonData = new EclipseEphemerisBody(
                ra: $raM !== null ? $raM / 15.0 : null, // konversi ke jam
                dec: $dcM,
                sd: $sdM,
                hp: $hpM,
            );
        }

        return [$sunData, $moonData];
    }
}
