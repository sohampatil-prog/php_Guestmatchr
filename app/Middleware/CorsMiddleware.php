<?php
// CORS = Cross-Origin Resource Sharing.
// When Next.js (localhost:3000) calls PHP (localhost:8000),
// the browser blocks it by default because they are different origins.
// These headers tell the browser: "it's okay, allow requests from Next.js."

namespace App\Middleware;

class CorsMiddleware
{
    public static function handle(): void
    {
        $allowedOrigin = $_ENV['FRONTEND_URL'] ?? 'http://localhost:3000';

        header("Access-Control-Allow-Origin: {$allowedOrigin}");
        header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
        header("Access-Control-Allow-Headers: Content-Type, Authorization");
        header("Access-Control-Allow-Credentials: true");
        header("Content-Type: application/json; charset=UTF-8");
    }
}