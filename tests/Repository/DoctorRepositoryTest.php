<?php

declare(strict_types=1);

namespace Tests\Repository;

use App\Repository\DoctorRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class DoctorRepositoryTest extends TestCase
{
    public function testSearchReturnsMatchingActiveDoctorsWhenTermAndStatusAreProvided(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec(
            'CREATE TABLE doctors (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                license_number TEXT,
                first_name TEXT,
                last_name TEXT,
                specialty TEXT,
                active INTEGER
            )'
        );

        $pdo->exec("INSERT INTO doctors (license_number, first_name, last_name, specialty, active) VALUES ('ABC-1', 'Ana', 'García', 'Cardiología', 1)");
        $pdo->exec("INSERT INTO doctors (license_number, first_name, last_name, specialty, active) VALUES ('DEF-2', 'Luis', 'Pérez', 'Neurología', 0)");

        $repo = new DoctorRepository($pdo);

        $result = $repo->search('ana', '1');

        self::assertCount(1, $result);
        self::assertSame('Ana', $result[0]['first_name']);
        self::assertSame('ABC-1', $result[0]['license_number']);
    }
}
