<?php

declare(strict_types=1);

// The `chart` theme group for the "classic" design.
//
// A theme group is a PHP file that returns variant => Tailwind class string.
// These are literal class names on purpose: Tailwind only emits CSS for classes
// it can find in a file it scans (see the @source lines in src/assets/input.css).
// The dark: halves live in the same string, so flipping data-theme needs no
// re-render.
return [
    'accent' => 'fill-blue-600 dark:fill-blue-500',
    'stroke' => 'stroke-blue-600 dark:stroke-blue-500',
    'muted' => 'fill-blue-200 dark:fill-blue-900',
    'grid' => 'stroke-slate-300 dark:stroke-slate-700',
];
