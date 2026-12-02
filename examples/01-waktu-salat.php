<?php

// Waktu salat harian & bulanan (Jakarta, metode Persatuan Islam).
require __DIR__ . '/../vendor/autoload.php';

use PersisLabs\PersisTimes\Core\Math\MathFunction;
use PersisLabs\PersisTimes\Core\Prayer\PrayerMethod;
use PersisLabs\PersisTimes\Service\SalatService;

$mf = new MathFunction();
$salat = new SalatService();
$jakarta = ['gLon' => 106.8456, 'gLat' => -6.2088, 'elev' => 8, 'tmZn' => 7];

// 1) Jadwal satu hari. Setiap waktu berupa SalatValue {time: jam desimal | null, status}.
// Catatan PHP: `...$jakarta` (named args dari array) harus ditulis sebelum argumen bernama lain.
$hari = $salat->waktuSalatHarian(
    ...$jakarta,
    tglM: 2,
    blnM: 12,
    thnM: 2026,
    prayerMethod: PrayerMethod::persatuanIslam(),
);
echo "Jakarta, 2 Desember 2026 (Persatuan Islam):\n";
foreach (get_object_vars($hari) as $nama => $v) {
    printf("  %-9s %s\n", $nama, $v->isNormal() ? $mf->dhhm($v->time) : $v->status->value);
}

// 2) Bandingkan metode: sudut Subuh/Isya berbeda.
echo "\nSubuh & Isya per metode:\n";
foreach (
    [PrayerMethod::kemenagRI(), PrayerMethod::muhammadiyah(), PrayerMethod::muslimWorldLeague(),
    PrayerMethod::ummulQura()] as $m
) {
    $r = $salat->waktuSalatHarian(...$jakarta, tglM: 2, blnM: 12, thnM: 2026, prayerMethod: $m);
    printf("  %-20s subuh %s  isya %s\n", $m->name, $mf->dhhm($r->subuh->time), $mf->dhhm($r->isya->time));
}

// 3) Metode kustom + ihtiyath (menit pengaman) per waktu.
$kustom = $salat->waktuSalatHarian(
    ...$jakarta,
    tglM: 2,
    blnM: 12,
    thnM: 2026,
    prayerMethod: PrayerMethod::custom('Kustom -19/-17', -19, -17),
    ihtySubuh: 3,
    ihtyMagrib: 3,
);
printf(
    "\nKustom -19/-17 (+3 menit): subuh %s, magrib %s\n",
    $mf->dhhm($kustom->subuh->time),
    $mf->dhhm($kustom->magrib->time)
);

// 4) Jadwal rentang tanggal (mis. awal Ramadhan 1448 H). Nilai = jam desimal.
$rentang = $salat->getSalatRange(
    ...$jakarta,
    tglAwal: 8,
    blnAwal: 2,
    thnAwal: 2027,
    tglAkhir: 12,
    blnAkhir: 2,
    thnAkhir: 2027,
    prayerMethod: PrayerMethod::persatuanIslam(),
);
echo "\nTanggal      Subuh  Magrib Isya\n";
foreach ($rentang as $i => $row) {
    printf(
        "  %02d-02-2027 %s  %s  %s\n",
        8 + $i,
        $mf->dhhm($row['subuh']),
        $mf->dhhm($row['magrib']),
        $mf->dhhm($row['isya'])
    );
}

// 5) Lintang tinggi: status bukan "normal" ketika Matahari tidak cukup turun.
$oslo = $salat->waktuSalatHarian(
    tglM: 21,
    blnM: 6,
    thnM: 2027,
    gLon: 10.75,
    gLat: 59.91,
    elev: 0,
    tmZn: 2,
    prayerMethod: PrayerMethod::muslimWorldLeague(),
);
echo "\nOslo, 21 Juni 2027: subuh = {$oslo->subuh->status->value}, isya = {$oslo->isya->status->value}\n";
