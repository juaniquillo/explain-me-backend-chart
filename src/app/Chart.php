<?php

declare(strict_types=1);

namespace ExplainMe;

use ExplainMe\Svg\Component;
use ExplainMe\Svg\Path;
use ExplainMe\Svg\Shape;
use ExplainMe\Theme\Design;
use ExplainMe\Theme\ThemeDoesNotExist;

/**
 * Small SVG charts, built on the server.
 *
 * Port of `App\DesignSystem\Examples\Chart` from components-kitchen-sink.
 * Same method signatures, same constants, same fallback. The only changes:
 *
 *   1. `SvgComponentFactory::make(SvgComponentEnum::TITLE)` -> `Component::make('title')`
 *      (the real package types element names with a backed enum),
 *   2. the returned type is `Component` instead of `SvgBackendComponent`,
 *   3. paint resolves through this repo's ThemeManager instead of the
 *      base package's `IsThemeManager` trait (which also caches theme arrays).
 *
 * Paint comes from the design's own `chart` theme group where one exists
 * (accent for the latest value, muted for context, grid for the baseline).
 * Designs without one fall back to currentColor, so the chart inherits the
 * card's text colour.
 */
final class Chart
{
    /**
     * A twelve-column bar chart with a baseline and month labels.
     *
     * @param  array<int, float|int>  $values
     * @param  array<int, string>  $labels
     * @param  array<int, string>  $tooltips
     */
    public static function bars(Design $design, array $values, array $labels, string $label, array $tooltips = []): Component
    {
        $palette = self::palette($design);
        // `?: 1` guards the divide below. max([]) throws before that, and a
        // max of 0 (all-zero series) would divide by zero, so the series must
        // be non-empty and the guard only covers 0. Negative values are not
        // handled: $value / $max turns negative and the bar inverts.
        $max = max($values) ?: 1;
        $count = count($values);
        // One column every 20 units; the bar inside it is 12 wide, so columns
        // sit 8 units apart. Both constants are viewBox units, not pixels.
        $step = 20;
        $barWidth = 12;
        $baseline = 72;

        $columns = [];

        foreach ($values as $index => $value) {
            // Tallest value -> 60 units of bar, rounded, floored at 2 so a
            // zero or near-zero month still paints a visible stub instead of
            // an invisible bar.
            $height = max(2, (int) round($value / $max * 60));

            $bar = Shape::rect($index * $step, $baseline - $height, $barWidth, $height)
                // Paint is a CSS class string, not a fill attribute. The last
                // column gets the accent; the rest get the muted variant and
                // rely on its own opacity so a themed design can pick the
                // contrast, while the fallback drops to 0.35 instead.
                ->setAttribute('class', ($index === $count - 1 ? $palette['accent'] : $palette['muted']).' transition duration-150 group-hover:brightness-110 group-hover:opacity-100 motion-reduce:transition-none')
                ->setAttribute('opacity', $index === $count - 1 ? '1' : $palette['mutedOpacity'])
                ->setAttribute('rx', 2);

            if (isset($tooltips[$index])) {
                // <title> as a child of the shape is the native SVG tooltip:
                // no JS. Inside a role="img" root it is not exposed per bar.
                $bar->setContent(
                    Component::make('title')->setContent($tooltips[$index])
                );
            }

            $columns[] = Component::make('g')
                // The `group` class is the hover scope for group-hover:* on the
                // bar and label below. Tailwind then generates
                // `.group:hover .group-hover\:brightness-110`.
                ->setAttribute('class', 'group')
                ->setContents([
                    // Full-column transparent hit area. Without it the hover
                    // target would be the bar itself, which is only 12 wide and
                    // short on low months. Painted first, so it sits under the bar.
                    Shape::rect($index * $step, 0, $step, 96)
                        ->setAttribute('fill', 'transparent'),
                    $bar,
                    Component::make('text')
                        ->setContent($labels[$index] ?? '')
                        ->setAttributes([
                            // +6 centres the label on the 12-wide bar.
                            'x' => $index * $step + 6,
                            'y' => 86,
                            'text-anchor' => 'middle',
                            // font-size is in viewBox units too: it scales with
                            // the element, so "6" is not 6 CSS pixels.
                            'font-size' => '6',
                            'fill' => 'currentColor',
                            'opacity' => '0.6',
                            'class' => 'transition-opacity duration-150 group-hover:opacity-100 motion-reduce:transition-none',
                        ]),
                ]);
        }

        return Component::make('svg')
            ->setXmlns()
            // viewBox = the coordinate system the numbers above live in:
            // 11 * 20 + 12 wide (last bar ends exactly at 232), 96 tall.
            ->setViewBox(0, 0, 232, 96)
            ->setAttributes([
                // The CSS size: 40 Tailwind height units, full width. The SVG
                // scales to that box, it does not overflow it.
                'class' => 'h-40 w-full',
                'role' => 'img',
                'aria-label' => $label,
            ])
            ->setContents([
                Component::make('title')->setContent($label),
                Component::make('desc')->setContent('Monthly revenue for the last twelve months.'),
                Shape::line(0, $baseline, 232, $baseline)
                    ->setAttribute('class', $palette['grid'])
                    ->setAttribute('opacity', '0.6'),
                ...$columns,
            ]);
    }

    /**
     * A donut with the total in the middle and a slice per channel.
     *
     * Slices are stroked circles sharing one circumference: each dash
     * is its share of the ring, offset by what came before, and the
     * group starts at twelve o'clock. Slices differ by stepped opacity
     * of the design's chart stroke, so no new theme variants are
     * needed; designs without a chart theme fall back to currentColor.
     *
     * @param  array<int, array{label: string, value: float}>  $channels
     */
    public static function donut(Design $design, array $channels, string $label): Component
    {
        $palette = self::palette($design);
        // `?: 1` keeps an all-zero series from dividing by zero. It does not
        // make the result meaningful: every share comes out 0%.
        $total = array_sum(array_column($channels, 'value')) ?: 1;

        // One geometry for every slice: a circle stroked 16 units wide, so the
        // ring runs from r=37 to r=53 inside the 120-unit box.
        $radius = 45;
        $circumference = 2 * M_PI * $radius;

        $offset = 0;
        $slices = [];

        foreach ($channels as $index => $channel) {
            $length = $channel['value'] / $total * $circumference;

            $slices[] = Shape::circle(60, 60, $radius)
                ->setAttributes([
                    'fill' => 'none',
                    // stroke, not fill: the ring is a painted stroke.
                    'class' => $palette['stroke'],
                    'stroke-width' => '16',
                    // Dash length = this slice, gap = a full circumference, so
                    // exactly one dash can ever show on each circle.
                    'stroke-dasharray' => sprintf('%.2f %.2f', $length, $circumference),
                    // Negative offset pushes the dash start forward along the
                    // path by everything drawn before it.
                    'stroke-dashoffset' => sprintf('%.2f', -$offset),
                    'stroke-opacity' => (string) self::sliceOpacity($index),
                ]);

            $offset += $length;
        }

        $parts = [];

        foreach ($channels as $channel) {
            // Rounded per slice, so the printed shares can sum to 99 or 101.
            $share = (int) round($channel['value'] / $total * 100);
            $parts[] = $channel['label'].' €'.rtrim(rtrim(sprintf('%.1f', $channel['value']), '0'), '.').'k ('.$share.'%)';
        }

        return Component::make('svg')
            ->setXmlns()
            ->setViewBox(0, 0, 120, 120)
            ->setAttributes([
                // Fixed square: a ring has no useful aspect ratio.
                'class' => 'mx-auto h-44 w-44',
                'role' => 'img',
                'aria-label' => $label,
            ])
            ->setContents([
                Component::make('title')->setContent($label),
                // Unlike the bar chart, the <desc> enumerates every channel.
                Component::make('desc')->setContent(implode(', ', $parts).'.'),
                // The track: same circle, grid paint, faint. Without it the
                // gaps between slices read as holes in the layout.
                Shape::circle(60, 60, $radius)
                    ->setAttributes([
                        'fill' => 'none',
                        'class' => $palette['grid'],
                        'stroke-width' => '16',
                        'opacity' => '0.25',
                    ]),
                // A circle's stroke starts at 3 o'clock. Rotating the group —
                // not the whole SVG — moves zero to 12 o'clock and leaves the
                // centre text upright.
                Component::make('g')
                    ->setAttribute('transform', 'rotate(-90 60 60)')
                    ->setContents($slices),
                Component::make('text')
                    // The unit is a literal, not a parameter: this method only
                    // formats revenue in thousands.
                    ->setContent('€'.rtrim(rtrim(sprintf('%.1f', $total), '0'), '.').'k')
                    ->setAttributes([
                        'x' => '60',
                        'y' => '64',
                        'text-anchor' => 'middle',
                        'font-size' => '16',
                        'font-weight' => '700',
                        'fill' => 'currentColor',
                    ]),
                Component::make('text')
                    ->setContent('of revenue')
                    ->setAttributes([
                        'x' => '60',
                        'y' => '78',
                        'text-anchor' => 'middle',
                        'font-size' => '8',
                        'fill' => 'currentColor',
                        'opacity' => '0.6',
                    ]),
            ]);
    }

    /**
     * Legend swatch paint for the i-th donut slice: the chart stroke
     * repainted as a background, at the slice's own opacity.
     *
     * @return array{class: string, opacity: float}
     */
    public static function swatch(Design $design, int $index): array
    {
        return [
            'class' => self::palette($design)['swatch'],
            'opacity' => self::sliceOpacity($index),
        ];
    }

    /**
     * The stepped opacity that tells donut slices apart.
     */
    private static function sliceOpacity(int $index): float
    {
        return [1.0, 0.6, 0.35][$index % 3];
    }

    /**
     * A ten-point area sparkline. Decorative: the KPI number beside it is the
     * data, so the chart hides from assistive technology.
     *
     * @param  array<int, float|int>  $values
     */
    public static function sparkline(Design $design, array $values): Component
    {
        $palette = self::palette($design);
        $max = max($values) ?: 1;
        $min = min($values);
        // Flat series (max == min) would divide by zero; treat the range as 1.
        $range = ($max - $min) ?: 1;
        $last = count($values) - 1;

        $coords = [];

        foreach ($values as $index => $value) {
            // x spans 2..118 inside a 120-wide box. Normalising by (n-1)
            // spreads first and last point to the edges instead of leaving a
            // half-step of padding.
            $x = sprintf('%.1f', $index / max(1, $last) * 116 + 2);
            // y is inverted: SVG y grows downward, so 28 minus the normalised
            // value over 22 units gives a band from y=6 (max) to y=28 (min).
            $y = sprintf('%.1f', 28 - (($value - $min) / $range) * 22);
            $coords[] = [$x, $y];
        }

        // Area = the sparkline path, then a drop to the floor at y=30 and close.
        $area = Path::start(2, 30);

        foreach ($coords as [$x, $y]) {
            $area->lineTo($x, $y);
        }

        $area->lineTo(118, 30)->close();

        // polyline takes one space-separated string of "x,y" pairs.
        $points = array_map(fn (array $point): string => $point[0].','.$point[1], $coords);

        [$lastX, $lastY] = $coords[$last];

        return Component::make('svg')
            ->setXmlns()
            ->setViewBox(0, 0, 120, 32)
            ->setAttributes([
                'class' => 'mt-2 h-8 w-full',
                // Decorative: keep it out of the accessibility tree entirely
                // and out of the tab order (focusable is an IE/legacy guard).
                'aria-hidden' => 'true',
                'focusable' => 'false',
            ])
            ->setContents([
                Shape::path($area)
                    ->setAttribute('class', $palette['accent'])
                    // The fill is the accent at 15%: one class, two opacities.
                    ->setAttribute('opacity', '0.15'),
                Shape::polyline(implode(' ', $points))
                    ->setAttributes([
                        // polyline would fill by default, which would flood the
                        // whole 120x32 box.
                        'fill' => 'none',
                        'class' => $palette['stroke'],
                        'stroke-width' => '2',
                        'stroke-linecap' => 'round',
                        'stroke-linejoin' => 'round',
                    ]),
                Shape::circle($lastX, $lastY, 3)
                    ->setAttribute('class', $palette['accent']),
            ]);
    }

    /**
     * The design's chart paint, or currentColor everywhere when the design
     * ships no chart theme. A missing file and a missing variant both throw,
     * so one catch covers the whole fallback.
     *
     * @return array{accent: string, stroke: string, swatch: string, muted: string, mutedOpacity: string, grid: string}
     */
    private static function palette(Design $design): array
    {
        try {
            // Read once: the swatch is derived from the same lookup.
            $stroke = (string) $design->themeManager->processTheme('chart', 'stroke');

            // Note the order: the array is built variant by variant, so a
            // design that defines three of four variants throws on the fourth
            // and loses the whole palette, not just that key.
            return [
                'accent' => (string) $design->themeManager->processTheme('chart', 'accent'),
                'stroke' => $stroke,
                // The legend paints a dot with a background, the chart paints a
                // stroke. Deriving one class from the other is the only reason
                // this file knows about `bg-*` at all — and the reason Tailwind
                // never sees these strings (see the gotcha on swatches).
                'swatch' => str_replace('stroke-', 'bg-', $stroke),
                'muted' => (string) $design->themeManager->processTheme('chart', 'muted'),
                // Themed designs paint "muted" with a colour, so no opacity
                // trick is needed. Two class systems, one seam.
                'mutedOpacity' => '1',
                'grid' => (string) $design->themeManager->processTheme('chart', 'grid'),
            ];
        } catch (ThemeDoesNotExist) {
            // `fill-current` / `stroke-current` compile to currentColor, which
            // resolves to the card's text colour. So an unthemed design still
            // gets a legible chart in both light and dark mode for free.
            return [
                'accent' => 'fill-current',
                'stroke' => 'stroke-current',
                'swatch' => 'bg-current',
                'muted' => 'fill-current',
                'mutedOpacity' => '0.35',
                'grid' => 'stroke-current',
            ];
        }
    }
}
