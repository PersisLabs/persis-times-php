<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\LunarEclipse;

use PersisLabs\PersisTimes\Model\HelperEclipse\EclipseEphemerisBody;

/**
 * Port `LunarEclipseGlobalSummary` (persis_times/lib/src/model/lunar_eclipse/lunar_eclipse_global_range_result.dart).
 *
 */
final class LunarEclipseGlobalSummary
{
    public function __construct(
        public readonly int $tahunHijri,
        public readonly int $bulanHijri,
        public readonly string $jenis,
        public readonly ?float $p1 = null,
        public readonly ?float $u1 = null,
        public readonly ?float $u2 = null,
        public readonly ?float $mx = null,
        public readonly ?float $u3 = null,
        public readonly ?float $u4 = null,
        public readonly ?float $p4 = null,
        public readonly ?float $durasiPenumbral = null,
        public readonly ?float $durasiUmbral = null,
        public readonly ?float $durasiTotal = null,
        public readonly ?LunarBesselianResult $besselian = null,
        public readonly ?EclipseEphemerisBody $sun = null,
        public readonly ?EclipseEphemerisBody $moon = null,
    ) {
    }
}
