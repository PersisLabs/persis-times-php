<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

use PersisLabs\PersisTimes\Core\Astronomy\DynamicalTime;
use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Astronomy\MoonCalculator;
use PersisLabs\PersisTimes\Core\Astronomy\MoonFunction;
use PersisLabs\PersisTimes\Core\Astronomy\SunCalculator;
use PersisLabs\PersisTimes\Core\Astronomy\SunFunction;
use PersisLabs\PersisTimes\Core\Dart;
use PersisLabs\PersisTimes\Core\Math\MathFunction;

/**
 * Port `extras/visibility-engine.ts` (= `visibility_engine.dart` v18, aplikasi PERSIS TIMES,
 * lib/pages/almanak_page/services/) — peta visibilitas hilal global.
 *
 * Kriteria: Odeh, Yallop, Maunder, SAAO, Bruin, IR MABIMS, IR Turki/KHGT
 * + garis ketinggian 0–5° + kurva merah (moonAltMari < 0 ATAU ijtimak toposentris setelah ghurub)
 * + garis ghurub = 00:00 UT dan fajar Selandia Baru (khusus IR Turki/KHGT).
 *
 * Versi ini SINKRON (aslinya `computeVisibilityIsolate` membagi baris lintang ke 4 isolate;
 * pembagian itu tidak memengaruhi hasil karena tiap baris dihitung independen).
 *
 * Objek Matahari/Bulan (TS: interface `SunLike`/`MoonLike`) diwakili tipe union
 * `SunCalculator|SunFunction` dan `MoonCalculator|MoonFunction`.
 *
 * Metode (TS `VisibilityMethod`): "Odeh", "Yallop", "Maunder", "SAAO", "Bruin", "IR MABIMS", "IR Turki/KHGT"
 * (string lain → tanpa zona). Akurasi: "Akurasi Sedang" = Meeus (cepat); lainnya = VSOP87/ELPMPP02.
 */
final class VisibilityEngine
{
    /** Ambang q Odeh: zona A (≥ 5,65), B (≥ 2,00), C (≥ −0,96). */
    public const K_ODEH_THRESHOLDS = [5.65, 2.0, -0.96];
    /** Ambang q Yallop 4 zona: A > 0,216, B > −0,014, C > −0,160, D > −0,232 (zona E/F tidak dirender). */
    public const K_YALLOP_THRESHOLDS = [0.216, -0.014, -0.16, -0.232];
    /** Garis ketinggian hilal (mar'i) yang digambar: 0–5°. */
    public const K_ALTITUDE_LINES = [0.0, 1.0, 2.0, 3.0, 4.0, 5.0];

    private static ?DynamicalTime $dt = null;
    private static ?MathFunction $mf = null;
    private static ?JulianDay $jd = null;

    private static function dt(): DynamicalTime
    {
        return self::$dt ??= new DynamicalTime();
    }

    private static function mf(): MathFunction
    {
        return self::$mf ??= new MathFunction();
    }

    private static function jd(): JulianDay
    {
        return self::$jd ??= new JulianDay();
    }

    /** Pilih pasangan objek Matahari/Bulan sesuai akurasi (sama dengan aplikasi). */
    public static function astroUntukAkurasi(string $akurasi): VisibilityAstro
    {
        if ($akurasi === 'Akurasi Sedang') {
            return new VisibilityAstro(sn: new SunCalculator(), mo: new MoonCalculator());
        }
        return new VisibilityAstro(sn: new SunFunction(), mo: new MoonFunction());
    }

    // ───────────────────────────────────────────────────────────────────
    // SUNSET — 2 iterasi Meeus
    // ───────────────────────────────────────────────────────────────────

    /** Ghurub (UT) di (lat, lon) pada tanggal Masehi; `null` bila Matahari tidak terbenam. */
    public static function calcSunset(
        float $tglM,
        float $blnM,
        float $thnM,
        float $lat,
        float $lon,
        SunCalculator|SunFunction $sn,
    ): ?SunsetTime {
        $mf = self::mf();
        $jSS = 0.0;
        $dltT = 0.0;
        $cosHaS = 0.0;
        for ($itr = 0; $itr < 2; $itr++) {
            $jd = self::jd()->kmjd($tglM, $blnM, $thnM, $jSS, 0.0);
            $dltT = self::dt()->deltaT($jd);
            $decS = $sn->sunGeocentricDeclination($jd, $dltT);
            $sdS = $sn->sunGeocentricSemidiameter($jd, $dltT);
            $eot = $sn->equationOfTime($jd, $dltT);
            $altS = -($sdS + 34.16 / 60.0 - 0.0024);
            $cosHaS = fdiv(
                sin($mf->rad($altS)) - sin($mf->rad($lat)) * sin($mf->rad($decS)),
                cos($mf->rad($lat)) * cos($mf->rad($decS)),
            );
            if (abs($cosHaS) < 1) {
                $jSS = $mf->deg(acos($cosHaS)) / 15.0 + 12.0 - $eot - $lon / 15.0;
            }
        }
        if (abs($cosHaS) >= 1) {
            return null;
        }
        return new SunsetTime(jdSunset: self::jd()->kmjd($tglM, $blnM, $thnM, $jSS, 0.0), dltT: $dltT);
    }

    /** Nilai saat ghurub; `null` bila tidak ada ghurub atau ghurub sebelum ijtimak geosentris. */
    public static function sunsetValues(
        float $tglM,
        float $blnM,
        float $thnM,
        float $lat,
        float $lon,
        float $jdIjtGeo,
        SunCalculator|SunFunction $sn,
        MoonCalculator|MoonFunction $mo,
    ): ?SunsetValues {
        $s = self::calcSunset($tglM, $blnM, $thnM, $lat, $lon, $sn);
        if ($s === null || $s->jdSunset < $jdIjtGeo) {
            return null;
        }
        $mf = self::mf();

        $jd = $s->jdSunset;
        $dT = $s->dltT;

        $moonAltTopo = $mo->moonTopocentricAltitude($jd, $dT, $lon, $lat, 0.0, 1010.0, 10.0, 'htc');
        $moonAltMari = $mo->moonTopocentricAltitude($jd, $dT, $lon, $lat, 0.0, 1010.0, 10.0, 'htoc');
        $sunAltTopo = $sn->sunTopocentricAltitude($jd, $dT, $lon, $lat, 0.0, 1010.0, 10.0, 'htc');

        $moonAltGeo = $mo->moonGeocentricAltitude($jd, $dT, $lon, $lat);
        $sunAltGeo = $sn->sunGeocentricAltitude($jd, $dT, $lon, $lat);

        $arcv = $moonAltTopo + abs($sunAltTopo);
        $arcvGeo = $moonAltGeo - $sunAltGeo;

        $moonAz = $mo->moonTopocentricAzimuth($jd, $dT, $lon, $lat, 0.0);
        $sunAz = $sn->sunTopocentricAzimuth($jd, $dT, $lon, $lat, 0.0);
        $daz = abs($moonAz - $sunAz);

        $eloGeo = $mo->moonSunGeocentricElongation($jd, $dT);

        $eT = $mo->moonSunTopocentricElongation($jd, $dT, $lon, $lat, 0.0);
        $sd = $mo->moonTopocentricSemidiameter($jd, $dT, $lon, $lat, 0.0);
        $w = $sd * (1.0 - cos($mf->rad($eT))) * 60.0;
        // CATATAN: W' Yallop memakai SD toposentris dalam DERAJAT × 60 (perilaku asli aplikasi), dipertahankan.
        $wYallop = $sd * (1.0 - cos($mf->rad($eloGeo))) * 60.0;

        return new SunsetValues(
            moonAltTopo: $moonAltTopo,
            moonAltMari: $moonAltMari,
            moonAltGeo: $moonAltGeo,
            sunAltTopo: $sunAltTopo,
            arcv: $arcv,
            arcvGeo: $arcvGeo,
            daz: $daz,
            eloGeo: $eloGeo,
            w: $w,
            wYallop: $wYallop,
        );
    }

    // ───────────────────────────────────────────────────────────────────
    // RUMUS KRITERIA (fungsi murni)
    // ───────────────────────────────────────────────────────────────────

    /** Odeh (2004): q = ARCV − (−0,1018 W³ + 0,7319 W² − 6,3226 W + 7,1651). */
    public static function qOdeh(float $arcv, float $w): float
    {
        return $arcv - (-0.1018 * $w ** 3 + 0.7319 * $w ** 2 - 6.3226 * $w + 7.1651);
    }

    /** Yallop (1997): q = (ARCV − (11,8371 − 6,3226 W' + 0,7319 W'² − 0,1018 W'³)) / 10. */
    public static function qYallop(float $arcvGeo, float $wYallop): float
    {
        return ($arcvGeo - (11.8371 - 6.3226 * $wYallop + 0.7319 * $wYallop ** 2 - 0.1018 * $wYallop ** 3)) /
            10.0;
    }

    /** Maunder: ARCV − (11 − DAZ/9 − DAZ²/100). Positif = memenuhi. */
    public static function maunder(float $arcv, float $daz): float
    {
        return $arcv - (11.0 - $daz / 9.0 - ($daz * $daz) / 100.0);
    }

    /** Bruin: ARCV − (12,4023 − 9,4878 W + 3,9512 W² − 0,5632 W³). Positif = memenuhi. */
    public static function bruin(float $arcv, float $w): float
    {
        return $arcv - (12.4023 - 9.4878 * $w + 3.9512 * $w ** 2 - 0.5632 * $w ** 3);
    }

    /** SAAO: v1 = alat optik, v2 = mata telanjang. Positif = memenuhi. */
    public static function saao(float $moonAltTopo, float $daz): SaaoResult
    {
        return new SaaoResult(
            v1: $moonAltTopo - (6.36 - 0.0928 * $daz - 0.0048 * $daz * $daz),
            v2: $moonAltTopo - (8.257 - 0.0928 * $daz - 0.0048 * $daz * $daz),
        );
    }

    /** IR MABIMS (AND): min(tinggi mar'i − 3°, elongasi geosentris − 6,4°). ≥ 0 = memenuhi. */
    public static function kriteriaMabims(float $moonAltMari, float $eloGeo): float
    {
        return Internal::jsMin($moonAltMari - 3.0, $eloGeo - 6.4);
    }

    /** IR Turki/KHGT (AND): min(tinggi geosentris − 5°, elongasi geosentris − 8°). ≥ 0 = memenuhi. */
    public static function kriteriaTurki(float $moonAltGeo, float $eloGeo): float
    {
        return Internal::jsMin($moonAltGeo - 5.0, $eloGeo - 8.0);
    }

    // ───────────────────────────────────────────────────────────────────
    // BISECTION
    // ───────────────────────────────────────────────────────────────────

    /**
     * Bisection generik sepanjang bujur [−180, 180]. `$fVal` = −∞ berarti tidak valid (belum ijtimak /
     * tidak ada ghurub) → dianggap TIDAK visibel.
     * Hasil: `180` = seluruh baris visibel; `null` = tidak ada; selain itu = bujur batas (visibel di sisi barat).
     *
     * @param callable(float): float $fVal
     */
    public static function bisect(callable $fVal, float $threshold, int $iters = 12): ?float
    {
        $vis = static function (float $lon) use ($fVal, $threshold): bool {
            $v = (float) $fVal($lon);
            return $v !== -INF && $v >= $threshold;
        };

        $west = $vis(-180.0);
        $east = $vis(180.0);

        if ($west && $east) {
            return 180.0;
        }
        if (!$west && !$east) {
            return null;
        }

        $lonVis = $west ? -180.0 : 180.0;
        $lonInv = $west ? 180.0 : -180.0;
        for ($i = 0; $i < $iters; $i++) {
            $m = ($lonVis + $lonInv) / 2.0;
            if ($vis($m)) {
                $lonVis = $m;
            } else {
                $lonInv = $m;
            }
        }
        $r = ($lonVis + $lonInv) / 2.0;
        return $r < -180.0 || $r > 180.0 ? null : $r;
    }

    /** Bisection kurva merah 1: bujur tempat tinggi mar'i Bulan (htoc) = 0. */
    public static function bisectMoonAlt0(
        float $tglM,
        float $blnM,
        float $thnM,
        float $lat,
        SunCalculator|SunFunction $sn,
        MoonCalculator|MoonFunction $mo,
    ): ?float {
        $altAt = static function (float $lon) use ($tglM, $blnM, $thnM, $lat, $sn, $mo): ?float {
            $s = self::calcSunset($tglM, $blnM, $thnM, $lat, $lon, $sn);
            if ($s === null) {
                return null;
            }
            return $mo->moonTopocentricAltitude($s->jdSunset, $s->dltT, $lon, $lat, 0.0, 1010.0, 10.0, 'htoc');
        };

        $aW = $altAt(-180.0);
        $aE = $altAt(180.0);
        if ($aW === null) {
            return null;
        }
        if ($aW < 0.0) {
            return -180.0;
        }
        if ($aE !== null && $aE >= 0.0) {
            return null;
        }
        $lonA = -180.0;
        $lonB = 180.0;
        $lonM = 0.0;
        $alt = $altAt(0.0);
        for ($i = 0; $i <= 10; $i++) {
            if ($alt === null) {
                return null;
            }
            if ($alt >= 0.0) {
                $lonA = $lonM;
            } else {
                $lonB = $lonM;
            }
            $lonM = ($lonA + $lonB) / 2.0;
            $alt = $altAt($lonM);
        }
        return $lonM < -180.0 || $lonM > 180.0 ? null : $lonM;
    }

    /** Bisection kurva merah 2: bujur tempat ijtimak toposentris = ghurub. */
    public static function bisectIjtimakTopo(
        float $tglM,
        float $blnM,
        float $thnM,
        float $lat,
        int $blnH,
        int $thnH,
        SunCalculator|SunFunction $sn,
        MoonCalculator|MoonFunction $mo,
    ): ?float {
        $fAt = static function (float $lon) use ($tglM, $blnM, $thnM, $lat, $blnH, $thnH, $sn, $mo): float {
            $s = self::calcSunset($tglM, $blnM, $thnM, $lat, $lon, $sn);
            if ($s === null) {
                return -INF;
            }
            return $s->jdSunset - $mo->topocentricConjunction($blnH, $thnH, $s->dltT, $lon, $lat, 0.0, 'Ijtima');
        };

        $fW = $fAt(-180.0);
        $fE = $fAt(180.0);
        if ($fW === -INF) {
            return null;
        }
        if ($fW < 0.0) {
            return -180.0;
        }
        if ($fE !== -INF && $fE >= 0.0) {
            return null;
        }
        $lonA = -180.0;
        $lonB = 180.0;
        $lonM = 0.0;
        $fM = $fAt(0.0);
        for ($i = 0; $i <= 10; $i++) {
            if ($fM === -INF) {
                return null;
            }
            if ($fM >= 0.0) {
                $lonA = $lonM;
            } else {
                $lonB = $lonM;
            }
            $lonM = ($lonA + $lonB) / 2.0;
            $fM = $fAt($lonM);
        }
        return $lonM < -180.0 || $lonM > 180.0 ? null : $lonM;
    }

    /** Bisection garis ketinggian: bujur tempat tinggi mar'i Bulan (htoc) = `$altDeg`. */
    public static function bisectAltLine(
        float $tglM,
        float $blnM,
        float $thnM,
        float $lat,
        float $altDeg,
        SunCalculator|SunFunction $sn,
        MoonCalculator|MoonFunction $mo,
    ): ?float {
        $altAt = static function (float $lon) use ($tglM, $blnM, $thnM, $lat, $sn, $mo): ?float {
            $s = self::calcSunset($tglM, $blnM, $thnM, $lat, $lon, $sn);
            if ($s === null) {
                return null;
            }
            return $mo->moonTopocentricAltitude($s->jdSunset, $s->dltT, $lon, $lat, 0.0, 1010.0, 10.0, 'htoc');
        };

        $aW = $altAt(-180.0);
        $aE = $altAt(180.0);
        if ($aW === null) {
            return null;
        }
        if ($aW >= $altDeg && ($aE === null || $aE >= $altDeg)) {
            return -180.0;
        }
        if ($aW < $altDeg && ($aE === null || $aE < $altDeg)) {
            return null;
        }
        $lonA = $aW >= $altDeg ? -180.0 : 180.0;
        $lonB = $aW >= $altDeg ? 180.0 : -180.0;
        $lonM = ($lonA + $lonB) / 2.0;
        $altM = $altAt($lonM);
        for ($i = 0; $i <= 12; $i++) {
            if ($altM === null) {
                return null;
            }
            if ($altM >= $altDeg) {
                $lonA = $lonM;
            } else {
                $lonB = $lonM;
            }
            $lonM = ($lonA + $lonB) / 2.0;
            $altM = $altAt($lonM);
        }
        return $lonM < -180.0 || $lonM > 180.0 ? null : $lonM;
    }

    /** Kode ghurub terhadap 00:00 UT: 0 = tidak ada ghurub, 1 = jam ghurub UT < 24, 2 = ≥ 24. */
    public static function ghurub00UTCode(
        float $tglM,
        float $blnM,
        float $thnM,
        float $lat,
        float $lon,
        SunCalculator|SunFunction $sn,
    ): int {
        $mf = self::mf();
        $jSS = 0.0;
        $cosHaS = 0.0;
        for ($itr = 0; $itr < 2; $itr++) {
            $jd = self::jd()->kmjd($tglM, $blnM, $thnM, $jSS, 0.0);
            $dltT = self::dt()->deltaT($jd);
            $decS = $sn->sunGeocentricDeclination($jd, $dltT);
            $sdS = $sn->sunGeocentricSemidiameter($jd, $dltT);
            $eot = $sn->equationOfTime($jd, $dltT);
            $altS = -($sdS + 34.16 / 60.0 - 0.0024);
            $cosHaS = fdiv(
                sin($mf->rad($altS)) - sin($mf->rad($lat)) * sin($mf->rad($decS)),
                cos($mf->rad($lat)) * cos($mf->rad($decS)),
            );
            if (abs($cosHaS) < 1) {
                $jSS = $mf->deg(acos($cosHaS)) / 15.0 + 12.0 - $eot - $lon / 15.0;
            }
        }
        if (abs($cosHaS) >= 1) {
            return 0;
        }
        return $jSS < 24.0 ? 1 : 2;
    }

    /** Bisection garis ghurub = 00:00 UT (Ghurub00UT). */
    public static function bisectSunset00UT(
        float $tglM,
        float $blnM,
        float $thnM,
        float $lat,
        SunCalculator|SunFunction $sn,
    ): ?float {
        $lonA = 185.0;
        $lonB = -185.0;
        $lonM = ($lonA + $lonB) / 2.0;
        $code = self::ghurub00UTCode($tglM, $blnM, $thnM, $lat, $lonM, $sn);

        for ($i = 0; $i <= 10; $i++) {
            if ($code === 1) {
                $lonA = $lonM;
                $lonM = ($lonA + $lonB) / 2.0;
                $code = self::ghurub00UTCode($tglM, $blnM, $thnM, $lat, $lonM, $sn);
            } elseif ($code === 2) {
                $lonB = $lonM;
                $lonM = ($lonA + $lonB) / 2.0;
                $code = self::ghurub00UTCode($tglM, $blnM, $thnM, $lat, $lonM, $sn);
            } else {
                return null;
            }
        }
        return $lonM < -180.0 || $lonM > 180.0 ? null : $lonM;
    }

    // ───────────────────────────────────────────────────────────────────
    // PER BARIS LINTANG
    // ───────────────────────────────────────────────────────────────────

    /**
     * Hitung semua batas (zona, kurva merah, garis ketinggian, ghurub 00 UT) untuk daftar lintang
     * (`_processLatBatch`; TS: objek `LatBatchArgs` → parameter bernama).
     *
     * @param list<float> $latList
     * @return list<LatRowResult>
     */
    public static function processLatBatch(
        float $tglM,
        float $blnM,
        float $thnM,
        int $blnH,
        int $thnH,
        float $jdIjtimakGeo,
        string $method,
        array $latList,
        string $akurasi = 'Akurasi Sedang',
    ): array {
        $jdIjtGeo = $jdIjtimakGeo;
        $astro = self::astroUntukAkurasi($akurasi);
        $sn = $astro->sn;
        $mo = $astro->mo;

        $sv = static fn (float $lat, float $lon): ?SunsetValues =>
            self::sunsetValues($tglM, $blnM, $thnM, $lat, $lon, $jdIjtGeo, $sn, $mo);

        $out = [];
        foreach ($latList as $lat) {
            $lat = (float) $lat;
            // Kurva merah (semua metode)
            $lonMA0 = self::bisectMoonAlt0($tglM, $blnM, $thnM, $lat, $sn, $mo);
            $lonIjtT = self::bisectIjtimakTopo($tglM, $blnM, $thnM, $lat, $blnH, $thnH, $sn, $mo);
            if ($lonMA0 !== null && $lonIjtT !== null) {
                $lonMerah = $lonMA0 < $lonIjtT ? $lonMA0 : $lonIjtT;
            } else {
                $lonMerah = $lonMA0 ?? $lonIjtT;
            }

            // Garis ketinggian (semua metode)
            $altLines = array_map(
                static fn (float $deg): ?float => self::bisectAltLine($tglM, $blnM, $thnM, $lat, $deg, $sn, $mo),
                self::K_ALTITUDE_LINES,
            );

            // Garis ghurub = 00:00 UT — hanya IR Turki/KHGT
            $lonSunset00UT = null;
            if ($method === 'IR Turki/KHGT') {
                $lonSunset00UT = self::bisectSunset00UT($tglM, $blnM, $thnM, $lat, $sn);
            }

            switch ($method) {
                case 'Odeh':
                    $zones = array_map(
                        static fn (float $thr): ?float => self::bisect(static function (float $lon) use (
                            $sv,
                            $lat
                        ): float {
                            $v = $sv($lat, $lon);
                            return $v === null ? -INF : self::qOdeh($v->arcv, $v->w);
                        }, $thr),
                        self::K_ODEH_THRESHOLDS,
                    );
                    break;
                case 'Yallop':
                    $zones = array_map(
                        static fn (float $thr): ?float => self::bisect(static function (float $lon) use (
                            $sv,
                            $lat
                        ): float {
                            $v = $sv($lat, $lon);
                            return $v === null ? -INF : self::qYallop($v->arcvGeo, $v->wYallop);
                        }, $thr),
                        self::K_YALLOP_THRESHOLDS,
                    );
                    break;
                case 'Maunder':
                    $zones = [
                        self::bisect(static function (float $lon) use ($sv, $lat): float {
                            $v = $sv($lat, $lon);
                            return $v === null ? -INF : self::maunder($v->arcv, $v->daz);
                        }, 0.0),
                    ];
                    break;
                case 'SAAO':
                    // zona 0 = mata telanjang (DALT2), zona 1 = alat optik (DALT1)
                    $zones = [
                        self::bisect(static function (float $lon) use ($sv, $lat): float {
                            $v = $sv($lat, $lon);
                            return $v === null ? -INF : self::saao($v->moonAltTopo, $v->daz)->v2;
                        }, 0.0),
                        self::bisect(static function (float $lon) use ($sv, $lat): float {
                            $v = $sv($lat, $lon);
                            return $v === null ? -INF : self::saao($v->moonAltTopo, $v->daz)->v1;
                        }, 0.0),
                    ];
                    break;
                case 'Bruin':
                    $zones = [
                        self::bisect(static function (float $lon) use ($sv, $lat): float {
                            $v = $sv($lat, $lon);
                            return $v === null ? -INF : self::bruin($v->arcv, $v->w);
                        }, 0.0),
                    ];
                    break;
                case 'IR MABIMS':
                    $zones = [
                        self::bisect(static function (float $lon) use ($sv, $lat): float {
                            $v = $sv($lat, $lon);
                            if ($v === null) {
                                return -INF;
                            }
                            return self::kriteriaMabims($v->moonAltMari, $v->eloGeo);
                        }, 0.0),
                    ];
                    break;
                case 'IR Turki/KHGT':
                    $zones = [
                        self::bisect(static function (float $lon) use ($sv, $lat): float {
                            $v = $sv($lat, $lon);
                            if ($v === null) {
                                return -INF;
                            }
                            return self::kriteriaTurki($v->moonAltGeo, $v->eloGeo);
                        }, 0.0),
                    ];
                    break;
                default:
                    $zones = [null];
            }

            $out[] = new LatRowResult(
                lat: $lat,
                zones: $zones,
                merah: $lonMerah,
                altLines: $altLines,
                sunset00UT: $lonSunset00UT,
            );
        }
        return $out;
    }

    // ───────────────────────────────────────────────────────────────────
    // FAJAR SELANDIA BARU (UT)
    // ───────────────────────────────────────────────────────────────────

    /**
     * JD (UT) fajar di Wellington (174°48′ BT, 41°19′ LS, UTC+12) pada hari ijtimak, dengan sudut
     * tinggi Matahari `$hmF` (mis. −18). Dipakai KHGT: ijtimak harus sebelum fajar NZ.
     */
    public static function calcFajarNZUTC(float $jdIjtGeo, float $hmF, SunCalculator|SunFunction $sn): float
    {
        $mf = self::mf();
        $lonNZ = 174.0 + 48.0 / 60.0;
        $latNZ = -(41.0 + 19.0 / 60.0);
        $tzNZ = 12.0;
        $kwd = ($lonNZ - $tzNZ * 15.0) / 15.0;

        $jdMidnight = floor($jdIjtGeo + 0.5) - 0.5;
        $jdfp = $jdMidnight + 17 / 24.0;

        $dek = $sn->sunGeocentricDeclination($jdfp, 0.0);
        $eqt = $sn->equationOfTime($jdfp, 0.0);

        $cosHAm = fdiv(
            sin($mf->rad($hmF)) - sin($mf->rad($latNZ)) * sin($mf->rad($dek)),
            cos($mf->rad($latNZ)) * cos($mf->rad($dek)),
        );

        // CATATAN: Dart `NaN.clamp(-1, 1)` = 1 (bukan NaN) — lihat Internal::dclamp.
        $ham = $mf->deg(acos(Internal::dclamp($cosHAm, -1.0, 1.0)));
        $awf = 12.0 - $eqt - $ham / 15.0 - $kwd;

        $awfUTC = Dart::mod($awf - 12.0, 24.0);
        if ($awfUTC < 0) {
            $awfUTC += 24.0;
        }

        $jdFajar1 = $jdMidnight + $awfUTC / 24.0;

        // Iterasi 2
        $dek2 = $sn->sunGeocentricDeclination($jdFajar1, 0.0);
        $eqt2 = $sn->equationOfTime($jdFajar1, 0.0);

        $cosHAm2 = fdiv(
            sin($mf->rad($hmF)) - sin($mf->rad($latNZ)) * sin($mf->rad($dek2)),
            cos($mf->rad($latNZ)) * cos($mf->rad($dek2)),
        );
        $ham2 = $mf->deg(acos(Internal::dclamp($cosHAm2, -1.0, 1.0)));

        $awf2 = 12.0 - $eqt2 - $ham2 / 15.0 - $kwd;
        $awfUTC2 = Dart::mod($awf2 - 12.0, 24.0);
        if ($awfUTC2 < 0) {
            $awfUTC2 += 24.0;
        }

        return $jdMidnight + $awfUTC2 / 24.0;
    }

    // ───────────────────────────────────────────────────────────────────
    // GEOMETRI: spline & poligon
    // ───────────────────────────────────────────────────────────────────

    /**
     * Spline Catmull-Rom (hasil bujur di-clamp ke [−180, 180]). Kurang dari 4 titik → dikembalikan apa adanya.
     *
     * @param list<array{0: float, 1: float}> $pts titik `[lat, lon]`
     * @return list<array{0: float, 1: float}>
     */
    public static function smoothCatmullRom(array $pts, int $sub = 8): array
    {
        if (count($pts) < 4) {
            return $pts;
        }
        $out = [];
        $n = count($pts);
        for ($i = 0; $i < $n - 1; $i++) {
            $p0 = $pts[(int) Internal::dclamp($i - 1, 0, $n - 1)];
            $p1 = $pts[$i];
            $p2 = $pts[$i + 1];
            $p3 = $pts[(int) Internal::dclamp($i + 2, 0, $n - 1)];
            for ($s = 0; $s < $sub; $s++) {
                $t = (float) $s / $sub;
                $t2 = $t * $t;
                $t3 = $t2 * $t;
                $lat = 0.5 *
                    (2 * $p1[0] +
                        (-$p0[0] + $p2[0]) * $t +
                        (2 * $p0[0] - 5 * $p1[0] + 4 * $p2[0] - $p3[0]) * $t2 +
                        (-$p0[0] + 3 * $p1[0] - 3 * $p2[0] + $p3[0]) * $t3);
                $lon = 0.5 *
                    (2 * $p1[1] +
                        (-$p0[1] + $p2[1]) * $t +
                        (2 * $p0[1] - 5 * $p1[1] + 4 * $p2[1] - $p3[1]) * $t2 +
                        (-$p0[1] + 3 * $p1[1] - 3 * $p2[1] + $p3[1]) * $t3);
                $out[] = [$lat, Internal::dclamp($lon, -180.0, 180.0)];
            }
        }
        $out[] = $pts[$n - 1];
        return $out;
    }

    /**
     * Poligon tertutup dari tepi (semua baris lintang). `$sideLon` = −180 (zona kriteria, diisi ke barat)
     * atau +180 (zona merah, ke timur). Semua baris menempel di sisi → `[]` (zona kosong).
     *
     * @param list<array{0: float, 1: float}> $edge
     * @return list<array{0: float, 1: float}>
     */
    public static function buildPoly(array $edge, float $sideLon): array
    {
        if (count($edge) === 0) {
            return [];
        }
        $semua = true;
        foreach ($edge as $e) {
            if (!(abs($e[1] - $sideLon) < 1e-6)) {
                $semua = false;
                break;
            }
        }
        if ($semua) {
            return [];
        }
        $sr = self::smoothCatmullRom($edge);
        $poly = $sr;
        for ($i = count($edge) - 1; $i >= 0; $i--) {
            $poly[] = [$edge[$i][0], $sideLon];
        }
        $poly[] = $poly[0];
        return $poly;
    }

    /** Jumlah zona per metode (Odeh 3, Yallop 4, SAAO 2, lainnya 1). */
    public static function jumlahZona(string $method): int
    {
        return match ($method) {
            'Odeh' => 3,
            'Yallop' => 4,
            'SAAO' => 2,
            default => 1,
        };
    }

    // ───────────────────────────────────────────────────────────────────
    // ENTRY POINT
    // ───────────────────────────────────────────────────────────────────

    /** JD ijtimak geosentris (2 iterasi ΔT) — sama dengan `PetaVisibilitasService.preHitung`. */
    public static function preHitungIjtimak(float $blnH, float $thnH): IjtimakGeo
    {
        $mo = new MoonFunction();
        $jd1 = $mo->geocentricConjunction($blnH, $thnH, 0.0, 'Ijtima');
        $dT = self::dt()->deltaT(floor($jd1) + 0.5);
        $jd2 = $mo->geocentricConjunction($blnH, $thnH, $dT, 'Ijtima');
        return new IjtimakGeo(jdIjtimak: $jd2, deltaT: $dT);
    }

    /**
     * Hitung peta visibilitas hilal global (versi sinkron `computeVisibilityIsolate`;
     * TS: objek `VisibilityComputeParams` → parameter bernama).
     * Berat: dengan `$akurasi` selain "Akurasi Sedang" (VSOP87/ELPMPP02) bisa butuh puluhan detik.
     *
     * @param float $tbhHari tambahan hari dari ijtimak geosentris (0 = hari ijtimak)
     * @param float $latStep jarak antar baris lintang (derajat). Lintang 65° s/d −65°.
     * @param float $subuhAngle sudut tinggi Matahari saat fajar/subuh (negatif)
     */
    public static function computeVisibility(
        int $blnH,
        int $thnH,
        float $tbhHari,
        float $latStep = 3.0,
        string $method = 'Odeh',
        float $subuhAngle = -18.0,
        string $akurasi = 'Akurasi Sedang',
    ): VisibilityResult {
        $jdIjtGeo = self::preHitungIjtimak($blnH, $thnH)->jdIjtimak;

        $jdHitung = $jdIjtGeo + $tbhHari;
        $tglM = Internal::parseInt(self::jd()->jdkm($jdHitung, 0.0, 'TGL'));
        $blnM = Internal::parseInt(self::jd()->jdkm($jdHitung, 0.0, 'BLN'));
        $thnM = Internal::parseInt(self::jd()->jdkm($jdHitung, 0.0, 'THN'));
        if ($tglM === null || $blnM === null || $thnM === null) {
            throw new \UnexpectedValueException('Tanggal Masehi tidak valid (NaN).');
        }

        $allLats = [];
        for ($lat = 65.0; $lat >= -65.0; $lat -= $latStep) {
            $allLats[] = $lat;
        }

        $allResults = self::processLatBatch(
            tglM: $tglM,
            blnM: $blnM,
            thnM: $thnM,
            blnH: $blnH,
            thnH: $thnH,
            jdIjtimakGeo: $jdIjtGeo,
            method: $method,
            latList: $allLats,
            akurasi: $akurasi,
        );
        usort($allResults, static fn (LatRowResult $a, LatRowResult $b): int => $b->lat <=> $a->lat);

        $nZones = self::jumlahZona($method);

        // Zona kriteria: baris tanpa zona → batas = −180 (kosong)
        $polygons = [];
        for ($zi = 0; $zi < $nZones; $zi++) {
            $edge = [];
            foreach ($allResults as $row) {
                $lon = $row->zones[$zi] ?? null;
                $edge[] = [$row->lat, $lon ?? -180.0];
            }
            $polygons[] = self::buildPoly($edge, -180.0);
        }

        // Zona merah (indeks terakhir): baris tanpa merah → batas = +180 (kosong)
        $edge = [];
        foreach ($allResults as $row) {
            $edge[] = [$row->lat, $row->merah ?? 180.0];
        }
        $polygons[] = self::buildPoly($edge, 180.0);

        // Garis ketinggian
        $altitudeLines = [];
        for ($ai = 0; $ai < count(self::K_ALTITUDE_LINES); $ai++) {
            $pts = [];
            foreach ($allResults as $row) {
                $lon = $row->altLines[$ai] ?? null;
                if ($lon !== null && $lon > -180.0) {
                    $pts[] = [$row->lat, $lon];
                }
            }
            $altitudeLines[] = count($pts) < 2 ? [] : self::smoothCatmullRom($pts, 6);
        }

        $sunset00UTLine = [];
        $firstVisibleCoord = null;

        if ($method === 'IR Turki/KHGT') {
            $pts = [];
            foreach ($allResults as $row) {
                $lon = $row->sunset00UT;
                if ($lon !== null && $lon >= -180.0 && $lon <= 180.0) {
                    $pts[] = [$row->lat, $lon];
                }
            }
            $sunset00UTLine = count($pts) < 2 ? [] : self::smoothCatmullRom($pts, 6);

            $maxLon = null;
            $maxLat = null;
            foreach ($allResults as $row) {
                $lon = $row->zones[0] ?? null;
                if ($lon !== null && $lon > -180.0 && $lon < 180.0) {
                    if ($maxLon === null || $lon > $maxLon) {
                        $maxLon = $lon;
                        $maxLat = $row->lat;
                    }
                }
            }
            if ($maxLon !== null && $maxLat !== null) {
                $firstVisibleCoord = new TitikPeta(lat: $maxLat, lon: $maxLon);
            }
        }

        $jdFajarNZ = null;
        $ijtimakSebelumFajarNZ = null;
        if ($method === 'IR Turki/KHGT') {
            $snNZ = $akurasi === 'Akurasi Sedang' ? new SunCalculator() : new SunFunction();
            $jdFajarNZ = self::calcFajarNZUTC($jdIjtGeo, $subuhAngle, $snNZ);
            $ijtimakSebelumFajarNZ = $jdIjtGeo < $jdFajarNZ;
        }

        return new VisibilityResult(
            polygons: $polygons,
            altitudeLines: $altitudeLines,
            sunset00UTLine: $sunset00UTLine,
            firstVisibleCoord: $firstVisibleCoord,
            info: new VisibilityInfo(
                jdIjtimak: $jdIjtGeo,
                tglM: $tglM,
                blnM: $blnM,
                thnM: $thnM,
                jdFajarNZ: $jdFajarNZ,
                ijtimakSebelumFajarNZ: $ijtimakSebelumFajarNZ,
            ),
        );
    }
}
