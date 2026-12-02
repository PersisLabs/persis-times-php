<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Satu peristiwa fase Bulan (`MoonPhaseEvent`). Tanggal & jam dalam waktu lokal `tmZn`. */
final class MoonPhaseEvent
{
    public function __construct(
        public readonly int $tahun,
        public readonly int $bulan,
        public readonly int $tanggal,
        /** Jam desimal lokal. */
        public readonly float $hour,
        /** Jenis fase: 1 = Bulan Baru, 2 = Kuartir Pertama, 3 = Purnama, 4 = Kuartir Akhir. */
        public readonly int $kind,
        /** JD (UT) peristiwa. */
        public readonly float $jdUT,
    ) {
    }
}
