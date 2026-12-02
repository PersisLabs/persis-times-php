<?php

/**
 * Unduh fixture paritas dari rilis PersisLabs/persis-times-fixtures sesuai tests/fixtures.lock.json,
 * verifikasi sha256, lalu ekstrak ke tests/fixtures/. Dilewati bila versi yang sama sudah terpasang.
 *
 *   composer fixtures:fetch               # unduh bila belum ada / versi berubah
 *   php scripts/fetch-fixtures.php --force
 *
 * Untuk memakai fixture lokal, set PERSIS_TIMES_FIXTURES=<folder berisi *.json> dan lewati script ini.
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$lock = json_decode(file_get_contents("$root/tests/fixtures.lock.json"), true, flags: JSON_THROW_ON_ERROR);
$outDir = "$root/tests/fixtures";
$marker = "$outDir/.version";
$want = "{$lock['version']} {$lock['sha256']}";

if (!in_array('--force', $argv, true) && is_file($marker) && trim(file_get_contents($marker)) === $want) {
    echo "Fixture {$lock['version']} sudah terpasang di tests/fixtures.\n";
    exit(0);
}

$url = "https://github.com/{$lock['repo']}/releases/download/{$lock['version']}/{$lock['asset']}";
echo "Mengunduh $url\n";
$ctx = stream_context_create(['http' => ['follow_location' => 1, 'user_agent' => 'persis-times-php-fixtures',
    'timeout' => 60]]);
$data = @file_get_contents($url, false, $ctx);
if ($data === false) {
    fwrite(STDERR, "Gagal mengunduh fixture dari $url\n");
    exit(1);
}

$sha = hash('sha256', $data);
if ($sha !== $lock['sha256']) {
    fwrite(STDERR, "sha256 tidak cocok: $sha ≠ {$lock['sha256']} (tests/fixtures.lock.json)\n");
    exit(1);
}

if (is_dir($outDir)) {
    foreach (glob("$outDir/{,.}*", GLOB_BRACE) as $f) {
        if (is_file($f)) {
            unlink($f);
        }
    }
} else {
    mkdir($outDir, 0777, true);
}
// Ekstrak tar.gz secara langsung (format ustar: header 512 byte, isi dipad ke kelipatan 512).
$tar = gzdecode($data);
if ($tar === false) {
    fwrite(STDERR, "Arsip fixture bukan gzip yang valid\n");
    exit(1);
}
$written = 0;
for ($off = 0; $off + 512 <= strlen($tar);) {
    $header = substr($tar, $off, 512);
    if (trim($header, "\0") === '') {
        break; // blok kosong = akhir arsip
    }
    $name = rtrim(substr($header, 0, 100), "\0");
    $size = octdec(trim(substr($header, 124, 12), "\0 "));
    $type = $header[156];
    $off += 512;
    $base = basename($name);
    if (($type === '0' || $type === "\0") && preg_match('/^[\w.-]+\.json$/', $base)) {
        file_put_contents("$outDir/$base", substr($tar, $off, $size));
        $written++;
    }
    $off += (int) ceil($size / 512) * 512;
}
if ($written === 0) {
    fwrite(STDERR, "Tidak ada file JSON di arsip fixture\n");
    exit(1);
}

$manifest = json_decode(file_get_contents("$outDir/manifest.json"), true, flags: JSON_THROW_ON_ERROR);
file_put_contents($marker, "$want\n");
echo "Fixture {$lock['version']} (persis_times {$manifest['source']['version']}, "
    . "{$manifest['totalCases']} kasus) → tests/fixtures/\n";
