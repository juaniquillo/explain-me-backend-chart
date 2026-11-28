# SESSION.md

Running session log. Append one entry per prompt/response round. This is the transcript; `LOG-ENTRY.md` is the one-row pointer.

## 2026-11-27 — round 1

### Prompt

`Explain me https://github.com/juaniquillo/components-kitchen-sink/blob/main/app/DesignSystem/Examples/Chart.php. Follow prompt.md in this repo.`

### Response

- `TOPIC.md` was still the blank template, so step 0 applied: fetched the origin file and the three upstream packages it depends on (`svg-backend-components` v0.2.0, `base-backend-component` v0.1.0, `backend-design-system` v0.4.0 — all require PHP 8.3 + Laravel 12/13), then asked targeted questions.
- Locked decisions: one concept = server-rendered SVG charts in PHP; delivery = static site; demo = dependency-free PHP port rather than a Laravel scaffold; no hosted deploy.
- Wrote `TOPIC.md` (tech, delivery, origin, mental model, five confusions), then ported the origin into `src/app/`:
  - `Svg/Component`, `Svg/Shape`, `Svg/Path` — the composer, presets and `d` builder.
  - `Theme/ThemeManager`, `Theme/ThemeDoesNotExist`, `Theme/IncorrectThemePath`, `Theme/Design` — the resolver, with the two-throw-paths-one-catch behaviour of the base package preserved.
  - `Chart.php` — same signatures, same constants (`step 20`, `barWidth 12`, `baseline 72`, `viewBox 232×96`), same `max(2, …)` floor, same `?: 1` guards, same `palette()` fallback, plus comments explaining the geometry and the paint seam.
- Demo: four designs (classic, soft, incomplete theme, no chart theme) × bars + sparkline, rendered at build time. `themes/partial/chart.php` intentionally omits `grid` so the "one missing key loses the whole palette" behaviour is visible; `themes/base/` has no `chart.php` at all.
- Page (`src/app/Page.php`) generated with real listings (PHP tokenizer highlighting, per-line anchors) and `file:line` refs resolved by searching the source at build time. Tailwind v4 CLI with `@source` on the theme folders, custom `dark` variant driven by `data-theme`, light/dark toggle defaulting to system.
- Verification: `php src/lint.php` (15 files), `npm run build` (Tailwind 4.3.5), six build-time assertions on the rendered markup, serve + curl (48 `<g class="group">`, 8 svg roots, no external asset requests), two builds byte-identical (same SHA-256), browser check of both themes plus ref anchors, Lighthouse 100/100/100 for accessibility, best practices and SEO in light *and* dark, and a clean-copy run (`npm ci` + build + lint + serve) from a temp directory without `.git`, `node_modules` or `dist`.
- Filled `README.md` (What / Why / How demo works / Usage / Code walkthrough / Interactive examples and graphs / Gotchas / Sources / Template friction), `src/README.md` `## Run`, `AGENTS.md` overrides, `.gitignore`, and `LOG-ENTRY.md`.

### Next

- Answer the template-friction question and backport anything useful to `explain-me-template`.
- Optional follow-ups: a hidden data `<table>` variant of the chart to show the accessible alternative; a `robo`-style CI sketch that runs `php -l` + build + the curl greps.

## 2026-11-27 — round 2

### Prompt

`There's an additional donut method that creates a donut type chart.` (pushed to `main` afterwards.)

### Response

- The raw `main` URL served a stale copy; the real file is at `main` HEAD `6987fdb` (297 lines) with `bars`, `donut`, `swatch`, `sparkline` and a changed `palette()`.
- Read the consumer too (`Dashboard::channels()` and the donut test), which showed the legend contract: `swatch()` returns `class` + `opacity`, applied to a `bg-*` dot with inline `opacity`.
- Ported `donut()`, `swatch()` and `sliceOpacity()` into `src/app/Chart.php` with the same 45/16/60/120 numbers, `%.2f` rounding, `€`/`k` formatting and `[1.0, 0.6, 0.35][$index % 3]` ladder. `palette()` gained `swatch` via the same `str_replace('stroke-', 'bg-', $stroke)`.
- Switched the demo dataset from orders to revenue so the donut's hardcoded `€`, `k` and "of revenue" are truthful: bars `4.1…6.9` (€67.7k), channels `31.1 / 21.0 / 15.6` (same total, shares 46/31/23).
- New page section "The donut, in four designs" (ring + real `swatch()` legend), walkthrough step 6, and gotchas 6–9 (stroke-not-wedge, opacity ladder, derived `bg-*` class, revenue-shaped).
- Listings are now `<details>`/`<summary>` keyed by file name, closed by default except `Chart.php`. Refs point into them, so an inline script opens the target listing before scrolling; the `:target` highlight still lands on the right line.
- Wrote the `bg-*` failure honestly: the derivation is invisible to Tailwind, so the demo safelists it in `src/assets/input.css` with a comment pointing at the gotcha; verified `bg-blue-600`, `bg-indigo-600`, `bg-emerald-600`, `bg-current` and `dark:bg-blue-500` are all emitted.
- Added `Page::assertAnchors()` after finding one dead ref (`Component.php` was cited but not listed) — the build now fails on any `href="#..."` with no matching id.
- Caught a CSS collision the screenshots exposed: `.lesson ul` (prose bullets) was also styling the donut legend, so the fallback `bg-current` dots inherited the prose colour instead of the card's. Prose lists are now `.bullets`, and `.legend` deliberately sets no colour so the fallback dots match their ring.
- Verification: lint 15 files, build with 11 assertions (4 circles / 3 dashed / 2 text, dash lengths summing to the circumference, centre `€67.7k`, opacities 1/0.6/0.35, derived swatch class), Lighthouse 100/100/100 in light and dark, 45 refs all resolving, legend dots resolving to the right computed `bg` per design.
- Updated `README.md` (What, Usage, How demo works, walkthrough, gotchas, friction), `TOPIC.md`, `AGENTS.md`, `src/README.md` and `LOG-ENTRY.md`.

### Next

- Same open item as round 1: the template-friction question.
- If the origin grows again, re-check `palette()` first — a new variant shifts every `file:line` in the README by a few lines.

## 2026-11-27 — round 3

### Prompt

`Now for the last assignment. The Evolving this template part.` → clarified: produce improvements for `explain-me-template` to hand to the agent that maintains it, and make a `BACKPORT.md` mandatory for every future lesson.

### Response

- Aggregated the `### Template friction` sections of all five existing lessons (`react-use-effect`, `form-groups-wc`, `zoomable`, `template-data-container`, this one) and read the live template's `prompt.md`, `AGENTS.md`, `README.md` and `src/README.md` rather than this repo's forked copy.
- Wrote `BACKPORT.md`: Part 0 makes `BACKPORT.md` mandatory (with exact `prompt.md` / `AGENTS.md` / `README.md` text and a skeleton), then six substantive proposals with target file + replacement text + evidence, seven one-liners, and a "not proposing" list. Closed with "what this lesson shipped" so the template agent can judge the proposals without seeing the lesson.
- Ranked by repetition across lessons, not taste: the serving-story rule (4/5 lessons), `Live demo:` (2 + no slot in the skeleton), origin `file:line` stability, the duplicated section spec, `## Verified`, and blessing refs-resolved-at-build-time (3 lessons invented 3 answers).
- Wired the new convention into this repo: `README.md` links `BACKPORT.md` from the friction section and now pins the origin to commit `6987fdb`; `AGENTS.md` records the backport and pinning rules.
- Dogfooded the backport before handing it over: split `How demo works` from a new `## Verified`, adopted the one-serving-story wording, and checked in a byte-identical origin snapshot at `src/origin/Chart.php` (provenance in `src/origin/README.md`, SHA-256 asserted by the build). `BACKPORT.md` §3 and §5 were updated with what actually happened when the proposals were applied.

### Next

- Hand `BACKPORT.md` to the template agent. If it lands, the two checks worth re-running here are the pinned-origin rule (does the README still resolve at `6987fdb`?) and the `## Verified` split (does this lesson's evidence move out of "How demo works"?).
