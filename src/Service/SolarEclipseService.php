<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Service;

use PersisLabs\PersisTimes\Core\Astronomy\DynamicalTime;
use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Astronomy\MoonDistance;
use PersisLabs\PersisTimes\Core\Astronomy\MoonFunction;
use PersisLabs\PersisTimes\Core\Astronomy\SunFunction;
use PersisLabs\PersisTimes\Core\Astronomy\TimeScale;
use PersisLabs\PersisTimes\Core\Dart;
use PersisLabs\PersisTimes\Core\Math\MathFunction;
use PersisLabs\PersisTimes\Core\Math\SafeMath;
use PersisLabs\PersisTimes\Model\HelperEclipse\EclipseEphemerisBody;
use PersisLabs\PersisTimes\Model\HelperEclipse\EclipseEphemerisBodyGlobal;
use PersisLabs\PersisTimes\Model\SolarEclipse\SolarBesselianResult;
use PersisLabs\PersisTimes\Model\SolarEclipse\SolarEclipseGlobalResult;
use PersisLabs\PersisTimes\Model\SolarEclipse\SolarEclipseGlobalSummary;
use PersisLabs\PersisTimes\Model\SolarEclipse\SolarEclipseLocalResult;
use PersisLabs\PersisTimes\Model\SolarEclipse\SolarEclipseLocalSummary;

/**
 * Port `SolarEclipseService` (persis_times/lib/src/service/solar_eclipse_service.dart).
 * Hisab gerhana Matahari dengan elemen Besselian: global (kontak P/U/C, jalur sentral)
 * dan lokal (kontak U1–U4 untuk satu lokasi). Waktu hasil berupa JD (TD dan UT).
 *
 * Kode sengaja dipertahankan 1:1 dengan Dart (urutan operasi floating-point) agar hasil identik.
 * Setiap pembagian dengan penyebut bukan literal memakai `fdiv` (Dart/JS menghasilkan ±Infinity/NaN, bukan exception).
 */
class SolarEclipseService
{
    public readonly JulianDay $julianDay;
    public readonly DynamicalTime $dynamicalTime;

    public readonly SunFunction $sn;
    public readonly MathFunction $mf;
    public readonly MoonFunction $mo;
    public readonly MoonDistance $md;

    public function __construct()
    {
        $this->julianDay = new JulianDay();
        $this->dynamicalTime = new DynamicalTime();
        $this->sn = new SunFunction();
        $this->mf = new MathFunction();
        $this->mo = new MoonFunction();
        $this->md = new MoonDistance();
    }


    /** Elemen Besselian gerhana Matahari untuk bulan Hijriah tertentu; null bila tidak ada konjungsi gerhana. */
    public function sBesselian(int $hijriMonth, int $hijriYear): ?SolarBesselianResult
    {
        $jdeSolarEclipse1 = $this->mo->jdeEclipseModified($hijriMonth, $hijriYear, 1);

        if ($jdeSolarEclipse1 <= 0) {
            return null;
        }

        $jdeSolarEclipse2 = $this->mf->floor($jdeSolarEclipse1) + (Dart::round(($jdeSolarEclipse1
            - $this->mf->floor($jdeSolarEclipse1))
            * 24)) / 24.0;

        $t0 = Dart::round((($jdeSolarEclipse2 + 0.5) - floor($jdeSolarEclipse2 + 0.5)) * 24);

        $deltaT = $this->dynamicalTime->deltaT($jdeSolarEclipse2);

        // === SUN ===
        $arSm2 = $this->sn->sunGeocentricRightAscension($jdeSolarEclipse2 - 2 / 24, 0);
        $arSm1 = $this->sn->sunGeocentricRightAscension($jdeSolarEclipse2 - 1 / 24, 0);
        $arS00 = $this->sn->sunGeocentricRightAscension($jdeSolarEclipse2, 0);
        $arSp1 = $this->sn->sunGeocentricRightAscension($jdeSolarEclipse2 + 1 / 24, 0);
        $arSp2 = $this->sn->sunGeocentricRightAscension($jdeSolarEclipse2 + 2 / 24, 0);

        $dSm2 = $this->sn->sunGeocentricDeclination($jdeSolarEclipse2 - 2 / 24, 0);
        $dSm1 = $this->sn->sunGeocentricDeclination($jdeSolarEclipse2 - 1 / 24, 0);
        $dS00 = $this->sn->sunGeocentricDeclination($jdeSolarEclipse2, 0);
        $dSp1 = $this->sn->sunGeocentricDeclination($jdeSolarEclipse2 + 1 / 24, 0);
        $dSp2 = $this->sn->sunGeocentricDeclination($jdeSolarEclipse2 + 2 / 24, 0);

        $rSm2 = $this->sn->sunGeocentricDistance($jdeSolarEclipse2 - 2 / 24, 0, 'AU');
        $rSm1 = $this->sn->sunGeocentricDistance($jdeSolarEclipse2 - 1 / 24, 0, 'AU');
        $rS00 = $this->sn->sunGeocentricDistance($jdeSolarEclipse2, 0, 'AU');
        $rSp1 = $this->sn->sunGeocentricDistance($jdeSolarEclipse2 + 1 / 24, 0, 'AU');
        $rSp2 = $this->sn->sunGeocentricDistance($jdeSolarEclipse2 + 2 / 24, 0, 'AU');

        // === MOON ===
        $arMm2 = $this->mo->moonGeocentricRightAscension($jdeSolarEclipse2 - 2 / 24, 0);
        $arMm1 = $this->mo->moonGeocentricRightAscension($jdeSolarEclipse2 - 1 / 24, 0);
        $arM00 = $this->mo->moonGeocentricRightAscension($jdeSolarEclipse2, 0);
        $arMp1 = $this->mo->moonGeocentricRightAscension($jdeSolarEclipse2 + 1 / 24, 0);
        $arMp2 = $this->mo->moonGeocentricRightAscension($jdeSolarEclipse2 + 2 / 24, 0);

        $dMm2 = $this->mo->moonGeocentricDeclination($jdeSolarEclipse2 - 2 / 24, 0);
        $dMm1 = $this->mo->moonGeocentricDeclination($jdeSolarEclipse2 - 1 / 24, 0);
        $dM00 = $this->mo->moonGeocentricDeclination($jdeSolarEclipse2, 0);
        $dMp1 = $this->mo->moonGeocentricDeclination($jdeSolarEclipse2 + 1 / 24, 0);
        $dMp2 = $this->mo->moonGeocentricDeclination($jdeSolarEclipse2 + 2 / 24, 0);

        $hpMm2 = $this->mo->moonEquatorialHorizontalParallax($jdeSolarEclipse2 - 2 / 24, 0);
        $hpMm1 = $this->mo->moonEquatorialHorizontalParallax($jdeSolarEclipse2 - 1 / 24, 0);
        $hpM00 = $this->mo->moonEquatorialHorizontalParallax($jdeSolarEclipse2, 0);
        $hpMp1 = $this->mo->moonEquatorialHorizontalParallax($jdeSolarEclipse2 + 1 / 24, 0);
        $hpMp2 = $this->mo->moonEquatorialHorizontalParallax($jdeSolarEclipse2 + 2 / 24, 0);

        // === bm ===
        $bm2 = fdiv(fdiv(sin($this->mf->rad(8.794 / 3600.0)), $rSm2), sin($this->mf->rad($hpMm2)));
        $bm1 = fdiv(fdiv(sin($this->mf->rad(8.794 / 3600.0)), $rSm1), sin($this->mf->rad($hpMm1)));
        $b00 = fdiv(fdiv(sin($this->mf->rad(8.794 / 3600.0)), $rS00), sin($this->mf->rad($hpM00)));
        $bp1 = fdiv(fdiv(sin($this->mf->rad(8.794 / 3600.0)), $rSp1), sin($this->mf->rad($hpMp1)));
        $bp2 = fdiv(fdiv(sin($this->mf->rad(8.794 / 3600.0)), $rSp2), sin($this->mf->rad($hpMp2)));

        // === g1 ===
        $g1m2 = cos($this->mf->rad($dSm2)) * cos($this->mf->rad($arSm2)) - $bm2 * cos($this->mf->rad($dMm2))
            * cos($this->mf->rad($arMm2));
        $g1m1 = cos($this->mf->rad($dSm1)) * cos($this->mf->rad($arSm1)) - $bm1 * cos($this->mf->rad($dMm1))
            * cos($this->mf->rad($arMm1));
        $g100 = cos($this->mf->rad($dS00)) * cos($this->mf->rad($arS00)) - $b00 * cos($this->mf->rad($dM00))
            * cos($this->mf->rad($arM00));
        $g1p1 = cos($this->mf->rad($dSp1)) * cos($this->mf->rad($arSp1)) - $bp1 * cos($this->mf->rad($dMp1))
            * cos($this->mf->rad($arMp1));
        $g1p2 = cos($this->mf->rad($dSp2)) * cos($this->mf->rad($arSp2)) - $bp2 * cos($this->mf->rad($dMp2))
            * cos($this->mf->rad($arMp2));

        // === g2 ===
        $g2m2 = cos($this->mf->rad($dSm2)) * sin($this->mf->rad($arSm2)) - $bm2 * cos($this->mf->rad($dMm2))
            * sin($this->mf->rad($arMm2));
        $g2m1 = cos($this->mf->rad($dSm1)) * sin($this->mf->rad($arSm1)) - $bm1 * cos($this->mf->rad($dMm1))
            * sin($this->mf->rad($arMm1));
        $g200 = cos($this->mf->rad($dS00)) * sin($this->mf->rad($arS00)) - $b00 * cos($this->mf->rad($dM00))
            * sin($this->mf->rad($arM00));
        $g2p1 = cos($this->mf->rad($dSp1)) * sin($this->mf->rad($arSp1)) - $bp1 * cos($this->mf->rad($dMp1))
            * sin($this->mf->rad($arMp1));
        $g2p2 = cos($this->mf->rad($dSp2)) * sin($this->mf->rad($arSp2)) - $bp2 * cos($this->mf->rad($dMp2))
            * sin($this->mf->rad($arMp2));

        // === g3 ===
        $g3m2 = sin($this->mf->rad($dSm2)) - $bm2 * sin($this->mf->rad($dMm2));
        $g3m1 = sin($this->mf->rad($dSm1)) - $bm1 * sin($this->mf->rad($dMm1));
        $g300 = sin($this->mf->rad($dS00)) - $b00 * sin($this->mf->rad($dM00));
        $g3p1 = sin($this->mf->rad($dSp1)) - $bp1 * sin($this->mf->rad($dMp1));
        $g3p2 = sin($this->mf->rad($dSp2)) - $bp2 * sin($this->mf->rad($dMp2));

        // === a ===
        $am2 = $this->mf->mod($this->mf->deg(atan2($g2m2, $g1m2)), 360.0);
        $am1 = $this->mf->mod($this->mf->deg(atan2($g2m1, $g1m1)), 360.0);
        $a00 = $this->mf->mod($this->mf->deg(atan2($g200, $g100)), 360.0);
        $ap1 = $this->mf->mod($this->mf->deg(atan2($g2p1, $g1p1)), 360.0);
        $ap2 = $this->mf->mod($this->mf->deg(atan2($g2p2, $g1p2)), 360.0);

        // === d ===
        $dm = fn (float $g3, float $g1, float $g2): float => $this->mf->deg(atan(fdiv($g3, sqrt($g1 * $g1 + $g2
            * $g2))));

        $dm2 = $dm($g3m2, $g1m2, $g2m2);
        $dm1 = $dm($g3m1, $g1m1, $g2m1);
        $d00 = $dm($g300, $g100, $g200);
        $dp1 = $dm($g3p1, $g1p1, $g2p1);
        $dp2 = $dm($g3p2, $g1p2, $g2p2);

        // === gm ===
        $gm = fn (float $g1, float $g2, float $g3): float => sqrt($g1 * $g1 + $g2 * $g2 + $g3 * $g3);

        $gm2 = $gm($g1m2, $g2m2, $g3m2);
        $gm1 = $gm($g1m1, $g2m1, $g3m1);
        $g00 = $gm($g100, $g200, $g300);
        $gp1 = $gm($g1p1, $g2p1, $g3p1);
        $gp2 = $gm($g1p2, $g2p2, $g3p2);

        // === xm ===
        $xm = fn (float $dM, float $aM, float $a, float $hp): float => fdiv(
            (cos($this->mf->rad($dM)) * sin($this->mf->rad($aM - $a))),
            sin($this->mf->rad($hp))
        );

        $xm2 = $xm($dMm2, $arMm2, $am2, $hpMm2);
        $xm1 = $xm($dMm1, $arMm1, $am1, $hpMm1);
        $x00 = $xm($dM00, $arM00, $a00, $hpM00);
        $xp1 = $xm($dMp1, $arMp1, $ap1, $hpMp1);
        $xp2 = $xm($dMp2, $arMp2, $ap2, $hpMp2);

        // === ym ===
        $ym = fn (float $dM, float $d, float $aM, float $a, float $hp): float => fdiv(
            (sin($this->mf->rad($dM))
            * cos($this->mf->rad($d))
            - cos($this->mf->rad($dM)) * sin($this->mf->rad($d)) * cos($this->mf->rad($aM - $a))),
            sin($this->mf->rad($hp))
        );

        $ym2 = $ym($dMm2, $dm2, $arMm2, $am2, $hpMm2);
        $ym1 = $ym($dMm1, $dm1, $arMm1, $am1, $hpMm1);
        $y00 = $ym($dM00, $d00, $arM00, $a00, $hpM00);
        $yp1 = $ym($dMp1, $dp1, $arMp1, $ap1, $hpMp1);
        $yp2 = $ym($dMp2, $dp2, $arMp2, $ap2, $hpMp2);

        // === zm ===
        $zm = fn (float $dM, float $d, float $aM, float $a, float $hp): float => fdiv(
            (sin($this->mf->rad($dM))
            * sin($this->mf->rad($d))
            + cos($this->mf->rad($dM)) * cos($this->mf->rad($d)) * cos($this->mf->rad($aM - $a))),
            sin($this->mf->rad($hp))
        );

        $zm2 = $zm($dMm2, $dm2, $arMm2, $am2, $hpMm2);
        $zm1 = $zm($dMm1, $dm1, $arMm1, $am1, $hpMm1);
        $z00 = $zm($dM00, $d00, $arM00, $a00, $hpM00);
        $zp1 = $zm($dMp1, $dp1, $arMp1, $ap1, $hpMp1);
        $zp2 = $zm($dMp2, $dp2, $arMp2, $ap2, $hpMp2);

        // === sin(f1,f2) ===
        $sinf1m2 = fdiv(0.004664026, ($gm2 * $rSm2));
        $sinf1m1 = fdiv(0.004664026, ($gm1 * $rSm1));
        $sinf100 = fdiv(0.004664026, ($g00 * $rS00));
        $sinf1p1 = fdiv(0.004664026, ($gp1 * $rSp1));
        $sinf1p2 = fdiv(0.004664026, ($gp2 * $rSp2));

        $sinf2m2 = fdiv(0.004640784, ($gm2 * $rSm2));
        $sinf2m1 = fdiv(0.004640784, ($gm1 * $rSm1));
        $sinf200 = fdiv(0.004640784, ($g00 * $rS00));
        $sinf2p1 = fdiv(0.004640784, ($gp1 * $rSp1));
        $sinf2p2 = fdiv(0.004640784, ($gp2 * $rSp2));

        // === tan(f1,f2) ===
        $tanf1m2 = tan(asin($sinf1m2));
        $tanf1m1 = tan(asin($sinf1m1));
        $tanf100 = tan(asin($sinf100));
        $tanf1p1 = tan(asin($sinf1p1));
        $tanf1p2 = tan(asin($sinf1p2));

        $tanf2m2 = tan(asin($sinf2m2));
        $tanf2m1 = tan(asin($sinf2m1));
        $tanf200 = tan(asin($sinf200));
        $tanf2p1 = tan(asin($sinf2p1));
        $tanf2p2 = tan(asin($sinf2p2));

        // === C1 & C2 ===
        $c1m2 = $zm2 + fdiv(0.2724880, $sinf1m2);
        $c1m1 = $zm1 + fdiv(0.2724880, $sinf1m1);
        $c100 = $z00 + fdiv(0.2724880, $sinf100);
        $c1p1 = $zp1 + fdiv(0.2724880, $sinf1p1);
        $c1p2 = $zp2 + fdiv(0.2724880, $sinf1p2);

        $c2m2 = $zm2 - fdiv(0.2722810, $sinf2m2);
        $c2m1 = $zm1 - fdiv(0.2722810, $sinf2m1);
        $c200 = $z00 - fdiv(0.2722810, $sinf200);
        $c2p1 = $zp1 - fdiv(0.2722810, $sinf2p1);
        $c2p2 = $zp2 - fdiv(0.2722810, $sinf2p2);

        // === l1 l2 ===
        $l1m2 = $c1m2 * $tanf1m2;
        $l1m1 = $c1m1 * $tanf1m1;
        $l100 = $c100 * $tanf100;
        $l1p1 = $c1p1 * $tanf1p1;
        $l1p2 = $c1p2 * $tanf1p2;

        $l2m2 = $c2m2 * $tanf2m2;
        $l2m1 = $c2m1 * $tanf2m1;
        $l200 = $c200 * $tanf200;
        $l2p1 = $c2p1 * $tanf2p1;
        $l2p2 = $c2p2 * $tanf2p2;

        // === GAST → mu ===
        $gastm2 = $this->sn->greenwichApparentSiderialTime($jdeSolarEclipse2 - 2 / 24, 0);
        $gastm1 = $this->sn->greenwichApparentSiderialTime($jdeSolarEclipse2 - 1 / 24, 0);
        $gast00 = $this->sn->greenwichApparentSiderialTime($jdeSolarEclipse2, 0);
        $gastp1 = $this->sn->greenwichApparentSiderialTime($jdeSolarEclipse2 + 1 / 24, 0);
        $gastp2 = $this->sn->greenwichApparentSiderialTime($jdeSolarEclipse2 + 2 / 24, 0);

        $mum2 = $this->mf->mod($gastm2 - $am2, 360.0);
        $mum1 = $this->mf->mod($gastm1 - $am1, 360.0);
        $mu00 = $this->mf->mod($gast00 - $a00, 360.0);
        $mup1 = $this->mf->mod($gastp1 - $ap1, 360.0);
        $mup2 = $this->mf->mod($gastp2 - $ap2, 360.0);

        // ---------------- Hasil Interpolasi ----------------

        return new SolarBesselianResult(
            jde: $jdeSolarEclipse2,
            deltaT: $deltaT,
            t0: $t0,
            x: [
                $this->mf->interp5($xm2, $xm1, $x00, $xp1, $xp2, 0),
                $this->mf->interp5($xm2, $xm1, $x00, $xp1, $xp2, 1),
                $this->mf->interp5($xm2, $xm1, $x00, $xp1, $xp2, 2),
                $this->mf->interp5($xm2, $xm1, $x00, $xp1, $xp2, 3),
                $this->mf->interp5($xm2, $xm1, $x00, $xp1, $xp2, 4),
            ],
            y: [
                $this->mf->interp5($ym2, $ym1, $y00, $yp1, $yp2, 0),
                $this->mf->interp5($ym2, $ym1, $y00, $yp1, $yp2, 1),
                $this->mf->interp5($ym2, $ym1, $y00, $yp1, $yp2, 2),
                $this->mf->interp5($ym2, $ym1, $y00, $yp1, $yp2, 3),
                $this->mf->interp5($ym2, $ym1, $y00, $yp1, $yp2, 4),
            ],
            d: [
                $this->mf->interp5($dm2, $dm1, $d00, $dp1, $dp2, 0),
                $this->mf->interp5($dm2, $dm1, $d00, $dp1, $dp2, 1),
                $this->mf->interp5($dm2, $dm1, $d00, $dp1, $dp2, 2),
                $this->mf->interp5($dm2, $dm1, $d00, $dp1, $dp2, 3),
                $this->mf->interp5($dm2, $dm1, $d00, $dp1, $dp2, 4),
            ],
            mu: [
                $this->mf->interp5Angle($mum2, $mum1, $mu00, $mup1, $mup2, 0),
                $this->mf->interp5Angle($mum2, $mum1, $mu00, $mup1, $mup2, 1),
                $this->mf->interp5Angle($mum2, $mum1, $mu00, $mup1, $mup2, 2),
                $this->mf->interp5Angle($mum2, $mum1, $mu00, $mup1, $mup2, 3),
                $this->mf->interp5Angle($mum2, $mum1, $mu00, $mup1, $mup2, 4),
            ],
            l1: [
                $this->mf->interp5($l1m2, $l1m1, $l100, $l1p1, $l1p2, 0),
                $this->mf->interp5($l1m2, $l1m1, $l100, $l1p1, $l1p2, 1),
                $this->mf->interp5($l1m2, $l1m1, $l100, $l1p1, $l1p2, 2),
                $this->mf->interp5($l1m2, $l1m1, $l100, $l1p1, $l1p2, 3),
                $this->mf->interp5($l1m2, $l1m1, $l100, $l1p1, $l1p2, 4),
            ],
            l2: [
                $this->mf->interp5($l2m2, $l2m1, $l200, $l2p1, $l2p2, 0),
                $this->mf->interp5($l2m2, $l2m1, $l200, $l2p1, $l2p2, 1),
                $this->mf->interp5($l2m2, $l2m1, $l200, $l2p1, $l2p2, 2),
                $this->mf->interp5($l2m2, $l2m1, $l200, $l2p1, $l2p2, 3),
                $this->mf->interp5($l2m2, $l2m1, $l200, $l2p1, $l2p2, 4),
            ],
            tanf1: $tanf100,
            tanf2: $tanf200,
        );
    }


    /** Gerhana Matahari lokal (kontak U1–U4) untuk satu lokasi; null bila tidak ada gerhana bulan itu. */
    public function solarEclipseLocal(
        int $blnH,
        int $thnH,
        float $gLon,
        float $gLat,
        float $elev,
        float $pres,
        float $temp,
        float $tmZn
    ): ?SolarEclipseLocalResult {
        // CATATAN: parameter tmZn tidak dipakai di Dart.
        // 🔴 CEK DULU APAKAH ADA GERHANA
        $bessel = $this->sBesselian($blnH, $thnH);

        if ($bessel === null || !$bessel->isValid()) {
            return null;
        }

        // ===================== Variabel =====================
        $tMx = 0.0;
        $pi = 0.0;
        $S = 0.0;
        $C = 0.0;
        $xMx = 0.0;
        $yMx = 0.0;
        $dMx = 0.0;
        $muMx = 0.0;
        $l1Mx = 0.0;
        $l2Mx = 0.0;
        $xpMx = 0.0;
        $ypMx = 0.0;
        $hMx = 0.0;
        $pMx = 0.0;
        $qMx = 0.0;
        $rMx = 0.0;
        $prMx = 0.0;
        $qpMx = 0.0;
        $uMx = 0.0;
        $vMx = 0.0;
        $aMx = 0.0;
        $bMx = 0.0;
        $nMx = 0.0;
        $ppMx = 0.0;
        $aaMx = 0.0;

        // ===================== Data Besselian =====================
        $x = $bessel->x;
        $y = $bessel->y;
        $d = $bessel->d;
        $mu = $bessel->mu;
        $l1 = $bessel->l1;
        $l2 = $bessel->l2;
        $tanf1 = $bessel->tanf1;
        $tanf2 = $bessel->tanf2;
        $deltaT = $bessel->deltaT;
        $t0 = $bessel->t0;
        $jde2 = $bessel->jde;

        $tMx += $ppMx;
        // ===================== Iterasi 5 kali =====================
        for ($i = 1; $i <= 5; $i++) {
            $pi = atan(0.99664719 * tan($this->mf->rad($gLat)));

            $S = 0.99664719 * sin($pi) + ($elev / 6378140) * sin($this->mf->rad($gLat));
            $C = cos($pi) + ($elev / 6378140) * cos($this->mf->rad($gLat));

            $xMx = $x[0] + $x[1] * $tMx + $x[2] * $tMx * $tMx + $x[3] * $tMx * $tMx * $tMx + $x[4] * $tMx * $tMx * $tMx
                * $tMx;
            $yMx = $y[0] + $y[1] * $tMx + $y[2] * $tMx * $tMx + $y[3] * $tMx * $tMx * $tMx + $y[4] * $tMx * $tMx * $tMx
                * $tMx;
            $dMx = $d[0] + $d[1] * $tMx + $d[2] * $tMx * $tMx + $d[3] * $tMx * $tMx * $tMx + $d[4] * $tMx * $tMx * $tMx
                * $tMx;

            $muMx = $mu[0] + $mu[1] * $tMx + $mu[2] * $tMx * $tMx + $mu[3] * $tMx * $tMx * $tMx + $mu[4] * $tMx * $tMx
                * $tMx * $tMx;

            $l1Mx = $l1[0] + $l1[1] * $tMx + $l1[2] * $tMx * $tMx + $l1[3] * $tMx * $tMx * $tMx + $l1[4] * $tMx * $tMx
                * $tMx * $tMx;
            $l2Mx = $l2[0] + $l2[1] * $tMx + $l2[2] * $tMx * $tMx + $l2[3] * $tMx * $tMx * $tMx + $l2[4] * $tMx * $tMx
                * $tMx * $tMx;

            $xpMx = $x[1] + 2 * $x[2] * $tMx + 3 * $x[3] * $tMx * $tMx + 4 * $x[4] * $tMx * $tMx * $tMx;
            $ypMx = $y[1] + 2 * $y[2] * $tMx + 3 * $y[3] * $tMx * $tMx + 4 * $y[4] * $tMx * $tMx * $tMx;

            $hMx = $this->mf->rad($muMx + $gLon - 0.00417807 * $deltaT);

            $pMx = $C * sin($hMx);
            $qMx = $S * cos($this->mf->rad($dMx)) - $C * cos($hMx) * sin($this->mf->rad($dMx));
            $rMx = $S * sin($this->mf->rad($dMx)) + $C * cos($hMx) * cos($this->mf->rad($dMx));

            $prMx = 0.01745329 * $mu[1] * $C * cos($hMx);
            $qpMx = 0.01745329 * ($mu[1] * $pMx * sin($this->mf->rad($dMx)) - $rMx * $d[1]);

            $uMx = $xMx - $pMx;
            $vMx = $yMx - $qMx;

            $aMx = $xpMx - $prMx;
            $bMx = $ypMx - $qpMx;

            $nMx = $aMx * $aMx + $bMx * $bMx;

            $ppMx = fdiv(-($uMx * $aMx + $vMx * $bMx), $nMx);
            $tMx += $ppMx;
        }

        // ===================== Waktu maksimum gerhana =====================
        $aaMx = $t0 + $tMx - $deltaT / 3600.0;
        $jdSolarMx = $this->mf->floor($jde2 + 0.5) - 0.5 + ($aaMx / 24.0);

        // ===================== Magnitude & Obskurasi =====================
        $mm = sqrt($uMx * $uMx + $vMx * $vMx);
        $l1p = $l1Mx - $rMx * $tanf1;
        $l2p = $l2Mx - $rMx * $tanf2;

        $mag = fdiv(($l1p - $mm), ($l1p + $l2p));

        if ($mag <= 0) {
            return new SolarEclipseLocalResult(
                ada: false,
                keterangan: 'Tidak terjadi gerhana',
                besselian: $bessel,
                jenis: 'TIDAK TERJADI GERHANA',
            );
        }

        $nn = sqrt($nMx);
        $zz = fdiv(($aMx * $vMx - $uMx * $bMx), ($nn * $l1p));
        $tau = (fdiv($l1p, $nn)) * sqrt(1 - $zz * $zz);

        $rpMx = fdiv(2 * $mm, ($l1p + $l2p));
        $spMx = fdiv(($l1p - $l2p), ($l1p + $l2p));

        $yy = fdiv(($spMx * $spMx + $rpMx * $rpMx - 1), (2 * $rpMx * $spMx));
        $zp = fdiv(($rpMx * $rpMx - $spMx * $spMx + 1), (2 * $rpMx));

        $bb = (($yy < -1) ? M_PI : (($yy > 1) ? 0.0 : acos($yy)));

        $cc = (($zp < -1) ? M_PI : (($zp > 1) ? 0.0 : acos($zp)));

        $obs = (fdiv(($spMx * $spMx * ($bb - sin(2 * $bb) / 2) + ($cc - sin(2 * $cc) / 2)), M_PI)) * 100.0;

        // ===================== Jenis Gerhana =====================

        if ($mag > 0.0 && $mm > abs($l2p)) {
            $jSE = 'GERHANA MATAHARI SEBAGIAN';
        } elseif ($mag > 0.0 && $mm < abs($l2p) && $l2p < 0.0) {
            $jSE = 'GERHANA MATAHARI TOTAL';
        } elseif ($mag > 0.0 && $mm < abs($l2p) && $l2p > 0.0) {
            $jSE = 'GERHANA MATAHARI CINCIN';
        } else {
            $jSE = 'TIDAK TERJADI GERHANA';
        }

        $mag3 = (($jSE === 'GERHANA MATAHARI SEBAGIAN') ? $mag : $spMx);

        // // Hisab Kontak U2 dan U3
        // final double qq = (aMx * vMx - uMx * bMx) / (nn * l2p);
        // final double t2 = ((l2p / nn) * Math.sqrt(1 - qq * qq)).abs();
        // final double aU2 = aaMx - t2;
        // final double aU3 = aaMx + t2;
        // final double jdSolarU2 = Math.floor(jde2 + 0.5) - 0.5 + (aU2 / 24.0);
        // final double jdSolarU3 = Math.floor(jde2 + 0.5) - 0.5 + (aU3 / 24.0);

        // =====================
        // Hisab Kontak U2 dan U3
        // =====================

        $jdSolarU2 = null;
        $jdSolarU3 = null;

        if ($mm < abs($l2p)) {
            $qq = fdiv(($aMx * $vMx - $uMx * $bMx), ($nn * $l2p));

            $inside = 1 - $qq * $qq;

            if ($inside >= 0) {
                $t2 = abs((fdiv($l2p, $nn)) * sqrt($inside));

                $aU2 = $aaMx - $t2;
                $aU3 = $aaMx + $t2;

                $jdSolarU2 = floor($jde2 + 0.5) - 0.5 + ($aU2 / 24.0);

                $jdSolarU3 = floor($jde2 + 0.5) - 0.5 + ($aU3 / 24.0);
            }
        }

        // =======================
        // Hisab Kontak U1
        // =======================


        $t = 0.0;

        $xU1 = 0.0;
        $yU1 = 0.0;
        $dU1 = 0.0;
        $muU1 = 0.0;
        $l1U1 = 0.0;
        $xpU1 = 0.0;
        $ypU1 = 0.0;
        $hU1 = 0.0;
        $pU1 = 0.0;
        $qU1 = 0.0;
        $rU1 = 0.0;
        $prU1 = 0.0;
        $qpU1 = 0.0;
        $uU1 = 0.0;
        $vU1 = 0.0;
        $aU1 = 0.0;
        $bU1 = 0.0;
        $nU1 = 0.0;
        $nnU1 = 0.0;
        $l1pU1 = 0.0;
        $mmU1 = 0.0;
        $ppU1 = 0.0;

        // CATATAN: iterasi U1/U4 dimulai dari t = 0 ± tau (bukan tMx ± tau) — dipertahankan sesuai Dart.
        $tU1 = $t - $tau;

        for ($i = 0; $i < 5; $i++) {
            $pi = atan(0.99664719 * tan($this->mf->rad($gLat)));
            $s = 0.99664719 * sin($pi) + ($elev / 6378140) * sin($this->mf->rad($gLat));
            $c = cos($pi) + ($elev / 6378140) * cos($this->mf->rad($gLat));

            $xU1 = $x[0] + $x[1] * $tU1 + $x[2] * $tU1 * $tU1 + $x[3] * $tU1 * $tU1 * $tU1 + $x[4] * $tU1 * $tU1 * $tU1
                * $tU1;

            $yU1 = $y[0] + $y[1] * $tU1 + $y[2] * $tU1 * $tU1 + $y[3] * $tU1 * $tU1 * $tU1 + $y[4] * $tU1 * $tU1 * $tU1
                * $tU1;

            $dU1 = $d[0] + $d[1] * $tU1 + $d[2] * $tU1 * $tU1 + $d[3] * $tU1 * $tU1 * $tU1 + $d[4] * $tU1 * $tU1 * $tU1
                * $tU1;

            $muU1 = $mu[0] + $mu[1] * $tU1 + $mu[2] * $tU1 * $tU1 + $mu[3] * $tU1 * $tU1 * $tU1 + $mu[4] * $tU1 * $tU1
                * $tU1 * $tU1;

            $l1U1 = $l1[0] + $l1[1] * $tU1 + $l1[2] * $tU1 * $tU1 + $l1[3] * $tU1 * $tU1 * $tU1 + $l1[4] * $tU1 * $tU1
                * $tU1 * $tU1;

            // l2U1 =
            //     l2[0] +
            //     l2[1] * tU1 +
            //     l2[2] * tU1 * tU1 +
            //     l2[3] * tU1 * tU1 * tU1 +
            //     l2[4] * tU1 * tU1 * tU1 * tU1;

            $xpU1 = $x[1] + 2 * $x[2] * $tU1 + 3 * $x[3] * $tU1 * $tU1 + 4 * $x[4] * $tU1 * $tU1 * $tU1;

            $ypU1 = $y[1] + 2 * $y[2] * $tU1 + 3 * $y[3] * $tU1 * $tU1 + 4 * $y[4] * $tU1 * $tU1 * $tU1;

            $hU1 = $this->mf->rad($muU1 + $gLon - 0.00417807 * $deltaT);
            $pU1 = $c * sin($hU1);
            $qU1 = $s * cos($this->mf->rad($dU1)) - $c * cos($hU1) * sin($this->mf->rad($dU1));
            $rU1 = $s * sin($this->mf->rad($dU1)) + $c * cos($hU1) * cos($this->mf->rad($dU1));

            $prU1 = 0.01745329 * $mu[1] * $c * cos($hU1);
            $qpU1 = 0.01745329 * ($mu[1] * $pU1 * sin($this->mf->rad($dU1)) - $rU1 * $d[1]);

            $uU1 = $xU1 - $pU1;
            $vU1 = $yU1 - $qU1;
            $aU1 = $xpU1 - $prU1;
            $bU1 = $ypU1 - $qpU1;

            $nU1 = $aU1 * $aU1 + $bU1 * $bU1;
            $nnU1 = sqrt($nU1);

            $l1pU1 = $l1U1 - $rU1 * $tanf1;
            $mmU1 = fdiv(($aU1 * $vU1 - $uU1 * $bU1), ($nnU1 * $l1pU1));
            $ppU1 = fdiv(-($uU1 * $aU1 + $vU1 * $bU1), $nU1) - (fdiv($l1pU1, $nnU1)) * sqrt(1 - $mmU1 * $mmU1);

            $tU1 += $ppU1;
        }

        // CATATAN: koreksi ppU1 terakhir sudah ditambahkan ke tU1 di dalam loop, lalu ditambahkan lagi di sini
        // CATATAN: (dihitung dua kali) — dipertahankan sesuai Dart. Sama untuk U4.
        $aaU1 = $tU1 + $ppU1 - $deltaT / 3600.0;
        //jdSolarU1 = jde2.floorToDouble() + 0.5 + ((t0 + aaU1) / 24.0);
        $jdSolarU1 = floor($jde2 + 0.5) - 0.5 + (($t0 + $aaU1) / 24.0);

        // =======================
        // Hisab Kontak U4
        // =======================


        $xU4 = 0.0;
        $yU4 = 0.0;
        $dU4 = 0.0;
        $muU4 = 0.0;
        $l1U4 = 0.0;
        $xpU4 = 0.0;
        $ypU4 = 0.0;
        $hU4 = 0.0;
        $pU4 = 0.0;
        $qU4 = 0.0;
        $rU4 = 0.0;
        $prU4 = 0.0;
        $qpU4 = 0.0;
        $uU4 = 0.0;
        $vU4 = 0.0;
        $aU4 = 0.0;
        $bU4 = 0.0;
        $nU4 = 0.0;
        $nnU4 = 0.0;
        $l1pU4 = 0.0;
        $mmU4 = 0.0;
        $ppU4 = 0.0;

        $tU4 = $t + $tau;

        for ($i = 0; $i < 5; $i++) {
            $pi = atan(0.99664719 * tan($this->mf->rad($gLat)));
            $s = 0.99664719 * sin($pi) + ($elev / 6378140) * sin($this->mf->rad($gLat));
            $c = cos($pi) + ($elev / 6378140) * cos($this->mf->rad($gLat));

            $xU4 = $x[0] + $x[1] * $tU4 + $x[2] * $tU4 * $tU4 + $x[3] * $tU4 * $tU4 * $tU4 + $x[4] * $tU4 * $tU4 * $tU4
                * $tU4;

            $yU4 = $y[0] + $y[1] * $tU4 + $y[2] * $tU4 * $tU4 + $y[3] * $tU4 * $tU4 * $tU4 + $y[4] * $tU4 * $tU4 * $tU4
                * $tU4;

            $dU4 = $d[0] + $d[1] * $tU4 + $d[2] * $tU4 * $tU4 + $d[3] * $tU4 * $tU4 * $tU4 + $d[4] * $tU4 * $tU4 * $tU4
                * $tU4;

            $muU4 = $mu[0] + $mu[1] * $tU4 + $mu[2] * $tU4 * $tU4 + $mu[3] * $tU4 * $tU4 * $tU4 + $mu[4] * $tU4 * $tU4
                * $tU4 * $tU4;

            $l1U4 = $l1[0] + $l1[1] * $tU4 + $l1[2] * $tU4 * $tU4 + $l1[3] * $tU4 * $tU4 * $tU4 + $l1[4] * $tU4 * $tU4
                * $tU4 * $tU4;

            // l2U4 =
            //     l2[0] +
            //     l2[1] * tU4 +
            //     l2[2] * tU4 * tU4 +
            //     l2[3] * tU4 * tU4 * tU4 +
            //     l2[4] * tU4 * tU4 * tU4 * tU4;

            $xpU4 = $x[1] + 2 * $x[2] * $tU4 + 3 * $x[3] * $tU4 * $tU4 + 4 * $x[4] * $tU4 * $tU4 * $tU4;

            $ypU4 = $y[1] + 2 * $y[2] * $tU4 + 3 * $y[3] * $tU4 * $tU4 + 4 * $y[4] * $tU4 * $tU4 * $tU4;

            $hU4 = $this->mf->rad($muU4 + $gLon - 0.00417807 * $deltaT);
            $pU4 = $c * sin($hU4);
            $qU4 = $s * cos($this->mf->rad($dU4)) - $c * cos($hU4) * sin($this->mf->rad($dU4));
            $rU4 = $s * sin($this->mf->rad($dU4)) + $c * cos($hU4) * cos($this->mf->rad($dU4));

            $prU4 = 0.01745329 * $mu[1] * $c * cos($hU4);
            $qpU4 = 0.01745329 * ($mu[1] * $pU4 * sin($this->mf->rad($dU4)) - $rU4 * $d[1]);

            $uU4 = $xU4 - $pU4;
            $vU4 = $yU4 - $qU4;
            $aU4 = $xpU4 - $prU4;
            $bU4 = $ypU4 - $qpU4;

            $nU4 = $aU4 * $aU4 + $bU4 * $bU4;
            $nnU4 = sqrt($nU4);
            $l1pU4 = $l1U4 - $rU4 * $tanf1;
            $mmU4 = fdiv(($aU4 * $vU4 - $uU4 * $bU4), ($nnU4 * $l1pU4));

            $ppU4 = fdiv(-($uU4 * $aU4 + $vU4 * $bU4), $nU4) + (fdiv($l1pU4, $nnU4)) * sqrt(1 - $mmU4 * $mmU4);

            $tU4 += $ppU4;
        }

        $aaU4 = $tU4 + $ppU4 - $deltaT / 3600.0;
        $jdSolarU4 = floor($jde2 + 0.5) - 0.5 + (($t0 + $aaU4) / 24.0);

        $durG = ($jdSolarU4 - $jdSolarU1) * 24.0;

        $durT = (($jdSolarU2 !== null && $jdSolarU3 !== null) ? ($jdSolarU3 - $jdSolarU2) * 24.0 : null);

        //double durT = (jdSolarU3 - jdSolarU2) * 24.0;

        // Hisab Azimuth tiap kontak
        $azmU1 = $this->sn->sunTopocentricAzimuth($jdSolarU1, 0.0, $gLon, $gLat, $elev);

        $azmU2 = ($jdSolarU2 !== null ? $this->sn->sunTopocentricAzimuth($jdSolarU2, 0.0, $gLon, $gLat, $elev) : null);

        $azmMx = $this->sn->sunTopocentricAzimuth($jdSolarMx, 0.0, $gLon, $gLat, $elev);

        $azmU3 = ($jdSolarU3 !== null ? $this->sn->sunTopocentricAzimuth($jdSolarU3, 0.0, $gLon, $gLat, $elev) : null);

        $azmU4 = $this->sn->sunTopocentricAzimuth($jdSolarU4, 0.0, $gLon, $gLat, $elev);

        // Hisab Altitude tiap kontak
        $altU1 = $this->sn->sunTopocentricAltitude($jdSolarU1, 0.0, $gLon, $gLat, $elev, $pres, $temp, 'htc');

        $altU2 = ($jdSolarU2 !== null ? $this->sn->sunTopocentricAltitude(
            $jdSolarU2,
            0.0,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htc'
        )
            : null);

        $altMx = $this->sn->sunTopocentricAltitude($jdSolarMx, 0.0, $gLon, $gLat, $elev, $pres, $temp, 'htc');

        $altU3 = ($jdSolarU3 !== null ? $this->sn->sunTopocentricAltitude(
            $jdSolarU3,
            0.0,
            $gLon,
            $gLat,
            $elev,
            $pres,
            $temp,
            'htc'
        )
            : null);

        $altU4 = $this->sn->sunTopocentricAltitude($jdSolarU4, 0.0, $gLon, $gLat, $elev, $pres, $temp, 'htc');

        // ================== Data matahari saat maximum=====================
        $raS = $this->sn->sunGeocentricRightAscension($jdSolarMx, 0);
        $dcS = $this->sn->sunGeocentricDeclination($jdSolarMx, 0);
        $sdS = $this->sn->sunGeocentricSemidiameter($jdSolarMx, 0);
        $hpS = $this->sn->sunEquatorialHorizontalParallax($jdSolarMx, 0);

        // ================== Data bulan saat maximum=====================
        $raM = $this->mo->moonGeocentricRightAscension($jdSolarMx, 0);
        $dcM = $this->mo->moonGeocentricDeclination($jdSolarMx, 0);
        $sdM = $this->mo->moonGeocentricSemidiameter($jdSolarMx, 0);
        $hpM = $this->mo->moonEquatorialHorizontalParallax($jdSolarMx, 0);

        // Hitung deltaT dalam hari untuk konversi TD -> UT
        $deltaTDays = ($bessel->deltaT ?? 0) / 86400.0;

        return new SolarEclipseLocalResult(
            ada: true,
            keterangan: 'Ada gerhana',
            besselian: $bessel,
            // === WAKTU UT (sudah terkoreksi deltaT) ===
            u1UT: $jdSolarU1,
            u2UT: $jdSolarU2,
            mxUT: $jdSolarMx,
            u3UT: $jdSolarU3,
            u4UT: $jdSolarU4,
            // === WAKTU TD (UT + deltaT) ===
            u1TD: $jdSolarU1 + $deltaTDays, // ✅ UT + deltaT = TD
            u2TD: ($jdSolarU2 !== null ? $jdSolarU2 + $deltaTDays : null),
            mxTD: $jdSolarMx + $deltaTDays,
            u3TD: ($jdSolarU3 !== null ? $jdSolarU3 + $deltaTDays : null),
            u4TD: $jdSolarU4 + $deltaTDays,
            // === ALTITUDE & AZIMUTH ===
            altU1: $altU1,
            altU2: $altU2,
            altMx: $altMx,
            altU3: $altU3,
            altU4: $altU4,
            azmU1: $azmU1,
            azmU2: $azmU2,
            azmMx: $azmMx,
            azmU3: $azmU3,
            azmU4: $azmU4,
            // === EPHEMERIS (DIPISAH) ===
            sunEphemeris: new EclipseEphemerisBody(
                ra: $raS / 15,
                dec: $dcS,
                sd: $sdS,
                hp: $hpS,
            ),
            moonEphemeris: new EclipseEphemerisBody(
                ra: $raM / 15,
                dec: $dcM,
                sd: $sdM,
                hp: $hpM,
            ),
            // === PARAMETER ===
            magnitude: $mag3,
            obscuration: $obs,
            jenis: $jSE,
            durasiGerhana: $durG,
            durasiTotalitas: $durT,
        );
    }


    //GERHANA MATAHARI GLOBAL

    /** Gerhana Matahari global (kontak P1–P4, U1–U4, C1–C2, jalur sentral); null bila tidak ada gerhana. */
    public function solarEclipseGlobal(int $blnH, int $thnH): ?SolarEclipseGlobalResult
    {
        // 🔴 CEK DULU APAKAH ADA GERHANA
        $bessel = $this->sBesselian($blnH, $thnH);

        if ($bessel === null || !$bessel->isValid()) {
            return null;
        }

        // ===================== Data Besselian =====================
        $t0 = $bessel->t0;
        $dt = $bessel->deltaT;
        $jde2 = $bessel->jde;
        $x = $bessel->x;
        $y = $bessel->y;
        $d = $bessel->d;
        $mu = $bessel->mu;
        $l1 = $bessel->l1;
        $l2 = $bessel->l2;
        $tanf1 = $bessel->tanf1;
        $tanf2 = $bessel->tanf2;

        $xMx = 0.0;
        $yMx = 0.0;
        $dMx = 0.0;
        $muMx = 0.0;
        $xpMx = 0.0;
        $ypMx = 0.0;

        $msMx = 0.0;

        $tuMx = 0.0;
        $tMx = 0.0;

        $tMx += $tuMx;

        for ($i = 1; $i <= 7; $i++) {
            $xMx = $x[0] + $x[1] * $tMx + $x[2] * $tMx * $tMx + $x[3] * $tMx * $tMx * $tMx + $x[4] * $tMx * $tMx * $tMx
                * $tMx;

            $yMx = $y[0] + $y[1] * $tMx + $y[2] * $tMx * $tMx + $y[3] * $tMx * $tMx * $tMx + $y[4] * $tMx * $tMx * $tMx
                * $tMx;

            $dMx = $d[0] + $d[1] * $tMx + $d[2] * $tMx * $tMx + $d[3] * $tMx * $tMx * $tMx + $d[4] * $tMx * $tMx * $tMx
                * $tMx;

            $muMx = $mu[0] + $mu[1] * $tMx + $mu[2] * $tMx * $tMx + $mu[3] * $tMx * $tMx * $tMx + $mu[4] * $tMx * $tMx
                * $tMx * $tMx;

            $xpMx = $x[1] + 2 * $x[2] * $tMx + 3 * $x[3] * $tMx * $tMx + 4 * $x[4] * $tMx * $tMx * $tMx;

            $ypMx = $y[1] + 2 * $y[2] * $tMx + 3 * $y[3] * $tMx * $tMx + 4 * $y[4] * $tMx * $tMx * $tMx;

            $mbMx = $this->mf->mod($this->mf->deg(atan2($yMx, $xMx)), 360.0);
            $msMx = SafeMath::sqrt($xMx * $xMx + $yMx * $yMx);

            $nbMx = $this->mf->mod($this->mf->deg(atan2($ypMx, $xpMx)), 360.0);
            $nsMx = SafeMath::sqrt($xpMx * $xpMx + $ypMx * $ypMx);

            $tuMx = -SafeMath::safeDiv($msMx * cos($this->mf->rad($mbMx - $nbMx)), $nsMx);
            $tMx += $tuMx;
        }

        $mXTD = $this->mf->mod($t0 + $tMx, 24.0);
        $mXUT = $this->mf->mod($t0 + $tMx - $dt / 3600.0, 24.0);

        // ==========================
        // Tipe, Jenis, Durasi Gerhana
        // ==========================

        // CATATAN: l1/l2 saat puncak dievaluasi pada tuMx (koreksi iterasi terakhir, ≈ 0), bukan tMx — sesuai Dart.
        $l1Mx = $l1[0] + $l1[1] * $tuMx + $l1[2] * $tuMx * $tuMx + $l1[3] * $tuMx * $tuMx * $tuMx + $l1[4] * $tuMx
            * $tuMx * $tuMx * $tuMx;

        $l2Mx = $l2[0] + $l2[1] * $tuMx + $l2[2] * $tuMx * $tuMx + $l2[3] * $tuMx * $tuMx * $tuMx + $l2[4] * $tuMx
            * $tuMx * $tuMx * $tuMx;

        $jse = null;

        if ($msMx < 0.9972) {
            if ($l2Mx < 0) {
                $jse = 'Sentral Total';
            } elseif ($l2Mx > 0.0047) {
                $jse = 'Sentral Cincin';
            } else {
                $jse = 'Sentral Hybrid';
            }
            // CATATAN: msMx tepat 0.9972 jatuh ke cabang "Tidak ada gerhana"; cabang terakhir di bawah bisa memberi
            // jenis ""
            // CATATAN: namun tetap `ada: true` bila magnitudo > 0 — sesuai Dart.
        } elseif ($msMx > 0.9972) {
            if ($l2Mx < 0 && $msMx < (abs($l2Mx) + 0.9972)) {
                $jse = 'Non Sentral Total';
            } elseif ($l2Mx > 0 && $msMx < (abs($l2Mx) + 0.9972)) {
                $jse = 'Non Sentral Cincin';
            } elseif ($msMx < (abs($l2Mx) + 1.5433)) {
                $jse = 'Non Sentral Sebagian';
            } else {
                $jse = '';
            }
        } else {
            $jse = 'Tidak ada gerhana';
        }

        // ==========================
        // Koordinat puncak gerhana
        // ==========================

        $a = 6378137.0;
        $b = 6356752.0;
        $f = fdiv(($a - $b), $a);
        $e2 = (2 * $f) - ($f * $f);

        $ba = fdiv($b, $a);
        $ab = fdiv($a, $b);

        // CATATAN: rumus baku memakai cos²(d); Dart memakai cos(d) — dipertahankan.
        $rho0 = SafeMath::sqrt(1 - $e2 * cos($this->mf->rad($dMx)));
        $d1Mx = $this->mf->deg(atan(SafeMath::safeDiv(sin($this->mf->rad($dMx)), (cos($this->mf->rad($dMx)) * $ba))));

        $y1Mx = SafeMath::safeDiv($yMx, $rho0);
        $m1Mx = SafeMath::sqrt($xMx * $xMx + $y1Mx * $y1Mx);
        $y2Mx = SafeMath::safeDiv($y1Mx, $m1Mx);

        $bBig = SafeMath::sqrt(self::jsMax(0.0, 1 - $xMx * $xMx - $y1Mx * $y1Mx));

        $pi1Mx = (($msMx < 0.9972) ? $this->mf->deg(SafeMath::asin($y1Mx * cos($this->mf->rad($d1Mx)) + $bBig
            * sin($this->mf->rad($d1Mx)))) : $this->mf->deg(SafeMath::asin($y2Mx * cos($this->mf->rad($d1Mx)))));

        $piMx = $this->mf->deg(atan($ab * tan($this->mf->rad($pi1Mx)))); //Lintang

        $x2Mx = (($msMx < 0.9972) ? -$y1Mx * sin($this->mf->rad($d1Mx)) + $bBig * cos($this->mf->rad($d1Mx)) : -$y1Mx
            * sin($this->mf->rad($d1Mx)));

        $haMx = $this->mf->mod($this->mf->deg(atan2($xMx, $x2Mx)), 360.0);

        $calc = $haMx - $muMx + (0.004178 * $dt);
        $ldMx = (($calc > 180) ? $calc - 360 : (($calc < -180 ? $calc + 360 : $calc))); //bujur

        // ==========================
        $l1pMx = $l1Mx - $bBig * $tanf1;
        $l2pMx = $l2Mx - $bBig * $tanf2;

        $pp = $this->mf->rad($mu[1]);

        $aa = $ypMx - $pp * $xMx * sin($this->mf->rad($dMx));

        $bb = $xpMx + $pp * $yMx * sin($this->mf->rad($dMx));

        $cc = $bb - $pp * $bBig * cos($this->mf->rad($dMx));

        $ns1 = SafeMath::sqrt($cc * $cc + $aa * $aa);

        $dur = SafeMath::safeDiv($this->mf->abs(7200 * $l2pMx), $ns1) / 3600.0;

        // ==========================
        // Azimuth & Altitude puncak gerhana
        // ==========================

        $altMx = $this->mf->deg(SafeMath::asin(sin($this->mf->rad($piMx)) * sin($this->mf->rad($dMx))
            + cos($this->mf->rad($piMx))
            * cos($this->mf->rad($dMx)) * cos($this->mf->rad($haMx))));

        $azmMx = $this->mf->mod($this->mf->deg(atan2(sin($this->mf->rad($haMx)), cos($this->mf->rad($haMx))
            * sin($this->mf->rad($piMx))
            - tan($this->mf->rad($dMx)) * cos($this->mf->rad($piMx)))) + 180, 360.0);

        // ==========================
        // Magnitudo gerhana
        // ==========================

        $rho = SafeMath::safeDiv($msMx, $m1Mx);

        $ddd = $msMx - $rho;

        $mag1 = SafeMath::safeDiv($l1pMx - $l2pMx, $l1pMx + $l2pMx);

        $mag2 = SafeMath::safeDiv($l1Mx - $ddd, $l1Mx + $l2Mx);

        $mag = (($msMx < 0.9972) ? $mag1 : $mag2);

        if ($mag <= 0) {
            return new SolarEclipseGlobalResult(
                ada: false,
                besselian: $bessel,
                jenis: $jse,
            );
        }
        // ==========================
        // Lebar gerhana
        // ==========================

        $kk = SafeMath::sqrt($bBig * $bBig + (SafeMath::safeDiv(($xMx * $cc + $yMx * $aa), $ns1) ** 2.0));

        $wd = $this->mf->abs(SafeMath::safeDiv(12756 * $l2pMx, $kk));

        // ==========================
        // Obskurasi (belum)
        // ==========================

        $jdSolarEclipseMxTD = $this->mf->floor($jde2 - 0.5) + 0.5 + $mXTD / 24.0;

        $jdSolarEclipseMxUT = $this->mf->floor($jde2 - 0.5) + 0.5 + $mXUT / 24.0;

        //Data MATAHARI DAN BULAN SAAT PUNCAK GERHANA
        //(ra: raS / 15, dec: dcS, sd: sdS, hp: hpS),

        $raS = $this->sn->sunGeocentricRightAscension($jdSolarEclipseMxTD, 0);
        $dcS = $this->sn->sunGeocentricDeclination($jdSolarEclipseMxTD, 0);
        $sdS = $this->sn->sunGeocentricSemidiameter($jdSolarEclipseMxTD, 0);
        $hpS = $this->sn->sunEquatorialHorizontalParallax($jdSolarEclipseMxTD, 0);

        $raM = $this->mo->moonGeocentricRightAscension($jdSolarEclipseMxTD, 0);
        $dcM = $this->mo->moonGeocentricDeclination($jdSolarEclipseMxTD, 0);
        $sdM = $this->mo->moonGeocentricSemidiameter($jdSolarEclipseMxTD, 0);
        $hpM = $this->mo->moonEquatorialHorizontalParallax($jdSolarEclipseMxTD, 0);

        $central = $msMx < 0.9972;

        // hitung semua P
        $jdSolarEclipseP1TD = null;
        $jdSolarEclipseP2TD = null;
        $jdSolarEclipseP3TD = null;
        $jdSolarEclipseP4TD = null;

        $jdSolarEclipseP1UT = null;
        $jdSolarEclipseP2UT = null;
        $jdSolarEclipseP3UT = null;
        $jdSolarEclipseP4UT = null;

        $ldP1 = null;
        $ldP2 = null;
        $ldP3 = null;
        $ldP4 = null;
        $piP1 = null;
        $piP2 = null;
        $piP3 = null;
        $piP4 = null;
        $altP1 = null;
        $altP2 = null;
        $altP3 = null;
        $altP4 = null;
        $azmP1 = null;
        $azmP2 = null;
        $azmP3 = null;
        $azmP4 = null;

        // hitung semua U
        $jdSolarEclipseU1TD = null;
        $jdSolarEclipseU2TD = null;
        $jdSolarEclipseU3TD = null;
        $jdSolarEclipseU4TD = null;

        $jdSolarEclipseU1UT = null;
        $jdSolarEclipseU2UT = null;
        $jdSolarEclipseU3UT = null;
        $jdSolarEclipseU4UT = null;

        $altU1 = null;
        $altU2 = null;
        $altU3 = null;
        $altU4 = null;
        $azmU1 = null;
        $azmU2 = null;
        $azmU3 = null;
        $azmU4 = null;

        $piU1 = null;
        $piU2 = null;
        $piU3 = null;
        $piU4 = null;
        $ldU1 = null;
        $ldU2 = null;
        $ldU3 = null;
        $ldU4 = null;

        // hitung semua C
        $jdSolarEclipseC1TD = null;
        $jdSolarEclipseC2TD = null;
        $jdSolarEclipseC1UT = null;
        $jdSolarEclipseC2UT = null;

        $altC1 = null;
        $altC2 = null;
        $azmC1 = null;
        $azmC2 = null;

        $piC1 = null;
        $piC2 = null;
        $ldC1 = null;
        $ldC2 = null;

        if ($central) {
            //KONTAK P1 & P4
            //Penumbral First External Contact (P1)

            $xP1 = 0.0;
            $yP1 = 0.0;
            $dP1 = 0.0;
            $muP1 = 0.0;
            $xpP1 = 0.0;
            $ypP1 = 0.0;
            $l1P1 = 0.0;
            $omP1 = 0.0;
            $msP1 = 0.0;
            $y1P1 = 0.0;
            $m1P1 = 0.0;
            $roP1 = 0.0;
            $n2P1 = 0.0;
            $nsP1 = 0.0;
            $psP1 = 0.0;

            $tuP1 = 0.0;
            $tP1 = 0.0;

            $tP1 += $tuP1;

            for ($i = 1; $i <= 5; $i++) {
                $xP1 = $x[0] + $x[1] * $tP1 + $x[2] * $tP1 * $tP1 + $x[3] * $tP1 * $tP1 * $tP1 + $x[4] * $tP1 * $tP1
                    * $tP1 * $tP1;

                $yP1 = $y[0] + $y[1] * $tP1 + $y[2] * $tP1 * $tP1 + $y[3] * $tP1 * $tP1 * $tP1 + $y[4] * $tP1 * $tP1
                    * $tP1 * $tP1;

                $dP1 = $d[0] + $d[1] * $tP1 + $d[2] * $tP1 * $tP1 + $d[3] * $tP1 * $tP1 * $tP1 + $d[4] * $tP1 * $tP1
                    * $tP1 * $tP1;

                $muP1 = $mu[0] + $mu[1] * $tP1 + $mu[2] * $tP1 * $tP1 + $mu[3] * $tP1 * $tP1 * $tP1 + $mu[4] * $tP1
                    * $tP1 * $tP1 * $tP1;

                $xpP1 = $x[1] + 2 * $x[2] * $tP1 + 3 * $x[3] * $tP1 * $tP1 + 4 * $x[4] * $tP1 * $tP1 * $tP1;

                $ypP1 = $y[1] + 2 * $y[2] * $tP1 + 3 * $y[3] * $tP1 * $tP1 + 4 * $y[4] * $tP1 * $tP1 * $tP1;

                $l1P1 = $l1[0] + $l1[1] * $tP1 + $l1[2] * $tP1 * $tP1 + $l1[3] * $tP1 * $tP1 * $tP1 + $l1[4] * $tP1
                    * $tP1 * $tP1 * $tP1;

                $omP1 = SafeMath::safeDiv(1.0, SafeMath::sqrt(1 - $e2 * cos($this->mf->rad($dP1))
                    * cos($this->mf->rad($dP1))));

                $msP1 = SafeMath::sqrt($xP1 * $xP1 + $yP1 * $yP1);

                $y1P1 = $yP1 * $omP1;
                $m1P1 = SafeMath::sqrt($xP1 * $xP1 + $y1P1 * $y1P1);
                $roP1 = SafeMath::safeDiv($msP1, $m1P1);

                $n2P1 = $xpP1 * $xpP1 + $ypP1 * $ypP1;
                $nsP1 = SafeMath::sqrt($n2P1);

                $psP1 = SafeMath::asin(SafeMath::safeDiv(($xP1 * $ypP1 - $xpP1 * $yP1), ($nsP1 * ($l1P1 + $roP1))));

                $tuP1 = SafeMath::safeDiv(($l1P1 + $roP1), $nsP1) * -cos($psP1) - SafeMath::safeDiv(($xP1 * $xpP1
                    + $yP1 * $ypP1), ($nsP1
                    * $nsP1));

                $tP1 = $tP1 + $tuP1;
            }

            $p1TD = $this->mf->mod($t0 + $tP1, 24.0);
            $p1UT = $this->mf->mod($p1TD - $dt / 3600.0, 24.0);

            // Koordinat saat kontak P1
            $d1P1 = $this->mf->deg(atan(SafeMath::safeDiv(sin($this->mf->rad($dP1)), (cos($this->mf->rad($dP1))
                * $ba))));

            $rhP1 = SafeMath::sqrt(sin($this->mf->rad($dP1)) * sin($this->mf->rad($dP1)) + (cos($this->mf->rad($dP1))
                * $ba)
                * (cos($this->mf->rad($dP1)) * $ba));

            $yIP1 = SafeMath::safeDiv($yP1, $rhP1);
            $mIP1 = SafeMath::sqrt($xP1 * $xP1 + $yIP1 * $yIP1);

            $x1P1 = SafeMath::safeDiv($xP1, $mIP1);
            $y2P1 = SafeMath::safeDiv($yIP1, $mIP1);

            $pi1P1 = $this->mf->deg(SafeMath::asin($y2P1 * cos($this->mf->rad($d1P1))));

            $piP1 = $this->mf->deg(atan($ab * tan($this->mf->rad($pi1P1))));

            $x2P1 = -$y2P1 * sin($this->mf->rad($dP1));

            $haP1 = $this->mf->mod($this->mf->deg(atan2($x1P1, $x2P1)), 360.0);

            $caP1 = $haP1 - $muP1 + (0.004178 * $dt);

            $ldP1; // CATATAN: pernyataan tanpa efek, ada di Dart.

            if ($caP1 > 180) {
                $ldP1 = $caP1 - 360;
            } elseif ($caP1 < -180) {
                $ldP1 = $caP1 + 360;
            } else {
                $ldP1 = $caP1;
            }

            // Azimuth dan Altitude
            $altP1 = $this->mf->deg(SafeMath::asin(sin($this->mf->rad($piP1)) * sin($this->mf->rad($dP1))
                + cos($this->mf->rad($piP1))
                * cos($this->mf->rad($dP1)) * cos($this->mf->rad($haP1))));

            $azmP1 = $this->mf->mod($this->mf->deg(atan2(sin($this->mf->rad($haP1)), cos($this->mf->rad($haP1))
                * sin($this->mf->rad($piP1)) - tan($this->mf->rad($dP1)) * cos($this->mf->rad($piP1)))) + 180, 360.0);

            //Waktu Kontak P1

            $jdSolarEclipseP1TD = $this->mf->floor($jde2 - 0.5) + 0.5 + $p1TD / 24.0;
            $jdSolarEclipseP1UT = $this->mf->floor($jde2 - 0.5) + 0.5 + $p1UT / 24.0;

            // Penumbral Last External Contact (P4)

            $xP4 = 0.0;
            $yP4 = 0.0;
            $dP4 = 0.0;
            $muP4 = 0.0;
            $xpP4 = 0.0;
            $ypP4 = 0.0;
            $l1P4 = 0.0;
            $omP4 = 0.0;
            $msP4 = 0.0;
            $y1P4 = 0.0;
            $m1P4 = 0.0;
            $roP4 = 0.0;
            $n2P4 = 0.0;
            $nsP4 = 0.0;
            $psP4 = 0.0;

            $tuP4 = 0.0;
            $tP4 = 0.0;

            $tP4 += $tuP4;

            for ($i = 1; $i <= 5; $i++) {
                $xP4 = $x[0] + $x[1] * $tP4 + $x[2] * $tP4 * $tP4 + $x[3] * $tP4 * $tP4 * $tP4 + $x[4] * $tP4 * $tP4
                    * $tP4 * $tP4;

                $yP4 = $y[0] + $y[1] * $tP4 + $y[2] * $tP4 * $tP4 + $y[3] * $tP4 * $tP4 * $tP4 + $y[4] * $tP4 * $tP4
                    * $tP4 * $tP4;

                $dP4 = $d[0] + $d[1] * $tP4 + $d[2] * $tP4 * $tP4 + $d[3] * $tP4 * $tP4 * $tP4 + $d[4] * $tP4 * $tP4
                    * $tP4 * $tP4;

                $muP4 = $mu[0] + $mu[1] * $tP4 + $mu[2] * $tP4 * $tP4 + $mu[3] * $tP4 * $tP4 * $tP4 + $mu[4] * $tP4
                    * $tP4 * $tP4 * $tP4;

                $xpP4 = $x[1] + 2 * $x[2] * $tP4 + 3 * $x[3] * $tP4 * $tP4 + 4 * $x[4] * $tP4 * $tP4 * $tP4;

                $ypP4 = $y[1] + 2 * $y[2] * $tP4 + 3 * $y[3] * $tP4 * $tP4 + 4 * $y[4] * $tP4 * $tP4 * $tP4;

                $l1P4 = $l1[0] + $l1[1] * $tP4 + $l1[2] * $tP4 * $tP4 + $l1[3] * $tP4 * $tP4 * $tP4 + $l1[4] * $tP4
                    * $tP4 * $tP4 * $tP4;

                $omP4 = SafeMath::safeDiv(1.0, SafeMath::sqrt(1.0 - $e2 * cos($this->mf->rad($dP4))
                    * cos($this->mf->rad($dP4))));

                $msP4 = SafeMath::sqrt($xP4 * $xP4 + $yP4 * $yP4);

                $y1P4 = $yP4 * $omP4;

                $m1P4 = SafeMath::sqrt($xP4 * $xP4 + $y1P4 * $y1P4);

                $roP4 = SafeMath::safeDiv($msP4, $m1P4);

                $n2P4 = $xpP4 * $xpP4 + $ypP4 * $ypP4;

                $nsP4 = SafeMath::sqrt($n2P4);

                $psP4 = SafeMath::asin(SafeMath::safeDiv(($xP4 * $ypP4 - $xpP4 * $yP4), ($nsP4 * ($l1P4 + $roP4))));

                $tuP4 = SafeMath::safeDiv(($l1P4 + $roP4), $nsP4) * cos($psP4) - SafeMath::safeDiv(($xP4 * $xpP4 + $yP4
                    * $ypP4), ($nsP4
                    * $nsP4));

                $tP4 = $tP4 + $tuP4;
            }

            $p4TD = $this->mf->mod($t0 + $tP4, 24.0);
            $p4UT = $this->mf->mod($p4TD - $dt / 3600.0, 24.0);

            // Koordinat saat kontak P4

            $d1P4 = $this->mf->deg(atan(SafeMath::safeDiv(sin($this->mf->rad($dP4)), (cos($this->mf->rad($dP4))
                * $ba))));

            $rhP4 = SafeMath::sqrt(sin($this->mf->rad($dP4)) * sin($this->mf->rad($dP4)) + (cos($this->mf->rad($dP4))
                * $ba)
                * (cos($this->mf->rad($dP4)) * $ba));

            $yIP4 = SafeMath::safeDiv($yP4, $rhP4);

            $mIP4 = SafeMath::sqrt($xP4 * $xP4 + $yIP4 * $yIP4);

            $x1P4 = SafeMath::safeDiv($xP4, $mIP4);
            $y2P4 = SafeMath::safeDiv($yIP4, $mIP4);

            $pi1P4 = $this->mf->deg(SafeMath::asin($y2P4 * cos($this->mf->rad($d1P4))));

            $piP4 = $this->mf->deg(atan($ab * tan($this->mf->rad($pi1P4))));

            $x2P4 = -$y2P4 * sin($this->mf->rad($dP4));

            $haP4 = $this->mf->mod($this->mf->deg(atan2($x1P4, $x2P4)), 360.0);

            $caP4 = $haP4 - $muP4 + (0.004178 * $dt);

            $ldP4;

            if ($caP4 > 180.0) {
                $ldP4 = $caP4 - 360.0;
            } elseif ($caP4 < -180.0) {
                $ldP4 = $caP4 + 360.0;
            } else {
                $ldP4 = $caP4;
            }

            // Azimuth dan Altitude saat kontak P4

            $altP4 = $this->mf->deg(SafeMath::asin(sin($this->mf->rad($piP4)) * sin($this->mf->rad($dP4))
                + cos($this->mf->rad($piP4))
                * cos($this->mf->rad($dP4)) * cos($this->mf->rad($haP4))));

            $azmP4 = $this->mf->mod($this->mf->deg(atan2(sin($this->mf->rad($haP4)), cos($this->mf->rad($haP4))
                * sin($this->mf->rad($piP4)) - tan($this->mf->rad($dP4)) * cos($this->mf->rad($piP4)))) + 180.0, 360.0);

            //Waktu Kontak P4

            $jdSolarEclipseP4TD = $this->mf->floor($jde2 - 0.5) + 0.5 + $p4TD / 24.0;
            $jdSolarEclipseP4UT = $this->mf->floor($jde2 - 0.5) + 0.5 + $p4UT / 24.0;

            //KONTAK P2 & P3
            // ===============================
            // Penumbral First Internal Contact (P2)
            // ===============================

            $xP2 = 0.0;
            $yP2 = 0.0;
            $dP2 = 0.0;
            $muP2 = 0.0;
            $xpP2 = 0.0;
            $ypP2 = 0.0;
            $l1P2 = 0.0;
            $omP2 = 0.0;
            $msP2 = 0.0;
            $y1P2 = 0.0;
            $m1P2 = 0.0;
            $roP2 = 0.0;
            $n2P2 = 0.0;
            $nsP2 = 0.0;
            $psP2 = 0.0;

            $tuP2 = 0.0;
            $tP2 = 0.0;

            $tP2 += $tuP2;

            for ($i = 1; $i <= 5; $i++) {
                $xP2 = $x[0] + $x[1] * $tP2 + $x[2] * $tP2 * $tP2 + $x[3] * $tP2 * $tP2 * $tP2 + $x[4] * $tP2 * $tP2
                    * $tP2 * $tP2;

                $yP2 = $y[0] + $y[1] * $tP2 + $y[2] * $tP2 * $tP2 + $y[3] * $tP2 * $tP2 * $tP2 + $y[4] * $tP2 * $tP2
                    * $tP2 * $tP2;

                $dP2 = $d[0] + $d[1] * $tP2 + $d[2] * $tP2 * $tP2 + $d[3] * $tP2 * $tP2 * $tP2 + $d[4] * $tP2 * $tP2
                    * $tP2 * $tP2;

                $muP2 = $mu[0] + $mu[1] * $tP2 + $mu[2] * $tP2 * $tP2 + $mu[3] * $tP2 * $tP2 * $tP2 + $mu[4] * $tP2
                    * $tP2 * $tP2 * $tP2;

                $xpP2 = $x[1] + 2 * $x[2] * $tP2 + 3 * $x[3] * $tP2 * $tP2 + 4 * $x[4] * $tP2 * $tP2 * $tP2;

                $ypP2 = $y[1] + 2 * $y[2] * $tP2 + 3 * $y[3] * $tP2 * $tP2 + 4 * $y[4] * $tP2 * $tP2 * $tP2;

                $l1P2 = $l1[0] + $l1[1] * $tP2 + $l1[2] * $tP2 * $tP2 + $l1[3] * $tP2 * $tP2 * $tP2 + $l1[4] * $tP2
                    * $tP2 * $tP2 * $tP2;

                $omP2 = SafeMath::safeDiv(1.0, SafeMath::sqrt(1.0 - $e2 * cos($this->mf->rad($dP2))
                    * cos($this->mf->rad($dP2))));

                $msP2 = SafeMath::sqrt($xP2 * $xP2 + $yP2 * $yP2);

                $y1P2 = $yP2 * $omP2;

                $m1P2 = SafeMath::sqrt($xP2 * $xP2 + $y1P2 * $y1P2);

                $roP2 = SafeMath::safeDiv($msP2, $m1P2);

                $n2P2 = $xpP2 * $xpP2 + $ypP2 * $ypP2;

                $nsP2 = SafeMath::sqrt($n2P2);

                $psP2 = SafeMath::asin(SafeMath::safeDiv(($xP2 * $ypP2 - $xpP2 * $yP2), ($nsP2 * ($l1P2 - $roP2))));

                $tuP2 = (SafeMath::safeDiv(($roP2 - $l1P2), $nsP2)) * -cos($psP2) - SafeMath::safeDiv(($xP2 * $xpP2
                    + $yP2 * $ypP2), ($nsP2
                    * $nsP2));

                $tP2 = $tP2 + $tuP2;
            }

            $p2TD = $this->mf->mod($t0 + $tP2, 24.0);

            $p2UT = $this->mf->mod($p2TD - $dt / 3600.0, 24.0);

            // Koordinat saat kontak P2

            $d1P2 = $this->mf->deg(atan(SafeMath::safeDiv(sin($this->mf->rad($dP2)), (cos($this->mf->rad($dP2))
                * $ba))));

            $rhP2 = SafeMath::sqrt(sin($this->mf->rad($dP2)) * sin($this->mf->rad($dP2)) + (cos($this->mf->rad($dP2))
                * $ba)
                * (cos($this->mf->rad($dP2)) * $ba));

            $yIP2 = SafeMath::safeDiv($yP2, $rhP2);

            $mIP2 = SafeMath::sqrt($xP2 * $xP2 + $yIP2 * $yIP2);

            $x1P2 = SafeMath::safeDiv($xP2, $mIP2);

            $y2P2 = SafeMath::safeDiv($yIP2, $mIP2);

            $pi1P2 = $this->mf->deg(SafeMath::asin($y2P2 * cos($this->mf->rad($d1P2))));

            $piP2 = $this->mf->deg(atan($ab * tan($this->mf->rad($pi1P2))));

            $x2P2 = -$y2P2 * sin($this->mf->rad($dP2));

            $haP2 = $this->mf->mod($this->mf->deg(atan2($x1P2, $x2P2)), 360.0);

            $caP2 = $haP2 - $muP2 + (0.004178 * $dt);

            if ($caP2 > 180.0) {
                $ldP2 = $caP2 - 360.0;
            } elseif ($caP2 < -180.0) {
                $ldP2 = $caP2 + 360.0;
            } else {
                $ldP2 = $caP2;
            }

            // Azimuth dan Altitude saat kontak P2

            $altP2 = $this->mf->deg(SafeMath::asin(sin($this->mf->rad($piP2)) * sin($this->mf->rad($dP2))
                + cos($this->mf->rad($piP2))
                * cos($this->mf->rad($dP2)) * cos($this->mf->rad($haP2))));

            $azmP2 = $this->mf->mod($this->mf->deg(atan2(sin($this->mf->rad($haP2)), cos($this->mf->rad($haP2))
                * sin($this->mf->rad($piP2)) - tan($this->mf->rad($dP2)) * cos($this->mf->rad($piP2)))) + 180.0, 360.0);

            //Waktu Kontak P2

            $jdSolarEclipseP2TD = $this->mf->floor($jde2 - 0.5) + 0.5 + $p2TD / 24.0;

            $jdSolarEclipseP2UT = $this->mf->floor($jde2 - 0.5) + 0.5 + $p2UT / 24.0;

            // ===============================
            // Penumbral Last Internal Contact (P3)
            // ===============================

            $xP3 = 0.0;
            $yP3 = 0.0;
            $dP3 = 0.0;
            $muP3 = 0.0;
            $xpP3 = 0.0;
            $ypP3 = 0.0;
            $l1P3 = 0.0;
            $omP3 = 0.0;
            $msP3 = 0.0;
            $y1P3 = 0.0;
            $m1P3 = 0.0;
            $roP3 = 0.0;
            $n2P3 = 0.0;
            $nsP3 = 0.0;
            $psP3 = 0.0;

            $tuP3 = 0.0;
            $tP3 = 0.0;

            $tP3 += $tuP3;

            for ($i = 1; $i <= 5; $i++) {
                $xP3 = $x[0] + $x[1] * $tP3 + $x[2] * $tP3 * $tP3 + $x[3] * $tP3 * $tP3 * $tP3 + $x[4] * $tP3 * $tP3
                    * $tP3 * $tP3;

                $yP3 = $y[0] + $y[1] * $tP3 + $y[2] * $tP3 * $tP3 + $y[3] * $tP3 * $tP3 * $tP3 + $y[4] * $tP3 * $tP3
                    * $tP3 * $tP3;

                $dP3 = $d[0] + $d[1] * $tP3 + $d[2] * $tP3 * $tP3 + $d[3] * $tP3 * $tP3 * $tP3 + $d[4] * $tP3 * $tP3
                    * $tP3 * $tP3;

                $muP3 = $mu[0] + $mu[1] * $tP3 + $mu[2] * $tP3 * $tP3 + $mu[3] * $tP3 * $tP3 * $tP3 + $mu[4] * $tP3
                    * $tP3 * $tP3 * $tP3;

                $xpP3 = $x[1] + 2 * $x[2] * $tP3 + 3 * $x[3] * $tP3 * $tP3 + 4 * $x[4] * $tP3 * $tP3 * $tP3;

                $ypP3 = $y[1] + 2 * $y[2] * $tP3 + 3 * $y[3] * $tP3 * $tP3 + 4 * $y[4] * $tP3 * $tP3 * $tP3;

                $l1P3 = $l1[0] + $l1[1] * $tP3 + $l1[2] * $tP3 * $tP3 + $l1[3] * $tP3 * $tP3 * $tP3 + $l1[4] * $tP3
                    * $tP3 * $tP3 * $tP3;

                $omP3 = SafeMath::safeDiv(1.0, SafeMath::sqrt(1 - $e2 * cos($this->mf->rad($dP3))
                    * cos($this->mf->rad($dP3))));

                $msP3 = SafeMath::sqrt($xP3 * $xP3 + $yP3 * $yP3);

                $y1P3 = $yP3 * $omP3;
                $m1P3 = SafeMath::sqrt($xP3 * $xP3 + $y1P3 * $y1P3);

                $roP3 = SafeMath::safeDiv($msP3, $m1P3);

                $n2P3 = $xpP3 * $xpP3 + $ypP3 * $ypP3;
                $nsP3 = SafeMath::sqrt($n2P3);

                $psP3 = SafeMath::asin(SafeMath::safeDiv(($xP3 * $ypP3 - $xpP3 * $yP3), ($nsP3 * ($l1P3 - $roP3))));

                $tuP3 = SafeMath::safeDiv(($roP3 - $l1P3), $nsP3) * cos($psP3) - SafeMath::safeDiv(($xP3 * $xpP3 + $yP3
                    * $ypP3), ($nsP3
                    * $nsP3));

                $tP3 = $tP3 + $tuP3;
            }

            // ===============================
            // Waktu P3
            // ===============================

            $p3TD = $this->mf->mod($t0 + $tP3, 24.0);
            $p3UT = $this->mf->mod($p3TD - $dt / 3600.0, 24.0);

            // ===============================
            // Koordinat saat kontak P3
            // ===============================

            $d1P3 = $this->mf->deg(atan(SafeMath::safeDiv(sin($this->mf->rad($dP3)), (cos($this->mf->rad($dP3))
                * $ba))));

            $rhP3 = SafeMath::sqrt(sin($this->mf->rad($dP3)) * sin($this->mf->rad($dP3)) + (cos($this->mf->rad($dP3))
                * $ba)
                * (cos($this->mf->rad($dP3)) * $ba));

            $yIP3 = SafeMath::safeDiv($yP3, $rhP3);

            $mIP3 = SafeMath::sqrt($xP3 * $xP3 + $yIP3 * $yIP3);

            $x1P3 = SafeMath::safeDiv($xP3, $mIP3);
            $y2P3 = SafeMath::safeDiv($yIP3, $mIP3);

            $pi1P3 = $this->mf->deg(SafeMath::asin($y2P3 * cos($this->mf->rad($d1P3))));

            $piP3 = $this->mf->deg(atan($ab * tan($this->mf->rad($pi1P3))));

            $x2P3 = -$y2P3 * sin($this->mf->rad($dP3));

            $haP3 = $this->mf->mod($this->mf->deg(atan2($x1P3, $x2P3)), 360.0);

            $caP3 = $haP3 - $muP3 + (0.004178 * $dt);

            if ($caP3 > 180) {
                $ldP3 = $caP3 - 360;
            } elseif ($caP3 < -180) {
                $ldP3 = $caP3 + 360;
            } else {
                $ldP3 = $caP3;
            }

            // ===============================
            // Azimuth & Altitude P3
            // ===============================

            $altP3 = $this->mf->deg(SafeMath::asin(sin($this->mf->rad($piP3)) * sin($this->mf->rad($dP3))
                + cos($this->mf->rad($piP3))
                * cos($this->mf->rad($dP3)) * cos($this->mf->rad($haP3))));

            $azmP3 = $this->mf->mod($this->mf->deg(atan2(sin($this->mf->rad($haP3)), cos($this->mf->rad($haP3))
                * sin($this->mf->rad($piP3)) - tan($this->mf->rad($dP3)) * cos($this->mf->rad($piP3)))) + 180, 360.0);

            //Waktu Kontak P3

            $jdSolarEclipseP3TD = $this->mf->floor($jde2 - 0.5) + 0.5 + $p3TD / 24.0;

            $jdSolarEclipseP3UT = $this->mf->floor($jde2 - 0.5) + 0.5 + $p3UT / 24.0;

            //KONTAK U1, U2, U3, U4

            // ===============================
            // U1
            // ===============================

            $xU1 = 0.0;
            $yU1 = 0.0;
            $dU1 = 0.0;
            $muU1 = 0.0;
            $xpU1 = 0.0;
            $ypU1 = 0.0;
            $l2U1 = 0.0;
            $omU1 = 0.0;
            $msU1 = 0.0;
            $y1U1 = 0.0;
            $m1U1 = 0.0;
            $roU1 = 0.0;
            $n2U1 = 0.0;
            $nsU1 = 0.0;
            $psU1 = 0.0;

            $tuU1 = 0.0;
            $tU1 = 0.0;

            $tU1 += $tuU1;

            for ($i = 1; $i <= 5; $i++) {
                $xU1 = $x[0] + $x[1] * $tU1 + $x[2] * $tU1 * $tU1 + $x[3] * $tU1 * $tU1 * $tU1 + $x[4] * $tU1 * $tU1
                    * $tU1 * $tU1;
                $yU1 = $y[0] + $y[1] * $tU1 + $y[2] * $tU1 * $tU1 + $y[3] * $tU1 * $tU1 * $tU1 + $y[4] * $tU1 * $tU1
                    * $tU1 * $tU1;
                $dU1 = $d[0] + $d[1] * $tU1 + $d[2] * $tU1 * $tU1 + $d[3] * $tU1 * $tU1 * $tU1 + $d[4] * $tU1 * $tU1
                    * $tU1 * $tU1;
                $muU1 = $mu[0] + $mu[1] * $tU1 + $mu[2] * $tU1 * $tU1 + $mu[3] * $tU1 * $tU1 * $tU1 + $mu[4] * $tU1
                    * $tU1 * $tU1 * $tU1;

                $xpU1 = $x[1] + 2 * $x[2] * $tU1 + 3 * $x[3] * $tU1 * $tU1 + 4 * $x[4] * $tU1 * $tU1 * $tU1;

                $ypU1 = $y[1] + 2 * $y[2] * $tU1 + 3 * $y[3] * $tU1 * $tU1 + 4 * $y[4] * $tU1 * $tU1 * $tU1;

                $l2U1 = $l2[0] + $l2[1] * $tU1 + $l2[2] * $tU1 * $tU1 + $l2[3] * $tU1 * $tU1 * $tU1 + $l2[4] * $tU1
                    * $tU1 * $tU1 * $tU1;

                $omU1 = SafeMath::safeDiv(1.0, SafeMath::sqrt(1 - $e2 * cos($this->mf->rad($dU1))
                    * cos($this->mf->rad($dU1))));
                $msU1 = SafeMath::sqrt($xU1 * $xU1 + $yU1 * $yU1);

                $y1U1 = $yU1 * $omU1;
                $m1U1 = SafeMath::sqrt($xU1 * $xU1 + $y1U1 * $y1U1);
                $roU1 = SafeMath::safeDiv($msU1, $m1U1);

                $n2U1 = $xpU1 * $xpU1 + $ypU1 * $ypU1;
                $nsU1 = SafeMath::sqrt($n2U1);

                if ($l2U1 < 0.0) {
                    $psU1 = SafeMath::asin(SafeMath::safeDiv(($xU1 * $ypU1 - $xpU1 * $yU1), ($nsU1 * ($l2U1 - $roU1))));
                    $tuU1 = SafeMath::safeDiv(($roU1 - $l2U1), $nsU1) * -cos($psU1) - SafeMath::safeDiv(
                        ($xU1 * $xpU1 + $yU1 * $ypU1),
                        ($nsU1 * $nsU1)
                    );
                } else {
                    $psU1 = SafeMath::asin(SafeMath::safeDiv(($xU1 * $ypU1 - $xpU1 * $yU1), ($nsU1 * ($l2U1 + $roU1))));
                    $tuU1 = SafeMath::safeDiv(($roU1 + $l2U1), $nsU1) * -cos($psU1) - SafeMath::safeDiv(
                        ($xU1 * $xpU1 + $yU1 * $ypU1),
                        ($nsU1 * $nsU1)
                    );
                }

                $tU1 = $tU1 + $tuU1;
            }

            // ===============================
            // Waktu U1
            // ===============================

            $u1TD = $this->mf->mod($t0 + $tU1, 24.0);
            $u1UT = $this->mf->mod($u1TD - $dt / 3600.0, 24.0);

            // ===============================
            // Koordinat saat kontak U1
            // ===============================

            $d1U1 = $this->mf->deg(atan(SafeMath::safeDiv(sin($this->mf->rad($dU1)), (cos($this->mf->rad($dU1))
                * $ba))));

            $rhU1 = SafeMath::sqrt(sin($this->mf->rad($dU1)) * sin($this->mf->rad($dU1)) + (cos($this->mf->rad($dU1))
                * $ba)
                * (cos($this->mf->rad($dU1)) * $ba));

            $yIU1 = SafeMath::safeDiv($yU1, $rhU1);
            $mIU1 = SafeMath::sqrt($xU1 * $xU1 + $yIU1 * $yIU1);

            $x1U1 = SafeMath::safeDiv($xU1, $mIU1);
            $y2U1 = SafeMath::safeDiv($yIU1, $mIU1);

            $pi1U1 = $this->mf->deg(SafeMath::asin($y2U1 * cos($this->mf->rad($d1U1))));

            $piU1 = $this->mf->deg(atan($ab * tan($this->mf->rad($pi1U1))));

            $x2U1 = -$y2U1 * sin($this->mf->rad($dU1));

            $haU1 = $this->mf->mod($this->mf->deg(atan2($x1U1, $x2U1)), 360.0);

            $caU1 = $haU1 - $muU1 + (0.004178 * $dt);

            if ($caU1 > 180) {
                $ldU1 = $caU1 - 360;
            } elseif ($caU1 < -180) {
                $ldU1 = $caU1 + 360;
            } else {
                $ldU1 = $caU1;
            }

            // ===============================
            // Azimuth & Altitude U1
            // ===============================

            $altU1 = $this->mf->deg(SafeMath::asin(sin($this->mf->rad($piU1)) * sin($this->mf->rad($dU1))
                + cos($this->mf->rad($piU1))
                * cos($this->mf->rad($dU1)) * cos($this->mf->rad($haU1))));

            $azmU1 = $this->mf->mod($this->mf->deg(atan2(sin($this->mf->rad($haU1)), cos($this->mf->rad($haU1))
                * sin($this->mf->rad($piU1)) - tan($this->mf->rad($dU1)) * cos($this->mf->rad($piU1)))) + 180, 360.0);

            //Waktu Kontak U1

            $jdSolarEclipseU1TD = $this->mf->floor($jde2 - 0.5) + 0.5 + $u1TD / 24.0;

            $jdSolarEclipseU1UT = $this->mf->floor($jde2 - 0.5) + 0.5 + $u1UT / 24.0;

            // ===============================
            // U2
            // ===============================

            $xU2 = 0.0;
            $yU2 = 0.0;
            $dU2 = 0.0;
            $muU2 = 0.0;
            $xpU2 = 0.0;
            $ypU2 = 0.0;
            $l2U2 = 0.0;
            $omU2 = 0.0;
            $msU2 = 0.0;
            $y1U2 = 0.0;
            $m1U2 = 0.0;
            $roU2 = 0.0;
            $n2U2 = 0.0;
            $nsU2 = 0.0;
            $psU2 = 0.0;

            $tuU2 = 0.0;
            $tU2 = 0.0;

            $tU2 += $tuU2;

            for ($i = 1; $i <= 5; $i++) {
                $xU2 = $x[0] + $x[1] * $tU2 + $x[2] * $tU2 * $tU2 + $x[3] * $tU2 * $tU2 * $tU2 + $x[4] * $tU2 * $tU2
                    * $tU2 * $tU2;

                $yU2 = $y[0] + $y[1] * $tU2 + $y[2] * $tU2 * $tU2 + $y[3] * $tU2 * $tU2 * $tU2 + $y[4] * $tU2 * $tU2
                    * $tU2 * $tU2;

                $dU2 = $d[0] + $d[1] * $tU2 + $d[2] * $tU2 * $tU2 + $d[3] * $tU2 * $tU2 * $tU2 + $d[4] * $tU2 * $tU2
                    * $tU2 * $tU2;

                $muU2 = $mu[0] + $mu[1] * $tU2 + $mu[2] * $tU2 * $tU2 + $mu[3] * $tU2 * $tU2 * $tU2 + $mu[4] * $tU2
                    * $tU2 * $tU2 * $tU2;

                $xpU2 = $x[1] + 2 * $x[2] * $tU2 + 3 * $x[3] * $tU2 * $tU2 + 4 * $x[4] * $tU2 * $tU2 * $tU2;

                $ypU2 = $y[1] + 2 * $y[2] * $tU2 + 3 * $y[3] * $tU2 * $tU2 + 4 * $y[4] * $tU2 * $tU2 * $tU2;

                $l2U2 = $l2[0] + $l2[1] * $tU2 + $l2[2] * $tU2 * $tU2 + $l2[3] * $tU2 * $tU2 * $tU2 + $l2[4] * $tU2
                    * $tU2 * $tU2 * $tU2;

                $omU2 = SafeMath::safeDiv(1.0, SafeMath::sqrt(1 - $e2 * cos($this->mf->rad($dU2))
                    * cos($this->mf->rad($dU2))));

                $msU2 = SafeMath::sqrt($xU2 * $xU2 + $yU2 * $yU2);

                $y1U2 = $yU2 * $omU2;
                $m1U2 = SafeMath::sqrt($xU2 * $xU2 + $y1U2 * $y1U2);
                $roU2 = SafeMath::safeDiv($msU2, $m1U2);

                $n2U2 = $xpU2 * $xpU2 + $ypU2 * $ypU2;
                $nsU2 = SafeMath::sqrt($n2U2);

                if ($l2U2 < 0.0) {
                    $psU2 = SafeMath::asin(SafeMath::safeDiv(($xU2 * $ypU2 - $xpU2 * $yU2), ($nsU2 * ($l2U2 + $roU2))));
                } else {
                    $psU2 = SafeMath::asin(SafeMath::safeDiv(($xU2 * $ypU2 - $xpU2 * $yU2), ($nsU2 * ($l2U2 - $roU2))));
                }

                if ($l2U2 < 0.0) {
                    $tuU2 = SafeMath::safeDiv(($roU2 + $l2U2), $nsU2) * -cos($psU2) - SafeMath::safeDiv(
                        ($xU2 * $xpU2 + $yU2 * $ypU2),
                        ($nsU2 * $nsU2)
                    );
                } else {
                    $tuU2 = SafeMath::safeDiv(($roU2 - $l2U2), $nsU2) * -cos($psU2) - SafeMath::safeDiv(
                        ($xU2 * $xpU2 + $yU2 * $ypU2),
                        ($nsU2 * $nsU2)
                    );
                }

                $tU2 = $tU2 + $tuU2;
            }

            $u2TD = $this->mf->mod($t0 + $tU2, 24.0);
            $u2UT = $this->mf->mod($u2TD - $dt / 3600.0, 24.0);

            // Koordinat saat kontak U2

            $d1U2 = $this->mf->deg(atan(SafeMath::safeDiv(sin($this->mf->rad($dU2)), (cos($this->mf->rad($dU2))
                * $ba))));

            $rhU2 = SafeMath::sqrt(sin($this->mf->rad($dU2)) * sin($this->mf->rad($dU2)) + (cos($this->mf->rad($dU2))
                * $ba)
                * (cos($this->mf->rad($dU2)) * $ba));

            $yIU2 = SafeMath::safeDiv($yU2, $rhU2);
            $mIU2 = SafeMath::sqrt($xU2 * $xU2 + $yIU2 * $yIU2);

            $x1U2 = SafeMath::safeDiv($xU2, $mIU2);
            $y2U2 = SafeMath::safeDiv($yIU2, $mIU2);

            $pi1U2 = $this->mf->deg(SafeMath::asin($y2U2 * cos($this->mf->rad($d1U2))));

            $piU2 = $this->mf->deg(atan($ab * tan($this->mf->rad($pi1U2))));

            $x2U2 = -$y2U2 * sin($this->mf->rad($dU2));

            $haU2 = $this->mf->mod($this->mf->deg(atan2($x1U2, $x2U2)), 360.0);

            $caU2 = $haU2 - $muU2 + (0.004178 * $dt);

            if ($caU2 > 180) {
                $ldU2 = $caU2 - 360;
            } elseif ($caU2 < -180) {
                $ldU2 = $caU2 + 360;
            } else {
                $ldU2 = $caU2;
            }

            // Azimuth dan Altitude saat kontak U2

            $altU2 = $this->mf->deg(SafeMath::asin(sin($this->mf->rad($piU2)) * sin($this->mf->rad($dU2))
                + cos($this->mf->rad($piU2))
                * cos($this->mf->rad($dU2)) * cos($this->mf->rad($haU2))));

            $azmU2 = $this->mf->mod($this->mf->deg(atan2(sin($this->mf->rad($haU2)), cos($this->mf->rad($haU2))
                * sin($this->mf->rad($piU2)) - tan($this->mf->rad($dU2)) * cos($this->mf->rad($piU2)))) + 180, 360.0);

            //Waktu Kontak U2

            $jdSolarEclipseU2TD = $this->mf->floor($jde2 - 0.5) + 0.5 + $u2TD / 24.0;

            $jdSolarEclipseU2UT = $this->mf->floor($jde2 - 0.5) + 0.5 + $u2UT / 24.0;

            // ===============================
            // U3
            // ===============================

            $xU3 = 0.0;
            $yU3 = 0.0;
            $dU3 = 0.0;
            $muU3 = 0.0;
            $xpU3 = 0.0;
            $ypU3 = 0.0;
            $l2U3 = 0.0;
            $omU3 = 0.0;
            $msU3 = 0.0;
            $y1U3 = 0.0;
            $m1U3 = 0.0;
            $roU3 = 0.0;
            $n2U3 = 0.0;
            $nsU3 = 0.0;
            $psU3 = 0.0;

            $tuU3 = 0.0;
            $tU3 = 0.0;

            $tU3 += $tuU3;

            for ($i = 1; $i <= 5; $i++) {
                $xU3 = $x[0] + $x[1] * $tU3 + $x[2] * $tU3 * $tU3 + $x[3] * $tU3 * $tU3 * $tU3 + $x[4] * $tU3 * $tU3
                    * $tU3 * $tU3;

                $yU3 = $y[0] + $y[1] * $tU3 + $y[2] * $tU3 * $tU3 + $y[3] * $tU3 * $tU3 * $tU3 + $y[4] * $tU3 * $tU3
                    * $tU3 * $tU3;

                $dU3 = $d[0] + $d[1] * $tU3 + $d[2] * $tU3 * $tU3 + $d[3] * $tU3 * $tU3 * $tU3 + $d[4] * $tU3 * $tU3
                    * $tU3 * $tU3;

                $muU3 = $mu[0] + $mu[1] * $tU3 + $mu[2] * $tU3 * $tU3 + $mu[3] * $tU3 * $tU3 * $tU3 + $mu[4] * $tU3
                    * $tU3 * $tU3 * $tU3;

                $xpU3 = $x[1] + 2 * $x[2] * $tU3 + 3 * $x[3] * $tU3 * $tU3 + 4 * $x[4] * $tU3 * $tU3 * $tU3;

                $ypU3 = $y[1] + 2 * $y[2] * $tU3 + 3 * $y[3] * $tU3 * $tU3 + 4 * $y[4] * $tU3 * $tU3 * $tU3;

                $l2U3 = $l2[0] + $l2[1] * $tU3 + $l2[2] * $tU3 * $tU3 + $l2[3] * $tU3 * $tU3 * $tU3 + $l2[4] * $tU3
                    * $tU3 * $tU3 * $tU3;

                $omU3 = SafeMath::safeDiv(1.0, SafeMath::sqrt(1 - $e2 * cos($this->mf->rad($dU3))
                    * cos($this->mf->rad($dU3))));

                $msU3 = SafeMath::sqrt($xU3 * $xU3 + $yU3 * $yU3);

                $y1U3 = $yU3 * $omU3;
                $m1U3 = SafeMath::sqrt($xU3 * $xU3 + $y1U3 * $y1U3);
                $roU3 = SafeMath::safeDiv($msU3, $m1U3);

                $n2U3 = $xpU3 * $xpU3 + $ypU3 * $ypU3;
                $nsU3 = SafeMath::sqrt($n2U3);

                if ($l2U3 < 0.0) {
                    $psU3 = SafeMath::asin(SafeMath::safeDiv(($xU3 * $ypU3 - $xpU3 * $yU3), ($nsU3 * ($l2U3 + $roU3))));
                } else {
                    $psU3 = SafeMath::asin(SafeMath::safeDiv(($xU3 * $ypU3 - $xpU3 * $yU3), ($nsU3 * ($l2U3 - $roU3))));
                }

                if ($l2U3 < 0.0) {
                    $tuU3 = SafeMath::safeDiv(($roU3 + $l2U3), $nsU3) * cos($psU3) - SafeMath::safeDiv(
                        ($xU3 * $xpU3 + $yU3 * $ypU3),
                        ($nsU3 * $nsU3)
                    );
                } else {
                    $tuU3 = SafeMath::safeDiv(($roU3 - $l2U3), $nsU3) * cos($psU3) - SafeMath::safeDiv(
                        ($xU3 * $xpU3 + $yU3 * $ypU3),
                        ($nsU3 * $nsU3)
                    );
                }

                $tU3 = $tU3 + $tuU3;
            }

            $u3TD = $this->mf->mod($t0 + $tU3, 24.0);
            $u3UT = $this->mf->mod($u3TD - $dt / 3600.0, 24.0);

            // Koordinat saat kontak U3

            $d1U3 = $this->mf->deg(atan(SafeMath::safeDiv(sin($this->mf->rad($dU3)), (cos($this->mf->rad($dU3))
                * $ba))));

            $rhU3 = SafeMath::sqrt(sin($this->mf->rad($dU3)) * sin($this->mf->rad($dU3)) + (cos($this->mf->rad($dU3))
                * $ba)
                * (cos($this->mf->rad($dU3)) * $ba));

            $yIU3 = SafeMath::safeDiv($yU3, $rhU3);
            $mIU3 = SafeMath::sqrt($xU3 * $xU3 + $yIU3 * $yIU3);

            $x1U3 = SafeMath::safeDiv($xU3, $mIU3);
            $y2U3 = SafeMath::safeDiv($yIU3, $mIU3);

            $pi1U3 = $this->mf->deg(SafeMath::asin($y2U3 * cos($this->mf->rad($d1U3))));

            $piU3 = $this->mf->deg(atan($ab * tan($this->mf->rad($pi1U3))));

            $x2U3 = -$y2U3 * sin($this->mf->rad($dU3));

            $haU3 = $this->mf->mod($this->mf->deg(atan2($x1U3, $x2U3)), 360.0);

            $caU3 = $haU3 - $muU3 + (0.004178 * $dt);

            if ($caU3 > 180) {
                $ldU3 = $caU3 - 360;
            } elseif ($caU3 < -180) {
                $ldU3 = $caU3 + 360;
            } else {
                $ldU3 = $caU3;
            }

            // Azimuth dan Altitude saat kontak U3

            $altU3 = $this->mf->deg(SafeMath::asin(sin($this->mf->rad($piU3)) * sin($this->mf->rad($dU3))
                + cos($this->mf->rad($piU3))
                * cos($this->mf->rad($dU3)) * cos($this->mf->rad($haU3))));

            $azmU3 = $this->mf->mod($this->mf->deg(atan2(sin($this->mf->rad($haU3)), cos($this->mf->rad($haU3))
                * sin($this->mf->rad($piU3)) - tan($this->mf->rad($dU3)) * cos($this->mf->rad($piU3)))) + 180, 360.0);

            //Waktu Kontak U3

            $jdSolarEclipseU3TD = $this->mf->floor($jde2 - 0.5) + 0.5 + $u3TD / 24.0;

            $jdSolarEclipseU3UT = $this->mf->floor($jde2 - 0.5) + 0.5 + $u3UT / 24.0;

            // ===============================
            // U4
            // ===============================

            $xU4 = 0.0;
            $yU4 = 0.0;
            $dU4 = 0.0;
            $muU4 = 0.0;
            $xpU4 = 0.0;
            $ypU4 = 0.0;
            $l2U4 = 0.0;
            $omU4 = 0.0;
            $msU4 = 0.0;
            $y1U4 = 0.0;
            $m1U4 = 0.0;
            $roU4 = 0.0;
            $n2U4 = 0.0;
            $nsU4 = 0.0;
            $psU4 = 0.0;

            $tuU4 = 0.0;
            $tU4 = 0.0;

            $tU4 += $tuU4;

            for ($i = 1; $i <= 5; $i++) {
                $xU4 = $x[0] + $x[1] * $tU4 + $x[2] * $tU4 * $tU4 + $x[3] * $tU4 * $tU4 * $tU4 + $x[4] * $tU4 * $tU4
                    * $tU4 * $tU4;

                $yU4 = $y[0] + $y[1] * $tU4 + $y[2] * $tU4 * $tU4 + $y[3] * $tU4 * $tU4 * $tU4 + $y[4] * $tU4 * $tU4
                    * $tU4 * $tU4;

                $dU4 = $d[0] + $d[1] * $tU4 + $d[2] * $tU4 * $tU4 + $d[3] * $tU4 * $tU4 * $tU4 + $d[4] * $tU4 * $tU4
                    * $tU4 * $tU4;

                $muU4 = $mu[0] + $mu[1] * $tU4 + $mu[2] * $tU4 * $tU4 + $mu[3] * $tU4 * $tU4 * $tU4 + $mu[4] * $tU4
                    * $tU4 * $tU4 * $tU4;

                $xpU4 = $x[1] + 2 * $x[2] * $tU4 + 3 * $x[3] * $tU4 * $tU4 + 4 * $x[4] * $tU4 * $tU4 * $tU4;

                $ypU4 = $y[1] + 2 * $y[2] * $tU4 + 3 * $y[3] * $tU4 * $tU4 + 4 * $y[4] * $tU4 * $tU4 * $tU4;

                $l2U4 = $l2[0] + $l2[1] * $tU4 + $l2[2] * $tU4 * $tU4 + $l2[3] * $tU4 * $tU4 * $tU4 + $l2[4] * $tU4
                    * $tU4 * $tU4 * $tU4;

                $omU4 = SafeMath::safeDiv(1.0, SafeMath::sqrt(1 - $e2 * cos($this->mf->rad($dU4))
                    * cos($this->mf->rad($dU4))));

                $msU4 = SafeMath::sqrt($xU4 * $xU4 + $yU4 * $yU4);

                $y1U4 = $yU4 * $omU4;
                $m1U4 = SafeMath::sqrt($xU4 * $xU4 + $y1U4 * $y1U4);
                $roU4 = SafeMath::safeDiv($msU4, $m1U4);

                $n2U4 = $xpU4 * $xpU4 + $ypU4 * $ypU4;
                $nsU4 = SafeMath::sqrt($n2U4);

                if ($l2U4 < 0.0) {
                    $psU4 = SafeMath::asin(SafeMath::safeDiv(($xU4 * $ypU4 - $xpU4 * $yU4), ($nsU4 * ($l2U4 - $roU4))));
                } else {
                    $psU4 = SafeMath::asin(SafeMath::safeDiv(($xU4 * $ypU4 - $xpU4 * $yU4), ($nsU4 * ($l2U4 + $roU4))));
                }

                if ($l2U4 < 0.0) {
                    $tuU4 = SafeMath::safeDiv(($roU4 - $l2U4), $nsU4) * cos($psU4) - SafeMath::safeDiv(
                        ($xU4 * $xpU4 + $yU4 * $ypU4),
                        ($nsU4 * $nsU4)
                    );
                } else {
                    $tuU4 = SafeMath::safeDiv(($roU4 + $l2U4), $nsU4) * cos($psU4) - SafeMath::safeDiv(
                        ($xU4 * $xpU4 + $yU4 * $ypU4),
                        ($nsU4 * $nsU4)
                    );
                }

                $tU4 = $tU4 + $tuU4;
            }

            $u4TD = $this->mf->mod($t0 + $tU4, 24.0);
            $u4UT = $this->mf->mod($u4TD - $dt / 3600.0, 24.0);

            // Koordinat saat kontak U4

            $d1U4 = $this->mf->deg(atan(SafeMath::safeDiv((sin($this->mf->rad($dU4))), (cos($this->mf->rad($dU4))
                * $ba))));

            $rhU4 = SafeMath::sqrt(sin($this->mf->rad($dU4)) * sin($this->mf->rad($dU4)) + (cos($this->mf->rad($dU4))
                * $ba)
                * (cos($this->mf->rad($dU4)) * $ba));

            $yIU4 = SafeMath::safeDiv($yU4, $rhU4);
            $mIU4 = SafeMath::sqrt($xU4 * $xU4 + $yIU4 * $yIU4);

            $x1U4 = SafeMath::safeDiv($xU4, $mIU4);
            $y2U4 = SafeMath::safeDiv($yIU4, $mIU4);

            $pi1U4 = $this->mf->deg(SafeMath::asin($y2U4 * cos($this->mf->rad($d1U4))));

            $piU4 = $this->mf->deg(atan($ab * tan($this->mf->rad($pi1U4))));

            $x2U4 = -$y2U4 * sin($this->mf->rad($dU4));

            $haU4 = $this->mf->mod($this->mf->deg(atan2($x1U4, $x2U4)), 360.0);

            $caU4 = $haU4 - $muU4 + (0.004178 * $dt);

            if ($caU4 > 180) {
                $ldU4 = $caU4 - 360;
            } elseif ($caU4 < -180) {
                $ldU4 = $caU4 + 360;
            } else {
                $ldU4 = $caU4;
            }

            // Azimuth dan Altitude saat kontak U4

            $altU4 = $this->mf->deg(SafeMath::asin(sin($this->mf->rad($piU4)) * sin($this->mf->rad($dU4))
                + cos($this->mf->rad($piU4))
                * cos($this->mf->rad($dU4)) * cos($this->mf->rad($haU4))));

            $azmU4 = $this->mf->mod($this->mf->deg(atan2(sin($this->mf->rad($haU4)), cos($this->mf->rad($haU4))
                * sin($this->mf->rad($piU4)) - tan($this->mf->rad($dU4)) * cos($this->mf->rad($piU4)))) + 180, 360.0);

            //Waktu Kontak U4

            $jdSolarEclipseU4TD = $this->mf->floor($jde2 - 0.5) + 0.5 + $u4TD / 24.0;

            $jdSolarEclipseU4UT = $this->mf->floor($jde2 - 0.5) + 0.5 + $u4UT / 24.0;

            // ===============================
            // C1
            // ===============================

            $xC1 = 0.0;
            $yC1 = 0.0;
            $dC1 = 0.0;
            $muC1 = 0.0;
            $xpC1 = 0.0;
            $ypC1 = 0.0;
            $omC1 = 0.0;
            $uC1 = 0.0;
            $vC1 = 0.0;
            $aC1 = 0.0;
            $bC1 = 0.0;
            $n2C1 = 0.0;
            $nsC1 = 0.0;
            $psC1 = 0.0;
            $tuC1 = 0.0;
            $tC1 = 0.0;

            $tC1 += $tuC1;

            for ($i = 1; $i <= 5; $i++) {
                $xC1 = $x[0] + $x[1] * $tC1 + $x[2] * $tC1 * $tC1 + $x[3] * $tC1 * $tC1 * $tC1 + $x[4] * $tC1 * $tC1
                    * $tC1 * $tC1;

                $yC1 = $y[0] + $y[1] * $tC1 + $y[2] * $tC1 * $tC1 + $y[3] * $tC1 * $tC1 * $tC1 + $y[4] * $tC1 * $tC1
                    * $tC1 * $tC1;

                $dC1 = $d[0] + $d[1] * $tC1 + $d[2] * $tC1 * $tC1 + $d[3] * $tC1 * $tC1 * $tC1 + $d[4] * $tC1 * $tC1
                    * $tC1 * $tC1;

                $muC1 = $mu[0] + $mu[1] * $tC1 + $mu[2] * $tC1 * $tC1 + $mu[3] * $tC1 * $tC1 * $tC1 + $mu[4] * $tC1
                    * $tC1 * $tC1 * $tC1;

                $xpC1 = $x[1] + 2 * $x[2] * $tC1 + 3 * $x[3] * $tC1 * $tC1 + 4 * $x[4] * $tC1 * $tC1 * $tC1;

                $ypC1 = $y[1] + 2 * $y[2] * $tC1 + 3 * $y[3] * $tC1 * $tC1 + 4 * $y[4] * $tC1 * $tC1 * $tC1;

                $omC1 = SafeMath::safeDiv(1.0, SafeMath::sqrt(1 - $e2 * cos($this->mf->rad($dC1))
                    * cos($this->mf->rad($dC1))));

                $uC1 = $xC1;
                $vC1 = $yC1 * $omC1;
                $aC1 = $xpC1;
                $bC1 = $ypC1 * $omC1;

                $n2C1 = $aC1 * $aC1 + $bC1 * $bC1;
                $nsC1 = SafeMath::sqrt($n2C1);

                $psC1 = SafeMath::safeDiv(($aC1 * $vC1 - $uC1 * $bC1), $nsC1);

                $tuC1 = -SafeMath::safeDiv($uC1 * $aC1 + $vC1 * $bC1, $n2C1) - SafeMath::safeDiv(SafeMath::sqrt(1
                    - $psC1 * $psC1), $nsC1);

                $tC1 = $tC1 + $tuC1;
            }

            $c1TD = $this->mf->mod($t0 + $tC1, 24.0);
            $c1UT = $this->mf->mod($c1TD - $dt / 3600.0, 24.0);

            // Koordinat saat kontak C1

            $d1C1 = $this->mf->deg(atan(SafeMath::safeDiv(sin($this->mf->rad($dC1)), (cos($this->mf->rad($dC1))
                * $ba))));

            $rhC1 = SafeMath::sqrt(sin($this->mf->rad($dC1)) * sin($this->mf->rad($dC1)) + (cos($this->mf->rad($dC1))
                * $ba)
                * (cos($this->mf->rad($dC1)) * $ba));

            $yIC1 = SafeMath::safeDiv($yC1, $rhC1);
            $mIC1 = SafeMath::sqrt($xC1 * $xC1 + $yIC1 * $yIC1);

            $x1C1 = SafeMath::safeDiv($xC1, $mIC1);
            $y2C1 = SafeMath::safeDiv($yIC1, $mIC1);

            $pi1C1 = $this->mf->deg(SafeMath::asin($y2C1 * cos($this->mf->rad($d1C1))));

            $piC1 = $this->mf->deg(atan($ab * tan($this->mf->rad($pi1C1))));

            $x2C1 = -$y2C1 * sin($this->mf->rad($dC1));

            $haC1 = $this->mf->mod($this->mf->deg(atan2($x1C1, $x2C1)), 360.0);

            $caC1 = $haC1 - $muC1 + (0.004178 * $dt);

            if ($caC1 > 180) {
                $ldC1 = $caC1 - 360;
            } elseif ($caC1 < -180) {
                $ldC1 = $caC1 + 360;
            } else {
                $ldC1 = $caC1;
            }

            // Azimuth dan Altitude saat kontak C1

            $altC1 = $this->mf->deg(SafeMath::asin(sin($this->mf->rad($piC1)) * sin($this->mf->rad($dC1))
                + cos($this->mf->rad($piC1))
                * cos($this->mf->rad($dC1)) * cos($this->mf->rad($haC1))));

            $azmC1 = $this->mf->mod($this->mf->deg(atan2(sin($this->mf->rad($haC1)), cos($this->mf->rad($haC1))
                * sin($this->mf->rad($piC1)) - tan($this->mf->rad($dC1)) * cos($this->mf->rad($piC1)))) + 180, 360.0);

            //Waktu Kontak C1

            $jdSolarEclipseC1TD = $this->mf->floor($jde2 - 0.5) + 0.5 + $c1TD / 24.0;

            $jdSolarEclipseC1UT = $this->mf->floor($jde2 - 0.5) + 0.5 + $c1UT / 24.0;

            // ===============================
            // C2
            // ===============================

            $xC2 = 0.0;
            $yC2 = 0.0;
            $dC2 = 0.0;
            $muC2 = 0.0;
            $xpC2 = 0.0;
            $ypC2 = 0.0;
            $omC2 = 0.0;
            $uC2 = 0.0;
            $vC2 = 0.0;
            $aC2 = 0.0;
            $bC2 = 0.0;
            $n2C2 = 0.0;
            $nsC2 = 0.0;
            $psC2 = 0.0;
            $tuC2 = 0.0;
            $tC2 = 0.0;

            $tC2 += $tuC2;

            for ($i = 1; $i <= 5; $i++) {
                $xC2 = $x[0] + $x[1] * $tC2 + $x[2] * $tC2 * $tC2 + $x[3] * $tC2 * $tC2 * $tC2 + $x[4] * $tC2 * $tC2
                    * $tC2 * $tC2;

                $yC2 = $y[0] + $y[1] * $tC2 + $y[2] * $tC2 * $tC2 + $y[3] * $tC2 * $tC2 * $tC2 + $y[4] * $tC2 * $tC2
                    * $tC2 * $tC2;

                $dC2 = $d[0] + $d[1] * $tC2 + $d[2] * $tC2 * $tC2 + $d[3] * $tC2 * $tC2 * $tC2 + $d[4] * $tC2 * $tC2
                    * $tC2 * $tC2;

                $muC2 = $mu[0] + $mu[1] * $tC2 + $mu[2] * $tC2 * $tC2 + $mu[3] * $tC2 * $tC2 * $tC2 + $mu[4] * $tC2
                    * $tC2 * $tC2 * $tC2;

                $xpC2 = $x[1] + 2 * $x[2] * $tC2 + 3 * $x[3] * $tC2 * $tC2 + 4 * $x[4] * $tC2 * $tC2 * $tC2;

                $ypC2 = $y[1] + 2 * $y[2] * $tC2 + 3 * $y[3] * $tC2 * $tC2 + 4 * $y[4] * $tC2 * $tC2 * $tC2;

                $omC2 = SafeMath::safeDiv(1.0, SafeMath::sqrt(1 - $e2 * cos($this->mf->rad($dC2))
                    * cos($this->mf->rad($dC2))));

                $uC2 = $xC2;
                $vC2 = $yC2 * $omC2;
                $aC2 = $xpC2;
                $bC2 = $ypC2 * $omC2;

                $n2C2 = $aC2 * $aC2 + $bC2 * $bC2;
                $nsC2 = SafeMath::sqrt($n2C2);

                $psC2 = SafeMath::safeDiv(($aC2 * $vC2 - $uC2 * $bC2), $nsC2);

                $tuC2 = SafeMath::safeDiv(-($uC2 * $aC2 + $vC2 * $bC2), $n2C2) + fdiv(SafeMath::sqrt(1 - $psC2
                    * $psC2), $nsC2);

                $tC2 = $tC2 + $tuC2;
            }

            $c2TD = $this->mf->mod($t0 + $tC2, 24.0);
            $c2UT = $this->mf->mod($c2TD - $dt / 3600.0, 24.0);

            // Koordinat saat kontak C2

            $d1C2 = $this->mf->deg(atan(SafeMath::safeDiv(sin($this->mf->rad($dC2)), (cos($this->mf->rad($dC2))
                * $ba))));

            $rhC2 = SafeMath::sqrt(sin($this->mf->rad($dC2)) * sin($this->mf->rad($dC2)) + (cos($this->mf->rad($dC2))
                * $ba)
                * (cos($this->mf->rad($dC2)) * $ba));

            $yIC2 = SafeMath::safeDiv($yC2, $rhC2);

            $mIC2 = SafeMath::sqrt($xC2 * $xC2 + $yIC2 * $yIC2);

            $x1C2 = SafeMath::safeDiv($xC2, $mIC2);
            $y2C2 = SafeMath::safeDiv($yIC2, $mIC2);

            $pi1C2 = $this->mf->deg(SafeMath::asin($y2C2 * cos($this->mf->rad($d1C2))));

            $piC2 = $this->mf->deg(atan($ab * tan($this->mf->rad($pi1C2))));

            $x2C2 = -$y2C2 * sin($this->mf->rad($dC2));

            $haC2 = $this->mf->mod($this->mf->deg(atan2($x1C2, $x2C2)), 360.0);

            $caC2 = $haC2 - $muC2 + (0.004178 * $dt);

            if ($caC2 > 180) {
                $ldC2 = $caC2 - 360;
            } elseif ($caC2 < -180) {
                $ldC2 = $caC2 + 360;
            } else {
                $ldC2 = $caC2;
            }

            // Azimuth dan Altitude saat kontak C2

            $altC2 = $this->mf->deg(SafeMath::asin(sin($this->mf->rad($piC2)) * sin($this->mf->rad($dC2))
                + cos($this->mf->rad($piC2))
                * cos($this->mf->rad($dC2)) * cos($this->mf->rad($haC2))));

            $azmC2 = $this->mf->mod($this->mf->deg(atan2(sin($this->mf->rad($haC2)), cos($this->mf->rad($haC2))
                * sin($this->mf->rad($piC2)) - tan($this->mf->rad($dC2)) * cos($this->mf->rad($piC2)))) + 180, 360.0);

            //Waktu Kontak C2

            $jdSolarEclipseC2TD = $this->mf->floor($jde2 - 0.5) + 0.5 + $c2TD / 24.0;

            $jdSolarEclipseC2UT = $this->mf->floor($jde2 - 0.5) + 0.5 + $c2UT / 24.0;
        } else {
            // hanya P1 dan P4

            //KONTAK P1 & P4
            //Penumbral First External Contact (P1)

            $xP1 = 0.0;
            $yP1 = 0.0;
            $dP1 = 0.0;
            $muP1 = 0.0;
            $xpP1 = 0.0;
            $ypP1 = 0.0;
            $l1P1 = 0.0;
            $omP1 = 0.0;
            $msP1 = 0.0;
            $y1P1 = 0.0;
            $m1P1 = 0.0;
            $roP1 = 0.0;
            $n2P1 = 0.0;
            $nsP1 = 0.0;
            $psP1 = 0.0;

            $tuP1 = 0.0;
            $tP1 = 0.0;

            $tP1 += $tuP1;

            for ($i = 1; $i <= 5; $i++) {
                $xP1 = $x[0] + $x[1] * $tP1 + $x[2] * $tP1 * $tP1 + $x[3] * $tP1 * $tP1 * $tP1 + $x[4] * $tP1 * $tP1
                    * $tP1 * $tP1;

                $yP1 = $y[0] + $y[1] * $tP1 + $y[2] * $tP1 * $tP1 + $y[3] * $tP1 * $tP1 * $tP1 + $y[4] * $tP1 * $tP1
                    * $tP1 * $tP1;

                $dP1 = $d[0] + $d[1] * $tP1 + $d[2] * $tP1 * $tP1 + $d[3] * $tP1 * $tP1 * $tP1 + $d[4] * $tP1 * $tP1
                    * $tP1 * $tP1;

                $muP1 = $mu[0] + $mu[1] * $tP1 + $mu[2] * $tP1 * $tP1 + $mu[3] * $tP1 * $tP1 * $tP1 + $mu[4] * $tP1
                    * $tP1 * $tP1 * $tP1;

                $xpP1 = $x[1] + 2 * $x[2] * $tP1 + 3 * $x[3] * $tP1 * $tP1 + 4 * $x[4] * $tP1 * $tP1 * $tP1;

                $ypP1 = $y[1] + 2 * $y[2] * $tP1 + 3 * $y[3] * $tP1 * $tP1 + 4 * $y[4] * $tP1 * $tP1 * $tP1;

                $l1P1 = $l1[0] + $l1[1] * $tP1 + $l1[2] * $tP1 * $tP1 + $l1[3] * $tP1 * $tP1 * $tP1 + $l1[4] * $tP1
                    * $tP1 * $tP1 * $tP1;

                $omP1 = SafeMath::safeDiv(1.0, SafeMath::sqrt(1 - $e2 * cos($this->mf->rad($dP1))
                    * cos($this->mf->rad($dP1))));

                $msP1 = SafeMath::sqrt($xP1 * $xP1 + $yP1 * $yP1);

                $y1P1 = $yP1 * $omP1;
                $m1P1 = SafeMath::sqrt($xP1 * $xP1 + $y1P1 * $y1P1);
                $roP1 = SafeMath::safeDiv($msP1, $m1P1);

                $n2P1 = $xpP1 * $xpP1 + $ypP1 * $ypP1;
                $nsP1 = SafeMath::sqrt($n2P1);

                $psP1 = SafeMath::asin(SafeMath::safeDiv(($xP1 * $ypP1 - $xpP1 * $yP1), ($nsP1 * ($l1P1 + $roP1))));

                $tuP1 = SafeMath::safeDiv(($l1P1 + $roP1), $nsP1) * -cos($psP1) - SafeMath::safeDiv(($xP1 * $xpP1
                    + $yP1 * $ypP1), ($nsP1
                    * $nsP1));

                $tP1 = $tP1 + $tuP1;
            }

            $p1TD = $this->mf->mod($t0 + $tP1, 24.0);
            $p1UT = $this->mf->mod($p1TD - $dt / 3600.0, 24.0);

            // Koordinat saat kontak P1
            $d1P1 = $this->mf->deg(atan(SafeMath::safeDiv(sin($this->mf->rad($dP1)), (cos($this->mf->rad($dP1))
                * $ba))));

            $rhP1 = SafeMath::sqrt(sin($this->mf->rad($dP1)) * sin($this->mf->rad($dP1)) + (cos($this->mf->rad($dP1))
                * $ba)
                * (cos($this->mf->rad($dP1)) * $ba));

            $yIP1 = SafeMath::safeDiv($yP1, $rhP1);
            $mIP1 = SafeMath::sqrt($xP1 * $xP1 + $yIP1 * $yIP1);

            $x1P1 = SafeMath::safeDiv($xP1, $mIP1);
            $y2P1 = SafeMath::safeDiv($yIP1, $mIP1);

            $pi1P1 = $this->mf->deg(SafeMath::asin($y2P1 * cos($this->mf->rad($d1P1))));

            $piP1 = $this->mf->deg(atan($ab * tan($this->mf->rad($pi1P1))));

            $x2P1 = -$y2P1 * sin($this->mf->rad($dP1));

            $haP1 = $this->mf->mod($this->mf->deg(atan2($x1P1, $x2P1)), 360.0);

            $caP1 = $haP1 - $muP1 + (0.004178 * $dt);

            $ldP1; // CATATAN: pernyataan tanpa efek, ada di Dart.

            if ($caP1 > 180) {
                $ldP1 = $caP1 - 360;
            } elseif ($caP1 < -180) {
                $ldP1 = $caP1 + 360;
            } else {
                $ldP1 = $caP1;
            }

            // Azimuth dan Altitude
            $altP1 = $this->mf->deg(SafeMath::asin(sin($this->mf->rad($piP1)) * sin($this->mf->rad($dP1))
                + cos($this->mf->rad($piP1))
                * cos($this->mf->rad($dP1)) * cos($this->mf->rad($haP1))));

            $azmP1 = $this->mf->mod($this->mf->deg(atan2(sin($this->mf->rad($haP1)), cos($this->mf->rad($haP1))
                * sin($this->mf->rad($piP1)) - tan($this->mf->rad($dP1)) * cos($this->mf->rad($piP1)))) + 180, 360.0);

            //Waktu Kontak P1

            $jdSolarEclipseP1TD = $this->mf->floor($jde2 - 0.5) + 0.5 + $p1TD / 24.0;
            $jdSolarEclipseP1UT = $this->mf->floor($jde2 - 0.5) + 0.5 + $p1UT / 24.0;

            // Penumbral Last External Contact (P4)

            $xP4 = 0.0;
            $yP4 = 0.0;
            $dP4 = 0.0;
            $muP4 = 0.0;
            $xpP4 = 0.0;
            $ypP4 = 0.0;
            $l1P4 = 0.0;
            $omP4 = 0.0;
            $msP4 = 0.0;
            $y1P4 = 0.0;
            $m1P4 = 0.0;
            $roP4 = 0.0;
            $n2P4 = 0.0;
            $nsP4 = 0.0;
            $psP4 = 0.0;

            $tuP4 = 0.0;
            $tP4 = 0.0;

            $tP4 += $tuP4;

            for ($i = 1; $i <= 5; $i++) {
                $xP4 = $x[0] + $x[1] * $tP4 + $x[2] * $tP4 * $tP4 + $x[3] * $tP4 * $tP4 * $tP4 + $x[4] * $tP4 * $tP4
                    * $tP4 * $tP4;

                $yP4 = $y[0] + $y[1] * $tP4 + $y[2] * $tP4 * $tP4 + $y[3] * $tP4 * $tP4 * $tP4 + $y[4] * $tP4 * $tP4
                    * $tP4 * $tP4;

                $dP4 = $d[0] + $d[1] * $tP4 + $d[2] * $tP4 * $tP4 + $d[3] * $tP4 * $tP4 * $tP4 + $d[4] * $tP4 * $tP4
                    * $tP4 * $tP4;

                $muP4 = $mu[0] + $mu[1] * $tP4 + $mu[2] * $tP4 * $tP4 + $mu[3] * $tP4 * $tP4 * $tP4 + $mu[4] * $tP4
                    * $tP4 * $tP4 * $tP4;

                $xpP4 = $x[1] + 2 * $x[2] * $tP4 + 3 * $x[3] * $tP4 * $tP4 + 4 * $x[4] * $tP4 * $tP4 * $tP4;

                $ypP4 = $y[1] + 2 * $y[2] * $tP4 + 3 * $y[3] * $tP4 * $tP4 + 4 * $y[4] * $tP4 * $tP4 * $tP4;

                $l1P4 = $l1[0] + $l1[1] * $tP4 + $l1[2] * $tP4 * $tP4 + $l1[3] * $tP4 * $tP4 * $tP4 + $l1[4] * $tP4
                    * $tP4 * $tP4 * $tP4;

                $omP4 = SafeMath::safeDiv(1.0, SafeMath::sqrt(1.0 - $e2 * cos($this->mf->rad($dP4))
                    * cos($this->mf->rad($dP4))));

                $msP4 = SafeMath::sqrt($xP4 * $xP4 + $yP4 * $yP4);

                $y1P4 = $yP4 * $omP4;

                $m1P4 = SafeMath::sqrt($xP4 * $xP4 + $y1P4 * $y1P4);

                $roP4 = SafeMath::safeDiv($msP4, $m1P4);

                $n2P4 = $xpP4 * $xpP4 + $ypP4 * $ypP4;

                $nsP4 = SafeMath::sqrt($n2P4);

                $psP4 = SafeMath::asin(SafeMath::safeDiv(($xP4 * $ypP4 - $xpP4 * $yP4), ($nsP4 * ($l1P4 + $roP4))));

                $tuP4 = SafeMath::safeDiv(($l1P4 + $roP4), $nsP4) * cos($psP4) - SafeMath::safeDiv(($xP4 * $xpP4 + $yP4
                    * $ypP4), ($nsP4
                    * $nsP4));

                $tP4 = $tP4 + $tuP4;
            }

            $p4TD = $this->mf->mod($t0 + $tP4, 24.0);
            $p4UT = $this->mf->mod($p4TD - $dt / 3600.0, 24.0);

            // Koordinat saat kontak P4

            $d1P4 = $this->mf->deg(atan(SafeMath::safeDiv(sin($this->mf->rad($dP4)), (cos($this->mf->rad($dP4))
                * $ba))));

            $rhP4 = SafeMath::sqrt(sin($this->mf->rad($dP4)) * sin($this->mf->rad($dP4)) + (cos($this->mf->rad($dP4))
                * $ba)
                * (cos($this->mf->rad($dP4)) * $ba));

            $yIP4 = SafeMath::safeDiv($yP4, $rhP4);

            $mIP4 = SafeMath::sqrt($xP4 * $xP4 + $yIP4 * $yIP4);

            $x1P4 = SafeMath::safeDiv($xP4, $mIP4);
            $y2P4 = SafeMath::safeDiv($yIP4, $mIP4);

            $pi1P4 = $this->mf->deg(SafeMath::asin($y2P4 * cos($this->mf->rad($d1P4))));

            $piP4 = $this->mf->deg(atan($ab * tan($this->mf->rad($pi1P4))));

            $x2P4 = -$y2P4 * sin($this->mf->rad($dP4));

            $haP4 = $this->mf->mod($this->mf->deg(atan2($x1P4, $x2P4)), 360.0);

            $caP4 = $haP4 - $muP4 + (0.004178 * $dt);

            $ldP4;

            if ($caP4 > 180.0) {
                $ldP4 = $caP4 - 360.0;
            } elseif ($caP4 < -180.0) {
                $ldP4 = $caP4 + 360.0;
            } else {
                $ldP4 = $caP4;
            }

            // Azimuth dan Altitude saat kontak P4

            $altP4 = $this->mf->deg(SafeMath::asin(sin($this->mf->rad($piP4)) * sin($this->mf->rad($dP4))
                + cos($this->mf->rad($piP4))
                * cos($this->mf->rad($dP4)) * cos($this->mf->rad($haP4))));

            $azmP4 = $this->mf->mod($this->mf->deg(atan2(sin($this->mf->rad($haP4)), cos($this->mf->rad($haP4))
                * sin($this->mf->rad($piP4)) - tan($this->mf->rad($dP4)) * cos($this->mf->rad($piP4)))) + 180.0, 360.0);

            //Waktu Kontak P4

            $jdSolarEclipseP4TD = $this->mf->floor($jde2 - 0.5) + 0.5 + $p4TD / 24.0;
            $jdSolarEclipseP4UT = $this->mf->floor($jde2 - 0.5) + 0.5 + $p4UT / 24.0;
        }

        //Durasi keseluruhan Gerhana
        //final double dur2 = 0;

        //KESIMPULAN

        $isPartial = str_contains(strtolower($jse), 'sebagian');

        return new SolarEclipseGlobalResult(
            ada: true,
            keterangan: 'Ada gerhana',
            besselian: $bessel,
            // === WAKTU TD ===
            p1TD: $jdSolarEclipseP1TD,
            u1TD: $jdSolarEclipseU1TD,
            c1TD: $jdSolarEclipseC1TD,
            u2TD: $jdSolarEclipseU2TD,
            p2TD: $jdSolarEclipseP2TD,
            mxTD: $jdSolarEclipseMxTD,
            p3TD: $jdSolarEclipseP3TD,
            u3TD: $jdSolarEclipseU3TD,
            c2TD: $jdSolarEclipseC2TD,
            u4TD: $jdSolarEclipseU4TD,
            p4TD: $jdSolarEclipseP4TD,
            // === WAKTU UT ===
            p1UT: $jdSolarEclipseP1UT,
            u1UT: $jdSolarEclipseU1UT,
            c1UT: $jdSolarEclipseC1UT,
            u2UT: $jdSolarEclipseU2UT,
            p2UT: $jdSolarEclipseP2UT,
            mxUT: $jdSolarEclipseMxUT,
            p3UT: $jdSolarEclipseP3UT,
            u3UT: $jdSolarEclipseU3UT,
            c2UT: $jdSolarEclipseC2UT,
            u4UT: $jdSolarEclipseU4UT,
            p4UT: $jdSolarEclipseP4UT,
            // === LONGITUDE ===
            lonP1: $ldP1,
            lonU1: $ldU1,
            lonC1: $ldC1,
            lonU2: $ldU2,
            lonP2: $ldP2,
            lonMx: $ldMx,
            lonP3: $ldP3,
            lonU3: $ldU3,
            lonC2: $ldC2,
            lonU4: $ldU4,
            lonP4: $ldP4,
            // === LATITUDE ===
            latP1: $piP1,
            latU1: $piU1,
            latC1: $piC1,
            latU2: $piU2,
            latP2: $piP2,
            latMx: $piMx,
            latP3: $piP3,
            latU3: $piU3,
            latC2: $piC2,
            latU4: $piU4,
            latP4: $piP4,
            // === AZIMUTH ===
            azmP1: $azmP1,
            azmU1: $azmU1,
            azmC1: $azmC1,
            azmU2: $azmU2,
            azmP2: $azmP2,
            azmMx: $azmMx,
            azmP3: $azmP3,
            azmU3: $azmU3,
            azmC2: $azmC2,
            azmU4: $azmU4,
            azmP4: $azmP4,
            // === ALTITUDE ===
            altP1: $altP1,
            altU1: $altU1,
            altC1: $altC1,
            altU2: $altU2,
            altP2: $altP2,
            altMx: $altMx,
            altP3: $altP3,
            altU3: $altU3,
            altC2: $altC2,
            altU4: $altU4,
            altP4: $altP4,
            // === PARAMETER GERHANA ===
            magnitude: $mag,
            jenis: $jse,
            durasiTotalitas: ($isPartial ? null : $dur),
            lebar: ($isPartial ? null : $wd),
            // === EPHEMERIS (DIPISAH) ===
            sunEphemeris: new EclipseEphemerisBodyGlobal(
                ra: $raS / 15,
                dec: $dcS,
                sd: $sdS,
                hp: $hpS,
            ),
            moonEphemeris: new EclipseEphemerisBodyGlobal(
                ra: $raM / 15,
                dec: $dcM,
                sd: $sdM,
                hp: $hpM,
            ),
        );
    }


    /** Daftar gerhana Matahari global (hanya `ada == true`) untuk rentang tahun Hijriah. */
    /** @return list<SolarEclipseGlobalSummary> */
    public function solarEclipseGlobalRangeHijri(int $tahunAwalH, int $tahunAkhirH, TimeScale $timeScale): array
    {
        // CATATAN: parameter timeScale tidak dipakai di Dart (TD & UT selalu diisi).
        $hasil = [];

        for ($thn = $tahunAwalH; $thn <= $tahunAkhirH; $thn++) {
            for ($bln = 1; $bln <= 12; $bln++) {
                $e = $this->solarEclipseGlobal(
                    blnH: $bln,
                    thnH: $thn,
                );

                if ($e === null || $e->ada !== true) {
                    continue;
                }

                $hasil[] = new SolarEclipseGlobalSummary(
                    tahunHijri: $thn,
                    bulanHijri: $bln,
                    // === WAKTU TD (SELALU dari field TD) ===
                    p1TD: $e->p1TD,
                    u1TD: $e->u1TD,
                    c1TD: $e->c1TD,
                    u2TD: $e->u2TD,
                    p2TD: $e->p2TD,
                    mxTD: $e->mxTD,
                    p3TD: $e->p3TD,
                    u3TD: $e->u3TD,
                    c2TD: $e->c2TD,
                    u4TD: $e->u4TD,
                    p4TD: $e->p4TD,
                    // === WAKTU UT (SELALU dari field UT) ===
                    p1UT: $e->p1UT,
                    u1UT: $e->u1UT,
                    c1UT: $e->c1UT,
                    u2UT: $e->u2UT,
                    p2UT: $e->p2UT,
                    mxUT: $e->mxUT,
                    p3UT: $e->p3UT,
                    u3UT: $e->u3UT,
                    c2UT: $e->c2UT,
                    u4UT: $e->u4UT,
                    p4UT: $e->p4UT,
                    // === LONGITUDE & LATITUDE ===
                    lonP1: $e->lonP1,
                    lonU1: $e->lonU1,
                    lonC1: $e->lonC1,
                    lonU2: $e->lonU2,
                    lonP2: $e->lonP2,
                    lonMx: $e->lonMx,
                    lonP3: $e->lonP3,
                    lonU3: $e->lonU3,
                    lonC2: $e->lonC2,
                    lonU4: $e->lonU4,
                    lonP4: $e->lonP4,
                    latP1: $e->latP1,
                    latU1: $e->latU1,
                    latC1: $e->latC1,
                    latU2: $e->latU2,
                    latP2: $e->latP2,
                    latMx: $e->latMx,
                    latP3: $e->latP3,
                    latU3: $e->latU3,
                    latC2: $e->latC2,
                    latU4: $e->latU4,
                    latP4: $e->latP4,
                    // === AZIMUTH & ALTITUDE ===
                    azmP1: $e->azmP1,
                    azmU1: $e->azmU1,
                    azmC1: $e->azmC1,
                    azmU2: $e->azmU2,
                    azmP2: $e->azmP2,
                    azmMx: $e->azmMx,
                    azmP3: $e->azmP3,
                    azmU3: $e->azmU3,
                    azmC2: $e->azmC2,
                    azmU4: $e->azmU4,
                    azmP4: $e->azmP4,
                    altP1: $e->altP1,
                    altU1: $e->altU1,
                    altC1: $e->altC1,
                    altU2: $e->altU2,
                    altP2: $e->altP2,
                    altMx: $e->altMx,
                    altP3: $e->altP3,
                    altU3: $e->altU3,
                    altC2: $e->altC2,
                    altU4: $e->altU4,
                    altP4: $e->altP4,
                    // === PARAMETER & LAINNYA ===
                    jenis: $e->jenis ?? '',
                    magnitude: $e->magnitude,
                    durasiTotalitas: $e->durasiTotalitas,
                    lebar: $e->lebar,
                    besselian: $e->besselian,
                    sunEphemeris: $e->sunEphemeris,
                    moonEphemeris: $e->moonEphemeris,
                );
            }
        }

        return $hasil;
    }


    /** Daftar gerhana Matahari lokal (hanya `ada == true`) untuk rentang tahun Hijriah. */
    /** @return list<SolarEclipseLocalSummary> */
    public function solarEclipseLocalRangeHijri(
        int $tahunAwalH,
        int $tahunAkhirH,
        float $gLon,
        float $gLat,
        float $elev,
        float $pres,
        float $temp,
        float $tmZn,
        TimeScale $timeScale
    ): array {
        // CATATAN: parameter timeScale tidak dipakai di Dart (TD & UT selalu diisi).
        $hasil = [];

        for ($thn = $tahunAwalH; $thn <= $tahunAkhirH; $thn++) {
            for ($bln = 1; $bln <= 12; $bln++) {
                $e = $this->solarEclipseLocal(
                    blnH: $bln,
                    thnH: $thn,
                    gLon: $gLon,
                    gLat: $gLat,
                    elev: $elev,
                    pres: $pres,
                    temp: $temp,
                    tmZn: $tmZn,
                );

                if ($e === null || $e->ada !== true) {
                    continue;
                }

                // === WAKTU TD (langsung dari field baru) ===
                $u1TD = $e->u1TD;
                $u2TD = $e->u2TD;
                $mxTD = $e->mxTD;
                $u3TD = $e->u3TD;
                $u4TD = $e->u4TD;

                // === WAKTU UT (langsung dari field baru) ===
                $u1UT = $e->u1UT;
                $u2UT = $e->u2UT;
                $mxUT = $e->mxUT;
                $u3UT = $e->u3UT;
                $u4UT = $e->u4UT;

                // === ALTITUDE & AZIMUTH ===
                $altU1 = $e->altU1;
                $altU2 = $e->altU2;
                $altMx = $e->altMx;
                $altU3 = $e->altU3;
                $altU4 = $e->altU4;

                $azmU1 = $e->azmU1;
                $azmU2 = $e->azmU2;
                $azmMx = $e->azmMx;
                $azmU3 = $e->azmU3;
                $azmU4 = $e->azmU4;

                // === EPHEMERIS (langsung dari field terpisah) ===
                $sunEphe = $e->sunEphemeris;
                $moonEphe = $e->moonEphemeris;

                // === PARAMETER ===
                $jenis = $e->jenis;
                $magnitude = $e->magnitude;
                $obscuration = $e->obscuration;
                $durasiTotal = $e->durasiTotalitas;
                $durasiGerhana = $e->durasiGerhana;
                $besselian = $e->besselian;

                // === TAMBAHKAN KE LIST HASIL ===
                $hasil[] = new SolarEclipseLocalSummary(
                    tahunHijri: $thn,
                    bulanHijri: $bln,
                    // Waktu TD
                    u1TD: $u1TD,
                    u2TD: $u2TD,
                    mxTD: $mxTD,
                    u3TD: $u3TD,
                    u4TD: $u4TD,
                    // Waktu UT
                    u1UT: $u1UT,
                    u2UT: $u2UT,
                    mxUT: $mxUT,
                    u3UT: $u3UT,
                    u4UT: $u4UT,
                    // Altitude & Azimuth
                    altU1: $altU1,
                    altU2: $altU2,
                    altMx: $altMx,
                    altU3: $altU3,
                    altU4: $altU4,
                    azmU1: $azmU1,
                    azmU2: $azmU2,
                    azmMx: $azmMx,
                    azmU3: $azmU3,
                    azmU4: $azmU4,
                    // Parameter
                    magnitude: $magnitude,
                    obscuration: $obscuration,
                    durasiTotalitas: $durasiTotal,
                    durasiGerhana: $durasiGerhana,
                    // Ephemeris & Besselian
                    sunEphemeris: $sunEphe,
                    moonEphemeris: $moonEphe,
                    besselian: $besselian,
                    jenis: $jenis,
                );
            }
        }

        return $hasil;
    }

    /** JS `Math.max(a, b)`: NaN bila salah satu operand NaN (beda dengan `max()` PHP). */
    private static function jsMax(float $a, float $b): float
    {
        if (is_nan($a) || is_nan($b)) {
            return NAN;
        }
        return $a > $b ? $a : $b;
    }
}
