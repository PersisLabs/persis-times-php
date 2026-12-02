<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\Qibla;

/** Port `QiblaResult` (persis_times/lib/src/model/qibla/qibla_result.dart). */
final class QiblaResult
{
    public function __construct(
        public readonly float $arahSpherical,
        public readonly float $arahEllipsoid,
        public readonly float $arahVincenty,
        public readonly float $jarakSphericalKm,
        public readonly float $jarakEllipsoidKm,
        public readonly float $jarakVincentyKm,
        public readonly ?float $bayangan1,
        public readonly ?float $bayangan2,
        public readonly QiblaEventResult $rashdul1,
        public readonly QiblaEventResult $rashdul2,
        public readonly QiblaEventResult $antipoda1,
        public readonly QiblaEventResult $antipoda2,
    ) {
    }
}
