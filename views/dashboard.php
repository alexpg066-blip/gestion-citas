<section class="page-header">
    <div>
        <h1>Panel principal</h1>
        <p>Resumen operativo del sistema de citas.</p>
    </div>
    <a class="button primary" href="<?= e(url('/appointments/create')) ?>">Asignar cita</a>
</section>
<div class="cards">
    <article class="metric-card">
        <span>Citas de hoy</span>
        <strong><?= e($todayCount) ?></strong>
    </article>

    <article class="metric-card">
        <span>Citas pendientes</span>
        <strong><?= e($pendingCount) ?></strong>
    </article>

    <article class="metric-card">
        <span>Citas confirmadas</span>
        <strong><?= e($confirmedCount) ?></strong>
    </article>

    <article class="metric-card">
        <span>Citas atendidas</span>
        <strong><?= e($completedCount) ?></strong>
    </article>

    <article class="metric-card">
        <span>Citas canceladas</span>
        <strong><?= e($cancelledCount) ?></strong>
    </article>

    <article class="metric-card">
        <span>No asistieron</span>
        <strong><?= e($noShowCount) ?></strong>
    </article>

    <article class="metric-card">
        <span>Pacientes registrados</span>
        <strong><?= e($patientCount) ?></strong>
    </article>
</div>
<section class="panel">
    <h2>Indicadores</h2>

    <h3>Citas por médico</h3>
    <table>
        <thead>
            <tr>
                <th>Médico</th>
                <th>Total de citas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($byDoctor as $item): ?>
                <tr>
                    <td><?= e($item['doctor']) ?></td>
                    <td><?= e($item['total']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h3>Citas por estado</h3>
    <table>
        <thead>
            <tr>
                <th>Estado</th>
                <th>Total de citas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($byStatus as $item): ?>
                <tr>
                    <td><?= e($item['status']) ?></td>
                    <td><?= e($item['total']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h3>Citas por día</h3>
    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Total de citas</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($byDay as $item): ?>
                <tr>
                    <td><?= e($item['appointment_date']) ?></td>
                    <td><?= e($item['total']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<section class="panel">
<h2>Acciones frecuentes</h2>
<div class="actions">
<a class="button secondary" href="<?= e(url('/patients/create')) ?>">Registrar paciente</a>
<a class="button secondary" href="<?= e(url('/patients')) ?>">Consultar pacientes</a>
<a class="button secondary" href="<?= e(url('/appointments')) ?>">Consultar citas</a>
</div>
</section>