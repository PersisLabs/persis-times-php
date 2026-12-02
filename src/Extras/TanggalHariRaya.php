<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Satu tanggal hari raya (TS: `TanggalHariRaya extends TanggalSipil`). */
final class TanggalHariRaya
{
    public function __construct(
        public readonly int $tahun,
        public readonly int $bulan,
        public readonly int $tanggal,
        /** CJDN tanggal itu. */
        public readonly int $cjdn,
        /** Format `yyyy-MM-ddT00:00:00.000` (sama dengan `DateTime.toIso8601String()` aplikasi). */
        public readonly string $iso,
    ) {
    }
}
