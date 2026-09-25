<?php
declare(strict_types=1);
namespace App\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
use App\Repository\DoctorRepository;
use DateTimeImmutable;
use PDOException;
final class DoctorController
{
    public function __construct(private DoctorRepository $doctors, private ?\App\Repository\AuditLogRepository $auditLogs = null)
    {
    }
    public function index(): void
    {
        Auth::requireLogin();
        $term = trim((string) ($_GET['q'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));
        $perPage = 5;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $result = $this->doctors->search($term, $status, $page, $perPage);
        $total = $result['total'];
        View::render('doctors/index', [
            'title' => 'Medicos',
            'doctors' => $result['items'],
            'term' => $term,
            'status' => $status,
            'page' => $page,
            'total' => $total,
            'totalPages' => $total > 0 ? (int) ceil($total / $perPage) : 1,
        ]);
    }
    public function create(): void
    {
        Auth::requireLogin();
        View::render('doctors/create', [
            'title' => 'Registrar médico',
            'data' => [],
            'errors' => [],
        ]);
    }
     public function store(): void
    {
        Auth::requireLogin();
        Csrf::requireValid($_POST['_token'] ?? null);
        $data = [
            'license_number' => strtoupper(trim((string) ($_POST['license_number'] ?? ''))),
            'first_name' => trim((string) ($_POST['first_name'] ?? '')),
            'last_name' => trim((string) ($_POST['last_name'] ?? '')),
            'specialty' => trim((string) ($_POST['speciality'] ?? '')),
            'active' => strtoupper(trim((string) ($_POST['active'] ?? ''))),
           
        ];
        $errors = $this->validate($data);
        if ($errors !== []) {
            View::render('doctors/create', compact('data', 'errors') + ['title' => 'Registrar médico']);
            return;
        }
        try {
            $this->doctors->create($data);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors['license_number'] = 'Ya existe un médico con ese número de licencia.';
                View::render('doctors/create', compact('data', 'errors') + ['title' => 'Registrar médico']);
                return;
            }
            throw $exception;
        }
        flash('success', 'Médico registrado correctamente.');
        redirect('/doctors');
    }
    private function validate(array $data): array
    {
        $errors = [];
        if (!preg_match('/^[A-Z0-9-]{3,40}$/', $data['license_number'])) {
            $errors['license_number'] = 'La licencia debe tener entre 3 y 40 letras, números o guiones.';
        }
        if (mb_strlen($data['first_name']) < 2 || mb_strlen($data['first_name']) > 80) {
            $errors['first_name'] = 'Ingrese nombres de 2 a 80 caracteres.';
        }
        if (mb_strlen($data['last_name']) < 2 || mb_strlen($data['last_name']) > 80) {
            $errors['last_name'] = 'Ingrese apellidos de 2 a 80 caracteres.';
        }
        if ($data['specialty'] === '') {
            $errors['speciality'] = 'Seleccione una especialidad.';
        }
        if (!in_array($data['active'], ['0', '1'], true)) {
            $errors['active'] = 'Seleccione un estado válido.';
        }
        return $errors;
    }
    public function edit(int $id): void
    {
        Auth::requireLogin();
        $doctor = $this->doctors->findById($id);
        if ($doctor === null) {
            http_response_code(404);
            echo 'Médico no encontrado.';
            return;
        }
        View::render('doctors/edit', [
            'title' => 'Editar médico',
            'data' => $doctor,
            'errors' => [],
        ]);
    }
    public function update(int $id): void
    {
        Auth::requireLogin();
        Csrf::requireValid($_POST['_token'] ?? null);
        $doctor = $this->doctors->findById($id);
        if ($doctor === null) {
            http_response_code(404);
            echo 'Médico no encontrado.';
            return;
        }
        $data = [
            'license_number' => strtoupper(trim((string) ($_POST['license_number'] ?? ''))),
            'first_name' => trim((string) ($_POST['first_name'] ?? '')),
            'last_name' => trim((string) ($_POST['last_name'] ?? '')),
            'specialty' => trim((string) ($_POST['speciality'] ?? '')),
            'active' => strtoupper(trim((string) ($_POST['active'] ?? ''))),
        ];
        $errors = $this->validate($data);
        if ($errors !== []) {
            View::render('doctors/edit',[
                'data' => $data,
                'errors' => $errors,
                'title' => 'Editar médico',
            ]);
            return;
        }
        try {
            $this->doctors->update($id, $data);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors['license_number'] = 'Ya existe un médico con ese número de licencia.';
                
                View::render('doctors/edit',[
                    'data' => $data,
                    'errors' => $errors,
                    'title' => 'Editar médico',
                ]);
                return;
            }
            throw $exception;
        }
        flash('success', 'Médico actualizado correctamente.');
        redirect('/doctors');
    }
    public function delete(int $id): void
    {
        Auth::requireLogin();
        Csrf::requireValid($_POST['_token'] ?? null);
        $doctor = $this->doctors->findById($id);
        if ($doctor === null) {
            http_response_code(404);
            echo 'Médico no encontrado.';
            return;
        }
        try {
            $this->doctors->delete($id);
            flash('success', 'Médico eliminado correctamente.');
            redirect('/doctors');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                flash('error', 'No se puede eliminar el médico porque tiene citas asociadas.');
            }
           redirect('/doctors');
            return;
        }
        throw new $exception;
        
    }
}   