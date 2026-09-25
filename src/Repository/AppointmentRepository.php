<?php
declare(strict_types=1);
namespace App\Repository;
use PDO;
use App\Domain\AppointmentStatus;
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

    public function listByDoctor(int $doctorId, string $document = ''): array
    {
        $sql = 'SELECT a.id, a.appointment_date, a.appointment_time, a.status,
                       p.document_number, p.first_name AS patient_first_name,
                       p.last_name AS patient_last_name,
                       d.first_name AS doctor_first_name, d.last_name AS doctor_last_name,
                       r.code AS room_code
                FROM appointments a
                JOIN patients p ON p.id = a.patient_id
                JOIN doctors d ON d.id = a.doctor_id
                JOIN rooms r ON r.id = a.room_id
                WHERE a.doctor_id = :doctor_id';
        $params = ['doctor_id' => $doctorId];
        if ($document !== '') {
            $sql .= ' AND p.document_number = :document';
            $params['document'] = $document;
        }
        $sql .= ' ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT 150';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    public function searchAgenda(string $date, int $doctorId = 0, string $status = '', int $roomId = 0): array
    {
        $sql = 'SELECT a.id, a.appointment_date, a.appointment_time, a.status,
                       p.document_number,
                       p.first_name AS patient_first_name,
                       p.last_name AS patient_last_name,
                       d.first_name AS doctor_first_name,
                       d.last_name AS doctor_last_name,
                       r.code AS room_code
                FROM appointments a
                JOIN doctors d ON d.id = a.doctor_id
                JOIN rooms r ON r.id = a.room_id
                JOIN patients p ON p.id = a.patient_id
                WHERE 1 = 1';

        $params = [];

        if ($date !== '') {
            $sql .= ' AND a.appointment_date = :date';
            $params['date'] = $date;
        }

        if ($doctorId > 0) {
            $sql .= ' AND a.doctor_id = :doctor_id';
            $params['doctor_id'] = $doctorId;
        }

        if ($roomId > 0) {
            $sql .= ' AND a.room_id = :room_id';
            $params['room_id'] = $roomId;
        }

        if (in_array($status, ['scheduled', 'completed', 'cancelled', 'no_show'], true)) {
            $sql .= ' AND a.status = :status';
            $params['status'] = $status;
        }

        $sql .= ' ORDER BY a.appointment_date ASC, a.appointment_time ASC, a.id ASC';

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
                    completer.name AS completer_name,
                    confirmer.name AS confirmer_name,
                    no_shower.name AS no_shower_name
             FROM appointments a
             JOIN patients p ON p.id = a.patient_id
             JOIN doctors d ON d.id = a.doctor_id
             JOIN rooms r ON r.id = a.room_id
             JOIN users creator ON creator.id = a.created_by
             LEFT JOIN users canceller ON canceller.id = a.cancelled_by
             LEFT JOIN users completer ON completer.id = a.completed_by
             LEFT JOIN users confirmer ON confirmer.id = a.confirmed_by
             LEFT JOIN users no_shower ON no_shower.id = a.no_show_by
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
               AND status IN ('scheduled', 'confirmed', 'solicitada', 'confirmada')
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
               AND status IN ('scheduled', 'confirmed', 'solicitada', 'confirmada')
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
             WHERE id = :id AND status IN ('scheduled', 'confirmed')"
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
               AND status = 'confirmed'
               AND TIMESTAMP(appointment_date, appointment_time) <= NOW()"
        );
        $statement->execute(['id' => $id, 'user_id' => $userId]);
        return $statement->rowCount() === 1;
    }
    public function confirm(int $id, int $userId): bool
{
    $statement = $this->pdo->prepare(
        "UPDATE appointments
        SET status = 'confirmed', confirmed_by = :user_id, confirmed_at = NOW()
        WHERE id = :id AND status = 'scheduled'"
    );
    $statement->execute(['id' => $id, 'user_id' => $userId]);
    return $statement->rowCount() === 1;
}
    public function noShow(int $id, int $userId): bool
{
    $statement = $this->pdo->prepare(
        "UPDATE appointments
        SET status = 'no_show', no_show_by = :user_id, no_show_at = NOW()
        WHERE id = :id AND status = 'confirmed'"
    );
    $statement->execute(['id' => $id, 'user_id' => $userId]);
    return $statement->rowCount() === 1;
}
    public function countScheduled(): int
    {
        return (int) $this->pdo->query(
            "SELECT COUNT(*) FROM appointments WHERE status IN ('scheduled', 'confirmed', 'solicitada', 'confirmada')"
        )->fetchColumn();
    }
    public function countToday(): int
    {
        return (int) $this->pdo->query(
            "SELECT COUNT(*) FROM appointments
             WHERE appointment_date = CURRENT_DATE AND status IN ('scheduled', 'confirmed')"
        )->fetchColumn();
    }

    public function countByDoctor(): array
{
    $statement = $this->pdo->query(
        "SELECT
            CONCAT(d.first_name, ' ', d.last_name) AS doctor,
            COUNT(a.id) AS total
         FROM appointments a
         INNER JOIN doctors d ON d.id = a.doctor_id
         GROUP BY d.id, d.first_name, d.last_name
         ORDER BY total DESC"
    );

    return $statement->fetchAll();
}

public function countByStatus(): array
{
    $statement = $this->pdo->query(
        "SELECT
            status,
            COUNT(*) AS total
         FROM appointments
         GROUP BY status
         ORDER BY total DESC"
    );

    return $statement->fetchAll();
}

public function countByDay(): array
{
    $statement = $this->pdo->query(
        "SELECT
            appointment_date,
            COUNT(*) AS total
         FROM appointments
         GROUP BY appointment_date
         ORDER BY appointment_date DESC
         LIMIT 30"
    );

    return $statement->fetchAll();
}
    public function countPending(): int
{
    return (int) $this->pdo->query(
        "SELECT COUNT(*)
         FROM appointments
         WHERE status = 'scheduled'"
    )->fetchColumn();
}

public function countConfirmed(): int
{
    return (int) $this->pdo->query(
        "SELECT COUNT(*)
         FROM appointments
         WHERE status = 'confirmed'"
    )->fetchColumn();
}

public function countCompleted(): int
{
    return (int) $this->pdo->query(
        "SELECT COUNT(*)
         FROM appointments
         WHERE status = 'completed'"
    )->fetchColumn();
}

public function countCancelled(): int
{
    return (int) $this->pdo->query(
        "SELECT COUNT(*)
         FROM appointments
         WHERE status = 'cancelled'"
    )->fetchColumn();
}

public function countNoShow(): int
{
    return (int) $this->pdo->query(
        "SELECT COUNT(*)
         FROM appointments
         WHERE status = 'no_show'"
    )->fetchColumn();
}
    public function changeStatus(int $id, string $newStatus, int $userId): bool
    {
        $current = $this->findStatus($id);

        if ($current === null) {
            return false;
        }

        $this->assertValidTransition($current, $newStatus);

        $statement = $this->pdo->prepare(
            "UPDATE appointments
             SET status = :status
             WHERE id = :id AND status = :current_status"
        );

        $statement->execute([
            'id' => $id,
            'status' => $newStatus,
            'current_status' => $current,
        ]);

        return $statement->rowCount() === 1;
    }
    public function findStatus(int $id): ?string
    {
        $statement = $this->pdo->prepare(
            'SELECT status
             FROM appointments
             WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $result = $statement->fetchColumn();
        return $result === false ? null : $result;
    }

    public function historyForPatient(int $patientId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT a.id, a.appointment_date, a.appointment_time, a.status,
                    d.first_name AS doctor_first_name, d.last_name AS doctor_last_name,
                    r.code AS room_code, r.name AS room_name
             FROM appointments a
             JOIN doctors d ON d.id = a.doctor_id
             JOIN rooms r ON r.id = a.room_id
             WHERE a.patient_id = :patient_id
             ORDER BY a.appointment_date ASC, a.appointment_time ASC'
        );
        $statement->execute(['patient_id' => $patientId]);
        return $statement->fetchAll();
    }
}