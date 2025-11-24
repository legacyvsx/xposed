- phpMyAdmin SQL Dump
-- version 4.9.5deb2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Nov 24, 2025 at 01:12 AM
-- Server version: 8.0.42-0ubuntu0.20.04.1
-- PHP Version: 7.4.3-4ubuntu2.29

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

--
-- Database: `xposed`
--

-- --------------------------------------------------------

--
-- Table structure for table `xposed`
--

CREATE TABLE `xposed` (
  `name` varchar(50) NOT NULL,
  `real_lat` double NOT NULL,
  `real_long` double NOT NULL,
  `real_city` varchar(255) DEFAULT NULL,
  `fake_lat` double NOT NULL,
  `fake_long` double NOT NULL,
  `exp_date` varchar(50) NOT NULL,
  `type` varchar(200) NOT NULL,
  `followers` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `xposed`
--
ALTER TABLE `xposed`
  ADD PRIMARY KEY (`name`);
COMMIT;
