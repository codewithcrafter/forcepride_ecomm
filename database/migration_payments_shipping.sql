-- Migration: Razorpay Payment Gateway & Shiprocket Shipping Integration
-- Uses existing database `forcepride`. Preserves all existing records.

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS gateway_order_id VARCHAR(100) NULL AFTER payment_method,
    ADD COLUMN IF NOT EXISTS payment_id VARCHAR(100) NULL AFTER gateway_order_id,
    ADD COLUMN IF NOT EXISTS refund_status ENUM('none', 'pending', 'processed', 'failed') NOT NULL DEFAULT 'none' AFTER payment_status,
    ADD COLUMN IF NOT EXISTS shipment_id VARCHAR(80) NULL AFTER order_status,
    ADD COLUMN IF NOT EXISTS awb_number VARCHAR(80) NULL AFTER shipment_id,
    ADD COLUMN IF NOT EXISTS courier_name VARCHAR(120) NULL AFTER awb_number,
    ADD COLUMN IF NOT EXISTS tracking_status VARCHAR(80) NULL AFTER courier_name;

CREATE TABLE IF NOT EXISTS payment_transactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    customer_id INT UNSIGNED NULL,
    gateway VARCHAR(30) NOT NULL DEFAULT 'razorpay',
    gateway_order_id VARCHAR(100) NOT NULL DEFAULT '',
    payment_id VARCHAR(100) NULL UNIQUE,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    currency VARCHAR(10) NOT NULL DEFAULT 'INR',
    payment_method VARCHAR(50) NOT NULL DEFAULT '',
    payment_status ENUM('created', 'pending', 'paid', 'failed', 'cancelled', 'refunded') NOT NULL DEFAULT 'created',
    refund_status ENUM('none', 'pending', 'processed', 'failed') NOT NULL DEFAULT 'none',
    signature_verified TINYINT(1) NOT NULL DEFAULT 0,
    raw_payload TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_pt_order (order_id),
    INDEX idx_pt_customer (customer_id),
    INDEX idx_pt_gateway_order (gateway_order_id),
    CONSTRAINT fk_pt_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_pt_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shipments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL UNIQUE,
    customer_id INT UNSIGNED NULL,
    shiprocket_order_id VARCHAR(80) NOT NULL DEFAULT '',
    shipment_id VARCHAR(80) NOT NULL DEFAULT '',
    awb_number VARCHAR(80) NOT NULL DEFAULT '',
    courier_id INT UNSIGNED NULL,
    courier_name VARCHAR(120) NOT NULL DEFAULT '',
    shipping_charges DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    tracking_status VARCHAR(80) NOT NULL DEFAULT 'pending',
    tracking_url VARCHAR(255) NOT NULL DEFAULT '',
    label_url VARCHAR(255) NOT NULL DEFAULT '',
    pickup_status VARCHAR(60) NOT NULL DEFAULT '',
    pickup_scheduled_at DATETIME NULL,
    raw_payload TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_sh_customer (customer_id),
    INDEX idx_sh_awb (awb_number),
    CONSTRAINT fk_sh_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_sh_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
