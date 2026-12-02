<?php

namespace PersisLabs\PersisTimes\Tests;

use PHPUnit\Framework\TestCase;

/** README.md harus sama dengan output terbaru examples/NN-*.php (lihat scripts/examples.php). */
final class ExamplesTest extends TestCase
{
    public function testReadmeSinkronDenganExamples(): void
    {
        $cmd = [PHP_BINARY, dirname(__DIR__) . '/scripts/examples.php', '--check'];
        $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $out = stream_get_contents($pipes[1]);
        $err = stream_get_contents($pipes[2]);
        $code = proc_close($proc);
        self::assertSame(0, $code, $err . $out);
    }
}
