<?php

/**
 * Konversi tabel koefisien VSOP87D & ELPMPP02 dari package Dart `persis_times` (lib/src/data/*.dart)
 * menjadi file PHP di data/ yang mengembalikan array (dimuat lewat DataStore::get() saat pertama dipakai).
 *
 *   php scripts/convert-data.php [path/ke/persis_times-x.y.z]
 *   Default: ~/.pub-cache/hosted/pub.dev/persis_times-1.0.47
 *
 * Literal angka disalin apa adanya dari sumber Dart, sehingga PHP mem-parse double yang sama persis.
 */

declare(strict_types=1);

$pkg = $argv[1] ?? getenv('HOME') . '/.pub-cache/hosted/pub.dev/persis_times-1.0.47';
$srcDir = "$pkg/lib/src/data";
$outDir = __DIR__ . '/../data';
if (!is_dir($srcDir)) {
    fwrite(
        STDERR,
        "Folder data Dart tidak ada: $srcDir "
        . "(jalankan `dart pub get` pada proyek yang memakai persis_times)\n"
    );
    exit(1);
}

$files = glob("$srcDir/*.dart");
sort($files);
$count = 0;
foreach ($files as $file) {
    $dart = file_get_contents($file);
    if (!preg_match('/class\s+(\w+)\s*\{/', $dart, $m)) {
        throw new RuntimeException("Format tidak dikenali: $file");
    }
    $class = $m[1];
    preg_match_all(
        '/static\s+const\s+List<List<double>>\s+(\w+)\s*=\s*(\[[\s\S]*?\]);/',
        $dart,
        $fields,
        PREG_SET_ORDER
    );
    if (!$fields) {
        throw new RuntimeException("Tidak ada tabel di $file");
    }
    $out = "<?php\n\n// AUTO-GENERATED oleh scripts/convert-data.php dari persis_times/lib/src/data/" . basename($file)
        . ". Jangan diedit manual.\n\nreturn [\n";
    foreach ($fields as [, $name, $literal]) {
        // Literal Dart `[[a, b], ...]` (boleh ada trailing comma): ambil baris per baris tanpa mengubah teks angka.
        preg_match_all('/\[([^\[\]]+)\]/', $literal, $rows);
        $out .= "    '$name' => [\n";
        foreach ($rows[1] as $row) {
            $nums = array_values(array_filter(array_map('trim', explode(',', $row)), fn ($v) => $v !== ''));
            foreach ($nums as $v) {
                if (!preg_match('/^-?\d+(\.\d+)?([eE][-+]?\d+)?$/', $v)) {
                    throw new RuntimeException("Literal tidak valid di $file: $v");
                }
            }
            $out .= '        [' . implode(', ', $nums) . "],\n";
        }
        $out .= "    ],\n";
    }
    $out .= "];\n";
    file_put_contents("$outDir/$class.php", $out);
    $count++;
}
echo "$count file data dikonversi ke data/\n";
