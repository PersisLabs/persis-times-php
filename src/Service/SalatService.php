<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Service;

use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Prayer\PrayerMethod;
use PersisLabs\PersisTimes\Core\Prayer\WaktuSalat;
use PersisLabs\PersisTimes\Model\Salat\SalatDailyResult;
use PersisLabs\PersisTimes\Model\Salat\SalatStatus;
use PersisLabs\PersisTimes\Model\Salat\SalatValue;

/** Port `SalatService` (persis_times/lib/src/service/salat_service.dart). */
class SalatService
{
    private readonly JulianDay $julianDay;

    public function __construct()
    {
        $this->julianDay = new JulianDay();
    }

    /**
     * Opsi TS `WaktuSalatHarianOptions` → parameter bernama.
     *
     * @param PrayerMethod $prayerMethod Opsi hm Subuh dan Isya.
     * @param ?bool $isRamadan `null`/tidak diisi = deteksi otomatis dari tanggal (hanya dipakai untuk metode
     *   yang Isya-nya berbasis interval setelah Magrib, mis. Ummul Qura).
     */
    public function waktuSalatHarian(
        float $tglM,
        float $blnM,
        float $thnM,
        float $gLon,
        float $gLat,
        float $elev,
        float $tmZn,
        PrayerMethod $prayerMethod,
        ?float $ihtySubuh = null,
        ?float $ihtySyuruk = null,
        ?float $ihtyDuha = null,
        ?float $ihtyZuhur = null,
        ?float $ihtyAsar = null,
        ?float $ihtyMagrib = null,
        ?float $ihtyIsya = null,
        ?float $ihtyNisfu = null,
        ?bool $isRamadan = null,
    ): SalatDailyResult {
        $ws = new WaktuSalat();

        $applyIhtiyath = function (SalatValue $value, float $iht) use ($ws): SalatValue {
            if ($value->status !== SalatStatus::normal) {
                return $value;
            }
            $newTime = $ws->ihtiyathShalat($value->time, $iht);
            return new SalatValue(time: $newTime, status: SalatStatus::normal);
        };

        $subuh = $applyIhtiyath(
            $ws->subuh($tglM, $blnM, $thnM, $gLon, $gLat, $tmZn, $prayerMethod->hmSubuh),
            $ihtySubuh ?? 0
        );
        $syuruk = $applyIhtiyath($ws->syuruk($tglM, $blnM, $thnM, $gLon, $gLat, $elev, $tmZn), $ihtySyuruk ?? 0);
        // CATATAN: Dart memakai ihtySyuruk untuk Duha (ihtyDuha diabaikan).
        $duha = $applyIhtiyath($ws->duha($tglM, $blnM, $thnM, $gLon, $gLat, $elev, $tmZn), $ihtySyuruk ?? 0);

        $zuhur = $applyIhtiyath($ws->zuhur($tglM, $blnM, $thnM, $gLon, $tmZn), $ihtyZuhur ?? 0);
        $asar = $applyIhtiyath($ws->asar($tglM, $blnM, $thnM, $gLon, $gLat, $tmZn), $ihtyAsar ?? 0);
        $magrib = $applyIhtiyath($ws->magrib($tglM, $blnM, $thnM, $gLon, $gLat, $elev, $tmZn), $ihtyMagrib ?? 0);

        // ISYA
        // - Metode berbasis sudut: dari ketinggian Matahari (hmIsya).
        // - Metode berbasis interval (Ummul Qura): Magrib + 90 menit, atau + 120 menit saat Ramadan.
        if ($prayerMethod->isyaBerbasisInterval()) {
            // Magrib mentah (sebelum ihtiyath), supaya tepat 90/120 menit.
            $magribRaw = $ws->magrib($tglM, $blnM, $thnM, $gLon, $gLat, $elev, $tmZn);
            if (!$magribRaw->isNormal()) {
                $isya = $magribRaw;
            } else {
                $ramadan = $isRamadan ?? $this->isRamadanMalam($tglM, $blnM, $thnM);
                $menit = $ramadan
                    ? ($prayerMethod->isyaMenitSetelahMagribRamadan ?? $prayerMethod->isyaMenitSetelahMagrib)
                    : $prayerMethod->isyaMenitSetelahMagrib;
                $isya = $applyIhtiyath(
                    new SalatValue(time: $magribRaw->time + $menit / 60.0, status: SalatStatus::normal),
                    $ihtyIsya ?? 0,
                );
            }
        } else {
            $isya = $applyIhtiyath(
                $ws->isya($tglM, $blnM, $thnM, $gLon, $gLat, $tmZn, $prayerMethod->hmIsya),
                $ihtyIsya ?? 0
            );
        }

        // CATATAN: Dart memakai ihtyMagrib untuk Nisfu Lail (ihtyNisfu diabaikan).
        $nisfu = $applyIhtiyath(
            $ws->nisfuLail($tglM, $blnM, $thnM, $gLon, $gLat, $elev, $tmZn, prayerMethod: $prayerMethod),
            $ihtyMagrib ?? 0,
        );

        return new SalatDailyResult(
            subuh: $subuh,
            syuruk: $syuruk,
            duha: $duha,
            zuhur: $zuhur,
            asar: $asar,
            magrib: $magrib,
            isya: $isya,
            nisfuLail: $nisfu,
        );
    }

    /**
     * Apakah malam setelah Magrib pada tanggal Masehi ini sudah Ramadan?
     * Hari Hijriah dimulai saat Magrib, jadi Isya pada sore tanggal D termasuk tanggal Hijriah D+1.
     *
     * Dart: `DateTime(thn, bln, tgl).add(Duration(days: 1))` (waktu lokal). Di sini (seperti TS) dipakai
     * aritmetika UTC agar hasil tidak bergantung zona waktu mesin (DST); karena hanya dipakai untuk
     * "tanggal besok", hasilnya sama dengan Dart di zona tanpa DST. Normalisasi overflow (mis. tgl 32)
     * sama dengan Dart (`DateTimeImmutable::setDate` juga menormalkan overflow dan tidak menggeser tahun 0–99).
     */
    private function isRamadanMalam(float $tgl, float $bln, float $thn): bool
    {
        try {
            $d = (new \DateTimeImmutable('@0'))->setTimezone(new \DateTimeZone('UTC'))
                ->setDate((int) $thn, (int) $bln, (int) $tgl);
            $besok = $d->modify('+1 day');
            $raw = (new CalendarService())->serviceKalenderHijriahMABIMS(
                (int) $besok->format('j'),
                (int) $besok->format('n'),
                (int) $besok->format('Y'),
            );
            $parts = explode('|', $raw);
            $teks = strtolower(count($parts) > 1 ? $parts[1] : $raw);
            return str_contains($teks, 'ramad'); // Ramadan / Ramadhan
        } catch (\Throwable) {
            return false;
        }
    }

    // ── SALAT TAHUNAN ATAU RENTANG ──

    /**
     * Opsi TS `GetSalatRangeOptions` → parameter bernama. Satu baris hasil (TS `SalatRangeRow`):
     * jam desimal bila normal, atau nama status.
     *
     * @return list<array<string, float|string|null>>
     */
    public function getSalatRange(
        float $tglAwal,
        float $blnAwal,
        float $thnAwal,
        float $tglAkhir,
        float $blnAkhir,
        float $thnAkhir,
        float $gLon,
        float $gLat,
        float $elev,
        float $tmZn,
        PrayerMethod $prayerMethod,
        ?float $ihtySubuh = null,
        ?float $ihtySyuruk = null,
        ?float $ihtyDuha = null,
        ?float $ihtyZuhur = null,
        ?float $ihtyAsar = null,
        ?float $ihtyMagrib = null,
        ?float $ihtyIsya = null,
        ?float $ihtyNisfu = null,
    ): array {
        $results = [];

        $jdStart = $this->julianDay->kmjd($tglAwal, $blnAwal, $thnAwal, 12.0, $tmZn);
        $jdEnd = $this->julianDay->kmjd($tglAkhir, $blnAkhir, $thnAkhir, 12.0, $tmZn);

        $v = static fn (SalatValue $s): float|string|null => $s->isNormal() ? $s->time : $s->status->value;

        for ($jd = $jdStart; $jd <= $jdEnd; $jd += 1.0) {
            $tgl = (int) $this->julianDay->jdkm($jd, $tmZn, 'TGL');
            $bln = (int) $this->julianDay->jdkm($jd, $tmZn, 'BLN');
            $thn = (int) $this->julianDay->jdkm($jd, $tmZn, 'THN');

            // isRamadan tidak diisi: dideteksi otomatis per hari.
            // CATATAN: ihtyDuha & ihtyNisfu tidak diteruskan (sama seperti Dart).
            $daily = $this->waktuSalatHarian(
                tglM: $tgl,
                blnM: $bln,
                thnM: $thn,
                gLon: $gLon,
                gLat: $gLat,
                elev: $elev,
                tmZn: $tmZn,
                prayerMethod: $prayerMethod,
                ihtySubuh: $ihtySubuh,
                ihtySyuruk: $ihtySyuruk,
                ihtyZuhur: $ihtyZuhur,
                ihtyAsar: $ihtyAsar,
                ihtyMagrib: $ihtyMagrib,
                ihtyIsya: $ihtyIsya,
            );

            $results[] = [
                'jd' => $jd,
                'subuh' => $v($daily->subuh),
                'syuruk' => $v($daily->syuruk),
                'duha' => $v($daily->duha),
                'zuhur' => $v($daily->zuhur),
                'asar' => $v($daily->asar),
                'magrib' => $v($daily->magrib),
                'isya' => $v($daily->isya),
                'nisfuLail' => $v($daily->nisfuLail),
            ];
        }

        return $results;
    }
}
