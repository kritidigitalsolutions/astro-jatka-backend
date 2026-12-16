<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

// Normalize lowercase '/backend/' prefix to '/Backend/' for case-sensitive Laravel routing
if (isset($_SERVER['REQUEST_URI']) && stripos($_SERVER['REQUEST_URI'], '/backend/') === 0) {
    $_SERVER['REQUEST_URI'] = '/Backend/' . substr($_SERVER['REQUEST_URI'], 9);
}
if (isset($_SERVER['SCRIPT_NAME']) && stripos($_SERVER['SCRIPT_NAME'], '/backend/') === 0) {
    $_SERVER['SCRIPT_NAME'] = '/Backend/' . substr($_SERVER['SCRIPT_NAME'], 9);
}
if (isset($_SERVER['PHP_SELF']) && stripos($_SERVER['PHP_SELF'], '/backend/') === 0) {
    $_SERVER['PHP_SELF'] = '/Backend/' . substr($_SERVER['PHP_SELF'], 9);
}

define('LARAVEL_START', microtime(true));

/*
|--------------------------------------------------------------------------
| Check If The Application Is Under Maintenance
|--------------------------------------------------------------------------
|
| If the application is in maintenance / demo mode via the "down" command
| we will load this file so that any pre-rendered content can be shown
| instead of starting the framework, which could cause an exception.
|
*/

if (file_exists($maintenance = __DIR__.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

/*
|--------------------------------------------------------------------------
| Register The Auto Loader
|--------------------------------------------------------------------------
|
| Composer provides a convenient, automatically generated class loader for
| this application. We just need to utilize it! We'll simply require it
| into the script here so we don't need to manually load our classes.
|
*/

require __DIR__.'/vendor/autoload.php';

/*
|--------------------------------------------------------------------------
| Run The Application
|--------------------------------------------------------------------------
|
| Once we have the application, we can handle the incoming request using
| the application's HTTP kernel. Then, we will send the response back
| to this client's browser, allowing them to enjoy our application.
|
*/

$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(Kernel::class);

$response = $kernel->handle(
    $request = Request::capture()
)->send();

$kernel->terminate($request, $response);
