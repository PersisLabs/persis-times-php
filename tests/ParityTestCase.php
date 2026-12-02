<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Uji paritas: bandingkan hasil port PHP dengan fixture JSON yang dihasilkan package Dart `persis_times` asli
 * (https://github.com/PersisLabs/persis-times-fixtures, versi dipin di tests/fixtures.lock.json).
 */
abstract class ParityTestCase extends TestCase
{
    /**
     * Toleransi relatif default untuk angka. libm tiap OS bisa beda 1 ULP pada sin/cos/atan2;
     * setelah dijumlahkan ribuan suku VSOP/ELP selisihnya tetap ~1e-12.
     */
    public const REL_TOL = 1e-9;

    /** @return list<object{fn: string, args: list<mixed>, result: mixed}> */
    public static function loadFixture(string $area): array
    {
        $dir = getenv('PERSIS_TIMES_FIXTURES') ?: __DIR__ . '/fixtures';
        $file = "$dir/$area.json";
        if (!is_file($file)) {
            throw new \RuntimeException("Fixture $file tidak ada. Jalankan: composer fixtures:fetch");
        }
        // Objek JSON → stdClass, array JSON → list, agar objek dan array bisa dibedakan.
        return json_decode(file_get_contents($file), false, 512, JSON_THROW_ON_ERROR);
    }

    /** Argumen fixture → nilai PHP: "NaN"/"Infinity"/"-Infinity" → float, objek → array asosiatif. */
    public static function decodeArg(mixed $v): mixed
    {
        return match (true) {
            $v === 'NaN' => NAN,
            $v === 'Infinity' => INF,
            $v === '-Infinity' => -INF,
            is_array($v) => array_map(self::decodeArg(...), $v),
            $v instanceof \stdClass => array_map(self::decodeArg(...), get_object_vars($v)),
            default => $v,
        };
    }

    /** Ubah nilai PHP ke bentuk yang sama dengan normalisasi fixture Dart. */
    public static function norm(mixed $v): mixed
    {
        if (is_float($v)) {
            if (is_nan($v)) {
                return 'NaN';
            }
            if (is_infinite($v)) {
                return $v > 0 ? 'Infinity' : '-Infinity';
            }
            return $v;
        }
        if ($v instanceof \BackedEnum) {
            return $v->value;
        }
        if ($v instanceof \UnitEnum) {
            return $v->name;
        }
        if (is_array($v)) {
            if (array_is_list($v)) {
                return array_map(self::norm(...), $v);
            }
            $o = new \stdClass();
            foreach ($v as $k => $x) {
                $o->{(string) $k} = self::norm($x);
            }
            return $o;
        }
        if (is_object($v) && !$v instanceof \stdClass) {
            if (method_exists($v, 'toJson')) {
                return self::norm($v->toJson());
            }
            if (method_exists($v, 'toMap')) {
                return self::norm($v->toMap());
            }
            $props = get_object_vars($v);
            return self::norm($props === [] ? new \stdClass() : $props);
        }
        if ($v instanceof \stdClass) {
            $o = new \stdClass();
            foreach (get_object_vars($v) as $k => $x) {
                $o->{$k} = self::norm($x);
            }
            return $o;
        }
        return $v;
    }

    /** Bandingkan secara mendalam; angka memakai toleransi relatif. Melempar dengan path bila beda. */
    public static function assertCloseTo(
        mixed $actual,
        mixed $expected,
        string $path = '$',
        float $tol = self::REL_TOL
    ): void {
        $a = self::norm($actual);
        if ((is_int($expected) || is_float($expected)) && (is_int($a) || is_float($a))) {
            $scale = max(1.0, abs((float) $expected));
            if (abs($a - $expected) > $tol * $scale) {
                throw new \UnexpectedValueException("$path: " . self::show($a) . ' ≠ ' . self::show($expected)
                    . ' (selisih ' . abs($a - $expected) . ')');
            }
            return;
        }
        if (is_array($expected)) {
            if (!is_array($a) || count($a) !== count($expected)) {
                throw new \UnexpectedValueException("$path: panjang array beda ("
                    . (is_array($a) ? count($a) : get_debug_type($a)) . ' vs ' . count($expected) . ')');
            }
            foreach ($expected as $i => $e) {
                self::assertCloseTo($a[$i], $e, "{$path}[$i]", $tol);
            }
            return;
        }
        if ($expected instanceof \stdClass) {
            if (!$a instanceof \stdClass) {
                throw new \UnexpectedValueException("$path: " . self::show($a) . ' bukan objek');
            }
            foreach (get_object_vars($expected) as $k => $e) {
                self::assertCloseTo($a->{$k} ?? null, $e, "$path.$k", $tol);
            }
            return;
        }
        if ($a !== $expected) {
            throw new \UnexpectedValueException("$path: " . self::show($a) . ' ≠ ' . self::show($expected));
        }
    }

    /**
     * Ganti nilai di bawah key `$key` (rekursif) dengan penanda bila `$isDegenerate(nilai)`.
     * Untuk besaran yang tidak terdefinisi secara fisik dan sangat sensitif terhadap selisih 1 ULP libm.
     */
    public static function markDegenerate(
        string $key,
        callable $isDegenerate,
        string $marker = 'TIDAK_TERDEFINISI'
    ): \Closure {
        $walk = function (mixed $v) use (&$walk, $key, $isDegenerate, $marker): mixed {
            if (is_array($v)) {
                return array_map($walk, $v);
            }
            if ($v instanceof \stdClass) {
                $o = new \stdClass();
                foreach (get_object_vars($v) as $k => $x) {
                    $o->{$k} = $k === $key && (is_int($x) || is_float($x)) && $isDegenerate($x) ? $marker : $walk($x);
                }
                return $o;
            }
            return $v;
        };
        return $walk;
    }

    /**
     * Jalankan semua kasus fixture `$area` lewat `$dispatch(fn, args)` dan laporkan semua kegagalan sekaligus.
     * Kasus yang di Dart melempar exception (`{"error": ...}`) lolos bila port PHP juga melempar.
     */
    protected function runParity(
        string $area,
        callable $dispatch,
        float $tol = self::REL_TOL,
        ?callable $canonical = null
    ): void {
        $failures = [];
        $cases = self::loadFixture($area);
        foreach ($cases as $c) {
            $args = self::decodeArg($c->args);
            $label = $c->fn . '(' . json_encode($c->args, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) . ')';
            $expectsError = $c->result instanceof \stdClass && property_exists($c->result, 'error');
            try {
                try {
                    $actual = $dispatch($c->fn, $args);
                } catch (\Throwable $e) {
                    if ($expectsError) {
                        continue;
                    }
                    throw $e;
                }
                $expected = $c->result;
                if ($canonical !== null) {
                    $actual = $canonical(self::norm($actual));
                    $expected = $canonical($expected);
                }
                self::assertCloseTo($actual, $expected, $label, $tol);
            } catch (\Throwable $e) {
                $failures[] = ($e instanceof \UnexpectedValueException ? '' : get_class($e) . ' di ' . $label . ': ')
                    . $e->getMessage();
            }
        }
        self::assertNotEmpty($cases, "Fixture $area kosong");
        self::assertSame([], array_slice($failures, 0, 25), count($failures) . " dari " . count($cases)
            . " kasus $area gagal");
    }

    private static function show(mixed $v): string
    {
        return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_PARTIAL_OUTPUT_ON_ERROR)
            ?: get_debug_type($v);
    }
}
