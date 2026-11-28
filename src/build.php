<?php

declare(strict_types=1);

/**
 * Builds dist/index.html: four designs, three chart shapes, one page.
 *
 * The primary command. Chart geometry runs here, at build time, exactly the way
 * it runs in a Laravel response — the page is not a mock-up of the output, it
 * is the output.
 */

require __DIR__.'/app/bootstrap.php';

use ExplainMe\Chart;
use ExplainMe\Page;
use ExplainMe\Theme\Design;
use ExplainMe\Theme\ThemeManager;

$themes = __DIR__.'/themes';

/** @var array<string, Design> $designs */
$designs = [
    'classic' => new Design('classic', 'Classic', new ThemeManager($themes.'/classic')),
    'soft' => new Design('soft', 'Soft', new ThemeManager($themes.'/soft')),
    'partial' => new Design('partial', 'Incomplete theme', new ThemeManager($themes.'/partial')),
    'base' => new Design('base', 'No chart theme', new ThemeManager($themes.'/base')),
];

// Twelve months of revenue, in thousands of euros.
$values = [4.1, 4.4, 3.9, 4.8, 5.2, 5.0, 5.6, 5.9, 5.4, 6.1, 6.4, 6.9];
$labels = ['J', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D'];
$months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

$tooltips = [];

foreach ($values as $index => $value) {
    $tooltips[] = $months[$index].' · €'.number_format($value, 1).'k';
}

// The donut's channels sum to the same €67.7k as the bars, so the two cards
// agree with each other. They share no code beyond the palette.
$channels = [
    ['label' => 'Direct', 'value' => 31.1],
    ['label' => 'Partners', 'value' => 21.0],
    ['label' => 'Referrals', 'value' => 15.6],
];

// A KPI trend, the shape sparkline() was written for.
$trend = [12, 18, 15, 22, 28, 25, 34, 41, 38, 48];

$notes = [
    'classic' => 'themes/classic/chart.php — four variants, blue paint, dark: halves in the same string.',
    'soft' => 'themes/soft/chart.php — indigo instead. The chart code is identical, byte for byte.',
    'partial' => 'themes/partial/chart.php has accent, stroke and muted but no grid. The fourth lookup throws, so none of the palette is used.',
    'base' => 'themes/base/ has no chart.php at all. Every role collapses to currentColor, so this chart is the colour of this sentence.',
];

$tone = [
    'partial' => 'text-rose-700 dark:text-rose-300',
    'base' => 'text-teal-700 dark:text-teal-300',
];

$themeable = ['classic', 'soft'];

$demos = [];
$rendered = [];
$donuts = [];

foreach ($designs as $key => $design) {
    $bars = Chart::bars($design, $values, $labels, 'Revenue by month, January to December', $tooltips)->toHtml();
    $donut = Chart::donut($design, $channels, 'Revenue share by channel')->toHtml();

    $rendered[$key] = $bars;
    $donuts[$key] = $donut;

    $legend = [];
    $total = array_sum(array_column($channels, 'value'));

    foreach ($channels as $index => $channel) {
        $legend[] = [
            'label' => $channel['label'],
            'share' => (int) round($channel['value'] / $total * 100),
            'swatch' => Chart::swatch($design, $index),
        ];
    }

    $demos[] = [
        'design' => $design->label,
        'note' => $notes[$key],
        'bars' => $bars,
        'sparkline' => Chart::sparkline($design, $trend)->toHtml(),
        'donut' => $donut,
        'legend' => $legend,
        'total' => '€'.number_format(array_sum($values), 1).'k',
        'tone' => $tone[$key] ?? null,
        'themed' => in_array($key, $themeable, true),
    ];
}

// Build-time assertions. These are the same facts the page claims, checked
// against the markup that was just produced — so a broken theme path or a
// silent fallback fails the build instead of shipping a wrong lesson.
$originHash = 'fcf48ac736e58f7542f95e2d9b48c867e9835f4ce687f820dd68a5542bd21547';
$originBytes = 11579;

$circumference = 2 * M_PI * 45;
preg_match_all('/stroke-dasharray="([0-9.]+) ([0-9.]+)"/', $donuts['classic'], $dashes);
$dashTotal = array_sum(array_map('floatval', $dashes[1] ?? []));

$checks = [
    'the origin snapshot still matches 6987fdb' => hash_file('sha256', __DIR__.'/origin/Chart.php') === $originHash
        && filesize(__DIR__.'/origin/Chart.php') === $originBytes,
    'classic is painted from its theme' => str_contains($rendered['classic'], 'fill-blue-600')
        && str_contains($rendered['classic'], 'stroke-slate-300'),
    'soft is painted from its theme' => str_contains($rendered['soft'], 'fill-indigo-600'),
    'a half-written theme falls back entirely' => str_contains($rendered['partial'], 'fill-current')
        && ! str_contains($rendered['partial'], 'fill-emerald-600'),
    'a design without a chart theme falls back' => str_contains($rendered['base'], 'fill-current')
        && ! preg_match('/fill-(?:blue|indigo|emerald)-/', $rendered['base']),
    'twelve columns, one baseline' => substr_count($rendered['classic'], 'class="group"') === 12
        && substr_count($rendered['classic'], '<line') === 1,
    'no colour literal in the bar markup' => ! preg_match('/#[0-9a-f]{3,6}\b/i', $rendered['classic']),
    'the donut is a track plus one circle per channel' => substr_count($donuts['classic'], '<circle') === 4
        && substr_count($donuts['classic'], 'stroke-dasharray') === 3
        && substr_count($donuts['classic'], '<text') === 2,
    'the slices cover the ring' => abs($dashTotal - $circumference) < 0.05,
    'the centre states the total' => str_contains($donuts['classic'], '€67.7k')
        && str_contains($donuts['classic'], 'of revenue'),
    'the slices step in opacity' => str_contains($donuts['classic'], 'stroke-opacity="1"')
        && str_contains($donuts['classic'], 'stroke-opacity="0.6"')
        && str_contains($donuts['classic'], 'stroke-opacity="0.35"'),
    'the legend swatch derives a bg- class' => str_contains($demos[0]['legend'][0]['swatch']['class'], 'bg-blue-600'),
];

$failed = 0;

foreach ($checks as $label => $passed) {
    if (! $passed) {
        $failed++;
        fwrite(STDERR, "FAIL  {$label}\n");
    }
}

if ($failed > 0) {
    fwrite(STDERR, "\n{$failed} build assertion(s) failed; dist/index.html not written.\n");
    exit(1);
}

$output = dirname(__DIR__).'/dist';

if (! is_dir($output) && ! mkdir($output, recursive: true)) {
    fwrite(STDERR, "Cannot create {$output}\n");
    exit(1);
}

$html = Page::render($demos);
$bytes = file_put_contents($output.'/index.html', $html);

if ($bytes === false) {
    fwrite(STDERR, "Cannot write {$output}/index.html\n");
    exit(1);
}

// A static site with no crawler rules is an SEO audit failure, not a feature.
file_put_contents($output.'/robots.txt', "User-agent: *\nAllow: /\n");

printf("dist/index.html  %s  (%d bytes)\n", 'written', $bytes);
printf("charts rendered  %d designs x 3 charts\n", count($demos));

foreach ($checks as $label => $passed) {
    printf("  ok  %s\n", $label);
}

echo "\nNext: npm run build (adds dist/app.css), or npm run serve to view.\n";
