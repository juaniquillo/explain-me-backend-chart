# src demo rules

- One concept only. If you need two concepts, make two repos.
- One primary run command (e.g. `npm run dev`, `python -m http.server`, `cargo run`). Secondary commands (build/preview/typecheck) are fine but one must be primary and servable. One serving story per lesson, not two.
- Path B — built: one build command → one output dir (e.g. `dist/`). The output must be self-contained (canonical verify: serve the output dir + `curl`, grep the output for leftover CDN/external URLs). Bundled code is a build artifact — the true source stays named. Record a deploy line: provider, build command, output dir, where env vars live.
- Prefer small, dependency-free tech. If dependencies exist, list them with versions and why each is needed. Record the exact run command and any env requirements (runtime, `.env` location and required vars).
- Demo must directly illustrate the confusion in `TOPIC.md`.
- Interactive webpages must be well-styled: Tailwind (or equivalent), syntax highlighting for all code blocks, light/dark toggle defaulting to system. Styling serves the concept — keep the demo itself visually quiet.
- Delivery vehicles: `static site` (default) is a styled write-up page following the webpage rules above; `interactive` adds try-it elements bound to the concept — scaffold a real installable project (manifest + lockfile), no one-shot runners; `cli` ships a command transcript + captured output instead of a page — single stdlib-only file run directly by its runtime, deterministic output, argv/flags for try-it where the concept allows.
- Generated artifacts must be reproducible: if the demo embeds generated output (e.g. highlighted code), the generating script is committed and documented, with the true source clearly marked.
- Derived content comes in three blessed patterns — pick one and say which: (a) checked-in copy + "true source" marker (full-source listings the reader must see whole), (b) committed generating script + docs (generated diagrams/highlighting), (c) runtime fetch-and-render (artifact must always match source). The true source is always named.
- Verify by execution before calling it done — on a clean checkout, not just the dev server. Pick your runtime's line as primary and record it in `## Run`: node (`npm run build` + serve/`preview` + `curl`, `tsc`), python (`python -m http.server` + `curl`, `compileall`), php (`php -l` + `php src/demo.php`), static (`npx serve` + `curl`).
- Document the run command in the per-lesson `README.md` under `How demo works`, and append a `## Run` section here with the exact commands + env setup.
- Credit the lineage: every lesson notes where it came from — the lesson repo and the template repo (`https://github.com/juaniquillo/explain-me-template`). A small footer works for webpages; a closing line in CLI output or a Sources link works for anything else. Quiet, same style as the output.

## Run

Runtime: PHP 8.3+ (verified on 8.4.16). Node 20+ for the CSS step only (verified on 26.13 / npm 11.20). No `.env`, no Composer.

```sh
npm ci
npm run build     # php src/build.php -> dist/index.html, then tailwindcss -> dist/app.css
npm run serve     # php -S 127.0.0.1:8000 -t dist
npm run lint      # php -l over every PHP file under src/
```

Primary command: `npm run build`. Its output is `dist/`, and `dist/` is what `npm run serve` serves; nothing is fetched at runtime.

Clean-copy verification:

```sh
npm ci && npm run build && npm run lint
php -S 127.0.0.1:8000 -t dist &
curl -s http://127.0.0.1:8000/ | grep -o '<g class="group"' | wc -l    # 48 = 4 designs x 12 columns
curl -s http://127.0.0.1:8000/ | grep -o 'stroke-dasharray="[0-9]' | wc -l  # 12 = 4 designs x 3 slices
curl -s http://127.0.0.1:8000/ | grep -c 'fill-indigo-600'             # soft design
curl -s http://127.0.0.1:8000/ | grep -c 'fill-current'                # fallback designs
grep -c 'fill-blue-600' dist/app.css                                   # paint actually emitted
grep -c 'bg-blue-600' dist/app.css                                     # safelisted legend swatch
```

`dist/` and `node_modules/` are gitignored. `php src/build.php` is deterministic: same input, same `index.html` hash, and it fails the build if an assertion about the rendered markup stops holding, if a `file:line` ref points at a line the page does not print, or if `src/origin/Chart.php` no longer hashes to the pinned commit.

