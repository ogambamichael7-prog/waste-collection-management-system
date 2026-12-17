-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 17, 2026 at 07:49 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `waste_management_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `admin_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `role` enum('Main Admin','Staff Admin') NOT NULL DEFAULT 'Staff Admin'
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`admin_id`, `full_name`, `email`, `password`, `created_at`, `role`) VALUES
(1, 'Michael Ogamba', 'ogambamichael7@gmail.com', '$2y$10$Iv8HvLhwMfawsKNF2/kGBuhhCcSlVicj1f9i1RHh5McU4h0tkaeDi', '2026-11-18 08:39:05', 'Main Admin'),
(2, 'gift navade', 'navade@gmail.com', '$2y$10$abBVuraSAmPLR1Uj9iebeeIfAspFQwt6TxF7lGpLIi1SDy7XabYfO', '2026-11-18 08:59:26', 'Staff Admin');

-- --------------------------------------------------------

--
-- Table structure for table `collection_records`
--

CREATE TABLE `collection_records` (
  `record_id` int(11) NOT NULL,
  `schedule_id` int(11) NOT NULL,
  `actual_date` date NOT NULL,
  `actual_time` time NOT NULL,
  `notes` text DEFAULT NULL,
  `recorded_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `collection_records`
--

INSERT INTO `collection_records` (`record_id`, `schedule_id`, `actual_date`, `actual_time`, `notes`, `recorded_at`) VALUES
(1, 1, '2026-08-21', '07:10:00', 'Waste collection completed successfully. All waste bins were emptied.', '2026-11-19 06:34:51'),
(2, 5, '2026-12-14', '12:19:00', 'Collection was done on time.', '2026-12-14 09:19:38'),
(3, 4, '2026-12-13', '09:14:00', 'This was the fastest collection', '2026-12-14 09:20:37'),
(4, 6, '2026-12-11', '17:09:00', 'Had an issue with Verifying of ID\'s on the gate.', '2026-12-14 09:22:01');

-- --------------------------------------------------------

--
-- Table structure for table `locations`
--

CREATE TABLE `locations` (
  `location_id` int(11) NOT NULL,
  `location_name` varchar(100) NOT NULL,
  `area` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `locations`
--

INSERT INTO `locations` (`location_id`, `location_name`, `area`, `description`, `created_at`) VALUES
(2, 'main campus', 'Nairobi', 'main waste collection point', '2026-11-18 09:58:51'),
(3, 'Dagoretti Market', 'Nairobi', 'near the market place behind the vendors station', '2026-11-19 07:16:15'),
(4, 'AIU', 'Nairobi', 'Campus Library', '2026-11-19 07:16:35'),
(5, 'Karinde', 'Nairobi', 'Opposite P.C.E.A church', '2026-11-19 07:17:10'),
(6, 'Ruaka', 'Nairobi', 'backstreet', '2026-11-19 10:51:51');

-- --------------------------------------------------------

--
-- Table structure for table `schedules`
--

CREATE TABLE `schedules` (
  `schedule_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `team_id` int(11) NOT NULL,
  `scheduled_date` date NOT NULL,
  `scheduled_time` time NOT NULL,
  `status` enum('Pending','In Progress','Completed') DEFAULT 'Pending',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `schedules`
--

INSERT INTO `schedules` (`schedule_id`, `location_id`, `team_id`, `scheduled_date`, `scheduled_time`, `status`, `created_at`) VALUES
(1, 2, 1, '2026-08-21', '07:05:00', 'Completed', '2026-11-19 06:24:20'),
(4, 4, 4, '2026-12-13', '09:05:00', 'Completed', '2026-11-19 07:23:47'),
(5, 3, 3, '2026-12-14', '10:00:00', 'Completed', '2026-11-19 07:24:24'),
(6, 5, 1, '2026-12-12', '21:00:00', 'Completed', '2026-11-19 07:24:51'),
(7, 6, 2, '2026-12-11', '08:09:00', 'Completed', '2026-11-19 10:52:35');

-- --------------------------------------------------------

--
-- Table structure for table `teams`
--

CREATE TABLE `teams` (
  `team_id` int(11) NOT NULL,
  `team_name` varchar(100) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `teams`
--

INSERT INTO `teams` (`team_id`, `team_name`, `contact_person`, `phone`, `created_at`) VALUES
(1, 'Green Warriors', 'Clive', '0724567870', '2026-11-18 10:04:27'),
(2, 'Wagenge', 'Musanka', '0790427567', '2026-11-19 07:18:10'),
(3, 'Blue code', 'Kong', '0726287866', '2026-11-19 07:18:39'),
(4, 'Walalagiz', 'Jared', '0724658349', '2026-11-19 07:19:10');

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
-- Indexes for table `collection_records`
--
ALTER TABLE `collection_records`
  ADD PRIMARY KEY (`record_id`),
  ADD UNIQUE KEY `schedule_id` (`schedule_id`);

--
-- Indexes for table `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`location_id`);

--
-- Indexes for table `schedules`
--
ALTER TABLE `schedules`
  ADD PRIMARY KEY (`schedule_id`),
  ADD KEY `location_id` (`location_id`),
  ADD KEY `team_id` (`team_id`);

--
-- Indexes for table `teams`
--
ALTER TABLE `teams`
  ADD PRIMARY KEY (`team_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `collection_records`
--
ALTER TABLE `collection_records`
  MODIFY `record_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `locations`
--
ALTER TABLE `locations`
  MODIFY `location_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `schedules`
--
ALTER TABLE `schedules`
  MODIFY `schedule_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `teams`
--
ALTER TABLE `teams`
  MODIFY `team_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `collection_records`
--
ALTER TABLE `collection_records`
  ADD CONSTRAINT `collection_records_ibfk_1` FOREIGN KEY (`schedule_id`) REFERENCES `schedules` (`schedule_id`);

--
-- Constraints for table `schedules`
--
ALTER TABLE `schedules`
  ADD CONSTRAINT `schedules_ibfk_1` FOREIGN KEY (`location_id`) REFERENCES `locations` (`location_id`),
  ADD CONSTRAINT `schedules_ibfk_2` FOREIGN KEY (`team_id`) REFERENCES `teams` (`team_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
