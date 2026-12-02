<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\Qibla;

/** Port `QiblaYearlyEvent` (persis_times/lib/src/model/qibla/qibla_yearly_result.dart). */
final class QiblaYearlyEvent
{
    public function __construct(
        public readonly float $tahun,
        public readonly QiblaEventResult $event1,
        public readonly QiblaEventResult $event2,
    ) {
    }
}
