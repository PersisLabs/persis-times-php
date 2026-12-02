<?php

// Arah & jarak kiblat, bayangan kiblat harian, rashdul kiblat.
require __DIR__ . '/../vendor/autoload.php';

use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Dart;
use PersisLabs\PersisTimes\Core\Math\MathFunction;
use PersisLabs\PersisTimes\Core\Qibla\ArahKiblat;
use PersisLabs\PersisTimes\Model\Qibla\QiblaEventResult;
use PersisLabs\PersisTimes\Service\QiblaService;

$mf = new MathFunction();
$jd = new JulianDay();

$q = (new QiblaService())->getQibla(tglM: 2, blnM: 12, thnM: 2026, gLon: 106.8456, gLat: -6.2088, tmZn: 7);
echo "Kiblat dari Jakarta:\n";
echo '  arah (bola)      ' . $mf->dddms($q->arahSpherical, sdp: 2) . "\n";
echo '  arah (ellipsoid) ' . $mf->dddms($q->arahEllipsoid, sdp: 2) . "\n";
echo '  arah (Vincenty)  ' . $mf->dddms($q->arahVincenty, sdp: 2) . '  = ' . Dart::toFixed($q->arahVincenty, 4)
    . "° dari utara\n";
echo '  jarak (Vincenty) ' . Dart::toFixed($q->jarakVincentyKm, 1) . " km\n";
echo '  bayangan kiblat 2 Des 2026: ' . ($q->bayangan1 === null ? '-' : $mf->dhhms($q->bayangan1, secDecPlaces: 0))
    . " WIB\n";

// Rashdul kiblat: Matahari tepat di atas Ka'bah (bayangan benda tegak mengarah kiblat).
$fmt = fn (QiblaEventResult $e) => $jd->jdkm($e->jd, 7) . ' pukul ' . $mf->dhhms((float) $jd->jdkm(
    $e->jd,
    7,
    'JAMDES'
), secDecPlaces: 0)
    . ' WIB';
echo "\nRashdul kiblat 2026 (tahun dari thnM):\n";
echo '  ' . $fmt($q->rashdul1) . "\n";
echo '  ' . $fmt($q->rashdul2) . "\n";

// Kota lain, langsung lewat ArahKiblat.
$ak = new ArahKiblat();
echo "\nArah kiblat (Vincenty) & jarak:\n";
foreach (
    [['London', -0.1276, 51.5072], ['New York', -74.006, 40.7128], ['Tokyo', 139.6917, 35.6895]] as [$kota, $lon,
    $lat]
) {
    $arah = $ak->arahQiblaVincenty($lon, $lat, 'PtoQ');
    $jarak = $ak->arahQiblaVincenty($lon, $lat, 'Dist') / 1000;
    printf("  %-9s %6s°  %s km\n", $kota, Dart::toFixed($arah, 2), Dart::toFixed($jarak, 0));
}
