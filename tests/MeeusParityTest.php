<?php

namespace PersisLabs\PersisTimes\Tests;

use PersisLabs\PersisTimes\Core\Astronomy\MoonCalculator;
use PersisLabs\PersisTimes\Core\Astronomy\NutationCalculator;
use PersisLabs\PersisTimes\Core\Astronomy\SunCalculator;

/** Paritas NutationCalculator, SunCalculator, MoonCalculator (Meeus) dengan Dart (port dari test/meeus.test.ts). */
final class MeeusParityTest extends ParityTestCase
{
    public function testMeeus(): void
    {
        $targets = [
            'nt' => new NutationCalculator(),
            'sn' => new SunCalculator(),
            'mn' => new MoonCalculator(),
        ];
        $this->runParity('meeus', function (string $fn, array $a) use ($targets) {
            [$obj, $method] = explode('.', $fn, 2);
            $target = $targets[$obj] ?? null;
            // Parameter bernama Dart `{String optResult}` → named arg di PHP.
            if ($method === 'sunGeocentricDistance' || $method === 'moonGeocentricDistance') {
                return $target->{$method}($a[0], optResult: $a[1]);
            }
            if ($target === null || !method_exists($target, $method)) {
                throw new \RuntimeException("fn tidak dikenal: $fn");
            }
            return $target->{$method}(...$a);
        });
    }
}
