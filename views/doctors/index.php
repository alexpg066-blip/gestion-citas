<section class="page-header">
    <div>
        <h1>Medicos</h1>
        <p>Busque por documento,nombre o apellido</p>
    </div>
    <a class="button primary" href="<?= e(url('/doctors/create')) ?>">Registrar medico</a>

</section>
<form class="search-form" method="get" action="<?= e(url('/doctors')) ?>">
    <label class="sr-only" for="q">Término de búsqueda</label>
    <input id="q" name="q" value="<?= e($term) ?>" placeholder="Documento o nombre">
    <button class="button secondary" type="submit">Buscar</button>
</form>
<div class="table-wrap">
<table>
    <thead><tr><th>Licencia</th><th>Nombre</th><th>Especialidad</th><th>Estado</th></tr></thead>
    <tbody>
    <?php foreach ($doctors as $doctor): ?>
        <tr>
            <td><?= e($doctor['license_number']) ?></td>
            <td><?= e($doctor['first_name'] . ' ' . $doctor['last_name']) ?></td>
            <td><?= e($doctor['specialty']) ?></td>
            <td><?= e($doctor['active'] == 1 ? 'Activo' : 'Inactivo') ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if ($doctors === []): ?><tr><td colspan="4">No se encontraron médicos.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>