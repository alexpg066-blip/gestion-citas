<section class="page-header"><div><h1>Crear usuario</h1><p>Registre una cuenta con permisos definidos por rol.</p></div></section>
<form class="form-grid panel" method="post" action="<?= e(url('/users')) ?>">
 <?= csrf_field() ?>
 <label>Nombre<input name="name" value="<?= e($data['name'] ?? '') ?>" required><?= isset($errors['name']) ? '<small class="error-text">' . e($errors['name']) . '</small>' : '' ?></label>
 <label>Correo electrónico<input type="email" name="email" value="<?= e($data['email'] ?? '') ?>" required><?= isset($errors['email']) ? '<small class="error-text">' . e($errors['email']) . '</small>' : '' ?></label>
 <label>Contraseña<input type="password" name="password" required minlength="8"><?= isset($errors['password']) ? '<small class="error-text">' . e($errors['password']) . '</small>' : '' ?></label>
 <label>Rol<select name="role" required>
  <?php foreach ([App\Core\Auth::ROLE_ADMIN => 'Administrador', App\Core\Auth::ROLE_RECEPTIONIST => 'Recepcionista', App\Core\Auth::ROLE_DOCTOR => 'Médico'] as $role => $label): ?>
   <option value="<?= e($role) ?>" <?= ($data['role'] ?? '') === $role ? 'selected' : '' ?>><?= e($label) ?></option>
  <?php endforeach; ?>
 </select><?= isset($errors['role']) ? '<small class="error-text">' . e($errors['role']) . '</small>' : '' ?></label>
 <label>Médico vinculado<select name="doctor_id"><option value="0">No aplica</option>
  <?php foreach ($doctors as $doctor): ?><option value="<?= e($doctor['id']) ?>" <?= (int) ($data['doctor_id'] ?? 0) === (int) $doctor['id'] ? 'selected' : '' ?>><?= e($doctor['first_name'] . ' ' . $doctor['last_name']) ?></option><?php endforeach; ?>
 </select><?= isset($errors['doctor_id']) ? '<small class="error-text">' . e($errors['doctor_id']) . '</small>' : '' ?></label>
 <label class="checkbox"><input type="checkbox" name="active" value="1" <?= !empty($data['active']) ? 'checked' : '' ?>> Cuenta activa</label>
 <div class="actions"><a class="button secondary" href="<?= e(url('/users')) ?>">Cancelar</a><button class="button primary" type="submit">Crear usuario</button></div>
</form>
