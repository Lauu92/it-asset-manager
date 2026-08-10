-- ============================================================
-- IT Asset Manager — Database Schema
-- Run this script in phpMyAdmin or MySQL CLI to set up the DB
-- ============================================================

CREATE DATABASE IF NOT EXISTS it_asset_manager
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE it_asset_manager;

-- Main table: stores all IT assets in the organization
CREATE TABLE IF NOT EXISTS assets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    asset_type ENUM('laptop', 'monitor', 'keyboard', 'mouse', 'headset', 'license', 'server', 'other') NOT NULL,
    brand VARCHAR(100) NOT NULL,
    model VARCHAR(150) NOT NULL,
    serial_number VARCHAR(100) NOT NULL UNIQUE,
    assigned_to VARCHAR(150) DEFAULT NULL COMMENT 'Employee name or NULL if unassigned',
    status ENUM('available', 'in_use', 'repair', 'retired') NOT NULL DEFAULT 'available',
    purchase_date DATE DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    -- Indexes for common query patterns
    INDEX idx_status (status),
    INDEX idx_asset_type (asset_type),
    INDEX idx_assigned_to (assigned_to)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample data for testing
INSERT INTO assets (asset_type, brand, model, serial_number, assigned_to, status, purchase_date, notes) VALUES
    ('laptop', 'Dell', 'Latitude 5540', 'DL-2024-001', 'Laura García', 'in_use', '2024-03-15', 'i7 16GB RAM, 512GB SSD'),
    ('laptop', 'Lenovo', 'ThinkPad T14s', 'LN-2024-002', 'Carlos López', 'in_use', '2024-05-20', 'AMD Ryzen 7, 16GB RAM'),
    ('monitor', 'LG', 'UltraWide 34WN80C', 'LG-2024-003', 'Laura García', 'in_use', '2024-03-15', '34 inch USB-C'),
    ('monitor', 'Samsung', 'Odyssey G5', 'SM-2024-004', NULL, 'available', '2024-01-10', '27 inch 144Hz'),
    ('keyboard', 'Logitech', 'MX Keys S', 'LOG-2024-005', 'Ana Martínez', 'in_use', '2024-06-01', 'Wireless, Spanish layout'),
    ('headset', 'Jabra', 'Evolve2 75', 'JB-2024-006', NULL, 'available', '2024-07-12', 'ANC, Bluetooth + USB-C'),
    ('laptop', 'HP', 'EliteBook 840 G10', 'HP-2023-007', NULL, 'repair', '2023-11-20', 'Battery replacement needed'),
    ('license', 'Microsoft', 'Office 365 Business', 'MS-2024-008', 'Carlos López', 'in_use', '2024-01-01', 'Annual subscription'),
    ('server', 'Dell', 'PowerEdge R750', 'DL-2023-009', NULL, 'in_use', '2023-06-15', 'Production server, rack 3'),
    ('mouse', 'Logitech', 'MX Master 3S', 'LOG-2024-010', 'Ana Martínez', 'in_use', '2024-06-01', 'Wireless, ergonomic');
