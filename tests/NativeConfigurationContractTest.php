<?php

declare(strict_types=1);

use Componenta\Detector\Exception\DetectorConfigurationException;
use Componenta\Detector\Exception\DetectorException;
use Componenta\Detector\FinfoDetector;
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

test('a configured but unavailable MIME database produces the detector configuration exception', function (): void {
    $previousMagic = getenv('MAGIC');
    $path = tempnam(sys_get_temp_dir(), 'mime-db-');
    Assert::assertIsString($path);
    $caller = static function (): never {
        throw new LogicException('Detector leaked a native warning.');
    };
    set_error_handler($caller, E_WARNING | E_NOTICE);
    try {
        putenv('MAGIC=' . $path . DIRECTORY_SEPARATOR . 'missing');
        expect(fn () => new FinfoDetector())
            ->toThrow(DetectorConfigurationException::class, 'Unable to initialize MIME detection.');

        $previousHandler = set_error_handler(static fn (): bool => true);
        restore_error_handler();
        Assert::assertSame($caller, $previousHandler);
    } finally {
        restore_error_handler();
        putenv($previousMagic === false ? 'MAGIC' : 'MAGIC=' . $previousMagic);
        unlink($path);
    }
});

test('configured native MIME rules distinguish a classification from an empty or invalid label', function (): void {
    $previousMagic = getenv('MAGIC');
    $path = tempnam(sys_get_temp_dir(), 'mime-db-');
    Assert::assertIsString($path);
    $rules = <<<'MAGIC'
    0 string fixture-invalid Invalid MIME label
    !:mime not-a-media-type
    0 string fixture-unknown Empty MIME label
    !:mime application/x-empty
    0 string fixture-visible Valid MIME label
    !:mime application/x-test-text
    MAGIC;
    try {
        Assert::assertSame(strlen($rules . "\n"), file_put_contents($path, $rules . "\n"));
        putenv('MAGIC=' . $path);
        $detector = new FinfoDetector();

        Assert::assertSame('application/x-test-text', $detector->detectMimeType('fixture-visible')?->value);
        Assert::assertNull($detector->detectMimeType('fixture-unknown'));
        expect(fn () => $detector->detectMimeType('fixture-invalid'))
            ->toThrow(DetectorException::class, 'The MIME detection backend returned an invalid media type.');
    } finally {
        putenv($previousMagic === false ? 'MAGIC' : 'MAGIC=' . $previousMagic);
        unlink($path);
    }
});

test('isolated Fileinfo availability and classifier failures keep their public exception types', function (): void {
    if (!function_exists('proc_open')) {
        $this->markTestSkipped('Subprocess support is required.');
    }
    $process = proc_open([PHP_BINARY, '-n', __DIR__ . '/fixtures/native-fileinfo-results.php'],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    Assert::assertIsResource($process);
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $status = proc_close($process);
    if ($status === 77) {
        $this->markTestSkipped('Fileinfo is compiled into this PHP binary.');
    }
    Assert::assertSame(0, $status, $stderr . $stdout);
    Assert::assertSame('', $stderr);
    Assert::assertSame("Native MIME failures classified.\n", $stdout);
});
