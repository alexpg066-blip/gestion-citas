USE citas;

-- Ampliar temporalmente el ENUM para aceptar el rol legado durante la conversión.
ALTER TABLE users
    MODIFY COLUMN role ENUM('admin','employee','receptionist','doctor') NOT NULL DEFAULT 'receptionist';
UPDATE users SET role = 'receptionist' WHERE role = 'employee';
ALTER TABLE users
    MODIFY COLUMN role ENUM('admin','receptionist','doctor') NOT NULL DEFAULT 'receptionist';
ALTER TABLE users
    ADD COLUMN doctor_id BIGINT UNSIGNED NULL AFTER role,
    ADD CONSTRAINT fk_users_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id);

ALTER TABLE appointments
    MODIFY COLUMN status ENUM('scheduled','confirmed','completed','cancelled','no_show')
    NOT NULL DEFAULT 'scheduled';
ALTER TABLE appointments
    ADD COLUMN confirmed_by BIGINT UNSIGNED NULL AFTER completed_at,
    ADD COLUMN confirmed_at DATETIME NULL AFTER confirmed_by,
    ADD COLUMN no_show_by BIGINT UNSIGNED NULL AFTER confirmed_at,
    ADD COLUMN no_show_at DATETIME NULL AFTER no_show_by,
    ADD CONSTRAINT fk_appointments_confirmed_by FOREIGN KEY (confirmed_by) REFERENCES users(id),
    ADD CONSTRAINT fk_appointments_no_show_by FOREIGN KEY (no_show_by) REFERENCES users(id);
