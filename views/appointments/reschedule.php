<section class="page-header">
    <div>
        <h1>Reprogramar cita</h1>
        <p>Seleccione la nueva fecha, hora, médico y consultorio. Solo se mostrarán horarios libres.</p>
    </div>
</section>
<div class="panel" style="margin-bottom: 1rem;">
    <strong>Cita actual:</strong>
    <?= e($appointment['doctor_first_name'] . ' ' . $appointment['doctor_last_name']) ?> ·
    <?= e($appointment['room_code'] . ' - ' . $appointment['room_name']) ?> ·
    <?= e(format_date($appointment['appointment_date'])) ?> ·
    <?= e(format_time($appointment['appointment_time'])) ?>
</div>
<div class="panel" style="margin-bottom: 1rem; background: #f8fafc; border-left: 4px solid #1d4ed8;">
    <strong>Nueva programación:</strong>
</div>
<form class="panel form-grid" method="post" action="<?= e(url('/appointments/' . $appointmentId . '/reschedule')) ?>" id="reschedule-form" data-appointment-id="<?= e((string) $appointmentId) ?>" novalidate>
    <?= csrf_field() ?>
    <div>
        <label for="doctor_id">Médico</label>
        <select id="doctor_id" name="doctor_id" required>
            <option value="">Seleccione</option>
            <?php foreach ($doctors as $doctor): ?>
                <option value="<?= e((string) $doctor['id']) ?>" <?= (int) ($data['doctor_id'] ?? 0) === (int) $doctor['id'] ? 'selected' : '' ?>>
                    <?= e($doctor['first_name'] . ' ' . $doctor['last_name'] . ' - ' . $doctor['specialty']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['doctor_id'])): ?><small class="field-error"><?= e($errors['doctor_id']) ?></small><?php endif; ?>
    </div>
    <div>
        <label for="room_id">Consultorio</label>
        <select id="room_id" name="room_id" required>
            <option value="">Seleccione</option>
            <?php foreach ($rooms as $room): ?>
                <option value="<?= e((string) $room['id']) ?>" <?= (int) ($data['room_id'] ?? 0) === (int) $room['id'] ? 'selected' : '' ?>><?= e($room['code'] . ' - ' . $room['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['room_id'])): ?><small class="field-error"><?= e($errors['room_id']) ?></small><?php endif; ?>
    </div>
    <div>
        <label for="appointment_date">Fecha</label>
        <input id="appointment_date" name="appointment_date" type="date" min="<?= e($minimumDate) ?>" max="<?= e($maximumDate) ?>" value="<?= e($data['appointment_date'] ?? '') ?>" required>
        <?php if (isset($errors['appointment_date'])): ?><small class="field-error"><?= e($errors['appointment_date']) ?></small><?php endif; ?>
    </div>
    <div>
        <label for="appointment_time">Hora disponible</label>
        <select id="appointment_time" name="appointment_time" data-selected="<?= e($data['appointment_time'] ?? '') ?>" required>
            <option value="">Seleccione médico, consultorio y fecha</option>
        </select>
        <small id="availability-status" class="help" aria-live="polite">El sistema filtra automáticamente los horarios ocupados.</small>
        <?php if (isset($errors['appointment_time'])): ?><small class="field-error"><?= e($errors['appointment_time']) ?></small><?php endif; ?>
    </div>
    <div class="form-actions full-width">
        <a class="button secondary" href="<?= e(url('/appointments/' . $appointmentId)) ?>">Cancelar</a>
        <button class="button primary" type="submit">Guardar cambios</button>
    </div>
</form>
