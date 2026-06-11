<?php
// Handles HTTP for auth routes. Validates input, calls AuthService, returns JSON.
// No SQL here. No business logic here. Just HTTP in → service call → JSON out.

namespace App\Controllers;

use App\Services\AuthService;
use App\Repositories\UserRepository;
use App\Config\Database;

class AuthController
{
    private AuthService $authService;

    public function __construct()
    {
        $qb = Database::getQueryBuilder();
        $userRepo = new UserRepository($qb);
        $this->authService = new AuthService($userRepo);
    }

    public function register(): void
    {
        $body = json_decode(file_get_contents('php://input'), true);

        // Validate required fields
        $errors = [];
        if (empty($body['name']))     $errors[] = 'Name is required';
        if (empty($body['email']))    $errors[] = 'Email is required';
        if (empty($body['password'])) $errors[] = 'Password is required';
        if (!empty($body['email']) && !filter_var($body['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format';
        }
        if (!empty($body['password']) && strlen($body['password']) < 8) {
            $errors[] = 'Password must be at least 8 characters';
        }

        if (!empty($errors)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
            return;
        }

        try {
            $result = $this->authService->register($body);
            http_response_code(201);
            echo json_encode(['success' => true, 'data' => $result, 'message' => 'Registration successful']);
        } catch (\RuntimeException $e) {
            http_response_code($e->getCode() ?: 400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function login(): void
    {
        $body = json_decode(file_get_contents('php://input'), true);

        if (empty($body['email']) || empty($body['password'])) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Email and password are required']);
            return;
        }

        try {
            $result = $this->authService->login($body['email'], $body['password']);
            echo json_encode(['success' => true, 'data' => $result, 'message' => 'Login successful']);
        } catch (\RuntimeException $e) {
            http_response_code($e->getCode() ?: 401);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function me(): void
    {
        $userId = \App\Middleware\AuthMiddleware::authenticate();

        try {
            $user = $this->authService->getUser($userId);
            echo json_encode(['success' => true, 'data' => $user, 'message' => 'User retrieved']);
        } catch (\RuntimeException $e) {
            http_response_code($e->getCode() ?: 500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}