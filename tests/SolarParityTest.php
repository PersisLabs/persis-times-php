<?php

namespace PersisLabs\PersisTimes\Tests;

use PersisLabs\PersisTimes\Core\Astronomy\TimeScale;
use PersisLabs\PersisTimes\Model\SolarEclipse\SolarBesselianResult;
use PersisLabs\PersisTimes\Service\SolarEclipseService;

/** Paritas SolarEclipseService (gerhana Matahari) dengan Dart (port dari test/solar.test.ts). */
final class SolarParityTest extends ParityTestCase
{
    // Daftar field model, sama dengan serialisasi eksplisit di generator/bin/gen_solar.dart (repo
    // persis-times-fixtures).
    private const GLOBAL_KEYS = [
        'ada', 'keterangan', 'besselian', 'p1TD', 'u1TD', 'c1TD', 'u2TD', 'p2TD', 'mxTD', 'p3TD', 'u3TD', 'c2TD',
        'u4TD', 'p4TD', 'p1UT', 'u1UT', 'c1UT', 'u2UT', 'p2UT', 'mxUT', 'p3UT', 'u3UT', 'c2UT', 'u4UT', 'p4UT',
        'lonP1', 'lonU1', 'lonC1', 'lonU2', 'lonP2', 'lonMx', 'lonP3', 'lonU3', 'lonC2', 'lonU4', 'lonP4', 'latP1',
        'latU1', 'latC1', 'latU2', 'latP2', 'latMx', 'latP3', 'latU3', 'latC2', 'latU4', 'latP4', 'azmP1', 'azmU1',
        'azmC1', 'azmU2', 'azmP2', 'azmMx', 'azmP3', 'azmU3', 'azmC2', 'azmU4', 'azmP4', 'altP1', 'altU1', 'altC1',
        'altU2', 'altP2', 'altMx', 'altP3', 'altU3', 'altC2', 'altU4', 'altP4', 'magnitude', 'jenis',
        'durasiTotalitas', 'lebar', 'sunEphemeris', 'moonEphemeris',
    ];
    private const GLOBAL_SUM_KEYS = [
        'tahunHijri', 'bulanHijri', 'p1TD', 'u1TD', 'c1TD', 'u2TD', 'p2TD', 'mxTD', 'p3TD', 'u3TD', 'c2TD', 'u4TD',
        'p4TD', 'p1UT', 'u1UT', 'c1UT', 'u2UT', 'p2UT', 'mxUT', 'p3UT', 'u3UT', 'c2UT', 'u4UT', 'p4UT', 'lonP1',
        'lonU1', 'lonC1', 'lonU2', 'lonP2', 'lonMx', 'lonP3', 'lonU3', 'lonC2', 'lonU4', 'lonP4', 'latP1', 'latU1',
        'latC1', 'latU2', 'latP2', 'latMx', 'latP3', 'latU3', 'latC2', 'latU4', 'latP4', 'azmP1', 'azmU1', 'azmC1',
        'azmU2', 'azmP2', 'azmMx', 'azmP3', 'azmU3', 'azmC2', 'azmU4', 'azmP4', 'altP1', 'altU1', 'altC1', 'altU2',
        'altP2', 'altMx', 'altP3', 'altU3', 'altC2', 'altU4', 'altP4', 'magnitude', 'durasiTotalitas', 'lebar',
        'jenis', 'besselian', 'sunEphemeris', 'moonEphemeris',
    ];
    private const LOCAL_KEYS = [
        'ada', 'keterangan', 'besselian', 'u1TD', 'u2TD', 'mxTD', 'u3TD', 'u4TD', 'u1UT', 'u2UT', 'mxUT', 'u3UT',
        'u4UT', 'altU1', 'altU2', 'altMx', 'altU3', 'altU4', 'azmU1', 'azmU2', 'azmMx', 'azmU3', 'azmU4',
        'sunEphemeris', 'moonEphemeris', 'magnitude', 'obscuration', 'jenis', 'durasiGerhana', 'durasiTotalitas',
    ];
    private const LOCAL_SUM_KEYS = [
        'tahunHijri', 'bulanHijri', 'u1TD', 'u2TD', 'mxTD', 'u3TD', 'u4TD', 'u1UT', 'u2UT', 'mxUT', 'u3UT', 'u4UT',
        'altU1', 'altU2', 'altMx', 'altU3', 'altU4', 'azmU1', 'azmU2', 'azmMx', 'azmU3', 'azmU4', 'magnitude',
        'obscuration', 'durasiTotalitas', 'durasiGerhana', 'sunEphemeris', 'moonEphemeris', 'besselian', 'jenis',
    ];
    private const EPH_KEYS = ['ra', 'dec', 'sd', 'hp'];

    /** Serialisasi Besselian sama dengan gen_solar.dart (termasuk getter isValid). */
    private static function besselJson(?SolarBesselianResult $b): ?array
    {
        if ($b === null) {
            return null;
        }
        return [
            'jde' => $b->jde,
            'deltaT' => $b->deltaT,
            't0' => $b->t0,
            'x' => $b->x,
            'y' => $b->y,
            'd' => $b->d,
            'mu' => $b->mu,
            'l1' => $b->l1,
            'l2' => $b->l2,
            'tanf1' => $b->tanf1,
            'tanf2' => $b->tanf2,
            'isValid' => $b->isValid(),
        ];
    }

    /** Serialisasi eksplisit model hasil; field yang tidak diisi menjadi null seperti default konstruktor Dart. */
    private static function toJson(?object $r, array $keys): ?array
    {
        if ($r === null) {
            return null;
        }
        $o = [];
        foreach ($keys as $k) {
            $v = $r->{$k} ?? null;
            if ($k === 'besselian') {
                $o[$k] = self::besselJson($v);
            } elseif ($k === 'sunEphemeris' || $k === 'moonEphemeris') {
                $o[$k] = self::toJson($v, self::EPH_KEYS);
            } else {
                $o[$k] = $v;
            }
        }
        return $o;
    }

    public function testSolar(): void
    {
        $s = new SolarEclipseService();
        $ts = fn (string $n): TimeScale => TimeScale::from($n);

        $this->runParity('solar', fn (string $fn, array $a) => match ($fn) {
            'sBesselian' => self::besselJson($s->sBesselian($a[0], $a[1])),
            'solarEclipseGlobal' => self::toJson($s->solarEclipseGlobal(blnH: $a[0], thnH: $a[1]), self::GLOBAL_KEYS),
            'solarEclipseLocal' => self::toJson(
                $s->solarEclipseLocal(
                    blnH: $a[0],
                    thnH: $a[1],
                    gLon: $a[2],
                    gLat: $a[3],
                    elev: $a[4],
                    pres: $a[5],
                    temp: $a[6],
                    tmZn: $a[7],
                ),
                self::LOCAL_KEYS,
            ),
            'solarEclipseGlobalRangeHijri' => array_map(
                fn ($r) => self::toJson($r, self::GLOBAL_SUM_KEYS),
                $s->solarEclipseGlobalRangeHijri(tahunAwalH: $a[0], tahunAkhirH: $a[1], timeScale: $ts($a[2])),
            ),
            'solarEclipseLocalRangeHijri' => array_map(
                fn ($r) => self::toJson($r, self::LOCAL_SUM_KEYS),
                $s->solarEclipseLocalRangeHijri(
                    tahunAwalH: $a[0],
                    tahunAkhirH: $a[1],
                    gLon: $a[2],
                    gLat: $a[3],
                    elev: $a[4],
                    pres: $a[5],
                    temp: $a[6],
                    tmZn: $a[7],
                    timeScale: $ts($a[8]),
                ),
            ),
            default => throw new \LogicException("fn tidak dikenal: $fn"),
        }, canonical: self::markDegenerate('lebar', fn ($v) => abs($v) > 1e5));
        // Gerhana non-sentral (mis. cincin non-sentral 29 April 2014): sumbu bayangan tidak mengenai Bumi,
        // sehingga `lebar` jalur tidak terdefinisi dan Dart menghasilkan angka ~1e17–1e18 dari pembagian
        // mendekati nol. Nilainya berbeda antara libm macOS dan Linux, jadi dibandingkan sebagai penanda saja.
    }
}
