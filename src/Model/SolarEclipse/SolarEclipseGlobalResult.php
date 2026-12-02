<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\SolarEclipse;

use PersisLabs\PersisTimes\Model\HelperEclipse\EclipseEphemerisBodyGlobal;

/**
 * Port `SolarEclipseGlobalResult` (persis_times/lib/src/model/solar_eclipse/solar_eclipse_global_result.dart). Hasil
 * hisab gerhana Matahari global (kontak P/U/C, koordinat, azimut/altitude, magnitudo, lebar jalur). Waktu dalam JD.
 */
final class SolarEclipseGlobalResult
{
    // CATATAN: field wajib diletakkan di depan (PHP tidak mengizinkan parameter wajib setelah parameter opsional);
    // urutan lain mengikuti TS. Pakai named args.
    public function __construct(
        public readonly bool $ada,
        public readonly ?string $keterangan = null,
        // === BESSELIAN ELEMENTS ===
        public readonly ?SolarBesselianResult $besselian = null,
        public readonly ?float $p1TD = null,
        public readonly ?float $u1TD = null,
        public readonly ?float $c1TD = null,
        public readonly ?float $u2TD = null,
        public readonly ?float $p2TD = null,
        public readonly ?float $mxTD = null,
        public readonly ?float $p3TD = null,
        public readonly ?float $u3TD = null,
        public readonly ?float $c2TD = null,
        public readonly ?float $u4TD = null,
        public readonly ?float $p4TD = null,
        public readonly ?float $p1UT = null,
        public readonly ?float $u1UT = null,
        public readonly ?float $c1UT = null,
        public readonly ?float $u2UT = null,
        public readonly ?float $p2UT = null,
        public readonly ?float $mxUT = null,
        public readonly ?float $p3UT = null,
        public readonly ?float $u3UT = null,
        public readonly ?float $c2UT = null,
        public readonly ?float $u4UT = null,
        public readonly ?float $p4UT = null,
        // === LONGITUDE TIAP KONTAK ===
        public readonly ?float $lonP1 = null,
        public readonly ?float $lonU1 = null,
        public readonly ?float $lonC1 = null,
        public readonly ?float $lonU2 = null,
        public readonly ?float $lonP2 = null,
        public readonly ?float $lonMx = null,
        public readonly ?float $lonP3 = null,
        public readonly ?float $lonU3 = null,
        public readonly ?float $lonC2 = null,
        public readonly ?float $lonU4 = null,
        public readonly ?float $lonP4 = null,
        // === LATITUDE TIAP KONTAK ===
        public readonly ?float $latP1 = null,
        public readonly ?float $latU1 = null,
        public readonly ?float $latC1 = null,
        public readonly ?float $latU2 = null,
        public readonly ?float $latP2 = null,
        public readonly ?float $latMx = null,
        public readonly ?float $latP3 = null,
        public readonly ?float $latU3 = null,
        public readonly ?float $latC2 = null,
        public readonly ?float $latU4 = null,
        public readonly ?float $latP4 = null,
        // === AZIMUTH TIAP KONTAK ===
        public readonly ?float $azmP1 = null,
        public readonly ?float $azmU1 = null,
        public readonly ?float $azmC1 = null,
        public readonly ?float $azmU2 = null,
        public readonly ?float $azmP2 = null,
        public readonly ?float $azmMx = null,
        public readonly ?float $azmP3 = null,
        public readonly ?float $azmU3 = null,
        public readonly ?float $azmC2 = null,
        public readonly ?float $azmU4 = null,
        public readonly ?float $azmP4 = null,
        // === ALTITUDE TIAP KONTAK ===
        public readonly ?float $altP1 = null,
        public readonly ?float $altU1 = null,
        public readonly ?float $altC1 = null,
        public readonly ?float $altU2 = null,
        public readonly ?float $altP2 = null,
        public readonly ?float $altMx = null,
        public readonly ?float $altP3 = null,
        public readonly ?float $altU3 = null,
        public readonly ?float $altC2 = null,
        public readonly ?float $altU4 = null,
        public readonly ?float $altP4 = null,
        // === PARAMETER GERHANA ===
        public readonly ?float $magnitude = null,
        public readonly ?string $jenis = null,
        public readonly ?float $durasiTotalitas = null,
        public readonly ?float $lebar = null,
        public readonly ?EclipseEphemerisBodyGlobal $sunEphemeris = null,
        public readonly ?EclipseEphemerisBodyGlobal $moonEphemeris = null,
    ) {
    }
}
