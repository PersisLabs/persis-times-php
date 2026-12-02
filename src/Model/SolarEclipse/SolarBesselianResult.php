<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\SolarEclipse;

/**
 * Port `SolarBesselianResult` (persis_times/lib/src/model/solar_eclipse/solar_besselian_result.dart).
 * Elemen Besselian gerhana Matahari: koefisien polinom derajat 4 (indeks 0..4) terhadap t (jam dari t0).
 */
final class SolarBesselianResult
{
    /**
     * @param list<float>|null $x
     * @param list<float>|null $y
     * @param list<float>|null $d
     * @param list<float>|null $mu
     * @param list<float>|null $l1
     * @param list<float>|null $l2
     */
    public function __construct(
        public readonly ?float $jde = null,
        public readonly ?float $deltaT = null,
        public readonly ?float $t0 = null,
        public readonly ?array $x = null,
        public readonly ?array $y = null,
        public readonly ?array $d = null,
        public readonly ?array $mu = null,
        public readonly ?array $l1 = null,
        public readonly ?array $l2 = null,
        public readonly ?float $tanf1 = null,
        public readonly ?float $tanf2 = null,
    ) {
    }

    /** Valid bila jde dan semua koefisien (x, y, d, mu, l1, l2) tidak null. */
    public function isValid(): bool
    {
        return $this->jde !== null
            && $this->x !== null
            && $this->y !== null
            && $this->d !== null
            && $this->mu !== null
            && $this->l1 !== null
            && $this->l2 !== null;
    }
}
