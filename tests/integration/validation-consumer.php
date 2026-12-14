<?php

declare(strict_types=1);

use Componenta\Detector\FinfoDetector;
use Componenta\Validation\Error\Violations;
use Componenta\Validation\Field\FieldPath;
use Componenta\Validation\Field\FieldValue;
use Componenta\Validation\RuleContext;
use Componenta\Validation\Rule\MimeType;
use GuzzleHttp\Psr7\UploadedFile;
use GuzzleHttp\Psr7\Utils;

if ($argc !== 2 || !is_file($argv[1])) {
    fwrite(STDERR, "Usage: php tests/integration/validation-consumer.php /path/to/consumer/vendor/autoload.php\n");
    exit(2);
}
require $argv[1];

$stream = Utils::streamFor('plain text');
try {
    $stream->seek(3);
    $upload = new UploadedFile($stream, 10, UPLOAD_ERR_OK, 'spoofed.png', 'image/png');
    $detector = new FinfoDetector();
    $field = FieldValue::present(FieldPath::fromString('attachment'), $upload);
    $context = new RuleContext();
    $textRule = new MimeType($detector, ['text/plain']);
    $imageRule = new MimeType($detector, ['image/png']);

    if (!$textRule($upload)
        || $textRule->validate($field, $context) !== true
        || $stream->tell() !== 3
        || $imageRule($upload)) {
        throw new RuntimeException('Validation must inspect actual uploaded bytes and preserve the stream position.');
    }

    $violations = $imageRule->validate($field, $context);
    if (!$violations instanceof Violations
        || count($violations) !== 1
        || $violations->items[0]->messageId !== MimeType::INVALID_MIME_TYPE_MESSAGE_ID
        || ($violations->items[0]->parameters['actual'] ?? null) !== 'text/plain'
        || $stream->tell() !== 3) {
        throw new RuntimeException('Validation must inspect actual uploaded bytes, reject spoofed client metadata and preserve the stream position.');
    }
} finally {
    $stream->close();
}

echo 'Validation MIME rule passed.', PHP_EOL;
