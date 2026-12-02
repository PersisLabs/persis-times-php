<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\AwalBulan;

/** Port `PetaVisibilitasHilalResult` (persis_times/lib/src/model/awal_bulan/peta_visibilitas_hilal_result.dart). */
final class PetaVisibilitasHilalResult
{
    public function __construct(
        public readonly float $geojdIjtimak,
        public readonly float $sunsetJD,
        public readonly float $elongGeo,
        public readonly float $elongasi,
        public readonly float $arcv,
        public readonly float $daz,
        public readonly float $crescentWidth,
        public readonly float $moonAltitude,
        public readonly float $moonTopoAltitudeObsCenter,
        public readonly float $moonGeoAltitude,
        public readonly float $moonLowerLimbAltitude,
        public readonly float $qOdeh,
        public readonly string $zonaOdeh,
        public readonly float $wPrime,
        public readonly float $qYallop,
        public readonly string $zonaYallop,
        public readonly float $dalt1,
        public readonly float $dalt2,
        public readonly string $saaoStatus,
        public readonly float $maunderMinimum,
        public readonly bool $maunderVisible,
        public readonly float $bruinMinimum,
        public readonly bool $bruinVisible,
        public readonly bool $mabimsVisible,
        public readonly string $mabimsStatus,
        public readonly bool $turkiVisible,
        public readonly string $turkiStatus,
    ) {
    }
}
