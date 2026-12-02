<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Core\Astronomy;

use PersisLabs\PersisTimes\Core\Math\MathFunction;

/**
 * Port `SunCalculator` (persis_times/lib/src/core/astronomy/sun_function_meeus.dart) — posisi Matahari VSOP87
 * tereduksi (Meeus bab 25 & 32).
 */
class SunCalculator
{
    /** Suku VSOP87 tereduksi (Meeus Lampiran III), urutan = TS/Dart. Baris: [A, B, C] → A · cos(B + C·τ). */
    private const L0 = [
        [175347046, 0, 0],
        [3341656, 4.6692568, 6283.07585],
        [34894, 4.6261, 12566.1517],
        [3497, 2.7441, 5753.3849],
        [3418, 2.8289, 3.5231],
        [3136, 3.6277, 77713.7715],
        [2676, 4.4181, 7860.4194],
        [2343, 6.1352, 3930.2097],
        [1324, 0.7425, 11506.7698],
        [1273, 2.0371, 529.691],
        [1199, 1.1096, 1577.3435],
        [990, 5.233, 5884.927],
        [902, 2.045, 26.298],
        [857, 3.508, 398.149],
        [780, 1.179, 5223.694],
        [753, 2.533, 5507.553],
        [505, 4.583, 18849.228],
        [492, 4.205, 775.523],
        [357, 2.92, 0.067],
        [317, 5.849, 11790.629],
        [284, 1.899, 796.298],
        [271, 0.315, 10977.079],
        [243, 0.345, 5486.778],
        [206, 4.806, 2544.314],
        [205, 1.869, 5573.143],
        [202, 2.458, 6069.777],
        [156, 0.833, 213.299],
        [132, 3.411, 2942.463],
        [126, 1.083, 20.775],
        [115, 0.645, 0.98],
        [103, 0.636, 4694.003],
        [102, 0.976, 15720.839],
        [102, 4.267, 7.114],
        [99, 6.21, 2146.17],
        [98, 0.68, 155.42],
        [86, 5.98, 161000.69],
        [85, 1.3, 6275.96],
        [85, 3.67, 71430.7],
        [80, 1.81, 17260.15],
        [79, 3.04, 12036.46],
        [75, 1.76, 5088.63],
        [74, 3.5, 3154.69],
        [74, 4.68, 801.82],
        [70, 0.83, 9437.76],
        [62, 3.98, 8827.39],
        [61, 1.82, 7084.9],
        [57, 2.78, 6286.6],
        [56, 4.39, 14143.5],
        [56, 3.47, 6279.55],
        [52, 0.19, 12139.55],
        [52, 1.33, 1748.02],
        [51, 0.28, 5856.48],
        [49, 0.49, 1194.45],
        [41, 5.37, 8429.24],
        [41, 2.4, 19651.05],
        [39, 6.17, 10447.39],
        [37, 6.04, 10213.29],
        [37, 2.57, 1059.38],
        [36, 1.71, 2352.87],
        [36, 1.78, 6812.77],
        [33, 0.59, 17789.85],
        [30, 0.44, 83996.85],
        [30, 2.74, 1349.87],
        [25, 3.16, 4690.48],
    ];
    private const L1 = [
        [628331966747.0, 0, 0],
        [206059, 2.678235, 6283.07585],
        [4303, 2.6351, 12566.1517],
        [425, 1.59, 3.523],
        [119, 5.796, 26.298],
        [109, 2.966, 1577.344],
        [93, 2.59, 18849.23],
        [72, 1.14, 529.69],
        [68, 1.87, 398.15],
        [67, 4.41, 5507.55],
        [59, 2.89, 5223.69],
        [56, 2.17, 155.42],
        [45, 0.4, 796.3],
        [36, 0.47, 775.52],
        [29, 2.65, 7.11],
        [21, 5.34, 0.98],
        [19, 1.85, 5486.78],
        [19, 4.97, 213.3],
        [17, 2.99, 6275.96],
        [16, 0.03, 2544.31],
        [16, 1.43, 2146.17],
        [15, 1.21, 10977.08],
        [12, 2.83, 1748.02],
        [12, 3.26, 5088.63],
        [12, 5.27, 1194.45],
        [12, 2.08, 4694.0],
        [11, 0.77, 553.57],
        [10, 1.3, 6286.6],
        [10, 4.24, 1349.87],
        [9, 2.7, 242.73],
        [9, 5.64, 951.72],
        [8, 5.3, 2352.87],
        [6, 2.65, 9437.76],
        [6, 4.67, 4690.48],
    ];
    private const L2 = [
        [52919, 0, 0],
        [8720, 1.0721, 6283.0758],
        [309, 0.867, 12566.152],
        [27, 0.05, 3.52],
        [16, 5.19, 26.3],
        [16, 3.68, 155.42],
        [10, 0.76, 18849.23],
        [9, 2.06, 77713.77],
        [7, 0.83, 775.52],
        [5, 4.66, 1577.34],
        [4, 1.03, 7.11],
        [4, 3.44, 5573.14],
        [3, 5.14, 796.3],
        [3, 6.05, 5507.55],
        [3, 1.19, 242.73],
        [3, 6.12, 529.69],
        [3, 0.31, 398.15],
        [3, 2.28, 553.57],
        [2, 4.38, 5223.69],
        [2, 3.75, 0.98],
    ];
    private const L3 = [
        [289, 5.844, 6283.076],
        [35, 0, 0],
        [17, 5.49, 12566.15],
        [3, 5.2, 155.42],
        [1, 4.72, 3.52],
        [1, 5.3, 18849.23],
        [1, 5.97, 242.73],
    ];
    private const L4 = [
        [114, 3.142, 0],
        [8, 4.13, 6283.08],
        [1, 3.84, 12566.15],
    ];
    private const L5 = [
        [1, 3.14, 0],
    ];
    private const B0 = [
        [280, 3.199, 84334.662],
        [102, 5.422, 5507.553],
        [80, 3.88, 5223.69],
        [44, 3.7, 2352.87],
        [32, 4.0, 1577.34],
    ];
    private const B1 = [
        [9, 3.9, 5507.55],
        [6, 1.73, 5223.69],
    ];
    private const R0 = [
        [100013989, 0, 0],
        [1670700, 3.0984635, 6283.07585],
        [13956, 3.05525, 12566.1517],
        [3084, 5.1985, 77713.7715],
        [1628, 1.1739, 5753.3849],
        [1576, 2.8469, 7860.4194],
        [925, 5.453, 11506.77],
        [542, 4.564, 3930.21],
        [472, 3.661, 5884.927],
        [346, 0.964, 5507.553],
        [329, 5.9, 5223.694],
        [307, 0.299, 5573.143],
        [243, 4.273, 11790.629],
        [212, 5.847, 1577.344],
        [186, 5.022, 10977.079],
        [175, 3.012, 18849.228],
        [110, 5.055, 5486.778],
        [98, 0.89, 6069.78],
        [86, 5.69, 15720.84],
        [86, 1.27, 161000.69],
        [65, 0.27, 17260.15],
        [63, 0.92, 529.69],
        [57, 2.01, 83996.85],
        [56, 5.24, 71430.7],
        [49, 3.25, 2544.31],
        [47, 2.58, 775.52],
        [45, 5.54, 9437.76],
        [43, 6.01, 6275.96],
        [39, 5.36, 4694.0],
        [38, 2.39, 8827.39],
        [37, 0.83, 19651.05],
        [37, 4.9, 12139.55],
        [36, 1.67, 12036.46],
        [35, 1.84, 2942.46],
        [33, 0.24, 7084.9],
        [32, 0.18, 5088.63],
        [32, 1.78, 398.15],
        [28, 1.21, 6286.6],
        [28, 1.9, 6279.55],
        [26, 4.59, 10447.39],
    ];
    private const R1 = [
        [103019, 1.10749, 6283.07585],
        [1721, 1.0644, 12566.1517],
        [702, 3.142, 0],
        [32, 1.02, 18849.23],
        [31, 2.84, 5507.55],
        [25, 1.32, 5223.69],
        [18, 1.42, 1577.34],
        [10, 5.91, 10977.08],
        [9, 1.42, 6275.96],
        [9, 0.27, 5486.78],
    ];
    private const R2 = [
        [4359, 5.7846, 6283.0758],
        [124, 5.579, 12566.152],
        [12, 3.14, 0],
        [9, 3.63, 77713.77],
        [6, 1.87, 5573.14],
        [3, 5.47, 18849.23],
    ];
    private const R3 = [
        [145, 4.273, 6283.076],
        [7, 3.92, 12566.15],
    ];
    private const R4 = [
        [4, 2.56, 6283.08],
    ];

    public readonly MathFunction $mf;
    public readonly NutationCalculator $nt;
    public readonly DynamicalTime $dt;
    public readonly JulianDay $julianDay;

    public function __construct()
    {
        $this->mf = new MathFunction();
        $this->nt = new NutationCalculator();
        $this->dt = new DynamicalTime();
        $this->julianDay = new JulianDay();
    }

    // ═══════════════════════════════════════════════════════════════
    // ── CACHE ─────────────────────────────────────────────────────
    // earthHeliocentricLongitude, earthHeliocentricLatitude, dan
    // earthRadiusVector hanya bergantung pada `jd` (TIDAK ada deltaT
    // di versi Meeus ini — tau = (jd - 2451545)/365250 langsung dari
    // jd). Method2 lain (sunGeocentricLongitude, Latitude,
    // RightAscension, Declination, GreenwichHourAngle, equationOfTime,
    // Distance, Semidiameter, Parallax, dst) semuanya memanggil 1 atau
    // lebih dari 3 method ini dengan `jd` yang sama dalam satu iterasi
    // -> cache berbasis `jd` sudah cukup.
    // ═══════════════════════════════════════════════════════════════
    private ?float $cacheJdL = null;
    private ?float $cacheL = null;

    private ?float $cacheJdB = null;
    private ?float $cacheB = null;

    private ?float $cacheJdR = null;
    private ?float $cacheR = null;

    // ==========================================================================
    // EarthHeliocentricLongitude — DENGAN CACHE
    // ==========================================================================
    public function earthHeliocentricLongitude(float $jd): float
    {
        // ✅ Cek cache dulu
        if ($this->cacheJdL === $jd && $this->cacheL !== null) {
            return $this->cacheL;
        }

        $tau = ($jd - 2451545.0) / 365250.0;

        // L0
        $l0 = 0.0;
        foreach (self::L0 as [$amp, $phase, $freq]) {
            $l0 += $amp * cos($phase + $freq * $tau);
        }

        // L1
        $l1 = 0.0;
        foreach (self::L1 as [$amp, $phase, $freq]) {
            $l1 += $amp * cos($phase + $freq * $tau);
        }

        // L2
        $l2 = 0.0;
        foreach (self::L2 as [$amp, $phase, $freq]) {
            $l2 += $amp * cos($phase + $freq * $tau);
        }

        // L3
        $l3 = 0.0;
        foreach (self::L3 as [$amp, $phase, $freq]) {
            $l3 += $amp * cos($phase + $freq * $tau);
        }

        // L4
        $l4 = 0.0;
        foreach (self::L4 as [$amp, $phase, $freq]) {
            $l4 += $amp * cos($phase + $freq * $tau);
        }

        // L5
        $l5 = 0.0;
        foreach (self::L5 as [$amp, $phase, $freq]) {
            $l5 += $amp * cos($phase + $freq * $tau);
        }

        $l =
                ($l0 +
                        $l1 * $tau +
                        $l2 * $tau ** 2 +
                        $l3 * $tau ** 3 +
                        $l4 * $tau ** 4 +
                        $l5 * $tau ** 5) /
                100000000.0;
        $l = $this->mf->deg($l);
        $l = $this->mf->mod($l, 360.0);

        // ✅ Simpan ke cache sebelum return
        $this->cacheJdL = $jd;
        $this->cacheL = $l;
        return $l;
    }

    // ==========================================================================
    // EarthHeliocentricLatitude — DENGAN CACHE
    // ==========================================================================
    public function earthHeliocentricLatitude(float $jd): float
    {
        // ✅ Cek cache dulu
        if ($this->cacheJdB === $jd && $this->cacheB !== null) {
            return $this->cacheB;
        }

        $tau = ($jd - 2451545.0) / 365250.0;

        // B0
        $b0 = 0.0;
        foreach (self::B0 as [$amp, $phase, $freq]) {
            $b0 += $amp * cos($phase + $freq * $tau);
        }

        // B1
        $b1 = 0.0;
        foreach (self::B1 as [$amp, $phase, $freq]) {
            $b1 += $amp * cos($phase + $freq * $tau);
        }

        $b = ($b0 + $b1 * $tau) / 100000000.0;
        $b = $this->mf->deg($b);

        // ✅ Simpan ke cache sebelum return
        $this->cacheJdB = $jd;
        $this->cacheB = $b;
        return $b;
    }

    // ==========================================================================
    // EarthRadiusVector — DENGAN CACHE
    // ==========================================================================
    public function earthRadiusVector(float $jd): float
    {
        // ✅ Cek cache dulu
        if ($this->cacheJdR === $jd && $this->cacheR !== null) {
            return $this->cacheR;
        }

        $tau = ($jd - 2451545.0) / 365250.0;

        // R0
        $r0 = 0.0;
        foreach (self::R0 as [$amp, $phase, $freq]) {
            $r0 += $amp * cos($phase + $freq * $tau);
        }

        // R1
        $r1 = 0.0;
        foreach (self::R1 as [$amp, $phase, $freq]) {
            $r1 += $amp * cos($phase + $freq * $tau);
        }

        // R2
        $r2 = 0.0;
        foreach (self::R2 as [$amp, $phase, $freq]) {
            $r2 += $amp * cos($phase + $freq * $tau);
        }

        // R3
        $r3 = 0.0;
        foreach (self::R3 as [$amp, $phase, $freq]) {
            $r3 += $amp * cos($phase + $freq * $tau);
        }

        // R4
        $r4 = 0.0;
        foreach (self::R4 as [$amp, $phase, $freq]) {
            $r4 += $amp * cos($phase + $freq * $tau);
        }

        $r =
                ($r0 +
                        $r1 * $tau +
                        $r2 * $tau ** 2 +
                        $r3 * $tau ** 3 +
                        $r4 * $tau ** 4) /
                100000000.0;

        // ✅ Simpan ke cache sebelum return
        $this->cacheJdR = $jd;
        $this->cacheR = $r;
        return $r;
    }

    // ==========================================================================
    // SunGeocentricLongitude
    // ==========================================================================
    // CATATAN: parameter `deltaT` di method Meeus ini tidak dipakai (tau/T langsung dari `jd`), sama seperti Dart.
    public function sunGeocentricLongitude(float $jd, float $deltaT, string $optional): float
    {
        $l = $this->earthHeliocentricLongitude($jd);
        $b = $this->earthHeliocentricLatitude($jd);
        $theta = $l + 180.0;
        $theta = $this->mf->mod($theta, 360.0);
        $beta = -$b;

        // To True (Geometric) Geocentric Longitude with FK5 System
        $t = ($jd - 2451545.0) / 36525.0;
        $lambdaPrime = $theta - 1.397 * $t - 0.00031 * $t ** 2;
        $deltaTheta =
                (-0.09033 +
                        0.03916 *
                                (cos($this->mf->rad($lambdaPrime)) + sin($this->mf->rad($lambdaPrime))) *
                                tan($this->mf->rad($beta))) /
                3600.0;
        $thetaFK5 = $theta + $deltaTheta;

        // To Apparent Geocentric Longitude
        $deltaPsi = $this->nt->nutationInLongitude($jd);
        $aberration = (-20.489 / $this->earthRadiusVector($jd)) / 3600.0;
        $lambda = $thetaFK5 + $deltaPsi + $aberration;
        $lambda = $this->mf->mod($lambda, 360.0);

        switch ($optional) {
            case 'True':
                return $thetaFK5;
            case 'Appa':
                return $lambda;
            default:
                return $lambda;
        }
    }

    // ==========================================================================
    // SunGeocentricLatitude
    // ==========================================================================
    public function sunGeocentricLatitude(float $jd, float $deltaT, string $optional): float
    {
        $l = $this->earthHeliocentricLongitude($jd);
        $b = $this->earthHeliocentricLatitude($jd);
        $theta = $l + 180.0;
        $theta = $this->mf->mod($theta, 360.0);
        $beta = -$b;

        // To True (Geometric) Geocentric Latitude with FK5 System
        $t = ($jd - 2451545.0) / 36525.0;
        $lambdaPrime = $theta - 1.397 * $t - 0.00031 * $t ** 2;
        $deltaBeta =
                (0.03916 * (cos($this->mf->rad($lambdaPrime)) - sin($this->mf->rad($lambdaPrime)))) /
                3600.0;
        $betaFK5 = $beta + $deltaBeta;

        switch ($optional) {
            case 'True':
                return $betaFK5;
            case 'Appa':
                return $betaFK5;
            default:
                return $betaFK5;
        }
    }

    // ==========================================================================
    // SunGeocentricDistance
    // ==========================================================================
    public function sunGeocentricDistance(float $jd, string $optResult = ''): float
    {
        $r = $this->earthRadiusVector($jd);

        $cleanOpt = strtoupper(str_replace(' ', '', $optResult));
        switch ($cleanOpt) {
            case 'AU':
                $result = $r;
                break;
            case 'KM':
                $result = $r * 149597870.7;
                break;
            case 'ER':
                $result = $r * 149597870.7 / 6371.0;
                break;
            default:
                $result = $r;
        }

        return $result;
    }

    public function sunGeocentricRightAscension(float $jd, float $deltaT): float
    {
        $lambda = $this->sunGeocentricLongitude($jd, $deltaT, 'Appa');
        $beta = $this->sunGeocentricLatitude($jd, $deltaT, 'Appa');
        $epsilon = $this->nt->obliquityOfEcliptic($jd);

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
        $lambda = $this->sunGeocentricLongitude($jd, $deltaT, 'Appa');
        $beta = $this->sunGeocentricLatitude($jd, $deltaT, 'Appa');
        $epsilon = $this->nt->obliquityOfEcliptic($jd);

        $deltaFK5 = $this->mf->deg(
            asin(
                sin($this->mf->rad($beta)) * cos($this->mf->rad($epsilon)) +
                        cos($this->mf->rad($beta)) * sin($this->mf->rad($epsilon)) * sin($this->mf->rad($lambda)),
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
                    0.000387933 * $t ** 2.0 -
                    ($t ** 3 / 38710000),
            360,
        );
        return $gmst;
    }

    public function greenwichApparentSiderialTime(float $jd, float $deltaT): float
    {
        $gmst = $this->greenwichMeanSiderialTime($jd);
        $dPsi = $this->nt->nutationInLongitude($jd);
        $eps = $this->nt->obliquityOfEcliptic($jd);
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
                        cos($this->mf->rad($gLat)) * cos($this->mf->rad($dec)) * cos($this->mf->rad($lha)),
            ),
        );
        return $alt;
    }

    public function sunGeocentricSemidiameter(float $jd, float $deltaT): float
    {
        $r = $this->earthRadiusVector($jd);
        $s0 = 15 + 59.63 / 60; // 15'59.63" dalam menit
        $s = ($s0 / $r) / 60; // hasil dalam derajat
        return $s;
    }

    public function sunEquatorialHorizontalParallax(float $jd, float $deltaT): float
    {
        $er = $this->earthRadiusVector($jd);
        $phi = 8.794 / ($er * 3600); // hasil dalam derajat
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
        $y = 0.99664719 * sin($u) + ($elev / 6378140) * sin($this->mf->rad($gLat));
        return $y;
    }

    public function termN(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $lambda = $this->sunGeocentricLongitude($jd, $deltaT, 'Appa');
        $beta = $this->sunGeocentricLatitude($jd, $deltaT, 'Appa');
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
                cos($this->mf->rad($dec)) - $x * sin($this->mf->rad($phi)) * cos($this->mf->rad($ha)),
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
        // CATATAN: Meeus (dan versi Bulan) memakai asin; Dart memakai sin di sini — dipertahankan.
        $P = $this->mf->deg(
            sin(sqrt($y * $y + $x * $x) * sin($this->mf->rad($phi)) * cos($this->mf->rad($h))),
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
            fdiv(1.02, tan($this->mf->rad($h + fdiv(10.3, $h + 5.11)))) *
                                $P /
                                1010 *
                                283,
            273 + $t,
        ) +
                        0.0019279204034639303) /
                60;
    }

    public function sunTopocentricLongitude(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $lambda = $this->sunGeocentricLongitude($jd, $deltaT, 'Appa');
        $beta = $this->sunGeocentricLatitude($jd, $deltaT, 'Appa');
        $phi = $this->sunEquatorialHorizontalParallax($jd, $deltaT);
        $theta = $this->localApparentSiderialTime($jd, $deltaT, $gLon);
        $eps = $this->nt->obliquityOfEcliptic($jd);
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
        $beta = $this->sunGeocentricLatitude($jd, $deltaT, 'Appa');
        $phi = $this->sunEquatorialHorizontalParallax($jd, $deltaT);
        $theta = $this->localApparentSiderialTime($jd, $deltaT, $gLon);
        $eps = $this->nt->obliquityOfEcliptic($jd);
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
                (sin($this->mf->rad($dec)) - $y * sin($this->mf->rad($phi))) * cos($this->mf->rad($dAlph)),
                cos($this->mf->rad($dec)) - $x * sin($this->mf->rad($phi)) * cos($this->mf->rad($ha)),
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

        //double h = this.sunGeocentricAltitude(jd, deltaT, gLon, gLat);

        //Airless Altitude
        $htc = $this->mf->deg(
            asin(
                sin($this->mf->rad($gLat)) * sin($this->mf->rad($dec)) +
                        cos($this->mf->rad($gLat)) * cos($this->mf->rad($dec)) * cos($this->mf->rad($lha)),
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
            case 'htu':
                return $htu;
            case 'htc':
                return $htc;
            case 'htl':
                return $htl;

            case 'htau':
                return $htau;
            case 'htac':
                return $htac;
            case 'htal':
                return $htal;

            case 'htou':
                return $htou;
            case 'htoc':
                return $htoc;
            case 'htol':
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
            asin(fdiv(cos($this->mf->rad($lmbdP)) * cos($this->mf->rad($betaP)) * sin($this->mf->rad($s)), $n)),
        );

        return $sP;
    }

    public function equationOfTime(float $jd, float $deltaT): float
    {
        $jde = $jd + $deltaT / 86400;
        $t = $this->julianDay->jc($jde);
        $tau = $this->julianDay->jm($t);

        $alpha = $this->sunGeocentricRightAscension($jd, $deltaT);
        $dPsi = $this->nt->nutationInLongitude($jd);
        $epsln = $this->nt->obliquityOfEcliptic($jd);

        $lo = $this->mf->mod(
            280.4664567 +
                    360007.6982779 * $tau +
                    0.03032028 * $tau ** 2.0 +
                    $tau ** 3.0 / 49931 -
                    $tau ** 4.0 / 15300 -
                    $tau ** 5.0 / 2000000,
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

            $coshaS = fdiv(
                sin($this->mf->rad($altTS)) - sin($this->mf->rad($gLat)) * sin($this->mf->rad($dltS)),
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
        // CATATAN: berbeda dari jdGhurubSyams, tanggal kalender diambil dari jdNM (UT) tanpa tmZn.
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

            $coshaS = fdiv(
                sin($this->mf->rad($altTS)) - sin($this->mf->rad($gLat)) * sin($this->mf->rad($dltS)),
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
