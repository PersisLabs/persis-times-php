<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Service;

/** Port `Lokasi` (calendar_service.dart): titik acuan hisab MABIMS. */
final class Lokasi
{
    public function __construct(
        public readonly float $gLat,
        public readonly float $gLon,
        public readonly float $tmZn,
    ) {
    }
}
