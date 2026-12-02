<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Core\Prayer;

use PersisLabs\PersisTimes\Core\Astronomy\DynamicalTime;
use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Astronomy\SunFunction;
use PersisLabs\PersisTimes\Core\Math\MathFunction;
use PersisLabs\PersisTimes\Model\Salat\SalatStatus;
use PersisLabs\PersisTimes\Model\Salat\SalatValue;

/**
 * Port `WaktuSalat` (persis_times/lib/src/core/prayer/waktu_salat.dart).
 *
 * Semua waktu dalam jam desimal waktu lokal (`tmZn`). Iterasi 3 kali dengan
 * ΔT, perata waktu (EoT), dan deklinasi Matahari pada saat perkiraan.
 */
class WaktuSalat
{
    public readonly JulianDay $julianDay;
    public readonly MathFunction $mf;
    public readonly DynamicalTime $dt;
    public readonly SunFunction $sn;

    public function __construct()
    {
        $this->julianDay = new JulianDay();
        $this->mf = new MathFunction();
        $this->dt = new DynamicalTime();
        $this->sn = new SunFunction();
    }

    // ── ZUHUR ──
    public function zuhur(float $tglM, float $blnM, float $thnM, float $gLon, float $tmZn): SalatValue
    {
        $zhr = 12.0;

        for ($i = 1; $i <= 3; $i++) {
            $jd = $this->julianDay->kmjd($tglM, $blnM, $thnM, $zhr, $tmZn);
            $jde = $jd + $this->dt->deltaT($jd) / 86400;
            $eoT = $this->sn->equationOfTime($jde, 0.0);
            $kwd = ($gLon - $tmZn * 15.0) / 15.0;

            $zhr = 12 - $eoT - $kwd;
        }

        return new SalatValue(time: $zhr, status: SalatStatus::normal);
    }

    // ── ASAR ──
    public function asar(float $tglM, float $blnM, float $thnM, float $gLon, float $gLat, float $tmZn): SalatValue
    {
        $mf = $this->mf;
        $asr = 15.0;

        for ($i = 1; $i <= 3; $i++) {
            $jd = $this->julianDay->kmjd($tglM, $blnM, $thnM, $asr, $tmZn);
            $jde = $jd + $this->dt->deltaT($jd) / 86400;
            $eoT = $this->sn->equationOfTime($jde, 0.0);
            $dec = $this->sn->sunGeocentricDeclination($jde, 0.0);
            $kwd = ($gLon - $tmZn * 15.0) / 15.0;

            $zm = abs($gLat - $dec);
            $hm = $mf->deg(atan(fdiv(1, tan($mf->rad($zm)) + 1)));

            $cost = -tan($mf->rad($gLat)) * tan($mf->rad($dec));

            $costm = $cost + fdiv(fdiv(sin($mf->rad($hm)), cos($mf->rad($gLat))), cos($mf->rad($dec)));

            // CATATAN: Dart memeriksa `cost` (tanpa suku ketinggian), bukan `costm`;
            // bila |costm| > 1 hasilnya NaN dengan status normal. Dipertahankan demi paritas.
            if ($cost < -1) {
                return new SalatValue(time: null, status: SalatStatus::up);
            }

            if ($cost > 1) {
                return new SalatValue(time: null, status: SalatStatus::down);
            }

            $tm = $mf->deg(acos($costm));
            $asr = 12 - $eoT + $tm / 15.0 - $kwd;
        }

        return new SalatValue(time: $asr, status: SalatStatus::normal);
    }

    // ── MAGRIB ──
    public function magrib(
        float $tglM,
        float $blnM,
        float $thnM,
        float $gLon,
        float $gLat,
        float $elev,
        float $tmZn,
    ): SalatValue {
        $mf = $this->mf;
        $mgr = 18.0;

        for ($i = 1; $i <= 3; $i++) {
            $jd = $this->julianDay->kmjd($tglM, $blnM, $thnM, $mgr, $tmZn);
            $jde = $jd + $this->dt->deltaT($jd) / 86400.0;
            $eoT = $this->sn->equationOfTime($jde, 0.0);
            $dec = $this->sn->sunGeocentricDeclination($jde, 0.0);
            $sd = $this->sn->sunGeocentricSemidiameter($jde, 0.0);
            $kwd = ($gLon - $tmZn * 15.0) / 15.0;

            $dip = (1.76 / 60.0) * sqrt($elev);
            $hm = -($sd + 34.5 / 60.0 + $dip);

            $costm = $this->costm($gLat, $dec, $hm);

            if ($costm < -1) {
                return new SalatValue(time: null, status: SalatStatus::up);
            }

            if ($costm > 1) {
                return new SalatValue(time: null, status: SalatStatus::down);
            }

            $tm = $mf->deg(acos($costm));
            $mgr = 12 - $eoT + $tm / 15.0 - $kwd;
        }

        return new SalatValue(time: $mgr, status: SalatStatus::normal);
    }

    // ── ISYA ──
    /** `hm` = ketinggian Matahari saat Isya (opsional, default -18°). */
    public function isya(
        float $tglM,
        float $blnM,
        float $thnM,
        float $gLon,
        float $gLat,
        float $tmZn,
        ?float $hm = null,
    ): SalatValue {
        $mf = $this->mf;
        $isy = 19.0;
        $hmValue = $hm ?? -18.0;

        for ($i = 1; $i <= 3; $i++) {
            $jd = $this->julianDay->kmjd($tglM, $blnM, $thnM, $isy, $tmZn);
            $jde = $jd + $this->dt->deltaT($jd) / 86400.0;
            $eoT = $this->sn->equationOfTime($jde, 0.0);
            $dec = $this->sn->sunGeocentricDeclination($jde, 0.0);
            $kwd = ($gLon - $tmZn * 15.0) / 15.0;

            $costm = $this->costm($gLat, $dec, $hmValue);

            if ($costm < -1) {
                return new SalatValue(time: null, status: SalatStatus::bright);
            }

            if ($costm > 1) {
                return new SalatValue(time: null, status: SalatStatus::dark);
            }

            $tm = $mf->deg(acos($costm));
            $isy = 12 - $eoT + $tm / 15.0 - $kwd;
        }

        return new SalatValue(time: $isy, status: SalatStatus::normal);
    }

    // ── SUBUH ──
    /** `hm` = ketinggian Matahari saat Subuh (opsional, default -20°). */
    public function subuh(
        float $tglM,
        float $blnM,
        float $thnM,
        float $gLon,
        float $gLat,
        float $tmZn,
        ?float $hm = null,
    ): SalatValue {
        $mf = $this->mf;
        $sbh = 4.0;
        $hmValue = $hm ?? -20.0;

        for ($i = 1; $i <= 3; $i++) {
            $jd = $this->julianDay->kmjd($tglM, $blnM, $thnM, $sbh, $tmZn);
            $jde = $jd + $this->dt->deltaT($jd) / 86400.0;
            $eoT = $this->sn->equationOfTime($jde, 0.0);
            $dec = $this->sn->sunGeocentricDeclination($jde, 0.0);
            $kwd = ($gLon - $tmZn * 15.0) / 15.0;

            $costm = $this->costm($gLat, $dec, $hmValue);

            if ($costm < -1) {
                return new SalatValue(time: null, status: SalatStatus::bright);
            }

            if ($costm > 1) {
                return new SalatValue(time: null, status: SalatStatus::dark);
            }

            $tm = $mf->deg(acos($costm));
            $sbh = 12 - $eoT - $tm / 15.0 - $kwd;
        }

        return new SalatValue(time: $sbh, status: SalatStatus::normal);
    }

    // ── SYURUK (terbit Matahari) ──
    public function syuruk(
        float $tglM,
        float $blnM,
        float $thnM,
        float $gLon,
        float $gLat,
        float $elev,
        float $tmZn,
    ): SalatValue {
        $mf = $this->mf;
        $syk = 6.0;

        for ($i = 1; $i <= 3; $i++) {
            $jd = $this->julianDay->kmjd($tglM, $blnM, $thnM, $syk, $tmZn);
            $jde = $jd + $this->dt->deltaT($jd) / 86400.0;
            $eoT = $this->sn->equationOfTime($jde, 0.0);
            $dec = $this->sn->sunGeocentricDeclination($jde, 0.0);
            $sd = $this->sn->sunGeocentricSemidiameter($jde, 0.0);
            $kwd = ($gLon - $tmZn * 15.0) / 15.0;

            $dip = (1.76 / 60.0) * sqrt($elev);
            $hm = -($sd + 34.5 / 60.0 + $dip);

            $costm = $this->costm($gLat, $dec, $hm);

            if ($costm < -1) {
                return new SalatValue(time: null, status: SalatStatus::up);
            }

            if ($costm > 1) {
                return new SalatValue(time: null, status: SalatStatus::down);
            }

            $tm = $mf->deg(acos($costm));
            $syk = 12 - $eoT - $tm / 15.0 - $kwd;
        }

        return new SalatValue(time: $syk, status: SalatStatus::normal);
    }

    // ── DUHA (syuruk + 15 menit) ──
    public function duha(
        float $tglM,
        float $blnM,
        float $thnM,
        float $gLon,
        float $gLat,
        float $elev,
        float $tmZn,
    ): SalatValue {
        $wSyk = $this->syuruk($tglM, $blnM, $thnM, $gLon, $gLat, $elev, $tmZn);

        if (!$wSyk->isNormal()) {
            return new SalatValue(time: null, status: SalatStatus::invalid);
        }

        $duh = $wSyk->time + 15 / 60.0;

        return new SalatValue(time: $duh, status: SalatStatus::normal);
    }

    // ── NISFU LAIL (tengah malam Magrib–Subuh) ──
    public function nisfuLail(
        float $tglM,
        float $blnM,
        float $thnM,
        float $gLon,
        float $gLat,
        float $elev,
        float $tmZn,
        PrayerMethod $prayerMethod,
    ): SalatValue {
        $wMgb = $this->magrib($tglM, $blnM, $thnM, $gLon, $gLat, $elev, $tmZn);
        $wSbh = $this->subuh($tglM, $blnM, $thnM, $gLon, $gLat, $tmZn, $prayerMethod->hmSubuh);

        if (!$wMgb->isNormal() || !$wSbh->isNormal()) {
            return new SalatValue(time: null, status: SalatStatus::invalid);
        }

        // CATATAN: Subuh yang dipakai adalah Subuh tanggal yang sama (pagi hari),
        // bukan Subuh esok hari — sama seperti Dart.
        $intr = $this->mf->mod($wSbh->time - $wMgb->time, 24.0) / 2.0;
        $nisf = $wMgb->time + $intr;

        return new SalatValue(time: $nisf, status: SalatStatus::normal);
    }

    /**
     * Ihtiyath: buang detik (floor ke menit) lalu tambah `ihtiyath` menit.
     *
     * CATATAN: seperti Dart, hanya kasus `uMin == 60` yang dinormalisasi; menit > 60
     * (ihtiyath besar) atau negatif tidak dirapikan, tetapi nilai jam desimal tetap benar.
     */
    public function ihtiyathShalat(float $jamDesWs, float $ihtiyath): float
    {
        $uDHrs = $jamDesWs;
        $uHrs = floor($jamDesWs);
        $uDMin = ($uDHrs - $uHrs) * 60.0;
        $uMin = floor($uDMin) + $ihtiyath;

        if ($uMin == 60.0) {
            $uMin = 0.0;
            $uHrs = $uHrs + 1.0;
        }

        $iht = $uHrs + $uMin / 60;
        return $iht;
    }

    /**
     * `-tan(φ)·tan(δ) + sin(h)/cos(φ)/cos(δ)` — ekspresi yang di TS/Dart ditulis berulang di tiap method
     * (urutan operasi sama persis). `fdiv` agar pembagian dengan 0 menghasilkan ±INF/NaN seperti Dart.
     */
    private function costm(float $gLat, float $dec, float $hm): float
    {
        $mf = $this->mf;
        return -tan($mf->rad($gLat)) * tan($mf->rad($dec))
            + fdiv(fdiv(sin($mf->rad($hm)), cos($mf->rad($gLat))), cos($mf->rad($dec)));
    }
}
