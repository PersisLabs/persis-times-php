<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

use PersisLabs\PersisTimes\Core\Astronomy\DynamicalTime;
use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Astronomy\MoonFunction;
use PersisLabs\PersisTimes\Core\Astronomy\SunFunction;
use PersisLabs\PersisTimes\Core\Math\MathFunction;

/**
 * Port `extras/kurva-visib.ts` (= rumus dari `kurva_visib_tab.dart`, aplikasi PERSIS TIMES,
 * lib/pages/almanak_page/tabs/)
 * — diagram "Kurva Visibilitas" gaya RHI: posisi hilal saat ghurub di beberapa lokasi
 * (beda azimut vs tinggi mar'i) beserta kurva kriteria (Odeh, MABIMS, Turki, Danjon, QRNU).
 *
 * Hanya bagian komputasi; widget/painter tidak diport. Fungsi bantu painter yang murni
 * (`fromMari`, `batasZonaOdeh`, `dazPadaTinggi`) diekspor agar pengguna bisa menggambar kurva sendiri.
 */
final class KurvaVisib
{
    // ═══════════════════════════════════════════════════════════════════
    // PARAMETER KRITERIA
    // ═══════════════════════════════════════════════════════════════════
    /** MABIMS-238T: tinggi mar'i 2°. */
    public const K_MABIMS238_ALT_MARI = 2.0;
    /** MABIMS-238T: elongasi toposentris 3°. */
    public const K_MABIMS238_ELONG = 3.0;
    /** MABIMS-364: tinggi mar'i 3°. */
    public const K_MABIMS364_ALT_MARI = 3.0;
    /** MABIMS-364: elongasi 6,4° (T / G). */
    public const K_MABIMS364_ELONG = 6.4;
    /** TURKI-58G: tinggi 5° (sumbu tinggi mar'i). */
    public const K_ISTANBUL_ALT = 5.0;
    /** TURKI-58G: elongasi geosentris 8°. */
    public const K_ISTANBUL_ELONG = 8.0;
    /** DANJON-7T: elongasi toposentris 7°. */
    public const K_DANJON_ELONG = 7.0;
    /** QRNU-99G: elongasi geosentris 9,9°. */
    public const K_QRNU_ELONG = 9.9;
    /** Refraksi ufuk baku (34′): ufuk hakiki +0,5667° di atas ufuk mar'i. */
    public const K_REFRAKSI_UFUK = 0.5667;

    /**
     * Nilai bawaan diagram bila belum dihitung (`sunMari` = tinggi mar'i pusat Matahari saat ghurub, `delta` =
     * paralaks tinggi Bulan).
     */
    public const KURVA_DEFAULT = [
        'sunAlt' => -0.8333,
        'sunMari' => -0.27,
        'delta' => 0.9,
        'moonSd' => 0.259,
        'sunSd' => 0.267,
    ];

    /** Nama bulan Hijriah versi tab Kurva Visib. */
    public const K_KURVA_MONTHS = [
        'al-Muharram',
        'Shafar',
        'Rabiul Awwal',
        'Rabiul Akhir',
        'Jumadal Ula',
        'Jumadal Akhirah',
        'Rajab',
        'Syaban',
        'Ramadhan',
        'Syawwal',
        'Zulqadah',
        'Zulhijjah',
    ];

    private static ?SunFunction $sunRef = null;

    /**
     * Daftar kriteria yang digambar diagram (`_kCrits`).
     *
     * @return list<KurvaKriteria>
     */
    public static function kKurvaKriteria(): array
    {
        return [
            new KurvaKriteria(
                id: 'qrnu',
                label: 'QRNU-99G (2022)',
                shortLabel: 'QRNU-99G',
                altMari: null,
                elong: self::K_QRNU_ELONG,
                geoElong: true
            ),
            new KurvaKriteria(
                id: 'danjon',
                label: 'DANJON-7T (1932)',
                shortLabel: 'DANJON-7T',
                altMari: null,
                elong: self::K_DANJON_ELONG,
                geoElong: false
            ),
            new KurvaKriteria(
                id: 'istanbul',
                label: 'TURKI-58G (2016)',
                shortLabel: 'TURKI-58G',
                altMari: self::K_ISTANBUL_ALT,
                elong: self::K_ISTANBUL_ELONG,
                geoElong: true
            ),
            new KurvaKriteria(
                id: 'm364t',
                label: 'MABIMS-364T (2021)',
                shortLabel: 'MABIMS-364T',
                altMari: self::K_MABIMS364_ALT_MARI,
                elong: self::K_MABIMS364_ELONG,
                geoElong: false
            ),
            new KurvaKriteria(
                id: 'm364g',
                label: 'MABIMS/PERSIS/IRNU-364G (2023)',
                shortLabel: 'MABIMS/PERSIS/IRNU-364G',
                altMari: self::K_MABIMS364_ALT_MARI,
                elong: self::K_MABIMS364_ELONG,
                geoElong: true,
            ),
            new KurvaKriteria(
                id: 'm238',
                label: 'MABIMS-238T (1992)',
                shortLabel: 'MABIMS-238T',
                altMari: self::K_MABIMS238_ALT_MARI,
                elong: self::K_MABIMS238_ELONG,
                geoElong: false
            ),
        ];
    }

    // ═══════════════════════════════════════════════════════════════════
    // RUMUS
    // ═══════════════════════════════════════════════════════════════════
    private static function rad(float $d): float
    {
        return ($d * M_PI) / 180.0;
    }

    private static function deg(float $r): float
    {
        return ($r * 180.0) / M_PI;
    }

    /**
     * Tinggi hakiki → tinggi mar'i memakai refraksi library (P = 1010, T = 10 °C).
     * Di bawah −1° nilai refraksi pada −1° dipakai konstan.
     */
    public static function toMari(float $h): float
    {
        self::$sunRef ??= new SunFunction();
        return $h + self::$sunRef->atmosphericRefractionFromAirlessAltitude(Internal::jsMax($h, -1.0), 1010, 10);
    }

    /**
     * q Odeh dari tinggi hakiki Bulan `h`, beda azimut `daz`, tinggi Matahari `sunAlt` (semua derajat)
     * dan semidiameter Bulan `moonSd` (derajat). Elongasi dihitung dari segitiga bola.
     */
    public static function odehQ(float $h, float $daz, float $sunAlt, float $moonSd): float
    {
        $cosE = sin(self::rad($h)) * sin(self::rad($sunAlt)) +
            cos(self::rad($h)) * cos(self::rad($sunAlt)) * cos(self::rad($daz));
        $w = $moonSd * (1.0 - $cosE) * 60.0;
        $f = -0.1018 * $w * $w * $w + 0.7319 * $w * $w - 6.3226 * $w + 7.1651;
        return $h - $sunAlt - $f;
    }

    /** Kebalikan `toMari` (bisection 40 langkah di [−3, 60]): tinggi mar'i → tinggi hakiki. */
    public static function fromMari(float $m): float
    {
        $lo = -3.0;
        $hi = 60.0;
        for ($i = 0; $i < 40; $i++) {
            $mid = ($lo + $hi) / 2.0;
            if (self::toMari($mid) < $m) {
                $lo = $mid;
            } else {
                $hi = $mid;
            }
        }
        return ($lo + $hi) / 2.0;
    }

    /**
     * Beda azimut pada tinggi hakiki `h` untuk lingkaran elongasi `elong` yang berpusat di Matahari
     * (tinggi hakiki `sunAlt`). Semua dalam bingkai tinggi hakiki.
     */
    public static function dazPadaTinggi(float $h, float $elong, float $sunAlt): float
    {
        $v = fdiv(
            cos(self::rad($elong)) - sin(self::rad($h)) * sin(self::rad($sunAlt)),
            cos(self::rad($h)) * cos(self::rad($sunAlt)),
        );
        // CATATAN: Dart `NaN.clamp(-1, 1)` = 1 (batas atas), bukan NaN — lihat Internal::dclamp.
        return self::deg(acos(Internal::dclamp($v, -1.0, 1.0)));
    }

    /**
     * Batas zona Odeh (tinggi hakiki) pada beda azimut `daz` untuk ambang q = `thr`.
     * `null` = tidak ada (di atas 40°).
     */
    public static function batasZonaOdeh(float $daz, float $thr, float $sunAlt, float $moonSd): ?float
    {
        $q = static fn (float $h): float => self::odehQ($h, $daz, $sunAlt, $moonSd);
        $lo = -6.0;
        $hi = 40.0;
        if ($q($lo) >= $thr) {
            return $lo;
        }
        if ($q($hi) < $thr) {
            return null;
        }
        for ($i = 0; $i < 40; $i++) {
            $m = ($lo + $hi) / 2.0;
            if ($q($m) >= $thr) {
                $hi = $m;
            } else {
                $lo = $m;
            }
        }
        return ($lo + $hi) / 2.0;
    }

    // ═══════════════════════════════════════════════════════════════════
    // HASIL PER LOKASI
    // ═══════════════════════════════════════════════════════════════════

    /** Memenuhi MABIMS-364G (tinggi mar'i ≥ 3° dan elongasi geosentris ≥ 6,4°, sudah ijtimak). */
    public static function memenuhiMabims364G(KurvaPoint $p): bool
    {
        return !$p->belum && $p->altMari >= self::K_MABIMS364_ALT_MARI && $p->eloGeo >= self::K_MABIMS364_ELONG;
    }

    /** Zona Odeh dari nilai q: "A" (≥ 5,65), "B" (≥ 2), "C" (≥ −0,96), "D". */
    public static function zonaOdehDariQ(float $q): string
    {
        if ($q >= 5.65) {
            return 'A';
        }
        if ($q >= 2.0) {
            return 'B';
        }
        if ($q >= -0.96) {
            return 'C';
        }
        return 'D';
    }

    /** Zona Odeh lokasi ("A"–"D") atau `null` bila belum ijtimak. */
    public static function zonaOdeh(KurvaPoint $p): ?string
    {
        if ($p->belum) {
            return null;
        }
        return self::zonaOdehDariQ(self::odehQ($p->altTopo, $p->daz, $p->sunAlt, $p->moonSd));
    }

    /**
     * Nilai acuan diagram (`_refsFor`): rata-rata tinggi Matahari hakiki & mar'i, semidiameter,
     * dan paralaks Bulan (hanya lokasi yang sudah ijtimak).
     *
     * @param list<KurvaPoint> $pts
     */
    public static function refsFor(array $pts): KurvaRefs
    {
        if (count($pts) === 0) {
            return new KurvaRefs(
                sunAlt: self::KURVA_DEFAULT['sunAlt'],
                sunMari: self::KURVA_DEFAULT['sunMari'],
                delta: self::KURVA_DEFAULT['delta'],
                moonSd: self::KURVA_DEFAULT['moonSd'],
                sunSd: self::KURVA_DEFAULT['sunSd'],
            );
        }
        $s = 0.0;
        $sm = 0.0;
        $sd = 0.0;
        $ssd = 0.0;
        foreach ($pts as $p) {
            $s += $p->sunAlt;
            $sm += $p->sunMari;
            $sd += $p->moonSd;
            $ssd += $p->sunSd;
        }
        $ok = array_values(array_filter($pts, static fn (KurvaPoint $p): bool => !$p->belum));
        $dl = 0.0;
        foreach ($ok as $p) {
            $dl += $p->par;
        }
        return new KurvaRefs(
            sunAlt: $s / count($pts),
            sunMari: $sm / count($pts),
            delta: count($ok) === 0 ? self::KURVA_DEFAULT['delta'] : $dl / count($ok),
            moonSd: $sd / count($pts),
            sunSd: $ssd / count($pts),
        );
    }

    // ═══════════════════════════════════════════════════════════════════
    // KOMPUTASI (versi sinkron computeKurvaVisibIsolate)
    // ═══════════════════════════════════════════════════════════════════

    /**
     * Hitung posisi hilal saat ghurub untuk tiap lokasi (TS: objek `KurvaVisibParams` → parameter bernama).
     * Tanggal acuan = tanggal sipil WIB (ijtimak + tbhHari); tbhHari tiap lokasi disesuaikan agar tanggal
     * sipil lokalnya sama.
     *
     * CATATAN: aslinya memanggil `HisabAwalBulanService.hitung()` hanya untuk `sunsetJD`
     * (= `jdGhurubSyams(ijtimak[ΔT=0] + tbhKota, …)`) dan `geojdIjtimak` (ijtimak dengan ΔT);
     * di sini kedua nilai itu dihitung langsung dengan rumus yang sama (jauh lebih ringan).
     * Lokasi yang melempar galat dilewati, sama seperti aslinya.
     *
     * @param list<KurvaCity> $cities
     */
    public static function computeKurvaVisib(int $blnH, int $thnH, float $tbhHari, array $cities): KurvaVisibResult
    {
        $tz = 7.0; // tanggal sipil WIB
        $jdCalc = new JulianDay();
        $mf = new MathFunction();
        $dt = new DynamicalTime();
        $moonFn = new MoonFunction();
        $sunFn = new SunFunction();

        $approxIjt = $moonFn->geocentricConjunction($blnH, $thnH, 0.0, 'Ijtima');
        $dT0 = $dt->deltaT(floor($approxIjt) + 0.5);
        $jdIjtRef = $moonFn->geocentricConjunction($blnH, $thnH, $dT0, 'Ijtima');
        $civilDay = static fn (float $jd, float $zone): float => floor($jd + $tbhHari + $zone / 24.0 + 0.5);
        $refDay = $civilDay($jdIjtRef, $tz);

        $points = [];
        $meta = null;

        foreach ($cities as $c) {
            try {
                $lat = $c->lat;
                $lon = $c->lon;
                $elev = $c->elev ?? 0.0;
                $ctz = $c->tz ?? $tz;
                $tbhKota = $tbhHari + ($refDay - $civilDay($jdIjtRef, $ctz));

                // = HisabAwalBulanService.hitung(...).sunsetJD / .geojdIjtimak
                $jdSunset = $sunFn->jdGhurubSyams($approxIjt + $tbhKota, $lat, $lon, $elev, $ctz);
                $jdIjt = $jdIjtRef;

                $dT = $dt->deltaT($jdSunset);
                $pres = 1010;
                $temp = 10;

                $mTopo = $moonFn->moonTopocentricAltitude($jdSunset, $dT, $lon, $lat, $elev, $pres, $temp, 'htc');
                $mMari = $moonFn->moonTopocentricAltitude($jdSunset, $dT, $lon, $lat, $elev, $pres, $temp, 'htoc');
                $sTopo = $sunFn->sunTopocentricAltitude($jdSunset, $dT, $lon, $lat, $elev, $pres, $temp, 'htc');
                $sMari = $sunFn->sunTopocentricAltitude($jdSunset, $dT, $lon, $lat, $elev, $pres, $temp, 'htoc');
                if (!is_finite($mMari) || $mTopo < -1.0) {
                    $mMari = $mTopo;
                }
                if (!is_finite($sMari)) {
                    $sMari = $sTopo;
                }

                $eloGeo = $moonFn->moonSunGeocentricElongation($jdSunset, $dT);
                $eloTopo = $moonFn->moonSunTopocentricElongation($jdSunset, $dT, $lon, $lat, $elev);
                $par = $moonFn->parallaxInTheMoonAltitude($jdSunset, $dT, $lon, $lat, $elev);

                $daz = $moonFn->moonTopocentricAzimuth($jdSunset, $dT, $lon, $lat, $elev) -
                    $sunFn->sunTopocentricAzimuth($jdSunset, $dT, $lon, $lat, $elev);
                while ($daz > 180) {
                    $daz -= 360;
                }
                while ($daz < -180) {
                    $daz += 360;
                }

                $sd = $moonFn->moonTopocentricSemidiameter($jdSunset, $dT, $lon, $lat, $elev);
                $sunSd = $sunFn->sunTopocentricSemidiameter($jdSunset, $dT, $lon, $lat, $elev);

                $points[] = new KurvaPoint(
                    key: $c->key,
                    name: $c->name,
                    prov: $c->prov,
                    daz: $daz,
                    altTopo: $mTopo,
                    altMari: $mMari,
                    eloGeo: $eloGeo,
                    eloTopo: $eloTopo,
                    sunAlt: $sTopo,
                    sunMari: $sMari,
                    moonSd: $sd,
                    sunSd: $sunSd,
                    par: $par,
                    belum: $jdSunset < $jdIjt,
                );

                if ($meta === null) {
                    $jdHitung = $jdIjt + $tbhHari;
                    $meta = new KurvaMeta(
                        bulan: self::K_KURVA_MONTHS[$blnH - 1] . ' ' . $thnH . ' H',
                        ijtimakDate: $jdCalc->jdkm($jdIjt, $tz, 'THNMHYNS'),
                        ijtimakTime: $mf->dhhms(
                            Internal::parseFloat($jdCalc->jdkm($jdIjt, $tz, 'JAMDES')),
                            optResult: 'HH:MM:SS',
                            secDecPlaces: 0,
                            posNegSign: '',
                        ),
                        hitungDate: $jdCalc->jdkm($jdHitung, $tz, 'THNMHYNS'),
                    );
                }
            } catch (\Throwable) {
                // lokasi yang gagal dihitung dilewati
            }
        }

        return new KurvaVisibResult(points: $points, meta: $meta);
    }
}
