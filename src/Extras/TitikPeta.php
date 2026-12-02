<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Titik peta `{lat, lon}` (derajat). */
final class TitikPeta
{
    public function __construct(
        public readonly float $lat,
        public readonly float $lon,
    ) {
    }
}
