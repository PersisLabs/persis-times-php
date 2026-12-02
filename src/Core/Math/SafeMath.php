<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Core\Math;

/** Port `SafeMath` (persis_times/lib/src/core/math/safe_math.dart). */
final class SafeMath
{
    public static function sqrt(float $value): float
    {
        if ($value < 0 || !is_finite($value)) {
            return 0.0;
        }
        return sqrt($value);
    }

    public static function asin(float $value): float
    {
        if (!is_finite($value)) {
            return 0.0;
        }
        if ($value > 1.0) {
            $value = 1.0;
        }
        if ($value < -1.0) {
            $value = -1.0;
        }
        return asin($value);
    }

    public static function acos(float $value): float
    {
        if (!is_finite($value)) {
            return 0.0;
        }
        if ($value > 1.0) {
            $value = 1.0;
        }
        if ($value < -1.0) {
            $value = -1.0;
        }
        return acos($value);
    }

    public static function safeDiv(float $a, float $b, float $fallback = 0.0): float
    {
        if (!is_finite($a) || !is_finite($b) || $b == 0) {
            return $fallback;
        }
        $result = $a / $b;
        return is_finite($result) ? $result : $fallback;
    }

    public static function clamp(float $value, float $min, float $max): float
    {
        if (!is_finite($value)) {
            return $min;
        }
        return $value < $min ? $min : ($value > $max ? $max : $value);
    }

    public static function isValid(float|int|null $value): bool
    {
        return $value !== null && is_finite((float) $value);
    }
}
