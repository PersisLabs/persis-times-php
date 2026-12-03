# Changelog

Semua perubahan penting pada `persislabs/persis-times` dicatat di sini.
Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/), versi mengikuti [SemVer](https://semver.org/lang/id/).

## [0.1.1] - 2026-12-03

### Diubah

- Minimum PHP turun dari 8.6 ke **8.2**; library tidak memakai fitur PHP 8.3+. Dependency dev di-resolve untuk
  platform PHP 8.2 (`config.platform.php`) dan PHPUnit diganti ke 11.5 (berjalan di PHP 8.2+).
- CI menguji PHP 8.2, 8.3, 8.4, dan 8.5. Job gagal bila runner memasang patch yang lebih lama dari rilis keamanan
  8.2.36, 8.3.37, 8.4.28, atau 8.5.13.
- README menyebut syarat PHP 8.2+ dan merekomendasikan patch keamanan terbaru.

## [0.1.0] - 2026-12-02

Rilis pertama. Port PHP 1:1 dari library Dart [`persis_times`](https://pub.dev/packages/persis_times) v1.0.47,
mesin hisab aplikasi PERSIS TIMES (Dewan Hisab dan Rukyat PP Persatuan Islam), lewat port TypeScript
[`@persislabs/persis-times`](https://www.npmjs.com/package/@persislabs/persis-times).

### Ditambahkan

- **Posisi benda langit**: Matahari VSOP87D dan Bulan ELPMPP02 (38.326 suku), nutasi & obliquity, ΔT,
  juga versi Meeus (`SunCalculator`, `MoonCalculator`, `NutationCalculator`). `SunService` dan `MoonService`
  untuk ringkasan efemeris.
- **Waktu salat** (`SalatService`): 9 metode bawaan + `PrayerMethod::custom()`, ihtiyath per waktu, jadwal harian
  dan rentang tanggal, status lintang tinggi.
- **Kiblat** (`QiblaService`, `ArahKiblat`): arah bola, ellipsoid, dan Vincenty, jarak, bayangan kiblat harian,
  rashdul kiblat dan antipoda Ka'bah.
- **Kalender Hijriah** (`CalendarService`): kriteria MABIMS, Wujudul Hilal, Ummul Qura, dan Turki/KHGT,
  konversi dua arah, kalender aritmetik, hari pasaran, utilitas Julian Day (`JulianDay`).
- **Hisab awal bulan** (`HisabAwalBulanService`): ijtimak, ghurub, data hilal toposentris/geosentris,
  status kriteria; **peta visibilitas hilal** (`PetaVisibilitasService`).
- **Gerhana** (`LunarEclipseService`, `SolarEclipseService`): elemen Besselian, gerhana global dan lokal,
  daftar gerhana per rentang tahun Hijriah.
- **Rumus tingkat aplikasi** (`Extras`): kriteria Odeh, Yallop, Maunder, Bruin, SAAO, MABIMS, Turki/KHGT,
  peta zona visibilitas (`VisibilityEngine::computeVisibility()`), model Kastner, jarak Vincenty, hari raya &
  `RamadanHelper`, fase Bulan setahun.
- API PHP 8.6 yang idiomatis: model `final class` dengan properti publik, enum ber-*backing* string, parameter
  bernama. Tanpa dependency runtime dan hanya memakai ekstensi bawaan.
- README dengan 7 contoh siap jalan beserta output aslinya (identik dengan versi TypeScript).

### Akurasi

Diuji paritas terhadap package Dart asli dengan 16.073 kasus dari
[persis-times-fixtures](https://github.com/PersisLabs/persis-times-fixtures) v1.0.47 (base, astro, meeus,
salat, hisab, gerhana Bulan, gerhana Matahari, extras); hasilnya identik dalam toleransi relatif 1e-9. Format
string meniru Dart/JS (`double.toString()`, `toStringAsFixed`). Kejanggalan perilaku versi Dart sengaja
dipertahankan demi paritas dan ditandai `// CATATAN:` di kode sumber.

### Catatan

- Tabel deret VSOP87D/ELPMPP02 (±4,8 MB di `data/`) dimuat saat pertama dipakai. Aktifkan opcache agar tetap
  di shared memory, dan opcache JIT untuk mempercepat hitungan 2–3× (lihat bagian Performa di README).
- Untuk gerhana Matahari non-sentral, nilai `lebar` jalur bisa sangat besar dan tak bermakna (bayangan tidak
  mengenai Bumi); perlakukan nilai di atas ±1e5 km sebagai tidak terdefinisi.

[0.1.1]: https://github.com/PersisLabs/persis-times-php/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/PersisLabs/persis-times-php/releases/tag/v0.1.0
