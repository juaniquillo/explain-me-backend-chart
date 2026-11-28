# Topic

## Tech

Server-rendered SVG charts in PHP

## Delivery

- static site — detailed write-up page + README, no hands-on widgets

## What I worked on

`Chart::bars()` and `Chart::sparkline()` in `app/DesignSystem/Examples/Chart.php` of a Laravel design system (components-kitchen-sink), then the `Chart::donut()` / `Chart::swatch()` pair that landed the next day. The chart is built as a tree of PHP SVG components and painted with Tailwind classes resolved from the active design's `chart` theme group. No client-side chart library, no JSON payload, no JavaScript.

## Origin link

https://github.com/juaniquillo/components-kitchen-sink/blob/main/app/DesignSystem/Examples/Chart.php

## What I think happens

The server builds an SVG component tree and the design supplies the classes. I can follow the individual `rect` / `path` calls, but I don't see how the design's theme lookup plugs into that tree, or what happens when a design ships no chart theme.

## What confuses me / what I need

- Why build charts on the backend at all instead of Chart.js or D3? What am I giving up?
- How does the `chart` palette resolve, and why is a single `catch` enough for both a missing theme file and a missing variant? Why is `currentColor` the safe fallback?
- The coordinate math: why `232×96`, why `step = 20`, why a baseline at `72`, why the `max(2, ...)` floor — and where the sparkline's `116 / 22 / 30` come from.
- Tailwind classes inside SVG: how do `fill-*` / `stroke-*` classes apply to a `<rect>`, what makes `group-hover` work there, and what breaks when Tailwind cannot see the literals?
- Accessibility: why one chart is `role="img"` with a label while the sparkline is `aria-hidden="true"`, and what the per-bar `<title>` adds.
- The donut: how does a dash on a `<circle>` become a slice, why does the legend need a different class (`bg-*`) than the ring (`stroke-*`), and why do the slices differ by opacity instead of colour?
