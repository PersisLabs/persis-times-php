<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

use PersisLabs\PersisTimes\Core\Astronomy\DynamicalTime;
use PersisLabs\PersisTimes\Core\Astronomy\MoonCalculator;
use PersisLabs\PersisTimes\Core\Dart;

/**
 * Port `extras/gerhana-bulan-peta.ts` (= `lunar_eclipse_map_service.dart`, aplikasi PERSIS TIMES,
 * lib/pages/gerhana_page/services/) — lingkaran kontak gerhana Bulan pada peta: batas wilayah tempat
 * Bulan berada di atas ufuk pada saat tiap kontak (P1, U1, U2, Mx, U3, U4, P4).
 */
final class GerhanaBulanPeta
{
    /** Urutan kunci kontak. */
    public const K_CONTACT_KEYS = ['p1', 'u1', 'u2', 'mx', 'u3', 'u4', 'p4'];

    private static ?MoonCalculator $mc = null;
    private static ?DynamicalTime $dt = null;

    /**
     * Lingkaran kecil berpusat (latDeg, lonDeg) dengan jari-jari sudut `$rhoDeg`, `$steps + 1` titik
     * (titik pertama = terakhir). Bujur dinormalkan ke [−180, 180).
     *
     * @return list<TitikPeta>
     */
    public static function generateSphericalCircle(float $latDeg, float $lonDeg, float $rhoDeg, int $steps = 360): array
    {
        $lat0 = ($latDeg * M_PI) / 180;
        $lon0 = ($lonDeg * M_PI) / 180;
        $rho = ($rhoDeg * M_PI) / 180;
        $pts = [];

        for ($i = 0; $i <= $steps; $i++) {
            $bearing = ((($i * 360) / $steps) * M_PI) / 180;
            $lat = asin(sin($lat0) * cos($rho) + cos($lat0) * sin($rho) * cos($bearing));
            $lon = $lon0 +
                atan2(sin($bearing) * sin($rho) * cos($lat0), cos($rho) - sin($lat0) * sin($lat));
            $lonOut = ($lon * 180) / M_PI;
            $lonOut = Dart::mod($lonOut + 540, 360) - 180;
            $pts[] = new TitikPeta(lat: ($lat * 180) / M_PI, lon: $lonOut);
        }
        return $pts;
    }

    /**
     * Lingkaran kontak pada JD (UT) `$jdUT`: pusat = titik sub-Bulan, jari-jari = 90° − h0
     * dengan h0 = −34′ + 0,7275·HP (tinggi baku Bulan). Memakai `MoonCalculator` (Meeus), 720 langkah.
     *
     * @return list<TitikPeta>
     */
    public static function contactCircle(float $jdUT, int $steps = 720): array
    {
        $mc = self::$mc ??= new MoonCalculator();
        $dt = self::$dt ??= new DynamicalTime();
        $deltaT = $dt->deltaT($jdUT);
        $jde = $jdUT + $deltaT / 86400.0;

        $ra = $mc->moonGeocentricRightAscension($jde, $deltaT);
        $dec = $mc->moonGeocentricDeclination($jde, $deltaT);
        $hp = $mc->moonEquatorialHorizontalParallax($jde, $deltaT);
        $gast = $mc->sn->greenwichApparentSiderialTime($jde, $deltaT);

        $subLat = $dec;
        $subLon = $ra - $gast;
        $subLon = Dart::mod(Dart::mod($subLon + 180, 360) + 360, 360) - 180;

        $h0 = -(34 / 60) + 0.7275 * $hp;
        $rho = 90 - $h0;

        return self::generateSphericalCircle($subLat, $subLon, $rho, $steps);
    }

    /**
     * Bangun lingkaran untuk semua kontak (`buildContactCircles`). `$getJdUT(key)` mengembalikan JD (UT)
     * kontak itu atau `null`/NaN bila tidak ada (mis. U2/U3 pada gerhana sebagian).
     *
     * @param callable(string): (float|int|null) $getJdUT
     * @return list<ContactCircle>
     */
    public static function buildContactCircles(callable $getJdUT): array
    {
        $result = [];
        foreach (self::K_CONTACT_KEYS as $key) {
            $jdUT = $getJdUT($key);
            if ($jdUT === null || !is_finite((float) $jdUT)) {
                continue;
            }
            $result[] = new ContactCircle(key: $key, points: self::contactCircle((float) $jdUT));
        }
        return $result;
    }

    /**
     * Pecah polyline di garis 180° (lompatan bujur > 180°) agar tidak ada garis yang melintang peta.
     *
     * @param list<TitikPeta> $circle
     * @return list<list<TitikPeta>>
     */
    public static function splitAtAntimeridian(array $circle): array
    {
        $segments = [];
        $current = [$circle[0]];
        for ($i = 1; $i < count($circle); $i++) {
            if (abs($circle[$i]->lon - $circle[$i - 1]->lon) > 180) {
                $segments[] = $current;
                $current = [];
            }
            $current[] = $circle[$i];
        }
        $segments[] = $current;
        return $segments;
    }
}
