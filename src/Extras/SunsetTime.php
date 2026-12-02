<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Hasil {@see VisibilityEngine::calcSunset()}: JD (UT) ghurub dan ΔT yang dipakai (TS: `{jdSunset, dltT}`). */
final class SunsetTime
{
    public function __construct(
        public readonly float $jdSunset,
        public readonly float $dltT,
    ) {
    }
}
