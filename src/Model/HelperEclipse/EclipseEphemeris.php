<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\HelperEclipse;

/**
 * Port `EclipseEphemeris` (persis_times/lib/src/model/helper_eclipse/helper_eclipse.dart). Data ephemeris Matahari &
 * Bulan.
 */
final class EclipseEphemeris
{
    public function __construct(
        public readonly ?EclipseEphemerisBody $sun = null,
        public readonly ?EclipseEphemerisBody $moon = null,
    ) {
    }
}
