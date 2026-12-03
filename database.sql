-- ============================================================================
-- MiniPOS System - MySQL Database Schema & Sample Data
-- Database Name: minipos_db
-- Compatible with XAMPP (MySQL / MariaDB / phpMyAdmin)
-- ============================================================================

-- 1. Create and select the `minipos_db` database
CREATE DATABASE IF NOT EXISTS `minipos_db`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE `minipos_db`;

-- Drop existing tables cleanly so re-importing never causes duplicate warnings
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `users`;

-- 2. Users table for session-based authentication
CREATE TABLE `users` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `username` (`username`),
    UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Default cashier account for testing:
-- Username: admin | Email: admin@minipos.lk | Password: admin123
INSERT INTO `users` (`id`, `username`, `email`, `password_hash`) VALUES
(1, 'admin', 'admin@minipos.lk', '$2y$12$Rw30B/E8hK5jBxjQknIkyOeE.xP5DREp4cftkb3YeXD/swcZFwzZ6');

-- 3. Products table for POS catalog and inventory management
CREATE TABLE `products` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(150) NOT NULL,
    `price` DECIMAL(10, 2) NOT NULL,
    `category` VARCHAR(50) NOT NULL,
    `stock` INT(11) NOT NULL DEFAULT 0,
    `image_url` VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Seed 8 realistic Sri Lankan retail sample products (Prices in LKR / Rs.)
INSERT INTO `products` (`id`, `name`, `price`, `category`, `stock`, `image_url`) VALUES
(101, 'Elephant House Cream Soda 1.5L', 400.00, 'beverages', 200, 'screenshots/cream-soda-1-5l.png'),
(102, 'Coca-Cola 1.5L',                 350.00, 'beverages', 450, 'screenshots/coca-cola-1-5l.png'),
(103, 'Nestle Milo Packet 180ml',       130.00, 'beverages', 180, 'screenshots/milo-180ml.jpeg'),
(201, 'Munchee Tikiri Marie 80g',        80.00, 'snacks',    200, 'screenshots/tikiri-marie-80g.png'),
(202, 'Maliban Cream Cracker 85g',       90.00, 'snacks',    150, 'screenshots/cream-cracker-85g.png'),
(203, 'Cherish Pink Wafers 85g',        120.00, 'snacks',    150, 'screenshots/pink-wafers-85g.png'),
(204, 'Munchee Lemon Puff 200g',        220.00, 'snacks',    120, 'screenshots/lemon-puff-200g.jpeg'),
(301, 'Chocolate Drip Cake 500g',       450.00, 'desserts',  100, 'screenshots/chocolate-cake-500g.png');
