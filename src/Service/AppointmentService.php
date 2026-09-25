<?php
declare(strict_types=1);
namespace App\Service;
use App\Core\Database;
use App\Domain\AppointmentStatus;
use App\Domain\SlotGenerator;
use App\Repository\AppointmentRepository;
use App\Repository\DoctorRepository;
use App\Repository\RoomRepository;
use DateTimeImmutable;
use DomainException;
use PDOException;
final class AppointmentService
{
    /** @param array{day_start:string,day_end:string,slot_minutes:int,max_days_ahead:int,allow_weekends:bool} 
$schedule */
    public function __construct(
        private Database $database,
        private AppointmentRepository $appointments,
        private DoctorRepository $doctors,
        private RoomRepository $rooms,
        private SlotGenerator $slots,
        private array $schedule
    ) {
    }
    /** @return list<string> */
    public function availableSlots(string $date, int $doctorId, int $roomId, ?int $excludeAppointmentId = null): array
    {
        if (
            !$this->isValidDate($date)
            || $this->doctors->findActive($doctorId) === null
            || $this->rooms->findActive($roomId) === null
        ) {
            return [];
        }
        $occupied = $this->appointments->occupiedTimes($date, $doctorId, $roomId, $excludeAppointmentId);
        $available = array_values(array_diff($this->allowedSlots(), $occupied));
        if ($date === (new DateTimeImmutable('today'))->format('Y-m-d')) {
            $now = new DateTimeImmutable('now');
            $available = array_values(array_filter(
                $available,
                static fn (string $slot): bool => new DateTimeImmutable($date . ' ' . $slot) > $now
            ));
        }
        return $available;
    }
    public function create(array $data): int
    {
        if (!in_array($data['appointment_time'], $this->allowedSlots(), true)) {
            throw new DomainException('La hora seleccionada no pertenece al horario permitido.');
        }
        if (!$this->isValidDate($data['appointment_date'])) {
            throw new DomainException('La fecha de la cita no es válida o no está habilitada.');
        }
        $scheduledAt = new DateTimeImmutable($data['appointment_date'] . ' ' . $data['appointment_time']);
        if ($scheduledAt <= new DateTimeImmutable('now')) {
            throw new DomainException('La cita debe programarse para una fecha y hora futuras.');
        }
        if ($this->doctors->findActive((int) $data['doctor_id']) === null) {
            throw new DomainException('El médico seleccionado no está disponible.');
        }
        if ($this->rooms->findActive((int) $data['room_id']) === null) {
            throw new DomainException('El consultorio seleccionado no está disponible.');
        }
        try {
            return $this->database->transaction(function () use ($data): int {
                if ($this->appointments->hasConflict(
                    $data['appointment_date'],
                    $data['appointment_time'],
                    (int) $data['patient_id'],
                    (int) $data['doctor_id'],
                    (int) $data['room_id']
                )) {
                    throw new DomainException('El paciente, el médico o el consultorio ya tiene una cita en ese horario.');
                }
                return $this->appointments->create($data);
            });
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new DomainException('El horario acaba de ser reservado por otro usuario. Seleccione otro.');
            }
            throw $exception;
        }
    }

    public function reschedule(int $appointmentId, array $data): void
    {
        $appointment = $this->appointments->find($appointmentId);
        if ($appointment === null) {
            throw new DomainException('La cita no existe.');
        }
        if (!AppointmentStatus::canModify((string) $appointment['status'])) {
            throw new DomainException('La cita ya no puede reprogramarse porque está cerrada o no está pendiente.');
        }
        if (!in_array($data['appointment_time'], $this->allowedSlots(), true)) {
            throw new DomainException('La hora seleccionada no pertenece al horario permitido.');
        }
        if (!$this->isValidDate($data['appointment_date'])) {
            throw new DomainException('La fecha de la cita no es válida o no está habilitada.');
        }
        $scheduledAt = new DateTimeImmutable($data['appointment_date'] . ' ' . $data['appointment_time']);
        if ($scheduledAt <= new DateTimeImmutable('now')) {
            throw new DomainException('La nueva cita debe programarse para una fecha y hora futuras.');
        }
        if ($this->doctors->findActive((int) $data['doctor_id']) === null) {
            throw new DomainException('El médico seleccionado no está disponible.');
        }
        if ($this->rooms->findActive((int) $data['room_id']) === null) {
            throw new DomainException('El consultorio seleccionado no está disponible.');
        }
        $this->database->transaction(function () use ($appointmentId, $data, $appointment): void {
            if ($this->appointments->hasConflict(
                $data['appointment_date'],
                $data['appointment_time'],
                (int) $appointment['patient_id'],
                (int) $data['doctor_id'],
                (int) $data['room_id'],
                $appointmentId
            )) {
                throw new DomainException('No se puede reprogramar porque ya existe otra cita con ese médico o consultorio en ese horario.');
            }
            $statement = $this->database->pdo()->prepare(
                "UPDATE appointments
                 SET doctor_id = :doctor_id,
                     room_id = :room_id,
                     appointment_date = :appointment_date,
                     appointment_time = :appointment_time
                 WHERE id = :id AND status IN ('solicitada', 'confirmada')"
            );
            $statement->execute([
                'id' => $appointmentId,
                'doctor_id' => $data['doctor_id'],
                'room_id' => $data['room_id'],
                'appointment_date' => $data['appointment_date'],
                'appointment_time' => $data['appointment_time'],
            ]);
            if ($statement->rowCount() !== 1) {
                throw new DomainException('La cita no existe o ya no puede reprogramarse.');
            }
        });
    }

    public function assertValidTransition(string $currentStatus, string $nextStatus): void
    {
        if (!AppointmentStatus::canTransition($currentStatus, $nextStatus)) {
            throw new DomainException(
                "La cita no puede pasar de '{$currentStatus}' a '{$nextStatus}'."
            );
        }
    }
    public function transition(int $id, string $targetStatus, int $userId): void
{
    $appointment = $this->appointments->find($id);

    if ($appointment === null) {
        throw new DomainException('La cita no existe.');
    }

    $currentStatus = (string) $appointment['status'];

    AppointmentStatus::assertCanTransition($currentStatus, $targetStatus);

    if ($targetStatus === AppointmentStatus::ATTENDED) {
        $moment = new DateTimeImmutable(
            $appointment['appointment_date'] . ' ' . $appointment['appointment_time']
        );
        if ($moment > new DateTimeImmutable('now')) {
            throw new DomainException('No se puede marcar como atendida una cita que aún no ha ocurrido.');
        }
    }

    $applied = match ($targetStatus) {
        AppointmentStatus::CONFIRMED => $this->appointments->confirm($id, $userId),
        AppointmentStatus::CANCELLED => $this->appointments->cancel($id, $userId),
        AppointmentStatus::ATTENDED => $this->appointments->complete($id, $userId),
        AppointmentStatus::NO_SHOW => $this->appointments->noShow($id, $userId),
        default => false,
    };

    if (!$applied) {
        throw new DomainException('No fue posible aplicar el cambio de estado solicitado.');
    }
}

    /** @return list<string> */
    private function allowedSlots(): array
    {
        return $this->slots->generate(
            $this->schedule['day_start'],
            $this->schedule['day_end'],
            $this->schedule['slot_minutes']
        );
    }
    private function isValidDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            return false;
        }
        $today = new DateTimeImmutable('today');
        $maximum = $today->modify('+' . $this->schedule['max_days_ahead'] . ' days');
        if ($parsed < $today || $parsed > $maximum) {
            return false;
        }
        $isWeekend = in_array((int) $parsed->format('N'), [6, 7], true);
        return $this->schedule['allow_weekends'] || !$isWeekend;
    }
}