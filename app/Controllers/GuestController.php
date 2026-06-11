<?php

namespace App\Controllers;

use App\Repositories\UserRepository;
use App\Config\Database;
use App\Config\RedisCache;

class GuestController
{
    private UserRepository $userRepo;

    public function __construct()
    {
        $qb = Database::getQueryBuilder();
        $this->userRepo = new UserRepository($qb);
    }

    public function index(): void
    {
        try {
            $guests = RedisCache::remember('guests:list', 300, function () {
                $rows = $this->userRepo->findGuests();

                return array_map(fn($row) => [
                    'id'           => (int) $row['id'],
                    'name'         => $row['name'],
                    'role'         => $row['role'],
                    'plan'         => $row['plan'],
                    'bio'          => $row['bio'] ?? '',
                    'topics'       => json_decode($row['topics'] ?? '[]', true) ?: [],
                    'audienceSize' => (int) ($row['audience_size'] ?? 0),
                    'createdAt'    => $row['created_at'],
                ], $rows);
            });

            echo json_encode([
                'success' => true,
                'data'    => $guests,
                'message' => 'Guests retrieved',
            ]);
        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to load guests']);
        }
    }
}
