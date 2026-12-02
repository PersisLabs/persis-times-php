<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\HelperEclipse;

/**
 * Port `EclipseContact` (persis_times/lib/src/model/helper_eclipse/helper_eclipse.dart). Kontak gerhana lokal: JD
 * beserta azimut & altitude.
 */
final class EclipseContact
{
    public function __construct(
        public readonly ?float $jd = null,
        public readonly ?float $azimuth = null,
        public readonly ?float $altitude = null,
    ) {
    }
}
