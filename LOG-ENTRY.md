# LOG-ENTRY.md

Copy this row into your central log (set location here: e.g. `explain-me-log/README.md`). One row per lesson.

| Date | Repo | Topic | Summary |
| ---- | ---- | ----- | ------- |
| 2026-11-27 | `explain-me-backend-chart` | Server-rendered SVG charts in PHP | A chart is a component tree built server-side: geometry is arithmetic in a fixed viewBox, paint is Tailwind class strings resolved from the design's `chart` theme group, and a missing theme falls back to `currentColor` so it inherits the card's text colour. One catch covers a missing theme file and a missing variant because both throw the same exception; a broken theme path throws a different one and is deliberately not caught. Bars, a sparkline and a donut share only the palette — the ring is four dashed circles rotated a quarter turn, slices differ by a wrapping three-step opacity, and the legend's `bg-*` class is derived at runtime, which Tailwind can never see. |
