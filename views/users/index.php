<section class="page-header">
 <div><h1>Usuarios</h1><p>Administre cuentas y roles del sistema.</p></div>
 <a class="button primary" href="<?= e(url('/users/create')) ?>">Nuevo usuario</a>
</section>
<div class="table-wrap">
 <table>
  <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Médico vinculado</th><th>Estado</th><th>Acción</th></tr></thead>
  <tbody>
  <?php foreach ($users as $user): ?>
   <tr>
    <td><?= e($user['name']) ?></td>
    <td><?= e($user['email']) ?></td>
    <td><?= e(App\Core\Auth::roleLabel($user['role'])) ?></td>
    <td><?= e($user['doctor_first_name'] ? $user['doctor_first_name'] . ' ' . $user['doctor_last_name'] : 'No aplica') ?></td>
    <td><?= e((bool) $user['active'] ? 'Activo' : 'Inactivo') ?></td>
    <td>
     <?php if ((int) $user['id'] !== (int) App\Core\Auth::id()): ?>
     <form method="post" action="<?= e(url('/users/' . $user['id'] . '/toggle')) ?>">
      <?= csrf_field() ?><button class="button secondary" type="submit"><?= $user['active'] ? 'Desactivar' : 'Activar' ?></button>
     </form>
     <?php else: ?>Cuenta actual<?php endif; ?>
    </td>
   </tr>
  <?php endforeach; ?>
  </tbody>
 </table>
</div>
