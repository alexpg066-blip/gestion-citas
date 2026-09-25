<?php
declare(strict_types=1);
namespace App\Controller;
use App\Core\Auth;
use App\Core\View;
use App\Repository\AppointmentRepository;
use App\Repository\PatientRepository;
final class DashboardController
{
    public function __construct(
        private PatientRepository $patients,
        private AppointmentRepository $appointments
    ) {
    }
    public function index(): void
    {
        Auth::requireLogin();
        View::render('dashboard', [
    'title' => 'Inicio',
    'patientCount' => $this->patients->count(),
    'scheduledCount' => $this->appointments->countScheduled(),
    'todayCount' => $this->appointments->countToday(),
    'pendingCount' => $this->appointments->countPending(),
    'confirmedCount' => $this->appointments->countConfirmed(),
    'completedCount' => $this->appointments->countCompleted(),
    'cancelledCount' => $this->appointments->countCancelled(),
    'noShowCount' => $this->appointments->countNoShow(),
    'byDoctor' => $this->appointments->countByDoctor(),
    'byStatus' => $this->appointments->countByStatus(),
    'byDay' => $this->appointments->countByDay(),
]);
    }
}