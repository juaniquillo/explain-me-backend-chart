# BACKPORT.md

What this lesson would change in [`explain-me-template`](https://github.com/juaniquillo/explain-me-template), written for the agent that maintains it.

This file is a **proposal**, not a patch: every item names the template file, the current text, the replacement, and the lessons that hit the problem. Nothing here is tech-specific — no tooling is being added, only rules.

Evidence base: the four lessons that already exist plus this one.

| Lesson | Delivery | Friction items filed | Overlaps |
| --- | --- | --- | --- |
| `explain-me-react-use-effect` | interactive (Vite) | 7 | §2, §4, §5, §8, §9 |
| `explain-me-form-groups-wc` | static + CDN | 2 | §6, §10 |
| `explain-me-zoomable` | static (Vite) | 1 | §1 |
| `explain-me-template-data-container` | static + PHP | 2 | §1, §6 |
| `explain-me-backend-chart` (this) | static (PHP + Tailwind) | 6 | §1, §2, §3, §6, §7, §12, §13 |

---

## Part 0 — Make this file mandatory

The template already asks for friction notes inside `README.md`, which is why they vary in shape and get lost between lessons. `README.md` grows to serve the reader; the backport is for the template, and it needs its own artifact with a fixed shape.

**Proposed rule: every lesson agent writes `BACKPORT.md` before finishing. No exceptions — including lessons that have nothing to propose, which write the file saying so and why.**

`prompt.md`, as a new step 7 (and repeated in the closing paragraph so it is not skippable):

> 7. Write `BACKPORT.md` before you call the lesson done. No exceptions, including a lesson with nothing to propose. One section per improvement, each with the template file it targets and the replacement text, then what you deliberately did not propose. A lesson without `BACKPORT.md` is not finished.

`AGENTS.md`, in the conformance list:

> - `BACKPORT.md`: required at the end of every lesson. Template changes you would make, each with a target file and replacement text, plus what the lesson shipped and what you chose not to propose. Missing file = lesson not done.

`README.md`, skeleton (after `### Template friction`):

> ### Backport
> `BACKPORT.md` — the template changes this lesson suggests. Required even when the answer is "nothing".

And ship a `BACKPORT.md` skeleton in the template, so the shape is fixed rather than reinvented:

```md
# BACKPORT.md

## §1 <one-line title of the change>
- **Template file:** `src/README.md:4`
- **Problem:** <what went wrong, with the lesson evidence>
- **Change:** <exact replacement text>

## Not proposing
- <what you considered and rejected, and why>

## What this lesson shipped
- <one short paragraph: 3–5 facts a template agent can check against>
```

Why the record matters: the template agent cannot see the lesson that produced the proposal. Without a short "what shipped" block it cannot tell whether a proposal came from a 40-line demo or a five-file build, and cannot sanity-check the claims. That block is three lines, and it is the difference between a reviewable proposal and an opinion.

---

## Part 1 — Six changes worth taking

### §1. "One primary run command" has no answer for a built demo

**Template files:** `src/README.md:4`, `AGENTS.md:5`, `README.md:21`, `prompt.md:22`

**Problem.** Four of five lessons hit this. `explain-me-zoomable` moved from a stdlib server to Vite and had to correct "two serving stories"; `explain-me-template-data-container` argued at length that the served page is the story and `src/demo.php` is not a second one; `explain-me-form-groups-wc` needed CDN pins to stay servable. This lesson's reader runs `npm run build` **then** `npm run serve` — neither is "the one primary command", and the PHP line in `src/README.md:12` (`php -l` + `php src/demo.php`) assumes CLI output, not a built page.

**Change** — `src/README.md:4`, replace the bullet with:

> - **One serving story per lesson, not two.** For a built demo that story is `build` → serve the output dir (`npm run build`, then serve `dist/`); for a dev-server demo it is the dev command. "Primary" means the command a reader runs first; build/preview/typecheck are secondary.

`AGENTS.md:5`: replace "define one primary run command" with "define one serving story (a dev command, or build → serve the output dir)". `README.md:21` and `prompt.md:22` follow the same wording.

### §2. `Live demo:` is mandatory but has no slot and no deploy story

**Template files:** `AGENTS.md:17`, `README.md:25-43`

**Problem.** `explain-me-react-use-effect` used "an honest placeholder" and filed it as friction; this lesson omitted the line and filed it as friction. The skeleton's sections are What / Why / How demo works / Gotchas / Sources — there is no `Live demo` slot, so conforming means inventing placement, and a fresh lesson has no host.

**Change** — `AGENTS.md:17`:

> - Title: `# explain-me-<topic>` + 1-line topic description. Web lessons add `**Live demo:** <url>` under the title. With nothing deployed, write `**Live demo:** none — build `<cmd>`, serve `<dir>``; a lesson is not blocked on a host. CLI lessons omit it.

Add the matching one-line slot to the skeleton above `### What`.

### §3. `file:line` refs against a moving `main` — pin the commit, then keep a snapshot

**Template files:** `prompt.md` step 0, `AGENTS.md:20`, `src/README.md:11`

**Problem.** Concrete, from this lesson. `raw.githubusercontent.com/.../main/...` served a **stale 7 KB copy** of the origin; the real `main` HEAD had gained `donut()` and `swatch()` — about 115 extra lines. The next day every `file:line` in the README had shifted. `Gotchas` are *required* to carry `file:line` refs, so they are guaranteed to rot. And a pinned link still dies if the upstream repo is renamed, force-pushed or deleted.

**Change** — `prompt.md` step 0, after "ask targeted questions":

> When `TOPIC.md` names an origin file, resolve it to a commit SHA (`.../blob/<sha>/path`), record the SHA under **Origin link**, and cite every `file:line` against that SHA. If you fetch the file to read it, confirm you got the pinned commit — CDN copies of `main` are served stale.

`AGENTS.md:20`: "`file:line` refs, pinned to the origin commit recorded in `TOPIC.md`".

**And keep a snapshot.** Pinning stabilises the numbers only while the upstream file exists. Check in a byte-identical copy at `src/origin/<File>.php`, with a `README.md` beside it holding the URL at the SHA, byte count and SHA-256, and assert that hash in the build. Byte-identical is the point: it preserves the original line numbers, so `src/origin/Chart.php:106` **is** line 106 and a diff against the port is honest — no header block, no re-indentation. Pattern (a) in `src/README.md:11` covers checked-in copies, but the template never says the *origin* is content worth checking in, and this lesson only got there after the upstream file moved.

### §4. Two section specs that disagree

**Template files:** `AGENTS.md:15-22` vs `README.md:25-43`

**Problem.** `explain-me-react-use-effect` called it "guesswork": the same section list is described twice with different names (What/Why/How demo works vs overall/usage examples/walkthrough), and the title rule (`# explain-me-<topic>`) contradicts the template's own heading (`# explain-me-template`). Every lesson reconciles the two by hand.

**Change.** Make the skeleton in `README.md` the only list of names. In `AGENTS.md:18`, replace the parallel list with:

> - Elaboration formats (pick fit, don't force all): see `prompt.md`. The README uses exactly these headings — What / Why / How demo works / Gotchas / Sources / Template friction — don't invent parallel names.

And state that the template repo itself is exempt from the title rule.

### §5. Nowhere to put verification evidence

**Template files:** `README.md` skeleton, `AGENTS.md:19`, `prompt.md:23`

**Problem.** `explain-me-react-use-effect`: *"the rules insist on verifying by execution, but the README structure has nowhere for the commands and their results, so they land inside How demo works and blur what the demo **is** with how it was **checked**. A short `## Verified` section would fix it."* This lesson ended with evidence only in `SESSION.md`.

**Change** — add after `How demo works`:

> ### Verified
> The commands run on a clean checkout, one line of result each: build, serve + `curl`, typecheck/lint, plus any assertions the build makes. Evidence, not narrative.

Move "run + verify commands" out of the `How demo works` rule (`AGENTS.md:19`); keep the run command, env line and output statement there.

**Applied in this lesson** after writing this proposal, to check the split is not just theory: `How demo works` is now the serving story plus runtime/output/deps, and `## Verified` holds four `curl`/`grep` checks, the 12 build assertions, the determinism result, Lighthouse and the lint count. It reads better than expected — the demo section got shorter, and the evidence stopped pretending to be prose.

### §6. Bless refs-resolved-by-search, and check anchors

**Template file:** `src/README.md:11-12`

**Problem.** Three lessons each invented a different answer and none of the three blessed patterns covers it: this lesson resolves every `file:line` by searching the true source at build time and fails on drift; `explain-me-template-data-container` wrote `tools/inject-source.mjs`; `explain-me-form-groups-wc` hand-maintained a copy with a "true source" marker.

**Change** — add a fourth pattern:

> (d) references resolved at build time — `file:line` links are found by searching the true source while building, and the build fails if a reference, or an in-page anchor, stops resolving.

And add "no dead in-page anchors" to the verify line (`src/README.md:12`). This is the change that would have saved the most time here: it caught a real dead link and prevents silently citing the wrong line after a refactor.

---

## Part 2 — Cheap one-liners

7. **Later rounds** (`prompt.md`, after step 6): *"If the subject changes after round 1 — the origin gains a method, a confusion turns out wrong — amend `TOPIC.md` and continue as round N. Don't fork a second lesson for the delta."* Evidence: `donut()` landed the day after this lesson's round 1.
8. **Dev vs build** (`src/README.md:6`): *"Record what differs between the dev loop and the built output, and pin the versions you tested — `latest` is not a version."* Evidence: `explain-me-react-use-effect` on StrictMode, Vite 8 / TS 7 / React 19.3.
9. **"One concept" ≠ "one widget"** (`src/README.md:3`): *"One concept only — one idea, not one widget. Several panels are fine when each answers a confusion in `TOPIC.md`."* Evidence: `explain-me-react-use-effect` needed four panels for one idea.
10. **Dependency-free scope** (`src/README.md:6`): *"Prefer small, dependency-free tech for the demo **subject**. The write-up page may use build-time tooling (CSS build, highlighter); the built output must not fetch anything at runtime."* Evidence: `explain-me-form-groups-wc`, and this lesson, where Tailwind is the paint.
11. **Drop `## Files` from the lesson skeleton** (`README.md:45-52`). Three lessons rewrote it inconsistently; two kept a stale copy that already omits `delivery` from `TOPIC.md` and, in one case, `SESSION.md`. It is template documentation, not lesson content.
12. **Look at it** (`prompt.md:29`): *"Look at the built page in a browser — both themes, a narrow width — and run an accessibility pass; contrast failures hide in small mono text."* Two real defects here were found only by screenshot: 11 px code-gutter text at 1.47:1, and a `.lesson ul` prose rule bleeding into a component legend.
13. **Assert the claims** (`prompt.md`): *"Anything the page states that can be computed from the artifact — counts, classes, totals, fallbacks — should be asserted in the build, so a wrong claim fails the build."* This lesson's 11 assertions are what keeps the write-up honest.

---

## Not proposing

- **A deploy checklist or hosting convention.** "Not deployed" has to be a valid answer, not a TODO.
- **A page framework or component library.** The `<details>`-per-file listings here are an implementation choice, not a rule; blessing the pattern (§6) is enough.
- **A template version file.** The friction and backport files are the changelog.

---

## What this lesson shipped

One concept — server-rendered SVG charts in PHP — with four designs and three chart shapes (bars, sparkline, donut) rendered at build time by a dependency-free PHP port of the origin. 15 PHP files plus a byte-identical snapshot of the origin at `6987fdb`; `dist/` is one 182 KB HTML page plus 36 KB of Tailwind CSS; no client-side chart library, no runtime fetches.

Verification actually run: `php -l` over 16 files; 12 build assertions on the rendered markup (four circles / three dashed / two labels per donut, dash lengths summing to the circumference, `€67.7k` centre, opacity steps, derived `bg-*` swatch, origin snapshot SHA-256); deterministic rebuild (same SHA-256); clean-copy `npm ci && build && lint`; 45 refs, all resolving; Lighthouse 100/100/100 in light and dark.

Two defects were found only by looking at the page in a browser, not by any check the template currently asks for: a contrast failure at 1.47:1 in the code gutter, and a prose `ul` rule that silently restyled a legend inside a component. Both are cited in Part 2, items 11 and 12.

What the template got right, so it does not get "fixed": the step-0 questioning in `prompt.md` (five confusions became the page's five gotchas), "one concept" in `src/README.md`, the `## Run` section, the Sources order, and the friction section itself — which is where every item above started.
