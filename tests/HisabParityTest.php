<?php

namespace PersisLabs\PersisTimes\Tests;

use PersisLabs\PersisTimes\Core\Qibla\ArahKiblat;
use PersisLabs\PersisTimes\Service\HisabAwalBulanService;
use PersisLabs\PersisTimes\Service\PetaVisibilitasService;
use PersisLabs\PersisTimes\Service\QiblaService;

/**
 * Paritas ArahKiblat, QiblaService, HisabAwalBulanService, PetaVisibilitasService dengan Dart (port dari
 * test/hisab.test.ts).
 */
final class HisabParityTest extends ParityTestCase
{
    public function testHisab(): void
    {
        $objs = [
            'ak' => new ArahKiblat(),
            'qs' => new QiblaService(),
            'hs' => new HisabAwalBulanService(),
            'pv' => new PetaVisibilitasService(),
        ];
        // ArahKiblat memakai parameter posisi; service memakai satu objek opsi (parameter bernama Dart) di args[0],
        // yang di PHP diteruskan sebagai named args.
        $this->runParity('hisab', function (string $fn, array $a) use ($objs) {
            [$o, $m] = explode('.', $fn, 2) + [1 => ''];
            $obj = $objs[$o] ?? null;
            if ($obj === null || !method_exists($obj, $m)) {
                throw new \LogicException("fn tidak dikenal: $fn");
            }
            if ($o !== 'ak' && count($a) === 1 && is_array($a[0]) && !array_is_list($a[0])) {
                return $obj->{$m}(...$a[0]);
            }
            return $obj->{$m}(...$a);
        });
    }
}
