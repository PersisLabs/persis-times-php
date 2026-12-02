<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Nilai acuan diagram Kurva Visibilitas (rata-rata lokasi). */
final class KurvaRefs
{
    public function __construct(
        public readonly float $sunAlt,
        public readonly float $sunMari,
        public readonly float $delta,
        public readonly float $moonSd,
        public readonly float $sunSd,
    ) {
    }
}
