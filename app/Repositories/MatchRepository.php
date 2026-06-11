<?php

namespace App\Repositories;

use Pecee\Pixie\QueryBuilder\QueryBuilderHandler;

class MatchRepository
{
    private QueryBuilderHandler $qb;

    public function __construct(QueryBuilderHandler $qb)
    {
        $this->qb = $qb;
    }

    public function findByHostId(int $hostId, string $status = 'pending'): array
    {
        $results = $this->qb
            ->table('matches')
            ->select([
                'matches.*',
                'guest.name'  => 'guest_name',
                'guest.email' => 'guest_email',
                'guest.role'  => 'guest_role',
                'host.name'   => 'host_name',
                'host.email'  => 'host_email',
                'host.role'   => 'host_role',
            ])
            ->join(['users', 'guest'], 'matches.guest_id', '=', 'guest.id')
            ->join(['users', 'host'], 'matches.host_id', '=', 'host.id')
            ->where('matches.host_id', $hostId)
            ->where('matches.status', $status)
            ->orderBy('matches.score', 'desc')
            ->get();

        // Pixie returns array of stdClass objects — convert to arrays
        return array_map(fn($row) => (array) $row, $results);
    }

    public function findById(int $id): ?object
    {
        return $this->qb
            ->table('matches')
            ->where('id', $id)
            ->first();
    }

    public function updateStatus(int $id, string $status): void
    {
        $this->qb
            ->table('matches')
            ->where('id', $id)
            ->update(['status' => $status]);
    }

    public function create(array $data): int
    {
        return (int) $this->qb->table('matches')->insert([
            'host_id'  => $data['host_id'],
            'guest_id' => $data['guest_id'],
            'score'    => $data['score'],
            'status'   => 'pending',
        ]);
    }
}