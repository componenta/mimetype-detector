# Development

Run `composer install`, `composer check`, and `composer bench` on PHP 8.4 and 8.5. Pest covers behavior; PHPStan analyzes the production source at its maximum level. The editable MIME catalog is `resources/mime-catalog.json`; run `composer catalog-generate` and `composer catalog-check` to regenerate and verify the generated PHP files.

To test the Config 4 / DI 6 integration with this package installed in a consumer, run `php tests/integration/config-consumer.php /path/to/consumer/vendor/autoload.php`.

Version 3.0.0 uses the `^3.0` dependency constraint; the published 2.0.0 release remains unchanged. Consumers must review the changed exception imports and contracts in [UPGRADE.md](UPGRADE.md). The integration workflow checks Config 4, DI 6 and the installed Validation package against the current source. To inspect the Validation rule's behavior independently in that environment, run `php tests/integration/validation-consumer.php vendor/autoload.php`.

Release order: publish File Reader 1.0.0 and Stream Reader 1.0.0 before publishing Detector 3.0.0. The CI pins for unpublished readers and the Validation compatibility branch are temporary and must be replaced by normal stable dependency resolution when their releases are available.

The extension-only catalog remains in this repository; its generator requires Composer autoload. The MIME enum catalog is maintained in componenta/mime-type. Publish that package before Detector 3.0.0. CI temporarily selects unreleased dependencies from source.

The Validation consumer probe uses the current 4.0 development branch and the same temporary source revisions as its own CI. The DI 6 probe runs separately using the real Composer constraints; it must not disguise a Validation 4.x candidate as a 3.x release. If the DI candidate still requires Validation ^3.1, dependency alignment is a release blocker, not a reason to weaken the probe.

## Mutation verification

The generated `DefaultMimeMap::MAPPINGS` constant is data, not executable lines. PCOV marks its array items uncovered even when the runtime contract verifies their exact values. `composer catalog-check` verifies the complete generated source, and `CatalogValueContractTest` independently compares every forward and reverse association (including order) with the JSON source. `composer catalog-mutation-check` loads representative altered PHP catalogs in fresh processes and requires an actual failed assertion, without modifying the checkout. The CI mutation threshold of 90% covers all production classes except this single generated data class. Do not interpret that scoped score as the raw full-source Pest score or exclude additional production classes merely to increase the metric.
