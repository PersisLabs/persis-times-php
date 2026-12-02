<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Hasil {@see VisibilityEngine::saao()}: v1 = alat optik, v2 = mata telanjang. Positif = memenuhi. */
final class SaaoResult
{
    public function __construct(
        public readonly float $v1,
        public readonly float $v2,
    ) {
    }
}
