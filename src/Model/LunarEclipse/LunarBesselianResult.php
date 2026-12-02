<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\LunarEclipse;

/**
 * Port `LunarBesselianResult` (persis_times/lib/src/model/lunar_eclipse/lunar_besselian_result.dart). Elemen Besselian
 * gerhana Bulan.
 */
final class LunarBesselianResult
{
    /**
     * @param list<float> $x
     * @param list<float> $y
     * @param list<float> $d
     * @param list<float> $f1
     * @param list<float> $f2
     * @param list<float> $hp
     * @param list<float> $dm
     * @param list<float> $sm
     * @param list<float> $mu
     */
    public function __construct(
        public readonly float $jde,
        public readonly float $deltaT,
        public readonly float $t0,
        public readonly array $x,
        public readonly array $y,
        public readonly array $d,
        public readonly array $f1,
        public readonly array $f2,
        public readonly array $hp,
        public readonly array $dm,
        public readonly array $sm,
        public readonly array $mu,
    ) {
    }

    /** Valid bila koefisien x, y, f1, f2, sm masing-masing 5 dan jde/deltaT/t0 bukan NaN. */
    public function isValid(): bool
    {
        return count($this->x) === 5
            && count($this->y) === 5
            && count($this->f1) === 5
            && count($this->f2) === 5
            && count($this->sm) === 5
            && !is_nan($this->jde)
            && !is_nan($this->deltaT)
            && !is_nan($this->t0);
    }
}
