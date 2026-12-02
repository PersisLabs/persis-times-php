<?php

namespace PersisLabs\PersisTimes\Tests;

use PersisLabs\PersisTimes\Core\Astronomy\DynamicalTime;
use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Math\MathFunction;

/** Paritas JulianDay, DynamicalTime, MathFunction dengan Dart (port dari test/base.test.ts). */
final class BaseParityTest extends ParityTestCase
{
    public function testBase(): void
    {
        $jd = new JulianDay();
        $dt = new DynamicalTime();
        $mf = new MathFunction();
        $this->runParity('base', fn (string $fn, array $a) => match ($fn) {
            'kmjd' => $jd->kmjd($a[0], $a[1], $a[2], $a[3], $a[4]),
            'jdkm' => $jd->jdkm($a[0], $a[1], $a[2]),
            'deltaT' => $dt->deltaT($a[0]),
            'deltaT2' => $dt->deltaT2($a[0]),
            'jdkh' => $jd->jdkh($a[0], $a[1], $a[2], $a[3], $a[4]),
            'khcjdn' => $jd->khcjdn($a[0], $a[1], $a[2], $a[3], $a[4]),
            'cjdnkh' => $jd->cjdnkh($a[0], optResult: $a[1]),
            'dhhms' => $mf->dhhms($a[0], optResult: $a[1], secDecPlaces: $a[2], posNegSign: $a[3]),
            'dhhm' => $mf->dhhm($a[0], optResult: $a[1], minDecPlaces: $a[2], posNegSign: $a[3]),
            'dddms' => $mf->dddms($a[0], optResult: $a[1], sdp: $a[2], posNegSign: $a[3]),
            'dddms2' => $mf->dddms2($a[0], optResult: $a[1], sdp: $a[2], posNegSign: $a[3]),
            'roundTo' => $mf->roundTo($a[0], place: $a[1]),
            'mod' => $mf->mod($a[0], $a[1]),
            'trunc' => $mf->trunc($a[0], $a[1]),
            'roundUp' => $mf->roundUp($a[0], $a[1]),
            'interp5' => $mf->interp5($a[0], $a[1], $a[2], $a[3], $a[4], $a[5]),
            'interp5Angle' => $mf->interp5Angle($a[0], $a[1], $a[2], $a[3], $a[4], $a[5]),
        });
    }
}
