<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\AwalBulan;

use PersisLabs\PersisTimes\Model\Moon\MoonDataGeo;
use PersisLabs\PersisTimes\Model\Moon\MoonDataTopo;
use PersisLabs\PersisTimes\Model\Sun\SunDataGeo;
use PersisLabs\PersisTimes\Model\Sun\SunDataTopo;

/** Port `HisabAwalBulanResult` (persis_times/lib/src/model/awal_bulan/hisab_awal_bulan_result.dart). */
final class HisabAwalBulanResult
{
    public function __construct(
        public readonly float $jd,
        public readonly float $deltaT,
        public readonly float $geojdIjtimak,
        public readonly float $topojdIjtimak,
        public readonly float $sunsetJD,
        /** `null` bila Bulan tidak terbenam (moonTransitRiseSet = 0). */
        public readonly ?float $moonsetJD,
        public readonly float $imkanMabimsStatus,
        public readonly float $imkanTurkiStatus,
        public readonly float $wujudHilalStatus,
        public readonly SunDataGeo $sunGeo,
        public readonly SunDataTopo $sunTopo,
        public readonly MoonDataGeo $moonGeo,
        public readonly MoonDataTopo $moonTopo,
        public readonly HilalData $hilal,
    ) {
    }
}
