<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\Qibla;

/**
 * Port `QiblaEventResult` (persis_times/lib/src/model/qibla/qibla_event_result.dart). Satu peristiwa rashdul kiblat /
 * antipoda Ka'bah.
 */
final class QiblaEventResult
{
    public function __construct(
        public readonly float $jd,
        public readonly float $jamDes,
        public readonly float $tinggi,
        public readonly float $deklinasi,
    ) {
    }
}
