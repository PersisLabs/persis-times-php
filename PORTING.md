# Panduan port PHP

Port PHP ini menerjemahkan **port TypeScript** `@persislabs/persis-times`
([PersisLabs/falak-libs/packages/persis-times/src](https://github.com/PersisLabs/falak-libs/tree/main/packages/persis-times/src)),
yang sudah terbukti identik dengan package Dart `persis_times` 1.0.47. Bila TS meragukan, sumber Dart asli ada di
`~/.pub-cache/hosted/pub.dev/persis_times-1.0.47/lib/src`. Kebenaran diuji lewat fixture paritas
[PersisLabs/persis-times-fixtures](https://github.com/PersisLabs/persis-times-fixtures).

**Aturan utama:** terjemahkan baris per baris. Jangan "merapikan" rumus: urutan operasi floating-point harus sama
supaya hasil identik. Jangan memperbaiki bug Dart; pertahankan dan pindahkan komentar `// CATATAN:` dari TS.

## Struktur

| TS (`src/...`) | PHP (`src/...`) | Namespace |
|---|---|---|
| `core/dart.ts` | `Core/Dart.php` | `PersisLabs\PersisTimes\Core` |
| `core/math/*.ts` | `Core/Math/*.php` | `...\Core\Math` |
| `core/astronomy/*.ts` | `Core/Astronomy/*.php` | `...\Core\Astronomy` |
| `core/prayer/*.ts`, `core/qibla/*.ts` | `Core/Prayer/*.php`, `Core/Qibla/*.php` | `...\Core\Prayer`, `...\Core\Qibla` |
| `model/<grup>/*.ts` | `Model/<Grup>/*.php` (grup PascalCase: `Sun`, `Moon`, `Salat`, `Qibla`, `AwalBulan`, `HelperEclipse`, `LunarEclipse`, `SolarEclipse`) | `...\Model\<Grup>` |
| `service/*.ts` | `Service/*.php` | `...\Service` |
| `extras/*.ts` | `Extras/*.php` | `...\Extras` |
| `data/*.ts` | `data/*.php` (di luar `src/`) via `Core\DataStore::get('MoonDataL101')` | – |

Satu class per file, nama file = nama class (PSR-4). Fungsi bebas TS → method `static` pada class
(mis. `extras/visibility-engine.ts` → `Extras\VisibilityEngine::qOdeh()`); konstanta modul → `const` class.
Nama class dan method **sama dengan TS/Dart** (camelCase).

Setiap file diawali `<?php`, baris kosong, `declare(strict_types=1);`, namespace, lalu `use`.
Target PHP **8.6+**: pakai constructor property promotion, `readonly` bila field tidak diubah, enum, named args,
`match`, tipe union. Tanpa dependency runtime (hanya ekstensi bawaan: tidak boleh `bcmath`, `gmp`, `mbstring`).

## API

- **Parameter opsional/bernama** (objek opsi di TS, `{optResult = "..."}: {...} = {}`) → parameter PHP dengan default,
  dipanggil dengan named args: TS `mf.dhhms(x, {secDecPlaces: 0})` → PHP `$mf->dhhms($x, secDecPlaces: 0)`.
  Urutan parameter = urutan field di TS.
- **Model berisi field saja** (TS `interface`) dan **class model** → `final class` dengan properti publik via
  constructor promotion (named args), tipe nullable `?float` untuk `number | null | undefined`. Getter TS → method
  biasa (`get foo()` → `foo(): T`). Bila TS punya `toJson()`/`toMap()`, port juga.
- **Enum TS** (union string / objek konstanta) → `enum X: string` dengan nilai = string TS/Dart.
- `undefined` dan `null` → `null`.
- Tipe angka: `float` untuk `number`, `int` hanya bila TS/Dart jelas int (indeks, hasil `Math.trunc` yang dipakai
  sebagai int, return Dart `int`). Parameter `float` menerima int (PHP melebarkan otomatis, juga di strict mode).

## Semantik angka: WAJIB

| TS | PHP | Catatan |
|---|---|---|
| `dmod(a, b)` | `Dart::mod($a, $b)` | **Jangan pernah** `%` untuk float (PHP memotong operand ke int) |
| `a % b` (remainder JS) | `fmod($a, $b)` | |
| `dround(x)` | `Dart::round($x)` | mengembalikan float |
| `idiv(a, b)` | `Dart::idiv($a, $b)` | |
| `Math.trunc(x)` | `Dart::trunc($x)` (float) atau `(int) $x` bila dipakai sebagai int | |
| `Math.floor/ceil` | `floor()/ceil()` | mengembalikan float |
| `Math.round(x)` | hampir tidak dipakai di TS; bila ada: `floor($x + 0.5)` | |
| `a / b` | `$a / $b`, **tetapi** `fdiv($a, $b)` bila `b` bisa 0 | PHP 8 melempar `DivisionByZeroError`; Dart/JS menghasilkan ±INF/NaN. Bila ragu, pakai `fdiv`. |
| `x.toFixed(n)` | `Dart::toFixed($x, $n)` | **jangan** `number_format`/`sprintf`/`round` |
| `dstr(x)` | `Dart::str($x)` | |
| `` `${x}` `` untuk number | `Dart::jsStr($x)` | **jangan** interpolasi float di string PHP (`"$x"` memakai 14 digit) |
| `` `${i}` `` untuk int pasti | `(string) $i` / interpolasi int | |
| `Number.parseFloat(s)` / `parseInt(s, 10)` | `(float) $s` / `(int) $s` | |
| `Number.isFinite(x)` / `isFiniteNum` | `is_finite($x)` (atau `Dart::isFiniteNum($x)` untuk nullable) | |
| `Number.isNaN(x)` | `is_nan($x)` | |
| `Math.PI`, `Math.sin` ... | `M_PI`, `sin` ... | |
| `Math.pow(a, b)`, `a ** b` | `$a ** $b` | |
| `Math.sign(x)` | `$x <=> 0` (int) atau `($x > 0 ? 1.0 : ($x < 0 ? -1.0 : 0.0))` | |
| `Math.min/max` | `min/max` | dengan NaN berbeda! JS mengembalikan NaN; PHP tidak. Bila operand bisa NaN, tulis eksplisit. |
| `Math.hypot(a, b)` | `hypot($a, $b)` | |
| `Infinity`, `NaN` | `INF`, `NAN` | |
| `Number.MAX_VALUE` | `PHP_FLOAT_MAX` | |

## String & array

- `s.toUpperCase()` → `strtoupper`, `replaceAll(a, b)` → `str_replace`, `padStart(n, c)` → `str_pad($s, $n, $c, STR_PAD_LEFT)`
  (hanya untuk teks ASCII; `str_pad` menghitung byte), `trim` → `trim`.
- Simbol `°`, `’`, `”` adalah UTF-8; salin apa adanya.
- **Array PHP bersifat nilai (disalin saat di-assign/dioper).** Bila TS memodifikasi array milik objek/argumen,
  gunakan referensi (`&$arr`) atau simpan di properti objek. Objek PHP dioper sebagai handle (seperti JS).
- `arr.push(x)` → `$arr[] = $x`, `arr.length` → `count($arr)`, `map/filter` → `array_map`/`array_values(array_filter(...))`,
  `sort((a, b) => ...)` → `usort` (stabil di PHP 8).
- `Date`/`Date.UTC` → `gmmktime`/`DateTimeImmutable` dengan zona UTC secara eksplisit; jangan bergantung pada zona
  waktu default PHP.

## Uji paritas

- `composer fixtures:fetch` mengunduh fixture yang dipin di `tests/fixtures.lock.json` ke `tests/fixtures/`.
- Setiap area punya `tests/<Area>ParityTest.php` yang memperluas `ParityTestCase` dan memanggil
  `$this->runParity('area', fn (string $fn, array $a) => match ($fn) { ... })`. Terjemahkan `dispatch` dari
  `test/<area>.test.ts` di TS, termasuk serialisasi eksplisitnya.
- Perbandingan: angka toleransi relatif 1e-9; string/bool/null persis; objek: setiap kunci fixture harus ada.
  Objek PHP dinormalisasi lewat `toJson()`/`toMap()` bila ada, selain itu properti publiknya; enum → nilainya.
- Contoh lengkap: `src/Core/Math/MathFunction.php`, `src/Core/Astronomy/JulianDay.php` + `tests/BaseParityTest.php`.
- Jalankan: `vendor/bin/phpunit --filter Base`.
