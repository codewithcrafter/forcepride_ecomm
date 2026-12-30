-- Migration: Customer Authentication & Login Analytics
-- Uses existing database `forcepride`. Preserves all existing records.

ALTER TABLE customers
    ADD COLUMN IF NOT EXISTS password_hash VARCHAR(255) NULL AFTER email,
    ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER postal_code;

CREATE TABLE IF NOT EXISTS customer_logins (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NULL,
    customer_name VARCHAR(140) NOT NULL DEFAULT '',
    customer_email VARCHAR(140) NOT NULL,
    login_status ENUM('success', 'failed') NOT NULL DEFAULT 'success',
    login_method VARCHAR(40) NOT NULL DEFAULT 'password',
    ip_address VARCHAR(45) NOT NULL DEFAULT '',
    user_agent VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_cl_customer (customer_id),
    INDEX idx_cl_email (customer_email),
    INDEX idx_cl_status (login_status),
    INDEX idx_cl_created (created_at),
    CONSTRAINT fk_cl_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
