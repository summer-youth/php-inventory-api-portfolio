<?php

declare(strict_types=1);

// ---------------------------------------------------------------------------
// Bootstrap
// ---------------------------------------------------------------------------

define('ROOT_PATH', dirname(__DIR__));

// Global error handling — always respond with JSON, never leak stack traces
set_exception_handler(function (Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'error'   => 'Internal server error',
        'message' => $e->getMessage(),   // remove or guard in production
    ]);
    exit;
});

set_error_handler(function (int $errno, string $errstr, string $errfile, int $errline) {
    throw new \ErrorException($errstr, 0, $errno, $errfile, $errline);
});

// ---------------------------------------------------------------------------
// Manual autoloading (no Composer)
// ---------------------------------------------------------------------------

require_once ROOT_PATH . '/src/Core/Database.php';
require_once ROOT_PATH . '/src/Core/Response.php';
require_once ROOT_PATH . '/src/Core/Router.php';
require_once ROOT_PATH . '/src/Models/Product.php';
require_once ROOT_PATH . '/src/Models/Inventory.php';
require_once ROOT_PATH . '/src/Controllers/ProductController.php';
require_once ROOT_PATH . '/src/Controllers/InventoryController.php';

use Core\Router;
use Controllers\ProductController;
use Controllers\InventoryController;

// ---------------------------------------------------------------------------
// CORS headers (adjust origin in production)
// ---------------------------------------------------------------------------

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ---------------------------------------------------------------------------
// Static file shortcuts — serve before the router runs
// ---------------------------------------------------------------------------

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($uri === '/docs' || $uri === '/docs/') {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/docs.html');
    exit;
}

if ($uri === '/openapi.yaml') {
    header('Content-Type: application/yaml; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    readfile(__DIR__ . '/openapi.yaml');
    exit;
}

// ---------------------------------------------------------------------------
// Routing
// ---------------------------------------------------------------------------

$router = new Router();

// -- Product routes ----------------------------------------------------------
$router->get('/products', function () {
    (new ProductController())->index();
});

$router->get('/products/{id}', function (array $p) {
    (new ProductController())->show($p);
});

$router->post('/products', function () {
    (new ProductController())->store();
});

$router->put('/products/{id}', function (array $p) {
    (new ProductController())->update($p);
});

$router->delete('/products/{id}', function (array $p) {
    (new ProductController())->destroy($p);
});

// -- Inventory routes --------------------------------------------------------
$router->get('/products/{id}/inventory', function (array $p) {
    (new InventoryController())->show($p);
});

$router->put('/products/{id}/inventory', function (array $p) {
    (new InventoryController())->update($p);
});

$router->get('/products/{id}/inventory/history', function (array $p) {
    (new InventoryController())->history($p);
});

// ---------------------------------------------------------------------------
// Dispatch
// ---------------------------------------------------------------------------

$router->dispatch();
