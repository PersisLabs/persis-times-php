<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Service;

use PersisLabs\PersisTimes\Core\Astronomy\DynamicalTime;
use PersisLabs\PersisTimes\Core\Astronomy\MoonFunction;
use PersisLabs\PersisTimes\Core\Astronomy\SunFunction;
use PersisLabs\PersisTimes\Core\Math\MathFunction;
use PersisLabs\PersisTimes\Model\AwalBulan\PetaVisibilitasHilalResult;

/**
 * Port `PetaVisibilitasService` (persis_times/lib/src/service/peta_visibilitas_service.dart).
 * Parameter visibilitas hilal per titik koordinat (Odeh, Yallop, SAAO, Maunder, Bruin, MABIMS, Turki/KHGT).
 */
class PetaVisibilitasService
{
    // Objek astronomi dibuat sekali, dipakai ulang
    private readonly MoonFunction $mo;
    private readonly SunFunction $sn;
    private readonly DynamicalTime $dt;
    private readonly MathFunction $mf;

    public function __construct()
    {
        $this->mo = new MoonFunction();
        $this->sn = new SunFunction();
        $this->dt = new DynamicalTime();
        $this->mf = new MathFunction();
    }

    /**
     * Pre-hitung JD ijtimak & ΔT — panggil SEKALI sebelum loop peta, lalu teruskan ke {@see hitung()}.
     *
     * @return array{jdIjtimak: float, deltaT: float}
     */
    public function preHitung(float $blnH, float $thnH): array
    {
        $jd1 = $this->mo->geocentricConjunction($blnH, $thnH, 0.0, 'Ijtima');
        $dT = $this->dt->deltaT(floor($jd1) + 0.5);
        $jd2 = $this->mo->geocentricConjunction($blnH, $thnH, $dT, 'Ijtima');
        return ['jdIjtimak' => $jd2, 'deltaT' => $dT];
    }

    /**
     * Hitung satu titik koordinat. `jdIjtimak` & `deltaT` opsional — bila salah satunya tidak diisi,
     * keduanya dihitung otomatis.
     */
    public function hitung(
        float $blnH,
        float $thnH,
        float $gLon,
        float $gLat,
        float $tmZn,
        float $tbhHari,
        ?float $jdIjtimak = null,
        ?float $deltaT = null,
    ): PetaVisibilitasHilalResult {
        // Gunakan nilai yang dipass, atau hitung sendiri jika null
        if ($jdIjtimak !== null && $deltaT !== null) {
            // Pakai nilai yang sudah dihitung di luar → hemat 2 panggilan berat
            $geojdIjtimak2 = $jdIjtimak;
            $dT = $deltaT;
        } else {
            // Hitung sendiri (perilaku lama, backward-compatible)
            $jd1 = $this->mo->geocentricConjunction($blnH, $thnH, 0.0, 'Ijtima');
            $dT = $this->dt->deltaT(floor($jd1) + 0.5);
            $geojdIjtimak2 = $this->mo->geocentricConjunction($blnH, $thnH, $dT, 'Ijtima');
        }

        $sunsetJD = $this->sn->jdGhurubSyams($geojdIjtimak2 + $tbhHari, $gLat, $gLon, 0.0, $tmZn);

        $moonGeoAlt = $this->mo->moonGeocentricAltitude($sunsetJD, $dT, $gLon, $gLat);

        $moonTopoAirlessCenter = $this->mo->moonTopocentricAltitude(
            $sunsetJD,
            $dT,
            $gLon,
            $gLat,
            0.0,
            1010.0,
            10.0,
            'htc'
        );

        $sunTopoAirlessCenter = $this->sn->sunTopocentricAltitude(
            $sunsetJD,
            $dT,
            $gLon,
            $gLat,
            0.0,
            1010.0,
            10.0,
            'htc'
        );

        $moonTopoObsCenter = $this->mo->moonTopocentricAltitude(
            $sunsetJD,
            $dT,
            $gLon,
            $gLat,
            0.0,
            1010.0,
            10.0,
            'htoc'
        );

        $elongGeo = $this->mo->moonSunGeocentricElongation($sunsetJD, $dT);
        $elongTopo = $this->mo->moonSunTopocentricElongation($sunsetJD, $dT, $gLon, $gLat, 0.0);

        $arcv = $moonTopoAirlessCenter + abs($sunTopoAirlessCenter);

        $sd = $this->mo->moonTopocentricSemidiameter($sunsetJD, $dT, $gLon, $gLat, 0.0);
        $crescentWidthDeg = $sd * (1 - cos($this->mf->rad($elongTopo)));
        $crescentWidthArcmin = $crescentWidthDeg * 60;

        $moonHP = $this->mo->moonEquatorialHorizontalParallax($sunsetJD, $dT);

        $moonAz = $this->mo->moonTopocentricAzimuth($sunsetJD, $dT, $gLon, $gLat, 0.0);
        $sunAz = $this->sn->sunTopocentricAzimuth($sunsetJD, $dT, $gLon, $gLat, 0.0);
        // CATATAN: selisih azimut tidak dinormalisasi ke [0, 180] — sama dengan Dart.
        $daz = abs($moonAz - $sunAz);

        // ── Odeh ──────────────────────────────────────────────────────
        $qOdeh =
            $arcv
            - (-0.1018 * $crescentWidthArcmin ** 3
                + 0.7319 * $crescentWidthArcmin ** 2
                - 6.3226 * $crescentWidthArcmin
                + 7.1651);

        // ── Yallop ────────────────────────────────────────────────────
        // CATATAN: W' dihitung dalam satuan derajat (HP dalam derajat), bukan menit busur seperti Yallop asli — sama
        // dengan Dart.
        $wPrime =
            0.27245
            * $moonHP
            * (1 + sin($this->mf->rad($moonGeoAlt)) * sin($this->mf->rad($moonHP)))
            * (1 - cos($this->mf->rad($elongTopo)));

        $qYallop =
            ($arcv - (11.8371 - 6.3226 * $wPrime + 0.7319 * $wPrime ** 2 - 0.1018 * $wPrime ** 3)) / 10;

        // ── SAAO ──────────────────────────────────────────────────────
        $dalt1 = 6.36 - 0.0928 * $daz - 0.0048 * $daz ** 2;
        $dalt2 = 8.257 - 0.0928 * $daz - 0.0048 * $daz ** 2;
        $moonLowerLimb = $moonTopoAirlessCenter - $sd;

        if ($moonLowerLimb > $dalt2) {
            $saaoStatus = 'Terlihat dengan mata telanjang';
        } elseif ($moonLowerLimb >= $dalt1) {
            $saaoStatus = 'Mungkin terlihat dengan alat optik';
        } else {
            $saaoStatus = 'Tidak terlihat';
        }

        // ── Maunder ───────────────────────────────────────────────────
        $maunderMin = 11 - $daz / 20 - $daz ** 2 / 100;
        $maunderVisible = $arcv > $maunderMin;

        // ── Bruin ─────────────────────────────────────────────────────
        $bruinMin =
            12.4023
            - 9.4878 * $crescentWidthDeg
            + 3.9512 * $crescentWidthDeg ** 2
            - 0.5632 * $crescentWidthDeg ** 3;
        $bruinVisible = $arcv > $bruinMin;

        // ── IR MABIMS ─────────────────────────────────────────────────
        $mabimsVisible = $elongGeo >= 6.4 && $moonTopoObsCenter >= 3.0;

        // ── Turki/KHGT ────────────────────────────────────────────────
        $turkiVisible = $elongGeo >= 8.0 && $moonGeoAlt >= 5.0;

        // ── Zona ──────────────────────────────────────────────────────
        if ($qOdeh >= 5.65) {
            $zonaOdeh = 'A (Mata telanjang)';
        } elseif ($qOdeh >= 2.0) {
            $zonaOdeh = 'B (Alat optik, mungkin mata)';
        } elseif ($qOdeh >= -0.96) {
            $zonaOdeh = 'C (Alat optik saja)';
        } else {
            $zonaOdeh = 'D (Tidak terlihat)';
        }

        if ($qYallop > 0.216) {
            $zonaYallop = 'A (Mudah dilihat)';
        } elseif ($qYallop > -0.014) {
            $zonaYallop = 'B (Cuaca cerah)';
        } elseif ($qYallop > -0.16) {
            $zonaYallop = 'C (Perlu alat optik)';
        } elseif ($qYallop > -0.232) {
            $zonaYallop = 'D (Perlu alat optik)';
        } elseif ($qYallop > -0.293) {
            $zonaYallop = 'E (Tidak terlihat)';
        } else {
            $zonaYallop = 'F (Di bawah limit Danjon)';
        }

        return new PetaVisibilitasHilalResult(
            geojdIjtimak: $geojdIjtimak2,
            sunsetJD: $sunsetJD,
            elongGeo: $elongGeo,
            elongasi: $elongTopo,
            arcv: $arcv,
            daz: $daz,
            crescentWidth: $crescentWidthArcmin,
            moonAltitude: $moonTopoAirlessCenter,
            moonTopoAltitudeObsCenter: $moonTopoObsCenter,
            moonGeoAltitude: $moonGeoAlt,
            moonLowerLimbAltitude: $moonLowerLimb,
            qOdeh: $qOdeh,
            zonaOdeh: $zonaOdeh,
            wPrime: $wPrime,
            qYallop: $qYallop,
            zonaYallop: $zonaYallop,
            dalt1: $dalt1,
            dalt2: $dalt2,
            saaoStatus: $saaoStatus,
            maunderMinimum: $maunderMin,
            maunderVisible: $maunderVisible,
            bruinMinimum: $bruinMin,
            bruinVisible: $bruinVisible,
            mabimsVisible: $mabimsVisible,
            mabimsStatus: $mabimsVisible
                ? 'Terlihat (Memenuhi kriteria MABIMS)'
                : 'Tidak terlihat (Tidak memenuhi kriteria MABIMS)',
            turkiVisible: $turkiVisible,
            turkiStatus: $turkiVisible
                ? 'Terlihat (Memenuhi kriteria Turki/KHGT)'
                : 'Tidak terlihat (Tidak memenuhi kriteria Turki/KHGT)',
        );
    }
}
