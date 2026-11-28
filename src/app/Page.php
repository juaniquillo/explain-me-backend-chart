<?php

declare(strict_types=1);

namespace ExplainMe;

use RuntimeException;

/**
 * The write-up page: HTML shell, prose, code listings with real line anchors.
 *
 * Evidence pattern (b) from src/README.md: this is the committed generator, the
 * files it prints are the true sources. Nothing is copied by hand — every
 * listing is read from disk at build time and every `file:line` reference is
 * resolved by searching that same file, so the page cannot cite a line that
 * does not exist. If a needle goes missing the build fails.
 */
final class Page
{
    private const ROOT = __DIR__.'/../..';

    private const ORIGIN = 'https://github.com/juaniquillo/components-kitchen-sink/blob/6987fdb128042f97421705871a2a7c42cd844f92/app/DesignSystem/Examples/Chart.php';

    private const TEMPLATE = 'https://github.com/juaniquillo/explain-me-template';

    /** @var list<array{0:string,1:string}> */
    private const SECTIONS = [
        ['the-idea', 'The one idea'],
        ['why', 'Why build charts on the server'],
        ['how', 'How this demo works'],
        ['charts', 'The charts, in four designs'],
        ['donuts', 'The donut, in four designs'],
        ['walkthrough', 'Walkthrough'],
        ['gotchas', 'Gotchas'],
        ['sources', 'Sources'],
    ];

    /**
     * @param  list<array{design: string, note: string, bars: string, sparkline: string, donut: string, legend: list<array<string, mixed>>, total: string, tone: ?string, themed: bool}>  $demos
     */
    public static function render(array $demos): string
    {
        $html = self::document(implode("\n", [
            self::headInner(),
            self::header(),
            self::toc(),
            self::main($demos),
            self::footer(),
        ]));

        self::assertAnchors($html);

        return $html;
    }

    /**
     * Every `file:line` ref must land on a line that is actually listed.
     *
     * Refs are only useful if they resolve; a ref to a file the page does not
     * print would scroll nowhere. Failing here keeps the build honest instead
     * of shipping dead links.
     */
    private static function assertAnchors(string $html): void
    {
        preg_match_all('/href="#([^"]+)"/', $html, $matches);

        $missing = [];

        foreach (array_unique($matches[1]) as $id) {
            if (! str_contains($html, 'id="'.$id.'"')) {
                $missing[] = $id;
            }
        }

        if ($missing !== []) {
            throw new RuntimeException('Dead in-page anchors: '.implode(', ', $missing).'. A ref points at a file the page does not list.');
        }
    }

    private static function document(string $body): string
    {
        $toggle = <<<'JS'
(function () {
  var button = document.querySelector('[data-theme-toggle]');
  function paint() {
    var dark = document.documentElement.dataset.theme === 'dark';
    button.textContent = dark ? 'Light' : 'Dark';
    button.setAttribute('aria-label', dark ? 'Switch to light theme' : 'Switch to dark theme');
  }
  button.addEventListener('click', function () {
    var next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = next;
    try { localStorage.setItem('theme', next); } catch (error) {}
    paint();
  });
  paint();
})();
JS;

        $button = '<button type="button" class="theme-toggle" data-theme-toggle aria-label="Switch to dark theme">Dark</button>';

        // Refs point into listings that can be collapsed, and a closed
        // <details> has no layout to scroll to. Open the one being targeted,
        // then let the browser land on the line.
        $reveal = <<<'JS'
(function () {
  function reveal(hash) {
    var element = hash && hash.length > 1 ? document.getElementById(hash.slice(1)) : null;
    if (!element) return;
    var details = element.closest('details');
    if (details && !details.open) details.open = true;
    element.scrollIntoView({ block: 'center' });
  }
  if (location.hash) reveal(location.hash);
  window.addEventListener('hashchange', function () { reveal(location.hash); });
  document.addEventListener('click', function (event) {
    var link = event.target.closest('a[href^="#"]');
    if (link) reveal(link.getAttribute('href'));
  });
})();
JS;

        return "<!DOCTYPE html>\n<html lang=\"en\">\n<head>\n".self::headInner()."</head>\n<body>\n"
            .$button."\n".$body
            .'<script>'.$toggle.'</script>'."\n"
            .'<script>'.$reveal.'</script>'."\n"
            ."</body>\n</html>\n";
    }

    private static function headInner(): string
    {
        $title = 'Charts that are born on the server — explain-me-backend-chart';

        // Runs before first paint so a dark-mode reader never sees a white flash.
        // Without JS the page stays light; nothing breaks.
        $boot = <<<'JS'
(function () {
  var stored = null;
  try { stored = localStorage.getItem('theme'); } catch (error) {}
  var dark = stored ? stored === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
  document.documentElement.dataset.theme = dark ? 'dark' : 'light';
})();
JS;

        return <<<HTML
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title>{$title}</title>
<meta name="description" content="How a Laravel design system renders SVG charts in PHP: geometry, component tree, theme-resolved Tailwind paint and the currentColor fallback.">
<link rel="stylesheet" href="./app.css">
<script>{$boot}</script>

HTML;
    }

    private static function header(): string
    {
        $origin = self::ORIGIN;

        return <<<HTML
<header class="shell page-head">
  <p class="eyebrow">explain-me · backend chart</p>
  <h1>Charts that are born on the server</h1>
  <p class="lede"><code>Chart::bars()</code> turns twelve numbers into an SVG bar chart with no
    JavaScript, no chart library and no colours of its own. The colours arrive as Tailwind class
    names from whichever design is active — so the same chart is blue on one design, indigo on the
    next, and inherits the card's text colour on a design that ships no chart theme at all. Two more
    shapes live in the same file, a sparkline and a donut, and they pay the same price: geometry is
    theirs, paint is the design's.</p>
  <p class="meta">
    <span>PHP 8.3+</span>
    <span>0&nbsp;KB of client JavaScript</span>
    <span><a href="{$origin}">origin: Chart.php</a></span>
    <span><a href="#walkthrough">jump to the code</a></span>
  </p>
</header>

HTML;
    }

    private static function toc(): string
    {
        $items = '';

        foreach (self::SECTIONS as $index => [$id, $label]) {
            $number = $index + 1;
            $items .= "<li><a href=\"#{$id}\"><span class=\"toc-n\">{$number}</span>{$label}</a></li>";
        }

        return <<<HTML
<nav class="shell toc" aria-label="Lesson sections">
  <ol>{$items}</ol>
</nav>

HTML;
    }

    /** @param list<array<string, mixed>> $demos */
    private static function main(array $demos): string
    {
        return '<main id="main" class="shell">'."\n"
            .self::idea()
            .self::why()
            .self::how()
            .self::charts($demos)
            .self::donuts($demos)
            .self::walkthrough()
            .self::gotchas()
            .self::sources()
            .'</main>'."\n";
    }

    private static function idea(): string
    {
        $bars = self::ref('src/app/Chart.php', 'public static function bars');
        $palette = self::ref('src/app/Chart.php', 'private static function palette');

        return self::section('the-idea', 'The one idea', <<<HTML
<p>A chart is usually a <em>runtime</em> thing: data goes to the browser, a library measures the
  container, and JavaScript draws. Here it is a <em>build</em> thing. The server receives numbers,
  computes coordinates, assembles a tree of SVG elements, and ships the finished markup. The
  browser only has to paint it.</p>

<div class="pipeline" role="img" aria-label="Values become geometry, geometry becomes a component tree, the tree becomes markup, and design classes join at the tree step.">
  <div class="pipe"><b>values</b><span>12 numbers</span></div>
  <div class="pipe-arrow" aria-hidden="true">→</div>
  <div class="pipe"><b>geometry</b><span>share of 60 units</span></div>
  <div class="pipe-arrow" aria-hidden="true">→</div>
  <div class="pipe"><b>tree</b><span>svg › g › rect</span></div>
  <div class="pipe-arrow" aria-hidden="true">→</div>
  <div class="pipe"><b>markup</b><span>one string</span></div>
</div>

<p>Four things make that work, and they are the four things worth understanding:</p>

<ol class="steps">
  <li><strong>Geometry is arithmetic in a fixed box.</strong> {$bars} declares a
    <code>viewBox</code> of <code>0 0 232 96</code> and never measures anything. Every number in the
    method — bar heights, x offsets, the label baseline — is in those units. The browser scales the
    whole box to whatever width the card gives it, so one set of numbers fits every layout.</li>
  <li><strong>The chart is a tree of objects, not a string.</strong> Each <code>rect</code>,
    <code>g</code> and <code>text</code> is a <code>Component</code> carrying attributes and
    children. Composing is just nesting; <code>src/app/Svg/Component.php</code> walks the tree once
    and emits text. That is why the code reads like the markup it produces.</li>
  <li><strong>Paint is a class name chosen by a design.</strong> {$palette} asks the active
    design for four CSS class strings — <code>accent</code>, <code>stroke</code>,
    <code>muted</code>, <code>grid</code> — and puts them in <code>class</code> attributes. The
    chart never picks a colour. The design does, and the stylesheet applies it.</li>
  <li><strong>When there is no paint, the chart borrows the text colour.</strong> That single
    fallback is what lets one chart component live in a design system where five designs exist and
    only some of them bothered to theme charts.</li>
</ol>

<p>The consequence is unusual and worth sitting with: the same PHP function produces
  <code>fill-blue-600</code> in one request and <code>fill-current</code> in another, and neither
  string is a colour. The colour is decided downstream, in CSS.</p>

<p>Three shapes share that seam: bars (value as height), a sparkline (value as position along a
  line) and a donut (value as arc length). They share no geometry code — only <code>palette()</code>
  and the fallback. That split is the whole design: geometry varies per chart, paint never does.</p>
HTML);
    }

    private static function why(): string
    {
        $bars = self::ref('src/app/Chart.php', 'public static function bars');

        return self::section('why', 'Why build charts on the server', <<<HTML
<p>The short answer: because the thing being drawn is a <em>document</em>, not an
  <em>application</em>. A dashboard card saying "orders per month, up 18%" is decoration plus one
  highlighted value. Shipping 60&nbsp;KB of charting library and a JSON endpoint to draw twelve
  rectangles is a bad trade. {$bars} is a page-render cost, gets cached with the page, and works in
  a print stylesheet, an email, or <code>curl</code>.</p>

<div class="table-wrap">
<table>
  <thead>
    <tr><th scope="col">Concern</th><th scope="col">Server-rendered SVG (this)</th><th scope="col">Client chart library</th></tr>
  </thead>
  <tbody>
    <tr><th scope="row">Data on the wire</th><td>The markup is final; no JSON endpoint for the chart.</td><td>JSON payload plus a hydration step.</td></tr>
    <tr><th scope="row">Interaction</th><td>Hover highlight and native <code>&lt;title&gt;</code> tooltips. No zoom, pan, brush or crosshair.</td><td>All of it, plus client-side filtering of the series.</td></tr>
    <tr><th scope="row">Theming</th><td>One <code>chart.php</code> file per design; paint is CSS classes, so dark mode is free.</td><td>Options object, callbacks or a re-render when the theme flips.</td></tr>
    <tr><th scope="row">JavaScript</th><td>None.</td><td>Tens to hundreds of KB.</td></tr>
    <tr><th scope="row">Works in</th><td>Print, email, RSS, screenshot tests, <code>curl</code>.</td><td>Live DOM only.</td></tr>
    <tr><th scope="row">Cost paid</th><td>Server CPU per render (cacheable), and the numbers are in the markup.</td><td>Client CPU and memory; numbers are in the payload anyway.</td></tr>
  </tbody>
</table>
</div>

<p>So the honest framing is not "better than D3". It is a different product: a <strong>trend
  indicator inside a server-rendered admin panel</strong>, where the chart must match the design
  system exactly and must not introduce a second rendering pipeline. If you need a reader to zoom
  into a quarter, this is the wrong tool — and the origin code says as much by giving the sparkline
  <code>aria-hidden</code> and putting the real number in the card beside it.</p>
HTML);
    }

    private static function how(): string
    {
        return self::section('how', 'How this demo works', <<<HTML
<p>This repo ports the origin file to a dependency-free PHP 8.3 mini-library, so the lesson runs on
  <code>php</code> alone: <code>src/app/Svg</code> is the component tree, <code>src/app/Theme</code>
  is the theme resolver, and <code>src/app/Chart.php</code> is the port itself — same signatures,
  same constants, same fallback.</p>

<pre class="cmd"><code>npm ci
npm run build          # php src/build.php + Tailwind CLI -> dist/index.html, dist/app.css
npm run serve          # php -S 127.0.0.1:8000 -t dist
npm run lint           # php -l on every src file</code></pre>

<p>Two dependencies, both dev-only: <code>tailwindcss@4</code> and <code>@tailwindcss/cli@4</code>.
  Tailwind is not decoration here — it <em>is</em> the paint layer. The chart emits
  <code>fill-blue-600</code>; without a stylesheet that class means nothing. No <code>.env</code>,
  no Composer, no build step for the chart itself.</p>

<p class="callout"><strong>Fidelity.</strong> Three deliberate differences from the origin, all
  marked in <code>src/app/Chart.php</code>: the Blade renderer became string building, the
  <code>SvgComponentEnum</code> element names became plain strings, and the base package's cached
  theme manager became a small uncached one. The geometry, the constants, the class composition and
  the exception-driven fallback are unchanged.</p>
HTML);
    }

    /** @param list<array<string, mixed>> $demos */
    private static function charts(array $demos): string
    {
        $cards = '';

        foreach ($demos as $demo) {
            $tone = $demo['tone'] === null ? '' : ' '.$demo['tone'];
            $flag = $demo['themed'] ? '<span class="pill pill-on">themed</span>' : '<span class="pill">fallback</span>';

            $cards .= <<<HTML
<figure class="chart-card">
  <figcaption class="chart-head">
    <span class="chart-name">{$demo['design']}</span>
    {$flag}
  </figcaption>
  <div class="chart-surface{$tone}">
    {$demo['bars']}
    <div class="spark">
      <div class="spark-copy"><span class="spark-total">{$demo['total']}</span><span class="spark-cap">revenue this year</span></div>
      {$demo['sparkline']}
    </div>
  </div>
  <p class="chart-note">{$demo['note']}</p>
</figure>
HTML;
        }

        return self::section('charts', 'The charts, in four designs', <<<HTML
<p>Same <code>Chart::bars()</code> call, same numbers, four designs. Hover a column: the hover
  target is a transparent full-height <code>rect</code>, not the bar, so even a two-unit stub
  responds. Then toggle dark mode — the themed charts carry <code>dark:</code> variants in the same
  class string, so nothing re-renders.</p>

<div class="chart-grid">
{$cards}
</div>

<p>Two of those cards are fallbacks, and they are the interesting ones. "Incomplete theme" has a
  <code>chart.php</code> that defines <code>accent</code>, <code>stroke</code> and
  <code>muted</code> but not <code>grid</code>; "No chart theme" has no <code>chart.php</code> at
  all. Both end up at <code>fill-current</code> — and because <code>currentColor</code> resolves to
  the card's own text colour, each fallback chart is tinted differently from the other. That is not
  a theme leaking; it is the absence of one.</p>
HTML);
    }

    /** @param list<array<string, mixed>> $demos */
    private static function donuts(array $demos): string
    {
        $cards = '';

        foreach ($demos as $demo) {
            $tone = $demo['tone'] === null ? '' : ' '.$demo['tone'];
            $flag = $demo['themed'] ? '<span class="pill pill-on">themed</span>' : '<span class="pill">fallback</span>';

            $legend = '';

            foreach ($demo['legend'] as $item) {
                $legend .= '<li><span class="legend-dot '.$item['swatch']['class'].'" style="opacity: '.$item['swatch']['opacity'].'"></span>'
                    .'<span>'.$item['label'].' · '.$item['share'].'%</span></li>';
            }

            $cards .= <<<HTML
<figure class="chart-card">
  <figcaption class="chart-head">
    <span class="chart-name">{$demo['design']}</span>
    {$flag}
  </figcaption>
  <div class="chart-surface{$tone}">
    {$demo['donut']}
    <ul class="legend">
      {$legend}
    </ul>
  </div>
  <p class="chart-note">{$demo['note']}</p>
</figure>
HTML;
        }

        return self::section('donuts', 'The donut, in four designs', <<<HTML
<p>Third shape, same seam. <code>Chart::donut()</code> takes channels instead of months, but it asks
  the design for the same four variants and falls back the same way. Where the bars encode value as
  height, the donut encodes it as arc length — and draws not one arc to do it.</p>

<div class="chart-grid">
{$cards}
</div>

<p>The ring is four circles: a faint track plus one per channel, all stroked 16 units wide. A slice
  is disclosed by two numbers, <code>stroke-dasharray</code> and <code>stroke-dashoffset</code>, and
  the group holding them is rotated a quarter turn so the first slice starts at twelve
  o'clock.</p>

<p>Slices are told apart by <em>stepped opacity</em> — 1, 0.6, 0.35 — rather than new theme
  variants. That is why a design that only knows about <code>stroke</code> still gets a readable
  donut, and why a fourth channel would repeat the first slice's opacity: the step list is three
  long and wraps, so two neighbours can end up equally opaque at the seam.</p>

<p>The legend under each ring is painted by <code>Chart::swatch()</code>, which takes the design's
  <code>stroke-*</code> class and rewrites it into a <code>bg-*</code> one at runtime. That is the
  most fragile line in the file, and it gets its own gotcha below.</p>
HTML);
    }

    private static function walkthrough(): string
    {
        $height = self::ref('src/app/Chart.php', '$height = max(2');
        $bar = self::ref('src/app/Chart.php', '$bar = Shape::rect');
        $group = self::ref('src/app/Chart.php', '$columns[] = Component::make');
        $root = self::ref('src/app/Chart.php', '->setViewBox(0, 0, 232, 96)');
        $palette = self::ref('src/app/Chart.php', 'private static function palette');
        $spark = self::ref('src/app/Chart.php', 'public static function sparkline');
        $theme = self::ref('src/themes/classic/chart.php', "'accent' =>");
        $process = self::ref('src/app/Theme/ThemeManager.php', 'public function processTheme');
        $donut = self::ref('src/app/Chart.php', 'public static function donut');
        $circle = self::ref('src/app/Chart.php', '$circumference = 2 * M_PI * $radius');
        $dash = self::ref('src/app/Chart.php', "'stroke-dasharray' =>");
        $offset = self::ref('src/app/Chart.php', "'stroke-dashoffset' =>");
        $rotate = self::ref('src/app/Chart.php', "'rotate(-90 60 60)'");
        $opacity = self::ref('src/app/Chart.php', 'private static function sliceOpacity');
        $swatch = self::ref('src/app/Chart.php', 'public static function swatch');
        $swatchLine = self::ref('src/app/Chart.php', "'swatch' => str_replace");

        return self::section('walkthrough', 'Walkthrough', <<<HTML
<h3>1. Values become heights</h3>
<p>{$height} does all the statistics the chart has: divide by the maximum, multiply by 60, round.
  The tallest month becomes a 60-unit bar; everything else is proportional. The <code>max(2, …)</code>
  floor is a presentation choice — a month with zero orders still paints a visible stub, so the
  series reads as "a bad month" instead of "missing data".</p>

<h3>2. Heights become bars, and paint becomes a class</h3>
<p>{$bar} draws at <code>y = 72 - height</code>, because SVG's y axis points down and the baseline is
  at 72. The paint is one concatenated string: the palette's <code>accent</code> for the last column
  (the one being announced), <code>muted</code> for the rest, then four Tailwind utilities shared by
  every bar. Note what is <em>not</em> here: any colour, any <code>fill</code> attribute.</p>

<h3>3. Bars become columns, with a hit area and a label</h3>
<p>{$group} wraps each bar in a <code>&lt;g class="group"&gt;</code> and adds two things that are easy
  to miss. First, a transparent <code>rect</code> the full height and width of the column, painted
  before the bar: it is the hover target, so hovering empty space above a short bar still lights it
  up. Second, the month label as a real <code>&lt;text&gt;</code> at <code>y="86"</code>, centred on
  the bar.</p>

<h3>4. Columns become one labelled image</h3>
<p>{$root} sets the coordinate box and the accessibility contract: <code>role="img"</code>,
  <code>aria-label</code>, plus <code>&lt;title&gt;</code> and <code>&lt;desc&gt;</code> children.
  The children are spread with <code>...\$columns</code> so the tree is one flat list: title, desc,
  baseline, twelve groups.</p>

<h3>5. The sparkline reuses everything except the geometry</h3>
<p>{$spark} normalises into a 120×32 box and inverts y the same way, then draws three elements: an
  area (<code>path</code> with a close to the floor), the line (<code>polyline</code>, <code>fill="none"</code>
  or it floods the box), and an end dot. Same palette, same fallback, different shape — and
  <code>aria-hidden="true"</code> because the number next to it is the data.</p>

<h3>6. The donut reuses the palette and throws the rectangles away</h3>
<p>{$donut} computes a circumference from a 45-unit radius {$circle}, then paints every channel as the
  same circle. No slice is shaped like a slice — two attributes do all the work.
  <code>stroke-dasharray="length circumference"</code> {$dash} lets exactly one dash show per circle,
  and <code>stroke-dashoffset</code> {$offset} shifts that dash forward by everything already drawn.
  The group is rotated a quarter turn {$rotate} because a circle's stroke starts at three o'clock,
  and rotating the group rather than the SVG keeps the centre text upright.</p>
<p>The slices differ by {$opacity} — a three-step opacity ladder, <code>index % 3</code> — so no new
  theme variant was needed. That ladder wraps, which is the donut's main visual limit. The legend is
  the only consumer of {$swatch}, which rewrites the theme's <code>stroke-</code> prefix into
  <code>bg-</code> ({$swatchLine}) so one colour can fill a dot as well as a ring.</p>

<h3>Where the palette comes from</h3>
<p>A theme group is a PHP file that returns an array of variant → class string. The "classic" design
  ships four variants ({$theme}) and the resolver is a file read plus an array lookup
  ({$process}); that is the entire theming system this chart depends on.</p>

<h3>The port, in full</h3>
<p>Every reference above lands here. The three listings collapse — the file name is the toggle, and
  following a reference opens the listing it points into and scrolls to the line. The port itself
  starts open, because it is the thing being explained; the two supporting files start closed. Line
  numbers are generated from the files at build time.</p>
HTML).self::listing('src/themes/classic/chart.php')
            .self::listing('src/app/Theme/ThemeManager.php')
            .self::listing('src/app/Chart.php', open: true);
    }

    private static function gotchas(): string
    {
        $step = self::ref('src/app/Chart.php', 'step = 20');
        $floor = self::ref('src/app/Chart.php', '$height = max(2');
        $maxGuard = self::ref('src/app/Chart.php', '$max = max($values) ?: 1');
        $hit = self::ref('src/app/Chart.php', "Shape::rect(\$index * \$step, 0, \$step, 96)");
        $catch = self::ref('src/app/Chart.php', '} catch (ThemeDoesNotExist) {');
        $fallback = self::ref('src/app/Chart.php', "'accent' => 'fill-current'");
        $mutedOpacity = self::ref('src/app/Chart.php', "'mutedOpacity' => '0.35'");
        $cast = self::ref('src/app/Chart.php', "'accent' => (string) \$design->themeManager");
        $path = self::ref('src/app/Theme/ThemeManager.php', 'throw new IncorrectThemePath');
        $groupFile = self::ref('src/app/Theme/ThemeManager.php', '$real = realpath($file)');
        $variantFile = self::ref('src/app/Theme/ThemeManager.php', '! array_key_exists($variant, $variants)');
        $role = self::ref('src/app/Chart.php', "'role' => 'img'");
        $hidden = self::ref('src/app/Chart.php', "'aria-hidden' => 'true'");
        $barTitle = self::ref('src/app/Chart.php', "Component::make('title')->setContent(\$tooltips");
        $sparkX = self::ref('src/app/Chart.php', "sprintf('%.1f', \$index");
        $sparkClose = self::ref('src/app/Chart.php', '$area->lineTo(118, 30)');
        $fontSize = self::ref('src/app/Chart.php', "'font-size' => '6'");
        $hoverClass = self::ref('src/app/Chart.php', 'group-hover:brightness-110');
        $circ = self::ref('src/app/Chart.php', '$circumference = 2 * M_PI * $radius');
        $dasharray = self::ref('src/app/Chart.php', "'stroke-dasharray' =>");
        $dashoffset = self::ref('src/app/Chart.php', "'stroke-dashoffset' =>");
        $ladder = self::ref('src/app/Chart.php', 'private static function sliceOpacity');
        $swatch = self::ref('src/app/Chart.php', "'swatch' => str_replace");
        $swatchCall = self::ref('src/app/Chart.php', 'public static function swatch');
        $totalGuard = self::ref('src/app/Chart.php', '$total = array_sum(array_column');
        $share = self::ref('src/app/Chart.php', '$share = (int) round');
        $ofRevenue = self::ref('src/app/Chart.php', "'of revenue'");

        return self::section('gotchas', 'Gotchas', <<<HTML
<p class="lede-small">Each item answers one of the confusions in <code>TOPIC.md</code>.</p>

<h3>1. Why not a chart library</h3>
<p>You give up real interaction. The only tooltip is the SVG <code>&lt;title&gt;</code> element,
  rendered by the browser after a delay, unstylable, and unreachable from the keyboard — SVG shapes
  are not focusable by default. There is no zoom, pan, brush, crosshair, or legend toggling. What you
  get is a chart that is part of the document: one request, no hydration, prints, screenshots,
  emails.</p>
<p>Two costs that surprise people. The chart renders <em>per request</em>, so a dashboard with
  twenty charts does twenty geometry passes — fine, but cache the HTML rather than rebuilding it on
  every hit. And the data is in the markup, so a chart of sensitive numbers is exactly as exposed as
  the page it lives on; there is no separate API to permission.</p>

<h3>2. How the palette resolves, and why one <code>catch</code> is enough</h3>
<p>The design's <code>themeManager</code> is asked for a <em>group</em> (<code>chart</code>) and a
  <em>variant</em> (<code>accent</code>). Resolution is a file read: <code>{$groupFile}</code> looks
  for <code>themes/&lt;design&gt;/chart.php</code> and <code>require</code>s it. There are exactly
  two ways to miss — no such file, or the file exists without that key
  ({$variantFile}) — and both throw <code>ThemeDoesNotExist</code>. That is why the fallback needs
  one catch ({$catch}) and not a chain of conditions.</p>
<p>Equally important is what that catch does <em>not</em> swallow. A design pointing at a folder
  that does not exist throws <code>IncorrectThemePath</code> ({$path}), and an unset path throws a
  plain <code>RuntimeException</code>. Those are bugs in the app, not a design choosing to ship no
  chart theme, so they must fail loudly. Catching <code>\Throwable</code> here would silently
  disguise a broken path as "unthemed" forever.</p>
<p>The fallback is <code>currentColor</code> ({$fallback}) because it is the only value guaranteed to
  be legible: it resolves to the card's text colour, which the design system already tuned for light
  and dark. But one colour cannot express two roles, so "muted" is faked with opacity
  <code>0.35</code> ({$mutedOpacity}). Themed designs need no such trick — their
  <code>muted</code> variant is a lighter colour and <code>mutedOpacity</code> is <code>'1'</code>.</p>
<p>Two sharp edges. First, the array is built variant by variant, so a design that defines three of
  four variants throws on the fourth and loses the <em>whole</em> palette, not just that key — see
  the "Incomplete theme" card. Second, the origin casts each lookup with <code>(string)</code>
  ({$cast}) because the package returns <code>?string</code>; a <code>null</code> would become
  <code>''</code> and emit an empty <code>class</code> attribute instead of failing. In this port
  the resolver never returns null, but the cast stayed, because that is what the origin does.</p>

<h3>3. The coordinate math</h3>
<p><code>232×96</code> is not arbitrary. Twelve columns at <code>step = 20</code> ({$step}) put the
  last bar at <code>x = 220</code>; it is 12 wide, so it ends exactly at 232. The viewBox is the
  series width, which is why the bars touch the right edge and never the left.</p>
<ul class="bullets">
  <li><strong>Baseline 72, band 60.</strong> Bars grow upward from y=72 by at most 60 units, so the
    tallest bar's top edge sits at y=12 — twelve units of headroom under the title.</li>
  <li><strong>Labels at y=86, font-size 6.</strong> Fourteen units below the baseline, ten below the
    bar band. The font size is in viewBox units, not pixels: {$fontSize}. On these cards the 322&nbsp;px
    width scales the 232-unit box by 1.39, so the labels land at roughly 8 CSS pixels. On a narrower
    card they get smaller still — real SVG text scales, it does not reflow.</li>
  <li><strong>The 2-unit floor</strong> ({$floor}) keeps zero months visible, but it also distorts:
    any value below about 3% of the maximum renders the same height.</li>
  <li><strong>Zero and negatives.</strong> {$maxGuard} guards the division, and it only covers a
    maximum of <code>0</code>. An empty array throws from <code>max()</code> before that, and
    negative values are simply not handled — the height goes negative and the bar inverts. The
    origin is a revenue chart; it assumes non-negative, non-empty input.</li>
  <li><strong>The last hit area overflows.</strong> {$hit} gives column 11 the range 220–240, but the
    viewBox stops at 232, so its hover target is clipped to 8 units wide. Barely noticeable; worth
    knowing when a hover test mysteriously fails on the last column.</li>
</ul>
<p>The sparkline is tighter: a 120×32 box, x from 2 to 118 (a 116-unit span, so the first and last
  points sit on the edges rather than half a step in — {$sparkX}), y from 28 down to 6 (a 22-unit band,
  inverted), then a drop to y=30 and <code>Z</code> to close the area ({$sparkClose}). The
  <code>sprintf('%.1f')</code> is not cosmetic: it keeps the emitted path data stable, so two builds
  of the same data produce byte-identical markup instead of <code>0.30000000000000004</code>.</p>

<h3>4. Tailwind classes inside SVG</h3>
<p>Nothing special happens: <code>class</code> is an ordinary attribute on an SVG element, and CSS
  <code>fill</code>, <code>stroke</code>, <code>opacity</code> are ordinary presentation properties.
  <code>fill-blue-600</code> compiles to <code>{ fill: var(--color-blue-600) }</code>;
  <code>fill-current</code> compiles to <code>currentColor</code> — which is the entire fallback
  mechanism from the previous section.</p>
<p><code>group</code> is a marker class on the parent <code>&lt;g&gt;</code>, and
  <code>group-hover:brightness-110</code> ({$hoverClass}) compiles to
  <code>.group:hover .group-hover\:brightness-110</code>. It works in SVG because <code>&lt;g&gt;</code>
  is a real element with a real <code>:hover</code>, and <code>filter</code> applies to SVG shapes.
  Two details make it feel right: the hover target is the transparent column <code>rect</code>, and
  <code>motion-reduce:transition-none</code> disables the fade for readers who asked for less
  motion.</p>
<p>The trap is the build. Tailwind emits CSS only for class names it can <em>see</em> in a scanned
  file. These strings live in PHP arrays, so <code>src/assets/input.css</code> has to
  <code>@source</code> the theme folders; generate a class name dynamically
  (<code>"fill-{\$colour}-600"</code>) and you get no CSS for it, no error, and an unpainted chart.
  The markup still says <code>fill-teal-600</code>, the stylesheet simply never heard of it. It fails
  silently, in production, after working locally.</p>

<h3>5. Accessibility</h3>
<p>The bar chart is one image with a name: <code>role="img"</code> plus <code>aria-label</code>
  ({$role}), a <code>&lt;title&gt;</code> mirroring it, and a <code>&lt;desc&gt;</code> sentence.
  <code>aria-label</code> wins as the accessible name; <code>&lt;title&gt;</code> is the fallback and
  doubles as a hover tooltip on the root; <code>&lt;desc&gt;</code> support is patchy across screen
  readers, so treat it as documentation rather than the primary description.</p>
<p>The per-bar <code>&lt;title&gt;</code> ({$barTitle}) is where intuition misleads. It does give each
  bar a native tooltip. It does <em>not</em> give assistive technology twelve labelled data points,
  because a <code>role="img"</code> subtree is flattened to a single image. So the chart announces
  "Revenue by month, January to December" and nothing else. That is acceptable because the card's job
  is a trend, not a table — but if the numbers themselves matter, the fix is a visually-hidden
  <code>&lt;table&gt;</code> beside the SVG, not more <code>&lt;title&gt;</code> elements.</p>
<p>The sparkline takes the opposite decision ({$hidden} plus <code>focusable="false"</code>):
  <code>aria-hidden</code> removes it from the accessibility tree entirely, because the KPI number
  it decorates is right there and two readings of one value is noise. Decorative means hidden, not
  "described as decorative".</p>
<p>One honest gap remains: the hover tooltips are pointer-only. The chart is not focusable, so a
  keyboard user gets the labels and the accessible name but never the per-month tooltip. If the
  tooltips were the only place a value exists, this chart would be unusable — which is exactly why
  the origin keeps the value in the card text and treats the chart as decoration.</p>
<p>The donut takes the third position, and it is the one worth copying: its <code>&lt;desc&gt;</code>
  enumerates every channel as "Direct €31.1k (46%), Partners €21k (31%)…". A screen reader that
  honours <code>&lt;desc&gt;</code> gets the actual numbers, not just a title. That is affordable
  here because there are three channels; with twelve months it becomes a paragraph nobody wants read
  aloud — which is the bar chart's situation.</p>

<h3>6. The ring is a stroke, not a wedge</h3>
<p>{$circ} is the only geometry the donut has: every slice is the same circle, and the difference
  lives entirely in two attributes. {$dasharray} says "paint this much, then skip a whole
  circumference"; {$dashoffset} slides that dash forward by everything already drawn. That buys a
  very short method and costs three things. A slice is not a filled wedge, so there is no per-slice
  gradient across the ring and no rounding of individual corners. The boundaries are stroke ends
  with butt caps, so rounding to <code>%.2f</code> leaves hairline seams where slices meet, and a
  slice small enough to round to <code>0.00</code> vanishes completely. And because each offset is
  rounded <em>after</em> being accumulated in floating point, the error can compound around the
  ring — which is why the build asserts that the dash lengths still sum to the circumference.</p>

<h3>7. Slice identity is opacity, and the ladder is three long</h3>
<p>{$ladder} returns 1, 0.6, 0.35 and wraps: a fourth channel gets 1.0 again, the same value as the
  first slice — and since the ring closes, slice four sits directly against slice one. Two neighbours
  at equal opacity read as a single arc. Even at three channels the separation is lightness only:
  no hue shift, so 0.6 against 0.35 is a subtle step in dark mode, and nothing but brightness
  distinguishes the slices for a reader who cannot tell them apart. The legend dots use the same
  opacity, so at least the mapping is honest — the dot for "Partners" is exactly as faint as its
  slice.</p>

<h3>8. <code>swatch()</code> builds a class Tailwind never sees</h3>
<p>{$swatch} rewrites the theme's <code>stroke-*</code> class into a <code>bg-*</code> one at
  runtime. Tailwind emits CSS only for literals it finds in scanned files, and
  <code>bg-blue-600</code> exists in no file — it is assembled from <code>stroke-blue-600</code> while
  the page renders. The legend dots therefore carry a class with no rule behind it: no error, no
  paint. In the origin this works by accident at most: the only literal <code>bg-indigo-600</code> I
  found lives in <code>soft/button.blade.php</code>, so the indigo legend is painted by a button,
  and I found no equivalent for classic.</p>
<p>This demo keeps the derivation exactly as the origin has it, then fixes the consequence on purpose
  with one safelist line in <code>src/assets/input.css</code> — which is the standing reminder: never
  compute a class name if you want its CSS. Two related edges. <code>str_replace</code> is naive: a
  theme using <code>stroke-2</code> or an arbitrary value yields nonsense like <code>bg-2</code>, and
  the transformation silently assumes the paint is a stroke variant at all. And {$swatchCall}
  re-resolves the entire palette for every legend row — four theme lookups per dot; the package's
  theme manager caches those, this port does not.</p>
<p>There is a third edge, visible on the two fallback cards: there <code>swatch</code> is
  <code>bg-current</code>, so the dot is painted with <em>whatever colour it inherits</em>. Give the
  legend its own text colour and every dot turns that colour while the ring stays the card's — the
  two stop matching, with no error. This page leaves <code>.legend</code> colourless for exactly that
  reason, which is also the honest fix: in the fallback path, <code>currentColor</code> is only
  consistent if the whole subtree inherits it.</p>

<h3>9. The donut is revenue-shaped</h3>
<p>The centre text, its caption and the <code>&lt;desc&gt;</code> are formatted with literals:
  <code>€</code>, <code>k</code>, and "of revenue" ({$ofRevenue}). Pass order counts and the middle
  of the ring lies about what it is showing. The total is guarded by {$totalGuard}, so an all-zero
  series renders a full track, <code>€0k</code> and 0% in every legend row instead of failing —
  graceful, and useless. And each share is rounded on its own ({$share}), so the printed percentages
  can total 99 or 101: the ring is exact, the labels beside it are not.</p>
HTML);
    }

    private static function sources(): string
    {
        $origin = self::ORIGIN;
        $template = self::TEMPLATE;

        return self::section('sources', 'Sources', <<<HTML
<ol class="sources">
  <li><strong>This repo.</strong> <code>src/app/Chart.php</code> (the port), <code>src/app/Theme/ThemeManager.php</code>,
    <code>src/app/Svg</code>, <code>src/themes/*/chart.php</code> — the thing being explained here,
    rendered by <code>src/build.php</code>.</li>
  <li><strong>Origin.</strong> <a href="{$origin}">components-kitchen-sink — app/DesignSystem/Examples/Chart.php</a>
    — pinned to commit <code>6987fdb</code>. A byte-identical snapshot is checked in at
    <code>src/origin/Chart.php</code>, so the <code>file:line</code> citations in this lesson survive
    any later change upstream.</li>
  <li><strong>Docs consulted.</strong>
    <a href="https://github.com/juaniquillo/svg-backend-components">svg-backend-components</a> README
    (component/factory/shape/path API),
    <a href="https://github.com/juaniquillo/base-backend-component">base-backend-component</a>
    <code>IsThemeManager::processTheme()</code> and <code>ThemeDoesNotExistsException</code>,
    <a href="https://github.com/juaniquillo/backend-design-system">backend-design-system</a>
    <code>Designs/Design</code>, and the origin repo's <code>chart.blade.php</code> theme files plus
    <code>DashboardExampleTest</code> (which asserts the fallback and the twelve groups).</li>
</ol>
HTML);
    }

    private static function footer(): string
    {
        $template = self::TEMPLATE;
        $origin = self::ORIGIN;
        // The page only ships dist/, so a link to src/app/Chart.php would 404.
        // Point at the listing instead; assertAnchors() checks it exists.
        $demo = '#'.self::slug('src/app/Chart.php').'-1';

        return <<<HTML
<footer class="shell page-foot">
  <p>An <a href="{$template}">explain-me</a> lesson · the <a href="{$demo}">demo</a> is a dependency-free PHP port, the <a href="{$origin}">origin</a> is a Laravel package set.</p>
</footer>

HTML;
    }

    private static function section(string $id, string $title, string $body): string
    {
        $number = 0;

        foreach (self::SECTIONS as $index => [$sectionId, $label]) {
            if ($sectionId === $id) {
                $number = $index + 1;
            }
        }

        return <<<HTML
<section class="lesson" id="{$id}" aria-labelledby="{$id}-title">
  <h2 id="{$id}-title"><span class="h2-n">{$number}</span>{$title}</h2>
  {$body}
</section>

HTML;
    }

    /**
     * Renders a whole source file as a highlighted listing with per-line anchors.
     *
     * A <details> element: the file name is the toggle, closed unless asked to
     * start open. The per-line ids exist whether it is open or closed, so
     * Page::assertAnchors() still validates them; the page script opens the
     * right listing when a ref is followed (and without it, <details> is native
     * and still usable).
     */
    private static function listing(string $path, bool $open = false): string
    {
        $lines = self::highlight($path);

        $rows = '';

        foreach ($lines as $index => $html) {
            $number = $index + 1;
            $id = self::slug($path).'-'.$number;
            $rows .= '<span class="line" id="'.$id.'" data-line="'.$number.'">'.$html.'</span>';
        }

        $count = count($lines);
        $openAttribute = $open ? ' open' : '';

        return <<<HTML
<details class="listing"{$openAttribute}>
  <summary>
    <span class="listing-path">{$path}</span>
    <span class="listing-meta">
      <span class="listing-lines">{$count} lines</span>
      <span class="listing-note">true source</span>
    </span>
  </summary>
  <pre class="code"><code>{$rows}</code></pre>
</details>

HTML;
    }

    /**
     * PHP highlighting via the tokenizer. No dependency, and it cannot drift
     * from the file: the source is the input.
     *
     * @return list<string> one HTML string per source line
     */
    private static function highlight(string $path): array
    {
        /** @var list<string> $lines */
        $lines = [''];
        $tokens = token_get_all(self::read($path));

        foreach ($tokens as $token) {
            if (is_array($token)) {
                [$id, $text] = $token;
                $class = self::tokenClass(token_name($id));
            } else {
                $class = 'tok-punc';
                $text = $token;
            }

            $segments = explode("\n", $text);

            foreach ($segments as $index => $segment) {
                if ($index > 0) {
                    $lines[] = '';
                }

                if ($segment === '') {
                    continue;
                }

                $escaped = htmlspecialchars($segment, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

                if ($class === null) {
                    $lines[count($lines) - 1] .= $escaped;

                    continue;
                }

                $lines[count($lines) - 1] .= '<span class="'.$class.'">'.$escaped.'</span>';
            }
        }

        // A file ending in a newline produces one empty trailing line.
        if ($lines !== [''] && end($lines) === '') {
            array_pop($lines);
        }

        return $lines;
    }

    private static function tokenClass(string $name): ?string
    {
        $keywords = [
            'T_DECLARE', 'T_NAMESPACE', 'T_USE', 'T_FUNCTION', 'T_FN', 'T_RETURN', 'T_FOREACH',
            'T_AS', 'T_IF', 'T_ELSE', 'T_ELSEIF', 'T_TRY', 'T_CATCH', 'T_FINALLY', 'T_THROW',
            'T_NEW', 'T_CLASS', 'T_FINAL', 'T_ABSTRACT', 'T_INTERFACE', 'T_TRAIT', 'T_ENUM',
            'T_READONLY', 'T_PUBLIC', 'T_PRIVATE', 'T_PROTECTED', 'T_STATIC', 'T_CONST', 'T_VAR',
            'T_ISSET', 'T_EMPTY', 'T_MATCH', 'T_EXTENDS', 'T_IMPLEMENTS', 'T_INSTANCEOF', 'T_ECHO',
            'T_PRINT', 'T_UNSET', 'T_LIST', 'T_ARRAY', 'T_SWITCH', 'T_CASE', 'T_DEFAULT', 'T_BREAK',
            'T_CONTINUE', 'T_WHILE', 'T_DO', 'T_FOR', 'T_CLONE', 'T_YIELD', 'T_REQUIRE',
            'T_REQUIRE_ONCE', 'T_INCLUDE', 'T_INCLUDE_ONCE', 'T_EXIT', 'T_GLOBAL', 'T_INSTEADOF',
        ];

        return match (true) {
            $name === 'T_VARIABLE' => 'tok-var',
            $name === 'T_LNUMBER' || $name === 'T_DNUMBER' => 'tok-num',
            $name === 'T_CONSTANT_ENCAPSED_STRING' => 'tok-str',
            $name === 'T_COMMENT' || $name === 'T_DOC_COMMENT' => 'tok-comment',
            $name === 'T_OPEN_TAG' || $name === 'T_CLOSE_TAG' || $name === 'T_INLINE_HTML' => 'tok-tag',
            $name === 'T_STRING' || $name === 'T_NAME_QUALIFIED'
                || $name === 'T_NAME_FULLY_QUALIFIED' || $name === 'T_NAME_RELATIVE' => 'tok-name',
            $name === 'T_DOUBLE_COLON' || $name === 'T_OBJECT_OPERATOR'
                || $name === 'T_NULLSAFE_OBJECT_OPERATOR' || $name === 'T_NS_SEPARATOR' => 'tok-op',
            in_array($name, $keywords, true) => 'tok-keyword',
            default => null,
        };
    }

    /**
     * A link to a real line in a real file, resolved by searching for a needle.
     *
     * Fails the build when the needle disappears, so a refactor cannot leave a
     * gotcha pointing at the wrong line.
     */
    private static function ref(string $path, string $needle, ?string $text = null): string
    {
        foreach (explode("\n", self::read($path)) as $index => $line) {
            if (str_contains($line, $needle)) {
                $number = $index + 1;
                $id = self::slug($path).'-'.$number;

                return '<a class="ref" href="#'.$id.'">'.($text ?? $path.':'.$number).'</a>';
            }
        }

        throw new RuntimeException("No line in [{$path}] contains [{$needle}].");
    }

    private static function read(string $path): string
    {
        $source = file_get_contents(self::ROOT.'/'.$path);

        if ($source === false) {
            throw new RuntimeException("Cannot read [{$path}].");
        }

        return $source;
    }

    private static function slug(string $path): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($path)), '-');
    }
}
