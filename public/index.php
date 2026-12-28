<?php
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

// Fix Apache subdirectory rewrite mismatch on XAMPP (e.g. http://localhost/ncdlabs/...)
// Apache keeps REQUEST_URI = "/ncdlabs/<route>" while setting SCRIPT_NAME = "/ncdlabs/public/index.php",
// which causes Symfony/Laravel base-path detection to return 404 on every route.
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
if (str_ends_with($scriptName, '/public/index.php')) {
    $mount = rtrim(dirname(dirname($scriptName)), '/');
    $requestPath = strtok($_SERVER['REQUEST_URI'] ?? '', '?') ?? '';

    if ($mount !== '' && str_starts_with($requestPath, $mount) && ! str_starts_with($requestPath, $mount.'/public')) {
        $_SERVER['SCRIPT_NAME'] = $mount.'/index.php';
        $_SERVER['PHP_SELF'] = $mount.'/index.php';
    }
}

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
