<?php
// SINGLE ENTRY POINT — every HTTP request comes here.
// This file:
// 1. Loads Composer autoloader (all packages + PSR-4 classes available)
// 2. Loads .env file
// 3. Sets CORS headers
// 4. Registers all routes
// 5. Resolves the current request to the right controller

declare(strict_types=1);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
set_error_handler(function ($severity, $message, $file, $line) {
    throw new \ErrorException($message, 0, $severity, $file, $line);
});
// 1. Composer autoloader — makes everything available
require_once __DIR__ . '/../vendor/autoload.php';

// 2. Load .env file — populates $_ENV
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

// 3. CORS headers — allow Next.js to talk to this API
App\Middleware\CorsMiddleware::handle();

// 4. Create router and register all API routes
$router = new App\Router();

// Auth routes
$router->post('/api/auth/register', [App\Controllers\AuthController::class, 'register']);
$router->post('/api/auth/login',    [App\Controllers\AuthController::class, 'login']);
$router->get('/api/me',             [App\Controllers\AuthController::class, 'me']);

// Guest listing (public, no auth needed)
$router->get('/api/guests',         [App\Controllers\GuestController::class, 'index']);

// Match routes
$router->get('/api/matches',               [App\Controllers\MatchController::class, 'index']);
$router->post('/api/matches/{id}/accept',  [App\Controllers\MatchController::class, 'accept']);
$router->post('/api/matches/{id}/reject',  [App\Controllers\MatchController::class, 'reject']);

// 5. Resolve the current request
$router->resolve();