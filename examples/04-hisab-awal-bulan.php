<?php

// Hisab awal bulan: data hilal Ramadhan 1448 H di Jakarta, saat ghurub hari ijtimak & sehari sesudahnya.
require __DIR__ . '/../vendor/autoload.php';

use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Dart;
use PersisLabs\PersisTimes\Core\Math\MathFunction;
use PersisLabs\PersisTimes\Service\HisabAwalBulanService;

$mf = new MathFunction();
$jd = new JulianDay();
$tmZn = 7;
$waktu = fn (float $x) => $jd->jdkm($x, $tmZn) . ' ' . $mf->dhhms(
    (float) $jd->jdkm($x, $tmZn, 'JAMDES'),
    secDecPlaces: 0
) . ' WIB';
$status = fn (float $s) => $s == 1 ? 'memenuhi' : 'tidak memenuhi';

foreach ([0, 1] as $tbhHari) {
    $h = (new HisabAwalBulanService())->hitung(
        blnH: 9,
        thnH: 1448,         // bulan yang dicari awalnya
        gLon: 106.8456,
        gLat: -6.2088,
        elev: 8,
        tmZn: $tmZn,
        pres: 1010,
        temp: 27,
        tbhHari: $tbhHari,           // 0 = ghurub hari ijtimak, 1 = sehari sesudahnya
        optKriteria: 1,
    );

    echo "Hilal awal Ramadhan 1448 H, Jakarta (tbhHari = $tbhHari)\n";
    echo '  Ijtimak (geosentris)   ' . $waktu($h->geojdIjtimak) . "\n";
    echo '  Ghurub Matahari        ' . $waktu($h->sunsetJD) . "\n";
    echo '  Terbenam Bulan         ' . ($h->moonsetJD ? $waktu($h->moonsetJD) : '-') . "\n";
    echo '  Umur hilal             ' . $mf->dhhm(($h->sunsetJD - $h->geojdIjtimak) * 24, optResult: 'HHMM') . "\n";
    echo '  Tinggi hilal hakiki    ' . $mf->dddms($h->moonTopo->altitudeAirlessCenter, sdp: 0)
        . " (toposentris, pusat piringan)\n";
    echo "  Tinggi hilal mar'i     " . $mf->dddms($h->moonTopo->altitudeObservedUpper, sdp: 0)
        . " (+refraksi, piringan atas)\n";
    echo '  Elongasi (geo / topo)  ' . Dart::toFixed($h->hilal->elongationGeo, 2) . '° / '
        . Dart::toFixed($h->hilal->elongationTopo, 2)
        . "°\n";
    echo '  q Odeh                 ' . Dart::toFixed($h->hilal->qOdeh, 3) . "\n";
    echo '  Kriteria MABIMS        ' . $status($h->imkanMabimsStatus) . "\n";
    echo '  Kriteria Turki/KHGT    ' . $status($h->imkanTurkiStatus) . "\n";
    echo '  Wujudul hilal          ' . $status($h->wujudHilalStatus) . "\n\n";
}
