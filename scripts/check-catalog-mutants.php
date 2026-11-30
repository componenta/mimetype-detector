<?php

declare(strict_types=1);

// PCOV does not mark class constant array entries as executable lines.
// Check actual altered PHP catalog data against the existing runtime contract
// in fresh processes, independently of Pest's line-based mutation selection.
$root = dirname(__DIR__);
$catalog = $root . '/src/Internal/DefaultMimeMap.php';
$original = file_get_contents($catalog);
if ($original === false) {
    throw new RuntimeException('Unable to read the generated catalog.');
}

$run = static function (?string $preload) use ($root): array {
    $command = [PHP_BINARY];
    if ($preload !== null) {
        $command[] = '-d';
        $command[] = 'auto_prepend_file=' . $preload;
    }
    array_push($command, $root . '/vendor/bin/pest', $root . '/tests/CatalogValueContractTest.php', '--colors=never');
    $output = tmpfile();
    if ($output === false) {
        throw new RuntimeException('Unable to allocate mutation test output.');
    }
    try {
        $process = proc_open($command, [0 => ['pipe', 'r'], 1 => $output, 2 => $output], $pipes, $root);
        if (!is_resource($process)) {
            throw new RuntimeException('Unable to execute the catalog contract.');
        }
        fclose($pipes[0]);
        $exit = proc_close($process);
        rewind($output);
        return [$exit, stream_get_contents($output)];
    } finally {
        fclose($output);
    }
};

[$baseline, $output] = $run(null);
if ($baseline !== 0) {
    throw new RuntimeException('The unmodified catalog contract failed: ' . $output);
}

$cases = [
    'remove a MIME type' => [
        "        'image/avif' => ['avif'],\n",
        '',
    ],
    'remove a nonpreferred extension' => [
        "        'image/jpeg' => ['jpg', 'jpeg', 'jpe'],",
        "        'image/jpeg' => ['jpg', 'jpeg'],",
    ],
    'change preferred extension order' => [
        "        'image/jpeg' => ['jpg', 'jpeg', 'jpe'],",
        "        'image/jpeg' => ['jpeg', 'jpg', 'jpe'],",
    ],
    'change an alias association' => [
        "        'image/pjpeg' => ['jpg', 'jpeg', 'jpe'],",
        "        'image/pjpeg' => ['jpg', 'jpeg', 'wrong'],",
    ],
];

foreach ($cases as $label => [$from, $to]) {
    $mutant = str_replace($from, $to, $original, $count);
    if ($count !== 1) {
        throw new RuntimeException('Expected exactly one mutation site: ' . $label);
    }
    $path = tempnam(sys_get_temp_dir(), 'mime-catalog-mutant-');
    if ($path === false) {
        throw new RuntimeException('Unable to allocate temporary catalog.');
    }
    try {
        if (file_put_contents($path, $mutant) !== strlen($mutant)) {
            throw new RuntimeException('Unable to write the temporary catalog.');
        }
        [$exit, $output] = $run($path);
        // A syntax/bootstrapping failure is not a killed data mutation.
        if ($exit !== 1 || !str_contains($output, 'FAILED')
            || !str_contains($output, 'Failed asserting that two arrays are identical')) {
            throw new RuntimeException("Catalog contract did not reject the mutation: $label\n$output");
        }
        echo "Detected catalog mutation: $label\n";
    } finally {
        unlink($path);
    }
}
