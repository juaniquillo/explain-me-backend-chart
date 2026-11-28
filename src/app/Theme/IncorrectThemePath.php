<?php

declare(strict_types=1);

namespace ExplainMe\Theme;

use RuntimeException;

/**
 * A broken theme folder path — a different failure from a missing theme.
 *
 * The chart's `catch (ThemeDoesNotExist)` does NOT catch this one, on
 * purpose: a design pointing at a folder that does not exist is a bug in the
 * app, not a design that chose to ship no chart theme. It should blow up, not
 * fall back to currentColor.
 *
 * Mirrors `Juaniquillo\BaseBackendComponent\Exceptions\IncorrectThemePathException`.
 */
final class IncorrectThemePath extends RuntimeException {}
