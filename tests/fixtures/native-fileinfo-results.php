<?php

declare(strict_types=1);

use Componenta\Detector\Exception\DetectorConfigurationException;
use Componenta\Detector\Exception\DetectorException;
use Componenta\Detector\FinfoDetector;

if (class_exists('finfo', false)) {
    exit(77);
}
require dirname(__DIR__, 2) . '/vendor/autoload.php';

try {
    new FinfoDetector();
    throw new LogicException('A missing Fileinfo extension must prevent construction.');
} catch (DetectorConfigurationException $error) {
    if ($error->getMessage() !== 'Native MIME detection or its diagnostic handling is unavailable.') {
        throw new LogicException('Unexpected configuration error.', previous: $error);
    }
}

// Model native Fileinfo results in this process only, after verifying the absent-extension contract.
if (!class_exists('finfo', false)) {
    final class finfo
    {
        public function __construct(int $flags) {}

        public function buffer(string $buffer): false
        {
            if ($buffer === 'warning') {
                fopen(__DIR__ . '/missing-native-fileinfo-fixture', 'rb');
            }
            if ($buffer === 'value-error') {
                throw new ValueError('Native classifier value error.');
            }
            return false;
        }
    }
}
define('FILEINFO_MIME_TYPE', 16);
$detector = new FinfoDetector();
$caller = static fn (): bool => false;
set_error_handler($caller, E_WARNING | E_NOTICE);
try {
    foreach (['false' => null, 'warning' => ErrorException::class, 'value-error' => ValueError::class] as $input => $cause) {
        try {
            $detector->detectMimeType($input);
            throw new LogicException('Expected a typed classification error.');
        } catch (DetectorException $error) {
            $previous = $error->getPrevious();
            if ($error->getMessage() !== 'Unable to classify content.'
                || ($previous === null ? null : $previous::class) !== $cause) {
                throw new LogicException('Incorrect failure category.', previous: $error);
            }
        }
        $previousHandler = set_error_handler(static fn (): bool => true);
        restore_error_handler();
        if ($previousHandler !== $caller) {
            throw new LogicException('The detector did not restore the caller error handler.');
        }
    }
} finally {
    restore_error_handler();
}

echo "Native MIME failures classified.\n";
