<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Core\Qibla;

use PersisLabs\PersisTimes\Core\Astronomy\DynamicalTime;
use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Astronomy\MoonFunction;
use PersisLabs\PersisTimes\Core\Astronomy\SunFunction;
use PersisLabs\PersisTimes\Core\Math\MathFunction;
use PersisLabs\PersisTimes\Model\Qibla\QiblaEventResult;

/**
 * Port `ArahKiblat` (persis_times/lib/src/core/qibla/arah_kiblat.dart).
 * Arah & jarak kiblat (bola, koreksi elipsoid, Vincenty), bayangan kiblat harian,
 * rashdul kiblat (Matahari & Bulan) dan antipoda Ka'bah.
 */
class ArahKiblat
{
    /** Jari-jari rata-rata Bumi (km), IUGG R₁. */
    public const R_RATA_RATA_KM = 6371.0088;

    public readonly JulianDay $julianDay;
    public readonly DynamicalTime $dynamicalTime;
    public readonly MathFunction $mf;
    public readonly SunFunction $sn;
    public readonly MoonFunction $mn;

    public function __construct()
    {
        $this->julianDay = new JulianDay();
        $this->dynamicalTime = new DynamicalTime();
        $this->mf = new MathFunction();
        $this->sn = new SunFunction();
        $this->mn = new MoonFunction();
    }

    /** Azimut kiblat (derajat dari utara) dengan trigonometri bola. */
    public function arahQiblatSpherical(float $gLon, float $gLat): float
    {
        $gLatKabah = 21.0 + 25.0 / 60.0 + 21.02 / 3600.0;
        $gLonKabah = 39.0 + 49.0 / 60.0 + 34.27 / 3600.0;

        $a = 90.0 - $gLat;
        $b = 90.0 - $gLatKabah;
        $c = $gLon - $gLonKabah;

        $sB = sin($this->mf->rad($b)) * sin($this->mf->rad($c));
        $cB = cos($this->mf->rad($b)) * sin($this->mf->rad($a))
            - cos($this->mf->rad($a)) * sin($this->mf->rad($b)) * cos($this->mf->rad($c));
        $bB = $this->mf->deg(atan2($sB, $cB));
        $azQ = $this->mf->mod(360.0 - $bB, 360.0);
        return $azQ;
    }

    /** Azimut kiblat dengan koreksi lintang geosentrik (elipsoid WGS84). */
    public function arahQiblaWithEllipsoidCorrection(float $gLon, float $gLat): float
    {
        $gLatKabah = 21.0 + 25.0 / 60.0 + 21.02 / 3600.0;
        $gLonKabah = 39.0 + 49.0 / 60.0 + 34.27 / 3600.0;

        $e = 0.0066943800229;
        $gLatKprime = $this->mf->deg(atan((1 - $e) * tan($this->mf->rad($gLatKabah))));
        $gLatPprime = $this->mf->deg(atan((1 - $e) * tan($this->mf->rad($gLat))));

        $a = 90.0 - $gLatPprime;
        $b = 90.0 - $gLatKprime;
        $c = $gLon - $gLonKabah;

        $sB = sin($this->mf->rad($b)) * sin($this->mf->rad($c));
        $cB = cos($this->mf->rad($b)) * sin($this->mf->rad($a))
            - cos($this->mf->rad($a)) * sin($this->mf->rad($b)) * cos($this->mf->rad($c));
        $bB = $this->mf->deg(atan2($sB, $cB));
        $azQ = $this->mf->mod(360.0 - $bB, 360.0);
        return $azQ;
    }

    /**
     * Formula invers Vincenty (WGS84).
     * `optResult`: `PtoQ` (azimut tempat → Ka'bah, default), `QtoP` (Ka'bah → tempat), `Dist` (jarak meter).
     */
    public function arahQiblaVincenty(float $gLon, float $gLat, string $optResult): float
    {
        $gLatKabah = 21 + 25 / 60.0 + 21.02 / 3600.0;
        $gLonKabah = 39 + 49 / 60.0 + 34.27 / 3600.0;

        $f = 1.0 / 298.257223563;
        $ae = 6378137.0;
        $be = 6356752.31424518;

        $u1 = atan((1 - $f) * tan($this->mf->rad($gLatKabah)));
        $u2 = atan((1 - $f) * tan($this->mf->rad($gLat)));
        $l0 = $this->mf->rad($gLon - $gLonKabah);

        $lambda = $l0;
        $lambda0 = 0.0;
        $sigma = 0.0;
        $sAlpha = 0.0;
        $c2Alpha = 0.0;
        $c2SigmaM = 0.0;
        $cSigma = 0.0;
        $sSigma = 0.0;
        $iterlimit = 0;

        do {
            $iterlimit++;
            $lambda0 = $lambda;
            $cSigma = sin($u1) * sin($u2) + cos($u1) * cos($u2) * cos($lambda);
            $sSigma = sqrt(
                (cos($u2) * sin($lambda)) ** 2.0
                + (cos($u1) * sin($u2) - sin($u1) * cos($u2) * cos($lambda)) ** 2.0,
            );
            $sigma = atan2($sSigma, $cSigma);
            $sAlpha = fdiv(cos($u1) * cos($u2) * sin($lambda), $sSigma);
            $c2Alpha = 1.0 - $sAlpha ** 2.0;
            $c2SigmaM = $cSigma - fdiv(2.0 * sin($u1) * sin($u2), $c2Alpha);
            $c = ($f / 16.0) * $c2Alpha * (4.0 + $f * (4.0 - 3.0 * $c2Alpha));
            $lambda = $l0
                + (1.0 - $c)
                * $f
                * $sAlpha
                * ($sigma + $c * $sSigma * ($c2SigmaM + $c * $cSigma * (-1.0 + 2.0 * $c2SigmaM ** 2.0)));
        } while (abs($lambda - $lambda0) > 1e-12 && $iterlimit < 100);

        $alpha1 = atan2(
            cos($u2) * sin($lambda),
            cos($u1) * sin($u2) - sin($u1) * cos($u2) * cos($lambda),
        );
        $alpha2 = atan2(
            cos($u1) * sin($lambda),
            -sin($u1) * cos($u2) + cos($u1) * sin($u2) * cos($lambda),
        );

        $up2 = ($c2Alpha * ($ae ** 2.0 - $be ** 2.0)) / $be ** 2.0;
        $a = 1 + ($up2 / 16384) * (4096 + $up2 * (-768 + $up2 * (320 - 175 * $up2)));
        $b = ($up2 / 1024) * (256 + $up2 * (-128 + $up2 * (74 - 47 * $up2)));

        $dSigma = $b
            * $sSigma
            * ($c2SigmaM
                + 0.25
                * $b
                * ($cSigma * (-1 + 2 * $c2SigmaM ** 2.0)
                    - (1 / 6) * $b * $c2SigmaM * (-3 + 4 * $sSigma ** 2.0) * (-3 + 4 * $c2SigmaM ** 2.0)));
        $s = $be * $a * ($sigma - $dSigma);

        return match ($optResult) {
            'PtoQ' => $this->mf->mod(180 + $this->mf->deg($alpha2), 360.0),
            'QtoP' => $this->mf->mod($this->mf->deg($alpha1), 360.0),
            'Dist' => $s,
            default => $this->mf->mod(180 + $this->mf->deg($alpha2), 360.0),
        };
    }

    /** Jarak ke Ka'bah (km) dengan trigonometri bola. */
    public function jarakQiblatSpherical(float $gLon, float $gLat): float
    {
        $gLonK = 39.0 + 49.0 / 60.0 + 34.27 / 3600.0;
        $gLatK = 21.0 + 25.0 / 60.0 + 21.02 / 3600.0;

        $d = $this->mf->deg(
            acos(
                sin($this->mf->rad($gLat)) * sin($this->mf->rad($gLatK))
                + cos($this->mf->rad($gLat)) * cos($this->mf->rad($gLatK)) * cos($this->mf->rad($gLonK - $gLon)),
            ),
        );

        $s = (6378.137 * $d) / 57.2957795;
        return $s;
    }

    /**
     * Jarak ke Ka'bah (km) di bola dengan jari-jari rata-rata Bumi (bawaan IUGG 6.371,0088 km).
     * `jarakQiblatSpherical()` memakai jari-jari ekuator 6.378,137 km sehingga ±0,1% lebih panjang.
     */
    public function jarakQiblatSphericalRataRata(
        float $gLon,
        float $gLat,
        float $radiusKm = self::R_RATA_RATA_KM,
    ): float {
        return ($this->jarakQiblatSpherical($gLon, $gLat) * $radiusKm) / 6378.137;
    }

    /** Jarak ke Ka'bah (km) dengan koreksi elipsoid (metode Andoyer–Lambert). */
    public function jarakQiblatEllipsoid(float $gLon, float $gLat): float
    {
        $pi2 = 3.14159265358979;

        $gLatK = 21.0 + 25.0 / 60.0 + 21.02 / 3600.0;
        $gLonK = 39.0 + 49.0 / 60.0 + 34.27 / 3600.0;

        $u = ($gLatK + $gLat) / 2.0;
        $g = ($gLatK - $gLat) / 2.0;
        $j = ($gLonK - $gLon) / 2.0;

        $m = sin($this->mf->rad($g)) ** 2.0 * cos($this->mf->rad($j)) ** 2.0
            + cos($this->mf->rad($u)) ** 2.0 * sin($this->mf->rad($j)) ** 2.0;

        $n = cos($this->mf->rad($g)) ** 2.0 * cos($this->mf->rad($j)) ** 2.0
            + sin($this->mf->rad($u)) ** 2.0 * sin($this->mf->rad($j)) ** 2.0;

        $w = atan(sqrt(fdiv($m, $n)));
        $p = fdiv(sqrt($m * $n), $w);

        $d = $this->mf->deg((2 * $w * 6378.137) / (180.0 / $pi2));

        $e1 = fdiv(3 * $p - 1, 2 * $n);
        $e2 = fdiv(3 * $p + 1, 2 * $m);

        $f = 1 / 298.25722;

        $s = $d
            * (1
                + $f * $e1 * sin($this->mf->rad($u)) ** 2.0 * cos($this->mf->rad($g)) ** 2.0
                - $f * $e2 * cos($this->mf->rad($u)) ** 2.0 * sin($this->mf->rad($g)) ** 2.0);

        return $s;
    }

    /**
     * Jam (desimal, waktu lokal) saat bayangan benda tegak searah kiblat.
     * `azQiblat`: `spherical` (default) | `ellipsoid` | `vincenty`. `opt`: 1 atau 2 (dua solusi).
     * `null` bila tidak terjadi pada hari itu atau `opt` tidak valid.
     */
    public function bayanganQiblatHarian(
        float $gLon,
        float $gLat,
        float $tglM,
        float $blnM,
        float $thnM,
        float $tmZn,
        string $azQiblat,
        float $opt,
    ): ?float {
        $bq = 12.0;

        for ($i = 1; $i <= 3; $i++) {
            $jd = $this->julianDay->kmjd($tglM, $blnM, $thnM, $bq, $tmZn);
            $jde = $jd + $this->dynamicalTime->deltaT($jd) / 86400.0;
            $dm = $this->sn->sunGeocentricDeclination($jde, 0.0);
            $e = $this->sn->equationOfTime($jde, 0.0);

            // Pilih metode azimut kiblat
            $azQ = match (strtolower($azQiblat)) {
                'ellipsoid' => $this->arahQiblaWithEllipsoidCorrection($gLon, $gLat),
                'vincenty' => $this->arahQiblaVincenty($gLon, $gLat, 'PtoQ'),
                default => $this->arahQiblatSpherical($gLon, $gLat), // spherical
            };

            $b = 90 - $gLat;

            $p = $this->mf->deg(atan(fdiv(1, cos($this->mf->rad($b)) * tan($this->mf->rad($azQ)))));

            // Guard: argumen acos harus dalam range [-1, 1]
            $cosArg = tan($this->mf->rad($dm)) * tan($this->mf->rad($b)) * cos($this->mf->rad($p));

            // CATATAN: cosArg NaN lolos guard ini (perbandingan NaN selalu false) sehingga hasil bisa NaN — sama dengan
            // Dart.
            if ($cosArg < -1.0 || $cosArg > 1.0) {
                return null;
            }

            $ca = $this->mf->deg(acos($cosArg));

            if ($opt == 1) {
                $bq = $this->mf->mod(-($p - $ca) / 15 + (12 - $e) + ($tmZn * 15 - $gLon) / 15, 24.0);
            } elseif ($opt == 2) {
                $bq = $this->mf->mod(-($p + $ca) / 15 + (12 - $e) + ($tmZn * 15 - $gLon) / 15, 24.0);
            } else {
                return null;
            }
        }

        return $this->mf->mod($bq, 24.0);
    }

    /**
     * Rashdul kiblat Matahari (Matahari di atas Ka'bah) pada tahun `thnM`.
     * `opt` 1 = peristiwa pertama dalam setahun; 2 = peristiwa terakhir (lanjut ke bulan berikutnya setelah ditemukan).
     */
    public function rashdulQiblat(float $thnM, float $tmZn, float $opt): QiblaEventResult
    {
        $gLatK = 21.0 + 25.0 / 60.0 + 21.02 / 3600.0;
        $gLonK = 39.0 + 49.0 / 60.0 + 34.27 / 3600.0;
        $tmZnK = 3.0;

        $trs1 = 12.0;
        $trs2 = 12.0;
        $trs3 = 12.0;
        $jdResult = 0.0;

        // bulanLoop
        for ($n = 1; $n <= 12; $n++) {
            for ($i = 1; $i <= 31; $i++) {
                for ($z = 1; $z <= 3; $z++) {
                    $jd01 = $this->julianDay->kmjd($i, $n, $thnM, $trs1, $tmZnK);
                    $jde1 = $jd01 + $this->dynamicalTime->deltaT($jd01) / 86400.0;
                    $eoT1 = $this->sn->equationOfTime($jde1, 0.0);
                    $trs1 = 12 - $eoT1 - ($gLonK - $tmZnK * 15) / 15;

                    $jd02 = $this->julianDay->kmjd($i + 1, $n, $thnM, $trs2, $tmZnK);
                    $jde2 = $jd02 + $this->dynamicalTime->deltaT($jd02) / 86400.0;
                    $eoT2 = $this->sn->equationOfTime($jde2, 0.0);
                    $trs2 = 12 - $eoT2 - ($gLonK - $tmZnK * 15) / 15;

                    $jd03 = $this->julianDay->kmjd($i + 2, $n, $thnM, $trs3, $tmZnK);
                    $jde3 = $jd03 + $this->dynamicalTime->deltaT($jd03) / 86400.0;
                    $eoT3 = $this->sn->equationOfTime($jde3, 0.0);
                    $trs3 = 12 - $eoT3 - ($gLonK - $tmZnK * 15) / 15;
                }

                $jd1 = $this->julianDay->kmjd($i, $n, $thnM, $trs1, $tmZnK);
                $jd2 = $this->julianDay->kmjd($i + 1, $n, $thnM, $trs2, $tmZnK);
                $jd3 = $this->julianDay->kmjd($i + 2, $n, $thnM, $trs3, $tmZnK);

                $dS01 = $this->sn->sunGeocentricDeclination($jd1 + $this->dynamicalTime->deltaT($jd1) / 86400.0, 0.0);
                $dS02 = $this->sn->sunGeocentricDeclination($jd2 + $this->dynamicalTime->deltaT($jd2) / 86400.0, 0.0);
                $dS03 = $this->sn->sunGeocentricDeclination($jd3 + $this->dynamicalTime->deltaT($jd3) / 86400.0, 0.0);

                $dlt1 = abs($gLatK - $dS01);
                $dlt2 = abs($gLatK - $dS02);
                $dlt3 = abs($gLatK - $dS03);

                if ($dlt1 > $dlt2 && $dlt2 < $dlt3) {
                    $jdResult = $jd2;

                    // `break bulanLoop` / `continue bulanLoop` di TS (bukan switch: di PHP switch dihitung sebagai
                    // loop).
                    if ($opt == 1) {
                        break 2;
                    }
                    if ($opt == 2) {
                        continue 2;
                    }
                }
            }
        }

        // CATATAN: deklinasi dihitung dengan JD (UT) tanpa ΔT, berbeda dengan pencarian di atas — sama dengan Dart.
        $dm = $this->sn->sunGeocentricDeclination($jdResult, 0.0);
        $h = 90.0 - abs($gLatK - $dm);
        $jamDes = self::parseFloat($this->julianDay->jdkm($jdResult, $tmZn, 'JAM DES'));

        return new QiblaEventResult(jd: $jdResult, jamDes: $jamDes, tinggi: $h, deklinasi: $dm);
    }

    /**
     * Matahari di titik antipoda Ka'bah (bayangan membelakangi kiblat) pada tahun `thnM`.
     * `opt` sama dengan {@see rashdulQiblat}.
     */
    public function antipodaKabah(float $thnM, float $tmZn, float $opt): QiblaEventResult
    {
        $gLatK = -(21.0 + 25.0 / 60.0 + 21.02 / 3600.0);
        $gLonK = 39.0 + 49.0 / 60.0 + 34.27 / 3600.0;
        $tmZnK = 3.0;

        $trs1 = 24.0;
        $trs2 = 24.0;
        $trs3 = 24.0;
        $jdResult = 0.0;

        // bulanLoop
        for ($n = 1; $n <= 12; $n++) {
            for ($i = 1; $i <= 31; $i++) {
                // Iterasi koreksi waktu transit
                for ($z = 1; $z <= 3; $z++) {
                    $jd01 = $this->julianDay->kmjd($i, $n, $thnM, $trs1, $tmZnK);
                    $jde1 = $jd01 + $this->dynamicalTime->deltaT($jd01) / 86400.0;
                    $eoT1 = $this->sn->equationOfTime($jde1, 0.0);
                    $trs1 = 24 - $eoT1 - ($gLonK - $tmZnK * 15) / 15;

                    $jd02 = $this->julianDay->kmjd($i + 1, $n, $thnM, $trs2, $tmZnK);
                    $jde2 = $jd02 + $this->dynamicalTime->deltaT($jd02) / 86400.0;
                    $eoT2 = $this->sn->equationOfTime($jde2, 0.0);
                    $trs2 = 24 - $eoT2 - ($gLonK - $tmZnK * 15) / 15;

                    $jd03 = $this->julianDay->kmjd($i + 2, $n, $thnM, $trs3, $tmZnK);
                    $jde3 = $jd03 + $this->dynamicalTime->deltaT($jd03) / 86400.0;
                    $eoT3 = $this->sn->equationOfTime($jde3, 0.0);
                    $trs3 = 24 - $eoT3 - ($gLonK - $tmZnK * 15) / 15;
                }

                $jd1 = $this->julianDay->kmjd($i, $n, $thnM, $trs1, $tmZnK);
                $jd2 = $this->julianDay->kmjd($i + 1, $n, $thnM, $trs2, $tmZnK);
                $jd3 = $this->julianDay->kmjd($i + 2, $n, $thnM, $trs3, $tmZnK);

                $dS01 = $this->sn->sunGeocentricDeclination($jd1 + $this->dynamicalTime->deltaT($jd1) / 86400.0, 0.0);
                $dS02 = $this->sn->sunGeocentricDeclination($jd2 + $this->dynamicalTime->deltaT($jd2) / 86400.0, 0.0);
                $dS03 = $this->sn->sunGeocentricDeclination($jd3 + $this->dynamicalTime->deltaT($jd3) / 86400.0, 0.0);

                $dlt1 = abs($gLatK - $dS01);
                $dlt2 = abs($gLatK - $dS02);
                $dlt3 = abs($gLatK - $dS03);

                // Cari minimum lokal (event sebenarnya)
                if ($dlt1 > $dlt2 && $dlt2 < $dlt3) {
                    $jdResult = $jd2;

                    if ($opt == 1) {
                        break 2;
                    }
                    if ($opt == 2) {
                        continue 2;
                    }
                }
            }
        }

        $dm = $this->sn->sunGeocentricDeclination($jdResult, 0.0);
        $h = -(90.0 - abs($gLatK - $dm));
        $jamDes = self::parseFloat($this->julianDay->jdkm($jdResult, $tmZn, 'JAM DES'));

        return new QiblaEventResult(jd: $jdResult, jamDes: $jamDes, tinggi: $h, deklinasi: $dm);
    }

    /**
     * Rashdul kiblat Bulan sepanjang tahun `tahun`: Bulan berkulminasi di Makkah dengan deklinasi ≤ 0,5° dari lintang
     * Ka'bah.
     *
     * Bawaan (identik dengan Dart): `jdTransit` kurang 0,5 hari, sehingga waktu dan deklinasi diambil 12 jam terlalu
     * awal (sudut waktu Bulan di Makkah ±180°, kulminasi bawah). `koreksi: true` (opt-in) mencari kulminasi atas
     * langsung dari sudut waktu Bulan (iterasi Newton), satu kejadian per kulminasi dalam tahun itu.
     *
     * @return list<QiblaEventResult>
     */
    public function rashdulQiblatBulan(float $tahun, float $tmZn, bool $koreksi = false): array
    {
        if ($koreksi) {
            return $this->rashdulQiblatBulanKoreksi($tahun, $tmZn);
        }
        $latK = 21.0 + 25.0 / 60.0 + 21.02 / 3600.0;
        $lonK = 39.0 + 49.0 / 60.0 + 34.27 / 3600.0;
        $tzK = 3.0;

        $results = [];

        // CATATAN: selalu 366 hari (tahun non-kabisat ikut 1 Jan tahun berikutnya) — sama dengan Dart.
        for ($i = 1; $i <= 366; $i++) {
            $jd = $this->julianDay->kmjd($i, 1, $tahun, 0, $tzK);

            $jde = $jd + $this->dynamicalTime->deltaT($jd) / 86400.0;

            // HARUS dari JDE (sesuai VB)
            $tgl = (int) $this->julianDay->jdkm($jde, 0, 'TGLM');
            $bln = (int) $this->julianDay->jdkm($jde, 0, 'BLNM');
            $thn = (int) $this->julianDay->jdkm($jde, 0, 'THNM');

            // TRANSIT
            $trs = $this->mn->moonTransitRiseSet($tgl, $bln, $thn, $lonK, $latK, 10, $tzK, 'TRANSIT', 3);

            $jdTransit = floor($jd) + 0.5 - 0.5 + ($trs - $tzK) / 24.0;

            // PENTING: DeltaT pakai jd (bukan jdTransit)
            $dm = $this->mn->moonGeocentricDeclination($jdTransit + $this->dynamicalTime->deltaT($jd) / 86400.0, 0.0);

            $selisih = abs($dm - $latK);

            // FILTER seperti VB
            if ($selisih <= 0.5) {
                $tinggi = 90.0 - $selisih;

                $jamDes = self::parseFloat($this->julianDay->jdkm($jdTransit, $tmZn, 'JAM DES'));

                $results[] = new QiblaEventResult(jd: $jdTransit, jamDes: $jamDes, tinggi: $tinggi, deklinasi: $dm);
            }
        }

        return $results;
    }

    /**
     * Kulminasi atas Bulan di Makkah sepanjang `tahun` (UT) yang deklinasinya ≤ 0,5° dari lintang Ka'bah.
     *
     * @return list<QiblaEventResult>
     */
    private function rashdulQiblatBulanKoreksi(float $tahun, float $tmZn): array
    {
        $latK = 21.0 + 25.0 / 60.0 + 21.02 / 3600.0;
        $lonK = 39.0 + 49.0 / 60.0 + 34.27 / 3600.0;
        $lhaRate = 347.81; // laju rata-rata sudut waktu Bulan (°/hari)
        $wrap180 = static fn (float $v): float => fmod(fmod($v + 180, 360) + 360, 360) - 180;
        $lha = fn (float $jd): float => $wrap180(
            $this->mn->moonGeocentricGreenwichHourAngle($jd, $this->dynamicalTime->deltaT($jd)) + $lonK,
        );

        $start = $this->julianDay->kmjd(1, 1, $tahun, 0, 0);
        $end = $this->julianDay->kmjd(1, 1, $tahun + 1, 0, 0);
        $results = [];
        // Langkah 1 hari < 1 hari Bulan (24j 50m), jadi tidak ada kulminasi yang terlewat; duplikat dibuang.
        for ($jd0 = $start; $jd0 < $end; $jd0 += 1) {
            $jd = $jd0 - $lha($jd0) / $lhaRate;
            for ($i = 0; $i < 4; $i++) {
                $jd -= $lha($jd) / $lhaRate;
            }
            if ($jd < $start || $jd >= $end) {
                continue;
            }
            foreach ($results as $e) {
                if (abs($e->jd - $jd) < 0.5) {
                    continue 2;
                }
            }
            $dm = $this->mn->moonGeocentricDeclination($jd, $this->dynamicalTime->deltaT($jd));
            $selisih = abs($dm - $latK);
            if ($selisih <= 0.5) {
                $jamDes = self::parseFloat($this->julianDay->jdkm($jd, $tmZn, 'JAM DES'));
                $results[] = new QiblaEventResult(jd: $jd, jamDes: $jamDes, tinggi: 90.0 - $selisih, deklinasi: $dm);
            }
        }
        usort($results, static fn (QiblaEventResult $a, QiblaEventResult $b): int => $a->jd <=> $b->jd);
        return $results;
    }

    /** JS `Number.parseFloat` untuk keluaran `Dart::str` (termasuk "NaN"/"Infinity", yang `(float)` ubah jadi 0). */
    private static function parseFloat(string $s): float
    {
        return match ($s) {
            'NaN' => NAN,
            'Infinity' => INF,
            '-Infinity' => -INF,
            default => (float) $s,
        };
    }
}
