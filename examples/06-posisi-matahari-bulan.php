<?php

// Posisi Matahari & Bulan (VSOP87D + ELPMPP02), ringkasan efemeris, dan format sudut/jam.
require __DIR__ . '/../vendor/autoload.php';

use PersisLabs\PersisTimes\Core\Astronomy\DynamicalTime;
use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Astronomy\MoonFunction;
use PersisLabs\PersisTimes\Core\Astronomy\SunCalculator;
use PersisLabs\PersisTimes\Core\Astronomy\SunFunction;
use PersisLabs\PersisTimes\Core\Dart;
use PersisLabs\PersisTimes\Core\Math\MathFunction;
use PersisLabs\PersisTimes\Service\MoonService;
use PersisLabs\PersisTimes\Service\SunService;

$mf = new MathFunction();
$jdc = new JulianDay();
$lokasi = ['gLon' => 106.8456, 'gLat' => -6.2088, 'elev' => 8, 'tmZn' => 7, 'temp' => 27, 'pres' => 1010];
$saat = ['tglM' => 2, 'blnM' => 12, 'thnM' => 2026, 'jam' => 6, 'menit' => 0, 'detik' => 0]; // 06:00 WIB

// 1) Ringkasan efemeris siap pakai (geosentris & toposentris).
$sun = (new SunService())->calculate(...$saat, ...$lokasi);
$moon = (new MoonService())->calculate(...$saat, ...$lokasi);
echo '2 Des 2026 06:00 WIB, Jakarta (JD ' . Dart::jsStr($sun->jd) . ', ΔT ' . Dart::toFixed($sun->deltaT, 2) . " s)\n";
echo '  Matahari: deklinasi ' . $mf->dddms($sun->geoDeclinationApparent, sdp: 1) . ', jarak '
    . Dart::toFixed($sun->geoDistanceAu, 6)
    . " AU\n";
echo '  Bulan   : RA ' . $mf->dhhms($moon->geoRightAscensionApparent / 15, secDecPlaces: 1) . ', deklinasi '
    . $mf->dddms($moon->geoDeclinationApparent, sdp: 1) . "\n";
echo '            jarak ' . Dart::toFixed($moon->geoDistanceKm, 0) . ' km, iluminasi '
    . Dart::toFixed($moon->geoIlluminatedFraction, 1)
    . "%\n";
echo '            tinggi ' . Dart::toFixed($moon->topoAltitudeCenterObserved, 2) . '°, azimut ' . Dart::toFixed(
    $moon->topoAzimuthApparent,
    2
) . "°\n";
$jamLokal = fn (?float $x) => $x ? $mf->dhhm((float) $jdc->jdkm($x, 7, 'JAMDES')) : '-';
echo '            terbit ' . $jamLokal($moon->jdMoonRise) . ', transit ' . $jamLokal($moon->jdMoonTransit)
    . ', terbenam '
    . $jamLokal($moon->jdMoonSet) . " WIB\n";

// 2) Fungsi tingkat rendah: argumen (jd UT, deltaT, bujur, lintang, elevasi, ...).
$jd = $jdc->kmjd(2, 12, 2026, 6.0, 7);
$dT = (new DynamicalTime())->deltaT($jd);
$sf = new SunFunction();
$mo = new MoonFunction();
echo "\nFungsi tingkat rendah:\n";
echo '  bujur ekliptika Matahari (apparent) ' . Dart::toFixed($sf->sunGeocentricLongitude($jd, $dT, 'Appa'), 6) . "°\n";
echo '  equation of time                   ' . $mf->dhhms(
    $sf->equationOfTime($jd, $dT),
    optResult: 'MMSS',
    secDecPlaces: 1,
    posNegSign: '+-'
) . "\n";
echo '  tinggi Bulan toposentris (htc)     ' . Dart::toFixed($mo->moonTopocentricAltitude(
    $jd,
    $dT,
    $lokasi['gLon'],
    $lokasi['gLat'],
    $lokasi['elev'],
    1010,
    27,
    'htc'
), 4) . "°\n";
echo '  elongasi Bulan–Matahari (geo)      ' . Dart::toFixed($mo->moonSunGeocentricElongation($jd, $dT), 4) . "°\n";

// 3) Algoritma Meeus (lebih ringan, presisi sedikit di bawah VSOP87/ELP).
echo '  deklinasi Matahari Meeus vs VSOP   ' . Dart::toFixed(
    (new SunCalculator())->sunGeocentricDeclination($jd, $dT),
    6
) . '° vs '
    . Dart::toFixed($sf->sunGeocentricDeclination($jd, $dT), 6) . "°\n";

// 4) Format sudut & jam.
echo "\nFormat:\n";
echo '  dddms(-6.2088, LINTANG)  ' . $mf->dddms(-6.2088, posNegSign: 'L', sdp: 2) . "\n";
echo '  dddms(106.8456, BUJUR)   ' . $mf->dddms(106.8456, posNegSign: 'B', sdp: 2) . "\n";
echo '  dhhms(17.9333)           ' . $mf->dhhms(17.9333) . "\n";
echo '  dhhm(17.9333)            ' . $mf->dhhm(17.9333) . "\n";
