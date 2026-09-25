<?php
use App\Domain\AppointmentStatus;
?>
<section class="page-header">
    <div><h1>Cita #<?= e($appointment['id']) ?></h1><p>Información completa de la cita.</p></div>
    <a class="button secondary" href="<?= e(url('/appointments')) ?>">Volver</a>
</section>
<div class="detail-grid panel">
    <div><span>Paciente</span><strong><?= e($appointment['patient_first_name'] . ' ' . 
$appointment['patient_last_name']) ?></strong><small><?= e($appointment['document_type'] . ' ' . 
$appointment['document_number']) ?></small></div>
    <div><span>Médico</span><strong><?= e($appointment['doctor_first_name'] . ' ' . 
$appointment['doctor_last_name']) ?></strong><small><?= e($appointment['specialty']) ?></small></div>
    <div><span>Fecha</span><strong><?= e(format_date($appointment['appointment_date'])) ?></strong></div>
    <div><span>Hora</span><strong><?= e(format_time($appointment['appointment_time'])) ?></strong></div>
    <div><span>Consultorio</span><strong><?= e($appointment['room_code'] . ' - ' . $appointment['room_name']) 
?></strong></div>
    <div><span>Estado</span><strong class="status <?= e($appointment['status']) ?>"><?= 
e(appointment_status_label($appointment['status'])) ?></strong></div>
    <div class="full-width"><span>Observaciones</span><strong><?= e($appointment['notes'] ?: 'Sin observaciones') ?></strong></div>
    <div><span>Creada por</span><strong><?= e($appointment['creator_name']) ?></strong><small><?= 
e($appointment['created_at']) ?></small></div>
    <?php if ($appointment['cancelled_by']): ?><div><span>Cancelada por</span><strong><?= 
e($appointment['canceller_name']) ?></strong><small><?= e($appointment['cancelled_at']) ?></small></div><?php 
endif; ?>
    <?php if ($appointment['completed_by']): ?><div><span>Atendida por</span><strong><?= 
e($appointment['completer_name']) ?></strong><small><?= e($appointment['completed_at']) ?></small></div><?php 
endif; ?>
</div>
<?php $normalizedStatus = strtolower((string) $appointment['status']); ?>
<?php if (in_array($normalizedStatus, ['solicitada', 'confirmada', 'scheduled'], true)): ?>
<?php $appointmentMoment = new DateTimeImmutable($appointment['appointment_date'] . ' ' . 
$appointment['appointment_time']); ?>
<div class="actions">
    <a class="button secondary" href="<?= e(url('/appointments/' . $appointment['id'] . '/reschedule')) ?>">Reprogramar cita</a>
    <?php if ($appointmentMoment <= new DateTimeImmutable('now') && in_array($normalizedStatus, ['confirmada', 'scheduled'], true)): ?>
    <form method="post" action="<?= e(url('/appointments/' . $appointment['id'] . '/complete')) ?>" data-confirm="¿Confirma que la cita fue atendida?">
        <?= csrf_field() ?>
        <button class="button success" type="submit">Marcar atendida</button>
    </form>
    <form method="post" action="<?= e(url('/appointments/' . $appointment['id'] . '/no-show')) ?>" data-confirm="¿Confirma que el paciente no asistió?">
        <?= csrf_field() ?>
        <button class="button warning" type="submit">Marcar no asistió</button>
    </form>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/appointments/' . $appointment['id'] . '/cancel')) ?>" data-confirm="¿Está seguro de cancelar esta cita?">
        <?= csrf_field() ?>
        <button class="button danger" type="submit">Cancelar cita</button>
    </form>
</div>
<?php endif; ?>
<?php
    $appointmentMoment = new DateTimeImmutable($appointment['appointment_date'] . ' ' . $appointment['appointment_time']);
    $now = new DateTimeImmutable('now');
    $allowed = array_values(array_filter(
        AppointmentStatus::allowedTransitions((string) $appointment['status']),
        static fn (string $target): bool => $target !== AppointmentStatus::ATTENDED || $appointmentMoment <= $now
    ));
    $buttons = [
        AppointmentStatus::CONFIRMED => ['confirm', 'Confirmar cita', 'button primary', '¿Confirma esta cita?'],
        AppointmentStatus::ATTENDED => ['complete', 'Marcar atendida', 'button success', '¿Confirma que la cita fue atendida?'],
        AppointmentStatus::NO_SHOW => ['no-show', 'Registrar no asistió', 'button secondary', '¿Registrar que el paciente no asistió?'],
        AppointmentStatus::CANCELLED => ['cancel', 'Cancelar cita', 'button danger', '¿Está seguro de cancelar esta cita?'],
    ];
?>
<?php if ($allowed !== []): ?>
    <div class="actions">
        <?php foreach ($allowed as $target): ?>
            <?php $button = $buttons[$target]; ?>
            <form method="post" action="<?= e(url('/appointments/' . $appointment['id'] . '/' . $button[0])) ?>" data-confirm="<?= e($button[3]) ?>">
                <?= csrf_field() ?>
                <button class="<?= e($button[2]) ?>" type="submit"><?= e($button[1]) ?></button>
            </form>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <p class="help">Esta cita está en un estado final y no admite más cambios.</p>
<?php endif; ?>