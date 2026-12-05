<?php

declare(strict_types=1);

namespace PersisLabs\PersisTimes\Core\Prayer;

/**
 * Port `PrayerMethod` (persis_times/lib/src/core/prayer/prayer_method.dart).
 *
 * Metode bawaan TS (`static readonly`) → method statis yang mengembalikan instance tunggal
 * (PHP tidak mengizinkan `new` pada inisialisasi properti statis).
 */
final class PrayerMethod
{
    /** @var array<string, self> */
    private static array $instances = [];

    private function __construct(
        public readonly string $name,
        public readonly float $hmSubuh,
        public readonly float $hmIsya,
        public readonly bool $isCustom = false,
        /** Jika tidak null, Isya = Magrib + menit ini (hmIsya diabaikan). */
        public readonly ?float $isyaMenitSetelahMagrib = null,
        /** Jika tidak null, dipakai menggantikan nilai di atas saat bulan Ramadan. */
        public readonly ?float $isyaMenitSetelahMagribRamadan = null,
    ) {
    }

    /** True bila Isya dihitung dari interval setelah Magrib, bukan dari sudut. */
    public function isyaBerbasisInterval(): bool
    {
        return $this->isyaMenitSetelahMagrib !== null;
    }

    private static function once(string $key, \Closure $make): self
    {
        return self::$instances[$key] ??= $make();
    }

    // 🔹 Metode bawaan
    public static function persatuanIslam(): self
    {
        return self::once(__FUNCTION__, fn () => new self('Persatuan Islam', -20.0, -18.0));
    }

    public static function kemenagRI(): self
    {
        return self::once(__FUNCTION__, fn () => new self('Kemenag RI', -20.0, -18.0));
    }

    public static function nahdlatulUlama(): self
    {
        return self::once(__FUNCTION__, fn () => new self('Nahdlatul Ulama', -20.0, -18.0));
    }

    public static function muhammadiyah(): self
    {
        return self::once(__FUNCTION__, fn () => new self('Muhammadiyah', -18.0, -18.0));
    }

    public static function egyptianGeneralAuthority(): self
    {
        return self::once(__FUNCTION__, fn () => new self('Egyptian General Authority of Survey', -19.5, -17.5));
    }

    public static function islamicSocietyNorthAmerica(): self
    {
        return self::once(__FUNCTION__, fn () => new self('Islamic Society of North America', -18.0, -18.0));
    }

    /**
     * ISNA dengan sudut ketetapannya, Subuh −15° dan Isya −15° (juga dipakai praytimes.org dan Adhan).
     * Tidak termasuk `predefined()`: entri `islamicSocietyNorthAmerica()` (−18°/−18°) dipertahankan agar identik
     * dengan Dart.
     */
    public static function islamicSocietyNorthAmerica15(): self
    {
        return self::once(
            __FUNCTION__,
            fn () => new self('Islamic Society of North America (15°)', -15.0, -15.0),
        );
    }

    public static function muslimWorldLeague(): self
    {
        return self::once(__FUNCTION__, fn () => new self('Muslim World League', -18.0, -17.0));
    }

    public static function universityIslamicScienceKarachi(): self
    {
        return self::once(__FUNCTION__, fn () => new self('University of Islamic Science, Karachi', -18.0, -18.0));
    }

    /** Ummul Qura: Subuh -18.5°, Isya 90 menit (120 menit saat Ramadan) setelah Magrib. */
    public static function ummulQura(): self
    {
        return self::once(__FUNCTION__, fn () => new self(
            'Ummul Qura',
            -18.5,
            -18.0, // pengisi saja, tidak dipakai karena Isya berbasis interval
            isyaMenitSetelahMagrib: 90,
            isyaMenitSetelahMagribRamadan: 120,
        ));
    }

    /** Pabrik metode kustom. */
    public static function custom(string $name, float $hmSubuh, float $hmIsya): self
    {
        return new self($name, $hmSubuh, $hmIsya, isCustom: true);
    }

    /** Cari metode bawaan berdasarkan nama (tidak peka huruf besar/kecil). */
    public static function fromName(string $name): ?self
    {
        $lower = strtolower($name);
        foreach (self::predefined() as $method) {
            if (strtolower($method->name) === $lower) {
                return $method;
            }
        }
        return null;
    }

    /**
     * Daftar semua metode bawaan.
     *
     * @return list<self>
     */
    public static function predefined(): array
    {
        return [
            self::persatuanIslam(),
            self::kemenagRI(),
            self::nahdlatulUlama(),
            self::muhammadiyah(),
            self::egyptianGeneralAuthority(),
            self::islamicSocietyNorthAmerica(),
            self::muslimWorldLeague(),
            self::universityIslamicScienceKarachi(),
            self::ummulQura(),
        ];
    }
}
