<?php

// Rumus tingkat aplikasi PERSIS TIMES: kriteria visibilitas hilal, peta visibilitas, Kastner,
// jarak Vincenty, hari raya & Ramadan, fase Bulan.
require __DIR__ . '/../vendor/autoload.php';

use PersisLabs\PersisTimes\Core\Dart;
use PersisLabs\PersisTimes\Core\Math\MathFunction;
use PersisLabs\PersisTimes\Extras\FaseBulan;
use PersisLabs\PersisTimes\Extras\HariRaya;
use PersisLabs\PersisTimes\Extras\Kastner;
use PersisLabs\PersisTimes\Extras\KastnerInput;
use PersisLabs\PersisTimes\Extras\KastnerMode;
use PersisLabs\PersisTimes\Extras\KastnerObserver;
use PersisLabs\PersisTimes\Extras\KastnerOptics;
use PersisLabs\PersisTimes\Extras\RamadanHelper;
use PersisLabs\PersisTimes\Extras\TanggalSipil;
use PersisLabs\PersisTimes\Extras\Vincenty;
use PersisLabs\PersisTimes\Extras\VisibilityEngine as VE;

$mf = new MathFunction();

// 1) Kriteria visibilitas hilal di satu titik (ghurub 7 Feb 2027, Jakarta).
$astro = VE::astroUntukAkurasi('Akurasi Sedang'); // Meeus; "Akurasi Tinggi" = VSOP87/ELPMPP02
$ijt = VE::preHitungIjtimak(9, 1448);              // ijtimak menjelang Ramadhan 1448 H
$v = VE::sunsetValues(7, 2, 2027, -6.2088, 106.8456, $ijt->jdIjtimak, $astro->sn, $astro->mo);
$ya = fn (float $x) => $x >= 0 ? 'ya' : 'tidak';
$f = Dart::toFixed(...);
echo "Visibilitas hilal, ghurub 7 Feb 2027, Jakarta:\n";
echo "  tinggi topo {$f($v->moonAltTopo, 2)}°, mar'i {$f($v->moonAltMari, 2)}°, ARCV {$f($v->arcv,
    2)}°, DAZ {$f($v->daz,
    2)}°, W {$f($v->w, 3)}'\n";
echo '  Odeh   q = ' . $f(VE::qOdeh($v->arcv, $v->w), 3) . "   (≥ 5.65 mata telanjang, ≥ 2.00 alat bantu optik)\n";
echo '  Yallop q = ' . $f(VE::qYallop($v->arcvGeo, $v->wYallop), 3) . "   (> 0.216 mudah terlihat)\n";
echo '  Maunder  = ' . $f(VE::maunder($v->arcv, $v->daz), 3) . '   terpenuhi: ' . $ya(VE::maunder($v->arcv, $v->daz))
    . "\n";
echo '  Bruin    = ' . $f(VE::bruin($v->arcv, $v->w), 3) . '   terpenuhi: ' . $ya(VE::bruin($v->arcv, $v->w)) . "\n";
$s = VE::saao($v->moonAltTopo, $v->daz);
echo '  SAAO     = optik ' . $f($s->v1, 3) . ', mata ' . $f($s->v2, 3) . "\n";
echo '  MABIMS   = ' . $f(VE::kriteriaMabims($v->moonAltMari, $v->eloGeo), 3) . '   terpenuhi: '
    . $ya(VE::kriteriaMabims(
        $v->moonAltMari,
        $v->eloGeo
    )) . "\n";
echo '  Turki    = ' . $f(VE::kriteriaTurki($v->moonAltGeo, $v->eloGeo), 3) . '   terpenuhi: ' . $ya(VE::kriteriaTurki(
    $v->moonAltGeo,
    $v->eloGeo
)) . "\n";

// 2) Peta zona visibilitas global (poligon [lat, lon] siap digambar di Leaflet/Mapbox/Google Maps).
$peta = VE::computeVisibility(blnH: 9, thnH: 1448, tbhHari: 1, method: 'Odeh', latStep: 5);
echo "\nPeta Odeh 1 Ramadhan 1448 H (ghurub {$peta->info->tglM}-{$peta->info->blnM}-{$peta->info->thnM}):\n";
foreach (
    ['A: mata telanjang', 'B: alat optik, bisa mata', 'C: alat optik saja', 'merah: tidak mungkin'] as $i => $nama
) {
    printf("  zona %-26s poligon %d titik\n", $nama, count($peta->polygons[$i]));
}
echo '  garis ketinggian 0°–5°: ' . count(array_filter($peta->altitudeLines, fn ($l) => count($l) > 0)) . " garis\n";

// 3) Model Kastner: kecerahan hilal relatif terhadap langit senja (Dm ≥ 1 = berpeluang terlihat).
$k = Kastner::hitungKastner(new KastnerInput(
    blnH: 9,
    thnH: 1448,
    tambahHari: 1,
    jumlahMenit: 40,
    mode: KastnerMode::kasatMata,
    obs: new KastnerObserver(name: 'INDONESIA Jakarta', lat: -6.2088, lon: 106.8456, elev: 8, tz: 7),
    sky: new KastnerOptics(),
    hilal: new KastnerOptics(),
));
echo "\nKastner {$k->namaBulan} {$k->thnH} H, {$k->lokasi}, {$k->masehi}, ghurub {$k->sunsetStr}:\n";
foreach (['bersih (k=0.2)', 'moderat (k=0.4)', 'kotor (k=0.6)'] as $i => $langit) {
    printf("  langit %-16s Dm maks %s, pertama terlihat %s\n", $langit, $f(max($k->dm[$i]), 2), $k->firstStr[$i]);
}

// 4) Jarak geodesik Vincenty (WGS84).
$d = Vincenty::vincentyDistance(-6.2088, 106.8456, -6.9175, 107.6191); // Jakarta → Bandung
echo "\nJakarta → Bandung: {$f($d->jarakKm, 2)} km, azimut {$f($d->azimutAwal, 2)}°\n";

// 5) Hari raya berikutnya & malam Ramadhan (kalender "mabims" | "turki" | "ummulqura").
foreach (['mabims', 'turki'] as $key) {
    $h = HariRaya::hariRayaBerikutnya($key, new TanggalSipil(tahun: 2026, bulan: 12, tanggal: 2));
    printf(
        "Hari raya (%-6s): 1 Ramadhan %s, Idulfitri %s, Iduladha %s\n",
        $key,
        substr($h->ramadan->iso, 0, 10),
        substr(
            $h->fitri->iso,
            0,
            10
        ),
        substr($h->adha->iso, 0, 10)
    );
}
$rh = new RamadanHelper();
$b = fn (bool $x) => $x ? 'true' : 'false';
echo 'Malam 7 Feb 2027 sudah Ramadhan? ' . $b($rh->isRamadanMalam(7, 2, 2027, 'mabims')) . '; malam 6 Feb? '
    . $b($rh->isRamadanMalam(
        6,
        2,
        2027,
        'mabims'
    )) . "\n";

// 6) Fase Bulan setahun (waktu lokal).
echo "\nFase Bulan Januari–Februari 2027 (WIB):\n";
foreach (array_filter(FaseBulan::faseBulanSetahun(2027, 7), fn ($e) => $e->bulan <= 2) as $e) {
    printf(
        "  %02d-%02d-%d %s  %s\n",
        $e->tanggal,
        $e->bulan,
        $e->tahun,
        $mf->dhhm($e->hour),
        FaseBulan::NAMA_FASE_BULAN[$e->kind]
    );
}
