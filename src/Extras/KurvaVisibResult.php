<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Hasil {@see KurvaVisib::computeKurvaVisib()} (TS: `{points, meta}`). */
final class KurvaVisibResult
{
    public function __construct(
        /** @var list<KurvaPoint> */
        public readonly array $points,
        public readonly ?KurvaMeta $meta,
    ) {
    }
}
