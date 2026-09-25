<?php
declare(strict_types=1);
namespace App\Repository;
use PDO;
final class DoctorRepository
{
    public function __construct(private PDO $pdo)
    { 
    }
    public function search(string $term = '', string $status = '', ?int $page = null, ?int $perPage = null): array
    {
        $paginated = $page !== null || $perPage !== null;
        $page ??= 1;
        $perPage ??= 10;
        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $offset = ($page - 1) * $perPage;
        $conditions = [];
        $params = [];

        if ($term !== '') {
            $conditions[] = '(license_number LIKE :license_term
                OR first_name LIKE :first_name_term
                OR last_name LIKE :last_name_term)';
            $searchTerm = '%' . $term . '%';
            $params['license_term'] = $searchTerm;
            $params['first_name_term'] = $searchTerm;
            $params['last_name_term'] = $searchTerm;
        }
        if (in_array($status, ['0', '1'], true)) {
            $conditions[] = 'active = :status';
            $params['status'] = (int) $status;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $countStatement = $this->pdo->prepare("SELECT COUNT(*) FROM doctors{$where}");
        foreach ($params as $name => $value) {
            $countStatement->bindValue(':' . $name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $countStatement->execute();
        $total = (int) $countStatement->fetchColumn();

        $statement = $this->pdo->prepare(
            "SELECT id, license_number, first_name, last_name, specialty, active
             FROM doctors{$where}
             ORDER BY last_name, first_name
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $name => $value) {
            $statement->bindValue(':' . $name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        $items = $statement->fetchAll();

        return $paginated ? ['items' => $items, 'total' => $total] : $items;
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