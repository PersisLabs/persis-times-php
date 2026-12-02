<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\Sun;

/** Port `SunResult` (persis_times/lib/src/model/sun/sun_result.dart). Hasil `SunService.calculate`. */
final class SunResult
{
    public function __construct(
        public float $jd,
        public float $deltaT,

        // ── GEOSENTRIK ──
        public float $geoLongitudeTrue,
        public float $geoLongitudeApparent,
        public float $geoLatitudeTrue,
        public float $geoLatitudeApparent,

        public float $geoDistanceKm,
        public float $geoDistanceAu,
        public float $geoDistanceEr,

        public float $geoRightAscensionApparent,
        public float $geoDeclinationApparent,

        public float $geoGreenwichHourAngleApparent,
        public float $geoLocalHourAngleApparent,

        public float $geoAzimuthApparent,
        public float $geoAltitudeApparent,

        public float $geoHorizontalParallax,
        public float $geoSemidiameter,

        public float $equationOfTime,

        // ── TOPOSENTRIK ──
        public float $topoLongitudeApparent,
        public float $topoLatitudeApparent,
        public float $topoRightAscensionApparent,
        public float $topoDeclinationApparent,
        public float $topoGreenwichHourAngleApparent,
        public float $topoLocalHourAngleApparent,
        public float $topoSemidiameterApparent,
        public float $topoAzimuthApparent,

        // Tinggi toposentrik tanpa atmosfer
        public float $topoAltitudeUpperAirless,
        public float $topoAltitudeCenterAirless,
        public float $topoAltitudeLowerAirless,

        // Tinggi toposentrik apparent
        public float $topoAltitudeUpperApparent,
        public float $topoAltitudeCenterApparent,
        public float $topoAltitudeLowerApparent,

        // Tinggi toposentrik observed
        public float $topoAltitudeUpperObserved,
        public float $topoAltitudeCenterObserved,
        public float $topoAltitudeLowerObserved,
    ) {
    }
}
