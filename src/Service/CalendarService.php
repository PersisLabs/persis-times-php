<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Service;

use PersisLabs\PersisTimes\Core\Astronomy\DynamicalTime;
use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Astronomy\MoonDistance;
use PersisLabs\PersisTimes\Core\Astronomy\MoonFunction;
use PersisLabs\PersisTimes\Core\Astronomy\MoonLatitude;
use PersisLabs\PersisTimes\Core\Astronomy\MoonLongitude;
use PersisLabs\PersisTimes\Core\Astronomy\SunFunction;
use PersisLabs\PersisTimes\Core\Math\MathFunction;

/**
 * Port `CalendarService` (persis_times/lib/src/service/calendar_service.dart).
 *
 * `abq*` mengembalikan JD (pukul 00 lokal → dibulatkan ke atas) awal bulan Hijriah;
 * `serviceKalenderHijriah*` mengonversi tanggal Masehi → string
 * `"<Hari, tgl Bulan tahun> M | <tgl> <Bulan Hijriah> <tahun> H"`.
 */
class CalendarService
{
    public readonly JulianDay $julDay;
    public readonly DynamicalTime $dyTme;
    public readonly SunFunction $sn;
    public readonly MathFunction $mf;
    public readonly MoonLongitude $ml;
    public readonly MoonLatitude $mb;
    public readonly MoonDistance $md;
    public readonly MoonFunction $mo;

    /** @var list<string> */
    public readonly array $namaBulanHijriah;

    /** Port variabel top-level Dart/TS `ab` (lihat {@see ab()}). */
    private static ?self $ab = null;

    public function __construct()
    {
        $this->julDay = new JulianDay();
        $this->dyTme = new DynamicalTime();
        $this->sn = new SunFunction();
        $this->mf = new MathFunction();
        $this->ml = new MoonLongitude();
        $this->mb = new MoonLatitude();
        $this->md = new MoonDistance();
        $this->mo = new MoonFunction();
        $this->namaBulanHijriah = [
            'Al-Muharram',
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
    }

    /**
     * Port variabel top-level Dart `ab`. Method `serviceKalenderHijriah*` memanggil `abq*`
     * lewat instance global ini (bukan `$this`), sama seperti Dart.
     */
    public static function ab(): self
    {
        return self::$ab ??= new self();
    }

    /** Hisab awal bulan Hijriah menurut MABIMS (tinggi ≥ 3°, elongasi ≥ 6,4°) di 6 titik Indonesia. */
    public function abqMabims(float $blnH, float $thnH): float
    {
        $lokasi = [
            // A. Empat titik paling barat (utara–selatan)
            new Lokasi(5 + 54 / 60 + 26.32 / 3600, 95 + 13 / 60 + 1.01 / 3600, 7), // 1. Sabang, Banda Aceh
            new Lokasi(-(5 + 22 / 60 + 28.8 / 3600), 102 + 13 / 60 + 54.86 / 3600, 7), // 2. Enggano, Bengkulu Utara
            new Lokasi(4 + 47 / 60 + 45.14 / 3600, 108 + 1 / 60 + 16.46 / 3600, 7), // 3. Natuna, Kepulauan Riau
            new Lokasi(-(7 + 4 / 60 + 26.1 / 3600), 106 + 31 / 60 + 53.71 / 3600, 7), // 4. Cibeas, Jawa Barat
            // B. Poros tengah (selatan–utara)
            new Lokasi(-(8 + 50 / 60 + 59.7 / 3600), 115 + 9 / 60 + 41.73 / 3600, 8), // 5. Pecatu, Bali
            new Lokasi(4 + 9 / 60 + 9.62 / 3600, 117 + 42 / 60 + 3.47 / 3600, 8), // 6. Sebatik, Kalimantan Utara
        ];

        // Dart membuat instance lokal baru (membayangi field); hasilnya sama.
        $sn = new SunFunction();
        $mo = new MoonFunction();

        $jdNM = $mo->geocentricConjunction($blnH, $thnH, 0.0, 'Ijtimak');
        $delT = $this->dyTme->deltaT($jdNM);
        $jdNM2 = $mo->geocentricConjunction($blnH, $thnH, $delT, 'Ijtimak');

        $irMabims = 2; // default, diganti bila syarat terpenuhi
        $jdGSBase = $sn->jdGhurubSyams($jdNM2, $lokasi[0]->gLat, $lokasi[0]->gLon, 10.0, $lokasi[0]->tmZn);
        $tmZnBase = $lokasi[0]->tmZn;

        foreach ($lokasi as $loc) {
            $jdGS = $sn->jdGhurubSyams($jdNM2, $loc->gLat, $loc->gLon, 10.0, $loc->tmZn);
            $tHlal00 = $mo->moonTopocentricAltitude($jdGS, $delT, $loc->gLon, $loc->gLat, 10.0, 1010.0, 10.0, 'htoc');
            $elong00 = $mo->moonSunGeocentricElongation($jdGS, $delT);

            if ($elong00 >= 6.4 && $tHlal00 >= 3) {
                $irMabims = 1;
                $jdGSBase = $jdGS; // pakai ghurub lokasi yang memenuhi syarat
                $tmZnBase = $loc->tmZn;
                break;
            }
        }

        $jdAbqMabims = $this->mf->floor($jdGSBase + 0.5 + $tmZnBase / 24.0) - 0.5 + $tmZnBase / 24.0 + $irMabims;

        return ceil($jdAbqMabims);
    }

    /** Hisab awal bulan Hijriah menurut Wujudul Hilal (Yogyakarta). */
    public function abqWujudulHilal(float $blnH, float $thnH): float
    {
        $gLon = 110 + 21 / 60;
        $gLat = -(7 + 48 / 60);
        $tmZn = 7;
        $elev = 30;

        $jdNM = $this->mo->geocentricConjunction($blnH, $thnH, 0.0, 'Ijtimak');
        $delT = $this->dyTme->deltaT($jdNM);
        $jdNM2 = $this->mo->geocentricConjunction($blnH, $thnH, $delT, 'Ijtimak');

        $jdGS = $this->sn->jdGhurubSyams($jdNM2, $gLat, $gLon, $elev, $tmZn);
        // CATATAN: ghurub memakai elev 30 m, tetapi tinggi hilal memakai elev 10 m (sesuai Dart).
        $tHlal00 = $this->mo->moonTopocentricAltitude($jdGS, $delT, $gLon, $gLat, 10.0, 1010.0, 10.0, 'htou');

        $wh = 2;

        if ($tHlal00 > 0 && $jdNM2 < $jdGS) {
            $wh = 1;
        }

        $jdAbqWH = $this->mf->floor($jdGS + 0.5 + $tmZn / 24.0) - 0.5 + $tmZn / 24.0 + $wh;

        return ceil($jdAbqWH);
    }

    /** Hisab awal bulan Hijriah menurut kalender Ummul Qura (Makkah: Bulan terbenam setelah Matahari). */
    public function abqUmmulQura(float $blnH, float $thnH): float
    {
        $gLon = 39 + 49 / 60 + 34.27 / 3600;
        $gLat = 21 + 25 / 60 + 21.02 / 3600;
        $tmZn = 3;
        $elev = 304;

        $jdNM = $this->mo->geocentricConjunction($blnH, $thnH, 0.0, 'Ijtimak');
        $delT = $this->dyTme->deltaT($jdNM);
        $jdNM2 = $this->mo->geocentricConjunction($blnH, $thnH, $delT, 'Ijtimak');
        $jdGS = $this->sn->jdGhurubSyams($jdNM2, $gLat, $gLon, $elev, $tmZn);

        $tglM = (int) $this->julDay->jdkm($jdGS, $tmZn, 'TGLM'); // tanggal LCT
        $blnM = (int) $this->julDay->jdkm($jdGS, $tmZn, 'BLNM'); // bulan LCT
        $thnM = (int) $this->julDay->jdkm($jdGS, $tmZn, 'THNM'); // tahun LCT

        $moonSet = $this->mo->moonTransitRiseSet($tglM, $blnM, $thnM, $gLon, $gLat, $elev, $tmZn, 'SET', 2);

        $sunSet = (float) $this->julDay->jdkm($jdGS, $tmZn, 'JAMDES');

        // CATATAN: bila Bulan tidak terbenam, moonTransitRiseSet = 0 → dianggap "terbenam sebelum Matahari".
        $uQ = $moonSet > $sunSet && $jdNM2 < $jdGS ? 1 : 2;

        $jdAbqUQ = $this->mf->floor($jdGS + 0.5 + $tmZn / 24.0) - 0.5 + $tmZn / 24.0 + $uQ;

        return ceil($jdAbqUQ);
    }

    /** Hisab awal bulan Hijriah menurut Turki/KHGT (tinggi ≥ 5°, elongasi ≥ 8° sebelum 00 UT). */
    public function abqTurki(float $blnH, float $thnH): float
    {
        $lokasi = [
            new Lokasi2(65, -166.7, -9),
            new Lokasi2(54.47, -164.91, -9),
            new Lokasi2(60, -139.6304, -9),
            new Lokasi2(55.9182, -133.8442, -8),
            new Lokasi2(50, -127.45, -8),
            new Lokasi2(47, -124.21, -8),
            new Lokasi2(34, -118.92, -8),
            new Lokasi2(33, -117.33, -8),
            new Lokasi2(20, -105.5555, -6),
            new Lokasi2(14, -91.557, -6),
            new Lokasi2(13, -87.62, -6),
            new Lokasi2(9, -83.65, -6),
            new Lokasi2(7.25, -80.9333, -5),
            new Lokasi2(7, -77.692, -5),
            new Lokasi2(3, -77.674, -5),
            new Lokasi2(0, -80.1, -5),
            new Lokasi2(-3, -79.83, -5),
            new Lokasi2(-8, -79.235, -5),
            new Lokasi2(-16, -74.0254, -4),
            new Lokasi2(-24, -70.5235, -4),
            new Lokasi2(-32, -71.5397, -4),
            new Lokasi2(-40, -73.726, -4),
            new Lokasi2(-44, -73.2683, -3),
            new Lokasi2(-49, -75.6755, -3),
            new Lokasi2(-55.9385, -67.2877, -3),
        ];

        // 1. Ijtimak
        $jdNM = $this->mo->geocentricConjunction($blnH, $thnH, 0.0, 'Ijtimak'); // UT
        $dT = $this->dyTme->deltaT($jdNM);
        $jdNM2 = $this->mo->geocentricConjunction($blnH, $thnH, $dT, 'Ijtimak'); // UT + ΔT

        // 2. Batas 00 UT hari berikutnya
        $jd0UTNextDay = floor($jdNM2 + 0.5) - 0.5 + 1.0;

        // 3. Loop lokasi
        $irTurki = 2;
        $isBefore00UT = false;
        $isAfter00UT = false;

        foreach ($lokasi as $loc) {
            // CATATAN: ghurub dihitung dari jdNM (tanpa ΔT), bukan jdNM2 — sesuai Dart.
            $jdGS = $this->sn->jdGhurubSyams2($jdNM, $loc->gLat, $loc->gLon, 0, $loc->tmZn);
            $tHlal = $this->mo->moonGeocentricAltitude($jdGS, $dT, $loc->gLon, $loc->gLat);
            $elong = $this->mo->moonSunGeocentricElongation($jdGS, $dT);

            if ($elong >= 8 && $tHlal >= 5) {
                if ($jdGS < $jd0UTNextDay) {
                    // Terpenuhi sebelum 00 UT → langsung keluar
                    $isBefore00UT = true;
                    $irTurki = 1;
                    break;
                } else {
                    // Terpenuhi setelah 00 UT → catat, lanjut loop
                    $isAfter00UT = true;
                }
            }
        }

        // 4. Cadangan: cek fajar New Zealand
        if (!$isBefore00UT && $isAfter00UT) {
            $jdFP = floor($jdNM2 + 0.5) - 0.5 + 17.0 / 24.0;

            $lonNZ = 174 + 48 / 60.0; // 174.8°
            $latNZ = -(41 + 19 / 60.0); // -41.317°
            $tzNZ = 12.0;

            $kwd = ($lonNZ - $tzNZ * 15) / 15.0;

            $dek = $this->sn->sunGeocentricDeclination($jdFP, 0);
            $eqt = $this->sn->equationOfTime($jdFP, 0);

            $hmF = -18.0;

            $mf = $this->mf;
            $hAm = $mf->deg(
                acos(
                    fdiv(
                        sin($mf->rad($hmF)) - sin($mf->rad($latNZ)) * sin($mf->rad($dek)),
                        cos($mf->rad($latNZ)) * cos($mf->rad($dek)),
                    ),
                ),
            );

            $awf = 12.0 - $eqt - $hAm / 15.0 - $kwd;

            $awfUTC = $mf->mod($awf - 12.0, 24.0);

            $jdFUTC = floor($jdNM2 + 0.5) - 0.5 + $awfUTC / 24.0;

            $irTurki = $jdNM2 < $jdFUTC ? 1 : 2;
        }

        // 5. ABQ akhir
        $abq = floor($jdNM2 + 0.5) + $irTurki;

        return $abq;
    }

    /** Masehi → Hijriah menurut kriteria MABIMS. */
    public function serviceKalenderHijriahMABIMS(float $tglM, float $blnM, float $thnM): string
    {
        return $this->serviceKalender($tglM, $blnM, $thnM, fn (float $b, float $t): float => self::ab()->abqMabims(
            $b,
            $t
        ));
    }

    /** Masehi → Hijriah menurut Wujudul Hilal. */
    public function serviceKalenderHijriahWH(float $tglM, float $blnM, float $thnM): string
    {
        return $this->serviceKalender($tglM, $blnM, $thnM, fn (float $b, float $t): float =>
            self::ab()->abqWujudulHilal($b, $t));
    }

    /** Masehi → Hijriah menurut Ummul Qura. */
    public function serviceKalenderHijriahUQ(float $tglM, float $blnM, float $thnM): string
    {
        return $this->serviceKalender($tglM, $blnM, $thnM, fn (float $b, float $t): float =>
            self::ab()->abqUmmulQura($b, $t));
    }

    /** Masehi → Hijriah menurut Turki/KHGT. */
    public function serviceKalenderHijriahTURKI(float $tglM, float $blnM, float $thnM): string
    {
        return $this->serviceKalender($tglM, $blnM, $thnM, fn (float $b, float $t): float => self::ab()->abqTurki(
            $b,
            $t
        ));
    }

    /**
     * Badan bersama keempat `serviceKalenderHijriah*` (di Dart ditulis berulang, identik
     * kecuali fungsi `abq*` yang dipakai).
     *
     * @param \Closure(float, float): float $abq
     */
    private function serviceKalender(float $tglM, float $blnM, float $thnM, \Closure $abq): string
    {
        $jd = $this->julDay->kmjd($tglM, $blnM, $thnM);
        $jdTarget = $this->jdToCJDN($jd);

        $thnH = (int) $this->julDay->cjdnkh($this->jdToCJDN($jd), hCalE: 2, hCalL: 2, optResult: 'THNH');

        $abqList = [];

        // Buffer di awal dan akhir agar semua tanggal ter-cover
        $abqList[] = $abq(12, $thnH - 1); // Zulhijjah tahun lalu

        for ($blnH = 1; $blnH <= 12; $blnH++) {
            $abqList[] = $abq($blnH, $thnH);
        }

        $abqList[] = $abq(1, $thnH + 1); // Muharram tahun depan
        $abqList[] = $abq(2, $thnH + 1); // Safar tahun depan (batas akhir)

        // Loop hari dari tiap ABQ ke ABQ berikutnya
        for ($i = 0; $i < count($abqList) - 1; $i++) {
            $cjdnStart = $this->jdToCJDN($abqList[$i]);
            $cjdnEnd = $this->jdToCJDN($abqList[$i + 1]);

            // Pemetaan indeks ke bulan/tahun Hijriah
            $blnH = $i === 0 ? 12 : ($i === 13 ? 1 : ($i === 14 ? 2 : $i));
            $thnHij = $i === 0 ? $thnH - 1 : ($i >= 13 ? $thnH + 1 : $thnH);

            $namaBlnH = $this->namaBulanHijriah[$blnH - 1];

            $nomorUrut = 1;
            for ($cjdn = $cjdnStart; $cjdn < $cjdnEnd; $cjdn++) {
                if ($cjdn == $jdTarget) {
                    return $this->julDay->jdkm($this->cjdnToJD($cjdn)) . " M | $nomorUrut $namaBlnH $thnHij H";
                }
                $nomorUrut++;
            }
        }

        return 'Tidak ditemukan';
    }

    /** JD → CJDN (Chronological Julian Day Number, hari kalender tengah malam–tengah malam). */
    private function jdToCJDN(float $jd): float
    {
        return floor($jd + 0.5);
    }

    /** CJDN → JD (untuk tampilan). */
    private function cjdnToJD(float $cjdn): float
    {
        return $cjdn - 0.5;
    }
}
