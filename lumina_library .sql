-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Database: `lumina_library`
--

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

DROP DATABASE IF EXISTS `lumina_library`;
CREATE DATABASE `lumina_library` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `lumina_library`;

-- --------------------------------------------------------
-- Table structure for table `books`
-- --------------------------------------------------------

CREATE TABLE `books` (
  `id` int(11) NOT NULL,
  `title` varchar(120) NOT NULL,
  `author` varchar(120) NOT NULL,
  `genre` varchar(60) NOT NULL,
  `publication_year` int(11) NOT NULL,
  `description` text NOT NULL,
  `cover_image` varchar(150) NOT NULL DEFAULT 'little-women.png',
  `book_file` varchar(255) NOT NULL DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `books` (8 books)
--

INSERT INTO `books` (`id`, `title`, `author`, `genre`, `publication_year`, `description`, `cover_image`, `book_file`, `created_at`) VALUES
(1, 'Little Women', 'Louisa May Alcott', 'Classic Fiction', 1868, 'The lives, loves, and ambitions of the four March sisters growing up in New England.', 'little-women.png', 'little-women.txt', '2026-11-29 15:30:00'),
(2, 'Pride and Prejudice', 'Jane Austen', 'Classic Romance', 1813, 'A witty exploration of manners, marriage, and first impressions in Regency England.', 'pride-and-prejudice.png', 'pride-and-prejudice.txt', '2026-11-29 15:30:00'),
(3, 'The Secret Garden', 'Frances Hodgson Burnett', 'Classic Fiction', 1911, 'A lonely orphan discovers a hidden, walled garden that transforms her life and those around her.', 'the-secret-garden.png', 'the-secret-garden.txt', '2026-11-29 15:30:00'),
(4, 'Anne of Green Gables', 'L. M. Montgomery', 'Coming of Age', 1908, 'An imaginative, spirited orphan girl brings warmth and adventure to Green Gables.', 'anne-of-green-gables.png', 'anne-of-green-gables.txt', '2026-11-29 15:30:00'),
(5, 'A Little Princess', 'Frances Hodgson Burnett', 'Classic Fiction', 1905, 'Sara Crewe faces sudden hardship at a London boarding school while holding onto kindness and imagination.', 'a-little-princess.png', 'a-little-princess.txt', '2026-11-29 15:30:00'),
(6, 'Black Beauty', 'Anna Sewell', 'Classic Fiction', 1877, 'An autobiographical tale following a horse through different owners and life conditions, highlighting empathy and welfare.', 'black-beauty.png', 'black-beauty.txt', '2026-11-29 15:30:00'),
(7, 'Heidi', 'Johanna Spyri', 'Children Literature', 1881, 'A cheerful young girl grows up in the Swiss Alps and brings warmth and hope wherever she goes.', 'heidi.png', 'heidi.txt', '2026-11-29 15:30:00'),
(8, 'The Wind in the Willows', 'Kenneth Grahame', 'Classic Fiction', 1908, 'Adventures of loyal animal friends along the riverbank and countryside.', 'the-wind-in-the-willows.png', 'the-wind-in-the-willows.txt', '2026-11-29 15:30:00');

-- --------------------------------------------------------
-- Table structure for table `reviews`
-- --------------------------------------------------------

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `book_id`, `user_id`, `rating`, `comment`, `created_at`) VALUES
(1, 1, 1, 5, 'A timeless story about family and growth.', '2026-11-29 15:30:00');

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `failed_attempts` int(11) NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `role`, `failed_attempts`, `locked_until`, `created_at`) VALUES
(1, 'Test User', 'testuser2026@gmail.com', '$2y$10$3qaeM7deNe.roSWLBXDNFuiHGPWKOFX28UgkhyjLIqM2btowXxvUS', 'user', 0, NULL, '2026-11-29 15:30:00'),
(2, 'Attacker', 'test2@lumina.local', '$2y$10$8bgkGRzPK/1J4m88Ib8HQu2d7iMtt6O49Vwsx/6UVN4oyOOfL6tTa', 'user', 0, NULL, '2026-11-29 15:30:00'),
(3, 'admin', 'admin@example.com', '$2y$10$1ZAv2pjHpG/mM4Txm/PXa.sGEZ6BlX0aDXouzRGqbva5h1RpIIWsi', 'admin', 0, NULL, '2026-11-29 15:30:00');

-- --------------------------------------------------------
-- Triggers `users`
-- --------------------------------------------------------

DELIMITER $$
CREATE TRIGGER `prevent_admin_self_delete` BEFORE DELETE ON `users` FOR EACH ROW BEGIN
  IF OLD.role = 'admin' THEN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Admin accounts cannot be deleted from the database.';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------
-- Indexes and constraints
-- --------------------------------------------------------

ALTER TABLE `books`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reviews_book` (`book_id`),
  ADD KEY `idx_reviews_user` (`user_id`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

ALTER TABLE `books`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
