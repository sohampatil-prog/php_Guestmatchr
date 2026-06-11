<?php
// Business logic for matches.
// Handles fetching, accepting, rejecting matches.
// Uses Redis cache to avoid hitting MySQL on every request.

namespace App\Services;

use App\Repositories\MatchRepository;
use App\Config\RedisCache;

class MatchService
{
    private MatchRepository $matchRepo;

    public function __construct(MatchRepository $matchRepo)
    {
        $this->matchRepo = $matchRepo;
    }

    public function getMatchesForUser(int $userId): array
    {
        // remember() = return cached value if present, otherwise run the
        // closure, cache the result for CACHE_TTL seconds, and return it.
        // If Redis is down it transparently falls through to MySQL.
        return RedisCache::remember("matches:user:{$userId}", null, function () use ($userId) {
            $matches = $this->matchRepo->findByHostId($userId);

            // Format each match into the shape Next.js expects
            return array_map(fn($m) => [
                'id'        => (int) $m['id'],
                'score'     => (float) $m['score'],
                'status'    => $m['status'],
                'matchedAt' => $m['matched_at'],
                'guest'     => [
                    'id'    => (int) $m['guest_id'],
                    'name'  => $m['guest_name'],
                    'email' => $m['guest_email'],
                    'role'  => $m['guest_role'],
                ],
                'host'      => [
                    'id'    => (int) $m['host_id'],
                    'name'  => $m['host_name'],
                    'email' => $m['host_email'],
                    'role'  => $m['host_role'],
                ],
            ], $matches);
        });
    }

    public function acceptMatch(int $matchId, int $userId): void
    {
        $match = $this->matchRepo->findById($matchId);

        if (!$match) {
            throw new \RuntimeException('Match not found', 404);
        }
        if ((int) $match->host_id !== $userId) {
            throw new \RuntimeException('Not your match', 403);
        }
        if ($match->status !== 'pending') {
            throw new \RuntimeException('Match already responded to', 400);
        }

        $this->matchRepo->updateStatus($matchId, 'accepted');
        $this->invalidateCache($userId);
    }

    public function rejectMatch(int $matchId, int $userId): void
    {
        $match = $this->matchRepo->findById($matchId);

        if (!$match) {
            throw new \RuntimeException('Match not found', 404);
        }
        if ((int) $match->host_id !== $userId) {
            throw new \RuntimeException('Not your match', 403);
        }

        $this->matchRepo->updateStatus($matchId, 'rejected');
        $this->invalidateCache($userId);
    }

    private function invalidateCache(int $userId): void
    {
        RedisCache::forget("matches:user:{$userId}");
    }
}