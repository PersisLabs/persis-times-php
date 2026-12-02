<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Bagian `info` dari {@see VisibilityResult}. */
final class VisibilityInfo
{
    public function __construct(
        public readonly float $jdIjtimak,
        public readonly int $tglM,
        public readonly int $blnM,
        public readonly int $thnM,
        /** JD (UT) fajar Selandia Baru (hanya IR Turki/KHGT). */
        public readonly ?float $jdFajarNZ,
        public readonly ?bool $ijtimakSebelumFajarNZ,
    ) {
    }
}
