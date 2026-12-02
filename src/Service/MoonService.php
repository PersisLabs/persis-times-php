<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Service;

use PersisLabs\PersisTimes\Core\Astronomy\DynamicalTime;
use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Astronomy\MoonDistance;
use PersisLabs\PersisTimes\Core\Astronomy\MoonFunction;
use PersisLabs\PersisTimes\Core\Astronomy\MoonLatitude;
use PersisLabs\PersisTimes\Core\Astronomy\MoonLongitude;
use PersisLabs\PersisTimes\Model\Moon\MoonResult;

/** Port `MoonService` (persis_times/lib/src/service/moon_service.dart): ephemeris Bulan. */
class MoonService
{
    private readonly JulianDay $julianDay;
    private readonly DynamicalTime $dynamicalTime;
    private readonly MoonLongitude $moonLon;
    private readonly MoonLatitude $moonLat;
    private readonly MoonDistance $moonDis;
    private readonly MoonFunction $moonData;

    public function __construct()
    {
        $this->julianDay = new JulianDay();
        $this->dynamicalTime = new DynamicalTime();
        $this->moonLon = new MoonLongitude();
        $this->moonLat = new MoonLatitude();
        $this->moonDis = new MoonDistance();
        $this->moonData = new MoonFunction();
    }

    /** Opsi TS `EphemerisCalculateOptions` → parameter bernama (lihat {@see SunService::calculate()}). */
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
    ): MoonResult {
        $jamDes = $jam + $menit / 60.0 + $detik / 3600.0;

        $jd = $this->julianDay->kmjd($tglM, $blnM, $thnM, $jamDes, $tmZn);
        $dt = $deltaTOverride ?? $this->dynamicalTime->deltaT($jd);
        $m = $this->moonData;

        $moonSet = $m->moonTransitRiseSet($tglM, $blnM, $thnM, $gLon, $gLat, $elev, $tmZn, 'SET', 2);
        $moonRise = $m->moonTransitRiseSet($tglM, $blnM, $thnM, $gLon, $gLat, $elev, $tmZn, 'RISE', 2);
        $moonTransit = $m->moonTransitRiseSet($tglM, $blnM, $thnM, $gLon, $gLat, $elev, $tmZn, 'TRANSIT', 2);

        $moonRiseJD =
            $moonRise != 0.0 ? $this->julianDay->kmjd($tglM, $blnM, $thnM, 0.0, 0.0) + ($moonRise - $tmZn) / 24.0
                : null;

        $moonTransitJD =
            $moonTransit != 0.0 ? $this->julianDay->kmjd($tglM, $blnM, $thnM, 0.0, 0.0) + ($moonTransit - $tmZn) / 24.0
                : null;

        $moonSetJD =
            $moonSet != 0.0 ? $this->julianDay->kmjd($tglM, $blnM, $thnM, 0.0, 0.0) + ($moonSet - $tmZn) / 24.0 : null;

        return new MoonResult(
            jd: $jd,
            deltaT: $dt,
            // ── GEOSENTRIK ──
            geoLongitudeTrue: $this->moonLon->moonGeocentricLongitude($jd, $dt, 'True'),
            geoLongitudeApparent: $this->moonLon->moonGeocentricLongitude($jd, $dt, 'Appa'),
            geoLatitudeTrue: $this->moonLat->moonGeocentricLatitude($jd, $dt, 'True'),
            geoLatitudeApparent: $this->moonLat->moonGeocentricLatitude($jd, $dt, 'Appa'),
            geoDistanceKm: $this->moonDis->moonGeocentricDistance($jd, $dt, 'KM'),
            geoDistanceAu: $this->moonDis->moonGeocentricDistance($jd, $dt, 'AU'),
            geoDistanceEr: $this->moonDis->moonGeocentricDistance($jd, $dt, 'ER'),
            geoRightAscensionApparent: $m->moonGeocentricRightAscension($jd, $dt),
            geoDeclinationApparent: $m->moonGeocentricDeclination($jd, $dt),
            geoGreenwichHourAngleApparent: $m->moonGeocentricGreenwichHourAngle($jd, $dt),
            geoLocalHourAngleApparent: $m->moonGeocentricLocalHourAngel($jd, $dt, $gLon),
            geoAzimuthApparent: $m->moonGeocentricAzimuth($jd, $dt, $gLon, $gLat),
            geoAltitudeApparent: $m->moonGeocentricAltitude($jd, $dt, $gLon, $gLat),
            geoHorizontalParallax: $m->moonEquatorialHorizontalParallax($jd, $dt),
            geoSemidiameter: $m->moonGeocentricSemidiameter($jd, $dt),
            geoPhaseAngle: $m->moonGeocentricPhaseAngle($jd, $dt),
            geoIlluminatedFraction: $m->moonGeocentricDiskIlluminatedFraction($jd, $dt),
            geoBrightLimbAngle: $m->moonGeocentricBrightLimbAngle($jd, $dt),
            geoSunElongation: $m->moonSunGeocentricElongation($jd, $dt),
            // ── TOPOSENTRIK ──
            topoLongitudeApparent: $m->moonTopocentricLongitude($jd, $dt, $gLon, $gLat, $elev),
            topoLatitudeApparent: $m->moonTopocentricLatitude($jd, $dt, $gLon, $gLat, $elev),
            topoRightAscensionApparent: $m->moonTopocentricRightAscension($jd, $dt, $gLon, $gLat, $elev),
            topoDeclinationApparent: $m->moonTopocentricDeclination($jd, $dt, $gLon, $gLat, $elev),
            topoGreenwichHourAngleApparent: $m->moonTopocentricGreenwichHourAngle($jd, $dt, $gLon, $gLat, $elev),
            topoLocalHourAngleApparent: $m->moonTopocentricLocalHourAngel($jd, $dt, $gLon, $gLat, $elev),
            topoSemidiameterApparent: $m->moonTopocentricSemidiameter($jd, $dt, $gLon, $gLat, $elev),
            topoPhaseAngleApparent: $m->moonTopocentricPhaseAngle($jd, $dt, $gLon, $gLat, $elev),
            topoIlluminatedFractionApparent: $m->moonTopocentricDiskIlluminatedFraction($jd, $dt, $gLon, $gLat, $elev),
            topoBrightLimbAngleApparent: $m->moonTopocentricBrightLimbAngle($jd, $dt, $gLon, $gLat, $elev),
            topoAzimuthApparent: $m->moonTopocentricAzimuth($jd, $dt, $gLon, $gLat, $elev),
            // Tanpa atmosfer
            topoAltitudeUpperAirless: $m->moonTopocentricAltitude($jd, $dt, $gLon, $gLat, $elev, $pres, $temp, 'htu'),
            topoAltitudeCenterAirless: $m->moonTopocentricAltitude($jd, $dt, $gLon, $gLat, $elev, $pres, $temp, 'htc'),
            topoAltitudeLowerAirless: $m->moonTopocentricAltitude($jd, $dt, $gLon, $gLat, $elev, $pres, $temp, 'htl'),
            // Apparent
            topoAltitudeUpperApparent: $m->moonTopocentricAltitude($jd, $dt, $gLon, $gLat, $elev, $pres, $temp, 'htau'),
            topoAltitudeCenterApparent: $m->moonTopocentricAltitude(
                $jd,
                $dt,
                $gLon,
                $gLat,
                $elev,
                $pres,
                $temp,
                'htac'
            ),
            topoAltitudeLowerApparent: $m->moonTopocentricAltitude($jd, $dt, $gLon, $gLat, $elev, $pres, $temp, 'htal'),
            // Observed
            topoAltitudeUpperObserved: $m->moonTopocentricAltitude($jd, $dt, $gLon, $gLat, $elev, $pres, $temp, 'htou'),
            topoAltitudeCenterObserved: $m->moonTopocentricAltitude(
                $jd,
                $dt,
                $gLon,
                $gLat,
                $elev,
                $pres,
                $temp,
                'htoc'
            ),
            topoAltitudeLowerObserved: $m->moonTopocentricAltitude($jd, $dt, $gLon, $gLat, $elev, $pres, $temp, 'htol'),
            topoSunElongationApparent: $m->moonSunTopocentricElongation($jd, $dt, $gLon, $gLat, $elev),
            jdMoonRise: $moonRiseJD,
            jdMoonTransit: $moonTransitJD,
            jdMoonSet: $moonSetJD,
        );
    }
}
