<?php

declare(strict_types=1);

namespace Tests\Repository;

use App\Repository\UserRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class UserRepositoryTest extends TestCase
{
    public function testChangePasswordStoresHash(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT,
                email TEXT,
                password_hash TEXT,
                role TEXT,
                active INTEGER
            )'
        );

        $pdo->exec("INSERT INTO users (name, email, password_hash, role, active) VALUES ('Admin', 'admin@citas.local', 'oldhash', 'admin', 1)");

        $repo = new UserRepository($pdo);

        $result = $repo->changePassword(1, 'NewPass123!');

        self::assertTrue($result);

        $hash = $pdo->query('SELECT password_hash FROM users WHERE id = 1')->fetchColumn();
        self::assertNotSame('NewPass123!', $hash);
        self::assertTrue(password_verify('NewPass123!', $hash));
    }
}
