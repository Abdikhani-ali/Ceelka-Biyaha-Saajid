-- Ceelka Biyaha Saajid Water Billing Management System Database Schema
CREATE DATABASE IF NOT EXISTS `saajid_water_billing` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `saajid_water_billing`;

-- Settings Table
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `company_name` VARCHAR(150) NOT NULL DEFAULT 'Ceelka Biyaha Saajid',
  `company_logo` VARCHAR(255) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `phone_number` VARCHAR(30) DEFAULT NULL,
  `currency` VARCHAR(10) DEFAULT '$',
  `water_price_per_unit` DECIMAL(10,2) DEFAULT 1.50,
  `invoice_prefix` VARCHAR(10) DEFAULT 'INV',
  `due_days` INT DEFAULT 15
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `phone` VARCHAR(30) DEFAULT NULL,
  `role` ENUM('Admin', 'Cashier', 'Manager') NOT NULL DEFAULT 'Admin',
  `profile_picture` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Customers Table
CREATE TABLE IF NOT EXISTS `customers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(150) NOT NULL,
  `phone_number` VARCHAR(30) NOT NULL UNIQUE,
  `address` TEXT NOT NULL,
  `customer_type` ENUM('metered', 'non_metered') NOT NULL DEFAULT 'metered',
  `meter_number` VARCHAR(50) NULL UNIQUE,
  `fixed_price` DECIMAL(10,2) NULL,
  `balance` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `prev_reading` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
  `registration_date` DATE NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Invoices Table
CREATE TABLE IF NOT EXISTS `invoices` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_number` VARCHAR(50) NOT NULL UNIQUE,
  `customer_id` INT NOT NULL,
  `previous_reading` DECIMAL(10,2) NOT NULL,
  `current_reading` DECIMAL(10,2) NOT NULL,
  `consumption` DECIMAL(10,2) NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `previous_balance` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `current_amount` DECIMAL(10,2) NOT NULL,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `due_date` DATE NOT NULL,
  `status` ENUM('Pending', 'Partial', 'Paid') NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Invoice Items Table (as requested in tables requirements)
CREATE TABLE IF NOT EXISTS `invoice_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_id` INT NOT NULL,
  `item_description` VARCHAR(255) NOT NULL,
  `quantity` DECIMAL(10,2) NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `total_amount` DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Payments Table
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `payment_number` VARCHAR(50) NOT NULL UNIQUE,
  `invoice_id` INT NOT NULL,
  `customer_id` INT NOT NULL,
  `amount_paid` DECIMAL(10,2) NOT NULL,
  `payment_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `payment_method` VARCHAR(50) NOT NULL DEFAULT 'Cash',
  `notes` TEXT DEFAULT NULL,
  `previous_balance` DECIMAL(10,2) NOT NULL,
  `remaining_balance` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Settings
INSERT INTO `settings` (`id`, `company_name`, `company_logo`, `address`, `phone_number`, `currency`, `water_price_per_unit`, `invoice_prefix`, `due_days`)
VALUES (1, 'Ceelka Biyaha Saajid', NULL, 'Mogadishu, Somalia', '+252 61 000000', '$', 1.50, 'INV', 15)
ON DUPLICATE KEY UPDATE id=id;

-- Reports Table (Audit Logs)
CREATE TABLE IF NOT EXISTS `reports` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `report_type` VARCHAR(100) NOT NULL,
  `generated_by` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

