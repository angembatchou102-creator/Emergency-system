CREATE DATABASE IF NOT EXISTS emergency_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE emergency_system;

DROP TABLE IF EXISTS consultations;
DROP TABLE IF EXISTS triage_records;
DROP TABLE IF EXISTS beds;
DROP TABLE IF EXISTS patients;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(80) NOT NULL,
    email VARCHAR(180) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('Receptionist', 'Triage Nurse', 'Emergency Doctor', 'System Administrator') NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE patients (
    patient_id VARCHAR(40) NOT NULL,
    full_name VARCHAR(160) NOT NULL,
    age INT UNSIGNED NOT NULL,
    gender ENUM('Male', 'Female', 'Other') NOT NULL,
    next_of_kin VARCHAR(160) DEFAULT NULL,
    emergency_contact VARCHAR(120) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (patient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE triage_records (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    patient_id VARCHAR(40) NOT NULL,
    blood_pressure VARCHAR(20) NOT NULL,
    heart_rate INT NOT NULL,
    respiratory_rate INT NOT NULL,
    oxygen_saturation INT NOT NULL,
    temperature DECIMAL(4,1) NOT NULL,
    gcs_score INT NOT NULL,
    esi_priority TINYINT UNSIGNED NOT NULL,
    triaged_by INT UNSIGNED NOT NULL,
    triaged_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_triage_patient (patient_id),
    KEY idx_triage_priority (esi_priority),
    KEY idx_triage_by (triaged_by),
    CONSTRAINT fk_triage_patient FOREIGN KEY (patient_id) REFERENCES patients(patient_id) ON DELETE CASCADE,
    CONSTRAINT fk_triage_user FOREIGN KEY (triaged_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE beds (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    bed_number VARCHAR(30) NOT NULL,
    status ENUM('available', 'occupied', 'reserved', 'cleaning') NOT NULL DEFAULT 'available',
    assigned_patient_id VARCHAR(40) DEFAULT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_bed_number (bed_number),
    KEY idx_bed_patient (assigned_patient_id),
    KEY idx_bed_status (status),
    CONSTRAINT fk_bed_patient FOREIGN KEY (assigned_patient_id) REFERENCES patients(patient_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE consultations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    patient_id VARCHAR(40) NOT NULL,
    doctor_id INT UNSIGNED NOT NULL,
    clinical_notes TEXT NOT NULL,
    prescriptions TEXT DEFAULT NULL,
    lab_orders TEXT DEFAULT NULL,
    disposition ENUM('Admit to Ward', 'Transfer to ICU', 'Discharge') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_consult_patient (patient_id),
    KEY idx_consult_doctor (doctor_id),
    KEY idx_consult_date (created_at),
    CONSTRAINT fk_consult_patient FOREIGN KEY (patient_id) REFERENCES patients(patient_id) ON DELETE CASCADE,
    CONSTRAINT fk_consult_doctor FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (username, email, password_hash, role, is_active, created_at) VALUES
('admin', 'admin@hospital.local', '$2y$10$demoAdminHashPwRr0WZh0HYK95JvNbpl6Y0wvu', 'System Administrator', 1, NOW()),
('triage_nurse', 'triage@hospital.local', '$2y$10$demoTriageHashG2lO.xM0d9pO7QF.0v3SGJ9XKQ4K68Cw8yU8os3W6G2', 'Triage Nurse', 1, NOW()),
('doctor', 'doctor@hospital.local', '$2y$10$demoDoctorHash8hVfAR1cB0vLr4P4i3m2V5jS6xr0UuW', 'Emergency Doctor', 1, NOW()),
('reception', 'reception@hospital.local', '$2y$10$demoReceptionHashdM9IuBKrF5lQ8TnqH2bxxPXVf3K6pS0nQb4u', 'Receptionist', 1, NOW());

INSERT INTO patients (patient_id, full_name, age, gender, next_of_kin, emergency_contact, created_at) VALUES
('PAT-20260810-1001', 'Aisha Khan', 32, 'Female', 'Hassan Khan', '+254712345678', NOW()),
('PAT-20260810-1002', 'Michael Odhiambo', 46, 'Male', 'Grace Odhiambo', '+254723456789', NOW()),
('PAT-20260810-1003', 'Joy Njeri', 19, 'Female', 'Jane Njeri', '+254734567890', NOW());

INSERT INTO triage_records (patient_id, blood_pressure, heart_rate, respiratory_rate, oxygen_saturation, temperature, gcs_score, esi_priority, triaged_by, triaged_at) VALUES
('PAT-20260810-1001', '128/82', 92, 18, 97, 36.8, 15, 3, 2, NOW()),
('PAT-20260810-1002', '88/58', 138, 30, 89, 38.9, 11, 1, 2, NOW()),
('PAT-20260810-1003', '110/70', 104, 22, 95, 37.4, 15, 2, 2, NOW());

INSERT INTO beds (bed_number, status, assigned_patient_id, updated_at) VALUES
('BED-01', 'occupied', 'PAT-20260810-1001', NOW()),
('BED-02', 'available', NULL, NOW()),
('BED-03', 'reserved', NULL, NOW()),
('BED-04', 'occupied', 'PAT-20260810-1002', NOW()),
('BED-05', 'available', NULL, NOW()),
('BED-06', 'cleaning', NULL, NOW()),
('BED-07', 'available', NULL, NOW()),
('BED-08', 'available', NULL, NOW());

INSERT INTO consultations (patient_id, doctor_id, clinical_notes, prescriptions, lab_orders, disposition, created_at) VALUES
('PAT-20260810-1001', 3, 'Stable patient with mild dehydration. Rehydration therapy administered and advised for observation.', 'ORS sachets, 1L IV fluids', 'CBC, CMP', 'Discharge', NOW()),
('PAT-20260810-1002', 3, 'Critical patient with hypotension and hypoxia. Immediate interventions started and transferred for ICU review.', 'Oxygen therapy, norepinephrine support', 'ABG, Troponin, ECG', 'Transfer to ICU', NOW());
