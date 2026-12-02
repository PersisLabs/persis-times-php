<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

use PersisLabs\PersisTimes\Core\Astronomy\MoonCalculator;
use PersisLabs\PersisTimes\Core\Astronomy\MoonFunction;
use PersisLabs\PersisTimes\Core\Astronomy\SunCalculator;
use PersisLabs\PersisTimes\Core\Astronomy\SunFunction;

/**
 * Pasangan objek Matahari/Bulan hasil {@see VisibilityEngine::astroUntukAkurasi()} (TS: `{sn, mo}`).
 * TS memakai interface `SunLike`/`MoonLike`; di PHP diwakili tipe union (Meeus atau VSOP87/ELPMPP02).
 */
final class VisibilityAstro
{
    public function __construct(
        public readonly SunCalculator|SunFunction $sn,
        public readonly MoonCalculator|MoonFunction $mo,
    ) {
    }
}
