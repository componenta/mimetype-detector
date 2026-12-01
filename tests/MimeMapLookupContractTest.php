<?php

declare(strict_types=1);

namespace Componenta\Detector\Tests;

use Componenta\Detector\MimeMap;
use Componenta\Mime\Exception\InvalidMimeTypeException;
use PHPUnit\Framework\Assert;

test('registered types without extensions remain distinguishable from absent types', function (): void {
    $map = (new MimeMap())->setMap([
        'image/x-empty' => [],
        'image/jpeg' => ['jpg', 'jpeg'],
        'application/x-photo' => ['jpg'],
        'image/png' => ['png'],
    ]);

    Assert::assertTrue($map->hasMimeType('IMAGE/X-EMPTY; note="value"'));
    Assert::assertFalse($map->hasMimeType('image/x-unknown'));
    Assert::assertFalse($map->hasMimeType('image/*'));
    Assert::assertSame([], $map->getExtensions('image/x-empty'));
    Assert::assertNull($map->getExtension('image/x-empty'));
    Assert::assertSame([], $map->getExtensions('image/png; invalid='));
    Assert::assertSame(['image/jpeg', 'application/x-photo'], $map->getMimeTypes('.JPG'));
    Assert::assertTrue($map->isValidExtension('IMAGE/JPEG; x=1', '.JPEG'));
    Assert::assertFalse($map->isValidExtension('image/png', 'jpg'));
    Assert::assertFalse($map->isValidExtension('image/*', 'jpg'));
    Assert::assertFalse($map->isValidExtension('image/jpeg', '../jpg'));
    Assert::assertFalse($map->hasExtension(''));
    Assert::assertFalse($map->hasExtension('unknown'));

    Assert::assertSame([
        'image/x-empty' => [],
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
    ], $map->getMimeTypesByCategory(" \tIMAGE\t "));
    Assert::assertSame(['application/x-photo' => ['jpg']], $map->getMimeTypesByCategory('application'));
    Assert::assertSame([], $map->getMimeTypesByCategory('imag'));
    Assert::assertSame([], $map->getMimeTypesByCategory('image/jpeg'));
    Assert::assertSame(['jpg', 'jpeg', 'png'], $map->getAllExtensions());
});

test('invalid bulk changes leave both mapping directions intact', function (array $invalid, ?string $expectedMessage = null): void {
    $map = (new MimeMap())->setMap(['image/png' => ['png'], 'image/jpeg' => ['jpg']]);
    Assert::assertSame('image/png', $map->getMimeType('png'));

    foreach (['extend', 'setMap'] as $operation) {
        try {
            $map->$operation($invalid);
            Assert::fail('Invalid mapping was accepted.');
        } catch (\InvalidArgumentException $exception) {
            if ($expectedMessage !== null) {
                Assert::assertSame($expectedMessage, $exception->getMessage());
            }
            Assert::assertSame(['image/png', 'image/jpeg'], $map->getAllMimeTypes());
            Assert::assertSame(['png', 'jpg'], $map->getAllExtensions());
            Assert::assertSame('image/jpeg', $map->getMimeType('jpg'));
            Assert::assertSame(['image/png' => ['png'], 'image/jpeg' => ['jpg']], $map->getMimeTypesByCategory('image'));
        }
    }
})->with([
    'non-string media type' => [[0 => ['bin']]],
    'non-list' => [['text/plain' => ['preferred' => 'txt']]],
    'duplicate normalized type' => [
        ['image/png' => ['png'], 'IMAGE/PNG; charset=utf-8' => ['other']],
        'Duplicate normalized MIME type.',
    ],
    'non-string extension' => [['text/plain' => [1]]],
]);

test('remove is atomic when a later media type is invalid', function (): void {
    $map = (new MimeMap())->setMap(['image/png' => ['png'], 'image/jpeg' => ['jpg']]);
    Assert::assertSame('image/png', $map->getMimeType('png'));

    try {
        $map->remove('IMAGE/PNG', 'image/*');
        Assert::fail('Invalid removal was accepted.');
    } catch (InvalidMimeTypeException) {
        Assert::assertSame(['image/png', 'image/jpeg'], $map->getAllMimeTypes());
        Assert::assertSame('image/png', $map->getMimeType('png'));
        Assert::assertSame(['png'], $map->getExtensions('image/png'));
    }
});

test('returned lookup arrays and caller input references cannot mutate the map', function (): void {
    $suffix = 'first';
    $map = (new MimeMap())->setMap(['image/x-example' => [&$suffix, 'second']]);
    $suffix = 'changed';
    $forward = $map->getExtensions('image/x-example');
    $forward[0] = 'external';
    $reverse = $map->getMimeTypes('first');
    $reverse[] = 'text/plain';

    Assert::assertSame(['first', 'second'], $map->getExtensions('image/x-example'));
    Assert::assertSame(['image/x-example'], $map->getMimeTypes('first'));
    Assert::assertFalse($map->hasExtension('changed'));
    Assert::assertFalse($map->hasExtension('external'));

    $map->extend(['image/x-example' => ['second', 'third']]);
    Assert::assertSame(['first', 'second', 'third'], $map->getExtensions('image/x-example'));
    $map->extend(['image/x-example' => []], override: true);
    Assert::assertTrue($map->hasMimeType('image/x-example'));
    Assert::assertSame([], $map->getMimeTypes('first'));
    Assert::assertSame([], $map->getAllExtensions());
});
