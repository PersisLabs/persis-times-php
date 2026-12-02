<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Definisi kurva kriteria diagram Kurva Visibilitas (tanpa atribut warna/gaya). */
final class KurvaKriteria
{
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly string $shortLabel,
        /** Syarat tinggi (pada sumbu tinggi mar'i); `null` = tanpa syarat tinggi. */
        public readonly ?float $altMari,
        public readonly float $elong,
        /** `true`: elongasi geosentris. */
        public readonly bool $geoElong,
    ) {
    }
}
