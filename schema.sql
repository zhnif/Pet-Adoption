-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               10.4.32-MariaDB - mariadb.org binary distribution
-- Server OS:                    Win64
-- HeidiSQL Version:             12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for pet_adoption
DROP DATABASE IF EXISTS `pet_adoption`;
CREATE DATABASE IF NOT EXISTS `pet_adoption` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;
USE `pet_adoption`;

-- Dumping structure for table pet_adoption.adoption_requests
DROP TABLE IF EXISTS `adoption_requests`;
CREATE TABLE IF NOT EXISTS `adoption_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pet_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `notes` text DEFAULT NULL COMMENT 'Alasan mengadopsi',
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `pet_id` (`pet_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `adoption_requests_ibfk_1` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `adoption_requests_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table pet_adoption.adoption_requests: ~0 rows (approximately)

-- Dumping structure for table pet_adoption.categories
DROP TABLE IF EXISTS `categories`;
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table pet_adoption.categories: ~5 rows (approximately)
INSERT INTO `categories` (`id`, `name`) VALUES
	(1, 'Anjing'),
	(5, 'Berang-berang'),
	(4, 'Burung'),
	(3, 'Kelinci'),
	(2, 'Kucing');

-- Dumping structure for table pet_adoption.favorites
DROP TABLE IF EXISTS `favorites`;
CREATE TABLE IF NOT EXISTS `favorites` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `pet_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_pet_unique` (`user_id`,`pet_id`),
  KEY `pet_id` (`pet_id`),
  CONSTRAINT `favorites_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `favorites_ibfk_2` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table pet_adoption.favorites: ~0 rows (approximately)

-- Dumping structure for table pet_adoption.pets
DROP TABLE IF EXISTS `pets`;
CREATE TABLE IF NOT EXISTS `pets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `shelter_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `breed` varchar(100) DEFAULT NULL,
  `age` int(11) NOT NULL COMMENT 'Umur dalam bulan',
  `gender` enum('Jantan','Betina') NOT NULL,
  `size` enum('Kecil','Sedang','Besar') NOT NULL,
  `weight` decimal(5,2) DEFAULT NULL COMMENT 'Berat dalam kg',
  `color` varchar(50) DEFAULT NULL,
  `is_vaccinated` tinyint(1) DEFAULT 0,
  `is_sterilized` tinyint(1) DEFAULT 0,
  `health_status` varchar(255) DEFAULT 'Sehat',
  `description` text NOT NULL,
  `status` enum('available','adopted') DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `shelter_id` (`shelter_id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `pets_ibfk_1` FOREIGN KEY (`shelter_id`) REFERENCES `shelters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pets_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table pet_adoption.pets: ~2 rows (approximately)
INSERT INTO `pets` (`id`, `shelter_id`, `category_id`, `name`, `breed`, `age`, `gender`, `size`, `weight`, `color`, `is_vaccinated`, `is_sterilized`, `health_status`, `description`, `status`, `created_at`) VALUES
	(1, 1, 1, 'Siberian Husky', 'Siberian Husky', 9, 'Jantan', 'Sedang', 18.00, 'Hitam Putih Abu-abu', 1, 1, 'Sehat &amp; Aktif', 'Seekor Siberian Husky dewasa dengan bulu tebal berwarna abu-abu, putih, dan hitam. Anjing terlihat sedang berdiri di atas area berumput dengan posisi tubuh menghadap ke samping dan kepala mengarah ke kiri. Memiliki telinga tegak, moncong panjang, ekor berbulu tebal, serta pola wajah khas Husky.', 'available', '2026-08-09 10:57:52'),
	(2, 1, 5, 'Otter', 'Nort American River Otter', 9, 'Jantan', 'Sedang', 15.00, 'Coklat', 1, 1, 'Sehat &amp; Aktif', 'Berang-berang terlihat duduk di atas permukaan bersalju. Tubuhnya berwarna cokelat gelap dengan bagian leher dan wajah yang lebih terang. Ekor panjangnya terbentang ke samping,', 'available', '2026-08-09 10:59:11');

-- Dumping structure for table pet_adoption.pet_images
DROP TABLE IF EXISTS `pet_images`;
CREATE TABLE IF NOT EXISTS `pet_images` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pet_id` int(11) NOT NULL,
  `image_url` varchar(255) NOT NULL,
  `is_primary` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `pet_id` (`pet_id`),
  CONSTRAINT `pet_images_ibfk_1` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table pet_adoption.pet_images: ~2 rows (approximately)
INSERT INTO `pet_images` (`id`, `pet_id`, `image_url`, `is_primary`) VALUES
	(1, 1, 'pet_6a785d3072c49_1786273072.jpg', 1),
	(2, 2, 'pet_6a785d7f51537_1786273151.jpg', 1);

-- Dumping structure for table pet_adoption.shelters
DROP TABLE IF EXISTS `shelters`;
CREATE TABLE IF NOT EXISTS `shelters` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `shelter_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `city` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `shelters_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table pet_adoption.shelters: ~1 rows (approximately)
INSERT INTO `shelters` (`id`, `user_id`, `shelter_name`, `description`, `city`) VALUES
	(1, 2, 'Rizky Shelter', NULL, 'Surabaya');

-- Dumping structure for table pet_adoption.users
DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','shelter') DEFAULT 'user',
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `avatar` varchar(255) DEFAULT 'default.png',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table pet_adoption.users: ~2 rows (approximately)
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `phone`, `address`, `avatar`, `created_at`) VALUES
	(1, 'Andi Pratama', 'andipratama@gmail.com', '$2y$10$zZ3jxMOujFILoX0RCzHqQeAf4MevIij/SpLy73V2pSYDWgMmJ3uee', 'user', NULL, NULL, 'default.png', '2026-08-09 10:44:42'),
	(2, 'Rizky Maulana', 'risky@gmail.com', '$2y$10$WI.nxYZPEjyuDwdLYlCynuzZtZ3o7scZWTYaRoezjUwKcf9I3iVBe', 'shelter', NULL, NULL, 'default.png', '2026-08-09 10:46:55');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
