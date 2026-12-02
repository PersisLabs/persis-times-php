<?php

// Gerhana Matahari & Bulan: global, lokal, dan daftar per rentang tahun Hijriah.
require __DIR__ . '/../vendor/autoload.php';

use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Astronomy\TimeScale;
use PersisLabs\PersisTimes\Core\Dart;
use PersisLabs\PersisTimes\Core\Math\MathFunction;
use PersisLabs\PersisTimes\Service\LunarEclipseService;
use PersisLabs\PersisTimes\Service\SolarEclipseService;

$mf = new MathFunction();
$jd = new JulianDay();
$jam = fn (?float $x, float $tz) => $x === null ? '-' : $mf->dhhms(
    (float) $jd->jdkm($x, $tz, 'JAMDES'),
    secDecPlaces: 0
);

// 1) Gerhana Matahari global. blnH/thnH = bulan Hijriah tempat gerhana terjadi (akhir bulan).
$solar = new SolarEclipseService();
$g = $solar->solarEclipseGlobal(blnH: 9, thnH: 1445);
echo "Gerhana Matahari Ramadhan 1445 H (global):\n";
echo "  jenis       {$g->jenis}\n";
echo '  puncak      ' . $jd->jdkm($g->mxUT) . ' ' . $jam($g->mxUT, 0) . " UT\n";
echo '  di          ' . $mf->dddms($g->latMx, sdp: 0, posNegSign: 'LAT') . ', ' . $mf->dddms(
    $g->lonMx,
    sdp: 0,
    posNegSign: 'LON'
) . "\n";
echo '  magnitudo   ' . Dart::toFixed($g->magnitude, 4) . "\n";
echo '  totalitas   ' . $mf->dhhms($g->durasiTotalitas, optResult: 'MMSS', secDecPlaces: 0) . " (di titik puncak)\n";
echo '  lebar jalur ' . Dart::toFixed($g->lebar, 0) . " km\n";

// 2) Gerhana Matahari lokal: 20 April 2023 dilihat dari Jakarta.
$lokal = $solar->solarEclipseLocal(
    blnH: 9,
    thnH: 1444,
    gLon: 106.8456,
    gLat: -6.2088,
    elev: 8,
    pres: 1010,
    temp: 27,
    tmZn: 7,
);
echo "\nGerhana Matahari 20 April 2023 dari Jakarta:\n";
echo "  jenis       {$lokal->jenis}\n";
echo '  mulai       ' . $jam($lokal->u1UT, 7) . " WIB\n";
echo '  puncak      ' . $jam($lokal->mxUT, 7) . ' WIB (tinggi Matahari ' . Dart::toFixed($lokal->altMx, 1) . "°)\n";
echo '  selesai     ' . $jam($lokal->u4UT, 7) . " WIB\n";
echo '  magnitudo   ' . Dart::toFixed($lokal->magnitude, 3) . ', tertutup ' . Dart::toFixed($lokal->obscuration, 1)
    . "%\n";

// 3) Daftar gerhana Bulan 1447–1448 H (waktu dalam UT; tampilkan dalam WIB).
echo "\nGerhana Bulan 1447–1448 H (WIB):\n";
foreach ((new LunarEclipseService())->lunarEclipseGlobalRangeHijri(tahunAwalH: 1447, tahunAkhirH: 1448) as $e) {
    $total = $e->durasiTotal ? ', total ' . $mf->dhhm($e->durasiTotal, optResult: 'HHMM') : '';
    printf("  %-26s puncak %s  %s%s\n", $jd->jdkm($e->mx, 7), $jam($e->mx, 7), $e->jenis, $total);
}

// 4) Daftar gerhana Matahari global 1447–1450 H.
echo "\nGerhana Matahari 1447–1450 H:\n";
foreach ($solar->solarEclipseGlobalRangeHijri(tahunAwalH: 1447, tahunAkhirH: 1450, timeScale: TimeScale::jdUT) as $e) {
    printf("  %-26s %s\n", $jd->jdkm($e->mxUT), $e->jenis);
}
