<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/**
 * Faktor koreksi optik (VB: fkl* untuk langit latar, fkh* untuk hilal).
 * Urutan di Form33: n, t, Ds/D, usia, D, M, (θs hanya untuk hilal).
 */
final class KastnerOptics
{
    public function __construct(
        /** Jumlah permukaan optik. */
        public readonly float $n = 6,
        /** Faktor transmisi per permukaan. */
        public readonly float $t = 0.95,
        /** Rasio obstruksi sekunder Ds/D. */
        public readonly float $dsD = 0,
        /** Usia pengamat (tahun). */
        public readonly float $usia = 23,
        /** Diameter objektif (mm). */
        public readonly float $d = 66,
        /** Perbesaran. */
        public readonly float $m = 50,
        /** Seeing (detik busur), dipakai untuk Fr hilal. */
        public readonly float $thetaS = 3,
    ) {
    }

    public function ft(): float
    {
        return 1 / ($this->t ** $this->n * (1 - $this->dsD * $this->dsD));
    }

    /** Diameter pupil mata (mm) menurut usia. */
    public function de(): float
    {
        return 7 * exp(-0.5 * ($this->usia / 100) ** 2);
    }

    /** Diameter exit pupil. */
    public function dm(): float
    {
        return $this->d / $this->m;
    }

    public function fp(): float
    {
        return $this->de() < $this->dm() ? ($this->d / ($this->m * $this->de())) ** 2 : 1.0;
    }

    public function fa(): float
    {
        return ($this->de() / $this->d) ** 2;
    }

    public function fm(): float
    {
        return $this->m * $this->m;
    }

    public function fr(): float
    {
        $x = 2 * $this->m * $this->thetaS;
        return $x > 900 ? sqrt($x / 900) : 1.0;
    }
}
