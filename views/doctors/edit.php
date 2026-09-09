<form class="panel form-grid"
method ="POST"
action="<?= e(url('/doctors/' . $data['id'])) ?>"
novalidate
>
<?= csrf_field() ?>

<!-- <label for="license_number">Número de licencia</label>
<select id="license_number" name="license_number"required>
    <option> value="">Seleccione un número de licencia</option>
</select> -->

<label for="license_number">Número de licencia</label>
<input id="license_number" name="license_number" value="<?= e($data['license_number']?? "") ?>" required>

<label for="first_name">Nombres</label>
<input id="first_name" name="first_name" value="<?= e($data['first_name']?? "") ?>" required>

<label for="last_name">Apellidos</label>
<input id="last_name" name="last_name" value="<?= e($data['last_name']?? "") ?>" required>

<label for="speciality">Especialidad</label>
<select id="speciality" name="speciality" required>
    <option value="">Seleccione una especialidad</option>
    <option value="Odontologia general" <?= isset($data['specialty']) && $data['specialty'] === 'Odontologia general' ? 'selected' : '' ?>>Odontologia general</option>
    <option value="Ortodoncia" <?= isset($data['specialty']) && $data['specialty'] === 'Ortodoncia' ? 'selected' : '' ?>>Ortodoncia</option>
    <option value="Endodoncia" <?= isset($data['specialty']) && $data['specialty'] === 'Endodoncia' ? 'selected' : '' ?>>Endodoncia</option>
</select>

<label for="active">Estado</label>
<select id="active" name="active" required>
    <option value="">Seleccione un estado</option>
    <option value="1" <?= isset($data['active']) && $data['active'] == 1 ? 'selected' : '' ?>>Activo</option>
    <option value="0" <?= isset($data['active']) && $data['active'] == 0 ? 'selected' : '' ?>>Inactivo</option>
</select>

<a class="button secondary" href="<?= e(url('/doctors')) ?>">Cancelar</a>
<button class="button primary" type="submit">Actualizar</button>
</form>