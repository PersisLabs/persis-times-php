<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\Qibla;

/** Port `QiblaDailyResult`. */
final class QiblaDailyResult
{
    public function __construct(
        /** @var list<QiblaDailyShadow> */
        public readonly array $data,
    ) {
    }
}
