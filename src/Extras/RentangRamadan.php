<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Hasil {@see RamadanHelper::rentang()}: CJDN 1 Ramadan (awal) dan 1 Syawal (akhir, eksklusif). */
final class RentangRamadan
{
    public function __construct(
        public readonly float $awal,
        public readonly float $akhir,
    ) {
    }
}
