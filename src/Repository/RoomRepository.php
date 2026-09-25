<?php
declare(strict_types=1);
namespace App\Repository;
use PDO;
final class RoomRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function search(string $term = '', string $status = ''): array
    {
        if ($term === '' && $status === '') {
            return $this->pdo->query(
                'SELECT id, code, name, description, active FROM rooms ORDER BY code LIMIT 100'
            )->fetchAll();
        }

        if ($status !== '' && $term === '') {
            return $this->pdo->query(
                'SELECT id, code, name, description, active FROM rooms WHERE active = ' . (int) $status . ' ORDER BY code LIMIT 100'
            )->fetchAll();
        }

        if ($status === '' && $term !== '') {
            return $this->searchByTerm($term);
        }

        return $this->searchByTermAndStatus($term, (int) $status);
    }

    public function searchByTerm(string $term): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, code, name, description, active
             FROM rooms
             WHERE code LIKE :code_term
                OR name LIKE :name_term
                OR description LIKE :description_term
             ORDER BY code
             LIMIT 100'
        );

        $searchTerm = '%' . $term . '%';
        $statement->execute([
            'code_term' => $searchTerm,
            'name_term' => $searchTerm,
            'description_term' => $searchTerm,
        ]);

        return $statement->fetchAll();
    }

    public function searchByTermAndStatus(string $term, int $status): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, code, name, description, active
             FROM rooms
             WHERE active = :status
               AND (
                   code LIKE :code_term
                   OR name LIKE :name_term
                   OR description LIKE :description_term
               )
             ORDER BY code
             LIMIT 100'
        );

        $searchTerm = '%' . $term . '%';
        $statement->execute([
            'status' => $status,
            'code_term' => $searchTerm,
            'name_term' => $searchTerm,
            'description_term' => $searchTerm,
        ]);

        return $statement->fetchAll();
    }

    public function active(): array
    {
        return $this->pdo->query(
            'SELECT id, code, name, description FROM rooms WHERE active = 1 ORDER BY code'
        )->fetchAll();
    }

    public function create(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO rooms (code, name, description, active)
             VALUES (:code, :name, :description, :active)'
        );
        $statement->execute($data);
        return (int) $this->pdo->lastInsertId();
    }

    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, code, name, description, active FROM rooms WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $room = $statement->fetch();
        return $room === false ? null : $room;
    }

    public function findActive(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, code, name, description FROM rooms WHERE id = :id AND active = 1 LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $room = $statement->fetch();
        return $room === false ? null : $room;
    }

    public function update(int $id, array $data): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE rooms SET
             code = :code,
             name = :name,
             description = :description,
             active = :active
             WHERE id = :id'
        );
        return $statement->execute([
            'id' => $id,
            'code' => $data['code'],
            'name' => $data['name'],
            'description' => $data['description'],
            'active' => $data['active'],
        ]);
    }

    public function toggleStatus(int $id, int $status): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE rooms SET active = :active WHERE id = :id'
        );
        return $statement->execute([
            'id' => $id,
            'active' => $status,
        ]);
    }
}