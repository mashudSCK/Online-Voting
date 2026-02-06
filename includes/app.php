<?php
/**
 * App URL helpers
 *
 * By default, URLs are generated under "/online-voting" (typical XAMPP setup).
 * If you host the app at the site root or under a different subfolder, you can
 * override this by setting the APP_BASE_PATH environment variable.
 */

function app_base_path(): string
{
    $basePath = getenv('APP_BASE_PATH');
    if ($basePath === false || $basePath === null) {
        $basePath = '/online-voting';
    }

    $basePath = trim($basePath);

    if ($basePath === '' || $basePath === '/') {
        return '';
    }

    if ($basePath[0] !== '/') {
        $basePath = '/' . $basePath;
    }

    return rtrim($basePath, '/');
}

function app_url(string $path = ''): string
{
    $basePath = app_base_path();

    if ($path === '' || $path === '/') {
        return $basePath !== '' ? $basePath : '/';
    }

    if ($path[0] !== '/') {
        $path = '/' . $path;
    }

    return $basePath . $path;
}
