<?php

declare(strict_types=1);

namespace Tests\Domain;

use App\Domain\AppointmentStatus;
use PHPUnit\Framework\TestCase;

final class AppointmentStatusTest extends TestCase
{
    public function testAllowsValidTransitionsForBusinessStates(): void
    {
        self::assertTrue(AppointmentStatus::canTransition('solicitada', 'confirmada'));
        self::assertTrue(AppointmentStatus::canTransition('confirmada', 'atendida'));
        self::assertTrue(AppointmentStatus::canTransition('confirmada', 'cancelada'));
        self::assertTrue(AppointmentStatus::canTransition('confirmada', 'no_asistio'));
    }

    public function testBlocksTransitionsThatWouldReopenAttendedAppointments(): void
    {
        self::assertFalse(AppointmentStatus::canTransition('atendida', 'solicitada'));
        self::assertFalse(AppointmentStatus::canTransition('atendida', 'confirmada'));
        self::assertFalse(AppointmentStatus::canTransition('confirmada', 'solicitada'));
        self::assertFalse(AppointmentStatus::canTransition('cancelada', 'confirmada'));
    }
}
