<?php

declare(strict_types=1);

namespace ExplainMe\Svg;

/**
 * SVG `d` attribute builder.
 *
 * Port of `Juaniquillo\SvgBackendComponents\Shapes\SvgPath`: an immutable-ish
 * command list that stringifies to `M 2 30 L 5.1 12.4 ... Z`. The package has
 * one method per SVG path command (arcs, curves, relative variants); the demo
 * keeps only the three the chart needs.
 *
 * Path data is a mini-language, and the letter is the command: M = move to,
 * L = line to, Z = close the shape. Coordinates are in viewBox units, not
 * pixels, which is why the same path scales to any card width.
 */
final class Path implements \Stringable
{
    /** @var list<string> */
    private array $commands = [];

    private function __construct() {}

    /** Begins the path at a point. SVG requires an initial M; without it nothing draws. */
    public static function start(int|string $x, int|string $y): self
    {
        return (new self)->moveTo($x, $y);
    }

    public function moveTo(int|string $x, int|string $y): self
    {
        $this->commands[] = "M {$x} {$y}";

        return $this;
    }

    public function lineTo(int|string $x, int|string $y): static
    {
        $this->commands[] = "L {$x} {$y}";

        return $this;
    }

    /** Z closes the path back to the last M, which is what turns an open line into a filled area. */
    public function close(): static
    {
        $this->commands[] = 'Z';

        return $this;
    }

    public function toString(): string
    {
        return implode(' ', $this->commands);
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
