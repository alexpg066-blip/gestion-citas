<?php
declare(strict_types=1);
namespace App\Repository;
use PDO;
final class AuditLogRepository
{
 public function __construct(private PDO $pdo)
 {
 }
 public function record(
  ?int $userId,
  string $action,
  ?string $recordType = null,
  ?int $recordId = null,
  ?string $ipAddress = null
 ): void {
  $ipAddress ??= $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
  if (filter_var($ipAddress, FILTER_VALIDATE_IP) === false) {
   $ipAddress = '0.0.0.0';
  }
  $statement = $this->pdo->prepare(
   'INSERT INTO audit_logs (user_id, action, record_type, record_id, ip_address)
    VALUES (:user_id, :action, :record_type, :record_id, :ip_address)'
  );
  $statement->execute([
   'user_id' => $userId,
   'action' => $action,
   'record_type' => $recordType,
   'record_id' => $recordId,
   'ip_address' => $ipAddress,
  ]);
 }
}