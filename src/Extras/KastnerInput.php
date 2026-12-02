<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Input perhitungan Kastner. */
final class KastnerInput
{
    public function __construct(
        /** Bulan Hijriah 1..12. */
        public readonly int $blnH,
        public readonly int $thnH,
        /** Tambahan hari dari ijtimak. */
        public readonly float $tambahHari,
        /** Jumlah menit setelah ghurub yang disimulasikan. */
        public readonly int $jumlahMenit,
        public readonly KastnerMode $mode,
        public readonly KastnerObserver $obs,
        /** Optik untuk langit latar (VB: fkl*). */
        public readonly KastnerOptics $sky,
        /** Optik untuk hilal (VB: fkh*). */
        public readonly KastnerOptics $hilal,
    ) {
    }
}
