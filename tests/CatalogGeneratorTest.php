<?php

declare(strict_types=1);

namespace Componenta\Detector\Tests;

use PHPUnit\Framework\Assert;

test('catalog generation rejects invalid records without changing generated sources', function (string $lineEnding): void {
    $root = dirname(__DIR__);
    $tmp = sys_get_temp_dir() . '/mime-catalog-' . bin2hex(random_bytes(8));
    $paths = [
        'scripts/generate-catalog.php',
        'src/Internal/DefaultMimeMap.php',
    ];

    $run = static function (string $directory, bool $check = false): array {
        $command = [PHP_BINARY, $directory . '/scripts/generate-catalog.php'];
        if ($check) {
            $command[] = '--check';
        }
        $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        Assert::assertIsResource($process);
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $stdout . $stderr];
    };

    try {
        foreach ($paths as $path) {
            $directory = dirname($tmp . '/' . $path);
            if (!is_dir($directory)) {
                mkdir($directory, 0700, true);
            }
            Assert::assertTrue(copy($root . '/' . $path, $tmp . '/' . $path));
        }
        mkdir($tmp . '/vendor', 0700, true);
        file_put_contents($tmp . '/vendor/autoload.php', '<?php require ' . var_export($root . '/vendor/autoload.php', true) . ';');
        mkdir($tmp . '/resources', 0700, true);
        $catalog = json_decode(file_get_contents($root . '/resources/mime-catalog.json'), true, flags: JSON_THROW_ON_ERROR);
        $writeCatalog = static function (array $data) use ($tmp): void {
            file_put_contents($tmp . '/resources/mime-catalog.json', json_encode($data, JSON_THROW_ON_ERROR));
        };
        $writeCatalog($catalog);
        $generated = ['src/Internal/DefaultMimeMap.php'];
        foreach ($generated as $path) {
            $file = $tmp . '/' . $path;
            $content = file_get_contents($file);
            Assert::assertIsString($content);
            $normalized = str_replace("\r\n", "\n", $content);
            file_put_contents($file, str_replace("\n", $lineEnding, $normalized));
        }
        Assert::assertSame([0, ''], $run($tmp, check: true));

        $hashes = static fn (): array => array_map(static fn (string $p): string => hash_file('sha256', $tmp . '/' . $p), $generated);
        $before = $hashes();
        Assert::assertSame([0, ''], $run($tmp));
        Assert::assertSame($before, $hashes());

        $invalidCases = [
            'malformed record' => ['text/x-invalid' => 'not an object'],
            'unknown property' => ['text/x-invalid' => ['extension' => ['bad']]],
            'null extension list' => ['text/x-invalid' => ['extensions' => null]],
            'invalid extension' => ['text/x-invalid' => ['extensions' => [[]]]],
            'duplicate extension' => ['video/x-invalid' => ['extensions' => ['bad', 'bad']]],
            'unknown alias target' => ['text/x-invalid' => ['extensionAliasOf' => 'text/x-unregistered']],
        ];
        foreach ($invalidCases as $label => $entries) {
            $modified = $catalog;
            // Ensure generation would change the map if it wrote prematurely.
            $modified['types']['image/jpeg']['extensions'] = ['jpeg', 'jpg'];
            foreach ($entries as $mime => $record) {
                $modified['types'][$mime] = $record;
            }
            $writeCatalog($modified);
            [$exit, $output] = $run($tmp);
            Assert::assertNotSame(0, $exit, $label . ': ' . $output);
            Assert::assertSame($before, $hashes(), $label);
        }

        $modified = $catalog;
        $modified['types'] = ['image/x-early-alias' => ['extensionAliasOf' => 'image/jpeg']] + $modified['types'];
        $writeCatalog($modified);
        [$exit, $output] = $run($tmp);
        Assert::assertNotSame(0, $exit);
        Assert::assertStringContainsString('Extension alias must follow its canonical type', $output);
        Assert::assertSame($before, $hashes());
    } finally {
        if (is_dir($tmp)) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($tmp, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($iterator as $item) {
                if ($item->isDir()) {
                    rmdir($item->getPathname());
                } else {
                    unlink($item->getPathname());
                }
            }
            rmdir($tmp);
        }
    }
})->with(['LF' => ["\n"], 'CRLF' => ["\r\n"]]);
