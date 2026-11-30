# Upgrading from 3.0 to 3.1

The immutable MIME type values, parameters and MIME enums have moved to `componenta/mime-type:^1.0`. Existing public class names, signatures and value semantics are unchanged. Composer installs the new dependency transitively. Old detector versions below 3.1 cannot coexist with the new package because they own the same classes. Update the detector and its lockfile together. MIME-to-extension mapping and `Ext` remain in this package. Consumers should not reference the internal parser directly; use `MimeType::tryNormalize()` instead.

Publish MIME Type 1.0.0 before publishing Detector 3.1.0.

---

# Upgrading from 2.x to 3.0.0

Version 3.0.0 reorganizes exception and factory namespaces, separates detection failures from source I/O failures and introduces an immutable MIME parameter collection. The original 2.0.0 release remains unchanged. Update the Composer constraint to `^3.0` when migrating your code.

| 2.x | 3.x |
| --- | --- |
| `Componenta\Detector\DetectorException` | `Componenta\Detector\Exception\DetectorException` |
| `FileNotFoundException` | `Exception\FileUnavailableException` (missing or inaccessible path) |
| `FileNotReadableException` | `Exception\InvalidFileException` (invalid path/type) or `Exception\FileReadException` (I/O failure) |
| `InvalidMimeTypeException` | `Exception\InvalidMimeTypeException` |
| `StreamPositionRestoreException` | `Exception\StreamPositionRestoreException` |
| `FinfoDetectorFactory` | `Factory\FinfoDetectorFactory` |

Names in the table are relative to `Componenta\Detector` unless fully qualified. Update imports and exception catches. The old exception types are not exported as aliases.

- Catch detection failures through `Exception\DetectorExceptionInterface`, file failures through `Exception\FileExceptionInterface`, and stream failures through `Exception\StreamExceptionInterface`. The three categories are independent. A single catch of the old `DetectorException` no longer covers source I/O.
- Stream restoration failures implement `Exception\StreamPositionRestoreExceptionInterface`; `getPrevious()` retains the restoration cause and `readFailure` may be any earlier throwable.
- Invalid detector configuration is reported as `Exception\DetectorConfigurationException` (an `InvalidArgumentException`). Invalid MIME types remain argument errors.
- The internal detector factory is now registered as an invokable class, `Factory\FinfoDetectorFactory`, and takes `Componenta\Config\ContainerValue` instead of a raw PSR-11 container. Direct static `create()` calls must be replaced with container resolution or direct `FinfoDetector` construction. Invalid resolver bindings still produce `DetectorConfigurationException`.
- Detector method names, parameter names, nullable value results, existing map APIs and DI service identifiers are unchanged. The detector now accepts the narrower `ExtensionResolverInterface`; existing `MimeMapInterface` implementations remain valid. Local file methods continue to read at most the configured prefix. Symbolic links to regular files are allowed; non-local paths and special files are rejected.
- `MimeType::$parameters` now exposes an immutable `MimeParameters` object instead of an array. Replace `$mime->getParameter($name)` with `$mime->parameters->get($name)`, `$mime->hasParameters()` with `!$mime->parameters->isEmpty()`, and direct array emptiness comparisons with `isEmpty()`. Use `has($name)`, `isset($parameters[$name])`, `count($parameters)`, `foreach` or `iterator_to_array($parameters)` as appropriate. `charset` and `boundary` remain available. Array writes and unsets throw `LogicException`.
- Programming errors in injected maps and streams are not blanket-converted into ordinary detector failures. Custom MIME maps must implement `Exception\DetectorExceptionInterface` on expected lookup failures; undeclared exceptions propagate unchanged.
- Consumers pinned to `^2.0` must update their exception imports, factory calls and parameter access before allowing `^3.0`. Version 3 requires File Reader 1.x and Stream Reader 1.x. Existing 2.x consumers remain on the original release until they deliberately widen or change their constraint.
- File cleanup failures now use `Exception\FileCloseException`, a subtype of `Exception\FileReadException` that retains the earlier failure, if any.
- Stream acquisition uses `componenta/stream-reader:^1.0`; seekable streams still restore their original position, nonseekable streams consume a bounded prefix, and the detector retains its stream exception contract.

---

## Upgrading from 1.x to 2.0.0

This version changes the public contracts.

| Before | After |
| --- | --- |
| detectMimeType($content, asObject: true) or string result | detectMimeType($content) returns ?MimeType; use $mime?->value for a string |
| detectExtension($content, asObject: true) or string result | detectExtension($content) returns ?Ext; use $ext?->value |
| File detection with asObject | File detection always returns nullable value objects |
| $mime->equals('image/*') | $mime->matches('image/*') |
| MimeType::tryFrom(), tryFromFile(), Ext::tryFrom(), tryFromFile() | Use a detector contract |
| MimeType::fromExtension(), toExt(), toAllExt(), Ext::fromMimeType(), allFromMimeType(), toMimeType(), toAllMimeTypes() | Use MimeMapInterface and construct values as needed |
| Ext category methods | Consult the MIME map and apply MIME type categories explicitly |
| MimeType::isWebSafe(), enum webSafe() | Removed security claim; commonWebFormats() is a non-security enum subset |
| MimeType::isBinary(), isCompressible(), contains() | Make content-specific decisions in the application |

Custom implementations of the four detector interfaces must update their return types and remove the boolean mode parameter. Implementations of MimeMapInterface still use string lookup keys and values. MimeType and Ext reject malformed values; code that consumes untrusted data may use tryCreate().

Extension detection now uses the injected map as its sole source and returns its primary extension independent of the file name. Strings, files and streams use an identical bounded prefix. Review any caller that depends on the old fileinfo extension precedence or on complete raw string analysis.

Enum backed values are normalized to lowercase. Previously duplicated case names are constants referring to their canonical cases, so they are not separate entries in cases(). Serialized enum case names and stored media type strings may need migration. The package now requires Componenta Config 4.x.

The detector does not guarantee file safety or exact identification. File paths must be authorized by the application. Non-seekable stream reads consume the prefix.

