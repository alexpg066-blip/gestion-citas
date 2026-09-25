<section class="page-header">
 <div>
 <h1>Agenda</h1>
 <p>Consulte las citas programadas para una fecha.</p>
 </div>
 <a class="button primary" href="<?= e(url('/appointments/create')) ?>">Asignar cita</a>
</section>
<form class="search-form agenda-filters" method="get" action="<?= e(url('/agenda')) ?>">
 <div class="filter-field">
    <label for="date">Fecha</label>
    <input id="date" name="date" type="date" value="<?= e($date) ?>">
 </div>
 <div class="filter-field">
    <label for="doctor_id">Médico</label>
    <select id="doctor_id" name="doctor_id">
    <option value="0">Todos los médicos</option>

    <?php foreach ($doctors as $doctor): ?>
        <option
            value="<?= e($doctor['id']) ?>"
            <?= $doctorId === (int) $doctor['id'] ? 'selected' : '' ?>>
            <?= e($doctor['first_name'] . ' ' . $doctor['last_name']) ?>
        </option>
    <?php endforeach; ?>
    </select>
 </div>
 <div class="filter-field">
    <label for="room_id">Consultorio</label>
    <select id="room_id" name="room_id">
    <option value="0">Todos los consultorios</option>

    <?php foreach ($rooms as $room): ?>
        <option
            value="<?= e($room['id']) ?>"
            <?= $roomId === (int) $room['id'] ? 'selected' : '' ?>>
            <?= e($room['code']) ?>
        </option>
    <?php endforeach; ?>
    </select>
 </div>
 <div class="filter-field">
    <label for="status">Estado</label>
    <select id="status" name="status">
    <option value="">Todos los estados</option>
    <option value="scheduled" <?= $status === 'scheduled' ? 'selected' : '' ?>>
        Programadas
    </option>
    <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>
        Atendidas
    </option>
    <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>
        Canceladas
    </option>
    </select>
 </div>
 <button class="button secondary filter-submit" type="submit">Consultar</button>
</form>
<div class="table-wrap">
<table>
 <thead><tr><th>Hora</th><th>Número</th><th>Paciente</th><th>Médico</th><th>Consultorio</th><th>Estado</th></tr></thead>
 <tbody>
 <?php foreach ($appointments as $appointment): ?>
 <tr>
 <td><?= e(format_time($appointment['appointment_time'])) ?></td>
 <td><a href="<?= e(url('/appointments/' . $appointment['id'])) ?>">#<?= e($appointment['id']) ?></a></td>
 <td><?= e($appointment['patient_first_name'] . ' ' . $appointment['patient_last_name']) ?><br><small><?= e($appointment['document_number']) ?></small></td>
 <td><?= e($appointment['doctor_first_name'] . ' ' . $appointment['doctor_last_name']) ?></td>
 <td><?= e($appointment['room_code']) ?></td>
 <td><span class="status <?= e($appointment['status']) ?>"><?= e(appointment_status_label($appointment['status'])) ?></span></td>
 </tr>
 <?php endforeach; ?>
 <?php if ($appointments === []): ?><tr><td colspan="6">No hay citas para esta fecha.</td></tr><?php endif; ?>
 </tbody>
</table>
</div>