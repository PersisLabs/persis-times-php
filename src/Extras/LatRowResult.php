<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Hasil satu baris lintang peta visibilitas. */
final class LatRowResult
{
    public function __construct(
        public readonly float $lat,
        /**
         * @var list<float|null> Batas bujur per zona (urutan sesuai ambang metode); `180` = seluruh baris, `null` =
         * kosong.
         */
        public readonly array $zones,
        /** Batas kurva merah (zona tak mungkin terlihat, di sisi timur). */
        public readonly ?float $merah,
        /** @var list<float|null> Batas garis ketinggian 0–5°. */
        public readonly array $altLines,
        /** Bujur ghurub = 00:00 UT (hanya IR Turki/KHGT, selain itu `null`). */
        public readonly ?float $sunset00UT,
    ) {
    }
}
