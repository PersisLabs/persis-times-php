<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

use PersisLabs\PersisTimes\Service\CalendarService;

/**
 * Port `extras/hari-raya.ts` (= `_cjdnAwalBulan` / `hitungHariRayaIsolate`,
 * lib/pages/home_page/helpers/compute_helpers.dart aplikasi PERSIS TIMES; `RamadanHelper` → {@see RamadanHelper}):
 * tanggal hari raya berikutnya (1 Ramadan, 1 Syawal, 10 Zulhijah) menurut kalender pilihan:
 * `'mabims'` | `'turki'` | `'ummulqura'` (selain itu → MABIMS).
 *
 * TANGGAL: aslinya memakai `DateTime` lokal Dart (bergantung zona waktu perangkat). Di sini API
 * memakai TANGGAL SIPIL murni (tahun, bulan, tanggal) — yaitu tanggal kalender lokal pengguna —
 * dan semua aritmetika hari dikerjakan sebagai bilangan hari murni, sehingga hasil tidak bergantung
 * zona waktu mesin.
 */
final class HariRaya
{
    /** [nama, bulan Hijriah, tanggal Hijriah]. */
    private const TARGETS = [
        ['ramadan', 9, 1],
        ['fitri', 10, 1],
        ['adha', 12, 10],
    ];

    private static ?CalendarService $cal = null;

    private static function cal(): CalendarService
    {
        return self::$cal ??= new CalendarService();
    }

    /** JD awal bulan Hijriah (abq) menurut kalender `$key`. */
    public static function abqKalender(string $key, float $blnH, float $thnH): float
    {
        return match ($key) {
            'turki' => self::cal()->abqTurki($blnH, $thnH),
            'ummulqura' => self::cal()->abqUmmulQura($blnH, $thnH),
            default => self::cal()->abqMabims($blnH, $thnH),
        };
    }

    /** CJDN tanggal 1 bulan Hijriah `$blnH`/`$thnH` menurut kalender `$key` (`_cjdnAwalBulan`). */
    public static function cjdnAwalBulan(string $key, float $blnH, float $thnH): float
    {
        return floor(self::abqKalender($key, $blnH, $thnH) + 0.5);
    }

    /**
     * Cari tanggal Masehi berikutnya (≥ `$hariIni`) untuk 1 Ramadan, 1 Syawal, dan 10 Zulhijah
     * (`hitungHariRayaIsolate`). `$hariIni` = tanggal sipil lokal pengguna.
     *
     * CATATAN: aslinya CJDN hari ini = `today.difference(DateTime(1970,1,1)).inDays + 2440588` pada
     * waktu lokal; di zona ber-DST selisih bisa kurang 1 jam sehingga `inDays` terpotong satu hari.
     * Nilai itu hanya untuk menaksir tahun Hijriah, jadi hasil akhir praktis tidak terpengaruh.
     */
    public static function hariRayaBerikutnya(string $key, TanggalSipil $hariIni): HariRayaBerikutnya
    {
        $today = Internal::normalisasiTanggal($hariIni->tahun, $hariIni->bulan, $hariIni->tanggal);
        $cjdnToday = Internal::tanggalKeCjdn($today->tahun, $today->bulan, $today->tanggal);
        $hyEst = floor(($cjdnToday - 1948440) / 354.367) + 1;

        $out = new HariRayaBerikutnya();
        foreach (self::TARGETS as [$nama, $month, $day]) {
            for ($hy = $hyEst - 1; $hy <= $hyEst + 2; $hy++) {
                $cjdn = self::cjdnAwalBulan($key, $month, $hy) + ($day - 1);
                if ($cjdn >= $cjdnToday) {
                    $t = Internal::cjdnKeTanggalSipil($cjdn);
                    $out->{$nama} = new TanggalHariRaya(
                        tahun: $t->tahun,
                        bulan: $t->bulan,
                        tanggal: $t->tanggal,
                        cjdn: (int) $cjdn,
                        iso: Internal::isoTanggal($t),
                    );
                    break;
                }
            }
        }
        return $out;
    }

    /**
     * Bentuk keluaran persis `hitungHariRayaIsolate`: `{ramadan, fitri, adha}` → string ISO lokal
     * (kunci tidak ada bila tidak ditemukan).
     *
     * @return array<string, string>
     */
    public static function hitungHariRaya(string $key, TanggalSipil $hariIni): array
    {
        $r = self::hariRayaBerikutnya($key, $hariIni);
        $out = [];
        foreach (self::TARGETS as [$nama]) {
            $v = $r->{$nama};
            if ($v !== null) {
                $out[$nama] = $v->iso;
            }
        }
        return $out;
    }
}
