<?php

declare(strict_types=1);

namespace Componenta\Detector;

use Componenta\Mime\MimeType;
use Componenta\Detector\Exception\DetectorConfigurationException;
use Componenta\Detector\Exception\DetectorException;
use Componenta\Detector\Exception\DetectorExceptionInterface;
use Componenta\Detector\Exception\FileExceptionInterface;
use Componenta\Detector\Exception\StreamExceptionInterface;
use Componenta\Detector\Internal\FileReader;
use Componenta\Detector\Internal\StreamReader;
use finfo;
use Psr\Http\Message\StreamInterface;

use function in_array;
use function substr;

final readonly class FinfoDetector implements DetectorInterface
{
    private finfo $finfo;
    private ExtensionResolverInterface $mimeMap;

    /** @throws DetectorConfigurationException */
    public function __construct(?ExtensionResolverInterface $mimeMap = null, private int $maxBytes = 8192)
    {
        if ($maxBytes < 1) {
            throw new DetectorConfigurationException('The detection byte limit must be positive.');
        }

        // Availability is fixed for the process. Do not install an error
        // handler that we cannot restore, even if Fileinfo initializes.
        if (!class_exists(finfo::class, false) || !function_exists('set_error_handler')
            || !function_exists('restore_error_handler')) {
            throw new DetectorConfigurationException('Native MIME detection or its diagnostic handling is unavailable.');
        }

        set_error_handler(self::throwNativeWarning(...), E_WARNING | E_NOTICE);
        try {
            $this->finfo = new finfo(FILEINFO_MIME_TYPE);
        } catch (\Exception|\ValueError $error) {
            // Fileinfo's constructor throws a plain Exception if libmagic cannot initialize.
            throw new DetectorConfigurationException('Unable to initialize MIME detection.', previous: $error);
        } finally {
            restore_error_handler();
        }
        $this->mimeMap = $mimeMap ?? new MimeMap();
    }

    /**
     * @throws DetectorException
     * @throws StreamExceptionInterface When the source is a stream.
     */
    public function detectMimeType(#[\SensitiveParameter] string|StreamInterface $content): ?MimeType
    {
        return $this->detectBuffer(
            $content instanceof StreamInterface ? StreamReader::readPrefix($content, $this->maxBytes) : substr($content, 0, $this->maxBytes),
        );
    }

    /**
     * @throws DetectorException
     * @throws FileExceptionInterface
     */
    public function detectFileMimeType(string $filename): ?MimeType
    {
        return $this->detectBuffer(FileReader::readPrefix($filename, $this->maxBytes));
    }

    /** @inheritDoc */
    public function detectExtension(#[\SensitiveParameter] string|StreamInterface $content): ?Ext
    {
        return $this->resolveExtension($this->detectMimeType($content));
    }

    /** @inheritDoc */
    public function detectFileExtension(string $filename): ?Ext
    {
        return $this->resolveExtension($this->detectFileMimeType($filename));
    }

    /** @throws DetectorException */
    private function detectBuffer(#[\SensitiveParameter] string $buffer): ?MimeType
    {
        if ($buffer === '') {
            return null;
        }

        set_error_handler(self::throwNativeWarning(...), E_WARNING | E_NOTICE);
        try {
            $value = $this->finfo->buffer($buffer);
        } catch (\ErrorException|\ValueError $error) {
            throw new DetectorException('Unable to classify content.', previous: $error);
        } finally {
            restore_error_handler();
        }

        if ($value === false) {
            throw new DetectorException('Unable to classify content.');
        }
        if (in_array($value, ['???', 'application/x-empty', 'inode/x-empty'], true)) {
            return null;
        }

        return MimeType::tryCreate($value)
            ?? throw new DetectorException('The MIME detection backend returned an invalid media type.');
    }

    private static function throwNativeWarning(int $severity, string $message): never
    {
        throw new \ErrorException($message, 0, $severity);
    }

    /** @throws DetectorExceptionInterface */
    private function resolveExtension(?MimeType $mime): ?Ext
    {
        if ($mime === null) {
            return null;
        }

        $extension = $this->mimeMap->getExtension($mime->value);

        if ($extension === null) {
            return null;
        }

        return Ext::tryCreate($extension)
            ?? throw new DetectorException('The MIME map returned an invalid extension.');
    }
}
