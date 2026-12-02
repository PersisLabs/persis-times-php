<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Tanggal hari raya berikutnya (atau hari ini). `null` bila tidak ditemukan (TS: kunci tidak ada). */
final class HariRayaBerikutnya
{
    public function __construct(
        public ?TanggalHariRaya $ramadan = null,
        public ?TanggalHariRaya $fitri = null,
        public ?TanggalHariRaya $adha = null,
    ) {
    }
}
