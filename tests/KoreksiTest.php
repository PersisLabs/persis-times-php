<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Tests;

use PersisLabs\PersisTimes\Core\Astronomy\DeltaTModel;
use PersisLabs\PersisTimes\Core\Astronomy\DynamicalTime;
use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Astronomy\MoonFunction;
use PersisLabs\PersisTimes\Core\Prayer\PrayerMethod;
use PersisLabs\PersisTimes\Core\Qibla\ArahKiblat;
use PersisLabs\PersisTimes\Service\CalendarService;
use PersisLabs\PersisTimes\Service\HisabAwalBulanService;
use PersisLabs\PersisTimes\Service\QiblaService;
use PHPUnit\Framework\TestCase;

/**
 * Opsi koreksi (opt-in) untuk perilaku Dart `persis_times` 1.0.47 yang menyimpang dari rujukan (falak-libs#21,
 * falak-libs#22). Port dari test/koreksi.test.ts. Perilaku bawaan tetap identik dengan Dart (diuji paritas di test
 * lain); di sini hanya jalur koreksinya.
 */
final class KoreksiTest extends TestCase
{
    private JulianDay $jd;
    private DynamicalTime $dt;

    protected function setUp(): void
    {
        $this->jd = new JulianDay();
        $this->dt = new DynamicalTime();
    }

    protected function tearDown(): void
    {
        DynamicalTime::setModel(DeltaTModel::persis);
    }

    public function testDeltaTBawaanTetapModelDart(): void
    {
        self::assertSame(DeltaTModel::persis, DynamicalTime::model());
        self::assertLessThan(-50000, $this->dt->deltaT($this->jd->kmjd(1, 4, 1857)));
    }

    public function testDeltaTKoreksi(): void
    {
        DynamicalTime::setModel('koreksi');
        self::assertSame(DeltaTModel::koreksi, DynamicalTime::model());
        // Nilai acuan NASA (deltatpoly2004) untuk awal tahun (toBeCloseTo(x, 0) = selisih < 0,5).
        $at = fn (int $y): float => $this->dt->deltaT2($this->jd->kmjd(1, 1, $y));
        self::assertEqualsWithDelta(7.6, $at(1830), 0.5); // 1800–1860 (Dart: suku t⁶ ×10)
        self::assertEqualsWithDelta(-6.2, $at(1890), 0.5); // 1860–1900 (Dart: suku t⁵ ×10)
        self::assertEqualsWithDelta(17.3, $at(1915), 0.5); // 1900–1920 (Dart: suku t⁴ hilang)
        // Rentang tabel IERS: 2026 = 32,184 + 37 − (UT1−UTC) ≈ 69,2 s.
        self::assertEqualsWithDelta(69.2, $this->dt->deltaT($this->jd->kmjd(1, 7, 2026)), 0.05);
        // Tanpa lompatan saat keluar dari tabel dan di ujung peralihan 2050.
        self::assertLessThan(
            0.5,
            abs($this->dt->deltaT($this->jd->kmjd(1, 12, 2027)) - $this->dt->deltaT($this->jd->kmjd(1, 2, 2028))),
        );
        self::assertLessThan(
            0.5,
            abs($this->dt->deltaT($this->jd->kmjd(1, 11, 2049)) - $this->dt->deltaT($this->jd->kmjd(1, 2, 2050))),
        );
        // Di luar 1600–2005 (dan di luar tabel) sama dengan polinom Dart.
        $far = $this->jd->kmjd(1, 1, 1500);
        DynamicalTime::setModel(DeltaTModel::persis);
        $dart = $this->dt->deltaT($far);
        self::assertSame($dart, (new DynamicalTime())->deltaTKoreksi($far));
    }

    public function testKalenderPanjangBulan1246Sampai1276DenganKoreksi(): void
    {
        DynamicalTime::setModel(DeltaTModel::koreksi);
        $c = new CalendarService();
        $kriteria = [
            'MABIMS' => fn (float $m, float $y): float => $c->abqMabims($m, $y),
            'WH' => fn (float $m, float $y): float => $c->abqWujudulHilal($m, $y),
            'UQ' => fn (float $m, float $y): float => $c->abqUmmulQura($m, $y),
            'Turki' => fn (float $m, float $y): float => $c->abqTurki($m, $y),
        ];
        foreach ($kriteria as $nama => $abq) {
            $prev = floor($abq(12, 1245) + 0.5);
            for ($y = 1246; $y <= 1276; $y++) {
                for ($m = 1; $m <= 12; $m++) {
                    $s = floor($abq($m, $y) + 0.5);
                    self::assertContains($s - $prev, [29.0, 30.0], "$nama $m/$y");
                    $prev = $s;
                }
            }
        }
    }

    public function testIsna15(): void
    {
        self::assertSame(-15.0, PrayerMethod::islamicSocietyNorthAmerica15()->hmSubuh);
        self::assertSame(-15.0, PrayerMethod::islamicSocietyNorthAmerica15()->hmIsya);
        self::assertSame(-18.0, PrayerMethod::islamicSocietyNorthAmerica()->hmSubuh);
        self::assertNotContains(PrayerMethod::islamicSocietyNorthAmerica15(), PrayerMethod::predefined());
    }

    public function testKoreksiTrueMengisiLongitudeTrueGeometris(): void
    {
        $h = new HisabAwalBulanService();
        $o = ['blnH' => 9, 'thnH' => 1447, 'gLon' => 106.8456, 'gLat' => -6.2088, 'tmZn' => 7, 'elev' => 8,
            'pres' => 1010, 'temp' => 27, 'tbhHari' => 0, 'optKriteria' => 0];
        $dart = $h->hitung(...$o)->moonGeo;
        $fix = $h->hitung(...$o, koreksiTrue: true)->moonGeo;
        self::assertSame($dart->longitudeApparent, $dart->longitudeTrue);
        self::assertSame($dart->longitudeApparent, $fix->longitudeApparent);
        // Apparent − True = Δψ (+ aberasi kecil), beberapa detik busur.
        $diff = abs($fix->longitudeApparent - $fix->longitudeTrue) * 3600;
        self::assertGreaterThan(1, $diff);
        self::assertLessThan(20, $diff);
    }

    public function testJarakSphericalJariJariRataRata(): void
    {
        $ak = new ArahKiblat();
        $eq = $ak->jarakQiblatSpherical(106.8456, -6.2088);
        self::assertEqualsWithDelta(
            ($eq * ArahKiblat::R_RATA_RATA_KM) / 6378.137,
            $ak->jarakQiblatSphericalRataRata(106.8456, -6.2088),
            5e-10,
        );
        self::assertEqualsWithDelta(
            ($eq * 6371) / 6378.137,
            $ak->jarakQiblatSphericalRataRata(106.8456, -6.2088, 6371),
            5e-10,
        );
        // Lebih dekat ke jarak elipsoid Vincenty daripada versi jari-jari ekuator.
        $vincenty = $ak->arahQiblaVincenty(106.8456, -6.2088, 'Dist') / 1000;
        self::assertLessThan(
            abs($eq - $vincenty),
            abs($ak->jarakQiblatSphericalRataRata(106.8456, -6.2088) - $vincenty),
        );
    }

    public function testRashdulBulanKoreksiKulminasiAtas(): void
    {
        $ak = new ArahKiblat();
        $mo = new MoonFunction();
        $lonK = 39.0 + 49.0 / 60.0 + 34.27 / 3600.0;
        $lha = function (float $t) use ($mo, $lonK): float {
            $v = fmod(fmod($mo->moonGeocentricGreenwichHourAngle($t, $this->dt->deltaT($t)) + $lonK, 360) + 360, 360);
            return $v > 180 ? $v - 360 : $v;
        };
        $fix = $ak->rashdulQiblatBulan(2026, 7, koreksi: true);
        $dart = $ak->rashdulQiblatBulan(2026, 7);
        self::assertCount(5, $fix);
        foreach ($fix as $e) {
            self::assertLessThan(1e-3, abs($lha($e->jd)));
            self::assertLessThanOrEqual(0.5, abs($e->deklinasi - 21.4225));
        }
        foreach ($dart as $e) {
            self::assertGreaterThan(160, abs($lha($e->jd)));
        }
        // Lewat QiblaService.
        $r = (new QiblaService())->getRashdulBulanRange(tahunAwal: 2026, tahunAkhir: 2026, tmZn: 7, koreksi: true);
        self::assertSame(
            array_map(fn ($e) => $e->jd, $fix),
            array_map(fn ($e) => $e->jd, $r->data[0]->events),
        );
    }
}
