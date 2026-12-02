<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\Qibla;

/** Port `QiblaYearlyResult`. */
final class QiblaYearlyResult
{
    public function __construct(
        /** @var list<QiblaYearlyEvent> */
        public readonly array $data,
    ) {
    }
}
