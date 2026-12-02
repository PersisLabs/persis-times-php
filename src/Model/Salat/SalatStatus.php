<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Model\Salat;

/** Port `SalatStatus` (persis_times/lib/src/model/salat/salat_status.dart). */
enum SalatStatus: string
{
    /** Waktu terhitung normal. */
    case normal = 'normal';
    /** Matahari selalu di atas ufuk (tidak terbenam/terbit). */
    case up = 'up';
    /** Matahari selalu di bawah ufuk. */
    case down = 'down';
    /** Langit tidak pernah cukup gelap (fajar/syafak tidak hilang). */
    case bright = 'bright';
    /** Matahari tidak pernah mencapai ketinggian yang diminta (selalu gelap). */
    case dark = 'dark';
    /** Tidak dapat dihitung karena waktu acuannya tidak normal. */
    case invalid = 'invalid';

    /** Port extension `SalatStatusExtension.label` (TS `salatStatusLabel`) — hanya nama enum. */
    public function label(): string
    {
        return $this->value;
    }
}
