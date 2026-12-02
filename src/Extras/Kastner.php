<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

use PersisLabs\PersisTimes\Core\Astronomy\DynamicalTime;
use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Astronomy\MoonFunction;
use PersisLabs\PersisTimes\Core\Astronomy\SunFunction;
use PersisLabs\PersisTimes\Core\Math\MathFunction;

/**
 * Port `extras/kastner.ts` (= `kastner_calculator.dart`, aplikasi PERSIS TIMES, lib/pages/almanak_page/services/)
 * — Visibilitas Hilal Model Kastner (port Form32 VB.NET), dengan koreksi optik Schaefer
 * untuk binokular/teleskop. Dm > 0 berarti hilal lebih terang dari ambang kontras.
 */
final class Kastner
{
    /** Nama bulan Hijriah (ejaan kanonik library). */
    public const K_BULAN_HIJRI = [
        'Al-Muharram',
        'Shafar',
        'Rabiul Awwal',
        'Rabiul Akhir',
        'Jumadal Ula',
        'Jumadal Akhirah',
        'Rajab',
        'Syaban',
        'Ramadhan',
        'Syawal',
        'Zulqadah',
        'Zulhijjah',
    ];

    /** Ambang "hilal pertama terlihat" (VB memakai Dm ≥ 1). */
    public const KASTNER_AMBANG_DM = 1.0;

    private static function pow(float $a, float $b): float
    {
        return $a ** $b;
    }

    private static function log10(float $x): float
    {
        return log($x) / M_LN10;
    }

    private static function rad(float $deg): float
    {
        return ($deg * M_PI) / 180.0;
    }

    /** JS `String.prototype.trim()` (spasi di awal/akhir, termasuk \f). */
    private static function jsTrim(string $s): string
    {
        return preg_replace('/^\s+|\s+$/', '', $s);
    }

    /** Label tampilan mode (`KastnerModeX.label`). */
    public static function kastnerModeLabel(KastnerMode $mode): string
    {
        return $mode->label();
    }

    // ============================================================================
    // GabungkanKata (port dari VB)
    // ============================================================================

    /** Port persis VB GabungkanKata: "INDONESIA Bandung" → "BANDUNG, INDONESIA". */
    public static function gabungkanKata(string $kalimat): string
    {
        $kata = explode(' ', $kalimat);
        return match (count($kata)) {
            2 => strtoupper($kata[1]) . ', ' . $kata[0],
            3 => strtoupper($kata[1]) . ' ' . $kata[2] . ', ' . $kata[0],
            4 => strtoupper($kata[1]) . ' ' . $kata[2] . ' ' . $kata[3] . ', ' . $kata[0],
            default => 'Format kalimat tidak didukung.',
        };
    }

    /** Judul grafik: pakai `gabungkanKata`, tetapi bila format tidak didukung tampilkan nama aslinya. */
    public static function lokasiUntukJudul(string $raw): string
    {
        $out = self::jsTrim($raw);
        if (!str_contains($out, ',')) {
            $r = self::gabungkanKata($out);
            if ($r !== 'Format kalimat tidak didukung.') {
                $out = $r;
            }
        }
        $out = preg_replace('/\b(KECAMATAN|KELURAHAN|DESA|KABUPATEN|KOTA)\b\s*/i', '', $out);
        $out = preg_replace('/\s*,(\s*,)+/', ',', $out);
        $out = preg_replace('/\s{2,}/', ' ', $out);
        $out = preg_replace('/^[,\s]+|[,\s]+$/', '', $out);
        return self::jsTrim($out);
    }

    // ============================================================================
    // KALKULATOR
    // ============================================================================

    /**
     * Hitung kurva Dm Kastner per menit sejak ghurub.
     *
     * @throws StateError bila Matahari tidak terbenam pada tanggal/lokasi itu.
     */
    public static function hitungKastner(KastnerInput $inp): KastnerResult
    {
        $obs = $inp->obs;
        $lat = $obs->lat;
        $lon = $obs->lon;
        $elev = $obs->elev;
        $pres = $obs->pres;
        $temp = $obs->temp;

        $mo = new MoonFunction();
        $sn = new SunFunction();
        $dt = new DynamicalTime();
        $jdc = new JulianDay();
        $mf = new MathFunction();

        $hhmmss = static fn (float $jam): string => $mf->dhhms($jam, optResult: 'HH:MM:SS', secDecPlaces: 0);

        // Ijtimak geosentris & ghurub (urutan sama dengan VB)
        $jdNM = $mo->geocentricConjunction($inp->blnH, $inp->thnH, 0.0, 'Ijtima');
        $dltT = $dt->deltaT(floor($jdNM) + 0.5);
        $jdNM2 = $mo->geocentricConjunction($inp->blnH, $inp->thnH, $dltT, 'Ijtima');
        $jdGS = $sn->jdGhurubSyams($jdNM2 + $inp->tambahHari, $lat, $lon, $elev, $obs->tz);
        if ($jdGS == 0.0) {
            throw new StateError('Matahari tidak terbenam pada tanggal/lokasi ini.');
        }
        $jamGrb = Internal::parseFloat($jdc->jdkm($jdGS, $obs->tz, 'JAMDES'));
        $masehi = $jdc->jdkm($jdGS, $obs->tz, 'THNMHYNS');

        // Fb: teleskop = √2, binokular = 2 (saling meniadakan di Dm).
        $fb = $inp->mode === KastnerMode::binokular ? 2.0 : M_SQRT2;

        $stepHari = 1 / 1440; // 1 menit
        $jd = $jdGS;

        $twSipil = -1;
        $twNaut = -1;
        $twAstro = -1;
        $firstMin = [-1, -1, -1];
        $maxMin = [-1, -1, -1];
        $maxDm = [-PHP_FLOAT_MAX, -PHP_FLOAT_MAX, -PHP_FLOAT_MAX];
        $turun = [false, false, false];
        $found90 = false;

        $menit = [];
        $dmList = [[], [], []];

        for ($i = 0; $i <= $inp->jumlahMenit; $i++) {
            // CATATAN: opsi altitude 'htac' tidak dikenal library → diam-diam jatuh ke 'htc' (tanpa refraksi).
            $altM = $mo->moonTopocentricAltitude($jd, $dltT, $lon, $lat, $elev, $pres, $temp, 'htac');
            $mz = 90 - $altM;
            $sunAltV = $sn->sunTopocentricAltitude($jd, $dltT, $lon, $lat, $elev, $pres, $temp, 'htac');
            $sunDep = -1 * $sunAltV;
            $relAzm = abs(
                $mo->moonTopocentricAzimuth($jd, $dltT, $lon, $lat, $elev) - $sn->sunTopocentricAzimuth(
                    $jd,
                    $dltT,
                    $lon,
                    $lat,
                    $elev
                ),
            );

            // Kecerahan langit latar: interpolasi Log L pada z = 90 dan z = 30
            $logLAt = static fn (float $z): float =>
                -1 * (7.5e-5 * $z + 5.05e-3) * $relAzm + (3.67e-4 * $z - 0.458) * $sunDep + 9.17e-3 * $z + 3.525;
            $logL1 = $logLAt(90);
            $logL2 = $logLAt(30);
            $logLP = (($mz - 60) / 30) * $logL1 + ((90 - $mz) / 30) * $logL2;
            $ls = 290 * self::pow(10, $logLP + 2.5);

            // Kecerahan Bulan di luar atmosfer
            $mpa = $mo->moonTopocentricPhaseAngle($jd, $dltT, $lon, $lat, $elev);
            $elTp = $mo->moonSunTopocentricElongation($jd, $dltT, $lon, $lat, $elev);
            $mvisM = -12.73 + 1.49 * abs(self::rad($mpa)) + 0.043 * self::pow(self::rad($mpa), 4);
            $sdm = $mo->moonTopocentricSemidiameter($jd, $dltT, $lon, $lat, $elev);
            // VB & workbook memakai 22/7 (bukan π); dipertahankan.
            $acDeg = 0.5 * (22 / 7) * ($sdm * $sdm) * (1 + cos(self::rad(180 - $elTp)));
            $lMoon = fdiv(1, $acDeg) * self::pow(2.51, 10 - $mvisM);

            // Massa udara
            $first = cos(self::rad($mz));
            $second = 0.025 * exp(-11 * cos(self::rad($mz)));
            $xRaw = fdiv(1, $first + $second);
            $xFinal = $xRaw < 0 ? NAN : $xRaw;

            // Akhir senja
            $sunDepth = -$sunDep;
            if ($twSipil === -1 && $sunDepth <= -6) {
                $twSipil = $i;
            }
            if ($twNaut === -1 && $sunDepth <= -12) {
                $twNaut = $i;
            }
            if ($twAstro === -1 && $sunDepth <= -18) {
                $twAstro = $i;
            }

            // Redaman atmosfer: k = 0,2 / 0,4 / 0,6
            $lMoon2 = [$lMoon * exp(-0.2 * $xFinal), $lMoon * exp(-0.4 * $xFinal), $lMoon * exp(-0.6 * $xFinal)];

            $la1 = 290 + 105 * exp(-self::pow(90 - $mz, 2) / 1600.0);

            $dm = [NAN, NAN, NAN];
            if ($inp->mode === KastnerMode::kasatMata) {
                for ($k = 0; $k < 3; $k++) {
                    $dm[$k] = 2.5 * self::log10(fdiv($lMoon2[$k], $ls + $la1));
                }
            } else {
                // Binokular / Teleskop (Schaefer): langit latar memakai Fp — sesuai workbook.
                $sky = $inp->sky;
                $hil = $inp->hilal;
                $logT2 = fdiv($ls + $la1, $fb * $sky->ft() * $sky->fp() * $sky->fa() * $sky->fm());
                $divH = $fb * $hil->ft() * $hil->fp() * $hil->fa() * $hil->fr();
                for ($k = 0; $k < 3; $k++) {
                    $dm[$k] = 2.5 * self::log10(fdiv(fdiv($lMoon2[$k], $divH), $logT2));
                }
            }

            // Deteksi penurunan setelah puncak → hentikan jika naik lagi
            for ($k = 0; $k < 3; $k++) {
                if ($dm[$k] < $maxDm[$k] - 0.1) {
                    $turun[$k] = true;
                }
            }
            $stop = false;
            for ($k = 0; $k < 3; $k++) {
                if ($turun[$k] && $dm[$k] > $maxDm[$k]) {
                    $stop = true;
                }
            }
            if ($stop) {
                break;
            }

            // Simpan titik sampai ada Dm ≤ −90
            if (!$found90 && is_finite($dm[0]) && is_finite($dm[1]) && is_finite($dm[2])) {
                if ($dm[0] <= -90 || $dm[1] <= -90 || $dm[2] <= -90) {
                    $found90 = true;
                } else {
                    $menit[] = $i;
                    for ($k = 0; $k < 3; $k++) {
                        $dmList[$k][] = $dm[$k];
                    }
                }
            }

            // Jam pertama terlihat & puncak
            for ($k = 0; $k < 3; $k++) {
                if ($firstMin[$k] < 0 && $dm[$k] >= self::KASTNER_AMBANG_DM) {
                    $firstMin[$k] = $i;
                }
            }
            for ($k = 0; $k < 3; $k++) {
                if ($dm[$k] > $maxDm[$k]) {
                    $maxDm[$k] = $dm[$k];
                    $maxMin[$k] = $i;
                }
            }

            $jd += $stepHari;
        }

        $jam = static fn (int $m): string => $hhmmss($jamGrb + $m / 60);

        return new KastnerResult(
            mode: $inp->mode,
            namaBulan: self::K_BULAN_HIJRI[$inp->blnH - 1],
            thnH: $inp->thnH,
            lokasi: self::lokasiUntukJudul($obs->name),
            masehi: $masehi,
            sunsetStr: $hhmmss($jamGrb),
            menit: $menit,
            dm: $dmList,
            twSipil: $twSipil,
            twNaut: $twNaut,
            twAstro: $twAstro,
            firstStr: array_map(static fn (int $k): string => $firstMin[$k] >= 0 ? $jam($firstMin[$k]) : '-', [0, 1,
                2]),
            maxStr: array_map(
                static fn (int $k): string => $maxDm[$k] >= 0 && $maxMin[$k] >= 0 ? $jam($maxMin[$k]) : '-',
                [0, 1, 2],
            ),
        );
    }
}
