<?php

declare(strict_types=1);

namespace Componenta\Detector\Tests;

use Componenta\Detector\MimeMap;
use PHPUnit\Framework\Assert;

test('runtime catalog retains every source association and its declared order', function (): void {
    // The JSON is the source of truth; do not derive expected associations
    // from the generated PHP map under test.
    $raw = file_get_contents(dirname(__DIR__) . '/resources/mime-catalog.json');
    Assert::assertIsString($raw);
    $catalog = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
    $types = $catalog['types'];
    $expected = [];
    $reverse = [];
    foreach ($types as $mime => $record) {
        $extensions = $record['extensions'] ?? $types[$record['extensionAliasOf']]['extensions'];
        $expected[$mime] = $extensions;
        foreach ($extensions as $extension) {
            $reverse[$extension][] = $mime;
        }
    }

    Assert::assertNotEmpty($expected);
    Assert::assertSame($expected, MimeMap::getDefaultMap());
    $map = new MimeMap();
    Assert::assertSame(array_keys($expected), $map->getAllMimeTypes());
    Assert::assertSame(array_map(strval(...), array_keys($reverse)), $map->getAllExtensions());
    foreach ($expected as $mime => $extensions) {
        Assert::assertSame($extensions, $map->getExtensions($mime));
        Assert::assertSame($extensions[0] ?? null, $map->getExtension($mime));
    }
    foreach ($reverse as $extension => $types) {
        Assert::assertSame($types, $map->getMimeTypes((string) $extension));
        Assert::assertSame($types[0], $map->getMimeType((string) $extension));
    }
});
