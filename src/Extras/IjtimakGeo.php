<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Hasil {@see VisibilityEngine::preHitungIjtimak()} (TS: `{jdIjtimak, deltaT}`). */
final class IjtimakGeo
{
    public function __construct(
        public readonly float $jdIjtimak,
        public readonly float $deltaT,
    ) {
    }
}
