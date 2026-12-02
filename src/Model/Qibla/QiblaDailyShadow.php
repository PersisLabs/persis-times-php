<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\Qibla;

/** Port `QiblaDailyShadow` (persis_times/lib/src/model/qibla/qibla_daily_result.dart). */
final class QiblaDailyShadow
{
    public function __construct(
        public readonly string $tanggal,
        public readonly float $bayangan1,
        public readonly float $bayangan2,
    ) {
    }
}
