-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 24, 2025 at 12:52 AM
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
-- Database: `parkspace_lebanon`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','superAdmin') DEFAULT 'admin',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `name`, `email`, `password`, `role`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Super Administrator', 'admin33@gmail.com', 'admin123', 'superAdmin', 'active', '2025-08-19 23:21:42', '2025-08-23 17:28:07'),
(2, 'jenny', 'jenny22@gmail.com', 'jenny12', 'admin', 'active', '2025-08-19 23:22:39', '2025-08-23 17:28:24'),
(3, 'jen', 'jen@jen.com', 'jennyyy123', 'admin', 'active', '2025-08-20 07:04:50', '2025-08-23 17:28:54'),
(4, 'jennyy', 'jennyy@gmail.com', 'JoelleJenny', 'admin', 'active', '2025-08-20 07:11:16', '2025-08-23 17:29:07');

--
-- Triggers `admins`
--
DELIMITER $$
CREATE TRIGGER `admins_bu` BEFORE UPDATE ON `admins` FOR EACH ROW BEGIN
                    SET NEW.updated_at = CURRENT_TIMESTAMP;
                    IF NEW.status IS NULL OR NEW.status = '' THEN
                        SET NEW.status = 'inactive';
                    END IF;
                END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `parking_spots`
--

CREATE TABLE `parking_spots` (
  `id` int(11) NOT NULL,
  `spot_number` int(11) NOT NULL,
  `status` enum('available','occupied','reserved') DEFAULT 'available',
  `spot_type` varchar(50) NOT NULL,
  `distance` varchar(10) NOT NULL,
  `price_modifier` decimal(3,2) NOT NULL,
  `side` enum('left','right') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `parking_spots`
--

INSERT INTO `parking_spots` (`id`, `spot_number`, `status`, `spot_type`, `distance`, `price_modifier`, `side`, `created_at`, `updated_at`) VALUES
(1, 1, 'available', 'Premium', '5m', 1.20, 'left', '2025-08-19 23:07:57', '2025-08-19 23:07:57'),
(2, 2, 'available', 'Standard', '8m', 1.00, 'left', '2025-08-19 23:07:57', '2025-08-19 23:07:57'),
(3, 3, 'available', 'Standard', '12m', 1.00, 'right', '2025-08-19 23:07:57', '2025-08-19 23:07:57'),
(4, 4, 'available', 'Economy', '15m', 0.80, 'right', '2025-08-19 23:07:57', '2025-08-19 23:07:57');

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `spot_number` varchar(10) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_phone` varchar(20) DEFAULT NULL,
  `customer_email` varchar(100) DEFAULT NULL,
  `start_time` timestamp NULL DEFAULT current_timestamp(),
  `end_time` timestamp NULL DEFAULT NULL,
  `status` enum('active','completed','cancelled') DEFAULT 'active',
  `amount` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `license_plate` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_deleted` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `license_plate`, `password`, `status`, `active`, `created_at`, `updated_at`, `is_deleted`) VALUES
(2, 'joel dia', 'joeldia004@gmail.com', '81684993', '1234', 'carparking12', 'active', 1, '2025-08-21 20:43:44', '2025-08-21 22:11:47', 0),
(3, 'joelle dia', 'diajoelle@gmail.com', '81684993', '234567', '$2y$10$lzfvSlRT/s6J98cQXLq.nO0I.xNbr/rYT.fAWzYWqCHVi6UIxgvmC', 'active', 1, '2025-08-21 22:14:14', '2025-08-21 22:14:14', 0);

--
-- Triggers `users`
--
DELIMITER $$
CREATE TRIGGER `trg_users_bi_mirror_activation` BEFORE INSERT ON `users` FOR EACH ROW BEGIN
                    IF NEW.active IS NULL AND NEW.status IS NULL THEN
                        SET NEW.status := 'active', NEW.active := 1;
                    ELSEIF NEW.active IS NOT NULL AND NEW.status IS NULL THEN
                        SET NEW.status := IF(NEW.active = 1, 'active', 'inactive');
                    ELSEIF NEW.status IS NOT NULL AND NEW.active IS NULL THEN
                        SET NEW.active := IF(NEW.status = 'active', 1, 0);
                    END IF;
                END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_users_bu_mirror_activation` BEFORE UPDATE ON `users` FOR EACH ROW BEGIN
                    IF NEW.active <> OLD.active THEN
                        SET NEW.status := IF(NEW.active = 1, 'active', 'inactive');
                    ELSEIF NEW.status <> OLD.status THEN
                        SET NEW.active := IF(NEW.status = 'active', 1, 0);
                    END IF;
                END
$$
DELIMITER ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_admins_status` (`status`),
  ADD KEY `idx_admins_email` (`email`);

--
-- Indexes for table `parking_spots`
--
ALTER TABLE `parking_spots`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `spot_number` (`spot_number`),
  ADD KEY `idx_parking_spots_status` (`status`),
  ADD KEY `idx_parking_spots_type` (`spot_type`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reservations_user` (`user_id`),
  ADD KEY `idx_reservations_spot` (`spot_number`),
  ADD KEY `idx_reservations_status` (`status`),
  ADD KEY `idx_reservations_created_at` (`created_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_email` (`email`),
  ADD KEY `idx_users_phone` (`phone`),
  ADD KEY `idx_users_license` (`license_plate`),
  ADD KEY `idx_users_status` (`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `parking_spots`
--
ALTER TABLE `parking_spots`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
