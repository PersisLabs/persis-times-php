<?php

namespace PersisLabs\PersisTimes\Tests;

use PersisLabs\PersisTimes\Core\Astronomy\TimeScale;
use PersisLabs\PersisTimes\Model\HelperEclipse\EclipseEphemerisBody;
use PersisLabs\PersisTimes\Model\LunarEclipse\LunarBesselianResult;
use PersisLabs\PersisTimes\Model\LunarEclipse\LunarEclipseGlobalResult;
use PersisLabs\PersisTimes\Model\LunarEclipse\LunarEclipseGlobalSummary;
use PersisLabs\PersisTimes\Model\LunarEclipse\LunarEclipseLocalResult;
use PersisLabs\PersisTimes\Model\LunarEclipse\LunarEclipseLocalSummary;
use PersisLabs\PersisTimes\Service\LunarEclipseService;

/**
 * Paritas LunarEclipseService dengan Dart (port dari test/lunar.test.ts).
 * Serialisasi eksplisit, cermin dari generator/bin/gen_lunar.dart di repo persis-times-fixtures (undefined → null).
 */
final class LunarParityTest extends ParityTestCase
{
    private const NUM_GLOBAL = [
        'p1', 'u1', 'u2', 'mx', 'u3', 'u4', 'p4',
        'durasiPenumbral', 'durasiUmbral', 'durasiTotal',
        'magnitudePenumbral', 'magnitudeUmbral', 'radiusPenumbral', 'radiusUmbral',
    ];

    private const NUM_LOCAL = [
        ...self::NUM_GLOBAL,
        'azmP1', 'azmU1', 'azmU2', 'azmMx', 'azmU3', 'azmU4', 'azmP4',
        'altP1', 'altU1', 'altU2', 'altMx', 'altU3', 'altU4', 'altP4',
        'deltaT',
    ];

    private static function serBody(?EclipseEphemerisBody $b): ?array
    {
        return $b === null ? null : ['ra' => $b->ra, 'dec' => $b->dec, 'sd' => $b->sd, 'hp' => $b->hp];
    }

    private static function serBessel(?LunarBesselianResult $b): ?array
    {
        return $b === null ? null : [
            'jde' => $b->jde,
            'deltaT' => $b->deltaT,
            't0' => $b->t0,
            'x' => $b->x,
            'y' => $b->y,
            'd' => $b->d,
            'f1' => $b->f1,
            'f2' => $b->f2,
            'sm' => $b->sm,
            'mu' => $b->mu,
            'hp' => $b->hp,
            'dm' => $b->dm,
            'isValid' => $b->isValid(),
        ];
    }

    /** @param list<string> $keys */
    private static function pick(object $o, array $keys): array
    {
        $r = [];
        foreach ($keys as $k) {
            $r[$k] = $o->{$k} ?? null;
        }
        return $r;
    }

    private static function serGlobal(?LunarEclipseGlobalResult $r): ?array
    {
        return $r === null ? null : [
            'isValid' => $r->isValid,
            ...self::pick($r, self::NUM_GLOBAL),
            'besselian' => self::serBessel($r->besselian),
            'sun' => self::serBody($r->sun),
            'moon' => self::serBody($r->moon),
            'jenis' => $r->jenis,
        ];
    }

    private static function serLocal(?LunarEclipseLocalResult $r): ?array
    {
        return $r === null ? null : [
            'isValid' => $r->isValid,
            'ada' => $r->ada,
            ...self::pick($r, self::NUM_LOCAL),
            'besselian' => ['jde' => $r->besselian?->jde],
            'sun' => self::serBody($r->sun),
            'moon' => self::serBody($r->moon),
            'jenis' => $r->jenis,
        ];
    }

    private static function serGlobalSummary(LunarEclipseGlobalSummary $r): array
    {
        return [
            'tahunHijri' => $r->tahunHijri,
            'bulanHijri' => $r->bulanHijri,
            ...self::pick($r, ['p1', 'u1', 'u2', 'mx', 'u3', 'u4', 'p4', 'durasiPenumbral', 'durasiUmbral',
                'durasiTotal']),
            'besselian' => self::serBessel($r->besselian),
            'sun' => self::serBody($r->sun),
            'moon' => self::serBody($r->moon),
            'jenis' => $r->jenis,
        ];
    }

    private static function serLocalSummary(LunarEclipseLocalSummary $r): array
    {
        return [
            'tahunHijri' => $r->tahunHijri,
            'bulanHijri' => $r->bulanHijri,
            ...self::pick($r, self::NUM_LOCAL),
            'besselianJde' => $r->besselian?->jde,
            'sunData' => self::serBody($r->sunData),
            'moonData' => self::serBody($r->moonData),
            'jenis' => $r->jenis,
        ];
    }

    public function testLunar(): void
    {
        $svc = new LunarEclipseService();
        $this->runParity('lunar', fn (string $fn, array $a) => match ($fn) {
            'lBesselian' => self::serBessel($svc->lBesselian($a[0], $a[1])),
            'lunarEclipseGlobal' => self::serGlobal($svc->lunarEclipseGlobal(...$a[0])),
            'lunarEclipseLocal' => self::serLocal($svc->lunarEclipseLocal(...$a[0])),
            'lunarEclipseGlobalRangeHijri' => array_map(
                self::serGlobalSummary(...),
                $svc->lunarEclipseGlobalRangeHijri(...$a[0]),
            ),
            'lunarEclipseLocalRangeHijri' => array_map(
                self::serLocalSummary(...),
                $svc->lunarEclipseLocalRangeHijri(...[...$a[0], 'timeScale' => TimeScale::from($a[0]['timeScale'])]),
            ),
            default => throw new \LogicException("fn tidak dikenal: $fn"),
        });
    }
}
