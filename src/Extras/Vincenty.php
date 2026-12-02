<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

use PersisLabs\PersisTimes\Core\Math\MathFunction;

/**
 * Port `extras/vincenty.ts` (= rumus jarak dari `jarak_safar_page.dart`, aplikasi PERSIS TIMES,
 * lib/pages/lainnya_page/):
 * Vincenty inverse pada ellipsoid WGS84 (pola `arahQiblaVincenty` persis_times dengan titik acuan
 * = lokasi 1), jarak km, dan parser koordinat teks (DMS / desimal).
 */
final class Vincenty
{
    private static ?MathFunction $mf = null;

    private static function mf(): MathFunction
    {
        return self::$mf ??= new MathFunction();
    }

    /**
     * Port 1:1 `_vincentyLokasi1(gLon, gLat, lat1, lon1, optResult)`.
     * (gLat, gLon) = lokasi 2 (tujuan), (lat1, lon1) = lokasi 1 (asal).
     *
     * `$optResult`: `"Dist"` (default) = jarak meter; `"QtoP"` = azimut awal di lokasi 1 menuju lokasi 2;
     * `"PtoQ"` = azimut di lokasi 2 menuju lokasi 1 (back azimuth). Titik identik → 0.
     */
    public static function vincentyLokasi1(
        float $gLon,
        float $gLat,
        float $lat1,
        float $lon1,
        string $optResult = 'Dist'
    ): float {
        $mf = self::mf();
        $gLatLokasi1 = $lat1;
        $gLonLokasi1 = $lon1;

        $f = 1.0 / 298.257223563;
        $ae = 6378137.0;
        $be = 6356752.31424518;

        $u1 = atan((1 - $f) * tan($mf->rad($gLatLokasi1)));
        $u2 = atan((1 - $f) * tan($mf->rad($gLat)));
        $l0 = $mf->rad($gLon - $gLonLokasi1);

        // Titik identik → jarak 0 (hindari NaN dari pembagian oleh sSigma = 0)
        if ($gLat == $gLatLokasi1 && $gLon == $gLonLokasi1) {
            return 0.0;
        }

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
                (cos($u2) * sin($lambda)) ** 2.0 +
                    (cos($u1) * sin($u2) - sin($u1) * cos($u2) * cos($lambda)) ** 2.0,
            );
            $sigma = atan2($sSigma, $cSigma);
            $sAlpha = fdiv(cos($u1) * cos($u2) * sin($lambda), $sSigma);
            $c2Alpha = 1.0 - $sAlpha ** 2.0;
            $c2SigmaM = $cSigma - fdiv(2.0 * sin($u1) * sin($u2), $c2Alpha);
            $c = ($f / 16.0) * $c2Alpha * (4.0 + $f * (4.0 - 3.0 * $c2Alpha));
            $lambda = $l0 +
                (1.0 - $c) * $f * $sAlpha *
                    ($sigma + $c * $sSigma * ($c2SigmaM + $c * $cSigma * (-1.0 + 2.0 * $c2SigmaM ** 2.0)));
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

        $dSigma = $b * $sSigma *
            ($c2SigmaM +
                0.25 * $b *
                    ($cSigma * (-1 + 2 * $c2SigmaM ** 2.0) -
                        (1 / 6) * $b * $c2SigmaM * (-3 + 4 * $sSigma ** 2.0) * (-3 + 4 * $c2SigmaM ** 2.0)));
        $s = $be * $a * ($sigma - $dSigma);

        return match ($optResult) {
            'PtoQ' => $mf->mod(180 + $mf->deg($alpha2), 360.0),
            'QtoP' => $mf->mod($mf->deg($alpha1), 360.0),
            default => $s,
        };
    }

    /**
     * Vincenty inverse WGS84 dari titik 1 (lat1, lon1) ke titik 2 (lat2, lon2).
     * Nilai identik dengan `_vincentyLokasi1` aplikasi (opsi "Dist", "QtoP", "PtoQ").
     */
    public static function vincentyDistance(float $lat1, float $lon1, float $lat2, float $lon2): VincentyResult
    {
        $jarakMeter = self::vincentyLokasi1($lon2, $lat2, $lat1, $lon1, 'Dist');
        return new VincentyResult(
            jarakMeter: $jarakMeter,
            jarakKm: $jarakMeter / 1000.0,
            azimutAwal: self::vincentyLokasi1($lon2, $lat2, $lat1, $lon1, 'QtoP'),
            azimutBalik: self::vincentyLokasi1($lon2, $lat2, $lat1, $lon1, 'PtoQ'),
        );
    }

    /**
     * Jarak lokasi 1 → lokasi 2 dalam km (`_hitungKm`); `null` bila hasil NaN/∞ (mis. titik antipodal tak konvergen).
     *
     */
    public static function hitungJarakKm(float $lat1, float $lon1, float $lat2, float $lon2): ?float
    {
        $meter = self::vincentyLokasi1($lon2, $lat2, $lat1, $lon1, 'Dist');
        if (!is_finite($meter)) {
            return null;
        }
        return $meter / 1000.0;
    }

    /**
     * Baca koordinat dari teks (`_parseKoordinat`): format DMS (`6° 58′ 15.87″ LS | 107° 31′ 2.77″ BT`,
     * juga N/S/E/W) atau desimal (`-6.971087, 107.517437`). Hasil `[lintang, bujur]` atau `null`.
     * Rentang tidak divalidasi (aplikasi memeriksa |lat| ≤ 90, |lon| ≤ 180 terpisah).
     *
     * Regex memakai flag `u` (simbol ° ′ ″ multibyte) dengan `[0-9]` (bukan `\d`) agar digit tetap ASCII seperti JS.
     *
     * @return array{0: float, 1: float}|null
     */
    public static function parseKoordinat(string $teks): ?array
    {
        $dms = [];
        preg_match_all(
            '/([0-9]+(?:\.[0-9]+)?)\s*°\s*'
            . '(?:([0-9]+(?:\.[0-9]+)?)\s*[\'′]\s*)?(?:([0-9]+(?:\.[0-9]+)?)\s*["″]\s*)?(LU|LS|BT|BB|N|S|E|W)/iu',
            $teks,
            $dms,
            PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL,
        );

        if (count($dms) >= 2) {
            $lat = null;
            $lon = null;
            foreach ($dms as $m) {
                $d = (float) $m[1];
                $mn = $m[2] === null ? 0.0 : (float) $m[2];
                $sc = $m[3] === null ? 0.0 : (float) $m[3];
                $h = strtoupper($m[4]);
                $v = $d + $mn / 60 + $sc / 3600;
                if ($h === 'S' || $h === 'LS' || $h === 'W' || $h === 'BB') {
                    $v = -$v;
                }
                $isLat = $h === 'N' || $h === 'S' || $h === 'LU' || $h === 'LS';
                if ($isLat && $lat === null) {
                    $lat = $v;
                } elseif (!$isLat && $lon === null) {
                    $lon = $v;
                }
            }
            if ($lat !== null && $lon !== null) {
                return [$lat, $lon];
            }
        }

        preg_match_all('/-?[0-9]+(?:\.[0-9]+)?/', $teks, $mm);
        $angka = array_map(static fn (string $s): float => (float) $s, $mm[0]);
        if (count($angka) < 2) {
            return null;
        }
        return [$angka[0], $angka[1]];
    }
}
