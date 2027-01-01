# Development

## Release verification

[Release](.github/workflows/release.yml) runs Composer validation, installation and the package's `composer check` on PHP 8.4 and 8.5 with coverage disabled. The publish job depends on that verification matrix. The package script checks the generated catalog, tests and static analysis.

[Check](.github/workflows/check.yml) runs separately. It measures line coverage on both PHP versions, checks catalog mutations and measures executable-code mutations on PHP 8.5. It also runs benchmarks and consumer checks. Publishing does not wait for this workflow. When reporting test quality for a release, record the Check result for the same commit separately from the Release result.

## Local checks

Run `composer install`, `composer check`, and `composer bench` on PHP 8.4, 8.5 and 8.6. Pest covers behavior. PHPStan analyzes the production source at its maximum level. The editable MIME catalog is `resources/mime-catalog.json`. Run `composer catalog-generate` and `composer catalog-check` to regenerate and verify the generated PHP files.

To test the Config 4 / DI 6 integration with this package installed in a consumer, run `php tests/integration/config-consumer.php /path/to/consumer/vendor/autoload.php`.

Detector 3.1 requires Config 4.1, File Reader 1.1, Stream Reader 1.2 and MIME Type 1.0. Ensure these versions are available before publishing Detector. Keep the MIME enum catalog in `componenta/mime-type` and the extension catalog in this repository.

The integration workflow checks the configuration provider with DI 6.1 and the Validation 4.1 consumer. To run the consumer probe directly, use `php tests/integration/validation-consumer.php vendor/autoload.php`. See [UPGRADE.md](UPGRADE.md) for changes to exception imports and contracts.
