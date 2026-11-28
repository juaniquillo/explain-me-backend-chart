<?php

declare(strict_types=1);

/**
 * `php -l` over every PHP file in src/. The closest thing to a typecheck that
 * a dependency-free PHP demo has (PHPStan would need Composer).
 */

$files = [];
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator(__DIR__, FilesystemIterator::SKIP_DOTS)
);

foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $files[] = $file->getPathname();
    }
}

sort($files);

$binary = escapeshellarg(PHP_BINARY);
$failed = 0;

foreach ($files as $file) {
    $output = [];
    $code = 0;

    exec($binary.' -l '.escapeshellarg($file).' 2>&1', $output, $code);

    $relative = str_replace(dirname(__DIR__).DIRECTORY_SEPARATOR, '', $file);

    if ($code === 0) {
        printf("  ok  %s\n", $relative);

        continue;
    }

    $failed++;
    fwrite(STDERR, "FAIL  {$relative}\n".implode("\n", $output)."\n");
}

printf("\n%d files, %d failed\n", count($files), $failed);

exit($failed === 0 ? 0 : 1);
