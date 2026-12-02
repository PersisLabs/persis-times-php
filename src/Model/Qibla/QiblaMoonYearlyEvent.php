<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\Qibla;

/** Port `QiblaMoonYearlyEvent` (persis_times/lib/src/model/qibla/qibla_moon_yearly_result.dart). */
final class QiblaMoonYearlyEvent
{
    public function __construct(
        public readonly float $tahun,
        /** @var list<QiblaEventResult> */
        public readonly array $events,
    ) {
    }
}
