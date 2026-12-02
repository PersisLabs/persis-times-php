<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Hasil peta visibilitas ({@see VisibilityEngine::computeVisibility()}). Titik peta = `[lat, lon]`. */
final class VisibilityResult
{
    public function __construct(
        /**
         * @var list<list<array{0: float, 1: float}>> Poligon zona: indeks 0..n−1 = zona kriteria (urutan ambang),
         * indeks terakhir = zona merah. Poligon kosong (`[]`) = zona tidak ada.
         */
        public readonly array $polygons,
        /**
         * @var list<list<array{0: float, 1: float}>> Garis ketinggian 0..5° (sudah dihaluskan); `[]` bila < 2 titik.
         *
         */
        public readonly array $altitudeLines,
        /** @var list<array{0: float, 1: float}> Garis ghurub = 00:00 UT (hanya IR Turki/KHGT). */
        public readonly array $sunset00UTLine,
        /** Titik paling timur zona visibel (hanya IR Turki/KHGT). */
        public readonly ?TitikPeta $firstVisibleCoord,
        public readonly VisibilityInfo $info,
    ) {
    }
}
