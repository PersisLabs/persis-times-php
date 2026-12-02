<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Posisi hilal saat ghurub di satu lokasi (`_CityPoint`). */
final class KurvaPoint
{
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $prov,
        /** Beda azimut Bulan − Matahari (toposentris), dinormalkan ke (−180, 180]. */
        public readonly float $daz,
        /** Tinggi hakiki (toposentris, tanpa refraksi) pusat Bulan. */
        public readonly float $altTopo,
        /** Tinggi mar'i pusat Bulan. */
        public readonly float $altMari,
        public readonly float $eloGeo,
        public readonly float $eloTopo,
        /** Tinggi hakiki pusat Matahari. */
        public readonly float $sunAlt,
        /** Tinggi mar'i pusat Matahari. */
        public readonly float $sunMari,
        public readonly float $moonSd,
        public readonly float $sunSd,
        /** Paralaks tinggi Bulan (derajat). */
        public readonly float $par,
        /** `true` bila ghurub terjadi sebelum ijtimak geosentris. */
        public readonly bool $belum,
    ) {
    }
}
