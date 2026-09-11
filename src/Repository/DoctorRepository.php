<?php
declare(strict_types=1);
namespace App\Repository;
use PDO;
final class DoctorRepository
{
    public function __construct(private PDO $pdo)
    { 
    }
    public function search(string $term = '', string $status = ''): array
    {
        if ($term === '' && $status === '') {
            return $this->pdo->query(
                'SELECT id, license_number, first_name, last_name, specialty, active
                 FROM doctors
                 ORDER BY last_name, first_name
                 LIMIT 100'
            )->fetchAll();
        }

        if ($status !== '' && $term === '') {
            return $this->pdo->query(
                'SELECT id, license_number, first_name, last_name, specialty, active
                 FROM doctors
                 WHERE active = ' . (int) $status . '
                 ORDER BY last_name, first_name
                 LIMIT 100'
            )->fetchAll();
        }

        if ($status === '' && $term !== '') {
            return $this->searchByTerm($term);
        }
        if ($status !== '' && $term !== '') {
            return $this->searchByTermAndStatus($term, (int) $status);
        }

        return $this->searchByTermAndStatus($term, (int) $status);
    }

    public function searchByTerm(string $term): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, license_number, first_name, last_name, specialty, active
             FROM doctors
             WHERE license_number LIKE :license_term
                OR first_name LIKE :first_name_term
                OR last_name LIKE :last_name_term
             ORDER BY last_name, first_name
             LIMIT 100'
        );

        $searchTerm = '%' . $term . '%';
        $statement->execute([
            'license_term' => $searchTerm,
            'first_name_term' => $searchTerm,
            'last_name_term' => $searchTerm,
        ]);

        return $statement->fetchAll();
    }

    public function searchByTermAndStatus(string $term, int $status): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, license_number, first_name, last_name, specialty, active
             FROM doctors
             WHERE active = :status
               AND (
                   license_number LIKE :license_term
                   OR first_name LIKE :first_name_term
                   OR last_name LIKE :last_name_term
               )
             ORDER BY last_name, first_name
             LIMIT 100'
        );

        $searchTerm = '%' . $term . '%';
        $statement->execute([
            'status' => $status,
            'license_term' => $searchTerm,
            'first_name_term' => $searchTerm,
            'last_name_term' => $searchTerm,
        ]);

        return $statement->fetchAll();
    }

    public function active(): array
    {
        return $this->pdo->query(
            'SELECT id, license_number, first_name, last_name, specialty
             FROM doctors
             WHERE active = 1
             ORDER BY first_name, last_name'
        )->fetchAll();
    }
    public function create(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO doctors
             (license_number, first_name, last_name, specialty, active)
             VALUES
             (:license_number, :first_name, :last_name, :specialty, :active)'
        );
        $statement->execute($data);
        return (int) $this->pdo->lastInsertId();
    }
    public function findActive(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, license_number, first_name, last_name, specialty
             FROM doctors WHERE id = :id AND active = 1 LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $doctor = $statement->fetch();
        return $doctor === false ? null : $doctor;
    }
    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, license_number, first_name, last_name, specialty, active
             FROM doctors WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $doctor = $statement->fetch();
        return $doctor === false ? null : $doctor;
    }
    public function update(int $id, array $data): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE doctors SET
             license_number = :license_number,
             first_name = :first_name,
             last_name = :last_name,
             specialty = :specialty,
             active = :active
             WHERE id = :id'
        );
        return $statement->execute([
            'id' => $id,
            'license_number' => $data['license_number'],
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'specialty' => $data['specialty'],
            'active' => $data['active'],
        ]);
    }
    public function delete(int $id): bool
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM doctors WHERE id = :id'
        );
        return $statement->execute([
            'id' => $id
        ]);
    }
}