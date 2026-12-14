<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Normalize SCRIPT_NAME when served via root .htaccess rewrite in a subfolder (e.g. /gym-member -> /gym-member/public/index.php)
if (
    isset($_SERVER['SCRIPT_NAME'], $_SERVER['REQUEST_URI']) &&
    str_ends_with($_SERVER['SCRIPT_NAME'], '/public/index.php')
) {
    $publicPrefix = substr($_SERVER['SCRIPT_NAME'], 0, -strlen('/index.php'));
    $basePrefix = substr($publicPrefix, 0, -strlen('/public'));
    $requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';

    if (
        $basePrefix !== '' &&
        !str_starts_with($requestPath, $publicPrefix) &&
        ($requestPath === $basePrefix || str_starts_with($requestPath, $basePrefix . '/'))
    ) {
        $_SERVER['SCRIPT_NAME'] = $basePrefix . '/index.php';
        $_SERVER['PHP_SELF'] = $basePrefix . '/index.php';

        if ($requestPath === $basePrefix) {
            $query = parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
            $_SERVER['REQUEST_URI'] = $basePrefix . '/' . ($query !== null ? '?' . $query : '');
        }
    }
}

// Bootstrap Laravel and handle the request...
(require_once __DIR__.'/../bootstrap/app.php')
    ->handleRequest(Request::capture());
