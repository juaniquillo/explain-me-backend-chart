<?php

declare(strict_types=1);

namespace ExplainMe\Theme;

use RuntimeException;

/**
 * The exception the chart's fallback actually catches.
 *
 * Deliberately narrow: it is thrown for a missing theme group file and for a
 * missing variant inside an existing group. Nothing else in the theme engine
 * throws it, which is what makes `catch (ThemeDoesNotExist)` safe — it cannot
 * swallow a misconfiguration and silently paint the chart in currentColor.
 *
 * Mirrors `Juaniquillo\BaseBackendComponent\Exceptions\ThemeDoesNotExistsException`.
 */
final class ThemeDoesNotExist extends RuntimeException {}
