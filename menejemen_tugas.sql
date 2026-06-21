-- phpMyAdmin SQL Dump
-- version 5.2.1deb3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Feb 05, 2026 at 07:02 AM
-- Server version: 8.0.44-0ubuntu0.24.04.2
-- PHP Version: 8.3.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `menejemen_tugas`
--

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

CREATE TABLE `tasks` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `judul` varchar(255) NOT NULL,
  `status` enum('pending','completed','verified') DEFAULT 'pending',
  `admin_verified` enum('pending','approved') DEFAULT 'pending',
  `deadline` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `foto_path` varchar(255) DEFAULT NULL,
  `uploaded_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tasks`
--

INSERT INTO `tasks` (`id`, `user_id`, `judul`, `status`, `admin_verified`, `deadline`, `created_at`, `updated_at`, `foto_path`, `uploaded_at`) VALUES
(4, 2, 'membuat web crud', 'verified', 'approved', '2026-02-04', '2026-02-04 14:33:24', '2026-02-04 14:45:58', 'uploads/tasks/task_4_1770215770.png', '2026-02-04 14:36:10'),
(5, 2, 'membuat kue', 'verified', 'approved', '2026-02-04', '2026-02-04 14:44:16', '2026-02-04 14:46:03', 'uploads/tasks/task_5_1770216289.png', '2026-02-04 14:44:49'),
(6, 5, 'mencatat lks hal 28', 'pending', 'pending', '2026-02-04', '2026-02-04 15:01:52', '2026-02-04 15:01:52', NULL, NULL),
(7, 2, 'mwmbuat video masak', 'completed', 'pending', '2026-02-05', '2026-02-05 02:12:40', '2026-02-05 02:14:55', 'uploads/tasks/task_7_1770257695.png', '2026-02-05 02:14:55'),
(8, 7, 'membuat web', 'pending', 'pending', '2026-02-05', '2026-02-05 06:03:29', '2026-02-05 06:03:29', NULL, NULL),
(9, 7, 'membuat web crud', 'verified', 'approved', '2026-02-10', '2026-02-05 06:03:59', '2026-02-05 06:05:16', 'uploads/tasks/task_9_1770271474.png', '2026-02-05 06:04:34');

-- --------------------------------------------------------

--
-- Table structure for table `task_photos`
--

CREATE TABLE `task_photos` (
  `id` int NOT NULL,
  `task_id` int NOT NULL,
  `foto_path` varchar(255) NOT NULL,
  `uploaded_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('admin','user') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`) VALUES
(1, 'admin', '0192023a7bbd73250516f069df18b500', 'admin'),
(2, 'user', '6ad14ba9986e3615423dfca256d04e3f', 'user'),
(4, 'abuy', '243cb6c6fb388c0c42c25395e060a341', 'user'),
(5, 'ghana', '827ccb0eea8a706c4c34a16891f84e7b', 'user'),
(7, 'pak rizal', '202cb962ac59075b964b07152d234b70', 'user');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `task_photos`
--
ALTER TABLE `task_photos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `task_id` (`task_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `task_photos`
--
ALTER TABLE `task_photos`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `task_photos`
--
ALTER TABLE `task_photos`
  ADD CONSTRAINT `task_photos_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
