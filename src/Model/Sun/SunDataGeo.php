<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\Sun;

/** Port `SunDataGeo` (persis_times/lib/src/model/sun/sun_data_geo.dart). Data geosentrik Matahari. */
final class SunDataGeo
{
    public function __construct(
        public float $longitudeTrue,
        public float $longitudeApparent,
        public float $latitudeTrue,
        public float $latitudeApparent,

        public float $rightAscension,
        public float $declination,

        public float $greenwichApparentSiderealTime,
        public float $localApparentSiderealTime,

        public float $greenwichHourAngle,
        public float $localHourAngle,

        public float $azimuth,
        public float $altitude,

        public float $distanceAU,
        public float $distanceKm,
        public float $distanceER,

        public float $semidiameter,
        public float $horizontalParallax,
    ) {
    }
}
