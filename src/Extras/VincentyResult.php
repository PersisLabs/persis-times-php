<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Hasil {@see Vincenty::vincentyDistance()}. */
final class VincentyResult
{
    public function __construct(
        /** Jarak geodesik (meter). */
        public readonly float $jarakMeter,
        /** Jarak geodesik (km). */
        public readonly float $jarakKm,
        /** Azimut awal di titik 1 menuju titik 2 (derajat dari utara, searah jarum jam). */
        public readonly float $azimutAwal,
        /** Azimut di titik 2 menuju titik 1 (derajat). */
        public readonly float $azimutBalik,
    ) {
    }
}
