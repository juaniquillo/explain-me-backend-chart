<?php

declare(strict_types=1);

namespace ExplainMe\Theme;

/**
 * One named look: a key, a label, and whatever resolves the classes for it.
 *
 * Port of `Juaniquillo\BackendDesignSystem\Designs\Design`. The real class is
 * `readonly` and also carries a DarkMode enum; the chart only ever touches
 * `themeManager`, which is the whole point of the type: a chart asks a design
 * for paint and never learns whether that paint came from a bundled package
 * theme folder or from the app's own `resources/views/_themes` directory.
 */
final readonly class Design
{
    public function __construct(
        public string $key,
        public string $label,
        public ThemeManager $themeManager,
    ) {}
}
