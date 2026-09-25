<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
use App\Repository\RoomRepository;
use PDOException;

final class RoomController
{
    public function __construct(private RoomRepository $rooms)
    {
    }

    public function index(): void
    {
        Auth::requireLogin();

        $term = trim((string) ($_GET['q'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));

        View::render('rooms/index', [
            'title' => 'Consultorios',
            'rooms' => $this->rooms->search($term, $status),
            'term' => $term,
            'status' => $status,
        ]);
    }

    public function create(): void
    {
        Auth::requireLogin();

        View::render('rooms/create', [
            'title' => 'Registrar consultorio',
            'data' => [],
            'errors' => [],
        ]);
    }

    public function store(): void
    {
        Auth::requireLogin();
        Csrf::requireValid($_POST['_token'] ?? null);

        $data = [
            'code' => strtoupper(trim((string) ($_POST['code'] ?? ''))),
            'name' => trim((string) ($_POST['name'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'active' => strtoupper(trim((string) ($_POST['active'] ?? ''))),
        ];

        $errors = $this->validate($data);
        if ($errors !== []) {
            View::render('rooms/create', compact('data', 'errors') + ['title' => 'Registrar consultorio']);
            return;
        }

        try {
            $this->rooms->create($data);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors['code'] = 'Ya existe un consultorio con ese número.';
                View::render('rooms/create', compact('data', 'errors') + ['title' => 'Registrar consultorio']);
                return;
            }
            throw $exception;
        }

        flash('success', 'Consultorio registrado correctamente.');
        redirect('/rooms');
    }

    public function edit(int $id): void
    {
        Auth::requireLogin();

        $room = $this->rooms->findById($id);
        if ($room === null) {
            http_response_code(404);
            echo 'Consultorio no encontrado.';
            return;
        }

        View::render('rooms/edit', [
            'title' => 'Editar consultorio',
            'data' => $room,
            'errors' => [],
        ]);
    }

    public function update(int $id): void
    {
        Auth::requireLogin();
        Csrf::requireValid($_POST['_token'] ?? null);

        $room = $this->rooms->findById($id);
        if ($room === null) {
            http_response_code(404);
            echo 'Consultorio no encontrado.';
            return;
        }

        $data = [
            'code' => strtoupper(trim((string) ($_POST['code'] ?? ''))),
            'name' => trim((string) ($_POST['name'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'active' => strtoupper(trim((string) ($_POST['active'] ?? ''))),
        ];

        $errors = $this->validate($data);
        if ($errors !== []) {
            View::render('rooms/edit', [
                'title' => 'Editar consultorio',
                'data' => $data,
                'errors' => $errors,
            ]);
            return;
        }

        try {
            $this->rooms->update($id, $data);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors['code'] = 'Ya existe otro consultorio con ese número.';
                View::render('rooms/edit', [
                    'title' => 'Editar consultorio',
                    'data' => $data,
                    'errors' => $errors,
                ]);
                return;
            }
            throw $exception;
        }

        flash('success', 'Consultorio actualizado correctamente.');
        redirect('/rooms');
    }

    public function toggleStatus(int $id): void
    {
        Auth::requireLogin();
        Csrf::requireValid($_POST['_token'] ?? null);

        $room = $this->rooms->findById($id);
        if ($room === null) {
            http_response_code(404);
            echo 'Consultorio no encontrado.';
            return;
        }

        $newStatus = ((int) ($room['active'] ?? 0) === 1) ? 0 : 1;
        $this->rooms->toggleStatus($id, $newStatus);

        flash('success', $newStatus === 1 ? 'Consultorio activado correctamente.' : 'Consultorio inactivado correctamente.');
        redirect('/rooms');
    }

    private function validate(array $data): array
    {
        $errors = [];

        if (!preg_match('/^[A-Z0-9-]{2,20}$/', $data['code'])) {
            $errors['code'] = 'El número del consultorio debe tener entre 2 y 20 letras, números o guiones.';
        }

        if (mb_strlen($data['name']) < 2 || mb_strlen($data['name']) > 100) {
            $errors['name'] = 'El nombre debe tener entre 2 y 100 caracteres.';
        }

        if (mb_strlen($data['description']) < 3 || mb_strlen($data['description']) > 255) {
            $errors['description'] = 'La descripción debe tener entre 3 y 255 caracteres.';
        }

        if (!in_array($data['active'], ['0', '1'], true)) {
            $errors['active'] = 'Seleccione un estado válido.';
        }

        return $errors;
    }
}
