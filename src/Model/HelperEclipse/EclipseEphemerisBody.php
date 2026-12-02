<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\HelperEclipse;

/**
 * Port `EclipseEphemerisBody` (persis_times/lib/src/model/helper_eclipse/helper_eclipse.dart). Ephemeris satu benda:
 * asensiorekta, deklinasi, semidiameter, paralaks horizontal.
 */
final class EclipseEphemerisBody
{
    public function __construct(
        public readonly ?float $ra = null,
        public readonly ?float $dec = null,
        public readonly ?float $sd = null,
        public readonly ?float $hp = null,
    ) {
    }
}
