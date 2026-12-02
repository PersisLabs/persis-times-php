<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\AwalBulan;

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
        /** CATATAN port: sementara array asosiatif (kunci = field TS `SunDataGeo`) karena Model\Sun\SunDataGeo belum ada di port PHP. */
        public readonly array $sunGeo,
        /** CATATAN port: sementara array asosiatif (kunci = field TS `SunDataTopo`) karena Model\Sun\SunDataTopo belum ada di port PHP. */
        public readonly array $sunTopo,
        /** CATATAN port: sementara array asosiatif (kunci = field TS `MoonDataGeo`) karena Model\Moon\MoonDataGeo belum ada di port PHP. */
        public readonly array $moonGeo,
        /** CATATAN port: sementara array asosiatif (kunci = field TS `MoonDataTopo`) karena Model\Moon\MoonDataTopo belum ada di port PHP. */
        public readonly array $moonTopo,
        public readonly HilalData $hilal,
    ) {
    }
}
