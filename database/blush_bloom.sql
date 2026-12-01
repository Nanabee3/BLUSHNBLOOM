CREATE DATABASE IF NOT EXISTS blush_bloom_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE blush_bloom_db;

-- 1. Users table (customers, beauticians, admins)
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer', 'beautician', 'admin') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Services table
CREATE TABLE IF NOT EXISTS services (
    service_id INT AUTO_INCREMENT PRIMARY KEY,
    service_name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    duration INT NOT NULL COMMENT 'Duration in minutes',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Beautician profiles table
CREATE TABLE IF NOT EXISTS beautician_profiles (
    beautician_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    specialization VARCHAR(150) NOT NULL,
    experience INT NOT NULL DEFAULT 0,
    availability ENUM('available', 'unavailable') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_beautician_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Business hours table (1 = Sunday ... 7 = Saturday)
CREATE TABLE IF NOT EXISTS business_hours (
    day_of_week TINYINT NOT NULL PRIMARY KEY,
    opening_time TIME NOT NULL DEFAULT '09:00:00',
    closing_time TIME NOT NULL DEFAULT '19:00:00',
    is_closed TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Appointments table
CREATE TABLE IF NOT EXISTS appointments (
    appointment_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    beautician_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    total_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_appointment_customer
        FOREIGN KEY (customer_id) REFERENCES users(user_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_appointment_beautician
        FOREIGN KEY (beautician_id) REFERENCES beautician_profiles(beautician_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Appointment services (selected services per appointment)
CREATE TABLE IF NOT EXISTS appointment_services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL,
    service_id INT NOT NULL,
    service_name VARCHAR(100) NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    duration INT NOT NULL,
    CONSTRAINT fk_app_service_appointment
        FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_app_service_service
        FOREIGN KEY (service_id) REFERENCES services(service_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Activity logs table
CREATE TABLE IF NOT EXISTS activity_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_activity_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed default services
INSERT INTO services (service_name, description, price, duration, status) VALUES
('Haircut', 'Professional haircut and styling.', 500.00, 45, 'active'),
('Hair Spa', 'Deep conditioning and hair nourishment.', 1200.00, 60, 'active'),
('Facial', 'Cleansing and refreshing facial treatment.', 1500.00, 60, 'active'),
('Manicure', 'Nail cleaning, shaping and polishing.', 700.00, 40, 'active'),
('Pedicure', 'Foot care and nail treatment.', 900.00, 50, 'active'),
('Hair Coloring', 'Professional hair coloring service.', 2500.00, 120, 'active'),
('Eyebrow Threading', 'Eyebrow shaping using threading.', 200.00, 15, 'active'),
('Bridal Makeup', 'Professional bridal makeup service.', 8000.00, 180, 'active');

-- Seed default business hours (1 = Sunday ... 7 = Saturday)
INSERT INTO business_hours (day_of_week, opening_time, closing_time, is_closed) VALUES
(1, '10:00:00', '18:00:00', 0),
(2, '09:00:00', '19:00:00', 0),
(3, '09:00:00', '19:00:00', 0),
(4, '09:00:00', '19:00:00', 0),
(5, '09:00:00', '19:00:00', 0),
(6, '09:00:00', '19:00:00', 0),
(7, '10:00:00', '17:00:00', 0);

-- Seed default admin account (email: admin@blushbloom.com, password: password)
INSERT INTO users (full_name, email, phone, password, role) VALUES
('Administrator', 'admin@blushbloom.com', '9800000000', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
