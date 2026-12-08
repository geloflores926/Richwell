-- Richwell Canteen - MySQL Schema
-- Run this once on your MySQL database

CREATE DATABASE IF NOT EXISTS campus_bites
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE campus_bites;

-- Staff / Users (for authentication)
CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password      VARCHAR(255) NOT NULL,          -- password_hash()
    role          ENUM('manager','staff') NOT NULL DEFAULT 'staff',
    label         VARCHAR(100) NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Menu items
CREATE TABLE IF NOT EXISTS menu_items (
    id            VARCHAR(50)  PRIMARY KEY,       -- e.g. 'egg-rice'
    name          VARCHAR(120) NOT NULL,
    description   TEXT,
    price         DECIMAL(10,2) NOT NULL,
    image         VARCHAR(255) DEFAULT NULL,
    category      VARCHAR(50)  NOT NULL,
    tags          JSON         DEFAULT NULL,      -- ["popular"]
    active        TINYINT(1)   NOT NULL DEFAULT 1,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_active (active)
) ENGINE=InnoDB;

-- Inventory (stock levels)
CREATE TABLE IF NOT EXISTS inventory (
    menu_item_id  VARCHAR(50) PRIMARY KEY,
    stock         INT NOT NULL DEFAULT 0,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_inv_menu
        FOREIGN KEY (menu_item_id) REFERENCES menu_items(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Orders
CREATE TABLE IF NOT EXISTS orders (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number  VARCHAR(20)  NOT NULL UNIQUE,   -- e.g. 1001
    student_name  VARCHAR(120) NOT NULL,
    student_id    VARCHAR(50)  NOT NULL,
    order_type    ENUM('dine-in','take-out') NOT NULL,
    payment       VARCHAR(50)  DEFAULT 'cash',
    status        ENUM('awaiting-payment','preparing','ready','completed','denied')
                  NOT NULL DEFAULT 'awaiting-payment',
    total         DECIMAL(10,2) NOT NULL DEFAULT 0,
    notes         TEXT,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- Order line items
CREATE TABLE IF NOT EXISTS order_items (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id      INT UNSIGNED NOT NULL,
    menu_item_id  VARCHAR(50)  NOT NULL,
    name          VARCHAR(120) NOT NULL,          -- snapshot of name at order time
    price         DECIMAL(10,2) NOT NULL,         -- snapshot of price
    qty           INT NOT NULL,
    CONSTRAINT fk_oi_order
        FOREIGN KEY (order_id) REFERENCES orders(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_oi_menu
        FOREIGN KEY (menu_item_id) REFERENCES menu_items(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Optional: simple sequence helper (if you prefer not to use AUTO_INCREMENT for display numbers)
CREATE TABLE IF NOT EXISTS order_sequence (
    id    INT PRIMARY KEY DEFAULT 1,
    last  INT NOT NULL DEFAULT 1000
) ENGINE=InnoDB;

INSERT IGNORE INTO order_sequence (id, last) VALUES (1, 1000);
