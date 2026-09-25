<?php
use App\Domain\AppointmentStatus;
?>
<section class="page-header">
    <div>
        <h1>Historial del paciente</h1>
        <p><?= e($patient['first_name'] . ' ' . $patient['last_name']) ?> · <?= e($patient['document_type']) ?> <?= e($patient['document_number']) ?></p>
    </div>
    <a class="button secondary" href="<?= e(url('/patients')) ?>">Volver</a>
</section>

<div class="panel detail-grid">
    <div>
        <span>Paciente</span>
        <strong><?= e($patient['first_name'] . ' ' . $patient['last_name']) ?></strong>
    </div>
    <div>
        <span>Documento</span>
        <strong><?= e($patient['document_type'] . ' ' . $patient['document_number']) ?></strong>
    </div>
    <div>
        <span>Contacto</span>
        <strong><?= e($patient['phone'] ?: $patient['email'] ?: 'Sin dato') ?></strong>
    </div>
    <div>
        <span>Fecha de nacimiento</span>
        <strong><?= e(format_date($patient['birth_date'])) ?></strong>
    </div>
</div>

<section class="panel">
    <h2>Citas del paciente</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Hora</th>
                    <th>Médico</th>
                    <th>Consultorio</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($history as $item): ?>
                    <tr>
                        <td><?= e(format_date($item['appointment_date'])) ?></td>
                        <td><?= e(format_time($item['appointment_time'])) ?></td>
                        <td><?= e($item['doctor_first_name'] . ' ' . $item['doctor_last_name']) ?></td>
                        <td><?= e($item['room_code'] . ' - ' . $item['room_name']) ?></td>
                        <td>
                            <span class="status <?= e($item['status']) ?>">
                                <?= e(appointment_status_label($item['status'])) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($history === []): ?>
                    <tr><td colspan="5">No hay citas registradas para este paciente.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
