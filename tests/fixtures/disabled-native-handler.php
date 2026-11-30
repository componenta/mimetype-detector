<?php

declare(strict_types=1);

use Componenta\Detector\Exception\DetectorConfigurationException;
use Componenta\Detector\FinfoDetector;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

if (function_exists($_SERVER['argv'][1])) {
    throw new LogicException('Expected the diagnostic function to be disabled.');
}

$caller = static function (): never {
    throw new LogicException('The detector leaked a native warning.');
};
if (function_exists('set_error_handler')) {
    set_error_handler($caller);
}
try {
    new FinfoDetector();
    throw new LogicException('Expected a detector configuration failure.');
} catch (DetectorConfigurationException $error) {
    if (!str_contains($error->getMessage(), 'unavailable')) {
        throw new LogicException('Incorrect failure category.', previous: $error);
    }
}

if (function_exists('set_error_handler')) {
    $previous = set_error_handler(static fn (): bool => true);
    if ($previous !== $caller) {
        throw new LogicException('Construction modified the application error handler.');
    }
}

echo "Unavailable diagnostic capability classified.\n";
