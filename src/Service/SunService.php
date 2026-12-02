<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Service;

use PersisLabs\PersisTimes\Core\Astronomy\DynamicalTime;
use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Astronomy\SunFunction;
use PersisLabs\PersisTimes\Model\Sun\SunResult;

/** Port `SunService` (persis_times/lib/src/service/sun_service.dart): ephemeris Matahari. */
class SunService
{
    private readonly JulianDay $_julianDay;
    private readonly DynamicalTime $_dynamicalTime;
    private readonly SunFunction $_sunData;

    public function __construct()
    {
        $this->_julianDay = new JulianDay();
        $this->_dynamicalTime = new DynamicalTime();
        $this->_sunData = new SunFunction();
    }

    /**
     * Opsi TS `EphemerisCalculateOptions` → parameter bernama.
     *
     * @param float $temp Suhu (°C).
     * @param float $pres Tekanan udara (mbar).
     * @param ?float $deltaTOverride ΔT (detik) pengganti; bila tidak diisi dihitung dari `DynamicalTime::deltaT`.
     */
    public function calculate(
        float $tglM,
        float $blnM,
        float $thnM,
        float $jam,
        float $menit,
        float $detik,
        float $gLon,
        float $gLat,
        float $elev,
        float $tmZn,
        float $temp,
        float $pres,
        ?float $deltaTOverride = null,
    ): SunResult {
        $jamDes = $jam + $menit / 60.0 + $detik / 3600.0;

        $jd = $this->_julianDay->kmjd($tglM, $blnM, $thnM, $jamDes, $tmZn);
        $dt = $deltaTOverride ?? $this->_dynamicalTime->deltaT($jd);
        $s = $this->_sunData;

        return new SunResult(
            jd: $jd,
            deltaT: $dt,

            // ── GEOSENTRIK ──
            geoLongitudeTrue: $s->sunGeocentricLongitude($jd, $dt, 'True'),
            geoLongitudeApparent: $s->sunGeocentricLongitude($jd, $dt, 'Appa'),
            geoLatitudeTrue: $s->sunGeocentricLatitude($jd, $dt),
            // CATATAN: Dart mengisi lintang apparent dengan nilai yang sama dengan lintang true.
            geoLatitudeApparent: $s->sunGeocentricLatitude($jd, $dt),
            geoDistanceKm: $s->sunGeocentricDistance($jd, $dt, 'KM'),
            geoDistanceAu: $s->sunGeocentricDistance($jd, $dt, 'AU'),
            geoDistanceEr: $s->sunGeocentricDistance($jd, $dt, 'ER'),
            geoRightAscensionApparent: $s->sunGeocentricRightAscension($jd, $dt),
            geoDeclinationApparent: $s->sunGeocentricDeclination($jd, $dt),
            geoGreenwichHourAngleApparent: $s->sunGeocentricGreenwichHourAngle($jd, $dt),
            geoLocalHourAngleApparent: $s->sunGeocentricLocalHourAngle($jd, $dt, $gLon),
            geoAzimuthApparent: $s->sunGeocentricAzimuth($jd, $dt, $gLon, $gLat),
            geoAltitudeApparent: $s->sunGeocentricAltitude($jd, $dt, $gLon, $gLat),
            geoHorizontalParallax: $s->sunEquatorialHorizontalParallax($jd, $dt),
            geoSemidiameter: $s->sunGeocentricSemidiameter($jd, $dt),

            // ── TOPOSENTRIK ──
            topoLongitudeApparent: $s->sunTopocentricLongitude($jd, $dt, $gLon, $gLat, $elev),
            topoLatitudeApparent: $s->sunTopocentricLatitude($jd, $dt, $gLon, $gLat, $elev),
            topoRightAscensionApparent: $s->sunTopocentricRightAscension($jd, $dt, $gLon, $gLat, $elev),
            topoDeclinationApparent: $s->sunTopocentricDeclination($jd, $dt, $gLon, $gLat, $elev),
            topoGreenwichHourAngleApparent: $s->sunTopocentricGreenwichHourAngle($jd, $dt, $gLon, $gLat, $elev),
            topoLocalHourAngleApparent: $s->sunTopocentricLocalHourAngel($jd, $dt, $gLon, $gLat, $elev),
            topoSemidiameterApparent: $s->sunTopocentricSemidiameter($jd, $dt, $gLon, $gLat, $elev),
            topoAzimuthApparent: $s->sunTopocentricAzimuth($jd, $dt, $gLon, $gLat, $elev),

            // Tanpa atmosfer
            topoAltitudeUpperAirless: $s->sunTopocentricAltitude($jd, $dt, $gLon, $gLat, $elev, $pres, $temp, 'htu'),
            topoAltitudeCenterAirless: $s->sunTopocentricAltitude($jd, $dt, $gLon, $gLat, $elev, $pres, $temp, 'htc'),
            topoAltitudeLowerAirless: $s->sunTopocentricAltitude($jd, $dt, $gLon, $gLat, $elev, $pres, $temp, 'htl'),

            // Apparent
            topoAltitudeUpperApparent: $s->sunTopocentricAltitude($jd, $dt, $gLon, $gLat, $elev, $pres, $temp, 'htau'),
            topoAltitudeCenterApparent: $s->sunTopocentricAltitude($jd, $dt, $gLon, $gLat, $elev, $pres, $temp, 'htac'),
            topoAltitudeLowerApparent: $s->sunTopocentricAltitude($jd, $dt, $gLon, $gLat, $elev, $pres, $temp, 'htal'),

            // Observed
            topoAltitudeUpperObserved: $s->sunTopocentricAltitude($jd, $dt, $gLon, $gLat, $elev, $pres, $temp, 'htou'),
            topoAltitudeCenterObserved: $s->sunTopocentricAltitude($jd, $dt, $gLon, $gLat, $elev, $pres, $temp, 'htoc'),
            topoAltitudeLowerObserved: $s->sunTopocentricAltitude($jd, $dt, $gLon, $gLat, $elev, $pres, $temp, 'htol'),

            equationOfTime: $s->equationOfTime($jd, $dt),
        );
    }
}
