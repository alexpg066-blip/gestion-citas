<?php
declare(strict_types=1);
namespace App\Repository;
use PDO;
final class UserRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function findActiveByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name, email, password_hash, role, doctor_id
             FROM users
             WHERE email = :email AND active = 1
             LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();
        return $user === false ? null : $user;
    }

    public function all(): array
    {
        return $this->pdo->query(
            'SELECT u.id, u.name, u.email, u.role, u.doctor_id, u.active, u.created_at,
                    d.first_name AS doctor_first_name, d.last_name AS doctor_last_name
             FROM users u
             LEFT JOIN doctors d ON d.id = u.doctor_id
             ORDER BY u.name'
        )->fetchAll();
    }

    public function emailExists(string $email, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE email = :email';
        $params = ['email' => $email];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignoreId;
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return (int) $statement->fetchColumn() > 0;
    }

    public function doctorLinked(int $doctorId, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE doctor_id = :doctor_id';
        $params = ['doctor_id' => $doctorId];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignoreId;
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return (int) $statement->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role, doctor_id, active)
             VALUES (:name, :email, :password_hash, :role, :doctor_id, :active)'
        );
        $statement->execute($data);
        return (int) $this->pdo->lastInsertId();
    }

    public function setActive(int $id, bool $active): bool
    {
        $statement = $this->pdo->prepare('UPDATE users SET active = :active WHERE id = :id');
        $statement->execute(['id' => $id, 'active' => $active ? 1 : 0]);
        return $statement->rowCount() === 1;
    }
}