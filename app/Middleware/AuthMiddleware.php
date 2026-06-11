<?php
// Validates the JWT token from the Authorization header.
// If valid: returns the user ID.
// If invalid or missing: sends 401 and stops execution.

namespace App\Middleware;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;

class AuthMiddleware
{
    // Returns the authenticated user's ID, or halts with 401
    public static function authenticate(): int
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        // Check header exists and starts with "Bearer "
        if (empty($header) || !str_starts_with($header, 'Bearer ')) {
            self::unauthorized('Missing or invalid Authorization header');
        }

        // Extract the token (everything after "Bearer ")
        $token = substr($header, 7);

        try {
            // Decode and validate the JWT
            $secret  = $_ENV['JWT_SECRET'] ?? 'default-secret';
            $decoded = JWT::decode($token, new Key($secret, 'HS256'));

            // $decoded is an object with the claims we set during login
            return (int) $decoded->user_id;

        } catch (ExpiredException $e) {
            self::unauthorized('Token has expired');
        } catch (\Exception $e) {
            self::unauthorized('Invalid token');
        }

        // This line is technically unreachable but makes PHP happy
        return 0;
    }

    private static function unauthorized(string $message): never
    {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => $message,
        ]);
        exit;
    }
}