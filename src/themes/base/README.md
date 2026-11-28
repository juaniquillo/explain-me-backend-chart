This directory is a design that ships no theme files at all.

It exists so `themes/base/` is a real folder: `ThemeManager::getThemePath()`
resolves it fine, and then `processTheme('chart', ...)` fails on the missing
`chart.php`, which is the `ThemeDoesNotExist` branch `Chart::palette()` catches.

Keep it empty.
