-- MySQL dump 10.13  Distrib 9.0.1, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: bridgeone
-- ------------------------------------------------------
-- Server version	8.0.44

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `audit_log`
--



DROP TABLE IF EXISTS `audit_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_log` (
                             `id` int NOT NULL AUTO_INCREMENT,
                             `reservation_id` int NOT NULL,
                             `event_type` varchar(50) DEFAULT NULL,
                             `old_value` text,
                             `new_value` text,
                             `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                             PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `invoice_counter`
--

DROP TABLE IF EXISTS `invoice_counter`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice_counter` (
                                   `year` int NOT NULL,
                                   `counter` int NOT NULL DEFAULT '0',
                                   PRIMARY KEY (`year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoices` (
                            `id` int NOT NULL AUTO_INCREMENT,
                            `invoice_number` varchar(50) NOT NULL,
                            `reservation_id` int NOT NULL,
                            `guest_name` varchar(255) DEFAULT NULL,
                            `arrival_date` date DEFAULT NULL,
                            `departure_date` date DEFAULT NULL,
                            `total_amount` decimal(12,4) DEFAULT NULL,
                            `currency` varchar(10) DEFAULT NULL,
                            `line_items` json DEFAULT NULL,
                            `status` enum('pending','sent','failed') DEFAULT 'pending',
                            `attempts` int DEFAULT '0',
                            `last_error` text,
                            `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                            `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                            PRIMARY KEY (`id`),
                            UNIQUE KEY `invoice_number` (`invoice_number`),
                            KEY `reservation_id` (`reservation_id`),
                            CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`hs_reservation_id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `price_plans`
--

DROP TABLE IF EXISTS `price_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `price_plans` (
                               `id` int NOT NULL AUTO_INCREMENT,
                               `hs_plan_id` int NOT NULL,
                               `meal_plan` varchar(100) NOT NULL,
                               `plan_uid` varchar(100) NOT NULL,
                               PRIMARY KEY (`id`),
                               UNIQUE KEY `price_plans_pk_2` (`hs_plan_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `reservation_items`
--

DROP TABLE IF EXISTS `reservation_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reservation_items` (
                                     `id` int NOT NULL AUTO_INCREMENT,
                                     `reservation_id` int NOT NULL,
                                     `room_type_id` int NOT NULL,
                                     `rate_plan_id` int NOT NULL,
                                     `price_per_item` decimal(12,4) DEFAULT NULL,
                                     PRIMARY KEY (`id`),
                                     KEY `reservation_id` (`reservation_id`),
                                     KEY `room_type_id` (`room_type_id`),
                                     KEY `rate_plan_id` (`rate_plan_id`),
                                     CONSTRAINT `reservation_items_ibfk_1` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`hs_reservation_id`) ON DELETE CASCADE,
                                     CONSTRAINT `reservation_items_ibfk_2` FOREIGN KEY (`room_type_id`) REFERENCES `rooms` (`hs_room_id`),
                                     CONSTRAINT `reservation_items_ibfk_3` FOREIGN KEY (`rate_plan_id`) REFERENCES `price_plans` (`hs_plan_id`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `reservations`
--

DROP TABLE IF EXISTS `reservations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reservations` (
                                `id` int NOT NULL AUTO_INCREMENT,
                                `hs_reservation_id` int DEFAULT NULL,
                                `lock_id` varchar(255) NOT NULL,
                                `guest_name` varchar(255) DEFAULT NULL,
                                `arrival_date` date DEFAULT NULL,
                                `departure_date` date DEFAULT NULL,
                                `total_amount` decimal(12,4) DEFAULT NULL,
                                `currency` varchar(10) DEFAULT 'EUR',
                                `status` varchar(50) DEFAULT NULL,
                                `payload_hash` varchar(64) DEFAULT NULL,
                                `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                                `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                                PRIMARY KEY (`id`),
                                UNIQUE KEY `lock_id` (`lock_id`),
                                UNIQUE KEY `unique_reservation_id_key` (`hs_reservation_id`)
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `rooms`
--

DROP TABLE IF EXISTS `rooms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rooms` (
                         `id` int NOT NULL AUTO_INCREMENT,
                         `hs_room_id` int NOT NULL,
                         `name` varchar(250) DEFAULT NULL,
                         `shortname` varchar(15) DEFAULT NULL,
                         `room_uid` varchar(100) NOT NULL,
                         PRIMARY KEY (`id`),
                         UNIQUE KEY `unique_hs_room_id_key` (`hs_room_id`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `webhook_events`
--

DROP TABLE IF EXISTS `webhook_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `webhook_events` (
                                  `id` int NOT NULL AUTO_INCREMENT,
                                  `payload_hash` varchar(32) NOT NULL,
                                  `reservation_id` int NOT NULL,
                                  `event_type` varchar(50) NOT NULL,
                                  `payload` json DEFAULT NULL,
                                  `processed_at` timestamp NULL DEFAULT NULL,
                                  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                                  PRIMARY KEY (`id`),
                                  UNIQUE KEY `uk_payload_hash` (`payload_hash`),
                                  KEY `idx_reservation` (`reservation_id`),
                                  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-03-17 18:42:46
