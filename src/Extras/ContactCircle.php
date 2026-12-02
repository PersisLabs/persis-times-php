<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Satu lingkaran kontak gerhana Bulan (`ContactCircle`). */
final class ContactCircle
{
    public function __construct(
        /** `p1`, `u1`, `u2`, `mx`, `u3`, `u4`, `p4`. */
        public readonly string $key,
        /** @var list<TitikPeta> */
        public readonly array $points,
    ) {
    }
}
