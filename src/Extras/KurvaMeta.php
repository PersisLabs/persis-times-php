<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Metadata judul diagram Kurva Visibilitas. */
final class KurvaMeta
{
    public function __construct(
        public readonly string $bulan,
        public readonly string $ijtimakDate,
        public readonly string $ijtimakTime,
        public readonly string $hitungDate,
    ) {
    }
}
