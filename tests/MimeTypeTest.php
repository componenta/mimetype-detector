<?php

declare(strict_types=1);

namespace Componenta\Detector\Tests;

use Componenta\Detector\Exception\InvalidMimeTypeException;
use Componenta\Detector\MimeType;
use Componenta\Detector\MimeTypes\{Application, Audio, Font, Image, Message, Model, Multipart, Text, Video};
use PHPUnit\Framework\Assert;

test('parses type and quoted parameters', function (): void {
    $mime = new MimeType('Text/HTML; charset=UTF-8; name="a;b.txt"; boundary="a\"b"; 123=x');
    Assert::assertSame('text/html', $mime->value);
    Assert::assertSame('text', $mime->type);
    Assert::assertSame('html', $mime->subtype);
    Assert::assertSame('utf-8', $mime->charset);
    Assert::assertSame('a;b.txt', $mime->parameters->get('NAME'));
    Assert::assertSame('a"b', $mime->boundary);
    Assert::assertSame('x', $mime->parameters->get('123'));
    Assert::assertFalse($mime->parameters->isEmpty());
    Assert::assertSame('text/html', (string) $mime);
});

test('separates exact equality and ranges', function (): void {
    $mime = new MimeType('image/jpeg; x=1');
    Assert::assertTrue($mime->equals('IMAGE/JPEG'));
    Assert::assertTrue($mime->equals('image/jpeg; x=2'));
    Assert::assertFalse($mime->equals('image/*', '*/*'));
    Assert::assertTrue($mime->matches('image/*'));
    Assert::assertTrue($mime->matches('*/*'));
    Assert::assertTrue($mime->matches('IMAGE/JPEG'));
    Assert::assertFalse($mime->matches('video/*', '*/jpeg', 'image/*; q=1'));
    Assert::assertTrue($mime->isImage());
    Assert::assertTrue($mime->isMedia());
    Assert::assertFalse($mime->isText());
    Assert::assertFalse($mime->isFont());
    Assert::assertFalse((new MimeType('application/not-a-font'))->isFont());
    Assert::assertSame(Video::H264, (new MimeType('VIDEO/H264'))->toVideoEnum());
    Assert::assertSame(Application::Json, (new MimeType('application/json'))->toApplicationEnum());
});

test('validation and construction agree', function (): void {
    foreach (['text/html/other', 'text / html', 'image/*', '*/*', 'text/ht ml', "text/html\r\nX: y", 'text/html; broken', 'text/html; x="unclosed', 'text/html; x=1; X=2', 'text/html; x='] as $value) {
        Assert::assertFalse(MimeType::isValid($value), $value);
        Assert::assertNull(MimeType::tryCreate($value));
        try {
            new MimeType($value);
            Assert::fail('Expected InvalidMimeTypeException');
        } catch (InvalidMimeTypeException) {
            Assert::assertTrue(true);
        }
    }
    foreach (['application/vnd.api+json', 'text/plain; x="";', " \ttext/plain; ; charset=utf-8\t", 'model/gltf+json'] as $value) {
        Assert::assertTrue(MimeType::isValid($value), $value);
        Assert::assertInstanceOf(MimeType::class, MimeType::tryCreate($value));
    }
});

test('converts normalized concrete types and keeps uncatalogued subtypes in their category', function (\BackedEnum $case, string $classify, string $convert): void {
    $known = new MimeType(strtoupper($case->value) . '; x=1');
    $custom = new MimeType($known->type . '/x-unregistered-example');

    Assert::assertTrue($known->$classify());
    Assert::assertSame($case, $known->$convert());
    Assert::assertTrue($custom->$classify());
    Assert::assertNull($custom->$convert());
})->with([
    [Application::Json, 'isApplication', 'toApplicationEnum'],
    [Audio::Flac, 'isAudio', 'toAudioEnum'],
    [Font::Woff2, 'isFont', 'toFontEnum'],
    [Image::Png, 'isImage', 'toImageEnum'],
    [Message::Rfc822, 'isMessage', 'toMessageEnum'],
    [Model::GltfBinary, 'isModel', 'toModelEnum'],
    [Multipart::FormData, 'isMultipart', 'toMultipartEnum'],
    [Text::Plain, 'isText', 'toTextEnum'],
    [Video::Mp4, 'isVideo', 'toVideoEnum'],
]);

test('recognizes a registered legacy font without changing its top-level type', function (): void {
    $mime = new MimeType('APPLICATION/VND.MS-OPENTYPE');

    Assert::assertTrue($mime->isFont());
    Assert::assertTrue($mime->isApplication());
    Assert::assertSame(Font::VndMsOpentype, $mime->toFontEnum());
});
