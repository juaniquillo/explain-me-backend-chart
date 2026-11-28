<?php

declare(strict_types=1);

namespace ExplainMe\Theme;

use RuntimeException;

/**
 * Turns (theme group, variant) into a CSS class string by loading a PHP file.
 *
 * Port of `Juaniquillo\BaseBackendComponent\Concerns\IsThemeManager`, trimmed
 * to the two methods the chart uses. A theme group is not a config array and
 * not a JSON blob: it is a PHP file that `return`s an array of
 * variant-name => class-string. So a design can compute values, and the file
 * is `require`-able but not `json_decode`-able.
 *
 * Two ways to miss, one exception:
 *   1. the group file is absent  -> `base/chart.php` does not exist
 *   2. the variant key is absent -> the file exists but has no 'grid' key
 * Both throw ThemeDoesNotExist, which is why one catch in Chart::palette()
 * covers the whole fallback.
 */
final class ThemeManager
{
    public function __construct(private readonly ?string $defaultPath) {}

    /**
     * The absolute path of the theme folder, or a hard failure.
     *
     * Note the exception type: this is NOT ThemeDoesNotExist. A design whose
     * folder is missing is misconfigured, so the chart must not paper over it.
     */
    public function getThemePath(): string
    {
        if ($this->defaultPath === null) {
            // The package throws a plain \Exception here. Either way it is not
            // the exception the chart catches.
            throw new RuntimeException('No theme folder path was provided.');
        }

        $path = realpath($this->defaultPath);

        if ($path === false) {
            throw new IncorrectThemePath("The theme path ({$this->defaultPath}) is incorrect.");
        }

        return $path;
    }

    /**
     * @return string a Tailwind class string, e.g. "fill-indigo-600 dark:fill-indigo-500"
     *
     * @throws ThemeDoesNotExist
     */
    public function processTheme(string $group, string $variant): string
    {
        $file = $this->getThemePath().'/'.$group.'.php';
        $real = realpath($file);

        if ($real === false) {
            throw new ThemeDoesNotExist("The theme file {$file} does not exist.");
        }

        /** @var array<string, string> $variants */
        $variants = require $real;

        if (! array_key_exists($variant, $variants)) {
            throw new ThemeDoesNotExist(
                "Theme variant '{$variant}' does not exist in the '{$group}' group. Available variants: ".implode(', ', array_keys($variants))
            );
        }

        return $variants[$variant];
    }
}
