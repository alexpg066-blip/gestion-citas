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
                status TEXT NOT NULL DEFAULT "solicitada"
            )'
        );

        $pdo->exec(
            "INSERT INTO appointments (id, patient_id, doctor_id, room_id, appointment_date, appointment_time, status)
             VALUES (1, 10, 20, 30, '2026-09-15', '09:00:00', 'solicitada')"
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
                status TEXT NOT NULL DEFAULT "solicitada"
            )'
        );

        $pdo->exec(
            "INSERT INTO appointments (id, patient_id, doctor_id, room_id, appointment_date, appointment_time, status)
             VALUES (1, 10, 20, 30, '2026-09-15', '09:00:00', 'solicitada')"
        );
        $pdo->exec(
            "INSERT INTO appointments (id, patient_id, doctor_id, room_id, appointment_date, appointment_time, status)
             VALUES (2, 11, 20, 30, '2026-09-15', '09:00:00', 'solicitada')"
        );

        $repo = new AppointmentRepository($pdo);

        self::assertTrue(
            $repo->hasConflict('2026-09-15', '09:00:00', 12, 20, 31, 1)
        );
    }

    public function testReturnsPatientHistoryOrderedChronologically(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec(
            'CREATE TABLE doctors (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                first_name TEXT,
                last_name TEXT
            )'
        );
        $pdo->exec(
            'CREATE TABLE rooms (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                code TEXT,
                name TEXT
            )'
        );
        $pdo->exec(
            'CREATE TABLE appointments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                patient_id INTEGER NOT NULL,
                doctor_id INTEGER NOT NULL,
                room_id INTEGER NOT NULL,
                appointment_date TEXT NOT NULL,
                appointment_time TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT "solicitada"
            )'
        );

        $pdo->exec("INSERT INTO doctors (id, first_name, last_name) VALUES (10, 'Ana', 'Pérez')");
        $pdo->exec("INSERT INTO doctors (id, first_name, last_name) VALUES (11, 'Luis', 'García')");
        $pdo->exec("INSERT INTO rooms (id, code, name) VALUES (30, 'C-01', 'Consultorio 1')");
        $pdo->exec("INSERT INTO rooms (id, code, name) VALUES (31, 'C-02', 'Consultorio 2')");
        $pdo->exec(
            "INSERT INTO appointments (patient_id, doctor_id, room_id, appointment_date, appointment_time, status)
             VALUES (1, 10, 30, '2026-09-25', '09:00:00', 'confirmada')"
        );
        $pdo->exec(
            "INSERT INTO appointments (patient_id, doctor_id, room_id, appointment_date, appointment_time, status)
             VALUES (1, 11, 31, '2026-09-15', '08:00:00', 'atendida')"
        );

        $repo = new AppointmentRepository($pdo);

        $history = $repo->historyForPatient(1);

        self::assertCount(2, $history);
        self::assertSame('2026-09-15', $history[0]['appointment_date']);
        self::assertSame('2026-09-25', $history[1]['appointment_date']);
    }
}
