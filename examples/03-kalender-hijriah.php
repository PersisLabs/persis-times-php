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
