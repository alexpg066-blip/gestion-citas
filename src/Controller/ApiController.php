<?php
declare(strict_types=1);
namespace App\Controller;
use App\Core\Auth;
use App\Repository\DoctorRepository;
use App\Repository\PatientRepository;
use App\Repository\RoomRepository;
use App\Service\AppointmentService;
final class ApiController
{
    public function __construct(
        private AppointmentService $service,
        private ?PatientRepository $patients = null,
        private ?DoctorRepository $doctors = null,
        private ?RoomRepository $rooms = null
    ) {
    }
    public function patientByDocument(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!Auth::check()) {
            http_response_code(401);
            echo json_encode(['message' => 'Debe iniciar sesión.'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            return;
        }

        $document = strtoupper(trim((string) ($_GET['document'] ?? '')));
        if ($document === '') {
            http_response_code(400);
            echo json_encode(['message' => 'Debe indicar un documento.'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            return;
        }

        if ($this->patients === null) {
            echo json_encode(['exists' => false, 'patient' => null], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            return;
        }

        $patient = $this->patients->findByDocument($document);
        echo json_encode([
            'exists' => $patient !== null,
            'patient' => $patient,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
    public function listDoctors(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!Auth::check()) {
            http_response_code(401);
            echo json_encode(['message' => 'Debe iniciar sesión.'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            return;
        }

        if ($this->doctors === null) {
            echo json_encode(['doctors' => []], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            return;
        }

        echo json_encode([
            'doctors' => $this->doctors->active(),
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
    public function availability(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!Auth::check()) {
            http_response_code(401);
            echo json_encode(['message' => 'Debe iniciar sesión.'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            return;
        }
        $date = trim((string) ($_GET['date'] ?? ''));
        $doctorId = (int) ($_GET['doctor_id'] ?? 0);
        $roomId = (int) ($_GET['room_id'] ?? 0);
        $excludeAppointmentId = isset($_GET['exclude_id']) && $_GET['exclude_id'] !== '' ? (int) $_GET['exclude_id'] : null;
        $slots = $this->service->availableSlots($date, $doctorId, $roomId, $excludeAppointmentId);
        $roomAvailable = $date !== '' && $doctorId > 0 && $roomId > 0 && $slots !== [];
        echo json_encode([
            'slots' => $slots,
            'available' => $roomAvailable,
            'room_available' => $roomAvailable,
            'doctor_id' => $doctorId,
            'room_id' => $roomId,
            'date' => $date,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}