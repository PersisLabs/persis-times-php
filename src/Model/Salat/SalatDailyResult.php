<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\Salat;

/** Port `SalatDailyResult` (persis_times/lib/src/model/salat/salat_daily_result.dart). */
final class SalatDailyResult
{
    public function __construct(
        public SalatValue $subuh,
        public SalatValue $syuruk,
        public SalatValue $duha,
        public SalatValue $zuhur,
        public SalatValue $asar,
        public SalatValue $magrib,
        public SalatValue $isya,
        public SalatValue $nisfuLail,
    ) {
    }
}
