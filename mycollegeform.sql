-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 14, 2026 at 03:35 PM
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
-- Database: `mycollegeform`
--

-- --------------------------------------------------------

--
-- Table structure for table `contacts`
--

CREATE TABLE `contacts` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contacts`
--

INSERT INTO `contacts` (`id`, `name`, `email`, `phone`, `message`, `created_at`) VALUES
(1, 'Muhammad Asif Rashid', 'asifkhaaan8812@gmail.com', '3249171374', 'hi my name is muhammad asif rashid', '2026-02-14 11:04:36'),
(2, 'Muhammad Asif Rashid', 'asifkhaaan8812@gmail.com', '3249171374', 'hi my name is muhammad asif rashid', '2026-02-14 11:10:01'),
(3, 'Muhammad Asif Rashid', 'asifkhaaan8812@gmail.com', '3249171374', 'hi my name is muhammad asif rashid', '2026-02-14 11:15:46'),
(4, 'Muhammad Asif Rashid', 'asifkhaaan8812@gmail.com', '3249171374', 'hi my name is muhammad asif rashid', '2026-02-14 11:18:01');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `icon` varchar(50) DEFAULT '?',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `icon`, `created_at`) VALUES
(1, 'Computer Science', '\r\n                                    ?           ', '2026-02-14 07:48:51'),
(2, 'Software Engineering', '\r\n                                    ?️          ', '2026-02-14 07:48:51'),
(3, 'Information Technology', '📱', '2026-02-14 07:48:51'),
(4, 'Business Administration', '📊', '2026-02-14 07:48:51'),
(5, 'English', '📖', '2026-02-14 07:48:51'),
(6, 'Urdu', '📝', '2026-02-14 07:48:51'),
(7, 'Mathematics', '🧮', '2026-02-14 07:48:51'),
(8, 'Physics', '⚛️', '2026-02-14 07:48:51'),
(9, 'Chemistry', '🧪', '2026-02-14 07:48:51'),
(10, 'Biology', '🧬', '2026-02-14 07:48:51');

-- --------------------------------------------------------

--
-- Table structure for table `notes`
--

CREATE TABLE `notes` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `dept_id` int(11) NOT NULL,
  `sem_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `views` int(11) DEFAULT 0,
  `downloads` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notes`
--

INSERT INTO `notes` (`id`, `teacher_id`, `dept_id`, `sem_id`, `title`, `description`, `file_name`, `file_path`, `uploaded_at`, `views`, `downloads`) VALUES
(1, 1, 1, 1, 'hi', 'bi', '1771079164_1_699085fc7280d.pdf', 'D:\\xammp\\htdocs\\GCMS Website\\notes/uploads/1771079164_1_699085fc7280d.pdf', '2026-02-14 14:26:04', 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `semesters`
--

CREATE TABLE `semesters` (
  `id` int(11) NOT NULL,
  `department_id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `semesters`
--

INSERT INTO `semesters` (`id`, `department_id`, `name`) VALUES
(1, 1, 'Semester 1'),
(2, 1, 'Semester 2'),
(3, 1, 'Semester 3'),
(4, 1, 'Semester 4'),
(5, 1, 'Semester 5'),
(6, 1, 'Semester 6'),
(7, 1, 'Semester 7'),
(8, 1, 'Semester 8'),
(9, 2, 'Semester 1'),
(10, 2, 'Semester 2'),
(11, 2, 'Semester 3'),
(12, 2, 'Semester 4'),
(13, 2, 'Semester 5'),
(14, 2, 'Semester 6'),
(15, 2, 'Semester 7'),
(16, 2, 'Semester 8'),
(17, 3, 'Semester 1'),
(18, 3, 'Semester 2'),
(19, 3, 'Semester 3'),
(20, 3, 'Semester 4'),
(21, 3, 'Semester 5'),
(22, 3, 'Semester 6'),
(23, 3, 'Semester 7'),
(24, 3, 'Semester 8'),
(25, 4, 'Semester 1'),
(26, 4, 'Semester 2'),
(27, 4, 'Semester 3'),
(28, 4, 'Semester 4'),
(29, 4, 'Semester 5'),
(30, 4, 'Semester 6'),
(31, 4, 'Semester 7'),
(32, 4, 'Semester 8'),
(33, 5, 'Semester 1'),
(34, 5, 'Semester 2'),
(35, 5, 'Semester 3'),
(36, 5, 'Semester 4'),
(37, 5, 'Semester 5'),
(38, 5, 'Semester 6'),
(39, 5, 'Semester 7'),
(40, 5, 'Semester 8'),
(41, 6, 'Semester 1'),
(42, 6, 'Semester 2'),
(43, 6, 'Semester 3'),
(44, 6, 'Semester 4'),
(45, 6, 'Semester 5'),
(46, 6, 'Semester 6'),
(47, 6, 'Semester 7'),
(48, 6, 'Semester 8'),
(49, 7, 'Semester 1'),
(50, 7, 'Semester 2'),
(51, 7, 'Semester 3'),
(52, 7, 'Semester 4'),
(53, 7, 'Semester 5'),
(54, 7, 'Semester 6'),
(55, 7, 'Semester 7'),
(56, 7, 'Semester 8'),
(57, 8, 'Semester 1'),
(58, 8, 'Semester 2'),
(59, 8, 'Semester 3'),
(60, 8, 'Semester 4'),
(61, 8, 'Semester 5'),
(62, 8, 'Semester 6'),
(63, 8, 'Semester 7'),
(64, 8, 'Semester 8'),
(65, 9, 'Semester 1'),
(66, 9, 'Semester 2'),
(67, 9, 'Semester 3'),
(68, 9, 'Semester 4'),
(69, 9, 'Semester 5'),
(70, 9, 'Semester 6'),
(71, 9, 'Semester 7'),
(72, 9, 'Semester 8'),
(73, 10, 'Semester 1'),
(74, 10, 'Semester 2'),
(75, 10, 'Semester 3'),
(76, 10, 'Semester 4'),
(77, 10, 'Semester 5'),
(78, 10, 'Semester 6'),
(79, 10, 'Semester 7'),
(80, 10, 'Semester 8');

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

CREATE TABLE `teachers` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `is_approved` tinyint(1) DEFAULT 0,
  `approval_date` timestamp NULL DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`id`, `name`, `email`, `password`, `department`, `profile_image`, `is_active`, `is_approved`, `approval_date`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'Muhammad Asif Rashid', 'asifkhaaan8812@gmail.com', '$2y$10$DNx0L6g.6oDdGSDkeye1CucGVZ99jJU1okupKXkkleYaObJtSvED.', 'Computer Science', NULL, 1, 1, '2026-02-14 10:40:04', '2026-02-14 11:45:01', '2026-02-14 10:34:39', '2026-02-14 11:45:01');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notes`
--
ALTER TABLE `notes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `dept_id` (`dept_id`),
  ADD KEY `sem_id` (`sem_id`);

--
-- Indexes for table `semesters`
--
ALTER TABLE `semesters`
  ADD PRIMARY KEY (`id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `notes`
--
ALTER TABLE `notes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `semesters`
--
ALTER TABLE `semesters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- AUTO_INCREMENT for table `teachers`
--
ALTER TABLE `teachers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `notes`
--
ALTER TABLE `notes`
  ADD CONSTRAINT `notes_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notes_ibfk_2` FOREIGN KEY (`dept_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notes_ibfk_3` FOREIGN KEY (`sem_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `semesters`
--
ALTER TABLE `semesters`
  ADD CONSTRAINT `semesters_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
