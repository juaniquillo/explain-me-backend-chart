# AGENTS.md

Base instructions for explain-me repos. See `README.md` and `src/README.md` for workflow.

Template itself has no run command. Each lesson must define one primary run command for its `src/` demo and document it in `README.md` under `How demo works` and in `src/README.md` under `## Run`.

Env vars: if a lesson introduces any, commit `.env.example` with a working placeholder and never commit `.env`; record the unset fallback and where production values live.

Decide small things in conversation; switch to formal planning only when the build shape changes (e.g. static → bundled → deploy).

Append `SESSION.md` per prompt/response round. Keep the one-row `LOG-ENTRY.md` summary separate — transcript and pointer stay separate.

Verify by execution before calling it done: build, serve + curl, typecheck — on a clean checkout, not just the dev server.

## README conformance (every lesson)

- Title: `# explain-me-<topic>` + 1-line topic description. Web lessons add `**Live demo:** <url>` under the title; CLI lessons omit it.
- Elaboration formats (pick fit, don't force all): overall explanation, usage examples, code walkthrough, interactive examples and graphs — plus mandatory gotchas.
- `How demo works`: `sh` fence with run + verify commands, env line (runtime version, deps, `.env` or none), build-output (servable) or no-build (CLI) statement.
- `Gotchas`: dash bullets with `file:line` refs answering the `TOPIC.md` confusions explicitly.
- `Sources` order: (1) `src/<demo>` (this repo), (2) origin link, (3) docs consulted.
- Audience: technical outsider. Never explain general programming; always explain stack-local context.

## Per-topic overrides

- **Run:** `npm run build` (primary — `php src/build.php`, then Tailwind CLI into `dist/`), `npm run serve` (`php -S 127.0.0.1:8000 -t dist`), `npm run lint` (`php -l` over every file).
- **Deps:** `tailwindcss@4` + `@tailwindcss/cli@4`, dev-only — the chart emits Tailwind class names, so the CSS build *is* the paint layer. No PHP dependencies; the origin's Laravel packages are explained, not installed.
- **Env:** none. No `.env`; there is nothing to configure at build or serve time.
- **Delivery:** static site (build output `dist/`), served locally; no hosted deploy.
- **Method for this tech:** overall explanation + usage example + code walkthrough with `file:line` anchors + rendered charts as the "graphs" + gotchas. PHP/SVG idioms (viewBox units, `?:` guards, `require`-returned arrays, tokenizer highlighting) are explained on first use; general PHP is not.
- **Fidelity rule:** `src/app/Chart.php` is a line-for-line port of the origin — same signatures, constants and fallback, including `donut()`, `swatch()` and `sliceOpacity()`. Deviations are listed in its docblock and in the page's "Fidelity" callout. Keep it that way when editing.
- **Derived classes:** `swatch()` produces `bg-*` names at runtime, which Tailwind cannot see. They are safelisted with `@source inline(...)` in `src/assets/input.css`; if you add a design, add its `bg-*` pair there or its legend dots will be unpainted.
- **Refs:** every `file:line` on the page is resolved by searching the real file at build time (`Page::ref()`), and `Page::assertAnchors()` fails the build if a ref points at a line the page does not list.
- **Listings:** each one is a `<details>`/`<summary>` keyed by the file name; `Chart.php` starts `open`, the supporting files start closed. Line ids exist either way, so anchors keep working; a small inline script opens the containing listing when a ref is followed.
- **Backport:** `BACKPORT.md` is written at the end of every round — one section per proposed template change with target file and replacement text, then what the lesson shipped. Update it when a round adds or disproves a proposal.
- **Origin pinning:** the origin is cited at commit `6987fdb` (link in `README.md` Sources). If the origin moves, re-read it at the new SHA and re-check every `file:line`.
- **Origin snapshot:** `src/origin/Chart.php` is a byte-identical copy of that commit, with provenance in `src/origin/README.md` and its SHA-256 asserted by `php src/build.php`. Never edit it; refresh it only by replacing both files and the hash.
- **Gitignore:** `node_modules/`, `dist/` appended.

