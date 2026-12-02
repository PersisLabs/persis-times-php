<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;

/**
 * Deteksi Ramadan (`RamadanHelper`, port `ramadan_helper.dart` lewat `extras/hari-raya.ts`). Dipakai untuk Isya
 * berbasis interval (Ummul Qura): 90 menit setelah Magrib, atau 120 menit pada bulan Ramadan.
 * Buat satu instance per proses hitung; rentang Ramadan per tahun Hijriah di-cache.
 */
final class RamadanHelper
{
    private readonly JulianDay $jd;
    /** @var array<string, RentangRamadan> */
    private array $cache = [];

    public function __construct()
    {
        $this->jd = new JulianDay();
    }

    /** CJDN 1 Ramadan (awal) dan 1 Syawal (akhir, eksklusif). */
    public function rentang(string $key, int $thnH): RentangRamadan
    {
        $ck = $key . ':' . $thnH;
        if (isset($this->cache[$ck])) {
            return $this->cache[$ck];
        }
        $r = new RentangRamadan(
            awal: floor(HariRaya::abqKalender($key, 9, $thnH) + 0.5),
            akhir: floor(HariRaya::abqKalender($key, 10, $thnH) + 0.5),
        );
        $this->cache[$ck] = $r;
        return $r;
    }

    /**
     * Apakah malam setelah Magrib pada tanggal Masehi (tgl, bln, thn) sudah Ramadan?
     * Hari Hijriah dimulai saat Magrib, jadi Isya pada sore tanggal D termasuk tanggal Hijriah D+1.
     *
     * CATATAN: aslinya `DateTime(thn, bln, tgl).add(Duration(days: 1))` (lokal) — di zona ber-DST
     * bisa tetap di tanggal yang sama pada hari pergantian DST. Di sini memakai hari sipil berikutnya.
     */
    public function isRamadanMalam(int $tgl, int $bln, int $thn, string $key): bool
    {
        try {
            $besok = Internal::normalisasiTanggal($thn, $bln, $tgl + 1);
            $jd = $this->jd->kmjd($besok->tanggal, $besok->bulan, $besok->tahun);
            $cjdn = floor($jd + 0.5);
            $thnH = (int) $this->jd->cjdnkh($cjdn, hCalE: 2, hCalL: 2, optResult: 'THNH');
            $r = $this->rentang($key, $thnH);
            return $cjdn >= $r->awal && $cjdn < $r->akhir;
        } catch (\Throwable) {
            return false;
        }
    }
}
