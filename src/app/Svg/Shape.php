<?php

declare(strict_types=1);

namespace ExplainMe\Svg;

/**
 * Presets for the four shapes the chart draws.
 *
 * Port of `Juaniquillo\SvgBackendComponents\Shapes\SvgShape`. Each returns a
 * plain Component with the geometry attributes already set, so callers chain
 * paint on top: `Shape::rect(...)->setAttribute('class', 'fill-blue-600')`.
 *
 * Splitting geometry from paint is the reason the same chart code can render
 * in any design: the preset owns the numbers, the theme owns the classes.
 */
final class Shape
{
    public static function rect(int|string $x, int|string $y, int|string $width, int|string $height): Component
    {
        return Component::make('rect')->setAttributes([
            'x' => $x,
            'y' => $y,
            'width' => $width,
            'height' => $height,
        ]);
    }

    public static function line(int|string $x1, int|string $y1, int|string $x2, int|string $y2): Component
    {
        return Component::make('line')->setAttributes([
            'x1' => $x1,
            'y1' => $y1,
            'x2' => $x2,
            'y2' => $y2,
        ]);
    }

    public static function circle(int|string $cx, int|string $cy, int|string $r): Component
    {
        return Component::make('circle')->setAttributes([
            'cx' => $cx,
            'cy' => $cy,
            'r' => $r,
        ]);
    }

    /** A polyline is a string of "x,y x,y" pairs — not a list of elements. */
    public static function polyline(string $points): Component
    {
        return Component::make('polyline')->setAttribute('points', $points);
    }

    public static function path(Path|string $d): Component
    {
        return Component::make('path')->setAttribute('d', (string) $d);
    }
}
