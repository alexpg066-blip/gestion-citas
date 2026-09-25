<?php
declare(strict_types=1);
namespace App\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
use App\Repository\UserRepository;
use App\Repository\doctorRepository;
use App\Repository\AuditLogRepository;
use PDOException;
final class UserController
{
 public function __construct(private UserRepository $users, private doctorRepository $doctors, private AuditLogRepository $auditLogs)
 {
 }
 public function index(): void
 {
 Auth::requireRole(Auth::ROLE_ADMIN);
 View::render('users/index', ['title' => 'Usuarios', 'users' => $this->users->all()]);
 }
 public function create(): void
 {
 Auth::requireRole(Auth::ROLE_ADMIN);
 View::render('users/create', [
 'title' => 'Crear usuario', 'doctors' => $this->doctors->active(),
 'data' => ['role' => Auth::ROLE_RECEPTIONIST, 'active' => '1'], 'errors' => [],
 ]);
 }
 public function store(): void
 {
 Auth::requireRole(Auth::ROLE_ADMIN);
 Csrf::requireValid($_POST['_token'] ?? null);
 $data = [
 'name' => trim((string) ($_POST['name'] ?? '')),
 'email' => mb_strtolower(trim((string) ($_POST['email'] ?? ''))),
 'password' => (string) ($_POST['password'] ?? ''),
 'role' => trim((string) ($_POST['role'] ?? '')),
 'doctor_id' => (int) ($_POST['doctor_id'] ?? 0),
 'active' => isset($_POST['active']) ? 1 : 0,
 ];
 $errors = $this->validate($data);
 if ($errors !== []) {
 $this->renderCreate($data, $errors);
 return;
 }
 try {
 $userId = $this->users->create([
 'name' => $data['name'], 'email' => $data['email'],
 'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
 'role' => $data['role'], 'doctor_id' => $data['doctor_id'] ?: null, 'active' => $data['active'],
 ]);
 $this->auditLogs->record(Auth::id(), 'user_created', 'user', $userId);
 } catch (PDOException $exception) {
 if ($exception->getCode() === '23000') {
 $errors['email'] = 'Ya existe un usuario con ese correo.';
 $this->renderCreate($data, $errors);
 return;
 }
 throw $exception;
 }
 flash('success', 'Usuario creado correctamente.');
 redirect('/users');
 }
 public function toggle(string $id): void
 {
 Auth::requireRole(Auth::ROLE_ADMIN);
 Csrf::requireValid($_POST['_token'] ?? null);
 $userId = (int) $id;
 if ($userId === Auth::id()) {
 flash('error', 'No puede desactivar su propia cuenta.');
 redirect('/users');
 }
 $users = $this->users->all();
 foreach ($users as $user) {
 if ((int) $user['id'] === $userId) {
 $this->users->setActive($userId, !(bool) $user['active']);
 $this->auditLogs->record(Auth::id(), $user['active'] ? 'user_deactivated' : 'user_activated', 'user', $userId);
 flash('success', 'Estado del usuario actualizado.');
 redirect('/users');
 }
 }
 flash('error', 'Usuario no encontrado.');
 redirect('/users');
 }
 private function renderCreate(array $data, array $errors): void
 {
 View::render('users/create', [
 'title' => 'Crear usuario', 'doctors' => $this->doctors->active(),
 'data' => $data, 'errors' => $errors,
 ]);
 }
 private function validate(array $data): array
 {
 $errors = [];
 if (mb_strlen($data['name']) < 2 || mb_strlen($data['name']) > 100) {
 $errors['name'] = 'Ingrese un nombre de 2 a 100 caracteres.';
 }
 if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
 $errors['email'] = 'Ingrese un correo válido.';
 } elseif ($this->users->emailExists($data['email'])) {
 $errors['email'] = 'Ya existe un usuario con ese correo.';
 }
 if (mb_strlen($data['password']) < 8) {
 $errors['password'] = 'La contraseña debe tener al menos 8 caracteres.';
 }
 if (!in_array($data['role'], Auth::roles(), true)) {
 $errors['role'] = 'Seleccione un rol válido.';
 }
 if ($data['role'] === Auth::ROLE_DOCTOR) {
 if ($data['doctor_id'] <= 0 || $this->doctors->findActive($data['doctor_id']) === null) {
 $errors['doctor_id'] = 'Seleccione un médico activo para la cuenta.';
 } elseif ($this->users->doctorLinked($data['doctor_id'])) {
 $errors['doctor_id'] = 'Ese médico ya tiene una cuenta vinculada.';
 }
 } else {
 $data['doctor_id'] = 0;
 }
 return $errors;
 }
}
