<?php

declare(strict_types=1);

namespace Tests\Repository;

use App\Repository\RoomRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class RoomRepositoryTest extends TestCase
{
    public function testSearchReturnsMatchingRoomsAndActiveStatusFilter(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec(
            'CREATE TABLE rooms (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                code TEXT,
                name TEXT,
                description TEXT,
                active INTEGER
            )'
        );

        $pdo->exec("INSERT INTO rooms (code, name, description, active) VALUES ('101', 'Consultorio 101', 'Atención general', 1)");
        $pdo->exec("INSERT INTO rooms (code, name, description, active) VALUES ('202', 'Consultorio 202', 'Radiología', 0)");

        $repo = new RoomRepository($pdo);

        $result = $repo->search('101', '1');

        self::assertCount(1, $result);
        self::assertSame('101', $result[0]['code']);
        self::assertSame('Consultorio 101', $result[0]['name']);
        self::assertSame('1', (string) $result[0]['active']);
    }

    public function testFindActiveReturnsNullForInactiveRoom(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec(
            'CREATE TABLE rooms (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                code TEXT,
                name TEXT,
                description TEXT,
                active INTEGER
            )'
        );

        $pdo->exec("INSERT INTO rooms (code, name, description, active) VALUES ('303', 'Consultorio 303', 'Odontología', 0)");

        $repo = new RoomRepository($pdo);

        self::assertNull($repo->findActive(1));
    }
}
