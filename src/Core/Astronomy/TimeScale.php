<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Core\Astronomy;

/** Port `TimeScale` (persis_times/lib/src/core/astronomy/time_scale.dart). Skala waktu hasil JD. */
enum TimeScale: string
{
    /** Julian Day dalam Dynamical Time (TD). */
    case jdTD = 'jdTD';
    /** Julian Day dalam Universal Time (UT). */
    case jdUT = 'jdUT';
}
