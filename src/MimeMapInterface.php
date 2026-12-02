<?php

declare(strict_types=1);

namespace Componenta\Detector;

/** Read-only lookup contract; mappings are not evidence of content or file safety. */
interface MimeMapInterface extends ExtensionResolverInterface
{
    /** @return list<string> Ordered normalized extensions; unknown or unmapped types yield an empty list. */
    public function getExtensions(string $mimeType): array;

    /** First associated MIME type, or null when none is mapped. */
    public function getMimeType(string $extension): ?string;

    /** @return list<string> All associated MIME types in preference order. */
    public function getMimeTypes(string $extension): array;

    /** Whether the supplied extension is registered for the supplied media type. */
    public function isValidExtension(string $mimeType, string $extension): bool;

    /** Whether the media type is registered, even if its extension list is empty. */
    public function hasMimeType(string $mimeType): bool;

    /** Whether at least one MIME type is associated with this extension. */
    public function hasExtension(string $extension): bool;

    /** @return list<string> Registered concrete media type names in map order. */
    public function getAllMimeTypes(): array;

    /**
     * Lists each extension at its first occurrence in the current media type map and its extension lists.
     *
     * @return list<string> Unique extensions, including numeric extensions as strings.
     */
    public function getAllExtensions(): array;

    /** @return array<string, list<string>> Mappings with the given top-level category. */
    public function getMimeTypesByCategory(string $category): array;
}
