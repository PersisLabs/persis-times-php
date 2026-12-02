<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Semua nilai astronomis saat ghurub yang dipakai kriteria. */
final class SunsetValues
{
    public function __construct(
        /** Tinggi toposentris pusat Bulan tanpa refraksi (htc). */
        public readonly float $moonAltTopo,
        /** Tinggi mar'i (observed) Bulan (htoc). */
        public readonly float $moonAltMari,
        public readonly float $moonAltGeo,
        public readonly float $sunAltTopo,
        /** ARCV Odeh (toposentris) = moonAltTopo + |sunAltTopo|. */
        public readonly float $arcv,
        /** ARCV Yallop (geosentris) = moonAltGeo − sunAltGeo. */
        public readonly float $arcvGeo,
        /** |Az Bulan − Az Matahari| toposentris. */
        public readonly float $daz,
        /** Elongasi geosentris (ARCL Yallop). */
        public readonly float $eloGeo,
        /** W Odeh (menit busur): SD_topo × (1 − cos ARCL_topo) × 60. */
        public readonly float $w,
        /** W' Yallop: SD_topo × (1 − cos ARCL_geo) × 60. */
        public readonly float $wYallop,
    ) {
    }
}
