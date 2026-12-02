<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Core\Astronomy;

use PersisLabs\PersisTimes\Core\Math\MathFunction;

/**
 * Port `MoonFunction` (persis_times/lib/src/core/astronomy/moon_function.dart). Posisi Bulan ELPMPP02, fase, ijtimak,
 * terbit/transit/terbenam.
 */
class MoonFunction
{
    public readonly MoonLongitude $ml;
    public readonly MoonLatitude $mb;
    public readonly MoonDistance $md;
    public readonly MathFunction $mf;
    public readonly NutationAndObliquity $nt;
    public readonly JulianDay $jd;
    public readonly DynamicalTime $dt;
    public readonly SunFunction $sn;

    public function __construct()
    {
        $this->ml = new MoonLongitude();
        $this->mb = new MoonLatitude();
        $this->md = new MoonDistance();
        $this->mf = new MathFunction();
        $this->nt = new NutationAndObliquity();
        $this->jd = new JulianDay();
        $this->dt = new DynamicalTime();
        $this->sn = new SunFunction();
    }

    /** Moon Geocentric Right Ascension */
    public function moonGeocentricRightAscension(float $jd, float $deltaT): float
    {
        $lmbd = $this->ml->moonGeocentricLongitude($jd, $deltaT, "Appa");
        $beta = $this->mb->moonGeocentricLatitude($jd, $deltaT, "Appa");
        $epsln = $this->nt->trueObliquityOfEcliptic($jd, $deltaT);

        $alpha = $this->mf->mod(
            $this->mf->deg(
                atan2(
                    sin($this->mf->rad($lmbd)) * cos($this->mf->rad($epsln)) -
                            tan($this->mf->rad($beta)) * sin($this->mf->rad($epsln)),
                    cos($this->mf->rad($lmbd)),
                ),
            ),
            360.0,
        );
        return $alpha;
    }

    /** Moon Geocentric Declination */
    public function moonGeocentricDeclination(float $jd, float $deltaT): float
    {
        $lmbd = $this->ml->moonGeocentricLongitude($jd, $deltaT, "Appa");
        $beta = $this->mb->moonGeocentricLatitude($jd, $deltaT, "Appa");
        $epsln = $this->nt->trueObliquityOfEcliptic($jd, $deltaT);

        $delta = $this->mf->deg(
            asin(
                sin($this->mf->rad($beta)) * cos($this->mf->rad($epsln)) +
                        cos($this->mf->rad($beta)) *
                                sin($this->mf->rad($epsln)) *
                                sin($this->mf->rad($lmbd)),
            ),
        );
        return $delta;
    }

    public function moonGeocentricGreenwichHourAngle(float $jd, float $deltaT): float
    {
        $gast = $this->sn->greenwichApparentSiderialTime($jd, $deltaT);
        $alpha = $this->moonGeocentricRightAscension($jd, $deltaT);
        $gha = $this->mf->mod($gast - $alpha, 360);
        return $gha;
    }

    public function moonGeocentricLocalHourAngel(float $jd, float $deltaT, float $gLon): float
    {
        $gast = $this->sn->greenwichApparentSiderialTime($jd, $deltaT);
        $alpha = $this->moonGeocentricRightAscension($jd, $deltaT);
        $lhaFK5 = $this->mf->mod($gast + $gLon - $alpha, 360);
        return $lhaFK5;
    }

    public function moonGeocentricAzimuth(float $jd, float $deltaT, float $gLon, float $gLat): float
    {
        $lha = $this->moonGeocentricLocalHourAngel($jd, $deltaT, $gLon);
        $dec = $this->moonGeocentricDeclination($jd, $deltaT);
        $azm = $this->mf->mod(
            $this->mf->deg(
                atan2(
                    sin($this->mf->rad($lha)),
                    cos($this->mf->rad($lha)) * sin($this->mf->rad($gLat)) -
                                    tan($this->mf->rad($dec)) * cos($this->mf->rad($gLat)),
                ),
            ) +
                    180,
            360,
        );
        return $azm;
    }

    public function moonGeocentricAltitude(float $jd, float $deltaT, float $gLon, float $gLat): float
    {
        $lha = $this->moonGeocentricLocalHourAngel($jd, $deltaT, $gLon);
        $dec = $this->moonGeocentricDeclination($jd, $deltaT);
        $alt = $this->mf->deg(
            asin(
                sin($this->mf->rad($gLat)) * sin($this->mf->rad($dec)) +
                        cos($this->mf->rad($gLat)) *
                                cos($this->mf->rad($dec)) *
                                cos($this->mf->rad($lha)),
            ),
        );
        return $alt;
    }

    /** Moon Equatorial Horizontal Parallax */
    public function moonEquatorialHorizontalParallax(float $jd, float $deltaT): float
    {
        $distance = $this->md->moonGeocentricDistance($jd, $deltaT, "KM");
        $pi = $this->mf->deg(asin(fdiv(6378.14, $distance)));
        return $pi;
    }

    public function moonGeocentricSemidiameter(float $jd, float $deltaT): float
    {
        $k = 0.272481;
        $pi = $this->moonEquatorialHorizontalParallax($jd, $deltaT);
        $s = $this->mf->deg(asin($k * sin($this->mf->rad($pi))));
        return $s;
    }

    public function moonSunGeocentricElongation(float $jd, float $deltaT): float
    {
        $deltaSun = $this->sn->sunGeocentricDeclination($jd, $deltaT);
        $alphaSun = $this->sn->sunGeocentricRightAscension($jd, $deltaT);
        $deltaMoon = $this->moonGeocentricDeclination($jd, $deltaT);
        $alphaMoon = $this->moonGeocentricRightAscension($jd, $deltaT);

        $d = $this->mf->deg(
            acos(
                sin($this->mf->rad($deltaSun)) * sin($this->mf->rad($deltaMoon)) +
                        cos($this->mf->rad($deltaSun)) *
                                cos($this->mf->rad($deltaMoon)) *
                                cos($this->mf->rad($alphaSun - $alphaMoon)),
            ),
        );
        return $d;
    }

    public function moonGeocentricPhaseAngle(float $jd, float $deltaT): float
    {
        $rSun = $this->sn->sunGeocentricDistance($jd, $deltaT, "KM");
        $rMoon = $this->md->moonGeocentricDistance($jd, $deltaT, "KM");
        $d = $this->moonSunGeocentricElongation($jd, $deltaT);
        $i = $this->mf->deg(
            atan2(
                $rSun * sin($this->mf->rad($d)),
                $rMoon - $rSun * cos($this->mf->rad($d)),
            ),
        );
        return $i;
    }

    public function moonGeocentricDiskIlluminatedFraction(float $jd, float $deltaT): float
    {
        $rSun = $this->sn->sunGeocentricDistance($jd, $deltaT, "KM");
        $rMoon = $this->md->moonGeocentricDistance($jd, $deltaT, "KM");
        $d = $this->moonSunGeocentricElongation($jd, $deltaT);
        $i = $this->mf->deg(
            atan2(
                $rSun * sin($this->mf->rad($d)),
                $rMoon - $rSun * cos($this->mf->rad($d)),
            ),
        );
        $k = ((1 + cos($this->mf->rad($i))) / 2) * 100;
        return $k;
    }

    public function moonGeocentricBrightLimbAngle(float $jd, float $deltaT): float
    {
        $deltaSun = $this->sn->sunGeocentricDeclination($jd, $deltaT);
        $alphaSun = $this->sn->sunGeocentricRightAscension($jd, $deltaT);
        $deltaMoon = $this->moonGeocentricDeclination($jd, $deltaT);
        $alphaMoon = $this->moonGeocentricRightAscension($jd, $deltaT);

        $x = $this->mf->mod(
            $this->mf->deg(
                atan2(
                    cos($this->mf->rad($deltaSun)) * sin($this->mf->rad($alphaSun - $alphaMoon)),
                    sin($this->mf->rad($deltaSun)) * cos($this->mf->rad($deltaMoon)) -
                            cos($this->mf->rad($deltaSun)) *
                                    sin($this->mf->rad($deltaMoon)) *
                                    cos($this->mf->rad($alphaSun - $alphaMoon)),
                ),
            ),
            360,
        );
        return $x;
    }

    public function termN(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $lambda = $this->ml->moonGeocentricLongitude($jd, $deltaT, "Appa");
        $beta = $this->mb->moonGeocentricLatitude($jd, $deltaT, "Appa");
        $thta = $this->sn->localApparentSiderialTime($jd, $deltaT, $gLon);
        $x = $this->sn->termX($gLat, $elev);
        $phi = $this->moonEquatorialHorizontalParallax($jd, $deltaT);

        $n =
                cos($this->mf->rad($lambda)) * cos($this->mf->rad($beta)) -
                $x * sin($this->mf->rad($phi)) * cos($this->mf->rad($thta));
        return $n;
    }

    public function parallaxInTheMoonRightAscension(
        float $jd,
        float $deltaT,
        float $gLon,
        float $gLat,
        float $elev
    ): float {
        $x = $this->sn->termX($gLat, $elev);
        $phi = $this->moonEquatorialHorizontalParallax($jd, $deltaT);
        $ha = $this->moonGeocentricLocalHourAngel($jd, $deltaT, $gLon);
        $dec = $this->moonGeocentricDeclination($jd, $deltaT);

        $dAlpha = $this->mf->deg(
            atan2(
                -$x * sin($this->mf->rad($phi)) * sin($this->mf->rad($ha)),
                cos($this->mf->rad($dec)) -
                        $x * sin($this->mf->rad($phi)) * cos($this->mf->rad($ha)),
            ),
        );
        return $dAlpha;
    }

    public function atmosphericRefractionFromApparentAltitude(float $apparentAltitude, float $pres, float $temp): float
    {
        $h = $apparentAltitude;
        $P = $pres;
        $T = $temp;

        return (fdiv(
            fdiv(1, tan($this->mf->rad($h + fdiv(7.31, $h + 4.4)))) * $P / 1010 * 283,
            273 + $T,
        ) + 0.0013515216737560731) / 60;
    }

    public function parallaxInTheMoonAltitude(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $h = $this->moonGeocentricAltitude($jd, $deltaT, $gLon, $gLat);
        $y = $this->sn->termY($gLat, $elev);
        $x = $this->sn->termX($gLat, $elev);
        $phi = $this->moonEquatorialHorizontalParallax($jd, $deltaT);

        $par = $this->mf->deg(
            asin(
                sqrt($y * $y + $x * $x) * sin($this->mf->rad($phi)) * cos($this->mf->rad($h)),
            ),
        );
        return $par;
    }

    public function moonTopocentricLongitude(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $lmbd = $this->ml->moonGeocentricLongitude($jd, $deltaT, "Appa");
        $beta = $this->mb->moonGeocentricLatitude($jd, $deltaT, "Appa");
        $phi = $this->moonEquatorialHorizontalParallax($jd, $deltaT);
        $thta = $this->sn->localApparentSiderialTime($jd, $deltaT, $gLon);
        $eps = $this->nt->trueObliquityOfEcliptic($jd, $deltaT);
        $x = $this->sn->termX($gLat, $elev);
        $y = $this->sn->termY($gLat, $elev);
        $n = $this->termN($jd, $deltaT, $gLon, $gLat, $elev);

        $lmbdP = $this->mf->mod(
            $this->mf->deg(
                atan2(
                    (sin($this->mf->rad($lmbd)) * cos($this->mf->rad($beta)) -
                            sin($this->mf->rad($phi)) *
                                    ($y * sin($this->mf->rad($eps)) +
                                            $x * cos($this->mf->rad($eps)) * sin($this->mf->rad($thta)))),
                    $n,
                ),
            ),
            360,
        );

        return $lmbdP;
    }

    public function moonTopocentricLatitude(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $lmbdP = $this->moonTopocentricLongitude($jd, $deltaT, $gLon, $gLat, $elev);
        $beta = $this->mb->moonGeocentricLatitude($jd, $deltaT, "Appa");
        $phi = $this->moonEquatorialHorizontalParallax($jd, $deltaT);
        $thta = $this->sn->localApparentSiderialTime($jd, $deltaT, $gLon);
        $eps = $this->nt->trueObliquityOfEcliptic($jd, $deltaT);
        $x = $this->sn->termX($gLat, $elev);
        $y = $this->sn->termY($gLat, $elev);
        $n = $this->termN($jd, $deltaT, $gLon, $gLat, $elev);

        $betaP = $this->mf->deg(
            atan(
                fdiv(
                    cos($this->mf->rad($lmbdP)) *
                        (sin($this->mf->rad($beta)) -
                                sin($this->mf->rad($phi)) *
                                        ($y * cos($this->mf->rad($eps)) -
                                                $x * sin($this->mf->rad($eps)) * sin($this->mf->rad($thta)))),
                    $n,
                ),
            ),
        );

        return $betaP;
    }

    public function moonTopocentricRightAscension(
        float $jd,
        float $deltaT,
        float $gLon,
        float $gLat,
        float $elev
    ): float {
        $alpha = $this->moonGeocentricRightAscension($jd, $deltaT);
        $dAlph = $this->parallaxInTheMoonRightAscension($jd, $deltaT, $gLon, $gLat, $elev);
        $alphP = $alpha + $dAlph;
        return $alphP;
    }

    public function moonTopocentricDeclination(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $dec = $this->moonGeocentricDeclination($jd, $deltaT);
        $y = $this->sn->termY($gLat, $elev);
        $x = $this->sn->termX($gLat, $elev);
        $phi = $this->moonEquatorialHorizontalParallax($jd, $deltaT);
        $dAlph = $this->parallaxInTheMoonRightAscension($jd, $deltaT, $gLon, $gLat, $elev);
        $ha = $this->moonGeocentricLocalHourAngel($jd, $deltaT, $gLon);

        $dltaP = $this->mf->deg(
            atan2(
                (sin($this->mf->rad($dec)) - $y * sin($this->mf->rad($phi))) *
                        cos($this->mf->rad($dAlph)),
                cos($this->mf->rad($dec)) -
                        $x * sin($this->mf->rad($phi)) * cos($this->mf->rad($ha)),
            ),
        );
        return $dltaP;
    }

    public function moonTopocentricGreenwichHourAngle(
        float $jd,
        float $deltaT,
        float $gLon,
        float $gLat,
        float $elev
    ): float {
        $gast = $this->sn->greenwichApparentSiderialTime($jd, $deltaT);
        $alph = $this->moonTopocentricRightAscension($jd, $deltaT, $gLon, $gLat, $elev);
        $gha = $this->mf->mod($gast - $alph, 360.0);
        return $gha;
    }

    public function moonTopocentricLocalHourAngel(
        float $jd,
        float $deltaT,
        float $gLon,
        float $gLat,
        float $elev
    ): float {
        $lha = $this->moonGeocentricLocalHourAngel($jd, $deltaT, $gLon);
        $dAlph = $this->parallaxInTheMoonRightAscension($jd, $deltaT, $gLon, $gLat, $elev);
        $lhaP = $lha - $dAlph;
        return $lhaP;
    }

    public function moonTopocentricSemidiameter(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $lmbdP = $this->moonTopocentricLongitude($jd, $deltaT, $gLon, $gLat, $elev);
        $betaP = $this->moonTopocentricLatitude($jd, $deltaT, $gLon, $gLat, $elev);
        $s = $this->moonGeocentricSemidiameter($jd, $deltaT);
        $n = $this->termN($jd, $deltaT, $gLon, $gLat, $elev);

        $sP = $this->mf->deg(
            asin(
                fdiv(
                    cos($this->mf->rad($lmbdP)) *
                        cos($this->mf->rad($betaP)) *
                        sin($this->mf->rad($s)),
                    $n,
                ),
            ),
        );
        return $sP;
    }

    public function moonTopocentricAzimuth(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $lhaP = $this->moonTopocentricLocalHourAngel($jd, $deltaT, $gLon, $gLat, $elev);
        $dltP = $this->moonTopocentricDeclination($jd, $deltaT, $gLon, $gLat, $elev);

        $azmP = $this->mf->mod(
            $this->mf->deg(
                atan2(
                    sin($this->mf->rad($lhaP)),
                    cos($this->mf->rad($lhaP)) * sin($this->mf->rad($gLat)) -
                                    tan($this->mf->rad($dltP)) * cos($this->mf->rad($gLat)),
                ),
            ) +
                    180,
            360,
        );

        return $azmP;
    }

    public function moonTopocentricAltitude(
        float $jd,
        float $deltaT,
        float $gLon,
        float $gLat,
        float $elev,
        float $pres,
        float $temp,
        string $opt
    ): float {
        $dec = $this->moonTopocentricDeclination($jd, $deltaT, $gLon, $gLat, $elev);
        $lHA = $this->moonTopocentricLocalHourAngel($jd, $deltaT, $gLon, $gLat, $elev);

        $htc = $this->mf->deg(
            asin(
                sin($this->mf->rad($gLat)) * sin($this->mf->rad($dec)) +
                        cos($this->mf->rad($gLat)) *
                                cos($this->mf->rad($dec)) *
                                cos($this->mf->rad($lHA)),
            ),
        );

        $dip = 1.75 / 60 * sqrt($elev);
        $sdc = $this->moonTopocentricSemidiameter($jd, $deltaT, $gLon, $gLat, $elev);

        $htu = $htc + $sdc;
        $htl = $htc - $sdc;

        $rhtu = $this->sn->atmosphericRefractionFromAirlessAltitude($htu, $pres, $temp);
        $rhtc = $this->sn->atmosphericRefractionFromAirlessAltitude($htc, $pres, $temp);
        $rhtl = $this->sn->atmosphericRefractionFromAirlessAltitude($htl, $pres, $temp);

        $htau = $htu + $rhtu;
        $htac = $htc + $rhtc;
        $htal = $htl + $rhtl;

        $htoc = $htac + $dip;
        $htou = $htau + $dip;
        $htol = $htal + $dip;

        switch ($opt) {
            //Airless Altitude
            case "htu":
                $ht = $htu;
                break;
            case "htc":
                $ht = $htc;
                break;
            case "htl":
                $ht = $htl;
                break;
            //Apparent Altitude
            case "htau":
                $ht = $htau;
                break;
            case "htac":
                $ht = $htac;
                break;
            case "htal":
                $ht = $htal;
                break;
            //Observered Altitude
            case "htou":
                $ht = $htou;
                break;
            case "htoc":
                $ht = $htoc;
                break;
            case "htol":
                $ht = $htol;
                break;
            //Refraksi
            case "Rhtc":
                $ht = $rhtc;
                break;
            case "Rhtu":
                $ht = $rhtu;
                break;
            case "Rhtl":
                $ht = $rhtl;
                break;
            //Dip
            case "Dip":
                $ht = $dip;
                break;
            default:
                $ht = $htc;
        }

        return $ht;
    }

    //Keterangan:

    //htu  = Airles topocentric altitude of The Moon’s Upper Limb
    //htc  = Airless topocentric altitude of The Moon’s Center Limb
    //htl  = Airles topocentric altitude of The Moon’s Lower Limb

    //htal = Apparent topocentric altitude of The Moon’s Lower Limb
    //htac = Apparent topocentric altitude of The Moon’s Center Limb
    //htau = Apparent topocentric altitude of The Moon’s Upper Limb

    //htou = Observed altitude of The Moon’s Upper Limb
    //htoc = Observed altitude of The Moon’s Center Limb
    //htol = Observed altitude of The Moon’s Lower Limb

    public function moonSunTopocentricElongation(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $dltaS = $this->sn->sunTopocentricDeclination(
            $jd,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
        );
        $alphS = $this->sn->sunTopocentricRightAscension(
            $jd,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
        );
        $dltaM = $this->moonTopocentricDeclination(
            $jd,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
        );
        $alphM = $this->moonTopocentricRightAscension(
            $jd,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
        );

        $d = $this->mf->deg(
            acos(
                sin($this->mf->rad($dltaS)) * sin($this->mf->rad($dltaM)) +
                        cos($this->mf->rad($dltaS)) *
                                cos($this->mf->rad($dltaM)) *
                                cos($this->mf->rad($alphS - $alphM)),
            ),
        );

        return $d;
    }

    public function moonTopocentricPhaseAngle(float $jd, float $deltaT, float $gLon, float $gLat, float $elev): float
    {
        $rSn = $this->sn->sunGeocentricDistance($jd, $deltaT, "KM");
        $rMn = $this->md->moonGeocentricDistance($jd, $deltaT, "KM");
        $d = $this->moonSunTopocentricElongation($jd, $deltaT, $gLon, $gLat, $elev);

        $i = $this->mf->deg(
            atan2($rSn * sin($this->mf->rad($d)), $rMn - $rSn * cos($this->mf->rad($d))),
        );
        return $i;
    }

    public function moonTopocentricDiskIlluminatedFraction(
        float $jd,
        float $deltaT,
        float $gLon,
        float $gLat,
        float $elev
    ): float {
        $rSn = $this->sn->sunGeocentricDistance($jd, $deltaT, "KM");
        $rMn = $this->md->moonGeocentricDistance($jd, $deltaT, "KM");
        $d = $this->moonSunTopocentricElongation($jd, $deltaT, $gLon, $gLat, $elev);

        $i = $this->mf->deg(
            atan2($rSn * sin($this->mf->rad($d)), $rMn - $rSn * cos($this->mf->rad($d))),
        );
        $k = ((1 + cos($this->mf->rad($i))) / 2) * 100;
        return $k;
    }

    public function moonTopocentricBrightLimbAngle(
        float $jd,
        float $deltaT,
        float $gLon,
        float $gLat,
        float $elev
    ): float {
        $dltaSn = $this->sn->sunTopocentricDeclination($jd, $deltaT, $gLon, $gLat, $elev);
        $alphSn = $this->sn->sunTopocentricRightAscension(
            $jd,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
        );
        $dltaMn = $this->moonTopocentricDeclination($jd, $deltaT, $gLon, $gLat, $elev);
        $alphMn = $this->moonTopocentricRightAscension($jd, $deltaT, $gLon, $gLat, $elev);

        $x = $this->mf->mod(
            $this->mf->deg(
                atan2(
                    cos($this->mf->rad($dltaSn)) * sin($this->mf->rad($alphSn - $alphMn)),
                    sin($this->mf->rad($dltaSn)) * cos($this->mf->rad($dltaMn)) -
                            cos($this->mf->rad($dltaSn)) *
                                    sin($this->mf->rad($dltaMn)) *
                                    cos($this->mf->rad($alphSn - $alphMn)),
                ),
            ),
            360,
        );
        return $x;
    }

    public function moonPhasesModified(float $hijriMonth, float $hijriYear, float $moonPhaseKind): float
    {
        $k = $hijriMonth + 12 * $hijriYear - 17050;

        switch ($moonPhaseKind) {
            case 1:
                $kII = 0.0;
                break;
            case 2:
                $kII = 0.25;
                break;
            case 3:
                $kII = 0.5;
                break;
            case 4:
                $kII = 0.75;
                break;
            default:
                $kII = 0.0;
        }

        $k = $this->mf->floor($k) + $kII;

        $t = $k / 1236.85;
        $t2 = $t * $t;
        $t3 = $t2 * $t;
        $t4 = $t3 * $t;

        $jdeMMP =
                2451550.09766 +
                29.530588861 * $k +
                0.00015437 * $t2 -
                0.00000015 * $t3 +
                0.00000000073 * $t4;

        $e = 1 - 0.002516 * $t - 0.0000074 * $t2;

        $m = 2.5534 + 29.1053567 * $k - 0.0000014 * $t2 - 0.00000011 * $t3;
        $m = $this->mf->rad($this->mf->mod($m, 360));

        $mp =
                201.5643 +
                385.81693528 * $k +
                0.0107582 * $t2 +
                0.00001238 * $t3 -
                0.000000058 * $t4;
        $mp = $this->mf->rad($this->mf->mod($mp, 360));

        $f =
                160.7108 +
                390.67050284 * $k -
                0.0016118 * $t2 -
                0.00000227 * $t3 +
                0.000000011 * $t4;
        $f = $this->mf->rad($this->mf->mod($f, 360));

        $om = 124.7746 - 1.56375588 * $k + 0.0020672 * $t2 + 0.00000215 * $t3;
        $om = $this->mf->rad($this->mf->mod($om, 360));

        $a1 = $this->mf->rad($this->mf->mod(299.77 + 0.107408 * $k - 0.009173 * $t * $t, 360));
        $a2 = $this->mf->rad($this->mf->mod(251.88 + 0.016321 * $k, 360));
        $a3 = $this->mf->rad($this->mf->mod(251.83 + 26.651886 * $k, 360));
        $a4 = $this->mf->rad($this->mf->mod(349.42 + 36.412478 * $k, 360));
        $a5 = $this->mf->rad($this->mf->mod(84.66 + 18.206239 * $k, 360));
        $a6 = $this->mf->rad($this->mf->mod(141.74 + 53.303771 * $k, 360));
        $a7 = $this->mf->rad($this->mf->mod(207.14 + 2.453732 * $k, 360));
        $a8 = $this->mf->rad($this->mf->mod(154.84 + 7.30686 * $k, 360));
        $a9 = $this->mf->rad($this->mf->mod(34.52 + 27.261239 * $k, 360));
        $a10 = $this->mf->rad($this->mf->mod(207.19 + 0.121824 * $k, 360));
        $a11 = $this->mf->rad($this->mf->mod(291.34 + 1.844379 * $k, 360));
        $a12 = $this->mf->rad($this->mf->mod(161.72 + 24.198154 * $k, 360));
        $a13 = $this->mf->rad($this->mf->mod(239.56 + 25.513099 * $k, 360));
        $a14 = $this->mf->rad($this->mf->mod(331.55 + 3.592518 * $k, 360));

        switch ($moonPhaseKind) {
            case 1:
                $jdeCorr1 =
                        -0.4072 * sin($mp) +
                        0.17241 * $e * sin($m) +
                        0.01608 * sin(2 * $mp) +
                        0.01039 * sin(2 * $f) +
                        0.00739 * $e * sin($mp - $m) -
                        0.00514 * $e * sin($mp + $m) +
                        0.00208 * $e * $e * sin(2 * $m) -
                        0.00111 * sin($mp - 2 * $f) -
                        0.00057 * sin($mp + 2 * $f) +
                        0.00056 * $e * sin(2 * $mp + $m) -
                        0.00042 * sin(3 * $mp) +
                        0.00042 * $e * sin($m + 2 * $f) +
                        0.00038 * $e * sin($m - 2 * $f) -
                        0.00024 * $e * sin(2 * $mp - $m) -
                        0.00017 * sin($om) -
                        0.00007 * sin($mp + 2 * $m) +
                        0.00004 * sin(2 * $mp - 2 * $f) +
                        0.00004 * sin(3 * $m) +
                        0.00003 * sin($mp + $m - 2 * $f) +
                        0.00003 * sin(2 * $mp + 2 * $f) -
                        0.00003 * sin($mp + $m + 2 * $f) +
                        0.00003 * sin($mp - $m + 2 * $f) -
                        0.00002 * sin($mp - $m - 2 * $f) -
                        0.00002 * sin(3 * $mp + $m) +
                        0.00002 * sin(4 * $mp);
                break;

            case 3:
                $jdeCorr1 =
                        -0.40614 * sin($mp) +
                        0.17302 * $e * sin($m) +
                        0.01614 * sin(2 * $mp) +
                        0.01043 * sin(2 * $f) +
                        0.00734 * $e * sin($mp - $m) -
                        0.00514 * $e * sin($mp + $m) +
                        0.00209 * $e * $e * sin(2 * $m) -
                        0.00111 * sin($mp - 2 * $f) -
                        0.00057 * sin($mp + 2 * $f) +
                        0.00056 * $e * sin(2 * $mp + $m) -
                        0.00042 * sin(3 * $mp) +
                        0.00042 * $e * sin($m + 2 * $f) +
                        0.00038 * $e * sin($m - 2 * $f) -
                        0.00024 * $e * sin(2 * $mp - $m) -
                        0.00017 * sin($om) -
                        0.00007 * sin($mp + 2 * $m) +
                        0.00004 * sin(2 * $mp - 2 * $f) +
                        0.00004 * sin(3 * $m) +
                        0.00003 * sin($mp + $m - 2 * $f) +
                        0.00003 * sin(2 * $mp + 2 * $f) -
                        0.00003 * sin($mp + $m + 2 * $f) +
                        0.00003 * sin($mp - $m + 2 * $f) -
                        0.00002 * sin($mp - $m - 2 * $f) -
                        0.00002 * sin(3 * $mp + $m) +
                        0.00002 * sin(4 * $mp);
                break;

            case 2:
            case 4:
                $jdeCorr1 =
                        -0.62801 * sin($mp) +
                        0.17172 * $e * sin($m) -
                        0.01183 * $e * sin($mp + $m) +
                        0.00862 * sin(2 * $mp) +
                        0.00804 * sin(2 * $f) +
                        0.00454 * $e * sin($mp - $m) +
                        0.00204 * $e * $e * sin(2 * $m) -
                        0.0018 * sin($mp - 2 * $f) -
                        0.0007 * sin($mp + 2 * $f) -
                        0.0004 * sin(3 * $mp) -
                        0.00034 * $e * sin(2 * $mp - $m) +
                        0.00032 * $e * sin($m + 2 * $f) +
                        0.00032 * $e * sin($m - 2 * $f) -
                        0.00028 * $e * $e * sin($mp + 2 * $m) +
                        0.00027 * $e * sin(2 * $mp + $m) -
                        0.00017 * sin($om) -
                        0.00005 * sin($mp - $m - 2 * $f) +
                        0.00004 * sin(2.0 * $mp + 2 * $f) -
                        0.00004 * sin($mp + $m + 2 * $f) +
                        0.00004 * sin($mp - 2 * $m) +
                        0.00003 * sin($mp + $m - 2 * $f) +
                        0.00003 * sin(3 * $m) +
                        0.00002 * sin(2 * $mp - 2 * $f) +
                        0.00002 * sin($mp - $m + 2 * $f) -
                        0.00002 * sin(3 * $mp + $m);
                break;

            default:
                $jdeCorr1 = 0.0;
        }

        // Extra correction for Quarter phases
        if ($moonPhaseKind == 2 || $moonPhaseKind == 4) {
            $w =
                    0.00306 -
                    0.00038 * $e * cos($m) +
                    0.00026 * cos($mp) -
                    0.00002 * cos($mp - $m) +
                    0.00002 * cos($mp + $m) +
                    0.00002 * cos(2 * $f);
            if ($moonPhaseKind == 2) {
                $jdeCorr1 += $w;
            } elseif ($moonPhaseKind == 4) {
                $jdeCorr1 -= $w;
            }
        }

        $jdeCorr2 =
                0.000325 * sin($a1) +
                0.000165 * sin($a2) +
                0.000164 * sin($a3) +
                0.000126 * sin($a4) +
                0.00011 * sin($a5) +
                0.000062 * sin($a6) +
                0.00006 * sin($a7) +
                0.000056 * sin($a8) +
                0.000047 * sin($a9) +
                0.000042 * sin($a10) +
                0.00004 * sin($a11) +
                0.000037 * sin($a12) +
                0.000035 * sin($a13) +
                0.000023 * sin($a14);

        $result = $jdeMMP + $jdeCorr1 + $jdeCorr2;
        return $result;
    }

    public function jdeEclipseModified(float $hijriMonth, float $hijriYear, float $eclipseKind): float
    {

        switch ($eclipseKind) {
            case 1:
                $k =
                        $this->mf->floor(
                            $hijriMonth + 12 * $hijriYear - 17048.5,
                        ) +
                        0.0;
                break;
            case 2:
                $k = floor($hijriMonth + 12 * $hijriYear - 17049.5) + 0.5;
                break;
            default:
                $k = floor($hijriMonth + 12 * $hijriYear - 17048.5) + 0.0;
                break;
        }

        $t = $k / 1236.85;
        $t2 = $t * $t;
        $t3 = $t2 * $t;
        $t4 = $t3 * $t;

        $jdeMMP =
                2451550.09766 +
                29.530588861 * $k +
                0.00015437 * $t2 -
                0.000000150 * $t3 +
                0.00000000073 * $t4;

        $e = 1 - 0.002516 * $t - 0.0000074 * $t2;

        $m = 2.5534 + 29.1053567 * $k - 0.0000014 * $t2 - 0.00000011 * $t3;
        $m = $this->mf->rad($this->mf->mod($m, 360));

        $mp =
                201.5643 +
                385.81693528 * $k +
                0.0107582 * $t2 +
                0.00001238 * $t3 -
                0.000000058 * $t4;
        $mp = $this->mf->rad($this->mf->mod($mp, 360));

        $f =
                160.7108 +
                390.67050284 * $k -
                0.0016118 * $t2 -
                0.00000227 * $t3 +
                0.000000011 * $t4;
        $f = $this->mf->rad($this->mf->mod($f, 360));

        $omg = 124.7746 - 1.56375588 * $k + 0.0020672 * $t2 + 0.00000215 * $t3;
        $omg = $this->mf->rad($this->mf->mod($omg, 360));

        if ($this->mf->abs(sin($f)) > 0.36) {
            return 0.0;
        } else {
            $f1 = $this->mf->deg($f) - 0.02665 * sin($omg);
            $f1 = $this->mf->rad($this->mf->mod($f1, 360));

            $a1 = 299.77 + 0.107408 * $k - 0.009173 * $t2;
            $a1 = $this->mf->rad($this->mf->mod($a1, 360));

            switch ($eclipseKind) {
                case 1:
                    $jdeCorr = -0.4075 * sin($mp) + 0.1721 * $e * sin($m);
                    break;
                case 2:
                    $jdeCorr = -0.4065 * sin($mp) + 0.1727 * $e * sin($m);
                    break;
                default:
                    $jdeCorr = -0.4075 * sin($mp) + 0.1721 * $e * sin($m);
                    break;
            }

            $jdeCorr =
                    $jdeCorr +
                    0.0161 * sin(2 * $mp) -
                    0.0097 * sin(2 * $f1) +
                    0.0073 * $e * sin($mp - $m) -
                    0.0050 * $e * sin($mp + $m) -
                    0.0023 * sin($mp - 2 * $f1) +
                    0.0021 * $e * sin(2 * $m) +
                    0.0012 * sin($mp + 2 * $f1) +
                    0.0006 * $e * sin(2 * $mp + $m) -
                    0.0004 * sin(3 * $mp) -
                    0.0003 * $e * sin($m + 2 * $f1) +
                    0.0003 * sin($a1) -
                    0.0002 * $e * sin($m - 2 * $f1) -
                    0.0002 * $e * sin(2 * $mp - $m) -
                    0.0002 * sin($omg);

            return $jdeMMP + $jdeCorr;
        }
    }

    public function geocentricConjunction(float $hijriMonth, float $hijriYear, float $deltaT, string $optR): float
    {
        $jdNMGeo = 0.0;
        $jdNM = $this->moonPhasesModified($hijriMonth, $hijriYear, 1);

        $x1 = $jdNM - 1 / 24;
        $x2 = $jdNM;
        $x3 = $jdNM + 1 / 24;

        $y1 =
                $this->sn->sunGeocentricLongitude($x1, $deltaT, "Appa") -
                $this->ml->moonGeocentricLongitude($x1, $deltaT, "Appa");
        $y2 =
                $this->sn->sunGeocentricLongitude($x2, $deltaT, "Appa") -
                $this->ml->moonGeocentricLongitude($x2, $deltaT, "Appa");
        $y3 =
                $this->sn->sunGeocentricLongitude($x3, $deltaT, "Appa") -
                $this->ml->moonGeocentricLongitude($x3, $deltaT, "Appa");

        $a = $y2 - $y1;
        $b = $y3 - $y2;
        $c = $b - $a;

        $n0 = 0.0;

        for ($i = 1; $i <= 2; $i++) {
            $n0 = fdiv(-2 * $y2, $a + $b + $c * $n0);
            $jdNMGeo = $jdNM + $n0 / 24;
        }

        $lonG = $this->sn->sunGeocentricLongitude($jdNMGeo, $deltaT, "Appa");

        switch ($optR) {
            case "Ijtima":
                return $jdNMGeo;
            case "Bujur":
                return $lonG;
            default:
                return $jdNMGeo;
        }
    }

    public function topocentricConjunction(
        float $hijriMonth,
        float $hijriYear,
        float $deltaT,
        float $gLon,
        float $gLat,
        float $elev,
        string $optR
    ): float {
        $jdNMTopo = 0.0;
        $jdNM = $this->moonPhasesModified($hijriMonth, $hijriYear, 1);

        $x1 = $jdNM - 1 / 24;
        $x2 = $jdNM;
        $x3 = $jdNM + 1 / 24;

        $y1 =
                $this->sn->sunTopocentricLongitude($x1, $deltaT, $gLon, $gLat, $elev) -
                $this->moonTopocentricLongitude($x1, $deltaT, $gLon, $gLat, $elev);
        $y2 =
                $this->sn->sunTopocentricLongitude($x2, $deltaT, $gLon, $gLat, $elev) -
                $this->moonTopocentricLongitude($x2, $deltaT, $gLon, $gLat, $elev);
        $y3 =
                $this->sn->sunTopocentricLongitude($x3, $deltaT, $gLon, $gLat, $elev) -
                $this->moonTopocentricLongitude($x3, $deltaT, $gLon, $gLat, $elev);

        $a = $y2 - $y1;
        $b = $y3 - $y2;
        $c = $b - $a;

        $n0 = 0.0;
        // CATATAN: iterasi tambahan di luar loop (total 4×) — sesuai Dart, berbeda dari geocentricConjunction (2×).
        $n0 = fdiv(-2 * $y2, $a + $b + $c * $n0);

        for ($i = 1; $i <= 3; $i++) {
            $n0 = fdiv(-2 * $y2, $a + $b + $c * $n0);
            $jdNMTopo = $jdNM + $n0 / 24;
        }

        $lonT = $this->sn->sunTopocentricLongitude(
            $jdNMTopo,
            $deltaT,
            $gLon,
            $gLat,
            $elev,
        );

        switch ($optR) {
            case "Ijtima":
                return $jdNMTopo;
            case "Bujur":
                return $lonT;
            default:
                return $jdNMTopo;
        }
    }

    public function moonTransitRiseSet(
        float $tglM,
        float $blnM,
        float $thnM,
        float $gLon,
        float $gLat,
        float $elev,
        float $tmZn,
        string $trsType,
        float $maxItr
    ): float {
        $alphaMm1d = 0.0;
        $alphaM00d = 0.0;
        $alphaMp1d = 0.0;
        $deltaMm1d = 0.0;
        $deltaM00d = 0.0;
        $deltaMp1d = 0.0;
        $h0 = 0.0;
        $theta0 = 0.0;
        $m = 0.0;
        $sTheta0 = 0.0;
        $nT = 0.0;
        $alphaM = 0.0;
        $deltaM = 0.0;
        $ha = 0.0;
        $h = 0.0;
        $dltm = 0.0;
        $ttrs = 0.0;

        $jd00UT = $this->jd->kmjd($tglM, $blnM, $thnM, $tmZn, $tmZn) + -1;

        for ($dItr = 1; $dItr <= 3; $dItr++) {
            $jde00UT = $jd00UT + $this->dt->deltaT($jd00UT) / 86400.0;
            $alphaMm1d = $this->moonGeocentricRightAscension($jde00UT - 1, 0);
            $alphaM00d = $this->moonGeocentricRightAscension($jde00UT - 0, 0);
            $alphaMp1d = $this->moonGeocentricRightAscension($jde00UT + 1, 0);

            if ($trsType === "TRANSIT") {
                $deltaM00d = 0;
                $deltaMm1d = 0;
                $deltaMp1d = 0;
            } else {
                $deltaMm1d = $this->moonGeocentricDeclination($jde00UT - 1, 0);
                $deltaM00d = $this->moonGeocentricDeclination($jde00UT - 0, 0);
                $deltaMp1d = $this->moonGeocentricDeclination($jde00UT + 1, 0);
            }

            $pi = $this->moonEquatorialHorizontalParallax($jde00UT, 0);

            $h0 = -(34 / 60) + 0.7275 * $pi - 0.0353 * sqrt($elev);
            $cosHA0 =
                    fdiv(
                        sin($this->mf->rad($h0)) -
                            sin($this->mf->rad($gLat)) * sin($this->mf->rad($deltaM00d)),
                        cos($this->mf->rad($gLat)) * cos($this->mf->rad($deltaM00d)),
                    );

            if (abs($cosHA0) <= 1) {
                $ha0 = $this->mf->deg(acos($cosHA0));
            } else {
                $ha0 = 0;
            }

            $t = ($jde00UT - 2451545) / 36525;

            $theta0 =
                    (100.46061837) +
                    (36000.770053608 * $t) +
                    (0.000387933 * $t * $t) -
                    (pow($t, 3.0) / 38710000) +
                    ($this->nt->nutationInLongitude($jde00UT, 0) *
                            cos($this->mf->rad($this->nt->trueObliquityOfEcliptic($jde00UT, 0))));

            $theta0 = $this->mf->mod($theta0, 360);

            $m = ($alphaM00d - $gLon - $theta0) / 360;

            switch ($trsType) {
                case "TRANSIT":
                    $m = $m;
                    break;
                case "RISE":
                    $m = $m - $ha0 / 360;
                    break;
                case "SET":
                    $m = $m + $ha0 / 360;
                    break;
            }

            $m = $this->mf->mod($m, 1);

            for ($itr = 1; $itr <= $maxItr; $itr++) {
                $sTheta0 = $theta0 + 360.985647 * $m;
                $sTheta0 = $this->mf->mod($sTheta0, 360);
                $nT = $m;
                $alphaM = $this->mf->mod(
                    $alphaM00d +
                            $nT /
                                    2.0 *
                                    ($this->mf->mod(($alphaM00d - $alphaMm1d), 360) +
                                            $this->mf->mod(($alphaMp1d - $alphaM00d), 360) +
                                            $nT *
                                                    ($this->mf->mod(($alphaMp1d - $alphaM00d), 360) -
                                                            $this->mf->mod(($alphaM00d - $alphaMm1d), 360))),
                    360,
                );

                if ($trsType === "TRANSIT") {
                    $deltaM = 0;
                } else {
                    $deltaM =
                            $deltaM00d +
                            $nT /
                                    2.0 *
                                    (($deltaM00d - $deltaMm1d) +
                                            ($deltaMp1d - $deltaM00d) +
                                            $nT * (($deltaMp1d - $deltaM00d) - ($deltaM00d - $deltaMm1d)));
                }

                $ha = $sTheta0 + $gLon - $alphaM;

                if ($this->mf->mod($ha, 360) > 180) {
                    $ha = $this->mf->mod($ha, 360) - 360;
                } else {
                    $ha = $this->mf->mod($ha, 360);
                }

                $h = $this->mf->deg(
                    asin(
                        sin($this->mf->rad($gLat)) * sin($this->mf->rad($deltaM)) +
                                cos($this->mf->rad($gLat)) *
                                        cos($this->mf->rad($deltaM)) *
                                        cos($this->mf->rad($ha)),
                    ),
                );

                switch ($trsType) {
                    case "TRANSIT":
                        $dltm = -$ha / 360;
                        break;
                    case "RISE":
                    case "SET":
                        $dltm = fdiv(
                            $h - $h0,
                            360 *
                                cos($this->mf->rad($deltaM)) *
                                cos($this->mf->rad($gLat)) *
                                sin($this->mf->rad($ha)),
                        );
                        break;
                }

                $m = $this->mf->mod($m + $dltm, 1);
            }

            $jdTRS = $jd00UT + $m;
            $jd00LT = $this->jd->kmjd($tglM, $blnM, $thnM, 0, $tmZn);
            $ttrs = (float) ($this->jd->jdkm($jdTRS, $tmZn, "JAMDES"));

            if (($jdTRS >= ($jd00LT + 0)) && ($jdTRS <= ($jd00LT + 1))) {
                $ttrs = (float) ($this->jd->jdkm($jdTRS, $tmZn, "JAMDES"));
            } else {
                $jd00UT = $jd00UT + 1;
                $ttrs = 0;
            }
        }
        return $ttrs;
    }
}
