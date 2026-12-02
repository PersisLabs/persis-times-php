<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/** Mode pengamatan Kastner. */
enum KastnerMode: string
{
    case kasatMata = 'kasatMata';
    case binokular = 'binokular';
    case teleskop = 'teleskop';

    /** Label tampilan mode (`KastnerModeX.label`; TS `kastnerModeLabel`). */
    public function label(): string
    {
        return match ($this) {
            self::kasatMata => 'Kasat Mata',
            self::binokular => 'Binokular',
            self::teleskop => 'Teleskop',
        };
    }
}
