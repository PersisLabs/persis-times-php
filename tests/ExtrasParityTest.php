<?php

namespace PersisLabs\PersisTimes\Tests;

use PersisLabs\PersisTimes\Extras\ContactCircle;
use PersisLabs\PersisTimes\Extras\FaseBulan;
use PersisLabs\PersisTimes\Extras\GerhanaBulanPeta;
use PersisLabs\PersisTimes\Extras\HariRaya;
use PersisLabs\PersisTimes\Extras\Kastner;
use PersisLabs\PersisTimes\Extras\KastnerCalculator;
use PersisLabs\PersisTimes\Extras\KastnerInput;
use PersisLabs\PersisTimes\Extras\KastnerMode;
use PersisLabs\PersisTimes\Extras\KastnerObserver;
use PersisLabs\PersisTimes\Extras\KastnerOptics;
use PersisLabs\PersisTimes\Extras\KurvaCity;
use PersisLabs\PersisTimes\Extras\KurvaVisib;
use PersisLabs\PersisTimes\Extras\MoonPhaseEvent;
use PersisLabs\PersisTimes\Extras\RamadanHelper;
use PersisLabs\PersisTimes\Extras\TanggalSipil;
use PersisLabs\PersisTimes\Extras\Vincenty;
use PersisLabs\PersisTimes\Extras\VisibilityEngine;

/**
 * Paritas modul `extras` (rumus level aplikasi PERSIS TIMES) dengan Dart (port dari test/extras.test.ts;
 * generator: persis-times-fixtures/generator/bin/gen_extras.dart).
 */
final class ExtrasParityTest extends ParityTestCase
{
    public function testExtras(): void
    {
        $astro = [
            'meeus' => VisibilityEngine::astroUntukAkurasi('Akurasi Sedang'),
            'vsop' => VisibilityEngine::astroUntukAkurasi('Akurasi Tinggi'),
        ];
        $sn = static fn (string $a) => ($a === 'meeus' ? $astro['meeus'] : $astro['vsop'])->sn;
        $mo = static fn (string $a) => ($a === 'meeus' ? $astro['meeus'] : $astro['vsop'])->mo;
        /** @var array<string, RamadanHelper> $ramadan */
        $ramadan = [];

        $this->runParity('extras', function (string $fn, array $a) use ($sn, $mo, &$ramadan) {
            switch ($fn) {
                // ── visibility engine ──
                case 've.qOdeh':
                    return VisibilityEngine::qOdeh($a[0], $a[1]);
                case 've.qYallop':
                    return VisibilityEngine::qYallop($a[0], $a[1]);
                case 've.bruin':
                    return VisibilityEngine::bruin($a[0], $a[1]);
                case 've.maunder':
                    return VisibilityEngine::maunder($a[0], $a[1]);
                case 've.saao':
                    return VisibilityEngine::saao($a[0], $a[1]);
                case 've.bisectLinear':
                    [$k, $c, $thr, $lim] = $a;
                    return VisibilityEngine::bisect(static fn (float $lon): float => $lon > $lim ? -INF : $lon * $k
                        + $c, $thr);
                case 've.calcSunset':
                    return VisibilityEngine::calcSunset($a[0], $a[1], $a[2], $a[3], $a[4], $sn($a[5]));
                case 've.sunsetValues':
                    return VisibilityEngine::sunsetValues(
                        $a[0],
                        $a[1],
                        $a[2],
                        $a[3],
                        $a[4],
                        $a[5],
                        $sn($a[6]),
                        $mo($a[6])
                    );
                case 've.ghurub00UTCode':
                    return VisibilityEngine::ghurub00UTCode($a[0], $a[1], $a[2], $a[3], $a[4], $sn($a[5]));
                case 've.bisectMoonAlt0':
                    return VisibilityEngine::bisectMoonAlt0($a[0], $a[1], $a[2], $a[3], $sn($a[4]), $mo($a[4]));
                case 've.bisectIjtimakTopo':
                    return VisibilityEngine::bisectIjtimakTopo(
                        $a[0],
                        $a[1],
                        $a[2],
                        $a[3],
                        $a[4],
                        $a[5],
                        $sn($a[6]),
                        $mo($a[6])
                    );
                case 've.bisectAltLine':
                    return VisibilityEngine::bisectAltLine($a[0], $a[1], $a[2], $a[3], $a[4], $sn($a[5]), $mo($a[5]));
                case 've.bisectSunset00UT':
                    return VisibilityEngine::bisectSunset00UT($a[0], $a[1], $a[2], $a[3], $sn($a[4]));
                case 've.calcFajarNZUTC':
                    return VisibilityEngine::calcFajarNZUTC($a[0], $a[1], $sn($a[2]));
                case 've.computeVisibility':
                    return VisibilityEngine::computeVisibility(...$a[0]);

                // ── Kastner ──
                case 'ks.hitung':
                    $p = $a[0];
                    $r = KastnerCalculator::hitung(new KastnerInput(
                        blnH: $p['blnH'],
                        thnH: $p['thnH'],
                        tambahHari: $p['tambahHari'],
                        jumlahMenit: $p['jumlahMenit'],
                        mode: KastnerMode::from($p['mode']),
                        obs: new KastnerObserver(...$p['obs']),
                        sky: new KastnerOptics(...$p['sky']),
                        hilal: new KastnerOptics(...$p['hilal']),
                    ));
                    return get_object_vars($r) + ['csv' => $r->toCsv()];
                case 'ks.optics':
                    $o = new KastnerOptics(...$a[0]);
                    return ['ft' => $o->ft(), 'de' => $o->de(), 'dm' => $o->dm(), 'fp' => $o->fp(), 'fa' => $o->fa(),
                        'fm' => $o->fm(),
                        'fr' => $o->fr()];
                case 'ks.gabungkanKata':
                    return Kastner::gabungkanKata($a[0]);
                case 'ks.lokasiUntukJudul':
                    return Kastner::lokasiUntukJudul($a[0]);

                // ── Vincenty ──
                case 'vc.vincentyLokasi1':
                    return Vincenty::vincentyLokasi1($a[0], $a[1], $a[2], $a[3], $a[4]);
                case 'vc.hitungKm':
                    return Vincenty::hitungJarakKm($a[0], $a[1], $a[2], $a[3]);
                case 'vc.parseKoordinat':
                    return Vincenty::parseKoordinat($a[0]);

                // ── Kurva visib ──
                case 'kv.toMari':
                    return KurvaVisib::toMari($a[0]);
                case 'kv.fromMari':
                    return KurvaVisib::fromMari($a[0]);
                case 'kv.odehQ':
                    return KurvaVisib::odehQ($a[0], $a[1], $a[2], $a[3]);
                case 'kv.dazAt':
                    return KurvaVisib::dazPadaTinggi($a[0], $a[1], $a[2]);
                case 'kv.odeh':
                    return KurvaVisib::batasZonaOdeh($a[0], $a[1], $a[2], $a[3]);
                case 'kv.compute':
                    $p = $a[0];
                    $r = KurvaVisib::computeKurvaVisib(
                        blnH: $p['blnH'],
                        thnH: $p['thnH'],
                        tbhHari: $p['tbhHari'],
                        cities: array_map(static fn (array $c) => new KurvaCity(...$c), $p['cities']),
                    );
                    return [
                        'points' => $r->points,
                        'meta' => $r->meta,
                        'zones' => array_map(KurvaVisib::zonaOdeh(...), $r->points),
                        'mabims364G' => array_map(KurvaVisib::memenuhiMabims364G(...), $r->points),
                        'refs' => KurvaVisib::refsFor($r->points),
                    ];

                // ── Hari raya ──
                case 'hr.hitungHariRaya':
                    return (object) HariRaya::hitungHariRaya($a[0], new TanggalSipil(
                        tahun: $a[1],
                        bulan: $a[2],
                        tanggal: $a[3]
                    ));
                case 'hr.cjdnAwalBulan':
                    return HariRaya::cjdnAwalBulan($a[0], $a[1], $a[2]);
                case 'hr.isRamadanMalam':
                    $key = $a[3];
                    $ramadan[$key] ??= new RamadanHelper();
                    return $ramadan[$key]->isRamadanMalam($a[0], $a[1], $a[2], $key);

                // ── Fase Bulan ──
                case 'mp.computeYearEvents':
                    return array_map(static fn (MoonPhaseEvent $e) => [
                        'tahun' => $e->tahun,
                        'bulan' => $e->bulan,
                        'tanggal' => $e->tanggal,
                        'hour' => $e->hour,
                        'kind' => $e->kind,
                    ], FaseBulan::faseBulanSetahun($a[0], $a[1]));

                // ── Lingkaran kontak gerhana Bulan ──
                case 'le.buildContactCircles':
                    $contacts = $a[0];
                    return array_map(static fn (ContactCircle $c) => [
                        'key' => $c->key,
                        'n' => count($c->points),
                        'points' => array_values(array_filter(
                            $c->points,
                            static fn (int $i) => $i % 45 === 0,
                            ARRAY_FILTER_USE_KEY
                        )),
                        'segments' => array_map('count', GerhanaBulanPeta::splitAtAntimeridian($c->points)),
                    ], GerhanaBulanPeta::buildContactCircles(static fn (string $k) => $contacts[$k] ?? null));
            }
            throw new \LogicException("fn tidak dikenal: $fn");
        });
    }
}
