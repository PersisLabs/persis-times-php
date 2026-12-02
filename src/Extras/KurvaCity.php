<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Lokasi input Kurva Visibilitas. `elev` default 0, `tz` default 7 (WIB) bila `null`. */
final class KurvaCity
{
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $prov,
        public readonly float $lat,
        public readonly float $lon,
        public readonly ?float $elev = null,
        public readonly ?float $tz = null,
    ) {
    }
}
