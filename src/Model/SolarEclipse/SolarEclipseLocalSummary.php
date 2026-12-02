<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\SolarEclipse;

use PersisLabs\PersisTimes\Model\HelperEclipse\EclipseEphemerisBody;

/**
 * Port `SolarEclipseLocalSummary` (persis_times/lib/src/model/solar_eclipse/solar_eclipse_local_range_result.dart).
 * Ringkasan gerhana Matahari lokal per bulan Hijriah (hasil `solarEclipseLocalRangeHijri`).
 */
final class SolarEclipseLocalSummary
{
    // CATATAN: field wajib diletakkan di depan (PHP tidak mengizinkan parameter wajib setelah parameter opsional);
    // urutan lain mengikuti TS. Pakai named args.
    public function __construct(
        public readonly int $tahunHijri,
        public readonly int $bulanHijri,
        public readonly string $jenis,
        public readonly ?float $u1TD = null,
        public readonly ?float $u2TD = null,
        public readonly ?float $mxTD = null,
        public readonly ?float $u3TD = null,
        public readonly ?float $u4TD = null,
        public readonly ?float $u1UT = null,
        public readonly ?float $u2UT = null,
        public readonly ?float $mxUT = null,
        public readonly ?float $u3UT = null,
        public readonly ?float $u4UT = null,
        // === ALTITUDE & AZIMUTH ===
        public readonly ?float $altU1 = null,
        public readonly ?float $altU2 = null,
        public readonly ?float $altMx = null,
        public readonly ?float $altU3 = null,
        public readonly ?float $altU4 = null,
        public readonly ?float $azmU1 = null,
        public readonly ?float $azmU2 = null,
        public readonly ?float $azmMx = null,
        public readonly ?float $azmU3 = null,
        public readonly ?float $azmU4 = null,
        // === PARAMETER GERHANA ===
        public readonly ?float $magnitude = null,
        public readonly ?float $obscuration = null,
        public readonly ?float $durasiTotalitas = null,
        public readonly ?float $durasiGerhana = null,
        // === EPHEMERIS SAAT PUNCAK ===
        public readonly ?EclipseEphemerisBody $sunEphemeris = null,
        public readonly ?EclipseEphemerisBody $moonEphemeris = null,
        // === BESSELIAN ELEMENTS ===
        public readonly ?SolarBesselianResult $besselian = null,
    ) {
    }
}
