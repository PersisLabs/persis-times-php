<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Service;

use PersisLabs\PersisTimes\Core\Astronomy\JulianDay;
use PersisLabs\PersisTimes\Core\Qibla\ArahKiblat;
use PersisLabs\PersisTimes\Model\Qibla\QiblaEventResult;
use PersisLabs\PersisTimes\Model\Qibla\QiblaMoonYearlyEvent;
use PersisLabs\PersisTimes\Model\Qibla\QiblaMoonYearlyResult;
use PersisLabs\PersisTimes\Model\Qibla\QiblaResult;

/**
 * Port `QiblaService` (persis_times/lib/src/service/qibla_service.dart).
 *
 * Baris hasil `getQiblaRange`/`getRashdulRange`/`getAntipodaRange` berupa array asosiatif
 * (Dart: `Map<String, dynamic>`; TS: interface `QiblaRangeItem`/`RashdulRangeItem`/`AntipodaRangeItem`).
 */
class QiblaService
{
    private readonly ArahKiblat $aq;
    private readonly JulianDay $julianDay;

    public function __construct()
    {
        $this->aq = new ArahKiblat();
        $this->julianDay = new JulianDay();
    }

    /** Arah, jarak, bayangan kiblat harian, rashdul kiblat & antipoda untuk satu tanggal/lokasi. */
    public function getQibla(
        float $tglM,
        float $blnM,
        float $thnM,
        float $gLon,
        float $gLat,
        float $tmZn,
        string $azQiblat = 'spherical',
    ): QiblaResult {
        return new QiblaResult(
            arahSpherical: $this->aq->arahQiblatSpherical($gLon, $gLat),
            arahEllipsoid: $this->aq->arahQiblaWithEllipsoidCorrection($gLon, $gLat),
            arahVincenty: $this->aq->arahQiblaVincenty($gLon, $gLat, 'PtoQ'),
            jarakSphericalKm: $this->aq->jarakQiblatSpherical($gLon, $gLat),
            jarakEllipsoidKm: $this->aq->jarakQiblatEllipsoid($gLon, $gLat),
            jarakVincentyKm: $this->aq->arahQiblaVincenty($gLon, $gLat, 'Dist') / 1000.0,
            bayangan1: $this->aq->bayanganQiblatHarian($gLon, $gLat, $tglM, $blnM, $thnM, $tmZn, $azQiblat, 1),
            bayangan2: $this->aq->bayanganQiblatHarian($gLon, $gLat, $tglM, $blnM, $thnM, $tmZn, $azQiblat, 2),
            rashdul1: $this->aq->rashdulQiblat($thnM, $tmZn, 1),
            rashdul2: $this->aq->rashdulQiblat($thnM, $tmZn, 2),
            antipoda1: $this->aq->antipodaKabah($thnM, $tmZn, 1),
            antipoda2: $this->aq->antipodaKabah($thnM, $tmZn, 2),
        );
    }

    /**
     * Bayangan kiblat harian untuk rentang tanggal (inklusif).
     *
     * @return list<array{jd: float, bayangan1: ?float, bayangan2: ?float}>
     */
    public function getQiblaRange(
        float $tglAwal,
        float $blnAwal,
        float $thnAwal,
        float $tglAkhir,
        float $blnAkhir,
        float $thnAkhir,
        float $gLon,
        float $gLat,
        float $tmZn,
        string $azQiblat = 'spherical',
    ): array {
        $results = [];

        $jdStart = $this->julianDay->kmjd($tglAwal, $blnAwal, $thnAwal, 12.0, $tmZn);
        $jdEnd = $this->julianDay->kmjd($tglAkhir, $blnAkhir, $thnAkhir, 12.0, $tmZn);

        for ($jd = $jdStart; $jd <= $jdEnd; $jd += 1.0) {
            $tgl = (int) $this->julianDay->jdkm($jd, $tmZn, 'TGL');
            $bln = (int) $this->julianDay->jdkm($jd, $tmZn, 'BLN');
            $thn = (int) $this->julianDay->jdkm($jd, $tmZn, 'THN');

            $bayangan1 = $this->aq->bayanganQiblatHarian($gLon, $gLat, $tgl, $bln, $thn, $tmZn, $azQiblat, 1);
            $bayangan2 = $this->aq->bayanganQiblatHarian($gLon, $gLat, $tgl, $bln, $thn, $tmZn, $azQiblat, 2);

            $results[] = ['jd' => $jd, 'bayangan1' => $bayangan1, 'bayangan2' => $bayangan2];
        }

        return $results;
    }

    /**
     * Rashdul kiblat Matahari (dua peristiwa) per tahun dalam rentang.
     *
     * @return list<array{tahun: float, rashdul1: QiblaEventResult, rashdul2: QiblaEventResult}>
     */
    public function getRashdulRange(float $tahunAwal, float $tahunAkhir, float $tmZn): array
    {
        $results = [];

        for ($tahun = $tahunAwal; $tahun <= $tahunAkhir; $tahun++) {
            $rashdul1 = $this->aq->rashdulQiblat($tahun, $tmZn, 1);
            $rashdul2 = $this->aq->rashdulQiblat($tahun, $tmZn, 2);

            $results[] = ['tahun' => $tahun, 'rashdul1' => $rashdul1, 'rashdul2' => $rashdul2];
        }

        return $results;
    }

    /**
     * Antipoda Ka'bah (dua peristiwa) per tahun dalam rentang.
     *
     * @return list<array{tahun: float, antipoda1: QiblaEventResult, antipoda2: QiblaEventResult}>
     */
    public function getAntipodaRange(float $tahunAwal, float $tahunAkhir, float $tmZn): array
    {
        $results = [];

        for ($tahun = $tahunAwal; $tahun <= $tahunAkhir; $tahun++) {
            $antipoda1 = $this->aq->antipodaKabah($tahun, $tmZn, 1);
            $antipoda2 = $this->aq->antipodaKabah($tahun, $tmZn, 2);

            $results[] = ['tahun' => $tahun, 'antipoda1' => $antipoda1, 'antipoda2' => $antipoda2];
        }

        return $results;
    }

    // RASHDUL QIBLAT DENGAN BULAN PER-RANGE

    /**
     * Rashdul kiblat Bulan per tahun dalam rentang. `koreksi` (opt-in) = kulminasi atas (lihat
     * `ArahKiblat::rashdulQiblatBulan()`); bawaan identik dengan Dart.
     */
    public function getRashdulBulanRange(
        float $tahunAwal,
        float $tahunAkhir,
        float $tmZn,
        bool $koreksi = false,
    ): QiblaMoonYearlyResult {
        $results = [];

        for ($tahun = $tahunAwal; $tahun <= $tahunAkhir; $tahun++) {
            $events = $this->aq->rashdulQiblatBulan($tahun, $tmZn, koreksi: $koreksi);

            $results[] = new QiblaMoonYearlyEvent(tahun: $tahun, events: $events);
        }

        return new QiblaMoonYearlyResult(data: $results);
    }
}
