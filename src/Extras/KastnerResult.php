<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

use PersisLabs\PersisTimes\Core\Dart;

/** Hasil perhitungan Kastner. */
final class KastnerResult
{
    public function __construct(
        public readonly KastnerMode $mode,
        public readonly string $namaBulan,
        public readonly int $thnH,
        /** Judul lokasi (sebelum tanggal). */
        public readonly string $lokasi,
        public readonly string $masehi,
        public readonly string $sunsetStr,
        /** @var list<int> Menit sejak ghurub (sumbu x). */
        public readonly array $menit,
        /** @var list<list<float>> Dm: `dm[0]` k = 0,2 (bersih); `dm[1]` k = 0,4 (moderat); `dm[2]` k = 0,6 (kotor). */
        public readonly array $dm,
        /** Menit akhir senja sipil / nautikal / astronomis (−1 = tidak tercapai). */
        public readonly int $twSipil,
        public readonly int $twNaut,
        public readonly int $twAstro,
        /** @var list<string> Jam pertama Dm ≥ ambang (per k), `-` bila tidak ada. */
        public readonly array $firstStr,
        /** @var list<string> Jam Dm maksimum (per k), `-` bila Dm maks < 0. */
        public readonly array $maxStr,
    ) {
    }

    /** CSV `Menit,Dm_Bersih,Dm_Moderat,Dm_Kotor` (8 desimal). */
    public function toCsv(): string
    {
        $sb = "Menit,Dm_Bersih,Dm_Moderat,Dm_Kotor\n";
        for ($i = 0; $i < count($this->menit); $i++) {
            $sb .= $this->menit[$i] . ',' . Dart::toFixed($this->dm[0][$i], 8) . ',' . Dart::toFixed(
                $this->dm[1][$i],
                8
            )
                . ',' . Dart::toFixed($this->dm[2][$i], 8) . "\n";
        }
        return $sb;
    }
}
