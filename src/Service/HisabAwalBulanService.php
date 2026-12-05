<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Service;

use PersisLabs\PersisTimes\Core\Astronomy\DynamicalTime;
use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Astronomy\MoonDistance;
use PersisLabs\PersisTimes\Core\Astronomy\MoonFunction;
use PersisLabs\PersisTimes\Core\Astronomy\MoonLatitude;
use PersisLabs\PersisTimes\Core\Astronomy\MoonLongitude;
use PersisLabs\PersisTimes\Core\Astronomy\SunFunction;
use PersisLabs\PersisTimes\Core\Math\MathFunction;
use PersisLabs\PersisTimes\Model\AwalBulan\HilalData;
use PersisLabs\PersisTimes\Model\AwalBulan\HisabAwalBulanResult;
use PersisLabs\PersisTimes\Model\Moon\MoonDataGeo;
use PersisLabs\PersisTimes\Model\Moon\MoonDataTopo;
use PersisLabs\PersisTimes\Model\Sun\SunDataGeo;
use PersisLabs\PersisTimes\Model\Sun\SunDataTopo;

/**
 * Port `HisabAwalBulanService` (persis_times/lib/src/service/hisab_awal_bulan_service.dart).
 * Data Matahari/Bulan (geo & topo) saat ghurub setelah ijtimak, serta parameter & kriteria hilal.
 */
class HisabAwalBulanService
{
    /**
     * Hisab awal bulan Hijriah `blnH`/`thnH` di lokasi pengamat.
     * `tbhHari`: tambahan hari dari JD ijtimak sebelum mencari ghurub. `optKriteria` tidak dipakai (sama dengan Dart).
     * `koreksiTrue` (opt-in): `true` = `moonGeo->longitudeTrue`/`latitudeTrue` berisi nilai geometris (tanpa nutasi
     * Δψ/aberasi), sesuai Meeus bab 47. Bawaan `false` = identik dengan Dart, yang mengisinya dengan nilai apparent.
     */
    public function hitung(
        float $blnH,
        float $thnH,
        float $gLon,
        float $gLat,
        float $tmZn,
        float $elev,
        float $pres,
        float $temp,
        float $tbhHari,
        float $optKriteria,
        bool $koreksiTrue = false,
    ): HisabAwalBulanResult {
        unset($optKriteria); // CATATAN: parameter tidak dipakai di Dart (kode awalBulanJD dikomentari).
        $mo = new MoonFunction();
        $ml = new MoonLongitude();
        $mb = new MoonLatitude();
        $md = new MoonDistance();
        $sn = new SunFunction();
        $dt = new DynamicalTime();
        $jd = new JulianDay();
        $mf = new MathFunction();

        $geojdIjtimak = $mo->geocentricConjunction($blnH, $thnH, 0.0, 'Ijtima');

        $deltaT = $dt->deltaT(floor($geojdIjtimak) + 0.5);

        $geojdIjtimak2 = $mo->geocentricConjunction($blnH, $thnH, $deltaT, 'Ijtima');

        $topojdIjtimak = $mo->topocentricConjunction($blnH, $thnH, $deltaT, $gLon, $gLat, $elev, 'Ijtima');

        // CATATAN: ghurub dicari dari ijtimak tanpa ΔT (geojdIjtimak), bukan geojdIjtimak2 — sama dengan Dart.
        $sunsetJD = $sn->jdGhurubSyams($geojdIjtimak + $tbhHari, $gLat, $gLon, $elev, $tmZn);

        $tglM = (int) $jd->jdkm($sunsetJD, $tmZn, 'TglM');
        $blnM = (int) $jd->jdkm($sunsetJD, $tmZn, 'BlnM');
        $thnM = (int) $jd->jdkm($sunsetJD, $tmZn, 'ThnM');

        $mSet = $mo->moonTransitRiseSet($tglM, $blnM, $thnM, $gLon, $gLat, $elev, $tmZn, 'SET', 2);

        $moonsetJD = $mSet != 0.0 ? $jd->kmjd($tglM, $blnM, $thnM, 0.0, 0.0) + ($mSet - $tmZn) / 24.0 : null;

        // Data Matahari Geosentris
        $sunGeocentricLongitudeTrue = $sn->sunGeocentricLongitude($sunsetJD, $deltaT, 'True');
        $sunGeocentricLongitudeApparent = $sn->sunGeocentricLongitude($sunsetJD, $deltaT, 'Appa');
        $sunGeocentricLatitudeTrue = $sn->sunGeocentricLatitude($sunsetJD, $deltaT);
        $sunGeocentricLatitudeApparent = $sn->sunGeocentricLatitude($sunsetJD, $deltaT);

        $sunGeocentricRightAscension = $sn->sunGeocentricRightAscension($sunsetJD, $deltaT);
        $sunGeocentricDeclination = $sn->sunGeocentricDeclination($sunsetJD, $deltaT);

        $sunGeocentricAzimuth = $sn->sunGeocentricAzimuth($sunsetJD, $deltaT, $gLon, $gLat);
        $sunGeocentricAltitude = $sn->sunGeocentricAltitude($sunsetJD, $deltaT, $gLon, $gLat);

        $sunGeocentricSemidiameter = $sn->sunGeocentricSemidiameter($sunsetJD, $deltaT);
        $sunEquatorialHorizontalParallax = $sn->sunEquatorialHorizontalParallax($sunsetJD, $deltaT);

        $sunGeocentricDistanceAU = $sn->sunGeocentricDistance($sunsetJD, $deltaT, 'AU');
        $sunGeocentricDistanceKM = $sn->sunGeocentricDistance($sunsetJD, $deltaT, 'KM');
        $sunGeocentricDistanceER = $sn->sunGeocentricDistance($sunsetJD, $deltaT, 'ER');

        $greenwichApparentSiderealTime = $sn->greenwichApparentSiderialTime($sunsetJD, $deltaT);

        $localApparentSiderealTime = $sn->localApparentSiderialTime($sunsetJD, $deltaT, $gLon);

        $sunGeocentricGreenwichHourAngle = $sn->sunGeocentricGreenwichHourAngle($sunsetJD, $deltaT);
        $sunGeocentricLocalHourAngle = $sn->sunGeocentricLocalHourAngle($sunsetJD, $deltaT, $gLon);

        // Data Matahari Toposentris
        $sunTopocentricLongitudeApparent = $sn->sunTopocentricLongitude($sunsetJD, $deltaT, $gLon, $gLat, $elev);
        $sunTopocentricLatitudeTrue = $sn->sunTopocentricLatitude($sunsetJD, $deltaT, $gLon, $gLat, $elev);

        $sunTopocentricRightAscension = $sn->sunTopocentricRightAscension($sunsetJD, $deltaT, $gLon, $gLat, $elev);
        $sunTopocentricDeclination = $sn->sunTopocentricDeclination($sunsetJD, $deltaT, $gLon, $gLat, $elev);

        $sunTopocentricAzimuth = $sn->sunTopocentricAzimuth($sunsetJD, $deltaT, $gLon, $gLat, $elev);

        $sunTopocentricAltitudeAirlessUpper = $sn->sunTopocentricAltitude(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htu'
        );
        $sunTopocentricAltitudeAirlessCenter = $sn->sunTopocentricAltitude(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htc'
        );
        $sunTopocentricAltitudeAirlessLower = $sn->sunTopocentricAltitude(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htl'
        );
        $sunTopocentricAltitudeApparentsUpper = $sn->sunTopocentricAltitude(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htau'
        );
        $sunTopocentricAltitudeApparentCenter = $sn->sunTopocentricAltitude(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htac'
        );
        $sunTopocentricAltitudeApparentLower = $sn->sunTopocentricAltitude(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htal'
        );
        $sunTopocentricAltitudeObserveredUpper = $sn->sunTopocentricAltitude(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htou'
        );
        $sunTopocentricAltitudeObserveredCenter = $sn->sunTopocentricAltitude(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htoc'
        );
        $sunTopocentricAltitudeObserveredLower = $sn->sunTopocentricAltitude(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htol'
        );

        $sunTopocentricSemidiameter = $sn->sunTopocentricSemidiameter($sunsetJD, $deltaT, $gLon, $gLat, $elev);

        $sunTopocentricGreenwichHourAngle = $sn->sunTopocentricGreenwichHourAngle(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev
        );
        $sunTopocentricLocalHourAngle = $sn->sunTopocentricLocalHourAngel($sunsetJD, $deltaT, $gLon, $gLat, $elev);

        // Data Bulan Geosentris
        // CATATAN: opsi "true"/"apparent" (huruf kecil) tidak cocok dengan "True"/"Appa" di MoonLongitude/MoonLatitude,
        // sehingga longitudeTrue & latitudeTrue sebenarnya bernilai apparent (cabang default) — sama dengan Dart.
        // Opsi `koreksiTrue` memakai "True" agar nilainya geometris.
        $optTrue = $koreksiTrue ? 'True' : 'true';
        $moonGeocentricLongitudeTrue = $ml->moonGeocentricLongitude($sunsetJD, $deltaT, $optTrue);
        $moonGeocentricLongitudeApparent = $ml->moonGeocentricLongitude($sunsetJD, $deltaT, 'apparent');
        $moonGeocentricLatitudeTrue = $mb->moonGeocentricLatitude($sunsetJD, $deltaT, $optTrue);
        $moonGeocentricLatitudeApparent = $mb->moonGeocentricLatitude($sunsetJD, $deltaT, 'apparent');

        $moonGeocentricRightAscension = $mo->moonGeocentricRightAscension($sunsetJD, $deltaT);
        $moonGeocentricDeclination = $mo->moonGeocentricDeclination($sunsetJD, $deltaT);

        $moonGeocentricGreenwichHourAngle = $mo->moonGeocentricGreenwichHourAngle($sunsetJD, $deltaT);

        $moonGeocentricLocalHourAngle = $mo->moonGeocentricLocalHourAngel($sunsetJD, $deltaT, $gLon);

        $moonGeocentricAzimuth = $mo->moonGeocentricAzimuth($sunsetJD, $deltaT, $gLon, $gLat);
        $moonGeocentricAltitude = $mo->moonGeocentricAltitude($sunsetJD, $deltaT, $gLon, $gLat);

        $moonGeocentricDistanceAU = $md->moonGeocentricDistance($sunsetJD, $deltaT, 'AU');
        $moonGeocentricDistanceKM = $md->moonGeocentricDistance($sunsetJD, $deltaT, 'KM');
        $moonGeocentricDistanceER = $md->moonGeocentricDistance($sunsetJD, $deltaT, 'ER');

        $moonGeocentricSemidiameter = $mo->moonGeocentricSemidiameter($sunsetJD, $deltaT);
        $moonEquatorialHorizontalParallax = $mo->moonEquatorialHorizontalParallax($sunsetJD, $deltaT);

        $moonGeocentricPhaseAngle = $mo->moonGeocentricPhaseAngle($sunsetJD, $deltaT);
        $moonGeocentricDiskIlluminatedFraction = $mo->moonGeocentricDiskIlluminatedFraction($sunsetJD, $deltaT);

        $moonGeocentricBrightLimbAngle = $mo->moonGeocentricBrightLimbAngle($sunsetJD, $deltaT);

        // Data Bulan Toposentris
        $moonTopocentricLongitudeApparent = $mo->moonTopocentricLongitude($sunsetJD, $deltaT, $gLon, $gLat, $elev);
        $moonTopocentricLatitudeApparent = $mo->moonTopocentricLatitude($sunsetJD, $deltaT, $gLon, $gLat, $elev);

        $moonTopocentricRightAscension = $mo->moonTopocentricRightAscension($sunsetJD, $deltaT, $gLon, $gLat, $elev);

        $moonTopocentricDeclination = $mo->moonTopocentricDeclination($sunsetJD, $deltaT, $gLon, $gLat, $elev);

        $moonTopocentricGreenwichHourAngle = $mo->moonTopocentricGreenwichHourAngle(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev
        );

        $moonTopocentricLocalHourAngle = $mo->moonTopocentricLocalHourAngel($sunsetJD, $deltaT, $gLon, $gLat, $elev);

        $moonTopocentricSemidiameter = $mo->moonTopocentricSemidiameter($sunsetJD, $deltaT, $gLon, $gLat, $elev);

        $moonTopocentricPhaseAngle = $mo->moonTopocentricPhaseAngle($sunsetJD, $deltaT, $gLon, $gLat, $elev);
        $moonTopocentricDiskIlluminatedFraction = $mo->moonTopocentricDiskIlluminatedFraction(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev
        );
        $moonTopocentricBrightLimbAngle = $mo->moonTopocentricBrightLimbAngle($sunsetJD, $deltaT, $gLon, $gLat, $elev);

        $moonTopocentricAzimuth = $mo->moonTopocentricAzimuth($sunsetJD, $deltaT, $gLon, $gLat, $elev);

        $moonTopocentricAltitudeAirlessUpper = $mo->moonTopocentricAltitude(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htu'
        );
        $moonTopocentricAltitudeAirlessCenter = $mo->moonTopocentricAltitude(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htc'
        );
        $moonTopocentricAltitudeAirlessLower = $mo->moonTopocentricAltitude(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htl'
        );
        $moonTopocentricAltitudeApparentsUpper = $mo->moonTopocentricAltitude(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htau'
        );
        $moonTopocentricAltitudeApparentCenter = $mo->moonTopocentricAltitude(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htac'
        );
        $moonTopocentricAltitudeApparentLower = $mo->moonTopocentricAltitude(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htal'
        );
        $moonTopocentricAltitudeObserveredUpper = $mo->moonTopocentricAltitude(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htou'
        );
        $moonTopocentricAltitudeObserveredCenter = $mo->moonTopocentricAltitude(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htoc'
        );
        $moonTopocentricAltitudeObserveredLower = $mo->moonTopocentricAltitude(
            $sunsetJD,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htol'
        );

        $elongGeo = $mo->moonSunGeocentricElongation($sunsetJD, $deltaT);

        $elongTopo = $mo->moonSunTopocentricElongation($sunsetJD, $deltaT, $gLon, $gLat, $elev);


        $relAltGeo = $moonGeocentricAltitude + abs($sunGeocentricAltitude);

        $relAltTopo = $moonTopocentricAltitudeAirlessCenter + abs($sunTopocentricAltitudeAirlessCenter);

        $crescentGeo = $mo->moonGeocentricSemidiameter($sunsetJD, $deltaT) * (1 - cos($mf->rad($elongGeo)));

        $crescentTopo =
            $mo->moonTopocentricSemidiameter($sunsetJD, $deltaT, $gLon, $gLat, $elev) * (1 - cos($mf->rad($elongTopo)));

        $qOdeh =
            $relAltTopo
            - (-0.1018 * ($crescentTopo * 60) ** 3
                + 0.7319 * ($crescentTopo * 60) ** 2
                - 6.3226 * ($crescentTopo * 60)
                + 7.1651);

        $bestTime = null;

        if ($moonsetJD !== null) {
            $bestTime = self::parseFloat($jd->jdkm($sunsetJD, $tmZn, 'JAMDES')) + (4 / 9) * (($moonsetJD - $sunsetJD)
                * 24.0);
        }

        // ===================
        // KRITERIA
        // ===================

        $imkanMabimsStatus = $moonTopocentricAltitudeObserveredCenter >= 3.0 && $elongGeo >= 6.4 ? 1.0 : 2.0;

        $imkanTurkiStatus = $moonGeocentricAltitude >= 5.0 && $elongGeo >= 8 ? 1.0 : 2.0;

        $wujudHilalStatus = $moonTopocentricAltitudeObserveredUpper > 0.0 ? 1.0 : 2.0;

        return new HisabAwalBulanResult(
            jd: $sunsetJD,
            deltaT: $deltaT,
            geojdIjtimak: $geojdIjtimak2,
            topojdIjtimak: $topojdIjtimak,
            sunsetJD: $sunsetJD,
            moonsetJD: $moonsetJD,
            imkanMabimsStatus: $imkanMabimsStatus,
            imkanTurkiStatus: $imkanTurkiStatus,
            wujudHilalStatus: $wujudHilalStatus,
            // SUN GEO
            sunGeo: new SunDataGeo(
                longitudeTrue: $sunGeocentricLongitudeTrue,
                longitudeApparent: $sunGeocentricLongitudeApparent,
                latitudeTrue: $sunGeocentricLatitudeTrue,
                latitudeApparent: $sunGeocentricLatitudeApparent,
                rightAscension: $sunGeocentricRightAscension,
                declination: $sunGeocentricDeclination,
                greenwichApparentSiderealTime: $greenwichApparentSiderealTime,
                localApparentSiderealTime: $localApparentSiderealTime,
                greenwichHourAngle: $sunGeocentricGreenwichHourAngle,
                localHourAngle: $sunGeocentricLocalHourAngle,
                distanceAU: $sunGeocentricDistanceAU,
                distanceKm: $sunGeocentricDistanceKM,
                distanceER: $sunGeocentricDistanceER,
                semidiameter: $sunGeocentricSemidiameter,
                horizontalParallax: $sunEquatorialHorizontalParallax,
                azimuth: $sunGeocentricAzimuth,
                altitude: $sunGeocentricAltitude,
            ),
            // SUN TOPO
            sunTopo: new SunDataTopo(
                longitudeApparent: $sunTopocentricLongitudeApparent,
                latitudeApparent: $sunTopocentricLatitudeTrue,
                rightAscension: $sunTopocentricRightAscension,
                declination: $sunTopocentricDeclination,
                semidiameter: $sunTopocentricSemidiameter,
                greenwichHourAngle: $sunTopocentricGreenwichHourAngle,
                localHourAngle: $sunTopocentricLocalHourAngle,
                azimuth: $sunTopocentricAzimuth,
                altitudeAirlessUpper: $sunTopocentricAltitudeAirlessUpper,
                altitudeAirlessCenter: $sunTopocentricAltitudeAirlessCenter,
                altitudeAirlessLower: $sunTopocentricAltitudeAirlessLower,
                altitudeApparentUpper: $sunTopocentricAltitudeApparentsUpper,
                altitudeApparentCenter: $sunTopocentricAltitudeApparentCenter,
                altitudeApparentLower: $sunTopocentricAltitudeApparentLower,
                altitudeObserveredUpper: $sunTopocentricAltitudeObserveredUpper,
                altitudeObserveredCenter: $sunTopocentricAltitudeObserveredCenter,
                altitudeObserveredLower: $sunTopocentricAltitudeObserveredLower,
            ),
            // MOON GEO
            moonGeo: new MoonDataGeo(
                longitudeTrue: $moonGeocentricLongitudeTrue,
                longitudeApparent: $moonGeocentricLongitudeApparent,
                latitudeTrue: $moonGeocentricLatitudeTrue,
                latitudeApparent: $moonGeocentricLatitudeApparent,
                rightAscension: $moonGeocentricRightAscension,
                declination: $moonGeocentricDeclination,
                distanceAU: $moonGeocentricDistanceAU,
                distanceKm: $moonGeocentricDistanceKM,
                distanceER: $moonGeocentricDistanceER,
                greenwichHourAngle: $moonGeocentricGreenwichHourAngle,
                localHourAngle: $moonGeocentricLocalHourAngle,
                horizontalParallax: $moonEquatorialHorizontalParallax,
                semidiameter: $moonGeocentricSemidiameter,
                azimuth: $moonGeocentricAzimuth,
                altitude: $moonGeocentricAltitude,
                phaseAngle: $moonGeocentricPhaseAngle,
                diskIlluminationFraction: $moonGeocentricDiskIlluminatedFraction,
                brightLimbAngle: $moonGeocentricBrightLimbAngle,
            ),
            // MOON TOPO
            moonTopo: new MoonDataTopo(
                longitudeApparent: $moonTopocentricLongitudeApparent,
                latitudeApparent: $moonTopocentricLatitudeApparent,
                rightAscension: $moonTopocentricRightAscension,
                declination: $moonTopocentricDeclination,
                greenwichHourAngle: $moonTopocentricGreenwichHourAngle,
                localHourAngle: $moonTopocentricLocalHourAngle,
                // CATATAN: memakai paralaks horizontal geosentrik — sama dengan Dart.
                horizontalParallax: $moonEquatorialHorizontalParallax,
                semidiameter: $moonTopocentricSemidiameter,
                azimuth: $moonTopocentricAzimuth,
                altitudeAirlessUpper: $moonTopocentricAltitudeAirlessUpper,
                altitudeAirlessCenter: $moonTopocentricAltitudeAirlessCenter,
                altitudeAirlessLower: $moonTopocentricAltitudeAirlessLower,
                altitudeApparentUpper: $moonTopocentricAltitudeApparentsUpper,
                altitudeApparentCenter: $moonTopocentricAltitudeApparentCenter,
                altitudeApparentLower: $moonTopocentricAltitudeApparentLower,
                altitudeObservedUpper: $moonTopocentricAltitudeObserveredUpper,
                altitudeObservedCenter: $moonTopocentricAltitudeObserveredCenter,
                altitudeObservedLower: $moonTopocentricAltitudeObserveredLower,
                phaseAngle: $moonTopocentricPhaseAngle,
                diskIlluminationFraction: $moonTopocentricDiskIlluminatedFraction,
                brightLimbAngle: $moonTopocentricBrightLimbAngle,
            ),
            // HILAL DATA
            hilal: new HilalData(
                elongationGeo: $elongGeo,
                elongationTopo: $elongTopo,
                crescentWidthGeo: $crescentGeo,
                crescentWidthTopo: $crescentTopo,
                relativeAltitudeGeo: $relAltGeo,
                relativeAltitudeTopo: $relAltTopo,
                qOdeh: $qOdeh,
                bestTime: $bestTime,
                imkanMabimsStatus: $imkanMabimsStatus,
                imkanTurkiStatus: $imkanTurkiStatus,
                wujudHilalStatus: $wujudHilalStatus,
            ),
        );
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
