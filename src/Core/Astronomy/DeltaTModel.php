<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Core\Astronomy;

/**
 * Model ΔT yang dipakai `DynamicalTime` (TS `DeltaTModel`).
 *
 * - `persis` (bawaan): identik dengan Dart `persis_times` 1.0.47, termasuk salah ketik koefisiennya.
 * - `koreksi`: polinom Espenak–Meeus dengan koefisien NASA yang benar, ditambah observasi IERS 1973–2027.
 */
enum DeltaTModel: string
{
    case persis = 'persis';
    case koreksi = 'koreksi';
}
