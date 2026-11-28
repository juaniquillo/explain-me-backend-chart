<?php

declare(strict_types=1);

// Deliberately incomplete: no 'grid' variant.
//
// Chart::palette() asks for accent, stroke, muted, then grid. The fourth lookup
// throws, which unwinds the array that was already being built — so a design
// with three of four variants does not render "mostly themed". It renders
// completely unthemed. One missing key, whole palette gone.
return [
    'accent' => 'fill-emerald-600 dark:fill-emerald-500',
    'stroke' => 'stroke-emerald-600 dark:stroke-emerald-500',
    'muted' => 'fill-emerald-200 dark:fill-emerald-900',
];
