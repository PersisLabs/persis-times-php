<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\Sun;

/** Port `SunDataTopo` (persis_times/lib/src/model/sun/sun_data_topo.dart). Data toposentrik Matahari. */
final class SunDataTopo
{
    public function __construct(
        public float $longitudeApparent,
        public float $latitudeApparent,

        public float $rightAscension,
        public float $declination,

        public float $azimuth,

        public float $altitudeAirlessUpper,
        public float $altitudeAirlessCenter,
        public float $altitudeAirlessLower,

        public float $altitudeApparentUpper,
        public float $altitudeApparentCenter,
        public float $altitudeApparentLower,

        // CATATAN: ejaan "Observered" dipertahankan sesuai Dart.
        public float $altitudeObserveredUpper,
        public float $altitudeObserveredCenter,
        public float $altitudeObserveredLower,

        public float $semidiameter,

        public float $greenwichHourAngle,
        public float $localHourAngle,
    ) {
    }
}
