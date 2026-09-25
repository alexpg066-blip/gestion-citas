<?php
declare(strict_types=1);
namespace App\Repository;
use PDO;
final class UserRepository
{
    public function __construct(private PDO $pdo)
    {
    }
    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name, email, password_hash, role, active
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();
        return $user === false ? null : $user;
    }
    public function findActiveByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name, email, password_hash, role
             FROM users
             WHERE email = :email AND active = 1
             LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();
        return $user === false ? null : $user;
    }
    public function changePassword(int $id, string $newPassword): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE users
             SET password_hash = :password_hash
             WHERE id = :id AND active = 1'
        );
        return $statement->execute([
            'id' => $id,
            'password_hash' => password_hash($newPassword, PASSWORD_BCRYPT),
        ]);
    }
}