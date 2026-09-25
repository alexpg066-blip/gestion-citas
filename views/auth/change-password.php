<section class="auth-card">
    <h1>Cambiar contraseña</h1>
    <p>Actualice su contraseña actual para mantener la cuenta protegida.</p>

    <form method="post" action="<?= e(url('/account/password')) ?>" novalidate>
        <?= csrf_field() ?>

        <label for="current_password">Contraseña actual</label>
        <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
        <?php if (isset($errors['current_password'])): ?>
            <small class="field-error"><?= e($errors['current_password']) ?></small>
        <?php endif; ?>

        <label for="new_password">Nueva contraseña</label>
        <input id="new_password" name="new_password" type="password" autocomplete="new-password" required>
        <?php if (isset($errors['new_password'])): ?>
            <small class="field-error"><?= e($errors['new_password']) ?></small>
        <?php endif; ?>

        <label for="confirm_password">Confirmar nueva contraseña</label>
        <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required>
        <?php if (isset($errors['confirm_password'])): ?>
            <small class="field-error"><?= e($errors['confirm_password']) ?></small>
        <?php endif; ?>

        <p class="help">La contraseña debe tener al menos 8 caracteres, incluir mayúsculas, minúsculas, número y símbolo.</p>

        <button class="button primary" type="submit">Actualizar contraseña</button>
    </form>
</section>
