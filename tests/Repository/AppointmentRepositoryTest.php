<?php

declare(strict_types=1);

namespace Tests\Repository;

use App\Repository\AppointmentRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class AppointmentRepositoryTest extends TestCase
{
    public function testIgnoresTheCurrentAppointmentWhenCheckingForConflicts(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec(
            'CREATE TABLE appointments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                patient_id INTEGER NOT NULL,
                doctor_id INTEGER NOT NULL,
                room_id INTEGER NOT NULL,
                appointment_date TEXT NOT NULL,
                appointment_time TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT "scheduled"
            )'
        );

        $pdo->exec(
            "INSERT INTO appointments (id, patient_id, doctor_id, room_id, appointment_date, appointment_time, status)
             VALUES (1, 10, 20, 30, '2026-09-15', '09:00:00', 'scheduled')"
        );

        $repo = new AppointmentRepository($pdo);

        self::assertFalse(
            $repo->hasConflict('2026-09-15', '09:00:00', 10, 20, 30, 1)
        );
    }

    public function testDetectsDoctorAndRoomSchedulingConflicts(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec(
            'CREATE TABLE appointments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                patient_id INTEGER NOT NULL,
                doctor_id INTEGER NOT NULL,
                room_id INTEGER NOT NULL,
                appointment_date TEXT NOT NULL,
                appointment_time TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT "scheduled"
            )'
        );

        $pdo->exec(
            "INSERT INTO appointments (id, patient_id, doctor_id, room_id, appointment_date, appointment_time, status)
             VALUES (1, 10, 20, 30, '2026-09-15', '09:00:00', 'scheduled')"
        );
        $pdo->exec(
            "INSERT INTO appointments (id, patient_id, doctor_id, room_id, appointment_date, appointment_time, status)
             VALUES (2, 11, 20, 30, '2026-09-15', '09:00:00', 'scheduled')"
        );

        $repo = new AppointmentRepository($pdo);

        self::assertTrue(
            $repo->hasConflict('2026-09-15', '09:00:00', 12, 20, 31, 1)
        );
    }
}
