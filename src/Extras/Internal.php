<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Extras;

/**
 * Port `extras/internal.ts`: helper internal modul `extras` — semantik Dart/JS tambahan yang tidak ada di
 * `Core\Dart` serta utilitas tanggal sipil (bebas zona waktu mesin: aritmetika hari murni, tanpa `DateTime`).
 */
final class Internal
{
    /**
     * Dart `num.clamp(lo, hi)`. Perhatikan: di Dart `NaN.clamp(lo, hi)` menghasilkan `hi`
     * (karena `NaN.compareTo(x) > 0`), berbeda dengan `Math.min(Math.max(...))` di JS yang menghasilkan NaN.
     * Tipe dipertahankan (int masuk → int keluar) agar bisa dipakai sebagai indeks.
     */
    public static function dclamp(float|int $x, float|int $lo, float|int $hi): float|int
    {
        if (is_float($lo) && is_nan($lo)) {
            return $lo;
        }
        if ($x < $lo) {
            return $lo;
        }
        if ($x > $hi || (is_float($x) && is_nan($x))) {
            return $hi;
        }
        return $x;
    }

    /** JS `Math.min(a, b)`: NaN bila salah satu NaN (PHP `min` tidak). */
    public static function jsMin(float $a, float $b): float
    {
        if (is_nan($a) || is_nan($b)) {
            return NAN;
        }
        return $a < $b ? $a : $b;
    }

    /** JS `Math.max(a, b)`: NaN bila salah satu NaN (PHP `max` tidak). */
    public static function jsMax(float $a, float $b): float
    {
        if (is_nan($a) || is_nan($b)) {
            return NAN;
        }
        return $a > $b ? $a : $b;
    }

    /** JS `Number.parseInt(s, 10)`: `null` (= NaN di JS) bila tidak diawali angka. `(int)` PHP memberi 0. */
    public static function parseInt(string $s): ?int
    {
        return preg_match('/^\s*([+-]?[0-9]+)/', $s, $m) === 1 ? (int) $m[1] : null;
    }

    /** JS `Number.parseFloat(s)`: NaN bila tidak diawali angka. `(float)` PHP memberi 0. */
    public static function parseFloat(string $s): float
    {
        if (preg_match('/^\s*([+-]?(?:[0-9]+\.?[0-9]*|\.[0-9]+)(?:[eE][+-]?[0-9]+)?)/', $s, $m) === 1) {
            return (float) $m[1];
        }
        if (preg_match('/^\s*([+-]?)Infinity/', $s, $m) === 1) {
            return $m[1] === '-' ? -INF : INF;
        }
        return NAN;
    }

    /** Hari sejak 1970-01-01 (proleptik Gregorian) untuk (y, m 1..12, d 1..31). Algoritme days_from_civil. */
    private static function daysFromCivil(int $y, int $m, int $d): int
    {
        $y -= $m <= 2 ? 1 : 0;
        $era = intdiv($y >= 0 ? $y : $y - 399, 400);
        $yoe = $y - $era * 400;
        $doy = intdiv(153 * ($m + ($m > 2 ? -3 : 9)) + 2, 5) + $d - 1;
        $doe = $yoe * 365 + intdiv($yoe, 4) - intdiv($yoe, 100) + $doy;
        return $era * 146097 + $doe - 719468;
    }

    /** Kebalikan {@see daysFromCivil()}. */
    private static function civilFromDays(int $z): TanggalSipil
    {
        $z += 719468;
        $era = intdiv($z >= 0 ? $z : $z - 146096, 146097);
        $doe = $z - $era * 146097;
        $yoe = intdiv($doe - intdiv($doe, 1460) + intdiv($doe, 36524) - intdiv($doe, 146096), 365);
        $y = $yoe + $era * 400;
        $doy = $doe - (365 * $yoe + intdiv($yoe, 4) - intdiv($yoe, 100));
        $mp = intdiv(5 * $doy + 2, 153);
        $d = $doy - intdiv(153 * $mp + 2, 5) + 1;
        $m = $mp + ($mp < 10 ? 3 : -9);
        return new TanggalSipil(tahun: $y + ($m <= 2 ? 1 : 0), bulan: $m, tanggal: $d);
    }

    /**
     * Hari sejak epoch dari tanggal sipil yang boleh di luar rentang (dinormalkan seperti `Date.UTC`/`DateTime` Dart).
     *
     */
    private static function hariSejakEpoch(int $tahun, int $bulan, int $tanggal): int
    {
        $m0 = $bulan - 1;
        $tahun += intdiv($m0 >= 0 ? $m0 : $m0 - 11, 12);
        $m0 = (($m0 % 12) + 12) % 12;
        return self::daysFromCivil($tahun, $m0 + 1, 1) + $tanggal - 1;
    }

    /** Normalisasi tanggal sipil (mis. 32 Januari → 1 Februari), setara konstruktor `DateTime(y, m, d)` Dart. */
    public static function normalisasiTanggal(int $tahun, int $bulan, int $tanggal): TanggalSipil
    {
        return self::civilFromDays(self::hariSejakEpoch($tahun, $bulan, $tanggal));
    }

    /** Tanggal sipil → CJDN (Chronological Julian Day Number; 1 Jan 1970 = 2440588). */
    public static function tanggalKeCjdn(int $tahun, int $bulan, int $tanggal): int
    {
        return self::hariSejakEpoch($tahun, $bulan, $tanggal) + 2440588;
    }

    /** CJDN → tanggal sipil. */
    public static function cjdnKeTanggalSipil(int|float $cjdn): TanggalSipil
    {
        return self::civilFromDays((int) $cjdn - 2440588);
    }

    /** Format seperti `DateTime(y, m, d).toIso8601String()` Dart: `yyyy-MM-ddT00:00:00.000`. */
    public static function isoTanggal(TanggalSipil $t): string
    {
        $p2 = static fn (int $n): string => str_pad((string) $n, 2, '0', STR_PAD_LEFT);
        $y = $t->tahun;
        // Dart: tahun 0..9999 → 4 digit; di luar itu bertanda dan 6 digit.
        $ys = $y >= 0 && $y <= 9999
            ? str_pad((string) $y, 4, '0', STR_PAD_LEFT)
            : ($y < 0 ? '-' : '+') . str_pad((string) abs($y), 6, '0', STR_PAD_LEFT);
        return $ys . '-' . $p2($t->bulan) . '-' . $p2($t->tanggal) . 'T00:00:00.000';
    }
}
