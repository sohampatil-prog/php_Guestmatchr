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
}