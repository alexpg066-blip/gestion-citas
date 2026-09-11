<?php
declare(strict_types=1);
namespace App\Repository;
use PDO;
final class AppointmentRepository
{
    public function __construct(private PDO $pdo)
    {
    }
    public function list(string $document = ''): array
    {
        $sql = 'SELECT a.id, a.appointment_date, a.appointment_time, a.status,
                       p.document_number, p.first_name AS patient_first_name,
                       p.last_name AS patient_last_name,
                       d.first_name AS doctor_first_name, d.last_name AS doctor_last_name,
                       r.code AS room_code
                FROM appointments a
                JOIN patients p ON p.id = a.patient_id
                JOIN doctors d ON d.id = a.doctor_id
                JOIN rooms r ON r.id = a.room_id';
        $params = [];
        if ($document !== '') {
            $sql .= ' WHERE p.document_number = :document';
            $params['document'] = $document;
        }
        $sql .= ' ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT 150';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT a.*, p.document_type, p.document_number,
                    p.first_name AS patient_first_name, p.last_name AS patient_last_name,
                    d.license_number, d.first_name AS doctor_first_name,
                    d.last_name AS doctor_last_name, d.specialty,
                    r.code AS room_code, r.name AS room_name,
                    creator.name AS creator_name,
                    canceller.name AS canceller_name,
                    completer.name AS completer_name
             FROM appointments a
             JOIN patients p ON p.id = a.patient_id
             JOIN doctors d ON d.id = a.doctor_id
             JOIN rooms r ON r.id = a.room_id
             JOIN users creator ON creator.id = a.created_by
             LEFT JOIN users canceller ON canceller.id = a.cancelled_by
             LEFT JOIN users completer ON completer.id = a.completed_by
             WHERE a.id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $appointment = $statement->fetch();
        return $appointment === false ? null : $appointment;
  }
    /** @return list<string> */
    public function occupiedTimes(string $date, int $doctorId, int $roomId, ?int $excludeAppointmentId = null): array
    {
        $sql = "SELECT appointment_time
             FROM appointments
             WHERE appointment_date = :date
               AND status = 'scheduled'
               AND (doctor_id = :doctor_id OR room_id = :room_id)";
        $params = [
            'date' => $date,
            'doctor_id' => $doctorId,
            'room_id' => $roomId,
        ];
        if ($excludeAppointmentId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params['exclude_id'] = $excludeAppointmentId;
        }
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return array_column($statement->fetchAll(), 'appointment_time');
    }
    public function hasConflict(string $date, string $time, int $patientId, int $doctorId, int $roomId, ?int $excludeAppointmentId = null): bool
    {
        $sql = "SELECT COUNT(*)
             FROM appointments
             WHERE appointment_date = :date
               AND appointment_time = :time
               AND status = 'scheduled'
               AND (doctor_id = :doctor_id OR room_id = :room_id)";
        $params = [
            'date' => $date,
            'time' => $time,
            'doctor_id' => $doctorId,
            'room_id' => $roomId,
        ];
        if ($excludeAppointmentId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params['exclude_id'] = $excludeAppointmentId;
        }
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return (int) $statement->fetchColumn() > 0;
    }
    public function create(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO appointments
             (patient_id, doctor_id, room_id, appointment_date, appointment_time, notes, created_by)
             VALUES
             (:patient_id, :doctor_id, :room_id, :appointment_date, :appointment_time, :notes, :created_by)'
        );
        $statement->execute($data);
        return (int) $this->pdo->lastInsertId();
    }
    public function cancel(int $id, int $userId): bool
    {
        $statement = $this->pdo->prepare(
            "UPDATE appointments
             SET status = 'cancelled', cancelled_by = :user_id, cancelled_at = NOW()
             WHERE id = :id AND status = 'scheduled'"
        );
        $statement->execute(['id' => $id, 'user_id' => $userId]);
        return $statement->rowCount() === 1;
    }
    public function complete(int $id, int $userId): bool
    {
        $statement = $this->pdo->prepare(
            "UPDATE appointments
             SET status = 'completed', completed_by = :user_id, completed_at = NOW()
             WHERE id = :id
               AND status = 'scheduled'
               AND TIMESTAMP(appointment_date, appointment_time) <= NOW()"
        );
        $statement->execute(['id' => $id, 'user_id' => $userId]);
        return $statement->rowCount() === 1;
    }
    public function countScheduled(): int
    {
        return (int) $this->pdo->query(
            "SELECT COUNT(*) FROM appointments WHERE status = 'scheduled'"
        )->fetchColumn();
    }
    public function countToday(): int
    {
        return (int) $this->pdo->query(
            "SELECT COUNT(*) FROM appointments
             WHERE appointment_date = CURRENT_DATE AND status = 'scheduled'"
        )->fetchColumn();
    }
}