<?php
// Business logic for authentication.
// Handles registration, login, and JWT token creation.
// Calls UserRepository for database operations — never writes SQL itself.

namespace App\Services;

use App\Repositories\UserRepository;
use Firebase\JWT\JWT;

class AuthService
{
    private UserRepository $userRepo;

    public function __construct(UserRepository $userRepo)
    {
        $this->userRepo = $userRepo;
    }

    public function register(array $data): array
    {
        // Check if email already exists
        $existing = $this->userRepo->findByEmail($data['email']);
        if ($existing) {
            throw new \RuntimeException('Email already registered', 409);
        }

        // Create user
        $userId = $this->userRepo->create($data);
        $user   = $this->userRepo->findById($userId);

        // Generate JWT
        $token = $this->generateToken($userId);

        return [
            'token' => $token,
            'user'  => $this->formatUser($user),
        ];
    }

    public function login(string $email, string $password): array
    {
        $user = $this->userRepo->findByEmail($email);

        if (!$user || !password_verify($password, $user->password_hash)) {
            throw new \RuntimeException('Invalid email or password', 401);
        }

        $token = $this->generateToken((int) $user->id);

        return [
            'token' => $token,
            'user'  => $this->formatUser($user),
        ];
    }

    public function getUser(int $userId): array
    {
        $user = $this->userRepo->findById($userId);

        if (!$user) {
            throw new \RuntimeException('User not found', 404);
        }

        return $this->formatUser($user);
    }

    private function generateToken(int $userId): string
    {
        $secret = $_ENV['JWT_SECRET'] ?? 'default-secret';
        $hours  = (int) ($_ENV['JWT_EXPIRY_HOURS'] ?? 24);

        $payload = [
            'user_id' => $userId,
            'iat'     => time(),                      // issued at
            'exp'     => time() + ($hours * 3600),    // expires at
        ];

        return JWT::encode($payload, $secret, 'HS256');
    }

    private function formatUser(object $user): array
    {
        return [
            'id'        => (int) $user->id,
            'name'      => $user->name,
            'email'     => $user->email,
            'role'      => $user->role,
            'plan'      => $user->plan,
            'createdAt' => $user->created_at,
        ];
    }
}