# persislabs/persis-times (PHP)

Port PHP dari library Dart [`persis_times`](https://pub.dev/packages/persis_times) **v1.0.47**, yaitu mesin hisab
aplikasi **PERSIS TIMES** (Dewan Hisab dan Rukyat PP Persatuan Islam). Backend PHP (Laravel, Symfony, WordPress,
atau PHP murni) bisa memakai **rumus yang sama persis** dengan aplikasi Android/iOS Flutter-nya:

- Posisi Matahari **VSOP87D** & Bulan **ELPMPP02** (38.326 suku koreksi), juga versi **Meeus**
- **Waktu salat** (9 metode bawaan + kustom, ihtiyath, status lintang tinggi)
- **Arah kiblat** (bola, ellipsoid, Vincenty), bayangan kiblat harian, **rashdul kiblat** & antipoda Ka'bah
- **Kalender Hijriah**: MABIMS, Wujudul Hilal, Ummul Qura, Turki/KHGT, juga kalender aritmetik
- **Hisab awal bulan** & data hilal, **peta visibilitas hilal**
- **Gerhana Bulan & Matahari**: elemen Besselian, global & lokal, daftar per rentang tahun Hijriah
- Rumus tingkat aplikasi (`Extras`): kriteria Odeh, Yallop, Maunder, Bruin, SAAO, MABIMS, KHGT, peta zona
  visibilitas, model Kastner, jarak Vincenty, hari raya & Ramadan, fase Bulan

Tanpa dependency runtime dan tanpa ekstensi tambahan (tidak butuh `bcmath`, `gmp`, atau `mbstring`).

Port bahasa lain:

- JavaScript/TypeScript [`@persislabs/persis-times`](https://github.com/PersisLabs/falak-libs/tree/main/packages/persis-times)
- Java/Kotlin [`io.github.persislabs:persis-times`](https://github.com/PersisLabs/persis-times-java)
- Go [`github.com/PersisLabs/persis-times-go`](https://github.com/PersisLabs/persis-times-go)
- Rust [`persis-times`](https://github.com/PersisLabs/persis-times-rust)
- Dart/Flutter [`persislabs_persis_times`](https://github.com/PersisLabs/persis-times-dart) (pelengkap `persis_times`: rumus tingkat aplikasi + API bertipe)

## Instalasi

```bash
composer require persislabs/persis-times
```

Butuh **PHP 8.2** atau lebih baru, tanpa ekstensi tambahan. CI menguji PHP 8.2, 8.3, 8.4, dan 8.5.

> **Keamanan:** pakai patch terbaru di cabang PHP Anda, minimal **8.2.36**, **8.3.37**, **8.4.28**, atau **8.5.13**
> (rilis keamanan). Patch yang lebih lama mengandung celah yang sudah diketahui publik.

## Akurasi: identik dengan versi Dart

Setiap modul diuji paritas terhadap package Dart asli memakai fixture dari
[persis-times-fixtures](https://github.com/PersisLabs/persis-times-fixtures): 16.073 kasus yang dihasilkan dengan
menjalankan `persis_times` 1.0.47 di Dart, dipakai bersama oleh semua port. Hasil PHP cocok di semua area (toleransi
relatif 1e-9), dan untuk modul astronomi inti **identik bit per bit**. Contoh di bawah juga menghasilkan output yang
sama persis, baris per baris, dengan contoh di port TypeScript.

| Area | Isi | Kasus |
|---|---|---|
| `base` | Julian Day, ΔT, format sudut & jam | 1.370 |
| `astro` | VSOP87D, ELPMPP02, nutasi | 4.454 |
| `meeus` | algoritma Meeus | 3.718 |
| `salat` | waktu salat, kalender, efemeris | 2.982 |
| `hisab` | kiblat, hisab awal bulan, peta visibilitas | 1.498 |
| `lunar` | gerhana Bulan | 517 |
| `solar` | gerhana Matahari | 511 |
| `extras` | kriteria visibilitas, Kastner, Vincenty, hari raya, fase Bulan | 1.023 |

## Opsi koreksi (opt-in)

Beberapa perilaku Dart 1.0.47 menyimpang dari rujukan ([falak-libs#21](https://github.com/PersisLabs/falak-libs/issues/21),
[falak-libs#22](https://github.com/PersisLabs/falak-libs/issues/22)). Bawaannya dibiarkan identik dengan aplikasi
PERSIS TIMES (tetap lolos uji paritas); koreksinya bisa dipilih, sama seperti port TypeScript 0.3.0:

```php
use PersisLabs\PersisTimes\Core\Astronomy\DeltaTModel;
use PersisLabs\PersisTimes\Core\Astronomy\DynamicalTime;
use PersisLabs\PersisTimes\Core\Prayer\PrayerMethod;
use PersisLabs\PersisTimes\Core\Qibla\ArahKiblat;

// ΔT dengan koefisien NASA yang benar + observasi IERS 1973–2027 (berangsur kembali ke polinom sampai 2050).
// Berlaku global untuk seluruh library (kalender, hisab, gerhana). Memperbaiki panjang bulan tidak wajar di
// 1246–1276 H. Kembalikan dengan DynamicalTime::setModel(DeltaTModel::persis).
DynamicalTime::setModel(DeltaTModel::koreksi); // atau DynamicalTime::setModel('koreksi')
DynamicalTime::model();                        // model aktif
(new DynamicalTime())->deltaTKoreksi($jd);     // ΔT model koreksi tanpa mengubah model aktif

PrayerMethod::islamicSocietyNorthAmerica15(); // ISNA −15°/−15° (tidak masuk predefined(); entri bawaan tetap −18°/−18°)
(new ArahKiblat())->jarakQiblatSphericalRataRata(106.8456, -6.2088); // jari-jari rata-rata 6.371,0088 km
// ArahKiblat::R_RATA_RATA_KM = 6371.0088; jari-jari lain lewat argumen ketiga (radiusKm).

// HisabAwalBulanService::hitung(..., koreksiTrue: true): longitudeTrue/latitudeTrue Bulan bernilai geometris
// ArahKiblat::rashdulQiblatBulan($tahun, $tmZn, koreksi: true) dan
// QiblaService::getRashdulBulanRange(..., koreksi: true): rashdul Bulan pada kulminasi atas (bawaan: bawah)
```

| Opsi | Bawaan (Dart) | Dengan koreksi |
|---|---|---|
| `DynamicalTime::setModel(DeltaTModel::koreksi)` | Salah ketik koefisien ΔT di 1800–1860, 1860–1900, 1900–1920, 1986–2005 | Koefisien NASA Espenak–Meeus yang benar + tabel IERS |
| `PrayerMethod::islamicSocietyNorthAmerica15()` | ISNA −18°/−18° | ISNA −15°/−15° |
| `koreksiTrue: true` | `longitudeTrue` = nilai apparent | Nilai geometris (tanpa Δψ/aberasi) |
| `jarakQiblatSphericalRataRata()` | Jari-jari ekuator 6.378,137 km | Jari-jari rata-rata 6.371,0088 km |
| `koreksi: true` (rashdul Bulan) | Kulminasi bawah (12 jam terlalu awal) | Kulminasi atas, iterasi Newton sudut waktu Bulan |

## Konvensi

- Namespace `PersisLabs\PersisTimes\...`: `Core\Astronomy`, `Core\Math`, `Core\Prayer`, `Core\Qibla`, `Model\*`,
  `Service`, `Extras`.
- Nama class dan method **sama dengan versi Dart/TypeScript**. Parameter bernama Dart (`{required int blnH, ...}`)
  menjadi **named arguments** PHP: `$service->hitung(blnH: 9, thnH: 1448, ...)`.
- Bujur **timur positif**, lintang **utara positif**, dalam derajat desimal.
- `tmZn` = zona waktu dalam jam (WIB = 7, WITA = 8, WIT = 9).
- `elev` = ketinggian tempat (meter), `pres` = tekanan udara (mbar), `temp` = suhu (°C).
- `jd` = Julian Day (UT), `deltaT` = ΔT dalam detik (`(new DynamicalTime())->deltaT($jd)`).
- Waktu dikembalikan sebagai **jam desimal** lokal. Format dengan `(new MathFunction())->dhhm($jam)` → `"11:41"`,
  `dhhms($jam)` → `"11:41:07.12"`, sudut dengan `dddms($derajat)` → `"295° 09’ 06.258”"`.
- Untuk mencetak angka seperti Dart/JS (tanpa pembulatan 14 digit bawaan PHP), pakai `Core\Dart::toFixed($x, 2)`
  atau `Core\Dart::jsStr($x)`.

## Cara pakai

Semua contoh di bawah dijalankan sungguhan (`php examples/<file>.php`). Blok **Hasil** adalah output aslinya,
diperbarui dengan `composer examples` dan dicek oleh test.

### Waktu salat

<!-- contoh:01-waktu-salat.php -->
```php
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
```

Hasil:

```text
Jakarta, 2 Desember 2026 (Persatuan Islam):
  subuh     04:03
  syuruk    05:27
  duha      05:42
  zuhur     11:41
  asar      15:07
  magrib    17:56
  isya      19:11
  nisfuLail 22:59

Subuh & Isya per metode:
  Kemenag RI           subuh 04:03  isya 19:11
  Muhammadiyah         subuh 04:12  isya 19:11
  Muslim World League  subuh 04:12  isya 19:06
  Ummul Qura           subuh 04:10  isya 19:26

Kustom -19/-17 (+3 menit): subuh 04:11, magrib 17:59

Tanggal      Subuh  Magrib Isya
  08-02-2027 04:35  18:17  19:28
  09-02-2027 04:36  18:17  19:28
  10-02-2027 04:36  18:17  19:28
  11-02-2027 04:36  18:16  19:28
  12-02-2027 04:37  18:16  19:27

Oslo, 21 Juni 2027: subuh = bright, isya = bright
```
<!-- /contoh -->

### Arah kiblat & rashdul kiblat

<!-- contoh:02-kiblat.php -->
```php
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
```

Hasil:

```text
Kiblat dari Jakarta:
  arah (bola)      295° 09’ 06.26”
  arah (ellipsoid) 295° 00’ 20.56”
  arah (Vincenty)  295° 01’ 28.85”  = 295.0247° dari utara
  jarak (Vincenty) 7922.2 km
  bayangan kiblat 2 Des 2026: 08:49:02 WIB

Rashdul kiblat 2026 (tahun dari thnM):
  Kamis, 28 Mei 2026 pukul 16:17:58 WIB
  Rabu, 15 Juli 2026 pukul 16:26:42 WIB

Arah kiblat (Vincenty) & jarak:
  London    118.87°  4795 km
  New York   58.40°  10324 km
  Tokyo     293.09°  9491 km
```
<!-- /contoh -->

### Kalender Hijriah

<!-- contoh:03-kalender-hijriah.php -->
```php
<?php

// Kalender Hijriah: konversi Masehi ↔ Hijriah dengan 4 kriteria + kalender aritmetik.
require __DIR__ . '/../vendor/autoload.php';

use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Dart;
use PersisLabs\PersisTimes\Service\CalendarService;

$cal = new CalendarService();
$jd = new JulianDay();

// 1) Masehi → Hijriah (tanggal sipil, Hijriah berganti saat ghurub tidak diperhitungkan di sini).
echo "2 Desember 2026 menurut tiap kriteria:\n";
echo '  MABIMS         ' . $cal->serviceKalenderHijriahMABIMS(2, 12, 2026) . "\n";
echo '  Wujudul Hilal  ' . $cal->serviceKalenderHijriahWH(2, 12, 2026) . "\n";
echo '  Ummul Qura     ' . $cal->serviceKalenderHijriahUQ(2, 12, 2026) . "\n";
echo '  Turki / KHGT   ' . $cal->serviceKalenderHijriahTURKI(2, 12, 2026) . "\n";

// 2) Hijriah → Masehi: abq*(bulan, tahun) = JD tanggal 1 bulan Hijriah tersebut.
echo "\nAwal bulan penting 1448 H:\n";
$kriteria = [
    'MABIMS' => $cal->abqMabims(...),
    'Wujudul Hilal' => $cal->abqWujudulHilal(...),
    'Ummul Qura' => $cal->abqUmmulQura(...),
    'Turki/KHGT' => $cal->abqTurki(...),
];
foreach ([['1 Ramadhan', 9], ['1 Syawal', 10], ['1 Zulhijjah', 12]] as [$bulan, $b]) {
    echo "  $bulan\n";
    foreach ($kriteria as $nama => $abq) {
        printf("    %-14s %s\n", $nama, $jd->jdkm($abq($b, 1448), 7));
    }
}

// 3) Julian Day & kalender aritmetik (urfi).
$jdNow = $jd->kmjd(2, 12, 2026, 19.5, 7); // 2 Des 2026 pukul 19.30 WIB
echo "\nJD 2 Des 2026 19:30 WIB = " . Dart::jsStr($jdNow) . "\n";
echo 'Kembali ke Masehi       = ' . $jd->jdkm($jdNow, 7) . ' (jam ' . $jd->jdkm($jdNow, 7, 'JAMDES') . ")\n";
echo 'Hijriah aritmetik       = ' . $jd->jdkh($jdNow, 7, 2, 2) . "\n";
$cjdn = floor($jdNow + 0.5 + 7 / 24);
echo 'Hari pasaran            = ' . $jd->cjdnkh($cjdn, optResult: 'HARI') . ' ' . $jd->cjdnkh(
    $cjdn,
    optResult: 'PASARAN'
) . "\n";
```

Hasil:

```text
2 Desember 2026 menurut tiap kriteria:
  MABIMS         Rabu, 2 Desember 2026 M | 22 Jumadal Akhirah 1448 H
  Wujudul Hilal  Rabu, 2 Desember 2026 M | 22 Jumadal Akhirah 1448 H
  Ummul Qura     Rabu, 2 Desember 2026 M | 22 Jumadal Akhirah 1448 H
  Turki / KHGT   Rabu, 2 Desember 2026 M | 23 Jumadal Akhirah 1448 H

Awal bulan penting 1448 H:
  1 Ramadhan
    MABIMS         Senin, 8 Februari 2027
    Wujudul Hilal  Senin, 8 Februari 2027
    Ummul Qura     Senin, 8 Februari 2027
    Turki/KHGT     Senin, 8 Februari 2027
  1 Syawal
    MABIMS         Rabu, 10 Maret 2027
    Wujudul Hilal  Rabu, 10 Maret 2027
    Ummul Qura     Selasa, 9 Maret 2027
    Turki/KHGT     Selasa, 9 Maret 2027
  1 Zulhijjah
    MABIMS         Sabtu, 8 Mei 2027
    Wujudul Hilal  Sabtu, 8 Mei 2027
    Ummul Qura     Jum'at, 7 Mei 2027
    Turki/KHGT     Jum'at, 7 Mei 2027

JD 2 Des 2026 19:30 WIB = 2461377.0208333335
Kembali ke Masehi       = Rabu, 2 Desember 2026 (jam 19.5)
Hijriah aritmetik       = Rabu, 21 Jumadal Akhirah 1448
Hari pasaran            = Rabu Pon
```
<!-- /contoh -->

### Hisab awal bulan (data hilal)

<!-- contoh:04-hisab-awal-bulan.php -->
```php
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
```

Hasil:

```text
Hilal awal Ramadhan 1448 H, Jakarta (tbhHari = 0)
  Ijtimak (geosentris)   Sabtu, 6 Februari 2027 22:56:04 WIB
  Ghurub Matahari        Sabtu, 6 Februari 2027 18:17:31 WIB
  Terbenam Bulan         Sabtu, 6 Februari 2027 18:06:00 WIB
  Umur hilal             -04h 39m
  Tinggi hilal hakiki    -3° 34’ 28” (toposentris, pusat piringan)
  Tinggi hilal mar'i     -2° 52’ 14” (+refraksi, piringan atas)
  Elongasi (geo / topo)  2.18° / 2.95°
  q Odeh                 -9.678
  Kriteria MABIMS        tidak memenuhi
  Kriteria Turki/KHGT    tidak memenuhi
  Wujudul hilal          tidak memenuhi

Hilal awal Ramadhan 1448 H, Jakarta (tbhHari = 1)
  Ijtimak (geosentris)   Sabtu, 6 Februari 2027 22:56:04 WIB
  Ghurub Matahari        Ahad, 7 Februari 2027 18:17:25 WIB
  Terbenam Bulan         Ahad, 7 Februari 2027 18:46:33 WIB
  Umur hilal             19h 21m
  Tinggi hilal hakiki    5° 59’ 02” (toposentris, pusat piringan)
  Tinggi hilal mar'i     6° 26’ 36” (+refraksi, piringan atas)
  Elongasi (geo / topo)  8.93° / 8.15°
  q Odeh                 0.694
  Kriteria MABIMS        memenuhi
  Kriteria Turki/KHGT    memenuhi
  Wujudul hilal          memenuhi
```
<!-- /contoh -->

### Gerhana Matahari & Bulan

<!-- contoh:05-gerhana.php -->
```php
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
```

Hasil:

```text
Gerhana Matahari Ramadhan 1445 H (global):
  jenis       Sentral Total
  puncak      Senin, 8 April 2024 18:17:18 UT
  di          25° 17’ 24”N, 104° 08’ 21”W
  magnitudo   1.0566
  totalitas   04m 29s (di titik puncak)
  lebar jalur 198 km

Gerhana Matahari 20 April 2023 dari Jakarta:
  jenis       GERHANA MATAHARI SEBAGIAN
  mulai       09:29:22 WIB
  puncak      10:45:18 WIB (tinggi Matahari 65.9°)
  selesai     12:06:37 WIB
  magnitudo   0.498, tertutup 39.0%

Gerhana Bulan 1447–1448 H (WIB):
  Senin, 8 September 2025    puncak 01:11:46  GERHANA BULAN TOTAL, total 01h 22m
  Selasa, 3 Maret 2026       puncak 18:33:40  GERHANA BULAN TOTAL, total 00h 58m
  Jum'at, 28 Agustus 2026    puncak 11:12:52  GERHANA BULAN SEBAGIAN
  Ahad, 21 Februari 2027     puncak 06:12:52  GERHANA BULAN PENUMBRAL

Gerhana Matahari 1447–1450 H:
  Ahad, 21 September 2025    Non Sentral Sebagian
  Selasa, 17 Februari 2026   Sentral Cincin
  Rabu, 12 Agustus 2026      Sentral Total
  Sabtu, 6 Februari 2027     Sentral Cincin
  Senin, 2 Agustus 2027      Sentral Total
  Rabu, 26 Januari 2028      Sentral Cincin
  Sabtu, 22 Juli 2028        Sentral Total
  Ahad, 14 Januari 2029      Non Sentral Sebagian
```
<!-- /contoh -->

### Posisi Matahari & Bulan

<!-- contoh:06-posisi-matahari-bulan.php -->
```php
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
```

Hasil:

```text
2 Des 2026 06:00 WIB, Jakarta (JD 2461376.4583333335, ΔT 72.48 s)
  Matahari: deklinasi -21° 54’ 47.1”, jarak 0.986039 AU
  Bulan   : RA 11:14:15.6, deklinasi 2° 37’ 24.4”
            jarak 381275 km, iluminasi 42.6%
            tinggi 79.29°, azimut 33.90°
            terbit 00:15, transit 06:24, terbenam 12:35 WIB

Fungsi tingkat rendah:
  bujur ekliptika Matahari (apparent) 249.763035°
  equation of time                   +10m 49.4s
  tinggi Bulan toposentris (htc)     79.2012°
  elongasi Bulan–Matahari (geo)      81.3087°
  deklinasi Matahari Meeus vs VSOP   -21.912953° vs -21.913073°

Format:
  dddms(-6.2088, LINTANG)  6° 12’ 31.68” LS
  dddms(106.8456, BUJUR)   106° 50’ 44.16” BT
  dhhms(17.9333)           17:55:59.88
  dhhm(17.9333)            17:56
```
<!-- /contoh -->

### Rumus tingkat aplikasi (`Extras`)

<!-- contoh:07-extras.php -->
```php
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
```

Hasil:

```text
Visibilitas hilal, ghurub 7 Feb 2027, Jakarta:
  tinggi topo 6.07°, mar'i 6.21°, ARCV 6.91°, DAZ 4.30°, W 0.150'
  Odeh   q = 0.682   (≥ 5.65 mata telanjang, ≥ 2.00 alat bantu optik)
  Yallop q = -0.290   (> 0.216 mudah terlihat)
  Maunder  = -3.424   terpenuhi: tidak
  Bruin    = -4.150   terpenuhi: tidak
  SAAO     = optik 0.202, mata -1.695
  MABIMS   = 2.518   terpenuhi: ya
  Turki    = 0.918   terpenuhi: ya

Peta Odeh 1 Ramadhan 1448 H (ghurub 7-2-2027):
  zona A: mata telanjang          poligon 237 titik
  zona B: alat optik, bisa mata   poligon 237 titik
  zona C: alat optik saja         poligon 237 titik
  zona merah: tidak mungkin       poligon 237 titik
  garis ketinggian 0°–5°: 5 garis

Kastner Ramadhan 1448 H, JAKARTA, INDONESIA, Ahad, 7 Februari 2027 M, ghurub 18:17:25:
  langit bersih (k=0.2)   Dm maks 0.64, pertama terlihat -
  langit moderat (k=0.4)  Dm maks -2.95, pertama terlihat -
  langit kotor (k=0.6)    Dm maks -5.85, pertama terlihat -

Jakarta → Bandung: 116.02 km, azimut 132.54°
Hari raya (mabims): 1 Ramadhan 2027-02-08, Idulfitri 2027-03-10, Iduladha 2027-05-17
Hari raya (turki ): 1 Ramadhan 2027-02-08, Idulfitri 2027-03-09, Iduladha 2027-05-16
Malam 7 Feb 2027 sudah Ramadhan? true; malam 6 Feb? false

Fase Bulan Januari–Februari 2027 (WIB):
  08-01-2027 03:24  Bulan Baru (New Moon)
  16-01-2027 03:34  Kuartir Pertama
  22-01-2027 19:17  Bulan Purnama (Full Moon)
  29-01-2027 17:56  Kuartir Akhir
  06-02-2027 22:56  Bulan Baru (New Moon)
  14-02-2027 14:58  Kuartir Pertama
  21-02-2027 06:24  Bulan Purnama (Full Moon)
  28-02-2027 12:16  Kuartir Akhir
```
<!-- /contoh -->

## Performa

- Tabel VSOP87D/ELPMPP02 (±4,8 MB sumber) dimuat dari `data/` saat pertama dipakai, sekali per proses. Dengan
  **opcache** (PHP-FPM/production), array-nya tinggal di shared memory sehingga tidak dimuat ulang per request.
- Perhitungan Bulan menjumlahkan puluhan ribu suku. Aktifkan **opcache JIT** untuk mempercepat 2–3×:
  `opcache.enable=1`, `opcache.jit=tracing`, `opcache.jit_buffer_size=64M` (di ARM64 maksimal 128M). Hasilnya
  tetap identik.
- Fungsi yang mencari awal bulan Hijriah (`CalendarService::serviceKalenderHijriah*`, `abq*`) melakukan banyak hisab
  sekaligus. Simpan hasilnya (cache) bila dipanggil berulang.

## Pengembangan

```bash
composer install
composer fixtures:fetch   # unduh fixture paritas (dipin di tests/fixtures.lock.json, sha256 diverifikasi)
composer test             # fixtures:fetch + PHPUnit (dengan opcache JIT)
composer lint             # PHP_CodeSniffer (PSR-12)
composer examples         # jalankan examples/ & perbarui blok "Hasil" di README
composer convert-data     # regenerasi data/ dari package Dart di ~/.pub-cache
```

Panduan port & semantik angka Dart vs PHP ada di [PORTING.md](PORTING.md). Kejanggalan di kode Dart sengaja
**dipertahankan** demi paritas, dan ditandai `// CATATAN:` di sumber. Untuk menguji dengan fixture lokal, set
`PERSIS_TIMES_FIXTURES=<folder>`.

## Lisensi

MIT. Lihat [LICENSE](LICENSE). Rumus dan data berasal dari package Dart `persis_times` (Abu Sabda: Dewan Hisab dan
Rukyat PP PERSIS).
