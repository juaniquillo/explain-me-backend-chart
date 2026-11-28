<?php

declare(strict_types=1);

namespace ExplainMe\Svg;

/**
 * One SVG element: a tag name, attributes and children.
 *
 * Stands in for `Juaniquillo\SvgBackendComponents\SvgBackendComponent`,
 * which is a Blade-backed component holding exactly this state (attributes,
 * contents, settings, themes) and rendering it through a `svg::` view.
 * Here the render step is plain string building, so no Laravel is involved.
 *
 * The important property is that the chart never concatenates markup by
 * hand: it composes objects, and one `toHtml()` at the root turns the whole
 * tree into text. That is what makes "chart as a data structure" work.
 */
final class Component
{
    /** @var array<string, string> Insertion order is the output order. */
    private array $attributes = [];

    /** @var list<self|string> */
    private array $contents = [];

    public function __construct(private readonly string $name) {}

    public static function make(string $name): self
    {
        return new self($name);
    }

    public function setAttribute(string $name, int|float|string|null $value): static
    {
        $this->attributes[$name] = (string) $value;

        return $this;
    }

    /** @param array<string, int|float|string|null> $attributes */
    public function setAttributes(array $attributes): static
    {
        foreach ($attributes as $name => $value) {
            $this->setAttribute($name, $value);
        }

        return $this;
    }

    public function setContent(self|string $content): static
    {
        $this->contents = [$content];

        return $this;
    }

    /** @param list<self|string> $contents */
    public function setContents(array $contents): static
    {
        $this->contents = $contents;

        return $this;
    }

    public function getAttribute(string $name): ?string
    {
        return $this->attributes[$name] ?? null;
    }

    public function setXmlns(string $uri = 'http://www.w3.org/2000/svg'): static
    {
        return $this->setAttribute('xmlns', $uri);
    }

    public function setViewBox(int|string $minX, int|string $minY, int|string $width, int|string $height): static
    {
        return $this->setAttribute('viewBox', "{$minX} {$minY} {$width} {$height}");
    }

    public function toHtml(): string
    {
        $attributes = '';

        foreach ($this->attributes as $name => $value) {
            $attributes .= ' '.$name.'="'.self::escape($value).'"';
        }

        // SVG elements are all valid as empty elements, so an element with no
        // children renders self-closed. A <rect> with a <title> child is not.
        if ($this->contents === []) {
            return '<'.$this->name.$attributes.'/>';
        }

        $inner = '';

        foreach ($this->contents as $content) {
            $inner .= $content instanceof self ? $content->toHtml() : self::escape($content);
        }

        return '<'.$this->name.$attributes.'>'.$inner.'</'.$this->name.'>';
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
