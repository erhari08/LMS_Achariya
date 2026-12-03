<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$currentTempDir = sys_get_temp_dir();
if ($currentTempDir === '' || ! is_dir($currentTempDir) || ! is_writable($currentTempDir)) {
    $fallbackTempDir = dirname(__DIR__).DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'framework'.DIRECTORY_SEPARATOR.'cache'.DIRECTORY_SEPARATOR.'temp';
    if (! is_dir($fallbackTempDir)) {
        @mkdir($fallbackTempDir, 0775, true);
    }
    if (is_dir($fallbackTempDir) && is_writable($fallbackTempDir)) {
        putenv("TMP={$fallbackTempDir}");
        putenv("TEMP={$fallbackTempDir}");
        $_ENV['TMP'] = $fallbackTempDir;
        $_ENV['TEMP'] = $fallbackTempDir;
        $_SERVER['TMP'] = $fallbackTempDir;
        $_SERVER['TEMP'] = $fallbackTempDir;
    }
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
