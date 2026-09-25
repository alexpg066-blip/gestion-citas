USE citas;

CREATE TABLE IF NOT EXISTS audit_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NULL,
 action VARCHAR(100) NOT NULL,
 record_type VARCHAR(80) NULL,
 record_id BIGINT UNSIGNED NULL,
 ip_address VARCHAR(45) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_audit_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_audit_logs_user_created (user_id, created_at),
 INDEX idx_audit_logs_record (record_type, record_id),
 INDEX idx_audit_logs_created (created_at)
) ENGINE=InnoDB;