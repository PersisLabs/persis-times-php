<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\Moon;

/** Port `MoonDataGeo` (persis_times/lib/src/model/moon/moon_data_geo.dart). Data geosentrik Bulan. */
final class MoonDataGeo
{
    public function __construct(
        public float $longitudeTrue,
        public float $longitudeApparent,
        public float $latitudeTrue,
        public float $latitudeApparent,

        public float $rightAscension,
        public float $declination,

        public float $distanceAU,
        public float $distanceKm,
        public float $distanceER,

        public float $greenwichHourAngle,
        public float $localHourAngle,
        public float $horizontalParallax,
        public float $semidiameter,

        public float $azimuth,
        public float $altitude,

        public float $phaseAngle,
        public float $diskIlluminationFraction,
        public float $brightLimbAngle,
    ) {
    }
}
