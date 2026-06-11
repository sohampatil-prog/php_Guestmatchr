<?php

namespace App\Controllers;

use App\Services\MatchService;
use App\Repositories\MatchRepository;
use App\Config\Database;
use App\Middleware\AuthMiddleware;

class MatchController
{
    private MatchService $matchService;

    public function __construct()
    {
        $qb = Database::getQueryBuilder();
        $matchRepo = new MatchRepository($qb);
        $this->matchService = new MatchService($matchRepo);
    }

    public function index(): void
    {
        $userId = AuthMiddleware::authenticate();

        try {
            $matches = $this->matchService->getMatchesForUser($userId);
            echo json_encode([
                'success' => true,
                'data'    => $matches,
                'message' => 'Matches retrieved',
            ]);
        } catch (\RuntimeException $e) {
            http_response_code($e->getCode() ?: 500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function accept(array $params): void
    {
        $userId  = AuthMiddleware::authenticate();
        $matchId = (int) ($params['id'] ?? 0);

        try {
            $this->matchService->acceptMatch($matchId, $userId);
            echo json_encode(['success' => true, 'data' => null, 'message' => 'Match accepted']);
        } catch (\RuntimeException $e) {
            http_response_code($e->getCode() ?: 400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function reject(array $params): void
    {
        $userId  = AuthMiddleware::authenticate();
        $matchId = (int) ($params['id'] ?? 0);

        try {
            $this->matchService->rejectMatch($matchId, $userId);
            echo json_encode(['success' => true, 'data' => null, 'message' => 'Match rejected']);
        } catch (\RuntimeException $e) {
            http_response_code($e->getCode() ?: 400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}