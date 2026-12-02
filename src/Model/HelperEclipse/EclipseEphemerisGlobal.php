<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\HelperEclipse;

/**
 * Port `EclipseEphemerisGlobal` (persis_times/lib/src/model/helper_eclipse/helper_eclipse.dart). Data ephemeris global
 * Matahari & Bulan.
 */
final class EclipseEphemerisGlobal
{
    public function __construct(
        public readonly ?EclipseEphemerisBodyGlobal $sun = null,
        public readonly ?EclipseEphemerisBodyGlobal $moon = null,
    ) {
    }
}
