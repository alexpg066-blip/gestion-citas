<section class="page-header">
    <div>
        <h1>Editar consultorio</h1>
        <p>Actualice la información del consultorio.</p>
    </div>
</section>

<form class="panel form-grid" method="post" action="<?= e(url('/rooms/' . $data['id'])) ?>" novalidate>
    <?= csrf_field() ?>

    <div>
        <label for="code">Número</label>
        <input id="code" name="code" maxlength="20" value="<?= e($data['code'] ?? '') ?>" required>
        <?php if (isset($errors['code'])): ?><small class="field-error"><?= e($errors['code']) ?></small><?php endif; ?>
    </div>

    <div>
        <label for="name">Nombre</label>
        <input id="name" name="name" maxlength="100" value="<?= e($data['name'] ?? '') ?>" required>
        <?php if (isset($errors['name'])): ?><small class="field-error"><?= e($errors['name']) ?></small><?php endif; ?>
    </div>

    <div class="full-width">
        <label for="description">Descripción</label>
        <textarea id="description" name="description" rows="4" maxlength="255" required><?= e($data['description'] ?? '') ?></textarea>
        <?php if (isset($errors['description'])): ?><small class="field-error"><?= e($errors['description']) ?></small><?php endif; ?>
    </div>

    <div>
        <label for="active">Estado</label>
        <select id="active" name="active" required>
            <option value="">Seleccione</option>
            <option value="1" <?= isset($data['active']) && (string) $data['active'] === '1' ? 'selected' : '' ?>>Activo</option>
            <option value="0" <?= isset($data['active']) && (string) $data['active'] === '0' ? 'selected' : '' ?>>Inactivo</option>
        </select>
        <?php if (isset($errors['active'])): ?><small class="field-error"><?= e($errors['active']) ?></small><?php endif; ?>
    </div>

    <div class="form-actions full-width">
        <a class="button secondary" href="<?= e(url('/rooms')) ?>">Cancelar</a>
        <button class="button primary" type="submit">Actualizar</button>
    </div>
</form>
