<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Service;

/** Port `Lokasi2` (calendar_service.dart): titik acuan hisab Turki/KHGT. */
final class Lokasi2
{
    public function __construct(
        public readonly float $gLat,
        public readonly float $gLon,
        public readonly float $tmZn,
    ) {
    }
}
