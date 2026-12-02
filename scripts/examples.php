<?php

/**
 * Jalankan setiap examples/NN-*.php dan tulis kode + output aslinya ke README.md di antara penanda
 *   <!-- contoh:<nama-file> --> ... <!-- /contoh -->
 *
 *   composer examples                       # perbarui README.md
 *   php scripts/examples.php --check        # gagal bila README tidak sama dengan output terbaru
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$exDir = "$root/examples";
$readmePath = "$root/README.md";
$check = in_array('--check', $argv, true);

$files = array_values(array_filter(scandir($exDir), fn (string $f) => (bool) preg_match('/^\d+-.*\.php$/', $f)));
sort($files);

$run = function (string $file) use ($exDir, $root): string {
    $cmd = [PHP_BINARY, "$exDir/$file"];
    $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, ['TZ' => 'UTC'] + getenv());
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    if (proc_close($proc) !== 0) {
        throw new RuntimeException("$file gagal:\n$err");
    }
    return rtrim($out);
};

$block = fn (string $file): string => implode("\n", [
    "<!-- contoh:$file -->",
    '```php',
    rtrim(file_get_contents("$exDir/$file")),
    '```',
    '',
    'Hasil:',
    '',
    '```text',
    $run($file),
    '```',
    '<!-- /contoh -->',
]);

$readme = file_get_contents($readmePath);
$original = $readme;
foreach ($files as $file) {
    $re = '/<!-- contoh:' . preg_quote($file, '/') . ' -->[\s\S]*?<!-- \/contoh -->/';
    if (!preg_match($re, $readme)) {
        throw new RuntimeException("Penanda <!-- contoh:$file --> tidak ada di README.md");
    }
    $content = $block($file);
    $readme = preg_replace_callback($re, fn () => $content, $readme, 1);
}

if ($check) {
    if ($readme !== $original) {
        fwrite(STDERR, "README.md tidak sinkron dengan examples/. Jalankan: composer examples\n");
        exit(1);
    }
    echo 'README.md sinkron (' . count($files) . " contoh).\n";
} else {
    file_put_contents($readmePath, $readme);
    echo 'README.md diperbarui dari ' . count($files) . " contoh.\n";
}
