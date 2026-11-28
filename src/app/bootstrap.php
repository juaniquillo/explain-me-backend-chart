<?php

declare(strict_types=1);

/**
 * Dependency-free autoloader for the lesson demo.
 *
 * The real lesson code is a Laravel package set (svg-backend-components ->
 * laravel-backend-component -> base-backend-component), installed with
 * Composer and rendered through Blade. This demo keeps the same shape but
 * drops both, so the whole lesson runs on `php` alone.
 *
 * Maps ExplainMe\Svg\Component -> src/app/Svg/Component.php.
 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'ExplainMe\\';

    if (! str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $path = __DIR__.'/'.str_replace('\\', '/', $relative).'.php';

    if (is_file($path)) {
        require $path;
    }
});
