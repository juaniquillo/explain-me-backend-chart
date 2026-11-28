# explain-me-backend-chart

Server-rendered SVG charts in PHP — the chart is a component tree built in backend code, and the design system supplies the paint as Tailwind class names.

**Demo:** no hosted deploy; build and serve it locally in two commands (see [How demo works](#how-demo-works)).

> Lineage: this lesson repo follows [`explain-me-template`](https://github.com/juaniquillo/explain-me-template). The code being explained is [`components-kitchen-sink/app/DesignSystem/Examples/Chart.php`](https://github.com/juaniquillo/components-kitchen-sink/blob/main/app/DesignSystem/Examples/Chart.php).

## What

`Chart::bars()` is a static PHP method that takes twelve numbers and returns an **SVG component tree**: twelve `<rect>` bars inside `<g class="group">` wrappers, a `<line>` baseline, twelve `<text>` month labels, and a root `<svg>` that declares `role="img"` and an accessible name. `Chart::sparkline()` does the same for a trend line, and `Chart::donut()` for a part-to-whole ring — slices are stroked circles revealed by `stroke-dasharray`, with no arc drawing at all. `Chart::swatch()` repaints the theme's stroke as a background so the HTML legend beside the ring matches it. None of the four knows a colour.

What makes this a design-system component rather than a chart-library function is `palette()`: it asks the active `Design` for four Tailwind class strings from a `chart` **theme group**, and falls back to `fill-current` / `stroke-current` when that design ships no such group. Paint is resolved in PHP; CSS applies it.

Stack-local vocabulary used below:

- **SVG** — XML markup the browser draws. `viewBox` defines an internal coordinate system; the element is then scaled to its CSS box, so all chart numbers are in "viewBox units", never pixels.
- **Component tree** — objects holding a tag name, attributes and children. The origin builds them with `Juaniquillo\SvgBackendComponents\SvgBackendComponent` and renders them through Laravel Blade (`Blade` = Laravel's PHP templating engine). This demo builds the same tree and renders it by string concatenation, so it needs no framework.
- **Theme group** — one PHP file per group that `return`s an array of `variant => CSS class string`, e.g. `themes/classic/chart.php`.
- **Tailwind** — utility CSS framework. `fill-blue-600` is a class that compiles to `fill: <blue-600>`; the class name only works if Tailwind saw it at build time.

## Why

Server-rendered admin panels already have a rendering pipeline. Adding a chart library adds a second one: a JSON endpoint, a hydration step, a bundle to keep alive, and a theming model that has to be re-taught every library upgrade.

This file chooses the opposite trade. The chart is a document:

- **No JavaScript, no chart library.** The markup is final when the response leaves the server, so it survives `curl`, print stylesheets, email and screenshot tests.
- **One theming seam.** A design's look is a theme file; the chart asks the design, never the other way round. Five designs, one chart function, and dark mode is a `dark:` half inside the same class string.
- **Honest cost.** No zoom, pan, brush or crosshair; the only tooltip is a native `<title>`; the numbers are in the markup, so a public chart of sensitive figures is public. That is why the origin treats the bar chart as a labelled summary image and the sparkline as pure decoration next to a KPI number.

It fits a trend indicator in a dashboard card. It does not fit a chart a reader is meant to explore.

## How demo works

`src/` is a dependency-free PHP 8.3 port of the origin file, plus the page this lesson is written on. The page is not a mock-up: `php src/build.php` runs the same `Chart::bars()`, `Chart::donut()` and `Chart::sparkline()` calls at build time and writes the result into `dist/index.html`.

What the page demonstrates, in order:

1. **The pipeline** — values → geometry → component tree → markup, with paint joining at the tree step.
2. **Four designs, one call** — Classic, Soft, an incomplete theme, and a design with no chart theme. Hover a column (the hover target is a transparent full-height `rect`, not the bar), then toggle dark mode. The next section repeats the same four designs as donuts with a legend.
3. **Walkthrough** — the geometry, the class composition, the accessibility contract, the sparkline, and the donut's dash-and-offset trick, each linked to a real line in the listing. The three listings collapse (the file name is the toggle, `Chart.php` starts open); following a ref opens the listing it points into and scrolls to the line.
4. **Gotchas** — the five confusions from `TOPIC.md`.

One serving story, not two: `npm run build` produces `dist/`, and that directory is what gets served. There is no dev server and no second pipeline.

```sh
npm ci
npm run build     # php src/build.php -> dist/index.html, then Tailwind -> dist/app.css
npm run serve     # php -S 127.0.0.1:8000 -t dist
npm run lint      # php -l over every PHP file under src/
```

- **Runtime:** PHP 8.3+ (built and verified on 8.4.16), Node 20+ for the CSS step only (verified on 26.13 / npm 11.20). No `.env`, no Composer.
- **Build output:** `dist/` is servable and self-contained — `index.html`, `app.css`, `robots.txt`, no external requests. Deploy = serve that directory statically.
- **Dependencies (dev only):** `tailwindcss@4` and `@tailwindcss/cli@4`. Tailwind is not decoration: it *is* the paint. The markup says `fill-indigo-600`; without the stylesheet that class means nothing.
- **Reproducibility:** the page is generated by `src/build.php` from the files it prints (pattern (b) in `src/README.md`) — listings are read from disk into collapsible `<details>` blocks, and every `file:line` reference is resolved by searching the real file, so a refactor fails the build instead of silently citing the wrong line.
- **Origin snapshot:** `src/origin/Chart.php` is a byte-identical copy of the origin at commit `6987fdb`, checked in so the citations survive upstream changes. It keeps the original line numbers, and the build asserts its SHA-256.

## Verified

Run on a clean copy with no `dist/`, then served with `php -S`:

```sh
curl -s http://127.0.0.1:8000/ | grep -o '<g class="group"' | wc -l        # 48 = 4 designs x 12 columns
curl -s http://127.0.0.1:8000/ | grep -o 'stroke-dasharray="[0-9]' | wc -l  # 12 = 4 designs x 3 slices
curl -s http://127.0.0.1:8000/ | grep -o 'class="ref"' | wc -l             # 45 refs, all resolving
grep -c 'bg-blue-600' dist/app.css                                         # 1 = the safelisted legend swatch
```

- `php src/build.php` — 12 assertions against the rendered markup: donut is 4 circles / 3 dashed / 2 labels, dash lengths sum to the circumference, centre reads `€67.7k`, slice opacities are 1 / 0.6 / 0.35, the legend derives a `bg-*` class, no bar markup carries a colour literal, and the origin snapshot still hashes to `6987fdb`.
- Deterministic: a second build leaves `dist/index.html` byte-identical (same SHA-256).
- Lighthouse **100/100/100** for accessibility, best practices and SEO, in light **and** dark.
- `php -l` clean over 16 files, including the snapshot.

## Usage

```php
use ExplainMe\Chart;
use ExplainMe\Theme\Design;
use ExplainMe\Theme\ThemeManager;

$design = new Design('classic', 'Classic', new ThemeManager(__DIR__.'/themes/classic'));

echo Chart::bars(
    $design,
    [4.1, 4.4, 3.9, 4.8, 5.2, 5.0, 5.6, 5.9, 5.4, 6.1, 6.4, 6.9],
    ['J', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D'],
    'Revenue by month, January to December',
    ['January · €4.1k', 'February · €4.4k'], // optional, one <title> per bar
)->toHtml();
```

In the origin the same call happens inside a Blade view and renders with `{{ $chart }}`; `SvgBackendComponent` implements Laravel's `Htmlable`, so Blade does not escape it.

The donut takes channels and a label; the legend is built by the caller from `swatch()`:

```php
$channels = [
    ['label' => 'Direct', 'value' => 31.1],
    ['label' => 'Partners', 'value' => 21.0],
    ['label' => 'Referrals', 'value' => 15.6],
];

echo Chart::donut($design, $channels, 'Revenue share by channel')->toHtml();

foreach ($channels as $index => $channel) {
    $swatch = Chart::swatch($design, $index);
    // <span class="dot {swatch['class']}" style="opacity: {swatch['opacity']}">
}
```

## Code walkthrough

The page has the full annotated walkthrough; the short version:

1. **Values → heights.** `src/app/Chart.php:46` guards the divisor, `:60` does the only statistics in the file: `value / max * 60`, rounded, floored at 2 so a zero month still paints a stub.
2. **Heights → bars with paint.** `:62` draws at `y = 72 - height` (SVG's y axis points down). `:67` is a single concatenated class string: accent for the last column, muted for the rest, four shared hover/motion utilities. No colour, no `fill` attribute.
3. **Bars → columns.** `:83` wraps each bar in `<g class="group">`, `:88` adds a transparent full-column hover target painted *under* the bar, `:91` adds the month label.
4. **Columns → one image.** `:112` sets the 232×96 coordinate box, `:117` the `role="img"` + `aria-label` contract, `:123` the baseline.
5. **Palette.** `src/app/Chart.php:339` builds the four lookups (plus the derived `swatch`); `:362` catches `ThemeDoesNotExist` and returns `fill-current` etc. The two ways to miss are in `src/app/Theme/ThemeManager.php:62` (no file) and `:68` (no variant).
6. **Donut.** `src/app/Chart.php:141` — one circumference, one circle per channel, two dash attributes, and a `rotate(-90 60 60)` on the group so the first slice starts at twelve o'clock. Opacity comes from `:255`, and the legend's `bg-*` from `:355`.

## Interactive examples and graphs

Open the built page. The four chart cards are real output, not images: hovering a column lifts the bar and its label through `group-hover:*`, and the theme toggle rewrites `data-theme` on `<html>` with no re-render of the chart (the `dark:` halves are already in the class string).

Two of the cards are fallbacks and worth comparing: both render `fill-current`, and because `currentColor` resolves to each card's own text colour, one comes out rose and the other teal. That difference is the *absence* of a theme, not a theme.

## Gotchas

- **One catch covers two failures, but not a third.** A missing theme file (`src/app/Theme/ThemeManager.php:62`) and a missing variant (`:68`) both throw `ThemeDoesNotExist`, so `src/app/Chart.php:362` handles both. A broken theme *folder* throws `IncorrectThemePath` (`:45`) and an unset path throws `RuntimeException` (`:39`) — neither is caught, on purpose: a misconfigured design must fail loudly instead of silently rendering unthemed.
- **A partially written theme is not partially themed.** `palette()` builds its array variant by variant (`src/app/Chart.php:349`), so a theme with accent/stroke/muted but no grid throws on the fourth lookup and the whole array is discarded. See the "Incomplete theme" card.
- **`currentColor` is the fallback because it is the only value guaranteed legible.** It resolves to the card's text colour, which the design system already tuned for light and dark. One colour cannot express two roles, so unthemed designs fake "muted" with `opacity="0.35"` (`:371`) while themed designs set `mutedOpacity` to `'1'` and get a real second colour (`:359`).
- **The 2-unit floor is a presentation choice.** `max(2, …)` (`:60`) keeps zero months visible but flattens every value below ~3% of the maximum to the same height. Negative values are not handled at all — the height goes negative and the bar inverts; the origin assumes non-negative, non-empty revenue data.
- **The last column's hover target overflows the canvas.** `Shape::rect($index * $step, 0, $step, 96)` (`:88`) gives column 11 the range 220–240 while the viewBox stops at 232, so its hit area is clipped to 8 units. Harmless, but it explains a failing hover test on the last bar.
- **Tailwind only emits what it can see.** Theme strings are literals in `src/themes/*/chart.php`, scanned via the `@source` lines in `src/assets/input.css:7`. Build a class name dynamically (`"fill-{$colour}-600"`) and you get markup referencing a class the stylesheet never generated: no error, no paint.
- **`role="img"` flattens the subtree.** The bar chart announces one name (`src/app/Chart.php:117`), not twelve data points; the per-bar `<title>` (`:74`) is a pointer tooltip, not a data table. If the numbers matter, add a visually hidden `<table>` beside the SVG. The sparkline takes the opposite call — `aria-hidden="true"` (`:309`) because the KPI number beside it already carries the value. The donut is the middle case: its `<desc>` (`:141`) enumerates every channel with value and share, which is affordable at three slices and unreadable at twelve.
- **`font-size="6"` is not 6 CSS pixels** (`:100`). SVG text scales with the viewBox: on a 322 px card the 232-unit box scales by 1.39, so month labels render at roughly 8 px, and smaller on narrower cards. Real text reflows; SVG text shrinks.
- **The donut's ring is a stroke, not a wedge.** `src/app/Chart.php:151` computes one circumference and `:146` guards the total; every slice is the same `<circle r="45">` stroked 16 wide, disclosed only by `stroke-dasharray` (`:167`) and `stroke-dashoffset` (`:170`). Consequences: no per-slice gradient or rounded corners, hairline seams where butt caps meet (rounding to `%.2f`), a slice that rounds to `0.00` disappears, and the offsets accumulate rounding error around the ring.
- **Slice identity is a three-step opacity ladder.** `sliceOpacity()` (`:255`) returns 1, 0.6, 0.35 and wraps, so a fourth channel reuses the first slice's opacity and — because the ring closes — sits directly against it. Two neighbours at equal opacity read as one arc. Separation is lightness only, with no hue shift.
- **`swatch()` builds a class Tailwind never sees.** `:355` rewrites the theme's `stroke-*` into `bg-*` at runtime, so `bg-blue-600` exists in no scanned file and gets no CSS. In the origin the indigo legend survives only because `soft/button.blade.php` happens to contain `bg-indigo-600`; I found no such literal for classic. This demo fixes it with the `@source inline(...)` safelist in `src/assets/input.css:15` — the standing rule being: never compute a class name if you want its CSS.
- **The donut is revenue-shaped.** `€`, `k` and "of revenue" (`:226`) are literals in the centre text and the `<desc>`, so passing order counts makes the middle of the ring lie. `?: 1` (`:146`) turns an all-zero series into a full track reading `€0k` and 0%, and each share is rounded on its own so the printed percentages can total 99 or 101.

## Sources

1. `src/app/Chart.php` (this repo) — the port being explained, plus `src/app/Theme/ThemeManager.php`, `src/app/Svg/*`, `src/themes/*/chart.php`, and `src/build.php` which renders the page.
2. Origin: [`components-kitchen-sink/app/DesignSystem/Examples/Chart.php`](https://github.com/juaniquillo/components-kitchen-sink/blob/6987fdb128042f97421705871a2a7c42cd844f92/app/DesignSystem/Examples/Chart.php) — pinned to commit `6987fdb`, the revision the `file:line` refs in this README point at.
3. Docs consulted:
   - [`svg-backend-components`](https://github.com/juaniquillo/svg-backend-components) README — `SvgBackendComponent`, `SvgComponentFactory`, `SvgShape`, `SvgPath`, `SvgRenderer`.
   - [`base-backend-component`](https://github.com/juaniquillo/base-backend-component) — `Concerns/IsThemeManager::processTheme()`, `Exceptions/ThemeDoesNotExistsException`, `Exceptions/IncorrectThemePathException`.
   - [`backend-design-system`](https://github.com/juaniquillo/backend-design-system) — `Designs/Design`.
   - Origin repo: `resources/views/backend-design-system/{classic,soft}/chart.blade.php` and `tests/Feature/DesignSystem/DashboardExampleTest.php` (which asserts the `fill-current` fallback, twelve groups and two rects per column).

## Template friction

Observed while doing this lesson:

- **`**Live demo:** <url>` is mandatory for web lessons, but the template has no deploy step and this repo has no host.** I omitted the line rather than fake one. Suggest making it optional ("local serve command" as the alternative), or adding a one-line deploy checklist to `prompt.md`.
- **Step 0 asks to "take the topic from the user's message as the seed", but the documented first message is `Explain me <topic>.`** When the user's message carries only an origin URL, the topic name has to be inferred (here: from the repo name plus the file). Suggest: "if the user names an origin file, propose the Tech line and confirm it."
- **"One primary run command … one must be primary and servable"** assumes `npm run dev`-style tooling. A built static site needs a build and a serve; the PHP line in `src/README.md:12` (`php src/demo.php`) assumes CLI output, not a page. Suggest documenting the "build then serve" pair as the standard for built static delivery.
- **Gotchas require `file:line` refs, but origin files in other repos are not stable.** I pinned line numbers to `main` at the time of writing and said so. Suggest a convention (pin a commit SHA, or cite `symbol()` plus line).
- **Nothing in the template says how to keep generated listings in sync with the true source.** I ended up resolving every `file:line` by searching the file at build time so a drift fails the build. That pattern is worth blessing in `src/README.md` next to patterns (a)/(b)/(c).
- **A lesson can grow after it ships.** The origin file gained a `donut()` and a `swatch()` a day after round 1. The template has no guidance for "the thing you explained changed": amend `TOPIC.md`, re-run, or start a second repo? I amended `TOPIC.md` and treated it as round 2 of the same lesson, but that is a judgement call the template could make for me.

How could the template improve for you? Add it here; the consolidated proposal — target files, replacement text, evidence from the other four lessons — is in [`BACKPORT.md`](BACKPORT.md).
