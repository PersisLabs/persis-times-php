<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Tanggal sipil (kalender Masehi/Gregorian proleptik) tanpa jam dan tanpa zona waktu. */
final class TanggalSipil
{
    public function __construct(
        /** Tahun (mis. 2026). */
        public readonly int $tahun,
        /** Bulan 1–12. */
        public readonly int $bulan,
        /** Tanggal 1–31. */
        public readonly int $tanggal,
    ) {
    }
}
