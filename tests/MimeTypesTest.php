<?php

declare(strict_types=1);

namespace Componenta\Detector\Tests;

use Componenta\Detector\MimeTypes\{Application, Audio, Font, Image, Message, Model, Multipart, Text, Video};
use PHPUnit\Framework\Assert;

test('every enum has unique canonical values and round trips', function (): void {
    foreach ([Application::class, Audio::class, Font::class, Image::class, Message::class, Model::class, Multipart::class, Text::class, Video::class] as $enum) {
        Assert::assertSame(array_column($enum::cases(), 'value'), $enum::values());
        $values = [];
        foreach ($enum::cases() as $case) {
            Assert::assertSame(strtolower($case->value), $case->value);
            Assert::assertArrayNotHasKey($case->value, $values);
            Assert::assertSame($case, $enum::from($case->value));
            Assert::assertSame($case, $enum::tryFrom($case->value));
            $values[$case->value] = true;
        }
    }
});

test('aliases refer to canonical cases', function (): void {
    Assert::assertSame(Application::Pkcs12, Application::XPkcs12);
    Assert::assertSame(Audio::XApe, Audio::XMonkeysAudio);
    Assert::assertSame(Audio::XTta, Audio::Tta);
    Assert::assertSame(Video::Asf, Video::MsAsf);
    Assert::assertSame(Text::VndIptc, Text::VndIptcAnpa);
});

test('classifies concrete media type names without depending on value objects', function (): void {
    Assert::assertTrue(Image::isImage('IMAGE/PNG; x=1'));
    Assert::assertFalse(Image::isImage('image/*'));
    Assert::assertFalse(Image::isImage('image/'));
    Assert::assertTrue(Audio::isAudio('Audio/L16'));
    Assert::assertTrue(Video::isVideo('video/H264'));
    Assert::assertTrue(Font::isFont('application/x-font-ttf'));
    Assert::assertFalse(Font::isFont('application/not-a-font'));
    Assert::assertFalse(Application::isApplication('application/invalid; x='));
    Assert::assertTrue(Text::isText('text/plain'));
    Assert::assertTrue(Message::isMessage('message/CPIM'));
    Assert::assertTrue(Model::isModel('model/JT'));
    Assert::assertTrue(Multipart::isMultipart('multipart/form-data; boundary=abc'));
});

test('recognizes legacy font and text labels observed in fileinfo', function (): void {
    Assert::assertTrue(Font::isFont('application/vnd.ms-opentype'));
    Assert::assertSame(Font::VndMsOpentype, Font::from('application/vnd.ms-opentype'));
    Assert::assertSame(Text::Rtf, Text::from('text/rtf'));
    Assert::assertSame(Text::XScriptPython, Text::from('text/x-script.python'));
});

test('curated format families expose ordered lists with their representative formats', function (string $enum, string $method, \BackedEnum $example): void {
    $formats = $enum::$method();

    Assert::assertTrue(array_is_list($formats));
    Assert::assertContains($example, $formats);
    $values = [];
    foreach ($formats as $format) {
        Assert::assertInstanceOf($enum, $format);
        Assert::assertArrayNotHasKey($format->value, $values);
        $values[$format->value] = true;
    }
})->with([
    [Application::class, 'archives', Application::Zip],
    [Application::class, 'documents', Application::Pdf],
    [Application::class, 'data', Application::Json],
    [Audio::class, 'common', Audio::Mp3],
    [Audio::class, 'lossless', Audio::Flac],
    [Audio::class, 'commonWebFormats', Audio::Ogg],
    [Font::class, 'commonWebFormats', Font::Woff2],
    [Image::class, 'common', Image::Jpeg],
    [Image::class, 'commonWebFormats', Image::Webp],
    [Message::class, 'email', Message::Rfc822],
    [Model::class, 'common', Model::GltfBinary],
    [Model::class, 'commonWebFormats', Model::GltfBinary],
    [Model::class, 'printing3d', Model::ThreeMf],
    [Multipart::class, 'common', Multipart::FormData],
    [Text::class, 'programming', Text::Php],
    [Text::class, 'web', Text::Html],
    [Text::class, 'data', Text::Csv],
    [Text::class, 'markup', Text::Markdown],
    [Video::class, 'common', Video::Mp4],
    [Video::class, 'commonWebFormats', Video::Mp4],
    [Video::class, 'streaming', Video::VndAppleMpegurl],
    [Video::class, 'highQuality', Video::H265],
]);

test('the modern font preference puts WOFF2 before WOFF', function (): void {
    Assert::assertSame([Font::Woff2, Font::Woff], Font::modern());
});
