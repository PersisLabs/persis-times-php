<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\LunarEclipse;

use PersisLabs\PersisTimes\Model\HelperEclipse\EclipseEphemerisBody;

/** Port `LunarEclipseLocalSummary` (persis_times/lib/src/model/lunar_eclipse/lunar_eclipse_local_range_result.dart). */
final class LunarEclipseLocalSummary
{
    public function __construct(
        public readonly int $tahunHijri,
        public readonly int $bulanHijri,
        // Jenis gerhana
        public readonly string $jenis,
        // Kontak gerhana (JD)
        public readonly ?float $p1 = null,
        public readonly ?float $u1 = null,
        public readonly ?float $u2 = null,
        public readonly ?float $mx = null,
        public readonly ?float $u3 = null,
        public readonly ?float $u4 = null,
        public readonly ?float $p4 = null,
        // Altitude
        public readonly ?float $altP1 = null,
        public readonly ?float $altU1 = null,
        public readonly ?float $altU2 = null,
        public readonly ?float $altMx = null,
        public readonly ?float $altU3 = null,
        public readonly ?float $altU4 = null,
        public readonly ?float $altP4 = null,
        // Azimut
        public readonly ?float $azmP1 = null,
        public readonly ?float $azmU1 = null,
        public readonly ?float $azmU2 = null,
        public readonly ?float $azmMx = null,
        public readonly ?float $azmU3 = null,
        public readonly ?float $azmU4 = null,
        public readonly ?float $azmP4 = null,
        // Durasi
        public readonly ?float $durasiPenumbral = null,
        public readonly ?float $durasiUmbral = null,
        public readonly ?float $durasiTotal = null,
        // Magnitudo
        public readonly ?float $magnitudePenumbral = null,
        public readonly ?float $magnitudeUmbral = null,
        // Radius
        public readonly ?float $radiusPenumbral = null,
        public readonly ?float $radiusUmbral = null,
        // Delta T
        public readonly ?float $deltaT = null,
        // Elemen Besselian
        public readonly ?LunarBesselianResult $besselian = null,
        // Data ephemeris saat puncak
        public readonly ?EclipseEphemerisBody $sunData = null,
        public readonly ?EclipseEphemerisBody $moonData = null,
    ) {
    }
}
