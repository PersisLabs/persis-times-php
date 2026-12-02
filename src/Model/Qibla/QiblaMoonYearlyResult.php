<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\Qibla;

/** Port `QiblaMoonYearlyResult`. */
final class QiblaMoonYearlyResult
{
    public function __construct(
        /** @var list<QiblaMoonYearlyEvent> */
        public readonly array $data,
    ) {
    }
}
