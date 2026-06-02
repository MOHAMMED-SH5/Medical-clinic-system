-- ============================================================
-- smart_clinic – Complete Setup (All Tables + Roles excl. Insurance)
-- phpMyAdmin → SQL → Run
-- Password for ALL accounts: admin1234
-- ============================================================

CREATE DATABASE IF NOT EXISTS smart_clinic CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_clinic;

-- ── TABLES ───────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS users (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(150) NOT NULL,
    email      VARCHAR(180) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('admin','doctor','patient','receptionist','pharmacy') NOT NULL DEFAULT 'patient',
    is_active  TINYINT(1)   NOT NULL DEFAULT 1,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE users ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1;

CREATE TABLE IF NOT EXISTS doctor_profiles (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL UNIQUE,
    specialization   VARCHAR(120) NOT NULL DEFAULT '',
    phone            VARCHAR(25)  NOT NULL DEFAULT '',
    bio              TEXT,
    license_number   VARCHAR(60)  NOT NULL DEFAULT '',
    experience_years TINYINT UNSIGNED NOT NULL DEFAULT 0,
    consultation_fee DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    available_days   VARCHAR(100) NOT NULL DEFAULT '',
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS patient_profiles (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id                 INT UNSIGNED NOT NULL UNIQUE,
    date_of_birth           DATE         DEFAULT NULL,
    gender                  ENUM('male','female','other') DEFAULT NULL,
    blood_type              ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') DEFAULT NULL,
    phone                   VARCHAR(25)  NOT NULL DEFAULT '',
    address                 VARCHAR(255) NOT NULL DEFAULT '',
    emergency_contact_name  VARCHAR(120) NOT NULL DEFAULT '',
    emergency_contact_phone VARCHAR(25)  NOT NULL DEFAULT '',
    allergies               TEXT,
    chronic_conditions      TEXT,
    created_at              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appointments (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id       INT UNSIGNED NOT NULL,
    doctor_id        INT UNSIGNED NOT NULL,
    appointment_date DATE         NOT NULL,
    time_slot        VARCHAR(20)  NOT NULL,
    status           ENUM('pending','confirmed','completed','cancelled','no_show') NOT NULL DEFAULT 'pending',
    reason           VARCHAR(255) NOT NULL DEFAULT '',
    doctor_notes     TEXT,
    created_by       INT UNSIGNED DEFAULT NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id)  REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_date   (appointment_date),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS patient_behavior_scores (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id   INT UNSIGNED NOT NULL UNIQUE,
    no_show_rate DECIMAL(5,4) NOT NULL DEFAULT 0,
    cancel_rate  DECIMAL(5,4) NOT NULL DEFAULT 0,
    total_booked INT UNSIGNED NOT NULL DEFAULT 0,
    risk_label   ENUM('low','medium','high') NOT NULL DEFAULT 'low',
    tags         VARCHAR(255) NOT NULL DEFAULT '',
    updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS medications (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(150) NOT NULL,
    generic_name   VARCHAR(150) NOT NULL DEFAULT '',
    category       VARCHAR(80)  NOT NULL DEFAULT '',
    unit           ENUM('tablet','capsule','syrup','injection','cream','drops','sachet') NOT NULL DEFAULT 'tablet',
    stock_quantity INT UNSIGNED NOT NULL DEFAULT 0,
    reorder_level  INT UNSIGNED NOT NULL DEFAULT 10,
    unit_price     DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    description    VARCHAR(255) NOT NULL DEFAULT '',
    is_active      TINYINT(1)   NOT NULL DEFAULT 1,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS prescriptions (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id    INT UNSIGNED NOT NULL,
    doctor_id     INT UNSIGNED NOT NULL,
    medication_id INT UNSIGNED NOT NULL,
    dosage        VARCHAR(80)  NOT NULL DEFAULT '',
    frequency     VARCHAR(80)  NOT NULL DEFAULT '',
    quantity      INT UNSIGNED NOT NULL DEFAULT 1,
    status        ENUM('pending','dispensed','cancelled') NOT NULL DEFAULT 'pending',
    dispensed_by  INT UNSIGNED DEFAULT NULL,
    dispensed_at  DATETIME     DEFAULT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id)    REFERENCES users(id)       ON DELETE CASCADE,
    FOREIGN KEY (doctor_id)     REFERENCES users(id)       ON DELETE CASCADE,
    FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE,
    FOREIGN KEY (dispensed_by)  REFERENCES users(id)       ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS patient_behavior_scores (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id   INT UNSIGNED NOT NULL UNIQUE,
    no_show_rate DECIMAL(5,4) NOT NULL DEFAULT 0.0000,
    cancel_rate  DECIMAL(5,4) NOT NULL DEFAULT 0.0000,
    total_booked INT UNSIGNED NOT NULL DEFAULT 0,
    risk_label   ENUM('low','medium','high') NOT NULL DEFAULT 'low',
    tags         VARCHAR(255) NOT NULL DEFAULT '',
    updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── USERS (password: admin1234) ──────────────────────────────

INSERT INTO users (name, email, password, role, is_active) VALUES
('System Admin',    'admin@gmail.com',          '$2y$10$d4AsXG/RleWWBwSN5rNcPeNF90ShyHzP4mqN1VdPXsgy0ned/Eup.', 'admin',        1)
ON DUPLICATE KEY UPDATE is_active=1;

INSERT IGNORE INTO users (name, email, password, role, is_active) VALUES
('Dr. Sarah Ahmed', 'doctor1@gmail.com',         '$2y$10$d4AsXG/RleWWBwSN5rNcPeNF90ShyHzP4mqN1VdPXsgy0ned/Eup.', 'doctor',       1),
('Dr. Omar Hassan', 'doctor2@gmail.com',         '$2y$10$d4AsXG/RleWWBwSN5rNcPeNF90ShyHzP4mqN1VdPXsgy0ned/Eup.', 'doctor',       1),
('Ali Mohamed',     'patient1@gmail.com',        '$2y$10$d4AsXG/RleWWBwSN5rNcPeNF90ShyHzP4mqN1VdPXsgy0ned/Eup.', 'patient',      1),
('Fatima Nour',     'patient2@gmail.com',        '$2y$10$d4AsXG/RleWWBwSN5rNcPeNF90ShyHzP4mqN1VdPXsgy0ned/Eup.', 'patient',      1),
('Yusuf Ibrahim',   'patient3@gmail.com',        '$2y$10$d4AsXG/RleWWBwSN5rNcPeNF90ShyHzP4mqN1VdPXsgy0ned/Eup.', 'patient',      1),
('Mona Al-Rashidi', 'receptionist@gmail.com',    '$2y$10$d4AsXG/RleWWBwSN5rNcPeNF90ShyHzP4mqN1VdPXsgy0ned/Eup.', 'receptionist', 1),
('Khalid Al-Farsi', 'pharmacy@gmail.com',        '$2y$10$d4AsXG/RleWWBwSN5rNcPeNF90ShyHzP4mqN1VdPXsgy0ned/Eup.', 'pharmacy',     1);

-- Reset password for any existing account to admin1234
UPDATE users SET password='$2y$10$d4AsXG/RleWWBwSN5rNcPeNF90ShyHzP4mqN1VdPXsgy0ned/Eup.', is_active=1
WHERE email IN ('admin@gmail.com','doctor1@gmail.com','doctor2@gmail.com',
                'patient1@gmail.com','patient2@gmail.com','patient3@gmail.com',
                'receptionist@gmail.com','pharmacy@gmail.com');

-- ── DOCTOR PROFILES ──────────────────────────────────────────

INSERT IGNORE INTO doctor_profiles (user_id, specialization, phone, bio, license_number, experience_years, consultation_fee, available_days)
SELECT id,'Cardiology','+966501234567','Experienced cardiologist with 12 years in interventional cardiology.','LIC-2012-001',12,150.00,'Mon,Tue,Wed,Thu' FROM users WHERE email='doctor1@gmail.com';

INSERT IGNORE INTO doctor_profiles (user_id, specialization, phone, bio, license_number, experience_years, consultation_fee, available_days)
SELECT id,'General Medicine','+966509876543','General practitioner focused on preventive care and chronic disease management.','LIC-2015-045',8,100.00,'Mon,Tue,Thu,Fri' FROM users WHERE email='doctor2@gmail.com';

-- ── PATIENT PROFILES ─────────────────────────────────────────

INSERT IGNORE INTO patient_profiles (user_id, date_of_birth, gender, blood_type, phone, address, emergency_contact_name, emergency_contact_phone, allergies, chronic_conditions)
SELECT id,'1990-05-15','male','O+','+966501111111','123 Main St, Riyadh','Hana Mohamed','+966502222222','Penicillin','Hypertension' FROM users WHERE email='patient1@gmail.com';

INSERT IGNORE INTO patient_profiles (user_id, date_of_birth, gender, blood_type, phone, address, emergency_contact_name, emergency_contact_phone, allergies, chronic_conditions)
SELECT id,'1995-08-22','female','A+','+966503333333','456 King Road, Jeddah','Khalid Nour','+966504444444','None','Diabetes Type 2' FROM users WHERE email='patient2@gmail.com';

INSERT IGNORE INTO patient_profiles (user_id, date_of_birth, gender, blood_type, phone, address, emergency_contact_name, emergency_contact_phone, allergies, chronic_conditions)
SELECT id,'1988-12-01','male','B+','+966505555555','789 Prince Ave, Dammam','Sara Ibrahim','+966506666666','Sulfa drugs','Asthma' FROM users WHERE email='patient3@gmail.com';

-- ── APPOINTMENTS ─────────────────────────────────────────────

INSERT IGNORE INTO appointments (patient_id, doctor_id, appointment_date, time_slot, status, reason)
SELECT p.id,d.id,CURDATE(),'09:00 AM','confirmed','Routine check-up' FROM users p,users d WHERE p.email='patient1@gmail.com' AND d.email='doctor1@gmail.com';

INSERT IGNORE INTO appointments (patient_id, doctor_id, appointment_date, time_slot, status, reason)
SELECT p.id,d.id,CURDATE(),'10:30 AM','pending','Chest pain consultation' FROM users p,users d WHERE p.email='patient2@gmail.com' AND d.email='doctor1@gmail.com';

INSERT IGNORE INTO appointments (patient_id, doctor_id, appointment_date, time_slot, status, reason)
SELECT p.id,d.id,CURDATE(),'11:00 AM','confirmed','Follow-up visit' FROM users p,users d WHERE p.email='patient3@gmail.com' AND d.email='doctor1@gmail.com';

INSERT IGNORE INTO appointments (patient_id, doctor_id, appointment_date, time_slot, status, reason)
SELECT p.id,d.id,DATE_SUB(CURDATE(),INTERVAL 2 DAY),'02:00 PM','completed','Blood pressure check' FROM users p,users d WHERE p.email='patient1@gmail.com' AND d.email='doctor1@gmail.com';

INSERT IGNORE INTO appointments (patient_id, doctor_id, appointment_date, time_slot, status, reason)
SELECT p.id,d.id,DATE_ADD(CURDATE(),INTERVAL 2 DAY),'09:30 AM','pending','Annual physical' FROM users p,users d WHERE p.email='patient2@gmail.com' AND d.email='doctor1@gmail.com';

INSERT IGNORE INTO appointments (patient_id, doctor_id, appointment_date, time_slot, status, reason)
SELECT p.id,d.id,DATE_ADD(CURDATE(),INTERVAL 1 DAY),'03:00 PM','confirmed','Diabetes follow-up' FROM users p,users d WHERE p.email='patient3@gmail.com' AND d.email='doctor2@gmail.com';

-- ── MEDICATIONS ──────────────────────────────────────────────

INSERT IGNORE INTO medications (name, generic_name, category, unit, stock_quantity, reorder_level, unit_price, description) VALUES
('Amoxicillin 500mg',      'Amoxicillin',     'Antibiotic',        'capsule',   200, 20,  1.50, 'Broad-spectrum antibiotic'),
('Metformin 500mg',        'Metformin',        'Antidiabetic',      'tablet',    350, 30,  0.80, 'First-line diabetes medication'),
('Atorvastatin 20mg',      'Atorvastatin',     'Cholesterol',       'tablet',    180, 15,  2.20, 'Statin for cholesterol management'),
('Amlodipine 5mg',         'Amlodipine',       'Antihypertensive',  'tablet',    400, 30,  1.10, 'Calcium channel blocker'),
('Salbutamol Inhaler',     'Salbutamol',       'Bronchodilator',    'syrup',      50, 10, 18.00, 'Reliever inhaler for asthma'),
('Paracetamol 500mg',      'Paracetamol',      'Analgesic',         'tablet',    600, 50,  0.30, 'Pain and fever relief'),
('Omeprazole 20mg',        'Omeprazole',       'Antacid',           'capsule',   150, 20,  1.80, 'Proton pump inhibitor'),
('Ibuprofen 400mg',        'Ibuprofen',        'Anti-inflammatory', 'tablet',      8, 30,  0.60, 'NSAID – low stock'),
('Cetirizine 10mg',        'Cetirizine',       'Antihistamine',     'tablet',    220, 20,  0.90, 'Antihistamine for allergies'),
('Insulin Glargine 100IU', 'Insulin Glargine', 'Antidiabetic',      'injection',   0, 15, 45.00, 'Long-acting basal insulin – out of stock');

-- ── PRESCRIPTIONS ────────────────────────────────────────────

INSERT IGNORE INTO prescriptions (patient_id, doctor_id, medication_id, dosage, frequency, quantity, status)
SELECT p.id,d.id,m.id,'5mg','Once daily',30,'pending' FROM users p,users d,medications m WHERE p.email='patient1@gmail.com' AND d.email='doctor1@gmail.com' AND m.name='Amlodipine 5mg' LIMIT 1;

INSERT IGNORE INTO prescriptions (patient_id, doctor_id, medication_id, dosage, frequency, quantity, status, dispensed_at)
SELECT p.id,d.id,m.id,'500mg','Twice daily',60,'dispensed',NOW() FROM users p,users d,medications m WHERE p.email='patient2@gmail.com' AND d.email='doctor2@gmail.com' AND m.name='Metformin 500mg' LIMIT 1;

INSERT IGNORE INTO prescriptions (patient_id, doctor_id, medication_id, dosage, frequency, quantity, status)
SELECT p.id,d.id,m.id,'2 puffs','As needed – max 4x/day',1,'pending' FROM users p,users d,medications m WHERE p.email='patient3@gmail.com' AND d.email='doctor1@gmail.com' AND m.name='Salbutamol Inhaler' LIMIT 1;

-- ============================================================
-- TEST ACCOUNTS  (password: admin1234)
-- ============================================================
-- admin         → admin@gmail.com
-- doctor        → doctor1@gmail.com  /  doctor2@gmail.com
-- patient       → patient1@gmail.com / patient2@gmail.com / patient3@gmail.com
-- receptionist  → receptionist@gmail.com
-- pharmacy      → pharmacy@gmail.com
-- ============================================================
