<section class="page-header">
    <div>
        <h1>Consultorios</h1>
        <p>Administre los consultorios del sistema.</p>
    </div>
    <a class="button primary" href="<?= e(url('/rooms/create')) ?>">Registrar consultorio</a>
</section>

<form class="search-form" method="get" action="<?= e(url('/rooms')) ?>">
    <label class="sr-only" for="q">Término de búsqueda</label>
    <input id="q" name="q" value="<?= e($term) ?>" placeholder="Número, nombre o descripción">
    <label class="sr-only" for="status">Estado</label>
    <select id="status" name="status">
        <option value="">Seleccionar estado</option>
        <option value="1" <?= $status === '1' ? 'selected' : '' ?>>Activo</option>
        <option value="0" <?= $status === '0' ? 'selected' : '' ?>>Inactivo</option>
    </select>
    <button class="button secondary" type="submit">Buscar</button>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Número</th>
                <th>Nombre</th>
                <th>Descripción</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rooms as $room): ?>
                <tr>
                    <td><?= e($room['code']) ?></td>
                    <td><?= e($room['name']) ?></td>
                    <td><?= e($room['description']) ?></td>
                    <td><?= e((int) ($room['active'] ?? 0) === 1 ? 'Activo' : 'Inactivo') ?></td>
                    <td>
                        <a class="button secondary" href="<?= e(url('/rooms/' . $room['id'] . '/edit')) ?>">Editar</a>
                        <form method="POST" action="<?= e(url('/rooms/' . $room['id'] . '/toggle-status')) ?>" style="display: inline;" data-confirm="¿Está seguro de cambiar el estado de este consultorio?">
                            <?= csrf_field() ?>
                            <button class="button <?= ((int) ($room['active'] ?? 0) === 1) ? 'warning' : 'success' ?>" type="submit">
                                <?= ((int) ($room['active'] ?? 0) === 1) ? 'Inactivar' : 'Activar' ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($rooms === []): ?>
                <tr><td colspan="5">No se encontraron consultorios.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
