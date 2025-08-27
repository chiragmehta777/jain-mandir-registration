-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 01, 2025 at 10:17 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `neemuch_mandir`
--

-- --------------------------------------------------------

--
-- Table structure for table `additional_members`
--

CREATE TABLE `additional_members` (
  `id` int(11) NOT NULL,
  `main_id` int(11) DEFAULT NULL,
  `registration_no` int(11) NOT NULL,
  `member_registration_no` varchar(20) NOT NULL,
  `main_fullname` varchar(100) NOT NULL,
  `member_fullname` varchar(100) NOT NULL,
  `member_mobile` varchar(10) NOT NULL,
  `member_gender` enum('Male','Female') NOT NULL,
  `member_dob` date NOT NULL,
  `member_food` enum('Gujrati','Shodh','Sadharmi') NOT NULL,
  `member_photo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Table structure for table `registrations`
--

CREATE TABLE `registrations` (
  `id` int(11) NOT NULL,
  `registration_type` varchar(20) DEFAULT NULL,
  `registration_no` varchar(20) DEFAULT NULL,
  `main_fullname` varchar(100) NOT NULL,
  `main_mobile` varchar(10) NOT NULL,
  `main_whatsapp` varchar(10) NOT NULL,
  `main_email` varchar(100) NOT NULL,
  `main_gender` enum('Male','Female') NOT NULL,
  `main_dob` date NOT NULL,
  `main_food` enum('Gujrati','Shodh','Sadharmi') NOT NULL,
  `main_address` text NOT NULL,
  `main_place` varchar(100) NOT NULL,
  `main_pincode` varchar(6) NOT NULL,
  `main_state` varchar(50) NOT NULL,
  `main_blood_group` varchar(20) DEFAULT NULL,
  `main_image` varchar(255) NOT NULL,
  `main_vehicle` enum('Bus','Train','Own') NOT NULL,
  `main_arrival_date` date NOT NULL,
  `main_departure_date` date NOT NULL,
  `total_payment` int(11) DEFAULT NULL,
  `payment_status` varchar(50) DEFAULT 'Pending',
  `payment_id` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



--
-- Indexes for table `additional_members`
--
ALTER TABLE `additional_members`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_additional_member_registration` (`registration_no`),
  ADD KEY `idx_additional_member_main_name` (`main_fullname`);

--
-- Indexes for table `registrations`
--
ALTER TABLE `registrations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_registration_mobile` (`main_mobile`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `additional_members`
--
ALTER TABLE `additional_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=83;

--
-- AUTO_INCREMENT for table `registrations`
--
ALTER TABLE `registrations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=132;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
