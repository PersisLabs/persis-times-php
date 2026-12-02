<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\LunarEclipse;

use PersisLabs\PersisTimes\Model\HelperEclipse\EclipseEphemerisBody;

/** Port `LunarEclipseLocalResult` (persis_times/lib/src/model/lunar_eclipse/lunar_eclipse_local_result.dart). */
final class LunarEclipseLocalResult
{
    public function __construct(
        public readonly bool $isValid,
        public readonly bool $ada,
        public readonly string $jenis,
        public readonly ?float $p1 = null,
        public readonly ?float $u1 = null,
        public readonly ?float $u2 = null,
        public readonly ?float $mx = null,
        public readonly ?float $u3 = null,
        public readonly ?float $u4 = null,
        public readonly ?float $p4 = null,
        public readonly ?float $azmP1 = null,
        public readonly ?float $azmU1 = null,
        public readonly ?float $azmU2 = null,
        public readonly ?float $azmMx = null,
        public readonly ?float $azmU3 = null,
        public readonly ?float $azmU4 = null,
        public readonly ?float $azmP4 = null,
        public readonly ?float $altP1 = null,
        public readonly ?float $altU1 = null,
        public readonly ?float $altU2 = null,
        public readonly ?float $altMx = null,
        public readonly ?float $altU3 = null,
        public readonly ?float $altU4 = null,
        public readonly ?float $altP4 = null,
        public readonly ?float $durasiPenumbral = null,
        public readonly ?float $durasiUmbral = null,
        public readonly ?float $durasiTotal = null,
        public readonly ?float $magnitudePenumbral = null,
        public readonly ?float $magnitudeUmbral = null,
        public readonly ?float $radiusPenumbral = null,
        public readonly ?float $radiusUmbral = null,
        public readonly ?float $deltaT = null,
        public readonly ?LunarBesselianResult $besselian = null,
        public readonly ?EclipseEphemerisBody $sun = null,
        public readonly ?EclipseEphemerisBody $moon = null,
    ) {
    }
}
