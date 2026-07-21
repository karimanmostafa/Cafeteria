-- =====================================================
-- Cafeteria Project - Database Schema
-- مبني على كل أسماء الأعمدة اللي ظهرت فعليًا في كود المشروع كله.
-- شغّليه مرة واحدة في phpMyAdmin (أو mysql CLI) على قاعدة بيانات فاضية.
-- =====================================================

CREATE DATABASE IF NOT EXISTS `cafeteria` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `cafeteria`;

-- ---------- rooms ----------
CREATE TABLE IF NOT EXISTS `rooms` (
  `ID` INT AUTO_INCREMENT PRIMARY KEY,
  `Room_number` VARCHAR(20) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ---------- categories ----------
CREATE TABLE IF NOT EXISTS `categories` (
  `ID` INT AUTO_INCREMENT PRIMARY KEY,
  `Name` VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- ---------- users ----------
CREATE TABLE IF NOT EXISTS `users` (
  `ID` INT AUTO_INCREMENT PRIMARY KEY,
  `Name` VARCHAR(150) NOT NULL,
  `E-mail` VARCHAR(150) NOT NULL UNIQUE,
  `Password` VARCHAR(255) NOT NULL,
  `Profile_picture` VARCHAR(255) DEFAULT 'images/default_avatar.png',
  `role` ENUM('admin','user') NOT NULL DEFAULT 'user',
  `Ext` VARCHAR(20) DEFAULT NULL,
  `Room_ID` INT DEFAULT NULL,
  `Reset_token` VARCHAR(10) DEFAULT NULL,
  FOREIGN KEY (`Room_ID`) REFERENCES `rooms`(`ID`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- products ----------
CREATE TABLE IF NOT EXISTS `products` (
  `ID` INT AUTO_INCREMENT PRIMARY KEY,
  `Name` VARCHAR(150) NOT NULL,
  `Price` DECIMAL(10,2) NOT NULL,
  `Image` VARCHAR(255) DEFAULT NULL,
  `Category_id` INT DEFAULT NULL,
  `Is_available` TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (`Category_id`) REFERENCES `categories`(`ID`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- orders ----------
CREATE TABLE IF NOT EXISTS `orders` (
  `ID` INT AUTO_INCREMENT PRIMARY KEY,
  `User_id` INT NOT NULL,
  `Room_id` INT NOT NULL,
  `Notes` VARCHAR(255) DEFAULT NULL,
  `Total_price` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `Status` VARCHAR(20) NOT NULL DEFAULT 'processing',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`User_id`) REFERENCES `users`(`ID`) ON DELETE CASCADE,
  FOREIGN KEY (`Room_id`) REFERENCES `rooms`(`ID`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- order_items ----------
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `unit_price` DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`ID`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`ID`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- بيانات تجربة (Seed data)
-- =====================================================

INSERT INTO `rooms` (`Room_number`) VALUES ('101'), ('102'), ('201');

INSERT INTO `categories` (`Name`) VALUES ('Hot Drinks'), ('Cold Drinks'), ('Snacks');

-- حساب أدمن للتجربة:  Email: admin@cafeteria.com   |  Password: admin123
INSERT INTO `users` (`Name`, `E-mail`, `Password`, `role`, `Ext`, `Room_ID`)
VALUES ('Admin', 'admin@cafeteria.com', '$2y$10$1kKLTLCQRW4gUTLiR4XDf.w1z6bGYhugqlu3qbJKWuXXjzyAjIwTi', 'admin', '100', 1);

-- حساب يوزر عادي للتجربة:  Email: user@cafeteria.com   |  Password: user123
INSERT INTO `users` (`Name`, `E-mail`, `Password`, `role`, `Ext`, `Room_ID`)
VALUES ('Test User', 'user@cafeteria.com', '$2y$10$fRTzp4l/L79Rsw9fRfvMgOGbdCSYRtMnXu6.xBIcnMvBUEe2J/0om', 'user', '101', 2);

INSERT INTO `products` (`Name`, `Price`, `Image`, `Category_id`, `Is_available`) VALUES
('Americano', 25.00, 'images/default_product.png', 1, 1),
('Hot Tea', 15.00, 'images/default_product.png', 1, 1),
('Iced Latte', 32.00, 'images/default_product.png', 2, 1),
('Chips', 18.00, 'images/default_product.png', 3, 1);
