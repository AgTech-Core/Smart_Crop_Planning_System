-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
<<<<<<< HEAD
-- Generation Time: Apr 30, 2026 at 02:21 AM
=======
-- Generation Time: Apr 30, 2026 at 02:36 AM
>>>>>>> 06cdddbcea829992a73afeea45a4d4b5e5705376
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
-- Database: `smartcrop_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `admin_id` int(11) NOT NULL,
  `admin_name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reset_code` varchar(6) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `crops`
--

CREATE TABLE `crops` (
  `crop_id` int(11) NOT NULL,
  `crop_name` varchar(100) NOT NULL,
  `season` enum('wet','dry','both') NOT NULL,
  `description` text DEFAULT NULL,
  `ideal_temp_min` decimal(4,1) DEFAULT NULL,
  `ideal_temp_max` decimal(4,1) DEFAULT NULL,
  `rain_tolerant` tinyint(1) NOT NULL DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `price_per_kg` decimal(8,2) DEFAULT NULL,
  `price_updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `planting_notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `crop_history`
--

CREATE TABLE `crop_history` (
  `history_id` int(11) NOT NULL,
  `farmer_id` int(11) NOT NULL,
  `date_generated` timestamp NOT NULL DEFAULT current_timestamp(),
  `crop_id` int(11) NOT NULL,
  `match_soil` varchar(50) DEFAULT NULL,
  `match_water` varchar(50) DEFAULT NULL,
  `match_weather` enum('Clear sky','Sunny','Partly cloudy','Foggy','Drizzle','Rain','Snow','Rain showers','Thunderstorm','Unknown') DEFAULT NULL,
  `match_season` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `crop_planting_months`
--

CREATE TABLE `crop_planting_months` (
  `id` int(11) NOT NULL,
  `crop_id` int(11) NOT NULL,
  `month_at` tinyint(2) NOT NULL,
  `month_type` enum('best','possible') NOT NULL DEFAULT 'best'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `crop_soil_requirements`
--

CREATE TABLE `crop_soil_requirements` (
  `crop_id` int(11) NOT NULL,
  `soil_type` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `crop_water_requirements`
--

CREATE TABLE `crop_water_requirements` (
  `crop_id` int(11) NOT NULL,
  `water_source` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `soil_types`
--

CREATE TABLE `soil_types` (
  `id` int(11) NOT NULL,
  `type_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `soil_types`
--

INSERT INTO `soil_types` (`id`, `type_name`) VALUES
(6, 'chalky'),
(1, 'clay'),
(3, 'loamy'),
(5, 'peaty'),
(2, 'sandy'),
(4, 'silty');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `user_name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reset_code` varchar(6) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `land_area_hectares` decimal(5,2) DEFAULT NULL,
  `soil_type` varchar(50) DEFAULT NULL,
  `water_source` varchar(50) DEFAULT NULL,
  `current_crops` varchar(100) DEFAULT NULL,
  `past_crops` varchar(100) DEFAULT NULL,
  `failed_crops` varchar(100) DEFAULT NULL,
  `budget_range` enum('low','medium','high') DEFAULT NULL,
  `farming_experience_years` int(11) DEFAULT NULL,
  `priority` enum('maximize_profit','minimize_risk','both') DEFAULT NULL,
  `profile_updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `water_sources`
--

<<<<<<< HEAD
=======
INSERT INTO `users` (`user_id`, `user_name`, `email`, `password`, `created_at`, `reset_code`, `location`, `land_area_hectares`, `soil_type`, `water_source`, `current_crops`, `past_crops`, `failed_crops`, `budget_range`, `farming_experience_years`, `priority`, `profile_updated_at`) VALUES
(1, 'Glanz', 'glanz@example.com', '$2y$10$4cN1Xy5VmSqCOrKunLYRLejmq0h03ZaFdIJ4C5yqH8Vr1s033965e', '2026-04-30 00:24:24', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-30 00:24:24');

-- --------------------------------------------------------

--
-- Table structure for table `water_sources`
--

>>>>>>> 06cdddbcea829992a73afeea45a4d4b5e5705376
CREATE TABLE `water_sources` (
  `id` int(11) NOT NULL,
  `source_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `water_sources`
--

INSERT INTO `water_sources` (`id`, `source_name`) VALUES
(6, 'canal'),
(1, 'irrigation'),
(2, 'rainfed'),
(5, 'reservoir'),
(4, 'river'),
(3, 'well');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `crops`
--
ALTER TABLE `crops`
  ADD PRIMARY KEY (`crop_id`);

--
-- Indexes for table `crop_history`
--
ALTER TABLE `crop_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `farmer_id` (`farmer_id`),
  ADD KEY `crop_id` (`crop_id`);

--
-- Indexes for table `crop_planting_months`
--
ALTER TABLE `crop_planting_months`
  ADD PRIMARY KEY (`id`),
  ADD KEY `crop_id` (`crop_id`);

--
-- Indexes for table `crop_soil_requirements`
--
ALTER TABLE `crop_soil_requirements`
  ADD PRIMARY KEY (`crop_id`,`soil_type`);

--
-- Indexes for table `crop_water_requirements`
--
ALTER TABLE `crop_water_requirements`
  ADD PRIMARY KEY (`crop_id`,`water_source`);

--
-- Indexes for table `soil_types`
--
ALTER TABLE `soil_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `type_name` (`type_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `water_sources`
--
ALTER TABLE `water_sources`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `source_name` (`source_name`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `crops`
--
ALTER TABLE `crops`
  MODIFY `crop_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `crop_history`
--
ALTER TABLE `crop_history`
  MODIFY `history_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `crop_planting_months`
--
ALTER TABLE `crop_planting_months`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `soil_types`
--
ALTER TABLE `soil_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `water_sources`
--
ALTER TABLE `water_sources`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `water_sources`
--
ALTER TABLE `water_sources`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `crop_history`
--
ALTER TABLE `crop_history`
  ADD CONSTRAINT `ch_crop_fk` FOREIGN KEY (`crop_id`) REFERENCES `crops` (`crop_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ch_farmer_fk` FOREIGN KEY (`farmer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `crop_planting_months`
--
ALTER TABLE `crop_planting_months`
  ADD CONSTRAINT `cpm_crop_fk` FOREIGN KEY (`crop_id`) REFERENCES `crops` (`crop_id`) ON DELETE CASCADE;

--
-- Constraints for table `crop_soil_requirements`
--
ALTER TABLE `crop_soil_requirements`
  ADD CONSTRAINT `csr_crop_fk` FOREIGN KEY (`crop_id`) REFERENCES `crops` (`crop_id`) ON DELETE CASCADE;

--
-- Constraints for table `crop_water_requirements`
--
ALTER TABLE `crop_water_requirements`
  ADD CONSTRAINT `cwr_crop_fk` FOREIGN KEY (`crop_id`) REFERENCES `crops` (`crop_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;