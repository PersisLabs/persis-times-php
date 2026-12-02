<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

use PersisLabs\PersisTimes\Core\Astronomy\DynamicalTime;
use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Astronomy\MoonFunction;

/**
 * Port `extras/fase-bulan.ts` (= `_computeYearEvents` dari `moon_phase_page.dart`, aplikasi PERSIS TIMES,
 * lib/pages/lainnya_page/) — daftar fase utama Bulan (Bulan Baru, Kuartir Pertama, Purnama,
 * Kuartir Akhir) dalam satu tahun Masehi pada zona waktu tertentu.
 */
final class FaseBulan
{
    /** Bulan sinodis rata-rata (hari). */
    public const SYNODIC_MONTH = 29.530588861;
    /** JDE Bulan Baru acuan (k = 0, 6 Jan 2000). */
    public const JDE2000_NEW_MOON = 2451550.09766;

    /** Nama fase (indeks = jenis 1..4). */
    public const NAMA_FASE_BULAN = [
        '',
        'Bulan Baru (New Moon)',
        'Kuartir Pertama',
        'Bulan Purnama (Full Moon)',
        'Kuartir Akhir',
    ];

    /**
     * Semua fase utama Bulan pada tahun Masehi `$year` (zona waktu `$tmZn` jam), terurut menurut waktu.
     * Waktu fase dari `MoonFunction::moonPhasesModified` (JDE) dikurangi ΔT.
     *
     * @return list<MoonPhaseEvent>
     */
    public static function faseBulanSetahun(int $year, float $tmZn): array
    {
        $jdc = new JulianDay();
        $mf = new MoonFunction();
        $dt = new DynamicalTime();
        $events = [];

        $jdYearStart = $jdc->kmjd(1, 1, $year, 0, $tmZn);
        $kApprox = ($jdYearStart - self::JDE2000_NEW_MOON) / self::SYNODIC_MONTH;
        $kStart = floor($kApprox) - 1;

        // ~15 lunasi cukup untuk menutupi 1 tahun penuh + buffer
        for ($i = 0; $i <= 14; $i++) {
            $k = $kStart + $i;
            for ($kind = 1; $kind <= 4; $kind++) {
                $jde = $mf->moonPhasesModified($k + 17050, 0, $kind);
                $deltaTApprox = $dt->deltaT($jde);
                $jdUT = $jde - $deltaTApprox / 86400.0;

                $thn = Internal::parseInt($jdc->jdkm($jdUT, $tmZn, 'THN'));
                if ($thn === null || $thn !== $year) {
                    continue;
                }

                $bln = Internal::parseInt($jdc->jdkm($jdUT, $tmZn, 'BLN'));
                $tgl = Internal::parseInt($jdc->jdkm($jdUT, $tmZn, 'TGL'));
                $jam = Internal::parseFloat($jdc->jdkm($jdUT, $tmZn, 'JAMDES'));

                $events[] = new MoonPhaseEvent(
                    tahun: $thn,
                    bulan: $bln ?? 1,
                    tanggal: $tgl ?? 1,
                    hour: is_nan($jam) ? 0.0 : $jam,
                    kind: $kind,
                    jdUT: $jdUT,
                );
            }
        }

        usort($events, static function (MoonPhaseEvent $a, MoonPhaseEvent $b): int {
            $cmp = ($a->tahun - $b->tahun) ?: ($a->bulan - $b->bulan) ?: ($a->tanggal - $b->tanggal);
            if ($cmp !== 0) {
                return $cmp;
            }
            return $a->hour <=> $b->hour;
        });

        return $events;
    }
}
