<?php

namespace PersisLabs\PersisTimes\Tests;

use PersisLabs\PersisTimes\Core\Prayer\PrayerMethod;
use PersisLabs\PersisTimes\Core\Prayer\WaktuSalat;
use PersisLabs\PersisTimes\Model\Salat\SalatDailyResult;
use PersisLabs\PersisTimes\Model\Salat\SalatValue;
use PersisLabs\PersisTimes\Service\CalendarService;
use PersisLabs\PersisTimes\Service\MoonService;
use PersisLabs\PersisTimes\Service\SalatService;
use PersisLabs\PersisTimes\Service\SunService;

/**
 * Paritas PrayerMethod, WaktuSalat, SalatService, CalendarService, SunService, MoonService dengan Dart
 * (port dari test/salat.test.ts).
 */
final class SalatParityTest extends ParityTestCase
{
    // Serialisasi eksplisit, sama dengan generator/bin/gen_salat.dart di repo persis-times-fixtures.
    private static function pmJson(?PrayerMethod $p): array
    {
        return $p === null
            ? ['null' => true]
            : [
                'name' => $p->name,
                'hmSubuh' => $p->hmSubuh,
                'hmIsya' => $p->hmIsya,
                'isCustom' => $p->isCustom,
                'isyaMenitSetelahMagrib' => $p->isyaMenitSetelahMagrib,
                'isyaMenitSetelahMagribRamadan' => $p->isyaMenitSetelahMagribRamadan,
                'isyaBerbasisInterval' => $p->isyaBerbasisInterval(),
            ];
    }

    private static function svJson(SalatValue $v): array
    {
        return [
            'time' => $v->time,
            'status' => $v->status->value,
            'label' => $v->status->label(),
            'isNormal' => $v->isNormal(),
        ];
    }

    private static function dailyJson(SalatDailyResult $r): array
    {
        return array_map(self::svJson(...), get_object_vars($r));
    }

    /** Argumen metode di fixture: nama predefined atau `{custom: [nama, hmSubuh, hmIsya]}`. */
    private static function pm(mixed $spec): PrayerMethod
    {
        if (is_string($spec)) {
            return PrayerMethod::fromName($spec) ?? throw new \LogicException("metode tidak dikenal: $spec");
        }
        [$n, $s, $i] = $spec['custom'];
        return PrayerMethod::custom($n, $s, $i);
    }

    public function testSalat(): void
    {
        $ws = new WaktuSalat();
        $svc = new SalatService();
        $cal = new CalendarService();
        $sun = new SunService();
        $moon = new MoonService();

        $this->runParity('salat', function (string $fn, array $a) use ($ws, $svc, $cal, $sun, $moon) {
            switch ($fn) {
                case 'pm.predefined':
                    return array_map(self::pmJson(...), PrayerMethod::predefined());
                case 'pm.fromName':
                    return self::pmJson(PrayerMethod::fromName($a[0]));
                case 'pm.custom':
                    return self::pmJson(PrayerMethod::custom($a[0], $a[1], $a[2]));
                case 'ws.nisfuLail':
                    [$tg, $bl, $th, $lon, $lat, $el, $tz, $p] = $a;
                    return self::svJson($ws->nisfuLail(
                        $tg,
                        $bl,
                        $th,
                        $lon,
                        $lat,
                        $el,
                        $tz,
                        prayerMethod: self::pm($p)
                    ));
                case 'ws.ihtiyathShalat':
                    return $ws->ihtiyathShalat($a[0], $a[1]);
                case 'svc.waktuSalatHarian':
                    return self::dailyJson($svc->waktuSalatHarian(...['prayerMethod' =>
                        self::pm($a[0]['prayerMethod'])] + $a[0]));
                case 'svc.getSalatRange':
                    return $svc->getSalatRange(...['prayerMethod' => self::pm($a[0]['prayerMethod'])] + $a[0]);
                case 'cal.namaBulanHijriah':
                    return $cal->namaBulanHijriah;
                case 'sun.calculate':
                    return $sun->calculate(...$a[0]);
                case 'moon.calculate':
                    return $moon->calculate(...$a[0]);
            }
            [$o, $m] = explode('.', $fn, 2) + [1 => ''];
            if ($o === 'ws' && method_exists($ws, $m)) {
                return self::svJson($ws->{$m}(...$a));
            }
            if ($o === 'cal' && method_exists($cal, $m)) {
                return $cal->{$m}(...$a);
            }
            throw new \LogicException("fn tidak dikenal: $fn");
        });
    }
}
