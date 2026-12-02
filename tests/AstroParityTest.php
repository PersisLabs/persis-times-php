<?php

namespace PersisLabs\PersisTimes\Tests;

use PersisLabs\PersisTimes\Core\Astronomy\MoonDistance;
use PersisLabs\PersisTimes\Core\Astronomy\MoonFunction;
use PersisLabs\PersisTimes\Core\Astronomy\MoonLatitude;
use PersisLabs\PersisTimes\Core\Astronomy\MoonLongitude;
use PersisLabs\PersisTimes\Core\Astronomy\NutationAndObliquity;
use PersisLabs\PersisTimes\Core\Astronomy\SunFunction;

/**
 * Paritas Nutation, SunFunction, MoonLongitude/Latitude/Distance, MoonFunction dengan Dart (port dari
 * test/astro.test.ts).
 */
final class AstroParityTest extends ParityTestCase
{
    public function testAstro(): void
    {
        $objs = [
            'nt' => new NutationAndObliquity(),
            'sn' => new SunFunction(),
            'ml' => new MoonLongitude(),
            'mb' => new MoonLatitude(),
            'md' => new MoonDistance(),
            'mn' => new MoonFunction(),
        ];
        // Semua method publik memakai parameter posisi, jadi cukup dispatch generik "obj.method".
        $this->runParity('astro', function (string $fn, array $a) use ($objs) {
            [$o, $m] = explode('.', $fn, 2) + [1 => ''];
            $obj = $objs[$o] ?? null;
            if ($obj === null || !method_exists($obj, $m)) {
                throw new \LogicException("fn tidak dikenal: $fn");
            }
            return $obj->{$m}(...$a);
        });
    }
}
