<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\Moon;

/** Port `MoonDataTopo` (persis_times/lib/src/model/moon/moon_data_topo.dart). Data toposentrik Bulan. */
final class MoonDataTopo
{
    public function __construct(
        public float $longitudeApparent,
        public float $latitudeApparent,

        public float $rightAscension,
        public float $declination,

        public float $greenwichHourAngle,
        public float $localHourAngle,
        public float $horizontalParallax,
        public float $semidiameter,

        public float $azimuth,

        public float $altitudeAirlessUpper,
        public float $altitudeAirlessCenter,
        public float $altitudeAirlessLower,

        public float $altitudeApparentUpper,
        public float $altitudeApparentCenter,
        public float $altitudeApparentLower,

        public float $altitudeObservedUpper,
        public float $altitudeObservedCenter,
        public float $altitudeObservedLower,

        public float $phaseAngle,
        public float $diskIlluminationFraction,
        public float $brightLimbAngle,
    ) {
    }
}
