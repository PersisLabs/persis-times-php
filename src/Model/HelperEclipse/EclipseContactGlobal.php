<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\HelperEclipse;

/**
 * Port `EclipseContactGlobal` (persis_times/lib/src/model/helper_eclipse/helper_eclipse.dart). Kontak gerhana global:
 * JD (dan JD kedua), koordinat geografis, azimut & altitude.
 */
final class EclipseContactGlobal
{
    public function __construct(
        public readonly ?float $jd = null,
        public readonly ?float $jd2 = null,
        public readonly ?float $longitude = null,
        public readonly ?float $latitude = null,
        public readonly ?float $azimuth = null,
        public readonly ?float $altitude = null,
    ) {
    }
}
