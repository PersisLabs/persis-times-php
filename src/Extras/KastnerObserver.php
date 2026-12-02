<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Lokasi pengamat. `lon` timur positif, `lat` utara positif (derajat desimal). `name` format VB "NEGARA Kota". */
final class KastnerObserver
{
    public function __construct(
        public readonly string $name,
        public readonly float $lat,
        public readonly float $lon,
        public readonly float $elev = 0,
        public readonly float $tz = 7,
        public readonly float $temp = 10,
        public readonly float $pres = 1010,
    ) {
    }
}
