<?php
/**
 * App URL helpers
 *
 * Set APP_BASE_PATH for deployments:
 * - "" (empty) when deployed at site root
 * - "/online-voting" when deployed under a subfolder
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
