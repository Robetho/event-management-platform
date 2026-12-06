-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 27, 2026 at 10:01 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `margreth_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `capital_logs`
--

CREATE TABLE `capital_logs` (
  `id` int(11) NOT NULL,
  `destination` enum('cash_in_hand','shop_stock','wakala_float') NOT NULL,
  `account_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `prev_balance` decimal(15,2) DEFAULT NULL,
  `new_balance` decimal(15,2) DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int(11) DEFAULT NULL,
  `edited_at` datetime DEFAULT NULL,
  `edited_by` int(11) DEFAULT NULL,
  `edit_reason` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `capital_logs`
--

INSERT INTO `capital_logs` (`id`, `destination`, `account_id`, `user_id`, `ip_address`, `amount`, `notes`, `created_at`, `prev_balance`, `new_balance`, `is_deleted`, `deleted_at`, `deleted_by`, `edited_at`, `edited_by`, `edit_reason`) VALUES
(1, 'cash_in_hand', NULL, NULL, NULL, 0.00, '', '2026-10-11 05:10:27', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(2, 'wakala_float', 1, NULL, NULL, 0.00, '', '2026-10-11 07:49:08', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(3, 'wakala_float', 8, NULL, NULL, 0.00, '', '2026-10-11 08:22:08', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(4, 'wakala_float', 8, NULL, '::1', 0.00, 'Mauzo ya duka: RCP-20261024-0002', '2026-10-24 15:07:12', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(5, 'wakala_float', 1, NULL, '::1', 0.00, 'Mauzo ya duka: RCP-20261024-0003', '2026-10-24 15:09:11', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(6, 'wakala_float', 1, NULL, '::1', 0.00, 'Mauzo ya duka: RCP-20261024-0004', '2026-10-24 15:13:53', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(7, 'wakala_float', 1, NULL, '::1', 0.00, 'Manual deposit', '2026-10-24 15:38:37', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(8, 'wakala_float', 1, NULL, '::1', 0.00, 'Manual deposit', '2026-10-24 15:39:04', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(9, 'wakala_float', 1, NULL, '::1', 0.00, 'Mauzo ya duka: RCP-20261024-0005', '2026-10-24 15:40:19', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(10, 'wakala_float', 1, NULL, '::1', 0.00, 'DUKA: Mauzo ya nguo (RCP-20261024-0006)', '2026-10-24 15:50:33', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(11, 'wakala_float', 5, NULL, '::1', 0.00, 'Manual withdraw', '2026-10-25 09:34:03', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(12, 'wakala_float', 1, NULL, '::1', 0.00, 'Manual withdraw', '2026-10-25 09:34:59', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(13, 'wakala_float', 6, NULL, '::1', 0.00, 'Manual withdraw', '2026-10-25 09:35:15', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(14, 'wakala_float', 1, NULL, '::1', 0.00, 'DUKA: Mauzo ya nguo (RCP-20261025-0001)', '2026-10-25 10:00:22', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(15, 'wakala_float', 6, NULL, '::1', 0.00, 'DUKA: Mauzo ya nguo (RCP-20261025-0002)', '2026-10-25 10:09:31', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(17, 'wakala_float', 9, 6, '::1', 0.00, '', '2026-10-26 09:22:41', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(18, 'wakala_float', 9, 6, '::1', 0.00, '', '2026-10-26 09:24:27', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(20, 'wakala_float', 1, NULL, '::1', 0.00, 'Mauzo ya duka: RCP-20261024-0005', '2026-10-24 15:40:19', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(21, 'cash_in_hand', NULL, 6, '::1', 2388200.00, '', '2026-10-26 09:35:53', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(22, 'wakala_float', 1, 6, '::1', 314340.00, '', '2026-10-26 09:36:18', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(23, 'wakala_float', 2, 6, '::1', 729415.00, '', '2026-10-26 09:36:46', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(24, 'wakala_float', 3, 6, '::1', 481537.00, '', '2026-10-26 09:37:20', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(25, 'wakala_float', 4, 6, '::1', 1043124.00, '', '2026-10-26 09:37:47', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(26, 'wakala_float', 6, 6, '::1', 39850.00, '', '2026-10-26 09:38:29', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(27, 'wakala_float', 7, 6, '::1', 65500.00, '', '2026-10-26 09:38:45', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(28, 'wakala_float', 8, 6, '::1', 39350.00, '', '2026-10-26 09:39:09', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(29, 'wakala_float', 9, 6, '::1', 556722.00, '', '2026-10-26 09:39:27', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(30, 'wakala_float', 10, 6, '::1', 15500.00, '', '2026-10-26 09:39:59', NULL, 15500.00, 0, NULL, NULL, '2026-10-26 14:47:24', 7, 'nothing'),
(31, 'wakala_float', 1, 6, '::1', 20000.00, 'DUKA: Mauzo ya nguo (RCP-20261026-0001)', '2026-10-26 09:54:49', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL),
(32, 'cash_in_hand', NULL, 6, '::1', 50000000.00, '', '2026-10-27 08:19:46', NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `capital_log_audit`
--

CREATE TABLE `capital_log_audit` (
  `id` int(11) NOT NULL,
  `capital_log_id` int(11) NOT NULL,
  `action` enum('edit','delete') NOT NULL,
  `old_amount` decimal(15,2) DEFAULT NULL,
  `new_amount` decimal(15,2) DEFAULT NULL,
  `old_notes` varchar(500) DEFAULT NULL,
  `new_notes` varchar(500) DEFAULT NULL,
  `reason` varchar(500) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `capital_log_audit`
--

INSERT INTO `capital_log_audit` (`id`, `capital_log_id`, `action`, `old_amount`, `new_amount`, `old_notes`, `new_notes`, `reason`, `user_id`, `ip_address`, `created_at`) VALUES
(1, 30, 'edit', 155720.00, 15500.00, '', '', 'nothing', 7, '::1', '2026-10-26 14:47:24');

-- --------------------------------------------------------

--
-- Table structure for table `cash_vault`
--

CREATE TABLE `cash_vault` (
  `id` int(11) NOT NULL,
  `cash_in_hand` decimal(15,2) NOT NULL DEFAULT 0.00,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cash_vault`
--

INSERT INTO `cash_vault` (`id`, `cash_in_hand`, `updated_at`) VALUES
(1, 0.00, '2026-10-27 08:32:58');

-- --------------------------------------------------------

--
-- Table structure for table `commissions`
--

CREATE TABLE `commissions` (
  `id` int(11) NOT NULL,
  `account_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `month` varchar(7) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `commissions`
--

INSERT INTO `commissions` (`id`, `account_id`, `amount`, `month`, `notes`, `created_at`) VALUES
(1, 1, 0.00, '2026-10', '', '2026-10-11 07:15:35'),
(2, 2, 0.00, '2026-10', '', '2026-10-11 07:16:10'),
(3, 4, 0.00, '2026-10', '', '2026-10-11 07:16:43'),
(4, 8, 0.00, '2026-10', '', '2026-10-11 10:14:24');

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `source` varchar(50) NOT NULL DEFAULT 'cash',
  `account_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `ip` varchar(45) NOT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `lockout_until` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL COMMENT 'Jina la nguo, mf. Gauni la kijani',
  `buying_price` decimal(12,2) DEFAULT 0.00,
  `type` varchar(50) NOT NULL COMMENT 'Type: Gauni, Sketi, Shati, Suruali',
  `size` varchar(20) DEFAULT NULL COMMENT 'S, M, L, XL',
  `color` varchar(30) DEFAULT NULL COMMENT 'Rangi',
  `cost_price` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Bei ya kununua',
  `sell_price` decimal(10,2) NOT NULL COMMENT 'Bei ya kuuza',
  `stock_qty` int(11) NOT NULL DEFAULT 0 COMMENT 'Pieces zilizobaki',
  `low_stock_alert` int(11) NOT NULL DEFAULT 3 COMMENT 'Onyo kama zimebaki chini ya',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `selling_price` decimal(12,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `buying_price`, `type`, `size`, `color`, `cost_price`, `sell_price`, `stock_qty`, `low_stock_alert`, `created_at`, `updated_at`, `selling_price`) VALUES
(1, 'jordan', 15000.00, 'suruwali', 'S', 'blue', 0.00, 0.00, 5, 3, '2026-10-11 17:44:54', '2026-10-24 15:40:19', 25000.00),
(3, 'wide neck', 12000.00, 'dress', 'S', 'yellow', 0.00, 0.00, 3, 3, '2026-10-11 17:48:39', '2026-10-24 15:50:33', 20000.00),
(4, 'MT GXT', 18000.00, 'JERSEY', 'M', 'BLUE', 0.00, 0.00, 6, 3, '2026-10-11 17:57:02', '2026-10-26 09:54:49', 30000.00),
(5, 'MT GXT', 18000.00, 'JERSEY', 'L', 'BLACK', 0.00, 0.00, 7, 3, '2026-10-11 17:58:02', '2026-10-24 14:15:33', 30000.00),
(6, 'mf D&G', 35000.00, 'SHIRT', 'M', 'BLACK', 0.00, 0.00, 3, 3, '2026-10-12 11:08:16', '2026-10-24 15:09:11', 45000.00);

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `receipt_no` varchar(30) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('cash','lipa_namba') NOT NULL DEFAULT 'cash',
  `customer_name` varchar(100) DEFAULT NULL,
  `lipa_account_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `receipt_no`, `total_amount`, `discount`, `payment_method`, `customer_name`, `lipa_account_id`, `notes`, `created_at`) VALUES
(1, 'RCP-20261011-0001', 70000.00, 0.00, 'cash', NULL, NULL, NULL, '2026-10-11 17:46:02'),
(2, 'RCP-20261011-0002', 40000.00, 0.00, 'cash', NULL, NULL, NULL, '2026-10-11 18:24:16'),
(3, 'RCP-20261012-0001', 45000.00, 0.00, 'cash', NULL, NULL, NULL, '2026-10-12 11:10:23'),
(4, 'RCP-20261024-0001', 60000.00, 0.00, 'lipa_namba', NULL, NULL, NULL, '2026-10-24 14:15:33'),
(5, 'RCP-20261024-0002', 50000.00, 0.00, '', NULL, 8, NULL, '2026-10-24 15:07:12'),
(6, 'RCP-20261024-0003', 40000.00, 0.00, '', NULL, 1, NULL, '2026-10-24 15:09:11'),
(7, 'RCP-20261024-0004', 40000.00, 0.00, '', NULL, 1, NULL, '2026-10-24 15:13:53'),
(8, 'RCP-20261024-0005', 20000.00, 0.00, '', NULL, 1, NULL, '2026-10-24 15:40:19'),
(9, 'RCP-20261024-0006', 20000.00, 0.00, '', NULL, 1, NULL, '2026-10-24 15:50:33'),
(10, 'RCP-20261025-0001', 21000.00, 0.00, '', NULL, 1, NULL, '2026-10-25 10:00:22'),
(11, 'RCP-20261025-0002', 50000.00, 0.00, '', NULL, 6, NULL, '2026-10-25 10:09:31'),
(12, 'RCP-20261025-0003', 69000.00, 0.00, 'cash', NULL, NULL, NULL, '2026-10-25 10:12:16'),
(13, 'RCP-20261026-0001', 20000.00, 0.00, '', NULL, 1, NULL, '2026-10-26 09:54:49');

-- --------------------------------------------------------

--
-- Table structure for table `sale_items`
--

CREATE TABLE `sale_items` (
  `id` int(11) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(100) NOT NULL,
  `product_type` varchar(50) NOT NULL,
  `qty` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL COMMENT 'Bei halisi iliyouzwa',
  `buying_price` decimal(12,2) DEFAULT 0.00,
  `subtotal` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sale_items`
--

INSERT INTO `sale_items` (`id`, `sale_id`, `product_id`, `product_name`, `product_type`, `qty`, `unit_price`, `buying_price`, `subtotal`, `created_at`) VALUES
(1, 1, 1, 'jordan', 'suruwali', 1, 70000.00, 0.00, 70000.00, '2026-10-11 17:46:02'),
(2, 2, 4, 'MT GXT', 'JERSEY', 1, 40000.00, 0.00, 40000.00, '2026-10-11 18:24:16'),
(3, 3, 6, 'mf D&G', 'SHIRT', 1, 45000.00, 35000.00, 45000.00, '2026-10-12 11:10:23'),
(4, 4, 5, 'MT GXT', 'JERSEY', 2, 30000.00, 18000.00, 60000.00, '2026-10-24 14:15:33'),
(5, 5, 3, 'wide neck', 'dress', 1, 50000.00, 12000.00, 50000.00, '2026-10-24 15:07:12'),
(6, 6, 6, 'mf D&G', 'SHIRT', 1, 40000.00, 35000.00, 40000.00, '2026-10-24 15:09:11'),
(7, 7, 4, 'MT GXT', 'JERSEY', 1, 40000.00, 18000.00, 40000.00, '2026-10-24 15:13:53'),
(8, 8, 1, 'jordan', 'suruwali', 1, 20000.00, 15000.00, 20000.00, '2026-10-24 15:40:19'),
(9, 9, 3, 'wide neck', 'dress', 1, 20000.00, 12000.00, 20000.00, '2026-10-24 15:50:33'),
(10, 10, 4, 'MT GXT', 'JERSEY', 1, 21000.00, 18000.00, 21000.00, '2026-10-25 10:00:22'),
(11, 11, 4, 'MT GXT', 'JERSEY', 2, 25000.00, 18000.00, 50000.00, '2026-10-25 10:09:31'),
(12, 12, 4, 'MT GXT', 'JERSEY', 3, 23000.00, 18000.00, 69000.00, '2026-10-25 10:12:16'),
(13, 13, 4, 'MT GXT', 'JERSEY', 1, 20000.00, 18000.00, 20000.00, '2026-10-26 09:54:49');

-- --------------------------------------------------------

--
-- Table structure for table `shop_sales`
--

CREATE TABLE `shop_sales` (
  `id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(15,2) NOT NULL,
  `total_price` decimal(15,2) NOT NULL,
  `cost_price` decimal(15,2) DEFAULT 0.00,
  `profit` decimal(15,2) DEFAULT 0.00,
  `customer_name` varchar(255) DEFAULT NULL,
  `customer_phone` varchar(50) DEFAULT NULL,
  `payment_method` enum('cash','mobile','bank') DEFAULT 'cash',
  `notes` varchar(500) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `is_reversed` tinyint(1) DEFAULT 0,
  `reversed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_in`
--

CREATE TABLE `stock_in` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `cost_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `supplier` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_in`
--

INSERT INTO `stock_in` (`id`, `product_id`, `qty`, `cost_price`, `supplier`, `notes`, `created_at`) VALUES
(1, 1, 7, 0.00, NULL, 'Stock ya awali', '2026-10-11 17:44:54'),
(3, 3, 5, 0.00, NULL, 'Stock ya awali', '2026-10-11 17:48:39'),
(4, 4, 15, 0.00, NULL, 'Stock ya awali', '2026-10-11 17:57:02'),
(5, 5, 3, 0.00, NULL, 'Stock ya awali', '2026-10-11 17:58:02'),
(6, 5, 6, 0.00, NULL, 'Ongeza stock', '2026-10-11 17:58:34'),
(7, 6, 5, 0.00, NULL, 'Stock ya awali', '2026-10-12 11:08:16');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` varchar(50) DEFAULT 'Admin',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` datetime DEFAULT NULL,
  `last_ip` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `role`, `created_at`, `last_login`, `last_ip`) VALUES
(6, 'maggie', '$2y$10$/R2UA0pKT/R2fF8cHrVO/udCQnxlfk4eUsKerKAe8MCUwHvUF7lGm', 'Maggie', 'Admin', '2026-10-24 16:13:34', NULL, NULL),
(7, 'debora', '$2y$10$rPrJAI6PbEFPo6M3XuxZYO7nHJqxUziLFUaFfcrVdCk.vBa1zjrsa', 'Debora', 'User', '2026-10-24 16:13:34', NULL, NULL),
(9, 'george', '$2y$10$IedOgldxY8sDBi6WkP.7NuTvWzwFn0IqS5/O/C8SVsmeMr7dDo9pi', 'George', 'User', '2026-10-26 10:28:27', NULL, NULL),
(10, 'witness', '$2y$10$eIfRgPRJSa3wO2YqRwYnde./1/2HbN6nTf4WdlStiaXAv7MnST61G', 'Witness', 'User', '2026-10-26 10:30:39', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `wakala_accounts`
--

CREATE TABLE `wakala_accounts` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `category` enum('mobile','lipa_namba','bank') NOT NULL,
  `current_float` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `wakala_accounts`
--

INSERT INTO `wakala_accounts` (`id`, `name`, `category`, `current_float`, `created_at`) VALUES
(1, 'Airtel Money', 'mobile', 0.00, '2026-10-11 05:00:43'),
(2, 'M-Pesa', 'mobile', 0.00, '2026-10-11 05:00:43'),
(3, 'HaloPesa', 'mobile', 0.00, '2026-10-11 05:00:43'),
(4, 'Mixx by Yas (Tigo)', 'mobile', 0.00, '2026-10-11 05:00:43'),
(5, 'Lipa Namba - Mixx by Yas', 'lipa_namba', 0.00, '2026-10-11 05:00:43'),
(6, 'Lipa Namba - M-Pesa', 'lipa_namba', 0.00, '2026-10-11 05:00:43'),
(7, 'Lipa Namba - Airtel Money', 'lipa_namba', 0.00, '2026-10-11 05:00:43'),
(8, 'NMB Bank', 'bank', 0.00, '2026-10-11 05:00:43'),
(9, 'CRDB Bank', 'bank', 0.00, '2026-10-11 05:00:43'),
(10, 'NBC Bank', 'bank', 0.00, '2026-10-11 05:00:43');

-- --------------------------------------------------------

--
-- Table structure for table `wakala_transactions`
--

CREATE TABLE `wakala_transactions` (
  `id` int(11) NOT NULL,
  `account_id` int(11) NOT NULL,
  `tx_type` enum('deposit','withdraw','topup_float','profit') NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `edited_by` int(11) DEFAULT NULL,
  `edited_at` datetime DEFAULT NULL,
  `original_amount` decimal(15,2) DEFAULT NULL,
  `is_reversed` tinyint(1) DEFAULT 0,
  `reversed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `wakala_transactions`
--

INSERT INTO `wakala_transactions` (`id`, `account_id`, `tx_type`, `amount`, `description`, `user_id`, `ip_address`, `edited_by`, `edited_at`, `original_amount`, `is_reversed`, `reversed_at`, `created_at`) VALUES
(1, 1, 'withdraw', 400000.00, '', NULL, NULL, 7, NULL, NULL, 1, '2026-10-27 08:28:57', '2026-10-11 05:28:25'),
(2, 2, 'withdraw', 960000.00, '', NULL, NULL, 7, NULL, NULL, 1, '2026-10-27 08:28:53', '2026-10-11 06:02:55'),
(3, 1, '', 100000.00, 'Kamisheni ya October 2026', NULL, NULL, 7, NULL, NULL, 1, '2026-10-27 08:28:50', '2026-10-11 07:15:35'),
(4, 2, '', 120000.00, 'Kamisheni ya October 2026', NULL, NULL, 7, NULL, NULL, 1, '2026-10-27 08:28:46', '2026-10-11 07:16:10'),
(5, 4, '', 100000.00, 'Kamisheni ya October 2026', NULL, NULL, 7, NULL, NULL, 1, '2026-10-27 08:28:42', '2026-10-11 07:16:43'),
(6, 5, 'withdraw', 20000.00, '', NULL, NULL, 7, NULL, NULL, 1, '2026-10-27 08:28:37', '2026-10-11 07:52:54'),
(7, 5, 'profit', 1000.00, 'Faida: withdraw', NULL, NULL, NULL, NULL, NULL, 0, NULL, '2026-10-11 07:52:54'),
(8, 5, 'withdraw', 20000.00, '', NULL, NULL, 7, NULL, NULL, 1, '2026-10-27 08:28:34', '2026-10-11 07:56:31'),
(9, 5, 'profit', 1000.00, 'Faida: withdraw', NULL, NULL, NULL, NULL, NULL, 0, NULL, '2026-10-11 07:56:31'),
(10, 6, 'withdraw', 40000000.00, '', NULL, NULL, 7, NULL, NULL, 1, '2026-10-27 08:28:30', '2026-10-11 07:57:53'),
(11, 6, 'profit', 20000.00, 'Faida: withdraw', NULL, NULL, NULL, NULL, NULL, 0, NULL, '2026-10-11 07:57:53'),
(12, 3, 'withdraw', 200000.00, '', NULL, NULL, 7, NULL, NULL, 1, '2026-10-27 08:28:27', '2026-10-11 08:16:19'),
(13, 5, 'deposit', 2000.00, '', NULL, NULL, 7, NULL, NULL, 1, '2026-10-27 08:28:23', '2026-10-11 09:17:51'),
(14, 5, 'profit', 500.00, 'Faida: deposit', NULL, NULL, NULL, NULL, NULL, 0, NULL, '2026-10-11 09:17:51'),
(15, 8, 'withdraw', 6200.00, 'Matumizi: chakula', NULL, NULL, 7, NULL, NULL, 1, '2026-10-27 08:28:20', '2026-10-11 09:26:39'),
(16, 8, '', 300000.00, 'Kamisheni ya October 2026', NULL, NULL, 7, NULL, NULL, 1, '2026-10-27 08:28:08', '2026-10-11 10:14:24'),
(17, 1, 'withdraw', 20000.00, 'Matumizi: umeme', NULL, NULL, 7, NULL, NULL, 1, '2026-10-27 08:28:12', '2026-10-14 12:23:34'),
(18, 1, 'deposit', 30001.00, '', 1, '::1', 7, NULL, NULL, 1, '2026-10-27 08:28:04', '2026-10-24 14:27:25'),
(19, 1, 'deposit', 10000.00, 'Manual deposit', 1, '::1', 7, NULL, NULL, 1, '2026-10-27 08:28:00', '2026-10-24 15:38:37'),
(20, 1, 'deposit', 400000.00, 'Manual deposit', 1, '::1', 7, NULL, NULL, 1, '2026-10-27 08:27:55', '2026-10-24 15:39:04'),
(21, 1, 'deposit', 20000.00, 'Duka: RCP-20261024-0005', 1, '::1', 7, NULL, NULL, 1, '2026-10-27 08:27:51', '2026-10-24 15:40:19'),
(22, 1, 'deposit', 20000.00, 'DUKA: Risiti RCP-20261024-0006', 1, '::1', 7, NULL, NULL, 1, '2026-10-27 08:27:47', '2026-10-24 15:50:33'),
(23, 5, 'withdraw', 22000.00, 'Manual withdraw', 8, '::1', 7, NULL, NULL, 1, '2026-10-27 08:27:44', '2026-10-25 09:34:03'),
(24, 1, 'withdraw', 59999.00, 'Manual withdraw', 8, '::1', 7, NULL, NULL, 1, '2026-10-27 08:27:40', '2026-10-25 09:34:59'),
(25, 6, 'withdraw', 200000.00, 'Manual withdraw', 8, '::1', 7, NULL, NULL, 1, '2026-10-27 08:27:37', '2026-10-25 09:35:15'),
(26, 5, 'withdraw', 10000.00, '', 8, '::1', 7, NULL, NULL, 1, '2026-10-27 08:27:33', '2026-10-25 09:56:29'),
(27, 5, 'profit', 1000.00, 'Faida: withdraw', 8, '::1', NULL, NULL, NULL, 0, NULL, '2026-10-25 09:56:29'),
(28, 1, 'deposit', 2000.00, '', 8, '::1', 7, NULL, NULL, 1, '2026-10-27 08:27:29', '2026-10-25 09:58:20'),
(29, 1, 'deposit', 21000.00, 'DUKA: Risiti RCP-20261025-0001', 8, '::1', 7, NULL, NULL, 1, '2026-10-27 08:27:26', '2026-10-25 10:00:22'),
(30, 6, 'deposit', 50000.00, 'DUKA: Risiti RCP-20261025-0002', 8, '::1', 7, NULL, NULL, 1, '2026-10-27 08:27:22', '2026-10-25 10:09:31'),
(31, 9, 'deposit', 2700000.00, '', 6, '::1', 7, NULL, NULL, 1, '2026-10-27 08:27:18', '2026-10-26 09:33:52'),
(32, 6, 'withdraw', 10000.00, '', 6, '::1', 7, NULL, NULL, 1, '2026-10-27 08:27:15', '2026-10-26 09:49:27'),
(33, 6, 'profit', 500.00, 'Faida: withdraw', 6, '::1', NULL, NULL, NULL, 0, NULL, '2026-10-26 09:49:27'),
(34, 1, 'deposit', 20000.00, 'DUKA: Risiti RCP-20261026-0001', 6, '::1', 7, NULL, NULL, 1, '2026-10-27 08:27:11', '2026-10-26 09:54:49'),
(35, 7, 'withdraw', 20000.00, 'Matumizi: dukani', NULL, NULL, 7, NULL, NULL, 1, '2026-10-27 08:27:07', '2026-10-26 09:59:14');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `capital_logs`
--
ALTER TABLE `capital_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `capital_log_audit`
--
ALTER TABLE `capital_log_audit`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_log` (`capital_log_id`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `cash_vault`
--
ALTER TABLE `cash_vault`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `commissions`
--
ALTER TABLE `commissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_commission` (`account_id`,`month`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `account_id` (`account_id`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`ip`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_type` (`type`),
  ADD KEY `idx_name` (`name`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_receipt` (`receipt_no`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_lipa_acc` (`lipa_account_id`);

--
-- Indexes for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sale` (`sale_id`),
  ADD KEY `idx_product` (`product_id`);

--
-- Indexes for table `shop_sales`
--
ALTER TABLE `shop_sales`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_product` (`product_id`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indexes for table `stock_in`
--
ALTER TABLE `stock_in`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_product` (`product_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `wakala_accounts`
--
ALTER TABLE `wakala_accounts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `wakala_transactions`
--
ALTER TABLE `wakala_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `account_id` (`account_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_tx_type` (`tx_type`),
  ADD KEY `idx_reversed` (`is_reversed`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `capital_logs`
--
ALTER TABLE `capital_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `capital_log_audit`
--
ALTER TABLE `capital_log_audit`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `cash_vault`
--
ALTER TABLE `cash_vault`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `commissions`
--
ALTER TABLE `commissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `sale_items`
--
ALTER TABLE `sale_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `shop_sales`
--
ALTER TABLE `shop_sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_in`
--
ALTER TABLE `stock_in`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `wakala_accounts`
--
ALTER TABLE `wakala_accounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `wakala_transactions`
--
ALTER TABLE `wakala_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `capital_logs`
--
ALTER TABLE `capital_logs`
  ADD CONSTRAINT `fk_capital_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `commissions`
--
ALTER TABLE `commissions`
  ADD CONSTRAINT `commissions_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `wakala_accounts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD CONSTRAINT `fk_sale_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_sale_items_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `stock_in`
--
ALTER TABLE `stock_in`
  ADD CONSTRAINT `fk_stock_in_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wakala_transactions`
--
ALTER TABLE `wakala_transactions`
  ADD CONSTRAINT `wakala_transactions_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `wakala_accounts` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
