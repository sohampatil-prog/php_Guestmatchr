<?php
// All database queries related to users live here.
// NO business logic. Only reads and writes to MySQL via Pixie.
// The service layer calls these methods — never the controller directly.

namespace App\Repositories;

use Pecee\Pixie\QueryBuilder\QueryBuilderHandler;

class UserRepository
{
    private QueryBuilderHandler $qb;

    public function __construct(QueryBuilderHandler $qb)
    {
        $this->qb = $qb;
    }

    public function findById(int $id): ?object
    {
        return $this->qb
            ->table('users')
            ->where('id', $id)
            ->whereNull('deleted_at')
            ->first();
    }

    public function findByEmail(string $email): ?object
    {
        return $this->qb
            ->table('users')
            ->where('email', $email)
            ->whereNull('deleted_at')
            ->first();
    }

    public function create(array $data): int
    {
        $insertId = $this->qb->table('users')->insert([
            'name'          => $data['name'],
            'email'         => $data['email'],
            'password_hash' => password_hash($data['password'], PASSWORD_BCRYPT),
            'role'          => $data['role'] ?? 'host',
            'plan'          => 'free',
        ]);

        return (int) $insertId;
    }

    public function update(int $id, array $data): void
    {
        $this->qb
            ->table('users')
            ->where('id', $id)
            ->update($data);
    }

    public function findGuests(int $limit = 20, int $offset = 0): array
    {
        $results = $this->qb
            ->table('users')
            ->select([
                'users.id',
                'users.name',
                'users.role',
                'users.plan',
                'users.created_at',
                'profiles.bio',
                'profiles.topics',
                'profiles.audience_size',
            ])
            ->leftJoin('profiles', 'profiles.user_id', '=', 'users.id')
            ->whereIn('users.role', ['guest', 'both'])
            ->whereNull('users.deleted_at')
            ->orderBy('users.created_at', 'desc')
            ->limit($limit)
            ->offset($offset)
            ->get();

        return array_map(fn($row) => (array) $row, $results);
    }
}