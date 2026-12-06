-- ============================================================
-- MFUMO WA DUKA LA NGUO NA UWAKALA
-- Database: duka
-- Import kwenye phpMyAdmin (Import > Choose file > Go)
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+03:00";
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `duka` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `duka`;

-- 1. USERS
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `jina_kamili` VARCHAR(100) NOT NULL,
  `role` ENUM('admin','mfanyakazi') DEFAULT 'mfanyakazi',
  `active` TINYINT(1) DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. MAUZO_NGUO
DROP TABLE IF EXISTS `mauzo_nguo`;
CREATE TABLE `mauzo_nguo` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `tarehe` DATE NOT NULL,
  `maelezo` VARCHAR(255) NOT NULL,
  `kiasi` DECIMAL(15,2) NOT NULL,
  `user_id` INT(11) NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tarehe` (`tarehe`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_mauzo_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. FLOATS
DROP TABLE IF EXISTS `floats`;
CREATE TABLE `floats` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `jina` VARCHAR(100) NOT NULL,
  `kundi` ENUM('mtandao','lipa','benki') NOT NULL,
  `salio` DECIMAL(15,2) DEFAULT 0,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `jina` (`jina`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. TRANSACTIONS
DROP TABLE IF EXISTS `transactions`;
CREATE TABLE `transactions` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `aina` ENUM('float_in','float_out','cash_set','matumizi','matumizi_futa','mtaji','mtaji_futa','faida','mauzo_nguo','mauzo_futa') NOT NULL,
  `float_jina` VARCHAR(100) DEFAULT NULL,
  `kiasi` DECIMAL(15,2) NOT NULL,
  `maelezo` VARCHAR(255) DEFAULT NULL,
  `user_id` INT(11) NOT NULL,
  `tarehe` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_aina` (`aina`),
  KEY `idx_tarehe` (`tarehe`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_trans_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. MATUMIZI
DROP TABLE IF EXISTS `matumizi`;
CREATE TABLE `matumizi` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `maelezo` VARCHAR(255) NOT NULL,
  `kiasi` DECIMAL(15,2) NOT NULL,
  `user_id` INT(11) NOT NULL,
  `tarehe` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tarehe` (`tarehe`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_mat_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. MTAJI
DROP TABLE IF EXISTS `mtaji`;
CREATE TABLE `mtaji` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `kiasi` DECIMAL(15,2) NOT NULL,
  `maelezo` VARCHAR(255) DEFAULT NULL,
  `user_id` INT(11) NOT NULL,
  `tarehe` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tarehe` (`tarehe`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_mtaji_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. FAIDA_LIPA
DROP TABLE IF EXISTS `faida_lipa`;
CREATE TABLE `faida_lipa` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `lipa_jina` VARCHAR(100) NOT NULL,
  `kiasi` DECIMAL(15,2) NOT NULL,
  `user_id` INT(11) NOT NULL,
  `tarehe` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lipa` (`lipa_jina`),
  KEY `idx_tarehe` (`tarehe`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_faida_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. CASH_STATE
DROP TABLE IF EXISTS `cash_state`;
CREATE TABLE `cash_state` (
  `id` INT(11) NOT NULL DEFAULT 1,
  `salio` DECIMAL(15,2) DEFAULT 0,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- DATA YA KUANZIA
INSERT INTO `cash_state` (`id`, `salio`) VALUES (1, 0);

INSERT INTO `floats` (`jina`, `kundi`, `salio`) VALUES
('Mixx by Yas', 'mtandao', 0),
('Airtel Money', 'mtandao', 0),
('M-Pesa', 'mtandao', 0),
('HaloPesa', 'mtandao', 0),
('Mixx by Yas Lipa Namba', 'lipa', 0),
('M-Pesa Lipa Namba', 'lipa', 0),
('Airtel Money Lipa Namba', 'lipa', 0),
('NMB', 'benki', 0),
('CRDB', 'benki', 0),
('NBC', 'benki', 0);

SET FOREIGN_KEY_CHECKS = 1;
-- Admin anaundwa kupitia setup.php (ili nenosiri liwe salama).
