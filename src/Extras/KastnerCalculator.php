<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Alias kompatibel dengan nama Dart `KastnerCalculator.hitung` / `kastnerRun` (lihat {@see Kastner}). */
final class KastnerCalculator
{
    public const AMBANG_DM = Kastner::KASTNER_AMBANG_DM;

    /** @throws StateError bila Matahari tidak terbenam pada tanggal/lokasi itu. */
    public static function hitung(KastnerInput $inp): KastnerResult
    {
        return Kastner::hitungKastner($inp);
    }
}
