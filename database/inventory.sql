CREATE DATABASE IF NOT EXISTS inventory_demo
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE inventory_demo;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    sku VARCHAR(50) NOT NULL,
    name VARCHAR(120) NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_sku (user_id, sku),
    CONSTRAINT fk_products_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE
);

-- New users get their own inventory. Existing sample products can be added
-- after signing up, or inserted manually with that user's id.
