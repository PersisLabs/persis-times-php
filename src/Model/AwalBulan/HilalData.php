<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\AwalBulan;

/** Port `HilalData` (persis_times/lib/src/model/awal_bulan/hilal_data.dart). Parameter hilal saat ghurub. */
final class HilalData
{
    public function __construct(
        public readonly float $elongationGeo,
        public readonly float $elongationTopo,
        public readonly float $crescentWidthGeo,
        public readonly float $crescentWidthTopo,
        public readonly float $relativeAltitudeGeo,
        public readonly float $relativeAltitudeTopo,
        public readonly float $qOdeh,
        public readonly ?float $bestTime,
        /** 1.0 = memenuhi, 2.0 = tidak. */
        public readonly float $imkanMabimsStatus,
        public readonly float $imkanTurkiStatus,
        public readonly float $wujudHilalStatus,
    ) {
    }
}
