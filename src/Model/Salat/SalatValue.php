<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\Salat;

/** Port `SalatValue` (persis_times/lib/src/model/salat/salat_value.dart). */
final class SalatValue
{
    public function __construct(
        /** Jam desimal waktu lokal; `null` bila tidak ada waktu. */
        public readonly ?float $time,
        public readonly SalatStatus $status,
    ) {
    }

    public function isNormal(): bool
    {
        return $this->status === SalatStatus::normal;
    }
}
