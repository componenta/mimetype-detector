<?php

declare(strict_types=1);

use PHPUnit\Framework\Assert;

test('unavailable diagnostic handlers fail detector construction before changing application state', function (string $disabled): void {
    if (!function_exists('proc_open')) {
        $this->markTestSkipped('Subprocess support is required.');
    }
    $process = proc_open([
        PHP_BINARY, '-d', 'disable_functions=' . $disabled,
        __DIR__ . '/fixtures/disabled-native-handler.php', $disabled,
    ], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    Assert::assertIsResource($process);
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    Assert::assertSame(0, proc_close($process), (string) $stderr);
    Assert::assertSame('', $stderr);
    Assert::assertSame("Unavailable diagnostic capability classified.\n", $stdout);
})->with(['set_error_handler', 'restore_error_handler']);
