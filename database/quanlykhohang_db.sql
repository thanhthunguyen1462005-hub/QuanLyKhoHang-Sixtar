/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.16-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: quanlykhohang_db
-- ------------------------------------------------------
-- Server version	10.11.16-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `audit_batches`
--

DROP TABLE IF EXISTS `audit_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_batches` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `batch_code` varchar(50) NOT NULL,
  `title` varchar(200) NOT NULL,
  `audit_type` enum('PERIODIC','ADHOC') NOT NULL DEFAULT 'PERIODIC',
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `approval_deadline` date DEFAULT NULL,
  `status` enum('PLANNED','IN_PROGRESS','COMPLETED') NOT NULL DEFAULT 'IN_PROGRESS',
  `created_by` int(11) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `batch_code` (`batch_code`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `audit_batches_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_batches`
--

LOCK TABLES `audit_batches` WRITE;
/*!40000 ALTER TABLE `audit_batches` DISABLE KEYS */;
INSERT INTO `audit_batches` VALUES
(1,'DOT-KK-2026-Q4','Đợt kiểm kê định kỳ Quý 4/2026','PERIODIC','2026-11-01','2026-12-15','2026-12-20','COMPLETED',2,'Kiểm kê định kỳ các kho nguyên liệu và thành phẩm','2026-12-04 18:19:34'),
(2,'DOT-KK-DEMO-20261205','Đợt kiểm kê đột xuất 5/12','ADHOC','2026-12-05','2026-12-05',NULL,'COMPLETED',2,NULL,'2026-12-05 01:43:14'),
(3,'DOT-KK-DEMO-20261206','Đợt kiểm kê đột xuất 6/12','ADHOC','2026-12-06','2026-12-06',NULL,'COMPLETED',2,NULL,'2026-12-06 16:31:18'),
(4,'DOT-KK-DEMO-202612','Đợt kiểm kê định kỳ tháng 12','PERIODIC','2026-12-06','2026-12-12',NULL,'COMPLETED',2,NULL,'2026-12-06 16:53:56'),
(5,'DOT-KK-TEST-01','Kiểm kê thử nghiệm 06/12','PERIODIC','2026-12-06','2026-12-07',NULL,'COMPLETED',2,NULL,'2026-12-06 16:59:34'),
(8,'DOT-KK-DX-01','Đợt kiểm kê đột xuất 01','ADHOC','2026-12-07','2026-12-07',NULL,'COMPLETED',2,NULL,'2026-12-06 17:44:16'),
(9,'DOT-KK-DK-01','Kiểm kê định kỳ tháng 12','PERIODIC','2026-12-07','2026-12-08',NULL,'IN_PROGRESS',2,NULL,'2026-12-06 18:25:00');
/*!40000 ALTER TABLE `audit_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `module` varchar(50) NOT NULL,
  `record_id` varchar(50) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=560 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES
(1,1,'INITIALIZE','SYSTEM','0',NULL,NULL,'Hệ thống Quản lý Kho Thông minh (Coca-Cola WMS) được khởi tạo đầy đủ.','2026-12-04 18:19:34'),
(2,1,'LOGIN','AUTHENTICATION','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-04 18:22:08'),
(3,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 01:25:14'),
(4,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 01:26:36'),
(5,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 01:40:54'),
(6,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 01:41:45'),
(7,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 01:41:49'),
(8,2,'CREATE','AUDIT_BATCH','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"batch_code\":\"DOT-KK-DEMO-20261205\",\"audit_type\":\"ADHOC\"}','2026-12-05 01:43:14'),
(9,NULL,'AUTO_START','AUDIT_BATCH','2',NULL,NULL,'{\"batch_code\":\"DOT-KK-DEMO-20261205\",\"trigger\":\"scheduled_start\"}','2026-12-05 01:43:15'),
(10,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 01:43:29'),
(11,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 01:43:35'),
(12,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 01:54:33'),
(13,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 01:54:39'),
(14,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 01:54:55'),
(15,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 01:55:00'),
(16,2,'APPROVE','INVENTORY_AUDIT','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-2026-11-05\",\"inventory_adjustments\":[{\"sku\":\"NVL-SIRO-01\",\"from\":2319,\"to\":2317}]}','2026-12-05 01:55:09'),
(17,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 01:55:21'),
(18,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 01:55:26'),
(19,3,'CREATE','INVENTORY_AUDIT','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261205-D71442\",\"warehouse_id\":1}','2026-12-05 01:56:06'),
(20,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 01:56:22'),
(21,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 01:56:29'),
(22,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:09:37'),
(23,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:09:41'),
(24,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:12:32'),
(25,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:12:37'),
(26,4,'UPDATE','INVENTORY_AUDIT','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"COUNT_CAPTURED\"}','2026-12-05 02:13:21'),
(27,4,'SUBMIT','INVENTORY_AUDIT','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-05 02:13:28'),
(28,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:13:34'),
(29,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:13:38'),
(30,3,'VERIFY','INVENTORY_AUDIT','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-05 02:13:49'),
(31,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:13:54'),
(32,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:13:59'),
(33,2,'VIEW','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"from\":\"2026-12-01\",\"to\":\"2026-12-05\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-05 02:14:05'),
(34,2,'APPROVE','INVENTORY_AUDIT','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261205-D71442\",\"inventory_adjustments\":[{\"sku\":\"NVL-SIRO-01\",\"from\":2317,\"to\":2319}]}','2026-12-05 02:14:14'),
(35,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:31:46'),
(36,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:31:51'),
(37,6,'LOGOUT','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:32:59'),
(38,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:33:03'),
(39,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:33:13'),
(40,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:33:18'),
(41,4,'CREATE','STOCK_RECEIPT','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-CHO-NHAP-20261201-01\",\"line_count\":1}','2026-12-05 02:34:54'),
(42,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:34:58'),
(43,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:35:02'),
(44,3,'APPROVE_AND_RECEIVE','STOCK_RECEIPT','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-CHO-NHAP-20261201-01\",\"quantity\":800}','2026-12-05 02:35:10'),
(45,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:35:29'),
(46,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:35:43'),
(47,6,'CREATE','PURCHASE_ORDER','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-07AE64\",\"lines\":1}','2026-12-05 02:38:48'),
(48,6,'LOGOUT','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:38:57'),
(49,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:39:11'),
(50,3,'START_QC','PURCHASE_ORDER','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-07AE64\",\"qc_requests\":[\"YCK-NL-20261205-D83AF4\"]}','2026-12-05 02:40:53'),
(51,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:41:00'),
(52,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:41:05'),
(53,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:41:28'),
(54,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:41:32'),
(55,3,'APPROVE_FOR_RECEIPT','PURCHASE_ORDER','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"qc_codes\":[\"QC-20261205-B414D38E\"],\"warehouse\":\"KNL-01\"}','2026-12-05 02:42:01'),
(56,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:42:22'),
(57,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:42:29'),
(58,4,'CREATE','STOCK_RECEIPT','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-07AE64\",\"line_count\":1}','2026-12-05 02:42:52'),
(59,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:43:00'),
(60,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:43:04'),
(61,3,'APPROVE_AND_RECEIVE','STOCK_RECEIPT','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-07AE64\",\"quantity\":95000}','2026-12-05 02:43:14'),
(62,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:44:24'),
(63,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:44:29'),
(64,6,'CREATE','PURCHASE_ORDER','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-4E554B\",\"lines\":1}','2026-12-05 02:44:56'),
(65,6,'LOGOUT','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:45:01'),
(66,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:45:07'),
(67,3,'START_QC','PURCHASE_ORDER','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-4E554B\",\"qc_requests\":[\"YCK-NL-20261205-F2F802\"]}','2026-12-05 02:45:30'),
(68,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:45:33'),
(69,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:45:37'),
(70,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:45:59'),
(71,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:46:06'),
(72,3,'APPROVE_FOR_RECEIPT','PURCHASE_ORDER','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"qc_codes\":[\"QC-20261205-F979960E\"],\"warehouse\":\"KNL-01\"}','2026-12-05 02:46:19'),
(73,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:46:22'),
(74,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:46:26'),
(75,4,'CREATE','STOCK_RECEIPT','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-4E554B\",\"line_count\":1}','2026-12-05 02:46:42'),
(76,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:46:46'),
(77,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:46:50'),
(78,3,'APPROVE_AND_RECEIVE','STOCK_RECEIPT','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-4E554B\",\"quantity\":95000}','2026-12-05 02:46:56'),
(79,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:49:31'),
(80,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:49:35'),
(81,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:51:34'),
(82,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:51:41'),
(83,6,'CREATE','PURCHASE_ORDER','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-406FB7\",\"lines\":1}','2026-12-05 02:53:52'),
(84,6,'LOGOUT','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:53:55'),
(85,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:54:00'),
(86,3,'START_QC','PURCHASE_ORDER','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-406FB7\",\"qc_requests\":[\"YCK-NL-20261205-7292D3\"]}','2026-12-05 02:54:26'),
(87,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:54:31'),
(88,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:54:37'),
(89,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:55:38'),
(90,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:55:42'),
(91,3,'APPROVE_FOR_RECEIPT','PURCHASE_ORDER','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"qc_codes\":[\"QC-20261205-E09C4E38\"],\"warehouse\":\"KNL-02\"}','2026-12-05 02:56:04'),
(92,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:56:07'),
(93,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:56:13'),
(94,4,'CREATE','STOCK_RECEIPT','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-406FB7\",\"line_count\":1}','2026-12-05 02:56:34'),
(95,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:56:39'),
(96,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:57:40'),
(97,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 02:57:45'),
(98,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 02:57:49'),
(99,3,'APPROVE_AND_RECEIVE','STOCK_RECEIPT','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-406FB7\",\"quantity\":85000}','2026-12-05 02:57:58'),
(100,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:00:30'),
(101,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:00:37'),
(102,6,'CREATE','PURCHASE_ORDER','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-510B46\",\"lines\":1}','2026-12-05 03:01:24'),
(103,6,'LOGOUT','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:01:28'),
(104,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:01:32'),
(105,3,'START_QC','PURCHASE_ORDER','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-510B46\",\"qc_requests\":[\"YCK-NL-20261205-FE12EC\"]}','2026-12-05 03:04:07'),
(106,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:04:09'),
(107,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:04:13'),
(108,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:04:28'),
(109,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:04:32'),
(110,3,'APPROVE_FOR_RECEIPT','PURCHASE_ORDER','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"qc_codes\":[\"QC-20261205-3F6FAC1E\"],\"warehouse\":\"KNL-02\"}','2026-12-05 03:04:44'),
(111,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:04:47'),
(112,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:04:50'),
(113,4,'CREATE','STOCK_RECEIPT','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-510B46\",\"line_count\":1}','2026-12-05 03:05:01'),
(114,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:05:05'),
(115,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:05:09'),
(116,3,'APPROVE_AND_RECEIVE','STOCK_RECEIPT','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-510B46\",\"quantity\":98000}','2026-12-05 03:05:18'),
(117,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:06:45'),
(118,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:06:53'),
(119,6,'CREATE','PURCHASE_ORDER','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-F0B5F6\",\"lines\":1}','2026-12-05 03:07:21'),
(120,6,'LOGOUT','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:07:23'),
(121,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:07:28'),
(122,3,'START_QC','PURCHASE_ORDER','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-F0B5F6\",\"qc_requests\":[\"YCK-NL-20261205-B8862D\"]}','2026-12-05 03:07:44'),
(123,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:07:47'),
(124,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:07:52'),
(125,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:08:06'),
(126,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:08:09'),
(127,3,'APPROVE_FOR_RECEIPT','PURCHASE_ORDER','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"qc_codes\":[\"QC-20261205-11BE1842\"],\"warehouse\":\"KNL-01\"}','2026-12-05 03:08:19'),
(128,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:08:22'),
(129,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:08:26'),
(130,4,'CREATE','STOCK_RECEIPT','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-F0B5F6\",\"line_count\":1}','2026-12-05 03:08:41'),
(131,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:08:44'),
(132,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:08:47'),
(133,3,'APPROVE_AND_RECEIVE','STOCK_RECEIPT','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-F0B5F6\",\"quantity\":9600}','2026-12-05 03:08:56'),
(134,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:10:06'),
(135,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:10:10'),
(136,6,'CREATE','PURCHASE_ORDER','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-CD1A50\",\"lines\":1}','2026-12-05 03:11:50'),
(137,6,'LOGOUT','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:11:54'),
(138,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:11:58'),
(139,3,'START_QC','PURCHASE_ORDER','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-CD1A50\",\"qc_requests\":[\"YCK-NL-20261205-0D26B4\"]}','2026-12-05 03:12:29'),
(140,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:12:36'),
(141,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:12:40'),
(142,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:13:02'),
(143,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:13:07'),
(144,3,'APPROVE_FOR_RECEIPT','PURCHASE_ORDER','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"qc_codes\":[\"QC-20261205-FE344495\"],\"warehouse\":\"KNL-01\"}','2026-12-05 03:13:17'),
(145,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:13:20'),
(146,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:13:23'),
(147,4,'CREATE','STOCK_RECEIPT','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-CD1A50\",\"line_count\":1}','2026-12-05 03:13:34'),
(148,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:13:39'),
(149,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:13:42'),
(150,3,'APPROVE_AND_RECEIVE','STOCK_RECEIPT','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-CD1A50\",\"quantity\":164000}','2026-12-05 03:13:51'),
(151,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:15:17'),
(152,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:15:21'),
(153,6,'CREATE','PURCHASE_ORDER','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-252645\",\"lines\":1}','2026-12-05 03:16:37'),
(154,6,'LOGOUT','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:16:40'),
(155,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:16:44'),
(156,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:16:45'),
(157,3,'START_QC','PURCHASE_ORDER','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-252645\",\"qc_requests\":[\"YCK-NL-20261205-3E1CC9\"]}','2026-12-05 03:17:03'),
(158,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:17:06'),
(159,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:17:12'),
(160,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:17:30'),
(161,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:17:40'),
(162,3,'APPROVE_FOR_RECEIPT','PURCHASE_ORDER','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"qc_codes\":[\"QC-20261205-17EBC8BF\"],\"warehouse\":\"KNL-01\"}','2026-12-05 03:17:51'),
(163,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:17:54'),
(164,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:17:58'),
(165,4,'CREATE','STOCK_RECEIPT','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-252645\",\"line_count\":1}','2026-12-05 03:18:07'),
(166,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:18:09'),
(167,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:18:12'),
(168,3,'APPROVE_AND_RECEIVE','STOCK_RECEIPT','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-252645\",\"quantity\":9800}','2026-12-05 03:18:19'),
(169,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:20:10'),
(170,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:20:32'),
(171,6,'CREATE','PURCHASE_ORDER','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-F18F79\",\"lines\":1}','2026-12-05 03:21:25'),
(172,6,'LOGOUT','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:21:28'),
(173,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:21:32'),
(174,3,'START_QC','PURCHASE_ORDER','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-F18F79\",\"qc_requests\":[\"YCK-NL-20261205-8C23FC\"]}','2026-12-05 03:21:56'),
(175,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:21:59'),
(176,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:22:04'),
(177,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:22:22'),
(178,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:22:26'),
(179,3,'APPROVE_FOR_RECEIPT','PURCHASE_ORDER','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"qc_codes\":[\"QC-20261205-2D882132\"],\"warehouse\":\"KNL-01\"}','2026-12-05 03:22:38'),
(180,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:22:40'),
(181,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:22:44'),
(182,4,'CREATE','STOCK_RECEIPT','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-F18F79\",\"line_count\":1}','2026-12-05 03:22:55'),
(183,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:22:56'),
(184,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:23:12'),
(185,3,'APPROVE_AND_RECEIVE','STOCK_RECEIPT','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-F18F79\",\"quantity\":1700}','2026-12-05 03:23:21'),
(186,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:24:12'),
(187,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:24:16'),
(188,6,'CREATE','PURCHASE_ORDER','11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-7443CA\",\"lines\":1}','2026-12-05 03:24:55'),
(189,6,'LOGOUT','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:24:58'),
(190,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:25:04'),
(191,3,'START_QC','PURCHASE_ORDER','11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-7443CA\",\"qc_requests\":[\"YCK-NL-20261205-18BCEF\"]}','2026-12-05 03:25:25'),
(192,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:25:28'),
(193,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:25:33'),
(194,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:25:47'),
(195,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:25:51'),
(196,3,'APPROVE_FOR_RECEIPT','PURCHASE_ORDER','11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"qc_codes\":[\"QC-20261205-4109A00B\"],\"warehouse\":\"KNL-01\"}','2026-12-05 03:25:59'),
(197,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:26:01'),
(198,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:26:06'),
(199,4,'CREATE','STOCK_RECEIPT','11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-7443CA\",\"line_count\":1}','2026-12-05 03:26:17'),
(200,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:26:19'),
(201,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:26:26'),
(202,3,'APPROVE_AND_RECEIVE','STOCK_RECEIPT','11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-7443CA\",\"quantity\":99000}','2026-12-05 03:26:32'),
(203,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:27:04'),
(204,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:27:09'),
(205,6,'CREATE','PURCHASE_ORDER','12','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-4E6FCA\",\"lines\":1}','2026-12-05 03:28:01'),
(206,6,'LOGOUT','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:28:04'),
(207,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:28:08'),
(208,3,'START_QC','PURCHASE_ORDER','12','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-4E6FCA\",\"qc_requests\":[\"YCK-NL-20261205-B32014\"]}','2026-12-05 03:28:30'),
(209,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:28:32'),
(210,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:28:36'),
(211,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:28:52'),
(212,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:28:56'),
(213,3,'APPROVE_FOR_RECEIPT','PURCHASE_ORDER','12','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"qc_codes\":[\"QC-20261205-8E176ADC\"],\"warehouse\":\"KNL-01\"}','2026-12-05 03:29:57'),
(214,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:29:59'),
(215,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:30:03'),
(216,4,'CREATE','STOCK_RECEIPT','12','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-4E6FCA\",\"line_count\":1}','2026-12-05 03:30:14'),
(217,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:30:18'),
(218,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:30:22'),
(219,3,'APPROVE_AND_RECEIVE','STOCK_RECEIPT','12','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"PO-20261205-4E6FCA\",\"quantity\":4000}','2026-12-05 03:30:28'),
(220,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:32:32'),
(221,8,'LOGIN','AUTHENTICATION','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:36:16'),
(222,8,'LOGOUT','AUTHENTICATION','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:37:13'),
(223,8,'LOGIN','AUTHENTICATION','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:37:18'),
(224,8,'LOGOUT','AUTHENTICATION','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:37:23'),
(225,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:37:29'),
(226,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:37:39'),
(227,8,'LOGIN','AUTHENTICATION','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:37:43'),
(228,8,'LOGOUT','AUTHENTICATION','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:37:55'),
(229,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:37:58'),
(230,3,'APPROVE','MATERIAL_REQUEST','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"YCNL-20261205-D6781ED2D04E\",\"warehouse_id\":2}','2026-12-05 03:38:08'),
(231,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:38:12'),
(232,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:38:19'),
(233,4,'CREATE','STOCK_ISSUE','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"YCNL-20261205-D6781ED2D04E\",\"warehouse\":\"KNL-01\"}','2026-12-05 03:38:50'),
(234,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:39:03'),
(235,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:39:08'),
(236,3,'FULFILL','MATERIAL_REQUEST','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"YCNL-20261205-D6781ED2D04E\"}','2026-12-05 03:39:20'),
(237,3,'APPROVE_AND_ISSUE','STOCK_ISSUE','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"YCNL-20261205-D6781ED2D04E\"}','2026-12-05 03:39:20'),
(238,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:39:22'),
(239,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:39:26'),
(240,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:39:33'),
(241,7,'LOGIN','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:39:37'),
(242,7,'CREATE','FINISHED_GOODS_INBOUND','25','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"request_code\":\"YCN-TP-20261205-6BEB1A\",\"plan_code\":\"KHSX-2026-A620F8AA811B\",\"lot_number\":\"DEMO-2026-A620\",\"quantity\":100}','2026-12-05 03:40:12'),
(243,7,'LOGOUT','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:40:15'),
(244,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:40:20'),
(245,5,'INSPECT','PRODUCTION_OUTPUT_QC','13','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"request_code\":\"YCN-TP-20261205-6BEB1A\",\"qc_code\":\"QC-TP-20261205-63E651\",\"result\":\"PASSED\",\"passed_quantity\":100,\"rejected_quantity\":0}','2026-12-05 03:40:34'),
(246,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:40:36'),
(247,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:40:40'),
(248,3,'ASSIGN','FINISHED_GOODS_INBOUND','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"warehouse\":\"KTP-02\"}','2026-12-05 03:40:46'),
(249,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:40:48'),
(250,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:40:53'),
(251,4,'CREATE','STOCK_RECEIPT','13','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"type\":\"FINISHED_GOODS\",\"reference\":\"YCN-TP-20261205-6BEB1A\",\"lot_id\":25,\"quantity\":100,\"warehouse\":\"KTP-02\"}','2026-12-05 03:41:02'),
(252,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:41:05'),
(253,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:41:09'),
(254,3,'APPROVE_AND_RECEIVE','STOCK_RECEIPT','13','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"YCN-TP-20261205-6BEB1A\",\"quantity\":100}','2026-12-05 03:41:18'),
(255,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 03:42:47'),
(256,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 03:42:52'),
(257,2,'VIEW','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"from\":\"2026-12-01\",\"to\":\"2026-12-05\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-05 03:46:01'),
(258,2,'VIEW','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"from\":\"2026-12-01\",\"to\":\"2026-12-05\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-05 03:57:52'),
(259,2,'VIEW','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"from\":\"2026-12-01\",\"to\":\"2026-12-05\",\"report_type\":\"inventory\",\"product_id\":9,\"product_sku\":\"BB-CAP-02\",\"product_name\":\"Nắp chai nhựa thực phẩm\"}','2026-12-05 04:00:04'),
(260,2,'EXPORT_EXCEL','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"from\":\"2026-12-01\",\"to\":\"2026-12-05\",\"report_type\":\"inventory\",\"product_id\":9,\"product_sku\":\"BB-CAP-02\",\"product_name\":\"Nắp chai nhựa thực phẩm\"}','2026-12-05 04:00:25'),
(261,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 04:35:03'),
(262,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 04:35:16'),
(263,6,'LOGOUT','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 04:51:24'),
(264,9,'LOGIN','AUTHENTICATION','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 04:51:32'),
(265,9,'CREATE','SALES_ORDER','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"SO-20261205-57B594\",\"lines\":1}','2026-12-05 04:51:55'),
(266,9,'LOGOUT','AUTHENTICATION','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 04:52:11'),
(267,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 04:52:14'),
(268,3,'APPROVE','SALES_ORDER','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"warehouse\":\"KTP-02\",\"reserved_quantity\":100,\"production_shortages\":[]}','2026-12-05 04:52:26'),
(269,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 04:52:41'),
(270,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 04:52:45'),
(271,4,'CREATE','STOCK_ISSUE','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"DH-2026-12-001\",\"warehouse\":\"KTP-01\"}','2026-12-05 04:53:01'),
(272,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 04:53:08'),
(273,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 04:53:14'),
(274,3,'SHIP','SALES_ORDER','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"DH-2026-12-001\"}','2026-12-05 04:53:25'),
(275,3,'APPROVE_AND_ISSUE','STOCK_ISSUE','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"DH-2026-12-001\"}','2026-12-05 04:53:25'),
(276,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 04:54:09'),
(277,9,'LOGIN','AUTHENTICATION','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 04:54:15'),
(278,9,'CREATE','STOCK_ISSUE','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"SO-20261205-57B594\",\"warehouse\":\"KTP-02\"}','2026-12-05 04:54:34'),
(279,9,'LOGOUT','AUTHENTICATION','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 04:54:40'),
(280,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 04:54:46'),
(281,3,'SHIP','SALES_ORDER','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"SO-20261205-57B594\"}','2026-12-05 04:54:54'),
(282,3,'APPROVE_AND_ISSUE','STOCK_ISSUE','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"SO-20261205-57B594\"}','2026-12-05 04:54:54'),
(283,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 06:56:17'),
(284,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 07:13:27'),
(285,7,'LOGIN','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 Edg/156.0.0.0','Đăng nhập thành công.','2026-12-06 05:44:13'),
(286,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 08:50:19'),
(287,9,'LOGIN','AUTHENTICATION','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-06 10:50:10'),
(288,9,'LOGOUT','AUTHENTICATION','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-06 11:21:44'),
(289,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-06 11:21:56'),
(290,1,'LOGIN','AUTHENTICATION','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 11:28:14'),
(291,1,'LOGOUT','AUTHENTICATION','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 11:29:01'),
(292,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 11:29:10'),
(293,2,'VIEW','EXECUTIVE_REPORT',NULL,NULL,NULL,'{\"from\":\"2026-12-01\",\"to\":\"2026-12-06\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-06 11:39:43'),
(294,2,'VIEW','EXECUTIVE_REPORT',NULL,NULL,NULL,'{\"from\":\"2026-12-01\",\"to\":\"2026-12-06\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-06 11:40:39'),
(295,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 11:45:49'),
(296,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-06 11:53:18'),
(297,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 12:39:45'),
(298,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 12:55:55'),
(299,7,'LOGIN','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 12:56:06'),
(300,7,'LOGOUT','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 13:02:32'),
(301,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 13:03:45'),
(302,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 13:06:27'),
(303,7,'LOGIN','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 13:06:58'),
(304,NULL,'LOGIN_FAILED','AUTHENTICATION',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"attempted_username\":\"khach@gmail.com\",\"reason\":\"ACCOUNT_NOT_FOUND_OR_INACTIVE\"}','2026-12-06 14:56:50'),
(305,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 14:56:55'),
(306,2,'VIEW','EXECUTIVE_REPORT',NULL,NULL,NULL,'{\"from\":\"2026-12-01\",\"to\":\"2026-12-06\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-06 15:01:00'),
(307,6,'LOGOUT','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 15:01:45'),
(308,15,'LOGIN','AUTHENTICATION','15','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 15:14:22'),
(309,15,'LOGOUT','AUTHENTICATION','15','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 15:16:44'),
(310,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 15:17:00'),
(311,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 15:18:22'),
(312,1,'LOGIN','AUTHENTICATION','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 15:18:34'),
(313,1,'LOGOUT','AUTHENTICATION','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 15:20:16'),
(314,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 15:20:22'),
(315,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-06 15:24:26'),
(316,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-06 15:24:32'),
(317,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 15:33:21'),
(318,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-06 15:47:37'),
(319,1,'LOGIN','AUTHENTICATION','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-06 15:47:44'),
(320,1,'LOGOUT','AUTHENTICATION','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-06 15:47:48'),
(321,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 15:50:30'),
(322,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-06 15:51:49'),
(323,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-06 15:53:27'),
(324,14,'LOGIN','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-06 15:53:31'),
(325,14,'LOGIN','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-06 15:53:32'),
(326,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 15:55:00'),
(327,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 15:55:10'),
(328,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 15:55:24'),
(329,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 15:55:34'),
(330,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 15:57:32'),
(331,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 15:57:46'),
(332,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 15:58:09'),
(333,14,'LOGOUT','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-06 16:06:39'),
(334,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-06 16:06:45'),
(335,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:07:47'),
(336,10,'LOGIN','AUTHENTICATION','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:07:53'),
(337,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:19:35'),
(338,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:19:53'),
(339,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:20:01'),
(340,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:20:31'),
(341,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:22:17'),
(342,14,'LOGIN','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:23:31'),
(343,14,'LOGOUT','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:23:43'),
(344,15,'LOGIN','AUTHENTICATION','15','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:23:48'),
(345,15,'LOGOUT','AUTHENTICATION','15','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:23:57'),
(346,10,'LOGOUT','AUTHENTICATION','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:27:07'),
(347,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:27:16'),
(348,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:27:56'),
(349,2,'VIEW','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"from\":\"2026-12-01\",\"to\":\"2026-12-06\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-06 16:28:17'),
(350,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:28:42'),
(351,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:28:48'),
(352,2,'CREATE','AUDIT_BATCH','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"batch_code\":\"DOT-KK-DEMO-20261206\",\"audit_type\":\"ADHOC\"}','2026-12-06 16:31:18'),
(353,NULL,'AUTO_START','AUDIT_BATCH','3',NULL,NULL,'{\"batch_code\":\"DOT-KK-DEMO-20261206\",\"trigger\":\"scheduled_start\"}','2026-12-06 16:31:19'),
(354,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:31:26'),
(355,14,'LOGIN','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:31:33'),
(356,14,'LOGOUT','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:31:57'),
(357,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:32:02'),
(358,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:32:13'),
(359,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:33:06'),
(360,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:34:19'),
(361,14,'LOGIN','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:34:23'),
(362,14,'LOGOUT','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:36:22'),
(363,15,'LOGIN','AUTHENTICATION','15','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:36:26'),
(364,15,'LOGOUT','AUTHENTICATION','15','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:36:45'),
(365,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:36:49'),
(366,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:51:53'),
(367,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:52:26'),
(368,2,'CREATE','AUDIT_BATCH','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"batch_code\":\"DOT-KK-DEMO-202612\",\"audit_type\":\"PERIODIC\"}','2026-12-06 16:53:56'),
(369,NULL,'AUTO_START','AUDIT_BATCH','4',NULL,NULL,'{\"batch_code\":\"DOT-KK-DEMO-202612\",\"trigger\":\"scheduled_start\"}','2026-12-06 16:53:57'),
(370,2,'COMPLETE','AUDIT_BATCH','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"batch_code\":\"DOT-KK-DEMO-20261205\"}','2026-12-06 16:54:09'),
(371,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:54:12'),
(372,2,'COMPLETE','AUDIT_BATCH','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"batch_code\":\"DOT-KK-2026-Q4\"}','2026-12-06 16:54:13'),
(373,10,'LOGIN','AUTHENTICATION','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:54:17'),
(374,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:54:19'),
(375,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:54:22'),
(376,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:54:58'),
(377,14,'LOGIN','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:55:02'),
(378,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:57:11'),
(379,10,'LOGIN','AUTHENTICATION','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:57:18'),
(380,14,'LOGOUT','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:58:08'),
(381,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:58:12'),
(382,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:59:31'),
(383,2,'CREATE','AUDIT_BATCH','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"batch_code\":\"DOT-KK-TEST-01\",\"audit_type\":\"PERIODIC\"}','2026-12-06 16:59:35'),
(384,NULL,'AUTO_START','AUDIT_BATCH','5',NULL,NULL,'{\"batch_code\":\"DOT-KK-TEST-01\",\"trigger\":\"scheduled_start\"}','2026-12-06 16:59:35'),
(385,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 16:59:44'),
(386,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 16:59:50'),
(387,3,'CREATE','INVENTORY_AUDIT','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261206-16825B\",\"warehouse_id\":2}','2026-12-06 17:01:48'),
(388,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 17:02:05'),
(389,8,'LOGIN','AUTHENTICATION','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 17:02:12'),
(390,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 17:02:17'),
(391,19,'LOGIN','AUTHENTICATION','19','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 17:02:29'),
(392,19,'LOGOUT','AUTHENTICATION','19','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 17:05:18'),
(393,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 17:05:25'),
(394,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 17:06:03'),
(395,7,'LOGIN','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 17:06:19'),
(396,7,'LOGOUT','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 17:06:26'),
(397,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 17:06:46'),
(398,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 17:08:18'),
(399,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 17:08:39'),
(400,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 17:10:00'),
(401,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 17:10:04'),
(402,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 17:27:36'),
(403,15,'LOGIN','AUTHENTICATION','15','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 17:28:30'),
(404,15,'UPDATE','INVENTORY_AUDIT','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"COUNT_CAPTURED\"}','2026-12-06 17:33:55'),
(405,15,'SUBMIT','INVENTORY_AUDIT','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 17:33:55'),
(406,15,'LOGOUT','AUTHENTICATION','15','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 17:33:59'),
(407,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 17:34:03'),
(408,3,'VERIFY','INVENTORY_AUDIT','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 17:34:19'),
(409,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 17:34:33'),
(410,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 17:34:37'),
(411,2,'APPROVE','INVENTORY_AUDIT','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261206-16825B\",\"inventory_adjustments\":[{\"sku\":\"NVL-COCA-01\",\"from\":240,\"to\":241}]}','2026-12-06 17:34:59'),
(412,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 17:35:46'),
(413,14,'LOGIN','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 17:35:50'),
(414,14,'LOGOUT','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 17:36:11'),
(415,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 17:36:54'),
(416,8,'CREATE','production_planning','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"status\":\"PENDING_APPROVAL\",\"shortage_count\":6}','2026-12-06 17:37:09'),
(417,10,'LOGOUT','AUTHENTICATION','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 17:38:38'),
(418,14,'LOGIN','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 17:39:05'),
(419,2,'CREATE','AUDIT_BATCH','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"batch_code\":\"DOT-KK-DX-01\",\"audit_type\":\"ADHOC\"}','2026-12-06 17:44:16'),
(420,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 17:44:27'),
(421,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 17:44:31'),
(422,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 17:45:14'),
(423,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 17:45:20'),
(424,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 17:45:37'),
(425,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 17:45:40'),
(426,NULL,'AUTO_START','AUDIT_BATCH','8',NULL,NULL,'{\"batch_code\":\"DOT-KK-DX-01\",\"trigger\":\"scheduled_start\"}','2026-12-06 17:51:21'),
(427,3,'CREATE','INVENTORY_AUDIT','19','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-57F34B\",\"warehouse_id\":6}','2026-12-06 17:52:52'),
(428,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 17:53:06'),
(429,20,'LOGIN','AUTHENTICATION','20','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 17:53:17'),
(430,8,'CREATE','production_planning','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"status\":\"PENDING_APPROVAL\",\"shortage_count\":4}','2026-12-06 17:57:56'),
(431,3,'APPROVE','production_planning','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Phê duyệt và giao kế hoạch cho phân xưởng.','2026-12-06 17:59:03'),
(432,14,'LOGOUT','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 17:59:20'),
(433,7,'LOGIN','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 17:59:27'),
(434,20,'UPDATE','INVENTORY_AUDIT','19','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"COUNT_CAPTURED\"}','2026-12-06 18:07:03'),
(435,20,'SUBMIT','INVENTORY_AUDIT','19','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 18:07:03'),
(436,20,'LOGOUT','AUTHENTICATION','20','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 18:07:08'),
(437,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 18:07:14'),
(438,3,'VERIFY','INVENTORY_AUDIT','19','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 18:07:50'),
(439,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 18:07:55'),
(440,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 18:08:00'),
(441,2,'APPROVE','INVENTORY_AUDIT','19','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-57F34B\",\"inventory_adjustments\":[]}','2026-12-06 18:08:10'),
(442,2,'COMPLETE','AUDIT_BATCH','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"batch_code\":\"DOT-KK-DX-01\"}','2026-12-06 18:08:30'),
(443,3,'APPROVE','MATERIAL_REQUEST','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"code\":\"YCNL-20261206-1295A2F78BF0\",\"warehouse_id\":1}','2026-12-06 18:21:54'),
(444,7,'LOGOUT','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 18:22:08'),
(445,14,'LOGIN','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 18:22:21'),
(446,14,'CREATE','STOCK_ISSUE','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"YCNL-20261206-1295A2F78BF0\",\"warehouse\":\"KNL-01\"}','2026-12-06 18:22:37'),
(447,2,'CREATE','AUDIT_BATCH','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"batch_code\":\"DOT-KK-DK-01\",\"audit_type\":\"PERIODIC\"}','2026-12-06 18:25:00'),
(448,NULL,'AUTO_START','AUDIT_BATCH','9',NULL,NULL,'{\"batch_code\":\"DOT-KK-DK-01\",\"trigger\":\"scheduled_start\"}','2026-12-06 18:25:01'),
(449,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 18:25:07'),
(450,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 18:25:19'),
(451,3,'CREATE','INVENTORY_AUDIT','21','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-AFA8F4\",\"warehouse_id\":11,\"counter_user_id\":5,\"periodic_bulk\":true}','2026-12-06 18:27:45'),
(452,3,'CREATE','INVENTORY_AUDIT','22','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-F60750\",\"warehouse_id\":1,\"counter_user_id\":5,\"periodic_bulk\":true}','2026-12-06 18:27:45'),
(453,3,'CREATE','INVENTORY_AUDIT','23','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-E77887\",\"warehouse_id\":2,\"counter_user_id\":5,\"periodic_bulk\":true}','2026-12-06 18:27:46'),
(454,3,'CREATE','INVENTORY_AUDIT','24','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-F89D25\",\"warehouse_id\":3,\"counter_user_id\":5,\"periodic_bulk\":true}','2026-12-06 18:27:46'),
(455,3,'CREATE','INVENTORY_AUDIT','25','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-947DE1\",\"warehouse_id\":4,\"counter_user_id\":5,\"periodic_bulk\":true}','2026-12-06 18:27:46'),
(456,3,'CREATE','INVENTORY_AUDIT','26','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-035EC6\",\"warehouse_id\":5,\"counter_user_id\":5,\"periodic_bulk\":true}','2026-12-06 18:27:46'),
(457,3,'CREATE','INVENTORY_AUDIT','27','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-BA5621\",\"warehouse_id\":6,\"counter_user_id\":5,\"periodic_bulk\":true}','2026-12-06 18:27:47'),
(458,3,'CREATE','INVENTORY_AUDIT','28','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-2799C4\",\"warehouse_id\":7,\"counter_user_id\":5,\"periodic_bulk\":true}','2026-12-06 18:27:47'),
(459,3,'CREATE','INVENTORY_AUDIT','29','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-637B62\",\"warehouse_id\":8,\"counter_user_id\":5,\"periodic_bulk\":true}','2026-12-06 18:27:47'),
(460,3,'CREATE','INVENTORY_AUDIT','30','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-4E3333\",\"warehouse_id\":9,\"counter_user_id\":5,\"periodic_bulk\":true}','2026-12-06 18:27:47'),
(461,3,'CREATE','INVENTORY_AUDIT','31','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-59B88F\",\"warehouse_id\":10,\"counter_user_id\":5,\"periodic_bulk\":true}','2026-12-06 18:27:48'),
(462,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 18:27:52'),
(463,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 18:28:01'),
(464,5,'UPDATE','INVENTORY_AUDIT','31','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"EMPTY_CONFIRMED\"}','2026-12-06 18:29:44'),
(465,5,'SUBMIT','INVENTORY_AUDIT','31','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 18:29:44'),
(466,5,'UPDATE','INVENTORY_AUDIT','30','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"EMPTY_CONFIRMED\"}','2026-12-06 18:29:50'),
(467,5,'SUBMIT','INVENTORY_AUDIT','30','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 18:29:50'),
(468,5,'UPDATE','INVENTORY_AUDIT','29','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"EMPTY_CONFIRMED\"}','2026-12-06 18:29:54'),
(469,5,'SUBMIT','INVENTORY_AUDIT','29','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 18:29:55'),
(470,5,'UPDATE','INVENTORY_AUDIT','28','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"EMPTY_CONFIRMED\"}','2026-12-06 18:30:00'),
(471,5,'SUBMIT','INVENTORY_AUDIT','28','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 18:30:00'),
(472,5,'UPDATE','INVENTORY_AUDIT','21','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"EMPTY_CONFIRMED\"}','2026-12-06 18:30:30'),
(473,5,'SUBMIT','INVENTORY_AUDIT','21','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 18:30:30'),
(474,3,'APPROVE','production_planning','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Phê duyệt và giao kế hoạch cho phân xưởng.','2026-12-06 18:30:32'),
(475,14,'LOGOUT','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 18:30:42'),
(476,7,'LOGIN','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 18:31:00'),
(477,5,'UPDATE','INVENTORY_AUDIT','27','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"COUNT_CAPTURED\"}','2026-12-06 18:37:47'),
(478,5,'SUBMIT','INVENTORY_AUDIT','27','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 18:37:47'),
(479,3,'APPROVE','MATERIAL_REQUEST','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"code\":\"YCNL-20261206-44E39DF6A517\",\"warehouse_id\":1}','2026-12-06 18:38:34'),
(480,7,'LOGOUT','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 18:38:44'),
(481,14,'LOGIN','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 18:38:56'),
(482,14,'CREATE','STOCK_ISSUE','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"YCNL-20261206-44E39DF6A517\",\"warehouse\":\"KNL-01\"}','2026-12-06 18:39:15'),
(483,5,'UPDATE','INVENTORY_AUDIT','26','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"COUNT_CAPTURED\"}','2026-12-06 18:44:33'),
(484,5,'SUBMIT','INVENTORY_AUDIT','26','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 18:44:33'),
(485,5,'UPDATE','INVENTORY_AUDIT','25','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"COUNT_CAPTURED\"}','2026-12-06 18:50:33'),
(486,5,'SUBMIT','INVENTORY_AUDIT','25','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 18:50:33'),
(487,5,'UPDATE','INVENTORY_AUDIT','24','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"COUNT_CAPTURED\"}','2026-12-06 18:53:24'),
(488,5,'SUBMIT','INVENTORY_AUDIT','24','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 18:53:24'),
(489,5,'UPDATE','INVENTORY_AUDIT','23','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"COUNT_CAPTURED\"}','2026-12-06 18:56:43'),
(490,5,'SUBMIT','INVENTORY_AUDIT','23','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 18:56:43'),
(491,14,'CREATE','STOCK_ISSUE','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"YCNL-TEST-DF261A9FBD\",\"warehouse\":\"KNL-01\"}','2026-12-06 19:03:17'),
(492,14,'FULFILL','MATERIAL_REQUEST','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"YCNL-TEST-DF261A9FBD\"}','2026-12-06 19:05:43'),
(493,14,'HANDOVER','STOCK_ISSUE','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reference\":\"YCNL-TEST-DF261A9FBD\",\"handover_by\":14,\"reason\":\"\",\"items\":[{\"item_id\":23,\"product_id\":1,\"lot_id\":1,\"location_id\":1,\"planned_quantity\":18,\"actual_quantity\":18,\"difference\":0},{\"item_id\":24,\"product_id\":2,\"lot_id\":44,\"location_id\":83,\"planned_quantity\":2,\"actual_quantity\":2,\"difference\":0},{\"item_id\":25,\"product_id\":3,\"lot_id\":46,\"location_id\":85,\"planned_quantity\":1,\"actual_quantity\":1,\"difference\":0},{\"item_id\":26,\"product_id\":11,\"lot_id\":60,\"location_id\":99,\"planned_quantity\":200,\"actual_quantity\":200,\"difference\":0},{\"item_id\":27,\"product_id\":13,\"lot_id\":63,\"location_id\":102,\"planned_quantity\":365,\"actual_quantity\":365,\"difference\":0},{\"item_id\":28,\"product_id\":14,\"lot_id\":64,\"location_id\":103,\"planned_quantity\":1200,\"actual_quantity\":1200,\"difference\":0},{\"item_id\":29,\"product_id\":15,\"lot_id\":66,\"location_id\":105,\"planned_quantity\":1200,\"actual_quantity\":1200,\"difference\":0},{\"item_id\":30,\"product_id\":16,\"lot_id\":68,\"location_id\":107,\"planned_quantity\":50,\"actual_quantity\":50,\"difference\":0}]}','2026-12-06 19:05:43'),
(494,8,'LOGOUT','AUTHENTICATION','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 19:06:43'),
(495,7,'LOGIN','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 19:06:50'),
(496,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 19:07:50'),
(497,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 19:08:11'),
(498,3,'VERIFY','INVENTORY_AUDIT','31','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 19:08:20'),
(499,3,'VERIFY','INVENTORY_AUDIT','30','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 19:08:23'),
(500,3,'VERIFY','INVENTORY_AUDIT','29','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 19:08:26'),
(501,3,'VERIFY','INVENTORY_AUDIT','28','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 19:08:27'),
(502,3,'VERIFY','INVENTORY_AUDIT','27','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 19:08:28'),
(503,3,'VERIFY','INVENTORY_AUDIT','26','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 19:08:31'),
(504,3,'VERIFY','INVENTORY_AUDIT','25','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 19:08:33'),
(505,3,'VERIFY','INVENTORY_AUDIT','24','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 19:08:36'),
(506,3,'VERIFY','INVENTORY_AUDIT','23','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 19:08:37'),
(507,3,'VERIFY','INVENTORY_AUDIT','21','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-06 19:08:40'),
(508,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 19:09:02'),
(509,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 19:09:12'),
(510,2,'APPROVE','INVENTORY_AUDIT','31','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-59B88F\",\"inventory_adjustments\":[]}','2026-12-06 19:09:25'),
(511,2,'APPROVE','INVENTORY_AUDIT','30','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-4E3333\",\"inventory_adjustments\":[]}','2026-12-06 19:09:32'),
(512,2,'APPROVE','INVENTORY_AUDIT','29','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-637B62\",\"inventory_adjustments\":[]}','2026-12-06 19:09:38'),
(513,2,'APPROVE','INVENTORY_AUDIT','28','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-2799C4\",\"inventory_adjustments\":[]}','2026-12-06 19:09:44'),
(514,2,'APPROVE','INVENTORY_AUDIT','27','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-BA5621\",\"inventory_adjustments\":[]}','2026-12-06 19:09:55'),
(515,2,'APPROVE','INVENTORY_AUDIT','26','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-035EC6\",\"inventory_adjustments\":[]}','2026-12-06 19:10:06'),
(516,2,'APPROVE','INVENTORY_AUDIT','25','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-947DE1\",\"inventory_adjustments\":[{\"sku\":\"BB-LABEL-03\",\"from\":10000,\"to\":1000},{\"sku\":\"BB-SHRINK-04\",\"from\":10000,\"to\":1000}]}','2026-12-06 19:10:17'),
(517,2,'APPROVE','INVENTORY_AUDIT','24','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-F89D25\",\"inventory_adjustments\":[]}','2026-12-06 19:10:28'),
(518,2,'APPROVE','INVENTORY_AUDIT','23','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-E77887\",\"inventory_adjustments\":[]}','2026-12-06 19:10:37'),
(519,2,'APPROVE','INVENTORY_AUDIT','21','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261207-AFA8F4\",\"inventory_adjustments\":[]}','2026-12-06 19:10:44'),
(520,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 19:11:12'),
(521,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 19:11:26'),
(522,7,'CREATE','FINISHED_GOODS_INBOUND','182','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"request_code\":\"YCN-TP-20261206-A80638\",\"plan_code\":\"KHSX-TEST-DF261A9FBD\",\"lot_number\":\"LOT-TP330-TEST-001\",\"quantity\":50}','2026-12-06 19:12:04'),
(523,7,'LOGOUT','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 19:12:20'),
(524,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 19:12:28'),
(525,NULL,'UPDATE','INVENTORY_AUDIT','22',NULL,NULL,'{\"event\":\"SNAPSHOT_REFRESH\",\"warehouse_id\":1,\"old_item_count\":49,\"new_item_count\":49,\"reason\":\"Recovery after emergency warehouse unlock\",\"recount_required\":true}','2026-12-06 19:17:34'),
(526,5,'INSPECT','PRODUCTION_OUTPUT_QC','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"request_code\":\"YCN-TP-20261206-A80638\",\"qc_code\":\"QC-TP-20261206-8FF17B\",\"result\":\"PASSED\",\"passed_quantity\":50,\"rejected_quantity\":0}','2026-12-06 19:21:30'),
(527,3,'ASSIGN','FINISHED_GOODS_INBOUND','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"warehouse\":\"KTP-01\"}','2026-12-06 19:21:57'),
(528,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 19:22:04'),
(529,19,'LOGIN','AUTHENTICATION','19','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 19:22:14'),
(530,19,'LOGIN','AUTHENTICATION','19','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 19:22:15'),
(531,19,'CREATE','STOCK_RECEIPT','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"type\":\"FINISHED_GOODS\",\"reference\":\"YCN-TP-20261206-A80638\",\"lot_id\":182,\"quantity\":50,\"warehouse\":\"KTP-01\"}','2026-12-06 19:46:13'),
(532,19,'LOGOUT','AUTHENTICATION','19','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 19:46:23'),
(533,19,'LOGIN','AUTHENTICATION','19','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 19:46:33'),
(534,3,'APPROVE_AND_RECEIVE','STOCK_RECEIPT','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"reference\":\"YCN-TP-20261206-A80638\",\"quantity\":50}','2026-12-06 19:46:46'),
(535,19,'CREATE','STOCK_ISSUE','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"reference\":\"SO-TEST-TP330-001\",\"warehouse\":\"KTP-01\"}','2026-12-06 19:51:07'),
(536,3,'VIEW','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"from\":\"2026-12-01\",\"to\":\"2026-12-06\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-06 20:09:14'),
(537,19,'SHIP','SALES_ORDER','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"code\":\"SO-TEST-TP330-001\"}','2026-12-06 20:18:22'),
(538,19,'HANDOVER','STOCK_ISSUE','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"reference\":\"SO-TEST-TP330-001\",\"handover_by\":19,\"reason\":\"\",\"items\":[{\"item_id\":31,\"product_id\":12,\"lot_id\":182,\"location_id\":11,\"planned_quantity\":30,\"actual_quantity\":30,\"difference\":0}]}','2026-12-06 20:18:22'),
(539,14,'LOGOUT','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 20:25:16'),
(540,8,'LOGIN','AUTHENTICATION','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 20:25:22'),
(541,3,'VIEW','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"from\":\"2026-12-01\",\"to\":\"2026-12-06\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-06 20:37:41'),
(542,19,'LOGOUT','AUTHENTICATION','19','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 20:53:21'),
(543,7,'LOGIN','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 20:53:28'),
(544,7,'LOGOUT','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 20:58:24'),
(545,14,'LOGIN','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 20:58:30'),
(546,14,'LOGOUT','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 21:10:08'),
(547,24,'LOGIN','AUTHENTICATION','24','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 21:10:15'),
(548,24,'LOGOUT','AUTHENTICATION','24','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 21:14:26'),
(549,14,'LOGIN','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 21:14:31'),
(550,14,'CREATE','STOCK_TRANSFER','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36',NULL,'2026-12-06 21:20:38'),
(551,3,'APPROVE','STOCK_TRANSFER','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"from\":\"PENDING\",\"to\":\"READY\"}','2026-12-06 21:24:14'),
(552,14,'DISPATCH','STOCK_TRANSFER','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"from\":\"READY\",\"to\":\"IN_TRANSIT\"}','2026-12-06 21:25:54'),
(553,14,'LOGOUT','AUTHENTICATION','14','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 21:26:20'),
(554,15,'LOGIN','AUTHENTICATION','15','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 21:26:26'),
(555,15,'RECEIVE','STOCK_TRANSFER','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"from\":\"IN_TRANSIT\",\"to\":\"COMPLETED\"}','2026-12-06 21:26:45'),
(556,15,'LOGOUT','AUTHENTICATION','15','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 22:14:10'),
(557,24,'LOGIN','AUTHENTICATION','24','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 22:14:18'),
(558,8,'LOGOUT','AUTHENTICATION','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 22:37:19'),
(559,1,'LOGIN','AUTHENTICATION','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 22:37:23');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_reports`
--

DROP TABLE IF EXISTS `audit_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `report_code` varchar(50) NOT NULL,
  `batch_id` int(11) NOT NULL,
  `total_warehouses` int(11) NOT NULL DEFAULT 0,
  `total_audits` int(11) NOT NULL DEFAULT 0,
  `surplus_value` decimal(18,2) NOT NULL DEFAULT 0.00,
  `shortage_value` decimal(18,2) NOT NULL DEFAULT 0.00,
  `summary_json` longtext DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `report_code` (`report_code`),
  UNIQUE KEY `batch_id` (`batch_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `audit_reports_ibfk_1` FOREIGN KEY (`batch_id`) REFERENCES `audit_batches` (`id`),
  CONSTRAINT `audit_reports_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_reports`
--

LOCK TABLES `audit_reports` WRITE;
/*!40000 ALTER TABLE `audit_reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `code` varchar(50) NOT NULL,
  `type` enum('RAW_MATERIAL','FINISHED_GOODS') NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES
(1,'Đường và siro nền','CAT-SUGAR-SYRUP','RAW_MATERIAL'),
(2,'Nước cốt và hương liệu','CAT-CONCENTRATE','RAW_MATERIAL'),
(3,'CO₂ thực phẩm và phụ gia','CAT-FOOD-GAS','RAW_MATERIAL'),
(4,'Bao bì chai PET và lon','CAT-BEVERAGE-PACK','RAW_MATERIAL'),
(5,'Nước ngọt thành phẩm','CAT-SOFT-DRINK','FINISHED_GOODS'),
(6,'Nước dùng trong sản xuất','CAT-PROCESS-WATER','RAW_MATERIAL');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES
(1,'KH-DISTRIBUTOR-01','Nhà phân phối nước giải khát miền Nam','02837771001','distribution@example.com','TP. Hồ Chí Minh','2026-12-04 18:19:31'),
(2,'KH-RETAIL-01','Hệ thống siêu thị & bán lẻ toàn quốc','02837771002','retail@example.com','TP. Hồ Chí Minh','2026-12-04 18:19:31');
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `defective_return_dispositions`
--

DROP TABLE IF EXISTS `defective_return_dispositions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `defective_return_dispositions` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `defective_return_id` int(11) NOT NULL,
  `disposition` enum('RETURN_TO_SUPPLIER','REWORK_WORKSHOP','RESTOCK_GOODS','MOVE_TO_DEFECTIVE','DISPOSED') NOT NULL,
  `quantity` decimal(18,3) NOT NULL,
  `document_type` enum('RECEIPT','ISSUE','TRANSFER') NOT NULL,
  `document_code` varchar(50) NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_defective_return_disposition_document` (`defective_return_id`,`document_type`,`document_code`),
  KEY `idx_defective_return_dispositions_code` (`document_type`,`document_code`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `defective_return_dispositions_ibfk_1` FOREIGN KEY (`defective_return_id`) REFERENCES `defective_returns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `defective_return_dispositions_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `chk_int_defective_return_dispositions_quantity` CHECK (`quantity` is null or `quantity` = floor(`quantity`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `defective_return_dispositions`
--

LOCK TABLES `defective_return_dispositions` WRITE;
/*!40000 ALTER TABLE `defective_return_dispositions` DISABLE KEYS */;
/*!40000 ALTER TABLE `defective_return_dispositions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `defective_returns`
--

DROP TABLE IF EXISTS `defective_returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `defective_returns` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `record_code` varchar(50) NOT NULL,
  `source_type` enum('SUPPLIER_RETURN','CUSTOMER_RETURN','WAREHOUSE_DEFECTIVE') NOT NULL,
  `reference_doc` varchar(50) DEFAULT NULL,
  `product_id` int(11) NOT NULL,
  `lot_id` int(11) DEFAULT NULL,
  `source_warehouse_id` int(11) DEFAULT NULL,
  `source_location_id` int(11) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `qc_inspection_id` int(11) DEFAULT NULL,
  `disposition` enum('PENDING_QC','RETURN_TO_SUPPLIER','REWORK_WORKSHOP','RESTOCK_GOODS','MOVE_TO_DEFECTIVE','DISPOSED','MULTIPLE') NOT NULL DEFAULT 'PENDING_QC',
  `status` enum('OPEN','QC_DONE','COMPLETED','CANCELLED') NOT NULL DEFAULT 'OPEN',
  `reason` text NOT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `completed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `record_code` (`record_code`),
  KEY `product_id` (`product_id`),
  KEY `lot_id` (`lot_id`),
  KEY `source_warehouse_id` (`source_warehouse_id`),
  KEY `source_location_id` (`source_location_id`),
  KEY `qc_inspection_id` (`qc_inspection_id`),
  KEY `created_by` (`created_by`),
  KEY `processed_by` (`processed_by`),
  CONSTRAINT `defective_returns_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `defective_returns_ibfk_2` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`) ON DELETE SET NULL,
  CONSTRAINT `defective_returns_ibfk_3` FOREIGN KEY (`source_warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `defective_returns_ibfk_4` FOREIGN KEY (`source_location_id`) REFERENCES `warehouse_locations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `defective_returns_ibfk_5` FOREIGN KEY (`qc_inspection_id`) REFERENCES `qc_inspections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `defective_returns_ibfk_6` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `defective_returns_ibfk_7` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `defective_returns`
--

LOCK TABLES `defective_returns` WRITE;
/*!40000 ALTER TABLE `defective_returns` DISABLE KEYS */;
/*!40000 ALTER TABLE `defective_returns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `department_permissions`
--

DROP TABLE IF EXISTS `department_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `department_permissions` (
  `role_code` varchar(50) NOT NULL,
  `permission_code` varchar(80) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`role_code`,`permission_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `department_permissions`
--

LOCK TABLES `department_permissions` WRITE;
/*!40000 ALTER TABLE `department_permissions` DISABLE KEYS */;
INSERT INTO `department_permissions` VALUES
('planning','production_bom.view','Xem định mức BOM và tồn kho'),
('planning','production_plan.create','Tạo kế hoạch sản xuất'),
('planning','production_plan.view','Xem kế hoạch và lịch sử chuyển Xưởng'),
('workshop','material_request.create','Lập và gửi phiếu yêu cầu nguyên liệu'),
('workshop','material_request.view','Xem trạng thái phiếu yêu cầu'),
('workshop','production_bom.view','Xem BOM để tính nguyên liệu'),
('workshop','production_plan.view_assigned','Xem kế hoạch sản xuất để tiếp nhận');
/*!40000 ALTER TABLE `department_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `finished_goods_inbound_requests`
--

DROP TABLE IF EXISTS `finished_goods_inbound_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `finished_goods_inbound_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `request_code` varchar(50) NOT NULL,
  `production_plan_id` int(11) NOT NULL,
  `workshop_id` int(11) DEFAULT NULL,
  `product_id` int(11) NOT NULL,
  `lot_id` int(11) NOT NULL,
  `requested_quantity` decimal(18,3) NOT NULL,
  `qc_inspection_id` int(11) DEFAULT NULL,
  `warehouse_id` int(11) DEFAULT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `status` enum('WAITING_QC','PENDING_APPROVAL','WAITING_RECEIPT','RECEIPT_CREATED','RECEIVED','REJECTED','CANCELLED') NOT NULL DEFAULT 'WAITING_QC',
  `created_by` int(11) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `request_code` (`request_code`),
  KEY `production_plan_id` (`production_plan_id`),
  KEY `workshop_id` (`workshop_id`),
  KEY `product_id` (`product_id`),
  KEY `lot_id` (`lot_id`),
  KEY `qc_inspection_id` (`qc_inspection_id`),
  KEY `warehouse_id` (`warehouse_id`),
  KEY `assigned_by` (`assigned_by`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `finished_goods_inbound_requests_ibfk_1` FOREIGN KEY (`production_plan_id`) REFERENCES `production_plans` (`id`),
  CONSTRAINT `finished_goods_inbound_requests_ibfk_2` FOREIGN KEY (`workshop_id`) REFERENCES `workshops` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finished_goods_inbound_requests_ibfk_3` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `finished_goods_inbound_requests_ibfk_4` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`),
  CONSTRAINT `finished_goods_inbound_requests_ibfk_5` FOREIGN KEY (`qc_inspection_id`) REFERENCES `qc_inspections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finished_goods_inbound_requests_ibfk_6` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finished_goods_inbound_requests_ibfk_7` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finished_goods_inbound_requests_ibfk_8` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `chk_int_finished_goods_inbound_requests_requested_quantity` CHECK (`requested_quantity` is null or `requested_quantity` = floor(`requested_quantity`))
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `finished_goods_inbound_requests`
--

LOCK TABLES `finished_goods_inbound_requests` WRITE;
/*!40000 ALTER TABLE `finished_goods_inbound_requests` DISABLE KEYS */;
INSERT INTO `finished_goods_inbound_requests` VALUES
(1,'YCN-TP-2026-001',2,3,12,14,50.000,NULL,NULL,NULL,'WAITING_QC',7,'Xưởng 3 hoàn thành lô 330ml, chờ QA/QC kiểm định','2026-12-04 18:19:33'),
(2,'YCN-TP-20261205-6BEB1A',3,NULL,12,25,100.000,13,7,3,'RECEIVED',7,NULL,'2026-12-05 03:40:11'),
(3,'YCN-TP-20261206-A80638',6,NULL,12,182,50.000,14,6,3,'RECEIVED',7,NULL,'2026-12-06 19:12:03');
/*!40000 ALTER TABLE `finished_goods_inbound_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `in_app_notifications`
--

DROP TABLE IF EXISTS `in_app_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `in_app_notifications` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `audit_id` int(11) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `audit_id` (`audit_id`),
  KEY `idx_notifications_user_created` (`user_id`,`created_at`),
  CONSTRAINT `in_app_notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `in_app_notifications_ibfk_2` FOREIGN KEY (`audit_id`) REFERENCES `inventory_audits` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `in_app_notifications`
--

LOCK TABLES `in_app_notifications` WRITE;
/*!40000 ALTER TABLE `in_app_notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `in_app_notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory`
--

DROP TABLE IF EXISTS `inventory`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `inventory` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `warehouse_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `lot_id` int(11) NOT NULL,
  `quantity` decimal(18,3) NOT NULL DEFAULT 0.000,
  `reserved_quantity` decimal(18,3) NOT NULL DEFAULT 0.000,
  `last_updated` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_stock_pos` (`warehouse_id`,`location_id`,`product_id`,`lot_id`),
  KEY `location_id` (`location_id`),
  KEY `product_id` (`product_id`),
  KEY `lot_id` (`lot_id`),
  CONSTRAINT `inventory_ibfk_1` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`),
  CONSTRAINT `inventory_ibfk_2` FOREIGN KEY (`location_id`) REFERENCES `warehouse_locations` (`id`),
  CONSTRAINT `inventory_ibfk_3` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `inventory_ibfk_4` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`),
  CONSTRAINT `chk_int_inventory_reserved_quantity` CHECK (`reserved_quantity` is null or `reserved_quantity` = floor(`reserved_quantity`))
) ENGINE=InnoDB AUTO_INCREMENT=232 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory`
--

LOCK TABLES `inventory` WRITE;
/*!40000 ALTER TABLE `inventory` DISABLE KEYS */;
INSERT INTO `inventory` VALUES
(1,1,1,1,1,2266.000,0.000,'2026-12-06 19:05:38'),
(2,1,2,1,2,2795.000,0.000,'2026-12-04 18:19:31'),
(3,2,4,2,3,241.000,0.000,'2026-12-06 17:34:58'),
(4,3,6,3,4,36.000,0.000,'2026-12-04 18:19:31'),
(5,4,7,4,5,18000.000,0.000,'2026-12-04 18:19:31'),
(6,6,10,5,6,562.000,0.000,'2026-12-05 04:53:24'),
(7,1,1,6,7,600.000,0.000,'2026-12-04 18:19:31'),
(8,2,4,7,8,120.000,0.000,'2026-12-04 18:19:31'),
(9,3,6,8,9,302.000,0.000,'2026-12-04 18:19:31'),
(10,4,7,9,10,5000.000,0.000,'2026-12-04 18:19:31'),
(11,5,9,10,11,5000.000,0.000,'2026-12-04 18:19:31'),
(12,5,9,11,12,2000.000,0.000,'2026-12-04 18:19:31'),
(13,1,1,1,13,800.000,0.000,'2026-12-05 02:35:10'),
(14,1,1,9,15,95000.000,0.000,'2026-12-05 02:43:13'),
(15,1,1,10,16,95000.000,0.000,'2026-12-05 02:46:56'),
(16,2,4,4,17,85000.000,0.000,'2026-12-05 02:57:57'),
(17,2,4,11,18,98000.000,0.000,'2026-12-05 03:05:17'),
(18,1,1,8,19,9600.000,0.000,'2026-12-05 03:08:55'),
(19,1,1,3,20,163999.000,0.000,'2026-12-06 20:34:59'),
(20,1,1,7,21,9800.000,0.000,'2026-12-05 03:18:18'),
(21,1,1,2,22,1697.000,0.000,'2026-12-06 20:34:59'),
(22,1,1,6,23,99000.000,0.000,'2026-12-05 03:26:31'),
(23,1,1,1,24,4000.000,0.000,'2026-12-05 03:30:28'),
(24,7,12,12,25,0.000,0.000,'2026-12-05 04:54:53'),
(25,2,17,1,26,1000.000,0.000,'2026-12-06 14:49:14'),
(26,3,18,1,26,1000.000,0.000,'2026-12-06 14:49:14'),
(27,4,19,1,26,1000.000,0.000,'2026-12-06 14:49:14'),
(28,5,20,1,26,1000.000,0.000,'2026-12-06 14:49:14'),
(29,1,21,2,27,1000.000,0.000,'2026-12-06 14:49:14'),
(30,3,22,2,27,1000.000,0.000,'2026-12-06 14:49:14'),
(31,4,23,2,27,1000.000,0.000,'2026-12-06 14:49:14'),
(32,5,24,2,27,1000.000,0.000,'2026-12-06 14:49:14'),
(33,1,25,3,28,50.000,0.000,'2026-12-06 14:49:14'),
(34,2,26,3,28,50.000,0.000,'2026-12-06 14:49:14'),
(35,4,27,3,28,50.000,0.000,'2026-12-06 14:49:14'),
(36,5,28,3,28,50.000,0.000,'2026-12-06 14:49:14'),
(37,1,29,4,29,10000.000,0.000,'2026-12-06 14:49:14'),
(38,2,30,4,29,10000.000,0.000,'2026-12-06 14:49:14'),
(39,3,31,4,29,10000.000,0.000,'2026-12-06 14:49:14'),
(40,4,32,4,29,9500.000,0.000,'2026-12-06 14:49:14'),
(41,5,33,4,29,10000.000,0.000,'2026-12-06 14:49:14'),
(42,1,34,6,30,100.000,0.000,'2026-12-06 14:49:14'),
(43,2,35,6,30,1000.000,0.000,'2026-12-06 14:49:14'),
(44,3,36,6,30,1000.000,0.000,'2026-12-06 14:49:14'),
(45,4,37,6,30,1000.000,0.000,'2026-12-06 14:49:14'),
(46,5,38,6,30,1000.000,0.000,'2026-12-06 14:49:14'),
(47,1,39,7,31,1000.000,0.000,'2026-12-06 14:49:14'),
(48,3,40,7,31,1000.000,0.000,'2026-12-06 14:49:14'),
(49,4,41,7,31,1000.000,0.000,'2026-12-06 14:49:14'),
(50,5,42,7,31,1000.000,0.000,'2026-12-06 14:49:14'),
(51,1,43,8,32,1000.000,0.000,'2026-12-06 14:49:14'),
(52,2,44,8,32,1000.000,0.000,'2026-12-06 14:49:14'),
(53,3,45,8,32,500.000,0.000,'2026-12-06 14:49:14'),
(54,4,46,8,32,1000.000,0.000,'2026-12-06 14:49:14'),
(55,5,47,8,32,1000.000,0.000,'2026-12-06 14:49:14'),
(56,1,48,9,33,10000.000,0.000,'2026-12-06 14:49:14'),
(57,2,49,9,33,10000.000,0.000,'2026-12-06 14:49:14'),
(58,3,50,9,33,10000.000,0.000,'2026-12-06 14:49:14'),
(59,4,51,9,33,6000.000,0.000,'2026-12-06 14:49:14'),
(60,5,52,9,33,10000.000,0.000,'2026-12-06 14:49:14'),
(61,1,53,10,34,9000.000,0.000,'2026-12-06 14:49:14'),
(62,2,54,10,34,10000.000,0.000,'2026-12-06 14:49:14'),
(63,3,55,10,34,10000.000,0.000,'2026-12-06 14:49:14'),
(64,4,56,10,34,1000.000,0.000,'2026-12-06 19:10:15'),
(65,5,57,10,34,9600.000,0.000,'2026-12-06 14:49:14'),
(66,1,58,11,35,10000.000,0.000,'2026-12-06 14:49:14'),
(67,2,59,11,35,10000.000,0.000,'2026-12-06 14:49:14'),
(68,3,60,11,35,10000.000,0.000,'2026-12-06 14:49:14'),
(69,4,61,11,35,1000.000,0.000,'2026-12-06 19:10:15'),
(70,5,62,11,35,9300.000,0.000,'2026-12-06 14:49:14'),
(89,1,81,1,42,500.000,0.000,'2026-12-06 18:17:21'),
(90,1,82,1,43,500.000,0.000,'2026-12-06 18:17:21'),
(91,1,83,2,44,98.000,0.000,'2026-12-06 19:05:39'),
(92,1,84,2,45,100.000,0.000,'2026-12-06 18:17:22'),
(93,1,85,3,46,9.000,0.000,'2026-12-06 19:05:39'),
(94,1,86,3,47,10.000,0.000,'2026-12-06 18:17:22'),
(95,1,87,4,48,12000.000,0.000,'2026-12-06 18:17:22'),
(96,1,88,4,49,12000.000,0.000,'2026-12-06 18:17:22'),
(97,1,89,6,50,500.000,0.000,'2026-12-06 18:17:23'),
(98,1,90,6,51,500.000,0.000,'2026-12-06 18:17:23'),
(99,1,91,7,52,100.000,0.000,'2026-12-06 18:17:23'),
(100,1,92,7,53,100.000,0.000,'2026-12-06 18:17:23'),
(101,1,93,8,54,100.000,0.000,'2026-12-06 18:17:24'),
(102,1,94,8,55,100.000,0.000,'2026-12-06 18:17:24'),
(103,1,95,9,56,12000.000,0.000,'2026-12-06 18:17:24'),
(104,1,96,9,57,12000.000,0.000,'2026-12-06 18:17:24'),
(105,1,97,10,58,12000.000,0.000,'2026-12-06 18:17:24'),
(106,1,98,10,59,12000.000,0.000,'2026-12-06 18:17:25'),
(107,1,99,11,60,1800.000,0.000,'2026-12-06 19:05:40'),
(108,1,100,11,61,2000.000,0.000,'2026-12-06 18:17:25'),
(109,1,101,13,62,1000.000,0.000,'2026-12-06 18:17:25'),
(110,1,102,13,63,635.000,0.000,'2026-12-06 19:05:41'),
(111,1,103,14,64,10750.000,0.000,'2026-12-06 21:25:54'),
(112,1,104,14,65,12000.000,0.000,'2026-12-06 18:17:26'),
(113,1,105,15,66,10800.000,0.000,'2026-12-06 19:05:42'),
(114,1,106,15,67,12000.000,0.000,'2026-12-06 18:17:26'),
(115,1,107,16,68,450.000,0.000,'2026-12-06 19:05:43'),
(116,1,108,16,69,500.000,0.000,'2026-12-06 18:17:27'),
(117,2,109,1,70,500.000,0.000,'2026-12-06 18:17:27'),
(118,2,110,1,71,500.000,0.000,'2026-12-06 18:17:27'),
(119,2,111,2,72,100.000,0.000,'2026-12-06 18:17:27'),
(120,2,112,2,73,100.000,0.000,'2026-12-06 18:17:27'),
(121,2,113,3,74,10.000,0.000,'2026-12-06 18:17:28'),
(122,2,114,3,75,10.000,0.000,'2026-12-06 18:17:28'),
(123,2,115,4,76,12000.000,0.000,'2026-12-06 18:17:28'),
(124,2,116,4,77,12000.000,0.000,'2026-12-06 18:17:28'),
(125,2,117,6,78,500.000,0.000,'2026-12-06 18:17:29'),
(126,2,118,6,79,500.000,0.000,'2026-12-06 18:17:29'),
(127,2,119,7,80,100.000,0.000,'2026-12-06 18:17:29'),
(128,2,120,7,81,100.000,0.000,'2026-12-06 18:17:29'),
(129,2,121,8,82,100.000,0.000,'2026-12-06 18:17:29'),
(130,2,122,8,83,100.000,0.000,'2026-12-06 18:17:30'),
(131,2,123,9,84,12000.000,0.000,'2026-12-06 18:17:30'),
(132,2,124,9,85,12000.000,0.000,'2026-12-06 18:17:30'),
(133,2,125,10,86,12000.000,0.000,'2026-12-06 18:17:30'),
(134,2,126,10,87,12000.000,0.000,'2026-12-06 18:17:30'),
(135,2,127,11,88,2000.000,0.000,'2026-12-06 18:17:31'),
(136,2,128,11,89,2000.000,0.000,'2026-12-06 18:17:31'),
(137,2,129,13,90,1000.000,0.000,'2026-12-06 18:17:31'),
(138,2,130,13,91,1000.000,0.000,'2026-12-06 18:17:31'),
(139,2,131,14,92,12000.000,0.000,'2026-12-06 18:17:31'),
(140,2,132,14,93,12000.000,0.000,'2026-12-06 18:17:32'),
(141,2,133,15,94,12000.000,0.000,'2026-12-06 18:17:32'),
(142,2,134,15,95,12000.000,0.000,'2026-12-06 18:17:32'),
(143,2,135,16,96,500.000,0.000,'2026-12-06 18:17:32'),
(144,2,136,16,97,500.000,0.000,'2026-12-06 18:17:33'),
(145,3,137,1,98,500.000,0.000,'2026-12-06 18:17:33'),
(146,3,138,1,99,500.000,0.000,'2026-12-06 18:17:33'),
(147,3,139,2,100,100.000,0.000,'2026-12-06 18:17:33'),
(148,3,140,2,101,100.000,0.000,'2026-12-06 18:17:33'),
(149,3,141,3,102,10.000,0.000,'2026-12-06 18:17:34'),
(150,3,142,3,103,10.000,0.000,'2026-12-06 18:17:34'),
(151,3,143,4,104,12000.000,0.000,'2026-12-06 18:17:34'),
(152,3,144,4,105,12000.000,0.000,'2026-12-06 18:17:34'),
(153,3,145,6,106,500.000,0.000,'2026-12-06 18:17:34'),
(154,3,146,6,107,500.000,0.000,'2026-12-06 18:17:35'),
(155,3,147,7,108,100.000,0.000,'2026-12-06 18:17:35'),
(156,3,148,7,109,100.000,0.000,'2026-12-06 18:17:35'),
(157,3,149,8,110,100.000,0.000,'2026-12-06 18:17:35'),
(158,3,150,8,111,100.000,0.000,'2026-12-06 18:17:35'),
(159,3,151,9,112,12000.000,0.000,'2026-12-06 18:17:36'),
(160,3,152,9,113,12000.000,0.000,'2026-12-06 18:17:36'),
(161,3,153,10,114,12000.000,0.000,'2026-12-06 18:17:36'),
(162,3,154,10,115,12000.000,0.000,'2026-12-06 18:17:36'),
(163,3,155,11,116,2000.000,0.000,'2026-12-06 18:17:36'),
(164,3,156,11,117,2000.000,0.000,'2026-12-06 18:17:37'),
(165,3,157,13,118,1000.000,0.000,'2026-12-06 18:17:37'),
(166,3,158,13,119,1000.000,0.000,'2026-12-06 18:17:37'),
(167,3,159,14,120,12000.000,0.000,'2026-12-06 18:17:37'),
(168,3,160,14,121,12000.000,0.000,'2026-12-06 18:17:37'),
(169,3,161,15,122,12000.000,0.000,'2026-12-06 18:17:38'),
(170,3,162,15,123,12000.000,0.000,'2026-12-06 18:17:38'),
(171,3,163,16,124,500.000,0.000,'2026-12-06 18:17:38'),
(172,3,164,16,125,500.000,0.000,'2026-12-06 18:17:38'),
(173,4,165,1,126,500.000,0.000,'2026-12-06 18:17:38'),
(174,4,166,1,127,500.000,0.000,'2026-12-06 18:17:39'),
(175,4,167,2,128,100.000,0.000,'2026-12-06 18:17:39'),
(176,4,168,2,129,100.000,0.000,'2026-12-06 18:17:39'),
(177,4,169,3,130,10.000,0.000,'2026-12-06 18:17:39'),
(178,4,170,3,131,10.000,0.000,'2026-12-06 18:17:40'),
(179,4,171,4,132,12000.000,0.000,'2026-12-06 18:17:40'),
(180,4,172,4,133,12000.000,0.000,'2026-12-06 18:17:40'),
(181,4,173,6,134,500.000,0.000,'2026-12-06 18:17:40'),
(182,4,174,6,135,500.000,0.000,'2026-12-06 18:17:41'),
(183,4,175,7,136,100.000,0.000,'2026-12-06 18:17:41'),
(184,4,176,7,137,100.000,0.000,'2026-12-06 18:17:41'),
(185,4,177,8,138,100.000,0.000,'2026-12-06 18:17:41'),
(186,4,178,8,139,100.000,0.000,'2026-12-06 18:17:41'),
(187,4,179,9,140,12000.000,0.000,'2026-12-06 18:17:42'),
(188,4,180,9,141,12000.000,0.000,'2026-12-06 18:17:42'),
(189,4,181,10,142,12000.000,0.000,'2026-12-06 18:17:42'),
(190,4,182,10,143,12000.000,0.000,'2026-12-06 18:17:42'),
(191,4,183,11,144,2000.000,0.000,'2026-12-06 18:17:43'),
(192,4,184,11,145,2000.000,0.000,'2026-12-06 18:17:43'),
(193,4,185,13,146,1000.000,0.000,'2026-12-06 18:17:43'),
(194,4,186,13,147,1000.000,0.000,'2026-12-06 18:17:43'),
(195,4,187,14,148,12000.000,0.000,'2026-12-06 18:17:43'),
(196,4,188,14,149,12000.000,0.000,'2026-12-06 18:17:44'),
(197,4,189,15,150,12000.000,0.000,'2026-12-06 18:17:44'),
(198,4,190,15,151,12000.000,0.000,'2026-12-06 18:17:44'),
(199,4,191,16,152,500.000,0.000,'2026-12-06 18:17:44'),
(200,4,192,16,153,500.000,0.000,'2026-12-06 18:17:45'),
(201,5,193,1,154,500.000,0.000,'2026-12-06 18:17:45'),
(202,5,194,1,155,500.000,0.000,'2026-12-06 18:17:45'),
(203,5,195,2,156,100.000,0.000,'2026-12-06 18:17:45'),
(204,5,196,2,157,100.000,0.000,'2026-12-06 18:17:45'),
(205,5,197,3,158,10.000,0.000,'2026-12-06 18:17:46'),
(206,5,198,3,159,10.000,0.000,'2026-12-06 18:17:46'),
(207,5,199,4,160,12000.000,0.000,'2026-12-06 18:17:46'),
(208,5,200,4,161,12000.000,0.000,'2026-12-06 18:17:46'),
(209,5,201,6,162,500.000,0.000,'2026-12-06 18:17:46'),
(210,5,202,6,163,500.000,0.000,'2026-12-06 18:17:47'),
(211,5,203,7,164,100.000,0.000,'2026-12-06 18:17:47'),
(212,5,204,7,165,100.000,0.000,'2026-12-06 18:17:47'),
(213,5,205,8,166,100.000,0.000,'2026-12-06 18:17:47'),
(214,5,206,8,167,100.000,0.000,'2026-12-06 18:17:48'),
(215,5,207,9,168,12000.000,0.000,'2026-12-06 18:17:48'),
(216,5,208,9,169,12000.000,0.000,'2026-12-06 18:17:48'),
(217,5,209,10,170,12000.000,0.000,'2026-12-06 18:17:48'),
(218,5,210,10,171,12000.000,0.000,'2026-12-06 18:17:48'),
(219,5,211,11,172,2000.000,0.000,'2026-12-06 18:17:49'),
(220,5,212,11,173,2000.000,0.000,'2026-12-06 18:17:49'),
(221,5,213,13,174,1000.000,0.000,'2026-12-06 18:17:49'),
(222,5,214,13,175,1000.000,0.000,'2026-12-06 18:17:49'),
(223,5,215,14,176,12000.000,0.000,'2026-12-06 18:17:49'),
(224,5,216,14,177,12000.000,0.000,'2026-12-06 18:17:50'),
(225,5,217,15,178,12000.000,0.000,'2026-12-06 18:17:50'),
(226,5,218,15,179,12000.000,0.000,'2026-12-06 18:17:50'),
(227,5,219,16,180,500.000,0.000,'2026-12-06 18:17:50'),
(228,5,220,16,181,500.000,0.000,'2026-12-06 18:17:50'),
(229,6,11,12,182,20.000,0.000,'2026-12-06 20:18:21'),
(230,2,125,14,64,50.000,0.000,'2026-12-06 21:26:44'),
(231,11,16,5,6,10.000,0.000,'2026-12-06 22:52:58');
/*!40000 ALTER TABLE `inventory` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_adjustments`
--

DROP TABLE IF EXISTS `inventory_adjustments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `inventory_adjustments` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `adjustment_code` varchar(50) NOT NULL,
  `audit_id` int(11) DEFAULT NULL,
  `warehouse_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `lot_id` int(11) NOT NULL,
  `adjustment_type` enum('INCREASE','DECREASE','REVALUE') NOT NULL,
  `quantity_before` decimal(18,3) NOT NULL,
  `quantity_after` decimal(18,3) NOT NULL,
  `quantity_delta` decimal(18,3) NOT NULL,
  `reason` text DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `adjustment_code` (`adjustment_code`),
  KEY `audit_id` (`audit_id`),
  KEY `warehouse_id` (`warehouse_id`),
  KEY `location_id` (`location_id`),
  KEY `product_id` (`product_id`),
  KEY `lot_id` (`lot_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `inventory_adjustments_ibfk_1` FOREIGN KEY (`audit_id`) REFERENCES `inventory_audits` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inventory_adjustments_ibfk_2` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`),
  CONSTRAINT `inventory_adjustments_ibfk_3` FOREIGN KEY (`location_id`) REFERENCES `warehouse_locations` (`id`),
  CONSTRAINT `inventory_adjustments_ibfk_4` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `inventory_adjustments_ibfk_5` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`),
  CONSTRAINT `inventory_adjustments_ibfk_6` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_adjustments`
--

LOCK TABLES `inventory_adjustments` WRITE;
/*!40000 ALTER TABLE `inventory_adjustments` DISABLE KEYS */;
INSERT INTO `inventory_adjustments` VALUES
(1,'KKDC-20261205-2F0D39',1,1,1,1,1,'DECREASE',2319.000,2317.000,-2.000,'Hao hụt cân đối chiếu đường khi cấp pha chế.',2,'2026-12-05 01:55:09'),
(2,'KKDC-20261205-EDD100',2,1,1,1,1,'INCREASE',2317.000,2319.000,2.000,NULL,2,'2026-12-05 02:14:14'),
(4,'KKDC-20261206-35AAA8',6,2,4,2,3,'INCREASE',240.000,241.000,1.000,'Phát hiện dư 1 Kg khi kiểm đếm thực tế',2,'2026-12-06 17:34:58'),
(5,'KKDC-20261207-F78523',25,4,56,10,34,'DECREASE',10000.000,1000.000,-9000.000,NULL,2,'2026-12-06 19:10:15'),
(6,'KKDC-20261207-45647E',25,4,61,11,35,'DECREASE',10000.000,1000.000,-9000.000,NULL,2,'2026-12-06 19:10:15');
/*!40000 ALTER TABLE `inventory_adjustments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_audit_items`
--

DROP TABLE IF EXISTS `inventory_audit_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `inventory_audit_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `audit_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `lot_id` int(11) DEFAULT NULL,
  `location_id` int(11) NOT NULL,
  `system_quantity` decimal(18,3) NOT NULL,
  `actual_quantity` decimal(18,3) DEFAULT NULL,
  `difference` decimal(18,3) GENERATED ALWAYS AS (`actual_quantity` - `system_quantity`) STORED,
  `item_condition` enum('NORMAL','DAMAGED','EXPIRED','UNIDENTIFIED') NOT NULL DEFAULT 'NORMAL',
  `discrepancy_reason` varchar(255) DEFAULT NULL,
  `recommended_action` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_id` (`audit_id`),
  KEY `product_id` (`product_id`),
  KEY `lot_id` (`lot_id`),
  KEY `location_id` (`location_id`),
  CONSTRAINT `inventory_audit_items_ibfk_1` FOREIGN KEY (`audit_id`) REFERENCES `inventory_audits` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inventory_audit_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `inventory_audit_items_ibfk_3` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inventory_audit_items_ibfk_4` FOREIGN KEY (`location_id`) REFERENCES `warehouse_locations` (`id`),
  CONSTRAINT `chk_int_inventory_audit_items_actual_quantity` CHECK (`actual_quantity` is null or `actual_quantity` = floor(`actual_quantity`))
) ENGINE=InnoDB AUTO_INCREMENT=524 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_audit_items`
--

LOCK TABLES `inventory_audit_items` WRITE;
/*!40000 ALTER TABLE `inventory_audit_items` DISABLE KEYS */;
INSERT INTO `inventory_audit_items` VALUES
(1,1,1,1,1,2319.000,2317.000,-2.000,'NORMAL','Hao hụt cân đối chiếu đường khi cấp pha chế.','Điều chỉnh giảm 2 Kg sau khi Ban Giám đốc phê duyệt.'),
(2,2,1,1,1,2317.000,2319.000,2.000,'NORMAL',NULL,NULL),
(3,2,6,7,1,600.000,600.000,0.000,'NORMAL',NULL,NULL),
(4,2,1,2,2,2795.000,2795.000,0.000,'NORMAL',NULL,NULL),
(37,6,2,3,4,240.000,241.000,1.000,'UNIDENTIFIED','Phát hiện dư 1 Kg khi kiểm đếm thực tế',NULL),
(38,6,4,17,4,85000.000,85000.000,0.000,'NORMAL',NULL,NULL),
(39,6,7,8,4,120.000,120.000,0.000,'NORMAL',NULL,NULL),
(40,6,11,18,4,98000.000,98000.000,0.000,'NORMAL',NULL,NULL),
(41,6,1,26,17,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(42,6,3,28,26,50.000,50.000,0.000,'NORMAL',NULL,NULL),
(43,6,4,29,30,10000.000,10000.000,0.000,'NORMAL',NULL,NULL),
(44,6,6,30,35,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(45,6,8,32,44,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(46,6,9,33,49,10000.000,10000.000,0.000,'NORMAL',NULL,NULL),
(47,6,10,34,54,10000.000,10000.000,0.000,'NORMAL',NULL,NULL),
(48,6,11,35,59,10000.000,10000.000,0.000,'NORMAL',NULL,NULL),
(144,19,5,6,10,562.000,562.000,0.000,'NORMAL',NULL,NULL),
(208,23,2,3,4,241.000,241.000,0.000,'NORMAL',NULL,NULL),
(209,23,4,17,4,85000.000,85000.000,0.000,'NORMAL',NULL,NULL),
(210,23,7,8,4,120.000,120.000,0.000,'NORMAL',NULL,NULL),
(211,23,11,18,4,98000.000,98000.000,0.000,'NORMAL',NULL,NULL),
(212,23,1,26,17,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(213,23,3,28,26,50.000,50.000,0.000,'NORMAL',NULL,NULL),
(214,23,4,29,30,10000.000,10000.000,0.000,'NORMAL',NULL,NULL),
(215,23,6,30,35,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(216,23,8,32,44,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(217,23,9,33,49,10000.000,10000.000,0.000,'NORMAL',NULL,NULL),
(218,23,10,34,54,10000.000,10000.000,0.000,'NORMAL',NULL,NULL),
(219,23,11,35,59,10000.000,10000.000,0.000,'NORMAL',NULL,NULL),
(220,23,1,70,109,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(221,23,1,71,110,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(222,23,2,72,111,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(223,23,2,73,112,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(224,23,3,74,113,10.000,10.000,0.000,'NORMAL',NULL,NULL),
(225,23,3,75,114,10.000,10.000,0.000,'NORMAL',NULL,NULL),
(226,23,4,76,115,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(227,23,4,77,116,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(228,23,6,78,117,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(229,23,6,79,118,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(230,23,7,80,119,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(231,23,7,81,120,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(232,23,8,82,121,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(233,23,8,83,122,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(234,23,9,84,123,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(235,23,9,85,124,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(236,23,10,86,125,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(237,23,10,87,126,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(238,23,11,88,127,2000.000,2000.000,0.000,'NORMAL',NULL,NULL),
(239,23,11,89,128,2000.000,2000.000,0.000,'NORMAL',NULL,NULL),
(240,23,13,90,129,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(241,23,13,91,130,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(242,23,14,92,131,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(243,23,14,93,132,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(244,23,15,94,133,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(245,23,15,95,134,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(246,23,16,96,135,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(247,23,16,97,136,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(271,24,3,4,6,36.000,36.000,0.000,'NORMAL',NULL,NULL),
(272,24,8,9,6,302.000,302.000,0.000,'NORMAL',NULL,NULL),
(273,24,1,26,18,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(274,24,2,27,22,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(275,24,4,29,31,10000.000,10000.000,0.000,'NORMAL',NULL,NULL),
(276,24,6,30,36,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(277,24,7,31,40,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(278,24,8,32,45,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(279,24,9,33,50,10000.000,10000.000,0.000,'NORMAL',NULL,NULL),
(280,24,10,34,55,10000.000,10000.000,0.000,'NORMAL',NULL,NULL),
(281,24,11,35,60,10000.000,10000.000,0.000,'NORMAL',NULL,NULL),
(282,24,1,98,137,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(283,24,1,99,138,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(284,24,2,100,139,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(285,24,2,101,140,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(286,24,3,102,141,10.000,10.000,0.000,'NORMAL',NULL,NULL),
(287,24,3,103,142,10.000,10.000,0.000,'NORMAL',NULL,NULL),
(288,24,4,104,143,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(289,24,4,105,144,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(290,24,6,106,145,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(291,24,6,107,146,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(292,24,7,108,147,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(293,24,7,109,148,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(294,24,8,110,149,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(295,24,8,111,150,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(296,24,9,112,151,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(297,24,9,113,152,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(298,24,10,114,153,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(299,24,10,115,154,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(300,24,11,116,155,2000.000,2000.000,0.000,'NORMAL',NULL,NULL),
(301,24,11,117,156,2000.000,2000.000,0.000,'NORMAL',NULL,NULL),
(302,24,13,118,157,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(303,24,13,119,158,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(304,24,14,120,159,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(305,24,14,121,160,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(306,24,15,122,161,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(307,24,15,123,162,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(308,24,16,124,163,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(309,24,16,125,164,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(334,25,4,5,7,18000.000,18000.000,0.000,'NORMAL',NULL,NULL),
(335,25,9,10,7,5000.000,5000.000,0.000,'NORMAL',NULL,NULL),
(336,25,1,26,19,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(337,25,2,27,23,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(338,25,3,28,27,50.000,50.000,0.000,'NORMAL',NULL,NULL),
(339,25,4,29,32,9500.000,9500.000,0.000,'NORMAL',NULL,NULL),
(340,25,6,30,37,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(341,25,7,31,41,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(342,25,8,32,46,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(343,25,9,33,51,6000.000,6000.000,0.000,'NORMAL',NULL,NULL),
(344,25,10,34,56,10000.000,1000.000,-9000.000,'NORMAL',NULL,NULL),
(345,25,11,35,61,10000.000,1000.000,-9000.000,'NORMAL',NULL,NULL),
(346,25,1,126,165,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(347,25,1,127,166,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(348,25,2,128,167,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(349,25,2,129,168,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(350,25,3,130,169,10.000,10.000,0.000,'NORMAL',NULL,NULL),
(351,25,3,131,170,10.000,10.000,0.000,'NORMAL',NULL,NULL),
(352,25,4,132,171,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(353,25,4,133,172,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(354,25,6,134,173,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(355,25,6,135,174,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(356,25,7,136,175,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(357,25,7,137,176,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(358,25,8,138,177,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(359,25,8,139,178,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(360,25,9,140,179,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(361,25,9,141,180,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(362,25,10,142,181,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(363,25,10,143,182,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(364,25,11,144,183,2000.000,2000.000,0.000,'NORMAL',NULL,NULL),
(365,25,11,145,184,2000.000,2000.000,0.000,'NORMAL',NULL,NULL),
(366,25,13,146,185,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(367,25,13,147,186,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(368,25,14,148,187,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(369,25,14,149,188,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(370,25,15,150,189,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(371,25,15,151,190,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(372,25,16,152,191,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(373,25,16,153,192,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(397,26,10,11,9,5000.000,5000.000,0.000,'NORMAL',NULL,NULL),
(398,26,11,12,9,2000.000,2000.000,0.000,'NORMAL',NULL,NULL),
(399,26,1,26,20,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(400,26,2,27,24,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(401,26,3,28,28,50.000,50.000,0.000,'NORMAL',NULL,NULL),
(402,26,4,29,33,10000.000,10000.000,0.000,'NORMAL',NULL,NULL),
(403,26,6,30,38,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(404,26,7,31,42,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(405,26,8,32,47,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(406,26,9,33,52,10000.000,10000.000,0.000,'NORMAL',NULL,NULL),
(407,26,10,34,57,9600.000,9600.000,0.000,'NORMAL',NULL,NULL),
(408,26,11,35,62,9300.000,9300.000,0.000,'NORMAL',NULL,NULL),
(409,26,1,154,193,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(410,26,1,155,194,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(411,26,2,156,195,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(412,26,2,157,196,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(413,26,3,158,197,10.000,10.000,0.000,'NORMAL',NULL,NULL),
(414,26,3,159,198,10.000,10.000,0.000,'NORMAL',NULL,NULL),
(415,26,4,160,199,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(416,26,4,161,200,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(417,26,6,162,201,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(418,26,6,163,202,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(419,26,7,164,203,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(420,26,7,165,204,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(421,26,8,166,205,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(422,26,8,167,206,100.000,100.000,0.000,'NORMAL',NULL,NULL),
(423,26,9,168,207,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(424,26,9,169,208,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(425,26,10,170,209,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(426,26,10,171,210,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(427,26,11,172,211,2000.000,2000.000,0.000,'NORMAL',NULL,NULL),
(428,26,11,173,212,2000.000,2000.000,0.000,'NORMAL',NULL,NULL),
(429,26,13,174,213,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(430,26,13,175,214,1000.000,1000.000,0.000,'NORMAL',NULL,NULL),
(431,26,14,176,215,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(432,26,14,177,216,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(433,26,15,178,217,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(434,26,15,179,218,12000.000,12000.000,0.000,'NORMAL',NULL,NULL),
(435,26,16,180,219,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(436,26,16,181,220,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(460,27,5,6,10,562.000,562.000,0.000,'NORMAL',NULL,NULL),
(461,22,1,1,1,2266.000,NULL,NULL,'NORMAL',NULL,NULL),
(462,22,1,13,1,800.000,NULL,NULL,'NORMAL',NULL,NULL),
(463,22,1,24,1,4000.000,NULL,NULL,'NORMAL',NULL,NULL),
(464,22,2,22,1,1696.500,NULL,NULL,'NORMAL',NULL,NULL),
(465,22,3,20,1,163999.200,NULL,NULL,'NORMAL',NULL,NULL),
(466,22,6,7,1,600.000,NULL,NULL,'NORMAL',NULL,NULL),
(467,22,6,23,1,99000.000,NULL,NULL,'NORMAL',NULL,NULL),
(468,22,7,21,1,9800.000,NULL,NULL,'NORMAL',NULL,NULL),
(469,22,8,19,1,9600.000,NULL,NULL,'NORMAL',NULL,NULL),
(470,22,9,15,1,95000.000,NULL,NULL,'NORMAL',NULL,NULL),
(471,22,10,16,1,95000.000,NULL,NULL,'NORMAL',NULL,NULL),
(472,22,1,2,2,2795.000,NULL,NULL,'NORMAL',NULL,NULL),
(473,22,2,27,21,1000.000,NULL,NULL,'NORMAL',NULL,NULL),
(474,22,3,28,25,50.000,NULL,NULL,'NORMAL',NULL,NULL),
(475,22,4,29,29,10000.000,NULL,NULL,'NORMAL',NULL,NULL),
(476,22,6,30,34,100.000,NULL,NULL,'NORMAL',NULL,NULL),
(477,22,7,31,39,1000.000,NULL,NULL,'NORMAL',NULL,NULL),
(478,22,8,32,43,1000.000,NULL,NULL,'NORMAL',NULL,NULL),
(479,22,9,33,48,10000.000,NULL,NULL,'NORMAL',NULL,NULL),
(480,22,10,34,53,9000.000,NULL,NULL,'NORMAL',NULL,NULL),
(481,22,11,35,58,10000.000,NULL,NULL,'NORMAL',NULL,NULL),
(482,22,1,42,81,500.000,NULL,NULL,'NORMAL',NULL,NULL),
(483,22,1,43,82,500.000,NULL,NULL,'NORMAL',NULL,NULL),
(484,22,2,44,83,98.000,NULL,NULL,'NORMAL',NULL,NULL),
(485,22,2,45,84,100.000,NULL,NULL,'NORMAL',NULL,NULL),
(486,22,3,46,85,9.000,NULL,NULL,'NORMAL',NULL,NULL),
(487,22,3,47,86,10.000,NULL,NULL,'NORMAL',NULL,NULL),
(488,22,4,48,87,12000.000,NULL,NULL,'NORMAL',NULL,NULL),
(489,22,4,49,88,12000.000,NULL,NULL,'NORMAL',NULL,NULL),
(490,22,6,50,89,500.000,NULL,NULL,'NORMAL',NULL,NULL),
(491,22,6,51,90,500.000,NULL,NULL,'NORMAL',NULL,NULL),
(492,22,7,52,91,100.000,NULL,NULL,'NORMAL',NULL,NULL),
(493,22,7,53,92,100.000,NULL,NULL,'NORMAL',NULL,NULL),
(494,22,8,54,93,100.000,NULL,NULL,'NORMAL',NULL,NULL),
(495,22,8,55,94,100.000,NULL,NULL,'NORMAL',NULL,NULL),
(496,22,9,56,95,12000.000,NULL,NULL,'NORMAL',NULL,NULL),
(497,22,9,57,96,12000.000,NULL,NULL,'NORMAL',NULL,NULL),
(498,22,10,58,97,12000.000,NULL,NULL,'NORMAL',NULL,NULL),
(499,22,10,59,98,12000.000,NULL,NULL,'NORMAL',NULL,NULL),
(500,22,11,60,99,1800.000,NULL,NULL,'NORMAL',NULL,NULL),
(501,22,11,61,100,2000.000,NULL,NULL,'NORMAL',NULL,NULL),
(502,22,13,62,101,1000.000,NULL,NULL,'NORMAL',NULL,NULL),
(503,22,13,63,102,635.000,NULL,NULL,'NORMAL',NULL,NULL),
(504,22,14,64,103,10800.000,NULL,NULL,'NORMAL',NULL,NULL),
(505,22,14,65,104,12000.000,NULL,NULL,'NORMAL',NULL,NULL),
(506,22,15,66,105,10800.000,NULL,NULL,'NORMAL',NULL,NULL),
(507,22,15,67,106,12000.000,NULL,NULL,'NORMAL',NULL,NULL),
(508,22,16,68,107,450.000,NULL,NULL,'NORMAL',NULL,NULL),
(509,22,16,69,108,500.000,NULL,NULL,'NORMAL',NULL,NULL);
/*!40000 ALTER TABLE `inventory_audit_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_audits`
--

DROP TABLE IF EXISTS `inventory_audits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `inventory_audits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `batch_id` int(11) DEFAULT NULL,
  `audit_code` varchar(50) NOT NULL,
  `warehouse_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `audit_date` date NOT NULL,
  `locked_at` datetime DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `counter_user_id` int(11) DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `approved_by_director` int(11) DEFAULT NULL,
  `status` enum('IN_PROGRESS','WAITING_MANAGER','WAITING_DIRECTOR','APPROVED','BALANCED','REJECTED') DEFAULT 'IN_PROGRESS',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `approved_at` datetime DEFAULT NULL,
  `rejected_by_director` int(11) DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `audit_code` (`audit_code`),
  KEY `batch_id` (`batch_id`),
  KEY `warehouse_id` (`warehouse_id`),
  KEY `created_by` (`created_by`),
  KEY `verified_by` (`verified_by`),
  KEY `approved_by_director` (`approved_by_director`),
  KEY `rejected_by_director` (`rejected_by_director`),
  KEY `fk_inventory_audits_counter_user` (`counter_user_id`),
  CONSTRAINT `fk_inventory_audits_counter_user` FOREIGN KEY (`counter_user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `inventory_audits_ibfk_1` FOREIGN KEY (`batch_id`) REFERENCES `audit_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inventory_audits_ibfk_2` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`),
  CONSTRAINT `inventory_audits_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `inventory_audits_ibfk_4` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`),
  CONSTRAINT `inventory_audits_ibfk_5` FOREIGN KEY (`approved_by_director`) REFERENCES `users` (`id`),
  CONSTRAINT `inventory_audits_ibfk_6` FOREIGN KEY (`rejected_by_director`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_audits`
--

LOCK TABLES `inventory_audits` WRITE;
/*!40000 ALTER TABLE `inventory_audits` DISABLE KEYS */;
INSERT INTO `inventory_audits` VALUES
(1,1,'KK-2026-11-05',1,'Kiểm kê nắp chai nhựa & đường tinh luyện tại KNL-01','2026-11-02','2026-11-02 08:00:00',4,NULL,3,2,'APPROVED','Biên bản đã được Quản lý kho xác minh, chờ Ban Giám đốc phê duyệt.','2026-12-04 18:19:34','2026-12-05 01:55:09',NULL,NULL,NULL),
(2,2,'KK-20261205-D71442',1,'Demo kiểm kê KNL-01','2026-12-05','2026-12-05 01:56:06',3,NULL,3,2,'APPROVED',NULL,'2026-12-05 01:56:06','2026-12-05 02:14:14',NULL,NULL,NULL),
(6,5,'KK-20261206-16825B',2,'Kiểm kê KNL- 02 lần 1','2026-12-06','2026-12-06 17:01:48',3,NULL,3,2,'APPROVED',NULL,'2026-12-06 17:01:48','2026-12-06 17:34:59',NULL,NULL,NULL),
(19,8,'KK-20261207-57F34B',6,'Kiểm kê đột xuất 01','2026-12-07','2026-12-07 00:52:52',3,20,3,2,'APPROVED',NULL,'2026-12-06 17:52:52','2026-12-07 01:08:10',NULL,NULL,NULL),
(21,9,'KK-20261207-AFA8F4',11,'Kiểm kê định kỳ 12/2026 (KHL-01)','2026-12-07','2026-12-07 01:27:45',3,5,3,2,'APPROVED',NULL,'2026-12-06 18:27:45','2026-12-07 02:10:44',NULL,NULL,NULL),
(22,9,'KK-20261207-F60750',1,'Kiểm kê định kỳ 12/2026 (KNL-01)','2026-12-07','2026-12-06 19:17:34',3,5,NULL,NULL,'REJECTED','\nSnapshot refreshed after emergency unlock. Recount required.','2026-12-06 18:27:45',NULL,NULL,'2026-12-06 20:34:58','Ket thuc kiem ke demo'),
(23,9,'KK-20261207-E77887',2,'Kiểm kê định kỳ 12/2026 (KNL-02)','2026-12-07','2026-12-07 01:27:45',3,5,3,2,'APPROVED',NULL,'2026-12-06 18:27:45','2026-12-07 02:10:37',NULL,NULL,NULL),
(24,9,'KK-20261207-F89D25',3,'Kiểm kê định kỳ 12/2026 (KNL-03)','2026-12-07','2026-12-07 01:27:46',3,5,3,2,'APPROVED',NULL,'2026-12-06 18:27:46','2026-12-07 02:10:28',NULL,NULL,NULL),
(25,9,'KK-20261207-947DE1',4,'Kiểm kê định kỳ 12/2026 (KNL-04)','2026-12-07','2026-12-07 01:27:46',3,5,3,2,'APPROVED',NULL,'2026-12-06 18:27:46','2026-12-07 02:10:17',NULL,NULL,NULL),
(26,9,'KK-20261207-035EC6',5,'Kiểm kê định kỳ 12/2026 (KNL-05)','2026-12-07','2026-12-07 01:27:46',3,5,3,2,'APPROVED',NULL,'2026-12-06 18:27:46','2026-12-07 02:10:06',NULL,NULL,NULL),
(27,9,'KK-20261207-BA5621',6,'Kiểm kê định kỳ 12/2026 (KTP-01)','2026-12-07','2026-12-07 01:27:46',3,5,3,2,'APPROVED',NULL,'2026-12-06 18:27:46','2026-12-07 02:09:55',NULL,NULL,NULL),
(28,9,'KK-20261207-2799C4',7,'Kiểm kê định kỳ 12/2026 (KTP-02)','2026-12-07','2026-12-07 01:27:47',3,5,3,2,'APPROVED',NULL,'2026-12-06 18:27:47','2026-12-07 02:09:44',NULL,NULL,NULL),
(29,9,'KK-20261207-637B62',8,'Kiểm kê định kỳ 12/2026 (KTP-03)','2026-12-07','2026-12-07 01:27:47',3,5,3,2,'APPROVED',NULL,'2026-12-06 18:27:47','2026-12-07 02:09:38',NULL,NULL,NULL),
(30,9,'KK-20261207-4E3333',9,'Kiểm kê định kỳ 12/2026 (KTP-04)','2026-12-07','2026-12-07 01:27:47',3,5,3,2,'APPROVED',NULL,'2026-12-06 18:27:47','2026-12-07 02:09:32',NULL,NULL,NULL),
(31,9,'KK-20261207-59B88F',10,'Kiểm kê định kỳ 12/2026 (KTP-05)','2026-12-07','2026-12-07 01:27:48',3,5,3,2,'APPROVED',NULL,'2026-12-06 18:27:48','2026-12-07 02:09:25',NULL,NULL,NULL);
/*!40000 ALTER TABLE `inventory_audits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `material_request_items`
--

DROP TABLE IF EXISTS `material_request_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `material_request_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `request_id` int(11) NOT NULL,
  `material_id` int(11) NOT NULL,
  `quantity_per_unit` decimal(18,6) DEFAULT NULL,
  `requested_quantity` decimal(18,6) NOT NULL,
  `unit` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_request_material` (`request_id`,`material_id`),
  KEY `material_id` (`material_id`),
  CONSTRAINT `material_request_items_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `material_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `material_request_items_ibfk_2` FOREIGN KEY (`material_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `material_request_items`
--

LOCK TABLES `material_request_items` WRITE;
/*!40000 ALTER TABLE `material_request_items` DISABLE KEYS */;
INSERT INTO `material_request_items` VALUES
(1,1,1,0.350000,35.000000,'Kg'),
(2,1,2,0.035000,3.500000,'Kg'),
(3,1,3,0.008000,0.800000,'Bình'),
(4,2,1,0.350000,35.000000,'Kg'),
(5,2,2,0.035000,4.000000,'Kg'),
(6,2,3,0.008000,1.000000,'Bình'),
(7,2,11,4.000000,400.000000,'Cái'),
(8,2,13,7.300000,730.000000,'Lít'),
(9,2,14,24.000000,2400.000000,'Cái'),
(10,2,15,24.000000,2400.000000,'Cái'),
(11,2,16,1.000000,100.000000,'Cái'),
(12,3,1,0.350000,35.000000,'Kg'),
(13,3,2,0.035000,4.000000,'Kg'),
(14,3,3,0.008000,1.000000,'Bình'),
(15,3,11,4.000000,400.000000,'Cái'),
(16,3,13,7.300000,730.000000,'Lít'),
(17,3,14,24.000000,2400.000000,'Cái'),
(18,3,15,24.000000,2400.000000,'Cái'),
(19,3,16,1.000000,100.000000,'Cái'),
(20,4,1,0.350000,18.000000,'Kg'),
(21,4,2,0.035000,2.000000,'Kg'),
(22,4,3,0.008000,1.000000,'Bình'),
(23,4,11,4.000000,200.000000,'Cái'),
(24,4,13,7.300000,365.000000,'Lít'),
(25,4,14,24.000000,1200.000000,'Cái'),
(26,4,15,24.000000,1200.000000,'Cái'),
(27,4,16,1.000000,50.000000,'Cái');
/*!40000 ALTER TABLE `material_request_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `material_requests`
--

DROP TABLE IF EXISTS `material_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `material_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `request_code` varchar(50) NOT NULL,
  `production_plan_id` int(11) NOT NULL,
  `workshop_id` int(11) DEFAULT NULL,
  `needed_date` date DEFAULT NULL,
  `priority` enum('NORMAL','HIGH','URGENT') NOT NULL DEFAULT 'NORMAL',
  `status` enum('PENDING','APPROVED','REJECTED','FULFILLED') NOT NULL DEFAULT 'PENDING',
  `approved_warehouse_id` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `note` varchar(1000) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `request_code` (`request_code`),
  KEY `production_plan_id` (`production_plan_id`),
  KEY `workshop_id` (`workshop_id`),
  KEY `approved_warehouse_id` (`approved_warehouse_id`),
  KEY `approved_by` (`approved_by`),
  CONSTRAINT `material_requests_ibfk_1` FOREIGN KEY (`production_plan_id`) REFERENCES `production_plans` (`id`),
  CONSTRAINT `material_requests_ibfk_2` FOREIGN KEY (`workshop_id`) REFERENCES `workshops` (`id`) ON DELETE SET NULL,
  CONSTRAINT `material_requests_ibfk_3` FOREIGN KEY (`approved_warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `material_requests_ibfk_4` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `material_requests`
--

LOCK TABLES `material_requests` WRITE;
/*!40000 ALTER TABLE `material_requests` DISABLE KEYS */;
INSERT INTO `material_requests` VALUES
(1,'YCNL-20261205-D6781ED2D04E',3,NULL,'2026-12-05','NORMAL','FULFILLED',2,3,'2026-12-05 03:38:07',NULL,NULL,8,'2026-12-05 03:37:52'),
(2,'YCNL-20261206-1295A2F78BF0',4,1,'2026-12-06','NORMAL','APPROVED',1,3,'2026-12-06 18:21:53',NULL,NULL,7,'2026-12-06 18:03:07'),
(3,'YCNL-20261206-44E39DF6A517',5,1,'2026-12-06','NORMAL','APPROVED',1,3,'2026-12-06 18:38:34',NULL,NULL,7,'2026-12-06 18:31:22'),
(4,'YCNL-TEST-DF261A9FBD',6,1,'2026-12-06','NORMAL','FULFILLED',1,3,'2026-12-06 19:02:19',NULL,'TEST - Ready for material issue',7,'2026-12-06 19:02:19');
/*!40000 ALTER TABLE `material_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `po_items`
--

DROP TABLE IF EXISTS `po_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `po_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `po_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `ordered_qty` decimal(18,3) NOT NULL,
  `received_qty` decimal(18,3) NOT NULL DEFAULT 0.000,
  `unit_price` decimal(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `po_id` (`po_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `po_items_ibfk_1` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `po_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `chk_int_po_items_ordered_qty` CHECK (`ordered_qty` is null or `ordered_qty` = floor(`ordered_qty`)),
  CONSTRAINT `chk_int_po_items_received_qty` CHECK (`received_qty` is null or `received_qty` = floor(`received_qty`))
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `po_items`
--

LOCK TABLES `po_items` WRITE;
/*!40000 ALTER TABLE `po_items` DISABLE KEYS */;
INSERT INTO `po_items` VALUES
(1,1,1,2000.000,2000.000,22000.00),
(2,2,1,800.000,800.000,22000.00),
(3,3,9,95000.000,95000.000,350.00),
(4,4,10,95000.000,95000.000,250.00),
(5,5,4,85000.000,85000.000,1200.00),
(6,6,11,98000.000,98000.000,850.00),
(7,7,8,9600.000,9600.000,42000.00),
(8,8,3,164000.000,164000.000,950000.00),
(9,9,7,9800.000,9800.000,145000.00),
(10,10,2,1700.000,1700.000,180000.00),
(11,11,6,99000.000,99000.000,28000.00),
(12,12,1,4000.000,4000.000,22000.00);
/*!40000 ALTER TABLE `po_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_lots`
--

DROP TABLE IF EXISTS `product_lots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_lots` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `lot_number` varchar(100) NOT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `mfg_date` date NOT NULL,
  `expiry_date` date NOT NULL,
  `unit_cost` decimal(15,2) NOT NULL DEFAULT 0.00,
  `qc_status` enum('PENDING','PASSED','REJECTED') NOT NULL DEFAULT 'PENDING',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_product_lot` (`product_id`,`lot_number`),
  KEY `supplier_id` (`supplier_id`),
  CONSTRAINT `product_lots_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `product_lots_ibfk_2` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=183 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_lots`
--

LOCK TABLES `product_lots` WRITE;
/*!40000 ALTER TABLE `product_lots` DISABLE KEYS */;
INSERT INTO `product_lots` VALUES
(1,1,'LOT-SIRO-2026-110',1,'2026-10-20','2027-01-15',22000.00,'PASSED','Lô đường tinh luyện chuẩn bị xuất FEFO','2026-12-04 18:19:31'),
(2,1,'LOT-SIRO-2026-111',1,'2026-10-28','2027-06-28',22000.00,'PASSED','Lô đường tinh luyện mới','2026-12-04 18:19:31'),
(3,2,'LOT-CONC-2026-044',2,'2026-10-01','2026-12-25',180000.00,'PASSED','Lô nước cốt cận hạn ưu tiên FEFO','2026-12-04 18:19:31'),
(4,3,'LOT-CO2-2026-044',2,'2026-10-10','2027-10-10',950000.00,'PASSED',NULL,'2026-12-04 18:19:31'),
(5,4,'LOT-PET-2026-090',3,'2026-09-10','2028-09-10',1200.00,'PASSED',NULL,'2026-12-04 18:19:31'),
(6,5,'LOT-CC-2026-108',NULL,'2026-10-15','2027-05-01',85000.00,'PASSED','Thành phẩm xuất xưởng đạt chuẩn','2026-12-04 18:19:31'),
(7,6,'LOT-DEMO-GLUCOSE-002',1,'2026-10-20','2027-10-20',28000.00,'PASSED',NULL,'2026-12-04 18:19:31'),
(8,7,'LOT-DEMO-FLAVOR-004',2,'2026-10-20','2027-10-20',145000.00,'PASSED',NULL,'2026-12-04 18:19:31'),
(9,8,'LOT-DEMO-CITRIC-006',2,'2026-10-20','2027-10-20',42000.00,'PASSED',NULL,'2026-12-04 18:19:31'),
(10,9,'LOT-DEMO-CAP-008',3,'2026-10-20','2027-10-20',350.00,'PASSED',NULL,'2026-12-04 18:19:31'),
(11,10,'LOT-DEMO-LABEL-009',3,'2026-10-20','2027-10-20',250.00,'PASSED',NULL,'2026-12-04 18:19:31'),
(12,11,'LOT-DEMO-SHRINK-010',3,'2026-10-20','2027-10-20',850.00,'PASSED',NULL,'2026-12-04 18:19:31'),
(13,1,'LOT-CHO-NHAP-001',1,'2026-11-25','2027-11-25',22000.00,'PASSED','Lô chờ nhập kho từ PO','2026-12-04 18:19:31'),
(14,12,'LOT-CC330-2026-110',NULL,'2026-11-20','2027-08-20',95000.00,'PENDING','Lô thành phẩm 330ml chờ QA/QC kiểm định','2026-12-04 18:19:31'),
(15,9,'PO-20261205-07AE64',3,'2026-12-05','2027-12-05',350.00,'PASSED','Lô giao theo PO PO-20261205-07AE64','2026-12-05 02:40:53'),
(16,10,'PO-20261205-4E554B',3,'2026-12-05','2027-12-05',250.00,'PASSED','Lô giao theo PO PO-20261205-4E554B','2026-12-05 02:45:30'),
(17,4,'PO-20261205-406FB7',1,'2026-12-05','2027-07-05',1200.00,'PASSED','Lô giao theo PO PO-20261205-406FB7','2026-12-05 02:54:26'),
(18,11,'PO-20261205-510B46',3,'2026-12-05','2027-12-05',850.00,'PASSED','Lô giao theo PO PO-20261205-510B46','2026-12-05 03:04:07'),
(19,8,'PO-20261205-F0B5F6',3,'2026-12-05','2027-12-05',42000.00,'PASSED','Lô giao theo PO PO-20261205-F0B5F6','2026-12-05 03:07:44'),
(20,3,'PO-20261205-CD1A50',1,'2026-12-05','2027-12-05',950000.00,'PASSED','Lô giao theo PO PO-20261205-CD1A50','2026-12-05 03:12:28'),
(21,7,'PO-20261205-252645',3,'2026-12-05','2027-12-05',145000.00,'PASSED','Lô giao theo PO PO-20261205-252645','2026-12-05 03:17:02'),
(22,2,'PO-20261205-F18F79',1,'2026-12-05','2027-11-05',180000.00,'PASSED','Lô giao theo PO PO-20261205-F18F79','2026-12-05 03:21:55'),
(23,6,'PO-20261205-7443CA',2,'2026-12-05','2027-10-05',28000.00,'PASSED','Lô giao theo PO PO-20261205-7443CA','2026-12-05 03:25:25'),
(24,1,'PO-20261205-4E6FCA',3,'2026-12-05','2027-12-05',22000.00,'PASSED','Lô giao theo PO PO-20261205-4E6FCA','2026-12-05 03:28:29'),
(25,12,'DEMO-2026-A620',NULL,'2026-12-05','2027-12-05',95000.00,'PASSED','Thành phẩm theo kế hoạch KHSX-2026-A620F8AA811B','2026-12-05 03:40:11'),
(26,1,'DEMO-NVL-20261206-NVL-SIRO-01',NULL,'2026-12-06','2027-12-06',22000.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 14:49:14'),
(27,2,'DEMO-NVL-20261206-NVL-COCA-01',NULL,'2026-12-06','2027-12-06',180000.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 14:49:14'),
(28,3,'DEMO-NVL-20261206-NVL-CO2-01',NULL,'2026-12-06','2027-12-06',950000.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 14:49:14'),
(29,4,'DEMO-NVL-20261206-BB-PET-01',NULL,'2026-12-06','2027-12-06',1200.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 14:49:14'),
(30,6,'DEMO-NVL-20261206-NVL-GLUCOSE-02',NULL,'2026-12-06','2027-12-06',28000.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 14:49:14'),
(31,7,'DEMO-NVL-20261206-NVL-FLAVOR-02',NULL,'2026-12-06','2027-12-06',145000.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 14:49:14'),
(32,8,'DEMO-NVL-20261206-NVL-CITRIC-02',NULL,'2026-12-06','2027-12-06',42000.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 14:49:14'),
(33,9,'DEMO-NVL-20261206-BB-CAP-02',NULL,'2026-12-06','2027-12-06',350.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 14:49:14'),
(34,10,'DEMO-NVL-20261206-BB-LABEL-03',NULL,'2026-12-06','2027-12-06',250.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 14:49:14'),
(35,11,'DEMO-NVL-20261206-BB-SHRINK-04',NULL,'2026-12-06','2027-12-06',850.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 14:49:14'),
(42,1,'DEMO-20261206191721-bfb2-1-1-1',NULL,'2026-12-06','2027-03-06',22000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:21'),
(43,1,'DEMO-20261206191721-bfb2-1-1-2',NULL,'2026-12-06','2027-06-04',22000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:21'),
(44,2,'DEMO-20261206191721-bfb2-1-2-1',NULL,'2026-12-06','2027-03-06',180000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:21'),
(45,2,'DEMO-20261206191721-bfb2-1-2-2',NULL,'2026-12-06','2027-06-04',180000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:22'),
(46,3,'DEMO-20261206191721-bfb2-1-3-1',NULL,'2026-12-06','2027-03-06',950000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:22'),
(47,3,'DEMO-20261206191721-bfb2-1-3-2',NULL,'2026-12-06','2027-06-04',950000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:22'),
(48,4,'DEMO-20261206191721-bfb2-1-4-1',NULL,'2026-12-06','2027-03-06',1200.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:22'),
(49,4,'DEMO-20261206191721-bfb2-1-4-2',NULL,'2026-12-06','2027-06-04',1200.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:22'),
(50,6,'DEMO-20261206191721-bfb2-1-6-1',NULL,'2026-12-06','2027-03-06',28000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:23'),
(51,6,'DEMO-20261206191721-bfb2-1-6-2',NULL,'2026-12-06','2027-06-04',28000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:23'),
(52,7,'DEMO-20261206191721-bfb2-1-7-1',NULL,'2026-12-06','2027-03-06',145000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:23'),
(53,7,'DEMO-20261206191721-bfb2-1-7-2',NULL,'2026-12-06','2027-06-04',145000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:23'),
(54,8,'DEMO-20261206191721-bfb2-1-8-1',NULL,'2026-12-06','2027-03-06',42000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:23'),
(55,8,'DEMO-20261206191721-bfb2-1-8-2',NULL,'2026-12-06','2027-06-04',42000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:24'),
(56,9,'DEMO-20261206191721-bfb2-1-9-1',NULL,'2026-12-06','2027-03-06',350.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:24'),
(57,9,'DEMO-20261206191721-bfb2-1-9-2',NULL,'2026-12-06','2027-06-04',350.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:24'),
(58,10,'DEMO-20261206191721-bfb2-1-10-1',NULL,'2026-12-06','2027-03-06',250.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:24'),
(59,10,'DEMO-20261206191721-bfb2-1-10-2',NULL,'2026-12-06','2027-06-04',250.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:25'),
(60,11,'DEMO-20261206191721-bfb2-1-11-1',NULL,'2026-12-06','2027-03-06',850.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:25'),
(61,11,'DEMO-20261206191721-bfb2-1-11-2',NULL,'2026-12-06','2027-06-04',850.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:25'),
(62,13,'DEMO-20261206191721-bfb2-1-13-1',NULL,'2026-12-06','2027-03-06',500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:25'),
(63,13,'DEMO-20261206191721-bfb2-1-13-2',NULL,'2026-12-06','2027-06-04',500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:25'),
(64,14,'DEMO-20261206191721-bfb2-1-14-1',NULL,'2026-12-06','2027-03-06',1500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:26'),
(65,14,'DEMO-20261206191721-bfb2-1-14-2',NULL,'2026-12-06','2027-06-04',1500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:26'),
(66,15,'DEMO-20261206191721-bfb2-1-15-1',NULL,'2026-12-06','2027-03-06',400.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:26'),
(67,15,'DEMO-20261206191721-bfb2-1-15-2',NULL,'2026-12-06','2027-06-04',400.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:26'),
(68,16,'DEMO-20261206191721-bfb2-1-16-1',NULL,'2026-12-06','2027-03-06',3500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:26'),
(69,16,'DEMO-20261206191721-bfb2-1-16-2',NULL,'2026-12-06','2027-06-04',3500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:27'),
(70,1,'DEMO-20261206191721-bfb2-2-1-1',NULL,'2026-12-06','2027-03-06',22000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:27'),
(71,1,'DEMO-20261206191721-bfb2-2-1-2',NULL,'2026-12-06','2027-06-04',22000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:27'),
(72,2,'DEMO-20261206191721-bfb2-2-2-1',NULL,'2026-12-06','2027-03-06',180000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:27'),
(73,2,'DEMO-20261206191721-bfb2-2-2-2',NULL,'2026-12-06','2027-06-04',180000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:27'),
(74,3,'DEMO-20261206191721-bfb2-2-3-1',NULL,'2026-12-06','2027-03-06',950000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:28'),
(75,3,'DEMO-20261206191721-bfb2-2-3-2',NULL,'2026-12-06','2027-06-04',950000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:28'),
(76,4,'DEMO-20261206191721-bfb2-2-4-1',NULL,'2026-12-06','2027-03-06',1200.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:28'),
(77,4,'DEMO-20261206191721-bfb2-2-4-2',NULL,'2026-12-06','2027-06-04',1200.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:28'),
(78,6,'DEMO-20261206191721-bfb2-2-6-1',NULL,'2026-12-06','2027-03-06',28000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:28'),
(79,6,'DEMO-20261206191721-bfb2-2-6-2',NULL,'2026-12-06','2027-06-04',28000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:29'),
(80,7,'DEMO-20261206191721-bfb2-2-7-1',NULL,'2026-12-06','2027-03-06',145000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:29'),
(81,7,'DEMO-20261206191721-bfb2-2-7-2',NULL,'2026-12-06','2027-06-04',145000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:29'),
(82,8,'DEMO-20261206191721-bfb2-2-8-1',NULL,'2026-12-06','2027-03-06',42000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:29'),
(83,8,'DEMO-20261206191721-bfb2-2-8-2',NULL,'2026-12-06','2027-06-04',42000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:30'),
(84,9,'DEMO-20261206191721-bfb2-2-9-1',NULL,'2026-12-06','2027-03-06',350.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:30'),
(85,9,'DEMO-20261206191721-bfb2-2-9-2',NULL,'2026-12-06','2027-06-04',350.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:30'),
(86,10,'DEMO-20261206191721-bfb2-2-10-1',NULL,'2026-12-06','2027-03-06',250.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:30'),
(87,10,'DEMO-20261206191721-bfb2-2-10-2',NULL,'2026-12-06','2027-06-04',250.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:30'),
(88,11,'DEMO-20261206191721-bfb2-2-11-1',NULL,'2026-12-06','2027-03-06',850.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:31'),
(89,11,'DEMO-20261206191721-bfb2-2-11-2',NULL,'2026-12-06','2027-06-04',850.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:31'),
(90,13,'DEMO-20261206191721-bfb2-2-13-1',NULL,'2026-12-06','2027-03-06',500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:31'),
(91,13,'DEMO-20261206191721-bfb2-2-13-2',NULL,'2026-12-06','2027-06-04',500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:31'),
(92,14,'DEMO-20261206191721-bfb2-2-14-1',NULL,'2026-12-06','2027-03-06',1500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:31'),
(93,14,'DEMO-20261206191721-bfb2-2-14-2',NULL,'2026-12-06','2027-06-04',1500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:32'),
(94,15,'DEMO-20261206191721-bfb2-2-15-1',NULL,'2026-12-06','2027-03-06',400.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:32'),
(95,15,'DEMO-20261206191721-bfb2-2-15-2',NULL,'2026-12-06','2027-06-04',400.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:32'),
(96,16,'DEMO-20261206191721-bfb2-2-16-1',NULL,'2026-12-06','2027-03-06',3500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:32'),
(97,16,'DEMO-20261206191721-bfb2-2-16-2',NULL,'2026-12-06','2027-06-04',3500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:32'),
(98,1,'DEMO-20261206191721-bfb2-3-1-1',NULL,'2026-12-06','2027-03-06',22000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:33'),
(99,1,'DEMO-20261206191721-bfb2-3-1-2',NULL,'2026-12-06','2027-06-04',22000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:33'),
(100,2,'DEMO-20261206191721-bfb2-3-2-1',NULL,'2026-12-06','2027-03-06',180000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:33'),
(101,2,'DEMO-20261206191721-bfb2-3-2-2',NULL,'2026-12-06','2027-06-04',180000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:33'),
(102,3,'DEMO-20261206191721-bfb2-3-3-1',NULL,'2026-12-06','2027-03-06',950000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:33'),
(103,3,'DEMO-20261206191721-bfb2-3-3-2',NULL,'2026-12-06','2027-06-04',950000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:34'),
(104,4,'DEMO-20261206191721-bfb2-3-4-1',NULL,'2026-12-06','2027-03-06',1200.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:34'),
(105,4,'DEMO-20261206191721-bfb2-3-4-2',NULL,'2026-12-06','2027-06-04',1200.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:34'),
(106,6,'DEMO-20261206191721-bfb2-3-6-1',NULL,'2026-12-06','2027-03-06',28000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:34'),
(107,6,'DEMO-20261206191721-bfb2-3-6-2',NULL,'2026-12-06','2027-06-04',28000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:35'),
(108,7,'DEMO-20261206191721-bfb2-3-7-1',NULL,'2026-12-06','2027-03-06',145000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:35'),
(109,7,'DEMO-20261206191721-bfb2-3-7-2',NULL,'2026-12-06','2027-06-04',145000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:35'),
(110,8,'DEMO-20261206191721-bfb2-3-8-1',NULL,'2026-12-06','2027-03-06',42000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:35'),
(111,8,'DEMO-20261206191721-bfb2-3-8-2',NULL,'2026-12-06','2027-06-04',42000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:35'),
(112,9,'DEMO-20261206191721-bfb2-3-9-1',NULL,'2026-12-06','2027-03-06',350.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:36'),
(113,9,'DEMO-20261206191721-bfb2-3-9-2',NULL,'2026-12-06','2027-06-04',350.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:36'),
(114,10,'DEMO-20261206191721-bfb2-3-10-1',NULL,'2026-12-06','2027-03-06',250.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:36'),
(115,10,'DEMO-20261206191721-bfb2-3-10-2',NULL,'2026-12-06','2027-06-04',250.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:36'),
(116,11,'DEMO-20261206191721-bfb2-3-11-1',NULL,'2026-12-06','2027-03-06',850.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:36'),
(117,11,'DEMO-20261206191721-bfb2-3-11-2',NULL,'2026-12-06','2027-06-04',850.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:37'),
(118,13,'DEMO-20261206191721-bfb2-3-13-1',NULL,'2026-12-06','2027-03-06',500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:37'),
(119,13,'DEMO-20261206191721-bfb2-3-13-2',NULL,'2026-12-06','2027-06-04',500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:37'),
(120,14,'DEMO-20261206191721-bfb2-3-14-1',NULL,'2026-12-06','2027-03-06',1500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:37'),
(121,14,'DEMO-20261206191721-bfb2-3-14-2',NULL,'2026-12-06','2027-06-04',1500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:37'),
(122,15,'DEMO-20261206191721-bfb2-3-15-1',NULL,'2026-12-06','2027-03-06',400.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:38'),
(123,15,'DEMO-20261206191721-bfb2-3-15-2',NULL,'2026-12-06','2027-06-04',400.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:38'),
(124,16,'DEMO-20261206191721-bfb2-3-16-1',NULL,'2026-12-06','2027-03-06',3500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:38'),
(125,16,'DEMO-20261206191721-bfb2-3-16-2',NULL,'2026-12-06','2027-06-04',3500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:38'),
(126,1,'DEMO-20261206191721-bfb2-4-1-1',NULL,'2026-12-06','2027-03-06',22000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:38'),
(127,1,'DEMO-20261206191721-bfb2-4-1-2',NULL,'2026-12-06','2027-06-04',22000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:39'),
(128,2,'DEMO-20261206191721-bfb2-4-2-1',NULL,'2026-12-06','2027-03-06',180000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:39'),
(129,2,'DEMO-20261206191721-bfb2-4-2-2',NULL,'2026-12-06','2027-06-04',180000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:39'),
(130,3,'DEMO-20261206191721-bfb2-4-3-1',NULL,'2026-12-06','2027-03-06',950000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:39'),
(131,3,'DEMO-20261206191721-bfb2-4-3-2',NULL,'2026-12-06','2027-06-04',950000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:39'),
(132,4,'DEMO-20261206191721-bfb2-4-4-1',NULL,'2026-12-06','2027-03-06',1200.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:40'),
(133,4,'DEMO-20261206191721-bfb2-4-4-2',NULL,'2026-12-06','2027-06-04',1200.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:40'),
(134,6,'DEMO-20261206191721-bfb2-4-6-1',NULL,'2026-12-06','2027-03-06',28000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:40'),
(135,6,'DEMO-20261206191721-bfb2-4-6-2',NULL,'2026-12-06','2027-06-04',28000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:41'),
(136,7,'DEMO-20261206191721-bfb2-4-7-1',NULL,'2026-12-06','2027-03-06',145000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:41'),
(137,7,'DEMO-20261206191721-bfb2-4-7-2',NULL,'2026-12-06','2027-06-04',145000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:41'),
(138,8,'DEMO-20261206191721-bfb2-4-8-1',NULL,'2026-12-06','2027-03-06',42000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:41'),
(139,8,'DEMO-20261206191721-bfb2-4-8-2',NULL,'2026-12-06','2027-06-04',42000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:41'),
(140,9,'DEMO-20261206191721-bfb2-4-9-1',NULL,'2026-12-06','2027-03-06',350.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:42'),
(141,9,'DEMO-20261206191721-bfb2-4-9-2',NULL,'2026-12-06','2027-06-04',350.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:42'),
(142,10,'DEMO-20261206191721-bfb2-4-10-1',NULL,'2026-12-06','2027-03-06',250.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:42'),
(143,10,'DEMO-20261206191721-bfb2-4-10-2',NULL,'2026-12-06','2027-06-04',250.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:42'),
(144,11,'DEMO-20261206191721-bfb2-4-11-1',NULL,'2026-12-06','2027-03-06',850.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:42'),
(145,11,'DEMO-20261206191721-bfb2-4-11-2',NULL,'2026-12-06','2027-06-04',850.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:43'),
(146,13,'DEMO-20261206191721-bfb2-4-13-1',NULL,'2026-12-06','2027-03-06',500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:43'),
(147,13,'DEMO-20261206191721-bfb2-4-13-2',NULL,'2026-12-06','2027-06-04',500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:43'),
(148,14,'DEMO-20261206191721-bfb2-4-14-1',NULL,'2026-12-06','2027-03-06',1500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:43'),
(149,14,'DEMO-20261206191721-bfb2-4-14-2',NULL,'2026-12-06','2027-06-04',1500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:43'),
(150,15,'DEMO-20261206191721-bfb2-4-15-1',NULL,'2026-12-06','2027-03-06',400.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:44'),
(151,15,'DEMO-20261206191721-bfb2-4-15-2',NULL,'2026-12-06','2027-06-04',400.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:44'),
(152,16,'DEMO-20261206191721-bfb2-4-16-1',NULL,'2026-12-06','2027-03-06',3500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:44'),
(153,16,'DEMO-20261206191721-bfb2-4-16-2',NULL,'2026-12-06','2027-06-04',3500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:45'),
(154,1,'DEMO-20261206191721-bfb2-5-1-1',NULL,'2026-12-06','2027-03-06',22000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:45'),
(155,1,'DEMO-20261206191721-bfb2-5-1-2',NULL,'2026-12-06','2027-06-04',22000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:45'),
(156,2,'DEMO-20261206191721-bfb2-5-2-1',NULL,'2026-12-06','2027-03-06',180000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:45'),
(157,2,'DEMO-20261206191721-bfb2-5-2-2',NULL,'2026-12-06','2027-06-04',180000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:45'),
(158,3,'DEMO-20261206191721-bfb2-5-3-1',NULL,'2026-12-06','2027-03-06',950000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:46'),
(159,3,'DEMO-20261206191721-bfb2-5-3-2',NULL,'2026-12-06','2027-06-04',950000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:46'),
(160,4,'DEMO-20261206191721-bfb2-5-4-1',NULL,'2026-12-06','2027-03-06',1200.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:46'),
(161,4,'DEMO-20261206191721-bfb2-5-4-2',NULL,'2026-12-06','2027-06-04',1200.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:46'),
(162,6,'DEMO-20261206191721-bfb2-5-6-1',NULL,'2026-12-06','2027-03-06',28000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:46'),
(163,6,'DEMO-20261206191721-bfb2-5-6-2',NULL,'2026-12-06','2027-06-04',28000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:47'),
(164,7,'DEMO-20261206191721-bfb2-5-7-1',NULL,'2026-12-06','2027-03-06',145000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:47'),
(165,7,'DEMO-20261206191721-bfb2-5-7-2',NULL,'2026-12-06','2027-06-04',145000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:47'),
(166,8,'DEMO-20261206191721-bfb2-5-8-1',NULL,'2026-12-06','2027-03-06',42000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:47'),
(167,8,'DEMO-20261206191721-bfb2-5-8-2',NULL,'2026-12-06','2027-06-04',42000.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:47'),
(168,9,'DEMO-20261206191721-bfb2-5-9-1',NULL,'2026-12-06','2027-03-06',350.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:48'),
(169,9,'DEMO-20261206191721-bfb2-5-9-2',NULL,'2026-12-06','2027-06-04',350.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:48'),
(170,10,'DEMO-20261206191721-bfb2-5-10-1',NULL,'2026-12-06','2027-03-06',250.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:48'),
(171,10,'DEMO-20261206191721-bfb2-5-10-2',NULL,'2026-12-06','2027-06-04',250.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:48'),
(172,11,'DEMO-20261206191721-bfb2-5-11-1',NULL,'2026-12-06','2027-03-06',850.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:48'),
(173,11,'DEMO-20261206191721-bfb2-5-11-2',NULL,'2026-12-06','2027-06-04',850.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:49'),
(174,13,'DEMO-20261206191721-bfb2-5-13-1',NULL,'2026-12-06','2027-03-06',500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:49'),
(175,13,'DEMO-20261206191721-bfb2-5-13-2',NULL,'2026-12-06','2027-06-04',500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:49'),
(176,14,'DEMO-20261206191721-bfb2-5-14-1',NULL,'2026-12-06','2027-03-06',1500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:49'),
(177,14,'DEMO-20261206191721-bfb2-5-14-2',NULL,'2026-12-06','2027-06-04',1500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:50'),
(178,15,'DEMO-20261206191721-bfb2-5-15-1',NULL,'2026-12-06','2027-03-06',400.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:50'),
(179,15,'DEMO-20261206191721-bfb2-5-15-2',NULL,'2026-12-06','2027-06-04',400.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:50'),
(180,16,'DEMO-20261206191721-bfb2-5-16-1',NULL,'2026-12-06','2027-03-06',3500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:50'),
(181,16,'DEMO-20261206191721-bfb2-5-16-2',NULL,'2026-12-06','2027-06-04',3500.00,'PASSED','Synthetic demo stock','2026-12-06 18:17:50'),
(182,12,'LOT-TP330-TEST-001',NULL,'2026-12-06','2027-12-16',95000.00,'PASSED','Thành phẩm theo kế hoạch KHSX-TEST-DF261A9FBD','2026-12-06 19:12:03');
/*!40000 ALTER TABLE `product_lots` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `production_bom`
--

DROP TABLE IF EXISTS `production_bom`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `production_bom` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `material_id` int(11) NOT NULL,
  `quantity_per_unit` decimal(18,6) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_product_material` (`product_id`,`material_id`),
  KEY `material_id` (`material_id`),
  CONSTRAINT `production_bom_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `production_bom_ibfk_2` FOREIGN KEY (`material_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `production_bom`
--

LOCK TABLES `production_bom` WRITE;
/*!40000 ALTER TABLE `production_bom` DISABLE KEYS */;
INSERT INTO `production_bom` VALUES
(1,5,1,0.500000,'2026-12-04 18:19:31'),
(2,5,2,0.050000,'2026-12-04 18:19:31'),
(3,5,3,0.010000,'2026-12-04 18:19:31'),
(4,5,4,24.000000,'2026-12-04 18:19:31'),
(5,12,1,0.350000,'2026-12-04 18:19:31'),
(6,12,2,0.035000,'2026-12-04 18:19:31'),
(7,12,3,0.008000,'2026-12-04 18:19:31'),
(8,5,13,11.000000,'2026-12-06 17:11:57'),
(9,5,9,24.000000,'2026-12-06 17:11:57'),
(10,5,10,24.000000,'2026-12-06 17:11:57'),
(11,5,11,4.000000,'2026-12-06 17:11:57'),
(12,5,16,1.000000,'2026-12-06 17:11:57'),
(13,12,13,7.300000,'2026-12-06 17:11:57'),
(14,12,14,24.000000,'2026-12-06 17:11:57'),
(15,12,15,24.000000,'2026-12-06 17:11:57'),
(16,12,11,4.000000,'2026-12-06 17:11:57'),
(17,12,16,1.000000,'2026-12-06 17:11:57');
/*!40000 ALTER TABLE `production_bom` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `production_plan_shortages`
--

DROP TABLE IF EXISTS `production_plan_shortages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `production_plan_shortages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `production_plan_id` int(11) NOT NULL,
  `material_id` int(11) NOT NULL,
  `required_quantity` decimal(24,6) NOT NULL,
  `available_quantity` decimal(24,6) NOT NULL,
  `shortage_quantity` decimal(24,6) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_plan_shortage` (`production_plan_id`,`material_id`),
  KEY `material_id` (`material_id`),
  CONSTRAINT `production_plan_shortages_ibfk_1` FOREIGN KEY (`production_plan_id`) REFERENCES `production_plans` (`id`) ON DELETE CASCADE,
  CONSTRAINT `production_plan_shortages_ibfk_2` FOREIGN KEY (`material_id`) REFERENCES `products` (`id`),
  CONSTRAINT `chk_int_production_plan_shortages_available_quantity` CHECK (`available_quantity` is null or `available_quantity` = floor(`available_quantity`)),
  CONSTRAINT `chk_int_production_plan_shortages_required_quantity` CHECK (`required_quantity` is null or `required_quantity` = floor(`required_quantity`)),
  CONSTRAINT `chk_int_production_plan_shortages_shortage_quantity` CHECK (`shortage_quantity` is null or `shortage_quantity` = floor(`shortage_quantity`))
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `production_plan_shortages`
--

LOCK TABLES `production_plan_shortages` WRITE;
/*!40000 ALTER TABLE `production_plan_shortages` DISABLE KEYS */;
INSERT INTO `production_plan_shortages` VALUES
(7,5,13,730.000000,0.000000,730.000000,'2026-12-06 17:57:56'),
(8,5,14,2400.000000,0.000000,2400.000000,'2026-12-06 17:57:56'),
(9,5,15,2400.000000,0.000000,2400.000000,'2026-12-06 17:57:56'),
(10,5,16,100.000000,0.000000,100.000000,'2026-12-06 17:57:56');
/*!40000 ALTER TABLE `production_plan_shortages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `production_plans`
--

DROP TABLE IF EXISTS `production_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `production_plans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `plan_code` varchar(50) NOT NULL,
  `product_id` int(11) NOT NULL,
  `workshop_id` int(11) DEFAULT NULL,
  `planned_quantity` int(11) NOT NULL,
  `completed_quantity` int(11) NOT NULL DEFAULT 0,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('PLANNED','IN_PROGRESS','COMPLETED','CANCELLED','PENDING_APPROVAL') NOT NULL DEFAULT 'PLANNED',
  `order_code` varchar(50) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `plan_code` (`plan_code`),
  KEY `product_id` (`product_id`),
  KEY `workshop_id` (`workshop_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `production_plans_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `production_plans_ibfk_2` FOREIGN KEY (`workshop_id`) REFERENCES `workshops` (`id`) ON DELETE SET NULL,
  CONSTRAINT `production_plans_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `production_plans`
--

LOCK TABLES `production_plans` WRITE;
/*!40000 ALTER TABLE `production_plans` DISABLE KEYS */;
INSERT INTO `production_plans` VALUES
(1,'KHSX-20261102-9FC82C85',5,2,100,0,'2026-12-01','2026-12-20','PLANNED',NULL,8,'Kế hoạch sản xuất Coca-Cola Original 500 ml tháng 12','2026-12-04 18:19:31','2026-12-04 18:19:31'),
(2,'KHSX-20261201-002',12,3,50,0,'2026-12-02','2026-12-25','IN_PROGRESS',NULL,8,'Kế hoạch sản xuất Coca-Cola lon 330 ml','2026-12-04 18:19:31','2026-12-04 18:19:31'),
(3,'KHSX-2026-A620F8AA811B',12,NULL,100,100,'2026-12-06','2026-12-07','COMPLETED',NULL,8,NULL,'2026-12-05 03:36:41','2026-12-05 03:41:17'),
(4,'KHSX-2026-2797A3D0F54A',12,1,100,0,'2026-12-07','2026-12-12','PLANNED',NULL,8,NULL,'2026-12-06 17:37:09','2026-12-06 18:21:19'),
(5,'KHSX-2026-E4A3CD24A7EC',12,1,100,0,'2026-12-07','2026-12-09','PLANNED',NULL,8,NULL,'2026-12-06 17:57:56','2026-12-06 18:30:32'),
(6,'KHSX-TEST-DF261A9FBD',12,1,50,50,'2026-12-06','2026-12-11','COMPLETED',NULL,8,'TEST - 50 cartons integer workflow','2026-12-06 19:02:19','2026-12-06 19:46:46');
/*!40000 ALTER TABLE `production_plans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sku` varchar(60) NOT NULL,
  `barcode` varchar(100) NOT NULL,
  `name` varchar(200) NOT NULL,
  `category_id` int(11) NOT NULL,
  `unit` varchar(30) NOT NULL,
  `type` enum('RAW_MATERIAL','FINISHED_GOODS') NOT NULL,
  `min_stock` int(11) DEFAULT 10,
  `max_stock` int(11) DEFAULT 1000,
  `cost_price` decimal(15,2) DEFAULT 0.00,
  `sale_price` decimal(15,2) DEFAULT 0.00,
  `image_url` varchar(255) DEFAULT NULL,
  `status` enum('ACTIVE','DISCONTINUED') DEFAULT 'ACTIVE',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `storage_weight_kg` decimal(12,3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sku` (`sku`),
  UNIQUE KEY `barcode` (`barcode`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES
(1,'NVL-SIRO-01','893600001101','Đường tinh luyện sản xuất siro',1,'Kg','RAW_MATERIAL',500,10000,22000.00,0.00,NULL,'ACTIVE','2026-12-04 18:19:31',NULL),
(2,'NVL-COCA-01','893600001102','Nước cốt cô đặc hương Coca-Cola',2,'Kg','RAW_MATERIAL',100,2000,180000.00,0.00,NULL,'ACTIVE','2026-12-04 18:19:31',NULL),
(3,'NVL-CO2-01','893600001103','Khí CO₂ tinh khiết cấp thực phẩm',3,'Bình','RAW_MATERIAL',20,200,950000.00,0.00,NULL,'ACTIVE','2026-12-04 18:19:31',NULL),
(4,'BB-PET-01','893600001104','Phôi chai PET dùng cho nước giải khát',4,'Cái','RAW_MATERIAL',5000,100000,1200.00,0.00,NULL,'ACTIVE','2026-12-04 18:19:31',NULL),
(5,'TP-COCA-500','893600001201','Coca-Cola Original 500 ml (thùng 24 chai PET)',5,'Thùng','FINISHED_GOODS',100,3000,85000.00,120000.00,NULL,'ACTIVE','2026-12-04 18:19:31',13.000),
(6,'NVL-GLUCOSE-02','8992600000002','Siro glucose thực phẩm',1,'Kg','RAW_MATERIAL',200,100000,28000.00,0.00,NULL,'ACTIVE','2026-12-04 18:19:31',NULL),
(7,'NVL-FLAVOR-02','8992600000004','Hương liệu thực phẩm dùng cho nước giải khát',2,'Kg','RAW_MATERIAL',50,10000,145000.00,0.00,NULL,'ACTIVE','2026-12-04 18:19:31',NULL),
(8,'NVL-CITRIC-02','8992600000006','Axit citric thực phẩm điều chỉnh độ chua',3,'Kg','RAW_MATERIAL',50,10000,42000.00,0.00,NULL,'ACTIVE','2026-12-04 18:19:31',NULL),
(9,'BB-CAP-02','8992600000008','Nắp chai nhựa thực phẩm',4,'Cái','RAW_MATERIAL',1000,100000,350.00,0.00,NULL,'ACTIVE','2026-12-04 18:19:31',NULL),
(10,'BB-LABEL-03','8992600000009','Nhãn chai Coca-Cola',4,'Cái','RAW_MATERIAL',1000,100000,250.00,0.00,NULL,'ACTIVE','2026-12-04 18:19:31',NULL),
(11,'BB-SHRINK-04','8992600000010','Màng co đóng gói lốc nước giải khát',4,'Cái','RAW_MATERIAL',500,100000,850.00,0.00,NULL,'ACTIVE','2026-12-04 18:19:31',NULL),
(12,'TP-COCA-330','893600001202','Coca-Cola Original 330 ml (thùng 24 lon)',5,'Thùng','FINISHED_GOODS',80,2500,95000.00,138000.00,NULL,'ACTIVE','2026-12-04 18:19:31',9.000),
(13,'NVL-WATER-01','8992600000011','Nước đã qua xử lý dùng trong sản xuất',6,'Lít','RAW_MATERIAL',1000,100000,500.00,0.00,NULL,'ACTIVE','2026-12-06 17:11:57',NULL),
(14,'BB-CAN-BODY-05','8992600000012','Thân lon nhôm 330 ml',4,'Cái','RAW_MATERIAL',1000,100000,1500.00,0.00,NULL,'ACTIVE','2026-12-06 17:11:57',NULL),
(15,'BB-CAN-LID-06','8992600000013','Nắp lon nhôm',4,'Cái','RAW_MATERIAL',1000,100000,400.00,0.00,NULL,'ACTIVE','2026-12-06 17:11:57',NULL),
(16,'BB-CARTON-07','8992600000014','Thùng carton đóng gói 24 sản phẩm',4,'Cái','RAW_MATERIAL',500,100000,3500.00,0.00,NULL,'ACTIVE','2026-12-06 17:11:57',NULL);
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_orders`
--

DROP TABLE IF EXISTS `purchase_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchase_orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `po_code` varchar(50) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `order_date` date NOT NULL,
  `expected_delivery` date DEFAULT NULL,
  `status` enum('PENDING','QC_INSPECTING','APPROVED_FOR_RECEIPT','COMPLETED','CANCELLED') DEFAULT 'PENDING',
  `total_amount` decimal(15,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `po_code` (`po_code`),
  KEY `supplier_id` (`supplier_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `purchase_orders_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `purchase_orders_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_orders`
--

LOCK TABLES `purchase_orders` WRITE;
/*!40000 ALTER TABLE `purchase_orders` DISABLE KEYS */;
INSERT INTO `purchase_orders` VALUES
(1,'PO-2026-11-001',1,6,'2026-11-01','2026-11-05','COMPLETED',44000000.00,'Đơn mua đường tinh luyện','2026-12-04 18:19:32'),
(2,'PO-CHO-NHAP-20261201-01',1,6,'2026-12-01','2026-12-05','COMPLETED',17600000.00,'Đơn mua hàng đã kiểm định QC đạt, chờ lập phiếu nhập kho','2026-12-04 18:19:32'),
(3,'PO-20261205-07AE64',3,6,'2026-12-05','2026-12-07','COMPLETED',33250000.00,NULL,'2026-12-05 02:38:48'),
(4,'PO-20261205-4E554B',3,6,'2026-12-05','2026-12-07','COMPLETED',23750000.00,NULL,'2026-12-05 02:44:56'),
(5,'PO-20261205-406FB7',1,6,'2026-12-05','2026-12-07','COMPLETED',102000000.00,NULL,'2026-12-05 02:53:52'),
(6,'PO-20261205-510B46',3,6,'2026-12-05','2026-12-07','COMPLETED',83300000.00,NULL,'2026-12-05 03:01:24'),
(7,'PO-20261205-F0B5F6',3,6,'2026-12-05','2026-12-07','COMPLETED',403200000.00,NULL,'2026-12-05 03:07:21'),
(8,'PO-20261205-CD1A50',1,6,'2026-12-05','2026-12-08','COMPLETED',155800000000.00,NULL,'2026-12-05 03:11:50'),
(9,'PO-20261205-252645',3,6,'2026-12-05','2026-12-06','COMPLETED',1421000000.00,NULL,'2026-12-05 03:16:37'),
(10,'PO-20261205-F18F79',1,6,'2026-12-05','2026-12-07','COMPLETED',306000000.00,NULL,'2026-12-05 03:21:25'),
(11,'PO-20261205-7443CA',2,6,'2026-12-05','2026-12-06','COMPLETED',2772000000.00,NULL,'2026-12-05 03:24:55'),
(12,'PO-20261205-4E6FCA',3,6,'2026-12-05','2026-12-06','COMPLETED',88000000.00,NULL,'2026-12-05 03:28:01');
/*!40000 ALTER TABLE `purchase_orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qc_criteria`
--

DROP TABLE IF EXISTS `qc_criteria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qc_criteria` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `criterion_name` varchar(150) NOT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_qc_criterion` (`product_id`,`criterion_name`),
  CONSTRAINT `qc_criteria_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qc_criteria`
--

LOCK TABLES `qc_criteria` WRITE;
/*!40000 ALTER TABLE `qc_criteria` DISABLE KEYS */;
INSERT INTO `qc_criteria` VALUES
(1,1,'Ngoại quan & cảm quan',1,1),
(2,6,'Ngoại quan & cảm quan',1,1),
(3,2,'Ngoại quan & cảm quan',1,1),
(4,7,'Ngoại quan & cảm quan',1,1),
(5,3,'Ngoại quan & cảm quan',1,1),
(6,8,'Ngoại quan & cảm quan',1,1),
(7,4,'Ngoại quan & cảm quan',1,1),
(8,9,'Ngoại quan & cảm quan',1,1),
(9,10,'Ngoại quan & cảm quan',1,1),
(10,11,'Ngoại quan & cảm quan',1,1),
(11,5,'Ngoại quan & cảm quan',1,1),
(12,12,'Ngoại quan & cảm quan',1,1),
(16,1,'Chất lượng theo quy cách kỹ thuật',1,1),
(17,6,'Chất lượng theo quy cách kỹ thuật',1,1),
(18,2,'Chất lượng theo quy cách kỹ thuật',1,1),
(19,7,'Chất lượng theo quy cách kỹ thuật',1,1),
(20,3,'Chất lượng theo quy cách kỹ thuật',1,1),
(21,8,'Chất lượng theo quy cách kỹ thuật',1,1),
(22,4,'Chất lượng theo quy cách kỹ thuật',1,1),
(23,9,'Chất lượng theo quy cách kỹ thuật',1,1),
(24,10,'Chất lượng theo quy cách kỹ thuật',1,1),
(25,11,'Chất lượng theo quy cách kỹ thuật',1,1),
(26,5,'Chất lượng theo quy cách kỹ thuật',1,1),
(27,12,'Chất lượng theo quy cách kỹ thuật',1,1),
(31,1,'Bao bì / điều kiện bảo quản',1,1),
(32,6,'Bao bì / điều kiện bảo quản',1,1),
(33,2,'Bao bì / điều kiện bảo quản',1,1),
(34,7,'Bao bì / điều kiện bảo quản',1,1),
(35,3,'Bao bì / điều kiện bảo quản',1,1),
(36,8,'Bao bì / điều kiện bảo quản',1,1),
(37,4,'Bao bì / điều kiện bảo quản',1,1),
(38,9,'Bao bì / điều kiện bảo quản',1,1),
(39,10,'Bao bì / điều kiện bảo quản',1,1),
(40,11,'Bao bì / điều kiện bảo quản',1,1),
(41,5,'Bao bì / điều kiện bảo quản',1,1),
(42,12,'Bao bì / điều kiện bảo quản',1,1);
/*!40000 ALTER TABLE `qc_criteria` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qc_criterion_results`
--

DROP TABLE IF EXISTS `qc_criterion_results`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qc_criterion_results` (
  `inspection_id` int(11) NOT NULL,
  `criterion_id` int(11) NOT NULL,
  `result` enum('PASSED','REJECTED') NOT NULL,
  `notes` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`inspection_id`,`criterion_id`),
  KEY `criterion_id` (`criterion_id`),
  CONSTRAINT `qc_criterion_results_ibfk_1` FOREIGN KEY (`inspection_id`) REFERENCES `qc_inspections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `qc_criterion_results_ibfk_2` FOREIGN KEY (`criterion_id`) REFERENCES `qc_criteria` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qc_criterion_results`
--

LOCK TABLES `qc_criterion_results` WRITE;
/*!40000 ALTER TABLE `qc_criterion_results` DISABLE KEYS */;
INSERT INTO `qc_criterion_results` VALUES
(3,8,'PASSED',NULL),
(3,23,'PASSED',NULL),
(3,38,'PASSED',NULL),
(4,9,'PASSED',NULL),
(4,24,'PASSED',NULL),
(4,39,'PASSED',NULL),
(5,7,'PASSED',NULL),
(5,22,'PASSED',NULL),
(5,37,'PASSED',NULL),
(6,10,'PASSED',NULL),
(6,25,'PASSED',NULL),
(6,40,'PASSED',NULL),
(7,6,'PASSED',NULL),
(7,21,'PASSED',NULL),
(7,36,'PASSED',NULL),
(8,5,'PASSED',NULL),
(8,20,'PASSED',NULL),
(8,35,'PASSED',NULL),
(9,4,'PASSED',NULL),
(9,19,'PASSED',NULL),
(9,34,'PASSED',NULL),
(10,3,'PASSED',NULL),
(10,18,'PASSED',NULL),
(10,33,'PASSED',NULL),
(11,2,'PASSED',NULL),
(11,17,'PASSED',NULL),
(11,32,'PASSED',NULL),
(12,1,'PASSED',NULL),
(12,16,'PASSED',NULL),
(12,31,'PASSED',NULL),
(13,12,'PASSED',NULL),
(13,27,'PASSED',NULL),
(13,42,'PASSED',NULL),
(14,12,'PASSED',NULL),
(14,27,'PASSED',NULL),
(14,42,'PASSED',NULL);
/*!40000 ALTER TABLE `qc_criterion_results` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qc_inspections`
--

DROP TABLE IF EXISTS `qc_inspections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qc_inspections` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `qc_code` varchar(50) NOT NULL,
  `inspection_type` enum('INCOMING_MATERIAL','PRODUCTION_OUTPUT','CUSTOMER_RETURN') NOT NULL,
  `reference_code` varchar(50) NOT NULL,
  `inspector_id` int(11) NOT NULL,
  `inspection_date` datetime NOT NULL,
  `result` enum('PASSED','REJECTED','PARTIAL') NOT NULL,
  `passed_quantity` decimal(18,3) NOT NULL DEFAULT 0.000,
  `rejected_quantity` decimal(18,3) NOT NULL DEFAULT 0.000,
  `defect_reason` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `approval_status` enum('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'APPROVED',
  PRIMARY KEY (`id`),
  UNIQUE KEY `qc_code` (`qc_code`),
  KEY `inspector_id` (`inspector_id`),
  CONSTRAINT `qc_inspections_ibfk_1` FOREIGN KEY (`inspector_id`) REFERENCES `users` (`id`),
  CONSTRAINT `chk_int_qc_inspections_passed_quantity` CHECK (`passed_quantity` is null or `passed_quantity` = floor(`passed_quantity`)),
  CONSTRAINT `chk_int_qc_inspections_rejected_quantity` CHECK (`rejected_quantity` is null or `rejected_quantity` = floor(`rejected_quantity`))
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qc_inspections`
--

LOCK TABLES `qc_inspections` WRITE;
/*!40000 ALTER TABLE `qc_inspections` DISABLE KEYS */;
INSERT INTO `qc_inspections` VALUES
(1,'QC-2026-11-01','INCOMING_MATERIAL','PO-2026-11-001',5,'2026-11-01 09:30:00','PASSED',2000.000,0.000,NULL,'Đạt chuẩn VSATTP','APPROVED'),
(2,'QC-CHO-NHAP-001','INCOMING_MATERIAL','PO-CHO-NHAP-20261201-01',5,'2026-12-01 10:00:00','PASSED',800.000,0.000,NULL,'Đạt chuẩn nhập kho nguyên liệu','APPROVED'),
(3,'QC-20261205-B414D38E','INCOMING_MATERIAL','PO-20261205-07AE64',5,'2026-12-05 02:41:23','PASSED',95000.000,0.000,NULL,'Lô: PO-20261205-07AE64 · Số lượng giao: 95000','APPROVED'),
(4,'QC-20261205-F979960E','INCOMING_MATERIAL','PO-20261205-4E554B',5,'2026-12-05 02:45:55','PASSED',95000.000,0.000,NULL,'Lô: PO-20261205-4E554B · Số lượng giao: 95000','APPROVED'),
(5,'QC-20261205-E09C4E38','INCOMING_MATERIAL','PO-20261205-406FB7',5,'2026-12-05 02:55:32','PASSED',85000.000,0.000,NULL,'Lô: PO-20261205-406FB7 · Số lượng giao: 85000','APPROVED'),
(6,'QC-20261205-3F6FAC1E','INCOMING_MATERIAL','PO-20261205-510B46',5,'2026-12-05 03:04:26','PASSED',98000.000,0.000,NULL,'Lô: PO-20261205-510B46 · Số lượng giao: 98000','APPROVED'),
(7,'QC-20261205-11BE1842','INCOMING_MATERIAL','PO-20261205-F0B5F6',5,'2026-12-05 03:08:04','PASSED',9600.000,0.000,NULL,'Lô: PO-20261205-F0B5F6 · Số lượng giao: 9600','APPROVED'),
(8,'QC-20261205-FE344495','INCOMING_MATERIAL','PO-20261205-CD1A50',5,'2026-12-05 03:12:56','PASSED',164000.000,0.000,NULL,'Lô: PO-20261205-CD1A50 · Số lượng giao: 164000','APPROVED'),
(9,'QC-20261205-17EBC8BF','INCOMING_MATERIAL','PO-20261205-252645',5,'2026-12-05 03:17:26','PASSED',9800.000,0.000,NULL,'Lô: PO-20261205-252645 · Số lượng giao: 9800','APPROVED'),
(10,'QC-20261205-2D882132','INCOMING_MATERIAL','PO-20261205-F18F79',5,'2026-12-05 03:22:20','PASSED',1700.000,0.000,NULL,'Lô: PO-20261205-F18F79 · Số lượng giao: 1700','APPROVED'),
(11,'QC-20261205-4109A00B','INCOMING_MATERIAL','PO-20261205-7443CA',5,'2026-12-05 03:25:45','PASSED',99000.000,0.000,NULL,'Lô: PO-20261205-7443CA · Số lượng giao: 99000','APPROVED'),
(12,'QC-20261205-8E176ADC','INCOMING_MATERIAL','PO-20261205-4E6FCA',5,'2026-12-05 03:28:48','PASSED',4000.000,0.000,NULL,'Lô: PO-20261205-4E6FCA · Số lượng giao: 4000','APPROVED'),
(13,'QC-TP-20261205-63E651','PRODUCTION_OUTPUT','YCN-TP-20261205-6BEB1A',5,'2026-12-05 03:40:33','PASSED',100.000,0.000,NULL,'Yêu cầu QC: YCK-QC-TP-20261205-7FCABD · Lô: DEMO-2026-A620','APPROVED'),
(14,'QC-TP-20261206-8FF17B','PRODUCTION_OUTPUT','YCN-TP-20261206-A80638',5,'2026-12-06 19:21:29','PASSED',50.000,0.000,NULL,'Yêu cầu QC: YCK-QC-TP-20261206-10F0B1 · Lô: LOT-TP330-TEST-001','APPROVED');
/*!40000 ALTER TABLE `qc_inspections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qc_request_inspections`
--

DROP TABLE IF EXISTS `qc_request_inspections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qc_request_inspections` (
  `request_id` int(11) NOT NULL,
  `inspection_id` int(11) NOT NULL,
  PRIMARY KEY (`request_id`),
  UNIQUE KEY `inspection_id` (`inspection_id`),
  CONSTRAINT `qc_request_inspections_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `qc_requests` (`id`),
  CONSTRAINT `qc_request_inspections_ibfk_2` FOREIGN KEY (`inspection_id`) REFERENCES `qc_inspections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qc_request_inspections`
--

LOCK TABLES `qc_request_inspections` WRITE;
/*!40000 ALTER TABLE `qc_request_inspections` DISABLE KEYS */;
INSERT INTO `qc_request_inspections` VALUES
(1,2),
(3,3),
(4,4),
(5,5),
(6,6),
(7,7),
(8,8),
(9,9),
(10,10),
(11,11),
(12,12),
(13,13),
(14,14);
/*!40000 ALTER TABLE `qc_request_inspections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qc_requests`
--

DROP TABLE IF EXISTS `qc_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `qc_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `request_code` varchar(50) NOT NULL,
  `request_type` enum('INCOMING_MATERIAL','PRODUCTION_OUTPUT','CUSTOMER_RETURN') NOT NULL DEFAULT 'INCOMING_MATERIAL',
  `reference_code` varchar(50) DEFAULT NULL,
  `lot_id` int(11) NOT NULL,
  `expected_quantity` decimal(18,3) NOT NULL DEFAULT 0.000,
  `status` enum('PENDING','COMPLETED','CANCELLED') NOT NULL DEFAULT 'PENDING',
  `requested_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `request_code` (`request_code`),
  KEY `lot_id` (`lot_id`),
  KEY `requested_by` (`requested_by`),
  CONSTRAINT `qc_requests_ibfk_1` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`),
  CONSTRAINT `qc_requests_ibfk_2` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_int_qc_requests_expected_quantity` CHECK (`expected_quantity` is null or `expected_quantity` = floor(`expected_quantity`))
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qc_requests`
--

LOCK TABLES `qc_requests` WRITE;
/*!40000 ALTER TABLE `qc_requests` DISABLE KEYS */;
INSERT INTO `qc_requests` VALUES
(1,'YC-QC-001','INCOMING_MATERIAL','PO-CHO-NHAP-20261201-01',13,800.000,'COMPLETED',3,'2026-12-04 18:19:32'),
(2,'YC-QC-002','PRODUCTION_OUTPUT','KHSX-20261201-002',14,50.000,'PENDING',3,'2026-12-04 18:19:32'),
(3,'YCK-NL-20261205-D83AF4','INCOMING_MATERIAL','PO-20261205-07AE64',15,95000.000,'COMPLETED',3,'2026-12-05 02:40:53'),
(4,'YCK-NL-20261205-F2F802','INCOMING_MATERIAL','PO-20261205-4E554B',16,95000.000,'COMPLETED',3,'2026-12-05 02:45:30'),
(5,'YCK-NL-20261205-7292D3','INCOMING_MATERIAL','PO-20261205-406FB7',17,85000.000,'COMPLETED',3,'2026-12-05 02:54:26'),
(6,'YCK-NL-20261205-FE12EC','INCOMING_MATERIAL','PO-20261205-510B46',18,98000.000,'COMPLETED',3,'2026-12-05 03:04:07'),
(7,'YCK-NL-20261205-B8862D','INCOMING_MATERIAL','PO-20261205-F0B5F6',19,9600.000,'COMPLETED',3,'2026-12-05 03:07:44'),
(8,'YCK-NL-20261205-0D26B4','INCOMING_MATERIAL','PO-20261205-CD1A50',20,164000.000,'COMPLETED',3,'2026-12-05 03:12:28'),
(9,'YCK-NL-20261205-3E1CC9','INCOMING_MATERIAL','PO-20261205-252645',21,9800.000,'COMPLETED',3,'2026-12-05 03:17:02'),
(10,'YCK-NL-20261205-8C23FC','INCOMING_MATERIAL','PO-20261205-F18F79',22,1700.000,'COMPLETED',3,'2026-12-05 03:21:55'),
(11,'YCK-NL-20261205-18BCEF','INCOMING_MATERIAL','PO-20261205-7443CA',23,99000.000,'COMPLETED',3,'2026-12-05 03:25:25'),
(12,'YCK-NL-20261205-B32014','INCOMING_MATERIAL','PO-20261205-4E6FCA',24,4000.000,'COMPLETED',3,'2026-12-05 03:28:29'),
(13,'YCK-QC-TP-20261205-7FCABD','PRODUCTION_OUTPUT','YCN-TP-20261205-6BEB1A',25,100.000,'COMPLETED',7,'2026-12-05 03:40:11'),
(14,'YCK-QC-TP-20261206-10F0B1','PRODUCTION_OUTPUT','YCN-TP-20261206-A80638',182,50.000,'COMPLETED',7,'2026-12-06 19:12:03');
/*!40000 ALTER TABLE `qc_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `raw_material_inbound_requests`
--

DROP TABLE IF EXISTS `raw_material_inbound_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `raw_material_inbound_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `request_code` varchar(50) NOT NULL,
  `po_id` int(11) NOT NULL,
  `qc_inspection_id` int(11) NOT NULL,
  `warehouse_id` int(11) DEFAULT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `status` enum('PENDING_APPROVAL','WAITING_RECEIPT','RECEIPT_CREATED','RECEIVED','REJECTED','CANCELLED') NOT NULL DEFAULT 'PENDING_APPROVAL',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `request_code` (`request_code`),
  UNIQUE KEY `qc_inspection_id` (`qc_inspection_id`),
  KEY `po_id` (`po_id`),
  KEY `warehouse_id` (`warehouse_id`),
  KEY `assigned_by` (`assigned_by`),
  CONSTRAINT `raw_material_inbound_requests_ibfk_1` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`id`),
  CONSTRAINT `raw_material_inbound_requests_ibfk_2` FOREIGN KEY (`qc_inspection_id`) REFERENCES `qc_inspections` (`id`),
  CONSTRAINT `raw_material_inbound_requests_ibfk_3` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `raw_material_inbound_requests_ibfk_4` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `raw_material_inbound_requests`
--

LOCK TABLES `raw_material_inbound_requests` WRITE;
/*!40000 ALTER TABLE `raw_material_inbound_requests` DISABLE KEYS */;
INSERT INTO `raw_material_inbound_requests` VALUES
(1,'YCN-NL-2026-001',1,1,1,3,'RECEIPT_CREATED','Đã nhập kho KNL-01','2026-12-04 18:19:33'),
(2,'YCN-CHO-NHAP-001',2,2,1,3,'RECEIVED','Quản lý kho đã chỉ định kho KNL-01, chờ thủ kho lập phiếu nhập','2026-12-04 18:19:33'),
(3,'YCN-NL-20261205-097405',3,3,1,3,'RECEIVED','Tạo từ PO PO-20261205-07AE64 sau khi xác minh biên bản QC.','2026-12-05 02:42:01'),
(4,'YCN-NL-20261205-7281B1',4,4,1,3,'RECEIVED','Tạo từ PO PO-20261205-4E554B sau khi xác minh biên bản QC.','2026-12-05 02:46:19'),
(5,'YCN-NL-20261205-10BB4E',5,5,2,3,'RECEIVED','Tạo từ PO PO-20261205-406FB7 sau khi xác minh biên bản QC.','2026-12-05 02:56:04'),
(6,'YCN-NL-20261205-DE8A6C',6,6,2,3,'RECEIVED','Tạo từ PO PO-20261205-510B46 sau khi xác minh biên bản QC.','2026-12-05 03:04:44'),
(7,'YCN-NL-20261205-205722',7,7,1,3,'RECEIVED','Tạo từ PO PO-20261205-F0B5F6 sau khi xác minh biên bản QC.','2026-12-05 03:08:19'),
(8,'YCN-NL-20261205-B4B33C',8,8,1,3,'RECEIVED','Tạo từ PO PO-20261205-CD1A50 sau khi xác minh biên bản QC.','2026-12-05 03:13:17'),
(9,'YCN-NL-20261205-0255C8',9,9,1,3,'RECEIVED','Tạo từ PO PO-20261205-252645 sau khi xác minh biên bản QC.','2026-12-05 03:17:51'),
(10,'YCN-NL-20261205-3E3D9A',10,10,1,3,'RECEIVED','Tạo từ PO PO-20261205-F18F79 sau khi xác minh biên bản QC.','2026-12-05 03:22:38'),
(11,'YCN-NL-20261205-7E3A5C',11,11,1,3,'RECEIVED','Tạo từ PO PO-20261205-7443CA sau khi xác minh biên bản QC.','2026-12-05 03:25:59'),
(12,'YCN-NL-20261205-C226A3',12,12,1,3,'RECEIVED','Tạo từ PO PO-20261205-4E6FCA sau khi xác minh biên bản QC.','2026-12-05 03:29:57');
/*!40000 ALTER TABLE `raw_material_inbound_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `raw_material_qc_lot_details`
--

DROP TABLE IF EXISTS `raw_material_qc_lot_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `raw_material_qc_lot_details` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `qc_inspection_id` int(11) NOT NULL,
  `lot_id` int(11) NOT NULL,
  `delivered_qty` decimal(18,3) NOT NULL DEFAULT 0.000,
  `passed_qty` decimal(18,3) NOT NULL DEFAULT 0.000,
  `rejected_qty` decimal(18,3) NOT NULL DEFAULT 0.000,
  `qc_result` enum('PASSED','REJECTED','PARTIAL') NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_qc_lot` (`qc_inspection_id`,`lot_id`),
  KEY `lot_id` (`lot_id`),
  CONSTRAINT `raw_material_qc_lot_details_ibfk_1` FOREIGN KEY (`qc_inspection_id`) REFERENCES `qc_inspections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `raw_material_qc_lot_details_ibfk_2` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`),
  CONSTRAINT `chk_int_raw_material_qc_lot_details_delivered_qty` CHECK (`delivered_qty` is null or `delivered_qty` = floor(`delivered_qty`)),
  CONSTRAINT `chk_int_raw_material_qc_lot_details_passed_qty` CHECK (`passed_qty` is null or `passed_qty` = floor(`passed_qty`)),
  CONSTRAINT `chk_int_raw_material_qc_lot_details_rejected_qty` CHECK (`rejected_qty` is null or `rejected_qty` = floor(`rejected_qty`))
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `raw_material_qc_lot_details`
--

LOCK TABLES `raw_material_qc_lot_details` WRITE;
/*!40000 ALTER TABLE `raw_material_qc_lot_details` DISABLE KEYS */;
INSERT INTO `raw_material_qc_lot_details` VALUES
(1,1,1,2000.000,2000.000,0.000,'PASSED'),
(2,2,13,800.000,800.000,0.000,'PASSED'),
(3,3,15,95000.000,95000.000,0.000,'PASSED'),
(4,4,16,95000.000,95000.000,0.000,'PASSED'),
(5,5,17,85000.000,85000.000,0.000,'PASSED'),
(6,6,18,98000.000,98000.000,0.000,'PASSED'),
(7,7,19,9600.000,9600.000,0.000,'PASSED'),
(8,8,20,164000.000,164000.000,0.000,'PASSED'),
(9,9,21,9800.000,9800.000,0.000,'PASSED'),
(10,10,22,1700.000,1700.000,0.000,'PASSED'),
(11,11,23,99000.000,99000.000,0.000,'PASSED'),
(12,12,24,4000.000,4000.000,0.000,'PASSED');
/*!40000 ALTER TABLE `raw_material_qc_lot_details` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `request_status_history`
--

DROP TABLE IF EXISTS `request_status_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `request_status_history` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `doc_type` varchar(50) NOT NULL,
  `doc_code` varchar(50) NOT NULL,
  `old_status` varchar(50) DEFAULT NULL,
  `new_status` varchar(50) NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `changed_by` int(11) DEFAULT NULL,
  `reason` varchar(500) DEFAULT NULL,
  `changed_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_doc_history` (`doc_type`,`doc_code`),
  KEY `changed_by` (`changed_by`),
  CONSTRAINT `request_status_history_ibfk_1` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=173 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `request_status_history`
--

LOCK TABLES `request_status_history` WRITE;
/*!40000 ALTER TABLE `request_status_history` DISABLE KEYS */;
INSERT INTO `request_status_history` VALUES
(1,'AUDIT_BATCH','DOT-KK-DEMO-20261205',NULL,'PLANNED','Ban Giám đốc',2,NULL,'2026-12-05 01:43:14'),
(2,'AUDIT_BATCH','DOT-KK-DEMO-20261205','PLANNED','IN_PROGRESS','Hệ thống',NULL,'Tự động bắt đầu theo ngày bắt đầu của đợt.','2026-12-05 01:43:15'),
(3,'INVENTORY_AUDIT','KK-2026-11-05','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-05 01:55:09'),
(4,'INVENTORY_AUDIT','KK-20261205-D71442',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-05 01:56:06'),
(5,'INVENTORY_AUDIT','KK-20261205-D71442','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',4,NULL,'2026-12-05 02:13:28'),
(6,'INVENTORY_AUDIT','KK-20261205-D71442','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-05 02:13:49'),
(7,'INVENTORY_AUDIT','KK-20261205-D71442','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-05 02:14:14'),
(8,'STOCK_RECEIPT','PN-NVL-20261205033455-7B5F63',NULL,'PENDING','Kho',4,NULL,'2026-12-05 02:34:54'),
(9,'RAW_MATERIAL_INBOUND','YCN-CHO-NHAP-001','WAITING_RECEIPT','RECEIPT_CREATED','Kho',4,NULL,'2026-12-05 02:34:54'),
(10,'STOCK_RECEIPT','PN-NVL-20261205033455-7B5F63','PENDING','RECEIVED','Kho',3,NULL,'2026-12-05 02:35:10'),
(11,'PURCHASE_ORDER','PO-20261205-07AE64',NULL,'PENDING','Mua hàng',6,NULL,'2026-12-05 02:38:48'),
(12,'PURCHASE_ORDER','PO-20261205-07AE64','PENDING','QC_INSPECTING','Kho',3,NULL,'2026-12-05 02:40:53'),
(13,'PURCHASE_ORDER','PO-20261205-07AE64','QC_INSPECTING','APPROVED_FOR_RECEIPT','Kho',3,NULL,'2026-12-05 02:42:01'),
(14,'STOCK_RECEIPT','PN-NVL-20261205034253-9AE339',NULL,'PENDING','Kho',4,NULL,'2026-12-05 02:42:52'),
(15,'RAW_MATERIAL_INBOUND','YCN-NL-20261205-097405','WAITING_RECEIPT','RECEIPT_CREATED','Kho',4,NULL,'2026-12-05 02:42:52'),
(16,'STOCK_RECEIPT','PN-NVL-20261205034253-9AE339','PENDING','RECEIVED','Kho',3,NULL,'2026-12-05 02:43:14'),
(17,'PURCHASE_ORDER','PO-20261205-4E554B',NULL,'PENDING','Mua hàng',6,NULL,'2026-12-05 02:44:56'),
(18,'PURCHASE_ORDER','PO-20261205-4E554B','PENDING','QC_INSPECTING','Kho',3,NULL,'2026-12-05 02:45:30'),
(19,'PURCHASE_ORDER','PO-20261205-4E554B','QC_INSPECTING','APPROVED_FOR_RECEIPT','Kho',3,NULL,'2026-12-05 02:46:19'),
(20,'STOCK_RECEIPT','PN-NVL-20261205034643-932FBE',NULL,'PENDING','Kho',4,NULL,'2026-12-05 02:46:42'),
(21,'RAW_MATERIAL_INBOUND','YCN-NL-20261205-7281B1','WAITING_RECEIPT','RECEIPT_CREATED','Kho',4,NULL,'2026-12-05 02:46:42'),
(22,'STOCK_RECEIPT','PN-NVL-20261205034643-932FBE','PENDING','RECEIVED','Kho',3,NULL,'2026-12-05 02:46:56'),
(23,'PURCHASE_ORDER','PO-20261205-406FB7',NULL,'PENDING','Mua hàng',6,NULL,'2026-12-05 02:53:52'),
(24,'PURCHASE_ORDER','PO-20261205-406FB7','PENDING','QC_INSPECTING','Kho',3,NULL,'2026-12-05 02:54:26'),
(25,'PURCHASE_ORDER','PO-20261205-406FB7','QC_INSPECTING','APPROVED_FOR_RECEIPT','Kho',3,NULL,'2026-12-05 02:56:04'),
(26,'STOCK_RECEIPT','PN-NVL-20261205035635-6E4242',NULL,'PENDING','Kho',4,NULL,'2026-12-05 02:56:34'),
(27,'RAW_MATERIAL_INBOUND','YCN-NL-20261205-10BB4E','WAITING_RECEIPT','RECEIPT_CREATED','Kho',4,NULL,'2026-12-05 02:56:34'),
(28,'STOCK_RECEIPT','PN-NVL-20261205035635-6E4242','PENDING','RECEIVED','Kho',3,NULL,'2026-12-05 02:57:58'),
(29,'PURCHASE_ORDER','PO-20261205-510B46',NULL,'PENDING','Mua hàng',6,NULL,'2026-12-05 03:01:24'),
(30,'PURCHASE_ORDER','PO-20261205-510B46','PENDING','QC_INSPECTING','Kho',3,NULL,'2026-12-05 03:04:07'),
(31,'PURCHASE_ORDER','PO-20261205-510B46','QC_INSPECTING','APPROVED_FOR_RECEIPT','Kho',3,NULL,'2026-12-05 03:04:44'),
(32,'STOCK_RECEIPT','PN-NVL-20261205040502-DDDF17',NULL,'PENDING','Kho',4,NULL,'2026-12-05 03:05:01'),
(33,'RAW_MATERIAL_INBOUND','YCN-NL-20261205-DE8A6C','WAITING_RECEIPT','RECEIPT_CREATED','Kho',4,NULL,'2026-12-05 03:05:01'),
(34,'STOCK_RECEIPT','PN-NVL-20261205040502-DDDF17','PENDING','RECEIVED','Kho',3,NULL,'2026-12-05 03:05:18'),
(35,'PURCHASE_ORDER','PO-20261205-F0B5F6',NULL,'PENDING','Mua hàng',6,NULL,'2026-12-05 03:07:21'),
(36,'PURCHASE_ORDER','PO-20261205-F0B5F6','PENDING','QC_INSPECTING','Kho',3,NULL,'2026-12-05 03:07:44'),
(37,'PURCHASE_ORDER','PO-20261205-F0B5F6','QC_INSPECTING','APPROVED_FOR_RECEIPT','Kho',3,NULL,'2026-12-05 03:08:19'),
(38,'STOCK_RECEIPT','PN-NVL-20261205040842-A84819',NULL,'PENDING','Kho',4,NULL,'2026-12-05 03:08:40'),
(39,'RAW_MATERIAL_INBOUND','YCN-NL-20261205-205722','WAITING_RECEIPT','RECEIPT_CREATED','Kho',4,NULL,'2026-12-05 03:08:40'),
(40,'STOCK_RECEIPT','PN-NVL-20261205040842-A84819','PENDING','RECEIVED','Kho',3,NULL,'2026-12-05 03:08:56'),
(41,'PURCHASE_ORDER','PO-20261205-CD1A50',NULL,'PENDING','Mua hàng',6,NULL,'2026-12-05 03:11:50'),
(42,'PURCHASE_ORDER','PO-20261205-CD1A50','PENDING','QC_INSPECTING','Kho',3,NULL,'2026-12-05 03:12:28'),
(43,'PURCHASE_ORDER','PO-20261205-CD1A50','QC_INSPECTING','APPROVED_FOR_RECEIPT','Kho',3,NULL,'2026-12-05 03:13:17'),
(44,'STOCK_RECEIPT','PN-NVL-20261205041335-DF84D0',NULL,'PENDING','Kho',4,NULL,'2026-12-05 03:13:34'),
(45,'RAW_MATERIAL_INBOUND','YCN-NL-20261205-B4B33C','WAITING_RECEIPT','RECEIPT_CREATED','Kho',4,NULL,'2026-12-05 03:13:34'),
(46,'STOCK_RECEIPT','PN-NVL-20261205041335-DF84D0','PENDING','RECEIVED','Kho',3,NULL,'2026-12-05 03:13:51'),
(47,'PURCHASE_ORDER','PO-20261205-252645',NULL,'PENDING','Mua hàng',6,NULL,'2026-12-05 03:16:37'),
(48,'PURCHASE_ORDER','PO-20261205-252645','PENDING','QC_INSPECTING','Kho',3,NULL,'2026-12-05 03:17:02'),
(49,'PURCHASE_ORDER','PO-20261205-252645','QC_INSPECTING','APPROVED_FOR_RECEIPT','Kho',3,NULL,'2026-12-05 03:17:51'),
(50,'STOCK_RECEIPT','PN-NVL-20261205041808-4FC303',NULL,'PENDING','Kho',4,NULL,'2026-12-05 03:18:07'),
(51,'RAW_MATERIAL_INBOUND','YCN-NL-20261205-0255C8','WAITING_RECEIPT','RECEIPT_CREATED','Kho',4,NULL,'2026-12-05 03:18:07'),
(52,'STOCK_RECEIPT','PN-NVL-20261205041808-4FC303','PENDING','RECEIVED','Kho',3,NULL,'2026-12-05 03:18:19'),
(53,'PURCHASE_ORDER','PO-20261205-F18F79',NULL,'PENDING','Mua hàng',6,NULL,'2026-12-05 03:21:25'),
(54,'PURCHASE_ORDER','PO-20261205-F18F79','PENDING','QC_INSPECTING','Kho',3,NULL,'2026-12-05 03:21:56'),
(55,'PURCHASE_ORDER','PO-20261205-F18F79','QC_INSPECTING','APPROVED_FOR_RECEIPT','Kho',3,NULL,'2026-12-05 03:22:38'),
(56,'STOCK_RECEIPT','PN-NVL-20261205042256-9AF9EE',NULL,'PENDING','Kho',4,NULL,'2026-12-05 03:22:55'),
(57,'RAW_MATERIAL_INBOUND','YCN-NL-20261205-3E3D9A','WAITING_RECEIPT','RECEIPT_CREATED','Kho',4,NULL,'2026-12-05 03:22:55'),
(58,'STOCK_RECEIPT','PN-NVL-20261205042256-9AF9EE','PENDING','RECEIVED','Kho',3,NULL,'2026-12-05 03:23:21'),
(59,'PURCHASE_ORDER','PO-20261205-7443CA',NULL,'PENDING','Mua hàng',6,NULL,'2026-12-05 03:24:55'),
(60,'PURCHASE_ORDER','PO-20261205-7443CA','PENDING','QC_INSPECTING','Kho',3,NULL,'2026-12-05 03:25:25'),
(61,'PURCHASE_ORDER','PO-20261205-7443CA','QC_INSPECTING','APPROVED_FOR_RECEIPT','Kho',3,NULL,'2026-12-05 03:25:59'),
(62,'STOCK_RECEIPT','PN-NVL-20261205042618-5BD00E',NULL,'PENDING','Kho',4,NULL,'2026-12-05 03:26:17'),
(63,'RAW_MATERIAL_INBOUND','YCN-NL-20261205-7E3A5C','WAITING_RECEIPT','RECEIPT_CREATED','Kho',4,NULL,'2026-12-05 03:26:17'),
(64,'STOCK_RECEIPT','PN-NVL-20261205042618-5BD00E','PENDING','RECEIVED','Kho',3,NULL,'2026-12-05 03:26:32'),
(65,'PURCHASE_ORDER','PO-20261205-4E6FCA',NULL,'PENDING','Mua hàng',6,NULL,'2026-12-05 03:28:01'),
(66,'PURCHASE_ORDER','PO-20261205-4E6FCA','PENDING','QC_INSPECTING','Kho',3,NULL,'2026-12-05 03:28:30'),
(67,'PURCHASE_ORDER','PO-20261205-4E6FCA','QC_INSPECTING','APPROVED_FOR_RECEIPT','Kho',3,NULL,'2026-12-05 03:29:57'),
(68,'STOCK_RECEIPT','PN-NVL-20261205043015-4FE17B',NULL,'PENDING','Kho',4,NULL,'2026-12-05 03:30:14'),
(69,'RAW_MATERIAL_INBOUND','YCN-NL-20261205-C226A3','WAITING_RECEIPT','RECEIPT_CREATED','Kho',4,NULL,'2026-12-05 03:30:14'),
(70,'STOCK_RECEIPT','PN-NVL-20261205043015-4FE17B','PENDING','RECEIVED','Kho',3,NULL,'2026-12-05 03:30:28'),
(71,'MATERIAL_REQUEST','YCNL-20261205-D6781ED2D04E',NULL,'PENDING','Lập kế hoạch',8,NULL,'2026-12-05 03:37:52'),
(72,'MATERIAL_REQUEST','YCNL-20261205-D6781ED2D04E','PENDING','APPROVED','Kho',3,NULL,'2026-12-05 03:38:07'),
(73,'STOCK_ISSUE','PX-20261205-B67D52',NULL,'WAITING_APPROVAL','Kho',4,NULL,'2026-12-05 03:38:50'),
(74,'MATERIAL_REQUEST','YCNL-20261205-D6781ED2D04E','APPROVED','FULFILLED','Kho',3,NULL,'2026-12-05 03:39:20'),
(75,'STOCK_ISSUE','PX-20261205-B67D52','WAITING_APPROVAL','ISSUED','Kho',3,NULL,'2026-12-05 03:39:20'),
(76,'FINISHED_GOODS_INBOUND','YCN-TP-20261205-6BEB1A',NULL,'WAITING_QC','Xưởng',7,NULL,'2026-12-05 03:40:11'),
(77,'FINISHED_GOODS_INBOUND','YCN-TP-20261205-6BEB1A','WAITING_QC','PENDING_APPROVAL','QA/QC',5,NULL,'2026-12-05 03:40:34'),
(78,'FINISHED_GOODS_INBOUND','YCN-TP-20261205-6BEB1A','PENDING_APPROVAL','WAITING_RECEIPT','Kho',3,NULL,'2026-12-05 03:40:46'),
(79,'FINISHED_GOODS_INBOUND','YCN-TP-20261205-6BEB1A','WAITING_RECEIPT','RECEIPT_CREATED','Kho',4,NULL,'2026-12-05 03:41:02'),
(80,'STOCK_RECEIPT','PN-TP-20261205-398C72','PENDING','RECEIVED','Kho',3,NULL,'2026-12-05 03:41:17'),
(81,'SALES_ORDER','SO-20261205-57B594',NULL,'PENDING','Bán hàng',9,NULL,'2026-12-05 04:51:54'),
(82,'SALES_ORDER','SO-20261205-57B594','PENDING','APPROVED','Kho',3,NULL,'2026-12-05 04:52:26'),
(83,'STOCK_ISSUE','PX-20261205-48F08A',NULL,'WAITING_APPROVAL','Kho',4,NULL,'2026-12-05 04:53:01'),
(84,'SALES_ORDER','DH-2026-12-001','APPROVED','SHIPPED','Kho',3,NULL,'2026-12-05 04:53:25'),
(85,'STOCK_ISSUE','PX-20261205-48F08A','WAITING_APPROVAL','ISSUED','Kho',3,NULL,'2026-12-05 04:53:25'),
(86,'STOCK_ISSUE','PX-20261205-15DEF6',NULL,'WAITING_APPROVAL','Kho',9,NULL,'2026-12-05 04:54:34'),
(87,'SALES_ORDER','SO-20261205-57B594','APPROVED','SHIPPED','Kho',3,NULL,'2026-12-05 04:54:54'),
(88,'STOCK_ISSUE','PX-20261205-15DEF6','WAITING_APPROVAL','ISSUED','Kho',3,NULL,'2026-12-05 04:54:54'),
(89,'AUDIT_BATCH','DOT-KK-DEMO-20261206',NULL,'PLANNED','Ban Giám đốc',2,NULL,'2026-12-06 16:31:18'),
(90,'AUDIT_BATCH','DOT-KK-DEMO-20261206','PLANNED','IN_PROGRESS','Hệ thống',NULL,'Tự động bắt đầu theo ngày bắt đầu của đợt.','2026-12-06 16:31:19'),
(91,'AUDIT_BATCH','DOT-KK-DEMO-202612',NULL,'PLANNED','Ban Giám đốc',2,NULL,'2026-12-06 16:53:56'),
(92,'AUDIT_BATCH','DOT-KK-DEMO-202612','PLANNED','IN_PROGRESS','Hệ thống',NULL,'Tự động bắt đầu theo ngày bắt đầu của đợt.','2026-12-06 16:53:57'),
(93,'AUDIT_BATCH','DOT-KK-DEMO-20261205','IN_PROGRESS','COMPLETED','Ban Giám đốc',2,NULL,'2026-12-06 16:54:09'),
(94,'AUDIT_BATCH','DOT-KK-2026-Q4','IN_PROGRESS','COMPLETED','Ban Giám đốc',2,NULL,'2026-12-06 16:54:13'),
(95,'AUDIT_BATCH','DOT-KK-TEST-01',NULL,'PLANNED','Ban Giám đốc',2,NULL,'2026-12-06 16:59:35'),
(96,'AUDIT_BATCH','DOT-KK-TEST-01','PLANNED','IN_PROGRESS','Hệ thống',NULL,'Tự động bắt đầu theo ngày bắt đầu của đợt.','2026-12-06 16:59:35'),
(97,'INVENTORY_AUDIT','KK-20261206-16825B',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-06 17:01:48'),
(98,'INVENTORY_AUDIT','KK-20261206-16825B','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',15,NULL,'2026-12-06 17:33:55'),
(99,'INVENTORY_AUDIT','KK-20261206-16825B','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-06 17:34:19'),
(100,'INVENTORY_AUDIT','KK-20261206-16825B','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-06 17:34:59'),
(101,'AUDIT_BATCH','DOT-KK-DX-01',NULL,'PLANNED','Ban Giám đốc',2,NULL,'2026-12-06 17:44:16'),
(102,'AUDIT_BATCH','DOT-KK-DX-01','PLANNED','IN_PROGRESS','Hệ thống',NULL,'Tự động bắt đầu theo ngày bắt đầu của đợt.','2026-12-06 17:51:21'),
(103,'INVENTORY_AUDIT','KK-20261207-57F34B',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-06 17:52:52'),
(104,'MATERIAL_REQUEST','YCNL-20261206-1295A2F78BF0',NULL,'PENDING','Xưởng sản xuất',7,NULL,'2026-12-06 18:03:08'),
(105,'INVENTORY_AUDIT','KK-20261207-57F34B','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',20,NULL,'2026-12-06 18:07:03'),
(106,'INVENTORY_AUDIT','KK-20261207-57F34B','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-06 18:07:50'),
(107,'INVENTORY_AUDIT','KK-20261207-57F34B','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-06 18:08:10'),
(108,'AUDIT_BATCH','DOT-KK-DX-01','IN_PROGRESS','COMPLETED','Ban Giám đốc',2,NULL,'2026-12-06 18:08:30'),
(109,'MATERIAL_REQUEST','YCNL-20261206-1295A2F78BF0','PENDING','APPROVED','Kho',3,NULL,'2026-12-06 18:21:53'),
(110,'STOCK_ISSUE','PX-20261206-BD2467',NULL,'APPROVED','Kho',14,'Lập phiếu theo yêu cầu nguyên liệu đã duyệt, chờ nhân viên bàn giao.','2026-12-06 18:22:37'),
(111,'AUDIT_BATCH','DOT-KK-DK-01',NULL,'PLANNED','Ban Giám đốc',2,NULL,'2026-12-06 18:25:00'),
(112,'AUDIT_BATCH','DOT-KK-DK-01','PLANNED','IN_PROGRESS','Hệ thống',NULL,'Tự động bắt đầu theo ngày bắt đầu của đợt.','2026-12-06 18:25:01'),
(113,'INVENTORY_AUDIT','KK-20261207-AFA8F4',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-06 18:27:45'),
(114,'INVENTORY_AUDIT','KK-20261207-F60750',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-06 18:27:45'),
(115,'INVENTORY_AUDIT','KK-20261207-E77887',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-06 18:27:46'),
(116,'INVENTORY_AUDIT','KK-20261207-F89D25',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-06 18:27:46'),
(117,'INVENTORY_AUDIT','KK-20261207-947DE1',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-06 18:27:46'),
(118,'INVENTORY_AUDIT','KK-20261207-035EC6',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-06 18:27:46'),
(119,'INVENTORY_AUDIT','KK-20261207-BA5621',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-06 18:27:47'),
(120,'INVENTORY_AUDIT','KK-20261207-2799C4',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-06 18:27:47'),
(121,'INVENTORY_AUDIT','KK-20261207-637B62',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-06 18:27:47'),
(122,'INVENTORY_AUDIT','KK-20261207-4E3333',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-06 18:27:47'),
(123,'INVENTORY_AUDIT','KK-20261207-59B88F',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-06 18:27:48'),
(124,'INVENTORY_AUDIT','KK-20261207-59B88F','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',5,NULL,'2026-12-06 18:29:44'),
(125,'INVENTORY_AUDIT','KK-20261207-4E3333','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',5,NULL,'2026-12-06 18:29:50'),
(126,'INVENTORY_AUDIT','KK-20261207-637B62','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',5,NULL,'2026-12-06 18:29:54'),
(127,'INVENTORY_AUDIT','KK-20261207-2799C4','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',5,NULL,'2026-12-06 18:30:00'),
(128,'INVENTORY_AUDIT','KK-20261207-AFA8F4','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',5,NULL,'2026-12-06 18:30:30'),
(129,'MATERIAL_REQUEST','YCNL-20261206-44E39DF6A517',NULL,'PENDING','Xưởng sản xuất',7,NULL,'2026-12-06 18:31:22'),
(130,'INVENTORY_AUDIT','KK-20261207-BA5621','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',5,NULL,'2026-12-06 18:37:47'),
(131,'MATERIAL_REQUEST','YCNL-20261206-44E39DF6A517','PENDING','APPROVED','Kho',3,NULL,'2026-12-06 18:38:34'),
(132,'STOCK_ISSUE','PX-20261206-16E5AD',NULL,'APPROVED','Kho',14,'Lập phiếu theo yêu cầu nguyên liệu đã duyệt, chờ nhân viên bàn giao.','2026-12-06 18:39:15'),
(133,'INVENTORY_AUDIT','KK-20261207-035EC6','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',5,NULL,'2026-12-06 18:44:33'),
(134,'INVENTORY_AUDIT','KK-20261207-947DE1','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',5,NULL,'2026-12-06 18:50:33'),
(135,'INVENTORY_AUDIT','KK-20261207-F89D25','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',5,NULL,'2026-12-06 18:53:24'),
(136,'INVENTORY_AUDIT','KK-20261207-E77887','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',5,NULL,'2026-12-06 18:56:43'),
(137,'STOCK_ISSUE','PX-20261206-BE40EC',NULL,'APPROVED','Kho',14,'Lập phiếu theo yêu cầu nguyên liệu đã duyệt, chờ nhân viên bàn giao.','2026-12-06 19:03:17'),
(138,'MATERIAL_REQUEST','YCNL-TEST-DF261A9FBD','APPROVED','FULFILLED','Kho',14,NULL,'2026-12-06 19:05:43'),
(139,'STOCK_ISSUE','PX-20261206-BE40EC','APPROVED','ISSUED','Kho',14,'','2026-12-06 19:05:43'),
(140,'INVENTORY_AUDIT','KK-20261207-59B88F','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-06 19:08:20'),
(141,'INVENTORY_AUDIT','KK-20261207-4E3333','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-06 19:08:23'),
(142,'INVENTORY_AUDIT','KK-20261207-637B62','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-06 19:08:26'),
(143,'INVENTORY_AUDIT','KK-20261207-2799C4','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-06 19:08:27'),
(144,'INVENTORY_AUDIT','KK-20261207-BA5621','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-06 19:08:28'),
(145,'INVENTORY_AUDIT','KK-20261207-035EC6','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-06 19:08:31'),
(146,'INVENTORY_AUDIT','KK-20261207-947DE1','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-06 19:08:33'),
(147,'INVENTORY_AUDIT','KK-20261207-F89D25','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-06 19:08:35'),
(148,'INVENTORY_AUDIT','KK-20261207-E77887','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-06 19:08:37'),
(149,'INVENTORY_AUDIT','KK-20261207-AFA8F4','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-06 19:08:40'),
(150,'INVENTORY_AUDIT','KK-20261207-59B88F','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-06 19:09:25'),
(151,'INVENTORY_AUDIT','KK-20261207-4E3333','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-06 19:09:32'),
(152,'INVENTORY_AUDIT','KK-20261207-637B62','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-06 19:09:38'),
(153,'INVENTORY_AUDIT','KK-20261207-2799C4','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-06 19:09:44'),
(154,'INVENTORY_AUDIT','KK-20261207-BA5621','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-06 19:09:55'),
(155,'INVENTORY_AUDIT','KK-20261207-035EC6','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-06 19:10:06'),
(156,'INVENTORY_AUDIT','KK-20261207-947DE1','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-06 19:10:17'),
(157,'INVENTORY_AUDIT','KK-20261207-F89D25','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-06 19:10:28'),
(158,'INVENTORY_AUDIT','KK-20261207-E77887','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-06 19:10:37'),
(159,'INVENTORY_AUDIT','KK-20261207-AFA8F4','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-06 19:10:44'),
(160,'FINISHED_GOODS_INBOUND','YCN-TP-20261206-A80638',NULL,'WAITING_QC','Xưởng',7,NULL,'2026-12-06 19:12:03'),
(161,'FINISHED_GOODS_INBOUND','YCN-TP-20261206-A80638','WAITING_QC','PENDING_APPROVAL','QA/QC',5,NULL,'2026-12-06 19:21:30'),
(162,'FINISHED_GOODS_INBOUND','YCN-TP-20261206-A80638','PENDING_APPROVAL','WAITING_RECEIPT','Kho',3,NULL,'2026-12-06 19:21:57'),
(163,'FINISHED_GOODS_INBOUND','YCN-TP-20261206-A80638','WAITING_RECEIPT','RECEIPT_CREATED','Kho',19,NULL,'2026-12-06 19:46:13'),
(164,'STOCK_RECEIPT','PN-TP-20261206-412893','PENDING','RECEIVED','Kho',3,NULL,'2026-12-06 19:46:46'),
(165,'STOCK_ISSUE','PX-20261206-00A356',NULL,'WAITING_APPROVAL','Kho',19,NULL,'2026-12-06 19:51:07'),
(166,'SALES_ORDER','SO-TEST-TP330-001','APPROVED','SHIPPED','Kho',19,NULL,'2026-12-06 20:18:22'),
(167,'STOCK_ISSUE','PX-20261206-00A356','WAITING_APPROVAL','ISSUED','Kho',19,'','2026-12-06 20:18:22'),
(168,'INVENTORY_AUDIT','KK-20261207-F60750','IN_PROGRESS','REJECTED','DEMO_MAINTENANCE',NULL,'Ket thuc kiem ke demo','2026-12-06 20:34:58'),
(169,'STOCK_TRANSFER','DC-20261206-B7003B',NULL,'PENDING','Kho',14,'kho đầy','2026-12-06 21:20:38'),
(170,'STOCK_TRANSFER','DC-20261206-B7003B','PENDING','READY','Kho',3,NULL,'2026-12-06 21:24:14'),
(171,'STOCK_TRANSFER','DC-20261206-B7003B','READY','IN_TRANSIT','Kho',14,NULL,'2026-12-06 21:25:54'),
(172,'STOCK_TRANSFER','DC-20261206-B7003B','IN_TRANSIT','COMPLETED','Kho',15,NULL,'2026-12-06 21:26:45');
/*!40000 ALTER TABLE `request_status_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES
(1,'admin','Quản trị hệ thống','Toàn quyền cấu hình, quản lý tài khoản và phân quyền','2026-12-04 18:19:30'),
(2,'director','Ban Giám đốc','Xem Dashboard, báo cáo KPI, phê duyệt biên bản kiểm kê cân bằng kho','2026-12-04 18:19:30'),
(3,'manager','Quản lý kho','Phê duyệt yêu cầu nhập/xuất/chuyển kho, chỉ định kho, xác minh kiểm kê','2026-12-04 18:19:30'),
(4,'staff','Nhân viên kho','Thực thi nhập/xuất kho, xếp kệ, quét mã vạch, kiểm đếm thực tế','2026-12-04 18:19:30'),
(5,'qc','QA/QC Chất lượng','Kiểm tra chất lượng nguyên liệu nhập, thành phẩm xưởng, hàng lỗi/trả về','2026-12-04 18:19:30'),
(6,'procurement','Bộ phận Mua hàng','Quản lý Nhà cung cấp, tạo Đơn mua hàng (PO) và yêu cầu nhập nguyên liệu','2026-12-04 18:19:30'),
(7,'workshop','Xưởng sản xuất','Lập yêu cầu nhận nguyên liệu và yêu cầu nhập thành phẩm','2026-12-04 18:19:30'),
(8,'planning','Lập kế hoạch','Theo dõi tồn kho, lập kế hoạch sản xuất','2026-12-04 18:19:30'),
(9,'sales','Bộ phận Bán hàng','Quản lý khách hàng, tạo đơn hàng bán thành phẩm','2026-12-04 18:19:30');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_order_inventory_reservations`
--

DROP TABLE IF EXISTS `sales_order_inventory_reservations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales_order_inventory_reservations` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `sales_order_item_id` int(11) NOT NULL,
  `inventory_id` int(11) NOT NULL,
  `reserved_quantity` decimal(18,3) NOT NULL,
  `issued_quantity` decimal(18,3) NOT NULL DEFAULT 0.000,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sales_order_inventory_reservation` (`sales_order_item_id`,`inventory_id`),
  KEY `inventory_id` (`inventory_id`),
  CONSTRAINT `sales_order_inventory_reservations_ibfk_1` FOREIGN KEY (`sales_order_item_id`) REFERENCES `sales_order_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sales_order_inventory_reservations_ibfk_2` FOREIGN KEY (`inventory_id`) REFERENCES `inventory` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_int_sales_order_inventory_reservations_issued_quantity` CHECK (`issued_quantity` is null or `issued_quantity` = floor(`issued_quantity`)),
  CONSTRAINT `chk_int_sales_order_inventory_reservations_reserved_quantity` CHECK (`reserved_quantity` is null or `reserved_quantity` = floor(`reserved_quantity`))
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_order_inventory_reservations`
--

LOCK TABLES `sales_order_inventory_reservations` WRITE;
/*!40000 ALTER TABLE `sales_order_inventory_reservations` DISABLE KEYS */;
INSERT INTO `sales_order_inventory_reservations` VALUES
(1,1,6,120.000,120.000,'2026-12-04 18:19:32'),
(2,2,24,100.000,100.000,'2026-12-05 04:52:25'),
(3,3,229,30.000,30.000,'2026-12-06 19:50:06');
/*!40000 ALTER TABLE `sales_order_inventory_reservations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_order_items`
--

DROP TABLE IF EXISTS `sales_order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales_order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sales_order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `ordered_qty` int(11) NOT NULL,
  `shipped_qty` int(11) NOT NULL DEFAULT 0,
  `unit_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `sales_order_id` (`sales_order_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `sales_order_items_ibfk_1` FOREIGN KEY (`sales_order_id`) REFERENCES `sales_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sales_order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_order_items`
--

LOCK TABLES `sales_order_items` WRITE;
/*!40000 ALTER TABLE `sales_order_items` DISABLE KEYS */;
INSERT INTO `sales_order_items` VALUES
(1,1,5,120,120,120000.00),
(2,2,12,100,100,138000.00),
(3,3,12,30,30,138000.00);
/*!40000 ALTER TABLE `sales_order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_orders`
--

DROP TABLE IF EXISTS `sales_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales_orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_code` varchar(50) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `order_date` date NOT NULL,
  `delivery_date` date DEFAULT NULL,
  `status` enum('PENDING','APPROVED','SHIPPED','CANCELLED') NOT NULL DEFAULT 'PENDING',
  `approved_warehouse_id` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `total_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_code` (`order_code`),
  KEY `customer_id` (`customer_id`),
  KEY `created_by` (`created_by`),
  KEY `approved_warehouse_id` (`approved_warehouse_id`),
  KEY `approved_by` (`approved_by`),
  CONSTRAINT `sales_orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `sales_orders_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `sales_orders_ibfk_3` FOREIGN KEY (`approved_warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_orders_ibfk_4` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_orders`
--

LOCK TABLES `sales_orders` WRITE;
/*!40000 ALTER TABLE `sales_orders` DISABLE KEYS */;
INSERT INTO `sales_orders` VALUES
(1,'DH-2026-12-001',1,9,'2026-12-01','2026-12-05','SHIPPED',6,3,'2026-12-04 18:19:32',14400000.00,'Đơn hàng giao nhà phân phối miền Nam - đã chỉ định kho KTP-01','2026-12-04 18:19:32'),
(2,'SO-20261205-57B594',2,9,'2026-12-05','2026-12-07','SHIPPED',7,3,'2026-12-05 04:52:26',13800000.00,NULL,'2026-12-05 04:51:54'),
(3,'SO-TEST-TP330-001',1,3,'2026-12-06','2026-12-07','SHIPPED',6,3,'2026-12-06 19:50:06',4140000.00,'DEMO TEST - Finished goods outbound workflow','2026-12-06 19:50:06');
/*!40000 ALTER TABLE `sales_orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_issue_items`
--

DROP TABLE IF EXISTS `stock_issue_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_issue_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `stock_issue_id` int(11) NOT NULL,
  `sales_order_reservation_id` bigint(20) DEFAULT NULL,
  `product_id` int(11) NOT NULL,
  `lot_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `requested_quantity` decimal(18,3) NOT NULL,
  `actual_quantity` decimal(18,3) NOT NULL DEFAULT 0.000,
  PRIMARY KEY (`id`),
  KEY `stock_issue_id` (`stock_issue_id`),
  KEY `sales_order_reservation_id` (`sales_order_reservation_id`),
  KEY `product_id` (`product_id`),
  KEY `lot_id` (`lot_id`),
  KEY `location_id` (`location_id`),
  CONSTRAINT `stock_issue_items_ibfk_1` FOREIGN KEY (`stock_issue_id`) REFERENCES `stock_issues` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_issue_items_ibfk_2` FOREIGN KEY (`sales_order_reservation_id`) REFERENCES `sales_order_inventory_reservations` (`id`),
  CONSTRAINT `stock_issue_items_ibfk_3` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `stock_issue_items_ibfk_4` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`),
  CONSTRAINT `stock_issue_items_ibfk_5` FOREIGN KEY (`location_id`) REFERENCES `warehouse_locations` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_issue_items`
--

LOCK TABLES `stock_issue_items` WRITE;
/*!40000 ALTER TABLE `stock_issue_items` DISABLE KEYS */;
INSERT INTO `stock_issue_items` VALUES
(1,1,NULL,1,1,1,35.000,35.000),
(2,1,NULL,2,22,1,3.500,3.500),
(3,1,NULL,3,20,1,0.800,0.800),
(4,2,1,5,6,10,120.000,120.000),
(5,3,2,12,25,12,100.000,100.000),
(6,4,NULL,1,1,1,35.000,0.000),
(7,4,NULL,2,44,83,4.000,0.000),
(8,4,NULL,3,46,85,1.000,0.000),
(9,4,NULL,11,60,99,400.000,0.000),
(10,4,NULL,13,62,101,730.000,0.000),
(11,4,NULL,14,64,103,2400.000,0.000),
(12,4,NULL,15,66,105,2400.000,0.000),
(13,4,NULL,16,68,107,100.000,0.000),
(14,5,NULL,1,1,1,35.000,0.000),
(15,5,NULL,2,44,83,4.000,0.000),
(16,5,NULL,3,46,85,1.000,0.000),
(17,5,NULL,11,60,99,400.000,0.000),
(18,5,NULL,13,62,101,270.000,0.000),
(19,5,NULL,13,63,102,460.000,0.000),
(20,5,NULL,14,64,103,2400.000,0.000),
(21,5,NULL,15,66,105,2400.000,0.000),
(22,5,NULL,16,68,107,100.000,0.000),
(23,6,NULL,1,1,1,18.000,18.000),
(24,6,NULL,2,44,83,2.000,2.000),
(25,6,NULL,3,46,85,1.000,1.000),
(26,6,NULL,11,60,99,200.000,200.000),
(27,6,NULL,13,63,102,365.000,365.000),
(28,6,NULL,14,64,103,1200.000,1200.000),
(29,6,NULL,15,66,105,1200.000,1200.000),
(30,6,NULL,16,68,107,50.000,50.000),
(31,7,3,12,182,11,30.000,30.000);
/*!40000 ALTER TABLE `stock_issue_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_issues`
--

DROP TABLE IF EXISTS `stock_issues`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_issues` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `issue_code` varchar(50) NOT NULL,
  `issue_type` enum('TO_WORKSHOP','TO_CUSTOMER','TRANSFER','DISPOSAL') NOT NULL,
  `reference_doc` varchar(50) NOT NULL,
  `warehouse_id` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `defective_return_id` int(11) DEFAULT NULL,
  `defective_disposition` enum('RETURN_TO_SUPPLIER','REWORK_WORKSHOP','DISPOSED') DEFAULT NULL,
  `status` enum('DRAFT','WAITING_APPROVAL','APPROVED','ISSUED','CANCELLED') DEFAULT 'ISSUED',
  `issue_date` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `issue_code` (`issue_code`),
  KEY `warehouse_id` (`warehouse_id`),
  KEY `created_by` (`created_by`),
  KEY `approved_by` (`approved_by`),
  CONSTRAINT `stock_issues_ibfk_1` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`),
  CONSTRAINT `stock_issues_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `stock_issues_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_issues`
--

LOCK TABLES `stock_issues` WRITE;
/*!40000 ALTER TABLE `stock_issues` DISABLE KEYS */;
INSERT INTO `stock_issues` VALUES
(1,'PX-20261205-B67D52','TO_WORKSHOP','YCNL-20261205-D6781ED2D04E',1,4,3,NULL,NULL,'ISSUED','2026-12-05 03:39:20','Phân bổ FEFO tại KNL-01; có thể lập phiếu tiếp theo từ kho khác để đáp ứng phần còn lại.','2026-12-05 03:38:50'),
(2,'PX-20261205-48F08A','TO_CUSTOMER','DH-2026-12-001',6,4,3,NULL,NULL,'ISSUED','2026-12-05 04:53:24','Tự phân bổ FEFO; chờ Quản lý kho duyệt và ghi sổ.','2026-12-05 04:53:00'),
(3,'PX-20261205-15DEF6','TO_CUSTOMER','SO-20261205-57B594',7,9,3,NULL,NULL,'ISSUED','2026-12-05 04:54:54','Tự phân bổ FEFO; chờ Quản lý kho duyệt và ghi sổ.','2026-12-05 04:54:34'),
(4,'PX-20261206-BD2467','TO_WORKSHOP','YCNL-20261206-1295A2F78BF0',1,14,3,NULL,NULL,'APPROVED',NULL,'Xuất theo điều phối của Quản lý kho tại KNL-01 (FEFO).','2026-12-06 18:22:36'),
(5,'PX-20261206-16E5AD','TO_WORKSHOP','YCNL-20261206-44E39DF6A517',1,14,3,NULL,NULL,'APPROVED',NULL,'Xuất theo điều phối của Quản lý kho tại KNL-01 (FEFO).','2026-12-06 18:39:13'),
(6,'PX-20261206-BE40EC','TO_WORKSHOP','YCNL-TEST-DF261A9FBD',1,14,3,NULL,NULL,'ISSUED','2026-12-06 19:05:43','Xuất theo điều phối của Quản lý kho tại KNL-01 (FEFO).\nBàn giao bởi: Nhân viên Kho nguyên liệu 01 (ID: 14)','2026-12-06 19:03:16'),
(7,'PX-20261206-00A356','TO_CUSTOMER','SO-TEST-TP330-001',6,19,3,NULL,NULL,'ISSUED','2026-12-06 20:18:21','Tự phân bổ FEFO; chờ Quản lý kho duyệt và ghi sổ.\nBàn giao bởi: Nhân viên Kho thành phẩm 01 (ID: 19)','2026-12-06 19:51:07');
/*!40000 ALTER TABLE `stock_issues` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_movements`
--

DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_movements` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `movement_type` enum('RECEIPT','ISSUE','TRANSFER_IN','TRANSFER_OUT','ADJUSTMENT','RETURN_IN','DISPOSAL') NOT NULL,
  `warehouse_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `lot_id` int(11) NOT NULL,
  `quantity_delta` decimal(18,3) NOT NULL,
  `quantity_before` decimal(18,3) NOT NULL,
  `quantity_after` decimal(18,3) NOT NULL,
  `reference_type` varchar(30) NOT NULL,
  `reference_id` bigint(20) NOT NULL,
  `reference_code` varchar(50) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_stock_movements_position_time` (`warehouse_id`,`location_id`,`product_id`,`lot_id`,`created_at`),
  KEY `idx_stock_movements_reference` (`reference_type`,`reference_id`),
  KEY `location_id` (`location_id`),
  KEY `product_id` (`product_id`),
  KEY `lot_id` (`lot_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `stock_movements_ibfk_1` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`),
  CONSTRAINT `stock_movements_ibfk_2` FOREIGN KEY (`location_id`) REFERENCES `warehouse_locations` (`id`),
  CONSTRAINT `stock_movements_ibfk_3` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `stock_movements_ibfk_4` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`),
  CONSTRAINT `stock_movements_ibfk_5` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=241 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_movements`
--

LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
INSERT INTO `stock_movements` VALUES
(1,'ADJUSTMENT',1,1,1,1,-2.000,2319.000,2317.000,'INVENTORY_AUDIT',1,'KK-2026-11-05',2,'Hao hụt cân đối chiếu đường khi cấp pha chế.','2026-12-05 01:55:09'),
(2,'ADJUSTMENT',1,1,1,1,2.000,2317.000,2319.000,'INVENTORY_AUDIT',2,'KK-20261205-D71442',2,NULL,'2026-12-05 02:14:14'),
(3,'RECEIPT',1,1,1,13,800.000,0.000,800.000,'STOCK_RECEIPT',2,'PN-NVL-20261205033455-7B5F63',3,'','2026-12-05 02:35:10'),
(4,'RECEIPT',1,1,9,15,95000.000,0.000,95000.000,'STOCK_RECEIPT',3,'PN-NVL-20261205034253-9AE339',3,'','2026-12-05 02:43:13'),
(5,'RECEIPT',1,1,10,16,95000.000,0.000,95000.000,'STOCK_RECEIPT',4,'PN-NVL-20261205034643-932FBE',3,'','2026-12-05 02:46:56'),
(6,'RECEIPT',2,4,4,17,85000.000,0.000,85000.000,'STOCK_RECEIPT',5,'PN-NVL-20261205035635-6E4242',3,'','2026-12-05 02:57:57'),
(7,'RECEIPT',2,4,11,18,98000.000,0.000,98000.000,'STOCK_RECEIPT',6,'PN-NVL-20261205040502-DDDF17',3,'','2026-12-05 03:05:17'),
(8,'RECEIPT',1,1,8,19,9600.000,0.000,9600.000,'STOCK_RECEIPT',7,'PN-NVL-20261205040842-A84819',3,'','2026-12-05 03:08:56'),
(9,'RECEIPT',1,1,3,20,164000.000,0.000,164000.000,'STOCK_RECEIPT',8,'PN-NVL-20261205041335-DF84D0',3,'','2026-12-05 03:13:51'),
(10,'RECEIPT',1,1,7,21,9800.000,0.000,9800.000,'STOCK_RECEIPT',9,'PN-NVL-20261205041808-4FC303',3,'','2026-12-05 03:18:19'),
(11,'RECEIPT',1,1,2,22,1700.000,0.000,1700.000,'STOCK_RECEIPT',10,'PN-NVL-20261205042256-9AF9EE',3,'','2026-12-05 03:23:21'),
(12,'RECEIPT',1,1,6,23,99000.000,0.000,99000.000,'STOCK_RECEIPT',11,'PN-NVL-20261205042618-5BD00E',3,'','2026-12-05 03:26:31'),
(13,'RECEIPT',1,1,1,24,4000.000,0.000,4000.000,'STOCK_RECEIPT',12,'PN-NVL-20261205043015-4FE17B',3,'','2026-12-05 03:30:28'),
(14,'ISSUE',1,1,1,1,-35.000,2319.000,2284.000,'STOCK_ISSUE',1,'PX-20261205-B67D52',3,'Phân bổ FEFO tại KNL-01; có thể lập phiếu tiếp theo từ kho khác để đáp ứng phần còn lại.','2026-12-05 03:39:19'),
(15,'ISSUE',1,1,2,22,-3.500,1700.000,1696.500,'STOCK_ISSUE',1,'PX-20261205-B67D52',3,'Phân bổ FEFO tại KNL-01; có thể lập phiếu tiếp theo từ kho khác để đáp ứng phần còn lại.','2026-12-05 03:39:19'),
(16,'ISSUE',1,1,3,20,-0.800,164000.000,163999.200,'STOCK_ISSUE',1,'PX-20261205-B67D52',3,'Phân bổ FEFO tại KNL-01; có thể lập phiếu tiếp theo từ kho khác để đáp ứng phần còn lại.','2026-12-05 03:39:20'),
(17,'RECEIPT',7,12,12,25,100.000,0.000,100.000,'STOCK_RECEIPT',13,'PN-TP-20261205-398C72',3,NULL,'2026-12-05 03:41:17'),
(18,'ISSUE',6,10,5,6,-120.000,682.000,562.000,'STOCK_ISSUE',2,'PX-20261205-48F08A',3,'Tự phân bổ FEFO; chờ Quản lý kho duyệt và ghi sổ.','2026-12-05 04:53:24'),
(19,'ISSUE',7,12,12,25,-100.000,100.000,0.000,'STOCK_ISSUE',3,'PX-20261205-15DEF6',3,'Tự phân bổ FEFO; chờ Quản lý kho duyệt và ghi sổ.','2026-12-05 04:54:54'),
(20,'ADJUSTMENT',2,17,1,26,1000.000,0.000,1000.000,'DEMO_SEED',25,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(21,'ADJUSTMENT',3,18,1,26,1000.000,0.000,1000.000,'DEMO_SEED',26,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(22,'ADJUSTMENT',4,19,1,26,1000.000,0.000,1000.000,'DEMO_SEED',27,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(23,'ADJUSTMENT',5,20,1,26,1000.000,0.000,1000.000,'DEMO_SEED',28,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(24,'ADJUSTMENT',1,21,2,27,1000.000,0.000,1000.000,'DEMO_SEED',29,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(25,'ADJUSTMENT',3,22,2,27,1000.000,0.000,1000.000,'DEMO_SEED',30,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(26,'ADJUSTMENT',4,23,2,27,1000.000,0.000,1000.000,'DEMO_SEED',31,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(27,'ADJUSTMENT',5,24,2,27,1000.000,0.000,1000.000,'DEMO_SEED',32,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(28,'ADJUSTMENT',1,25,3,28,50.000,0.000,50.000,'DEMO_SEED',33,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(29,'ADJUSTMENT',2,26,3,28,50.000,0.000,50.000,'DEMO_SEED',34,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(30,'ADJUSTMENT',4,27,3,28,50.000,0.000,50.000,'DEMO_SEED',35,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(31,'ADJUSTMENT',5,28,3,28,50.000,0.000,50.000,'DEMO_SEED',36,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(32,'ADJUSTMENT',1,29,4,29,10000.000,0.000,10000.000,'DEMO_SEED',37,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(33,'ADJUSTMENT',2,30,4,29,10000.000,0.000,10000.000,'DEMO_SEED',38,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(34,'ADJUSTMENT',3,31,4,29,10000.000,0.000,10000.000,'DEMO_SEED',39,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(35,'ADJUSTMENT',4,32,4,29,9500.000,0.000,9500.000,'DEMO_SEED',40,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(36,'ADJUSTMENT',5,33,4,29,10000.000,0.000,10000.000,'DEMO_SEED',41,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(37,'ADJUSTMENT',1,34,6,30,100.000,0.000,100.000,'DEMO_SEED',42,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(38,'ADJUSTMENT',2,35,6,30,1000.000,0.000,1000.000,'DEMO_SEED',43,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(39,'ADJUSTMENT',3,36,6,30,1000.000,0.000,1000.000,'DEMO_SEED',44,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(40,'ADJUSTMENT',4,37,6,30,1000.000,0.000,1000.000,'DEMO_SEED',45,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(41,'ADJUSTMENT',5,38,6,30,1000.000,0.000,1000.000,'DEMO_SEED',46,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(42,'ADJUSTMENT',1,39,7,31,1000.000,0.000,1000.000,'DEMO_SEED',47,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(43,'ADJUSTMENT',3,40,7,31,1000.000,0.000,1000.000,'DEMO_SEED',48,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(44,'ADJUSTMENT',4,41,7,31,1000.000,0.000,1000.000,'DEMO_SEED',49,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(45,'ADJUSTMENT',5,42,7,31,1000.000,0.000,1000.000,'DEMO_SEED',50,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(46,'ADJUSTMENT',1,43,8,32,1000.000,0.000,1000.000,'DEMO_SEED',51,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(47,'ADJUSTMENT',2,44,8,32,1000.000,0.000,1000.000,'DEMO_SEED',52,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(48,'ADJUSTMENT',3,45,8,32,500.000,0.000,500.000,'DEMO_SEED',53,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(49,'ADJUSTMENT',4,46,8,32,1000.000,0.000,1000.000,'DEMO_SEED',54,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(50,'ADJUSTMENT',5,47,8,32,1000.000,0.000,1000.000,'DEMO_SEED',55,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(51,'ADJUSTMENT',1,48,9,33,10000.000,0.000,10000.000,'DEMO_SEED',56,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(52,'ADJUSTMENT',2,49,9,33,10000.000,0.000,10000.000,'DEMO_SEED',57,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(53,'ADJUSTMENT',3,50,9,33,10000.000,0.000,10000.000,'DEMO_SEED',58,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(54,'ADJUSTMENT',4,51,9,33,6000.000,0.000,6000.000,'DEMO_SEED',59,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(55,'ADJUSTMENT',5,52,9,33,10000.000,0.000,10000.000,'DEMO_SEED',60,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(56,'ADJUSTMENT',1,53,10,34,9000.000,0.000,9000.000,'DEMO_SEED',61,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(57,'ADJUSTMENT',2,54,10,34,10000.000,0.000,10000.000,'DEMO_SEED',62,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(58,'ADJUSTMENT',3,55,10,34,10000.000,0.000,10000.000,'DEMO_SEED',63,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(59,'ADJUSTMENT',4,56,10,34,10000.000,0.000,10000.000,'DEMO_SEED',64,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(60,'ADJUSTMENT',5,57,10,34,9600.000,0.000,9600.000,'DEMO_SEED',65,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(61,'ADJUSTMENT',1,58,11,35,10000.000,0.000,10000.000,'DEMO_SEED',66,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(62,'ADJUSTMENT',2,59,11,35,10000.000,0.000,10000.000,'DEMO_SEED',67,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(63,'ADJUSTMENT',3,60,11,35,10000.000,0.000,10000.000,'DEMO_SEED',68,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(64,'ADJUSTMENT',4,61,11,35,10000.000,0.000,10000.000,'DEMO_SEED',69,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(65,'ADJUSTMENT',5,62,11,35,9300.000,0.000,9300.000,'DEMO_SEED',70,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 14:49:14'),
(84,'ADJUSTMENT',2,4,2,3,1.000,240.000,241.000,'INVENTORY_AUDIT',6,'KK-20261206-16825B',2,'Phát hiện dư 1 Kg khi kiểm đếm thực tế','2026-12-06 17:34:58'),
(85,'ADJUSTMENT',1,81,1,42,500.000,0.000,500.000,'DEMO_SEED',89,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:21'),
(86,'ADJUSTMENT',1,82,1,43,500.000,0.000,500.000,'DEMO_SEED',90,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:21'),
(87,'ADJUSTMENT',1,83,2,44,100.000,0.000,100.000,'DEMO_SEED',91,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:21'),
(88,'ADJUSTMENT',1,84,2,45,100.000,0.000,100.000,'DEMO_SEED',92,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:22'),
(89,'ADJUSTMENT',1,85,3,46,10.000,0.000,10.000,'DEMO_SEED',93,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:22'),
(90,'ADJUSTMENT',1,86,3,47,10.000,0.000,10.000,'DEMO_SEED',94,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:22'),
(91,'ADJUSTMENT',1,87,4,48,12000.000,0.000,12000.000,'DEMO_SEED',95,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:22'),
(92,'ADJUSTMENT',1,88,4,49,12000.000,0.000,12000.000,'DEMO_SEED',96,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:23'),
(93,'ADJUSTMENT',1,89,6,50,500.000,0.000,500.000,'DEMO_SEED',97,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:23'),
(94,'ADJUSTMENT',1,90,6,51,500.000,0.000,500.000,'DEMO_SEED',98,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:23'),
(95,'ADJUSTMENT',1,91,7,52,100.000,0.000,100.000,'DEMO_SEED',99,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:23'),
(96,'ADJUSTMENT',1,92,7,53,100.000,0.000,100.000,'DEMO_SEED',100,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:23'),
(97,'ADJUSTMENT',1,93,8,54,100.000,0.000,100.000,'DEMO_SEED',101,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:24'),
(98,'ADJUSTMENT',1,94,8,55,100.000,0.000,100.000,'DEMO_SEED',102,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:24'),
(99,'ADJUSTMENT',1,95,9,56,12000.000,0.000,12000.000,'DEMO_SEED',103,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:24'),
(100,'ADJUSTMENT',1,96,9,57,12000.000,0.000,12000.000,'DEMO_SEED',104,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:24'),
(101,'ADJUSTMENT',1,97,10,58,12000.000,0.000,12000.000,'DEMO_SEED',105,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:24'),
(102,'ADJUSTMENT',1,98,10,59,12000.000,0.000,12000.000,'DEMO_SEED',106,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:25'),
(103,'ADJUSTMENT',1,99,11,60,2000.000,0.000,2000.000,'DEMO_SEED',107,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:25'),
(104,'ADJUSTMENT',1,100,11,61,2000.000,0.000,2000.000,'DEMO_SEED',108,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:25'),
(105,'ADJUSTMENT',1,101,13,62,1000.000,0.000,1000.000,'DEMO_SEED',109,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:25'),
(106,'ADJUSTMENT',1,102,13,63,1000.000,0.000,1000.000,'DEMO_SEED',110,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:25'),
(107,'ADJUSTMENT',1,103,14,64,12000.000,0.000,12000.000,'DEMO_SEED',111,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:26'),
(108,'ADJUSTMENT',1,104,14,65,12000.000,0.000,12000.000,'DEMO_SEED',112,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:26'),
(109,'ADJUSTMENT',1,105,15,66,12000.000,0.000,12000.000,'DEMO_SEED',113,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:26'),
(110,'ADJUSTMENT',1,106,15,67,12000.000,0.000,12000.000,'DEMO_SEED',114,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:26'),
(111,'ADJUSTMENT',1,107,16,68,500.000,0.000,500.000,'DEMO_SEED',115,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:26'),
(112,'ADJUSTMENT',1,108,16,69,500.000,0.000,500.000,'DEMO_SEED',116,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:27'),
(113,'ADJUSTMENT',2,109,1,70,500.000,0.000,500.000,'DEMO_SEED',117,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:27'),
(114,'ADJUSTMENT',2,110,1,71,500.000,0.000,500.000,'DEMO_SEED',118,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:27'),
(115,'ADJUSTMENT',2,111,2,72,100.000,0.000,100.000,'DEMO_SEED',119,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:27'),
(116,'ADJUSTMENT',2,112,2,73,100.000,0.000,100.000,'DEMO_SEED',120,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:28'),
(117,'ADJUSTMENT',2,113,3,74,10.000,0.000,10.000,'DEMO_SEED',121,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:28'),
(118,'ADJUSTMENT',2,114,3,75,10.000,0.000,10.000,'DEMO_SEED',122,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:28'),
(119,'ADJUSTMENT',2,115,4,76,12000.000,0.000,12000.000,'DEMO_SEED',123,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:28'),
(120,'ADJUSTMENT',2,116,4,77,12000.000,0.000,12000.000,'DEMO_SEED',124,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:28'),
(121,'ADJUSTMENT',2,117,6,78,500.000,0.000,500.000,'DEMO_SEED',125,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:29'),
(122,'ADJUSTMENT',2,118,6,79,500.000,0.000,500.000,'DEMO_SEED',126,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:29'),
(123,'ADJUSTMENT',2,119,7,80,100.000,0.000,100.000,'DEMO_SEED',127,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:29'),
(124,'ADJUSTMENT',2,120,7,81,100.000,0.000,100.000,'DEMO_SEED',128,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:29'),
(125,'ADJUSTMENT',2,121,8,82,100.000,0.000,100.000,'DEMO_SEED',129,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:29'),
(126,'ADJUSTMENT',2,122,8,83,100.000,0.000,100.000,'DEMO_SEED',130,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:30'),
(127,'ADJUSTMENT',2,123,9,84,12000.000,0.000,12000.000,'DEMO_SEED',131,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:30'),
(128,'ADJUSTMENT',2,124,9,85,12000.000,0.000,12000.000,'DEMO_SEED',132,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:30'),
(129,'ADJUSTMENT',2,125,10,86,12000.000,0.000,12000.000,'DEMO_SEED',133,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:30'),
(130,'ADJUSTMENT',2,126,10,87,12000.000,0.000,12000.000,'DEMO_SEED',134,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:30'),
(131,'ADJUSTMENT',2,127,11,88,2000.000,0.000,2000.000,'DEMO_SEED',135,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:31'),
(132,'ADJUSTMENT',2,128,11,89,2000.000,0.000,2000.000,'DEMO_SEED',136,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:31'),
(133,'ADJUSTMENT',2,129,13,90,1000.000,0.000,1000.000,'DEMO_SEED',137,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:31'),
(134,'ADJUSTMENT',2,130,13,91,1000.000,0.000,1000.000,'DEMO_SEED',138,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:31'),
(135,'ADJUSTMENT',2,131,14,92,12000.000,0.000,12000.000,'DEMO_SEED',139,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:32'),
(136,'ADJUSTMENT',2,132,14,93,12000.000,0.000,12000.000,'DEMO_SEED',140,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:32'),
(137,'ADJUSTMENT',2,133,15,94,12000.000,0.000,12000.000,'DEMO_SEED',141,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:32'),
(138,'ADJUSTMENT',2,134,15,95,12000.000,0.000,12000.000,'DEMO_SEED',142,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:32'),
(139,'ADJUSTMENT',2,135,16,96,500.000,0.000,500.000,'DEMO_SEED',143,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:32'),
(140,'ADJUSTMENT',2,136,16,97,500.000,0.000,500.000,'DEMO_SEED',144,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:33'),
(141,'ADJUSTMENT',3,137,1,98,500.000,0.000,500.000,'DEMO_SEED',145,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:33'),
(142,'ADJUSTMENT',3,138,1,99,500.000,0.000,500.000,'DEMO_SEED',146,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:33'),
(143,'ADJUSTMENT',3,139,2,100,100.000,0.000,100.000,'DEMO_SEED',147,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:33'),
(144,'ADJUSTMENT',3,140,2,101,100.000,0.000,100.000,'DEMO_SEED',148,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:33'),
(145,'ADJUSTMENT',3,141,3,102,10.000,0.000,10.000,'DEMO_SEED',149,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:34'),
(146,'ADJUSTMENT',3,142,3,103,10.000,0.000,10.000,'DEMO_SEED',150,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:34'),
(147,'ADJUSTMENT',3,143,4,104,12000.000,0.000,12000.000,'DEMO_SEED',151,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:34'),
(148,'ADJUSTMENT',3,144,4,105,12000.000,0.000,12000.000,'DEMO_SEED',152,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:34'),
(149,'ADJUSTMENT',3,145,6,106,500.000,0.000,500.000,'DEMO_SEED',153,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:34'),
(150,'ADJUSTMENT',3,146,6,107,500.000,0.000,500.000,'DEMO_SEED',154,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:35'),
(151,'ADJUSTMENT',3,147,7,108,100.000,0.000,100.000,'DEMO_SEED',155,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:35'),
(152,'ADJUSTMENT',3,148,7,109,100.000,0.000,100.000,'DEMO_SEED',156,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:35'),
(153,'ADJUSTMENT',3,149,8,110,100.000,0.000,100.000,'DEMO_SEED',157,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:35'),
(154,'ADJUSTMENT',3,150,8,111,100.000,0.000,100.000,'DEMO_SEED',158,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:35'),
(155,'ADJUSTMENT',3,151,9,112,12000.000,0.000,12000.000,'DEMO_SEED',159,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:36'),
(156,'ADJUSTMENT',3,152,9,113,12000.000,0.000,12000.000,'DEMO_SEED',160,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:36'),
(157,'ADJUSTMENT',3,153,10,114,12000.000,0.000,12000.000,'DEMO_SEED',161,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:36'),
(158,'ADJUSTMENT',3,154,10,115,12000.000,0.000,12000.000,'DEMO_SEED',162,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:36'),
(159,'ADJUSTMENT',3,155,11,116,2000.000,0.000,2000.000,'DEMO_SEED',163,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:36'),
(160,'ADJUSTMENT',3,156,11,117,2000.000,0.000,2000.000,'DEMO_SEED',164,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:37'),
(161,'ADJUSTMENT',3,157,13,118,1000.000,0.000,1000.000,'DEMO_SEED',165,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:37'),
(162,'ADJUSTMENT',3,158,13,119,1000.000,0.000,1000.000,'DEMO_SEED',166,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:37'),
(163,'ADJUSTMENT',3,159,14,120,12000.000,0.000,12000.000,'DEMO_SEED',167,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:37'),
(164,'ADJUSTMENT',3,160,14,121,12000.000,0.000,12000.000,'DEMO_SEED',168,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:37'),
(165,'ADJUSTMENT',3,161,15,122,12000.000,0.000,12000.000,'DEMO_SEED',169,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:38'),
(166,'ADJUSTMENT',3,162,15,123,12000.000,0.000,12000.000,'DEMO_SEED',170,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:38'),
(167,'ADJUSTMENT',3,163,16,124,500.000,0.000,500.000,'DEMO_SEED',171,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:38'),
(168,'ADJUSTMENT',3,164,16,125,500.000,0.000,500.000,'DEMO_SEED',172,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:38'),
(169,'ADJUSTMENT',4,165,1,126,500.000,0.000,500.000,'DEMO_SEED',173,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:39'),
(170,'ADJUSTMENT',4,166,1,127,500.000,0.000,500.000,'DEMO_SEED',174,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:39'),
(171,'ADJUSTMENT',4,167,2,128,100.000,0.000,100.000,'DEMO_SEED',175,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:39'),
(172,'ADJUSTMENT',4,168,2,129,100.000,0.000,100.000,'DEMO_SEED',176,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:39'),
(173,'ADJUSTMENT',4,169,3,130,10.000,0.000,10.000,'DEMO_SEED',177,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:39'),
(174,'ADJUSTMENT',4,170,3,131,10.000,0.000,10.000,'DEMO_SEED',178,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:40'),
(175,'ADJUSTMENT',4,171,4,132,12000.000,0.000,12000.000,'DEMO_SEED',179,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:40'),
(176,'ADJUSTMENT',4,172,4,133,12000.000,0.000,12000.000,'DEMO_SEED',180,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:40'),
(177,'ADJUSTMENT',4,173,6,134,500.000,0.000,500.000,'DEMO_SEED',181,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:40'),
(178,'ADJUSTMENT',4,174,6,135,500.000,0.000,500.000,'DEMO_SEED',182,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:41'),
(179,'ADJUSTMENT',4,175,7,136,100.000,0.000,100.000,'DEMO_SEED',183,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:41'),
(180,'ADJUSTMENT',4,176,7,137,100.000,0.000,100.000,'DEMO_SEED',184,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:41'),
(181,'ADJUSTMENT',4,177,8,138,100.000,0.000,100.000,'DEMO_SEED',185,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:41'),
(182,'ADJUSTMENT',4,178,8,139,100.000,0.000,100.000,'DEMO_SEED',186,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:42'),
(183,'ADJUSTMENT',4,179,9,140,12000.000,0.000,12000.000,'DEMO_SEED',187,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:42'),
(184,'ADJUSTMENT',4,180,9,141,12000.000,0.000,12000.000,'DEMO_SEED',188,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:42'),
(185,'ADJUSTMENT',4,181,10,142,12000.000,0.000,12000.000,'DEMO_SEED',189,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:42'),
(186,'ADJUSTMENT',4,182,10,143,12000.000,0.000,12000.000,'DEMO_SEED',190,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:42'),
(187,'ADJUSTMENT',4,183,11,144,2000.000,0.000,2000.000,'DEMO_SEED',191,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:43'),
(188,'ADJUSTMENT',4,184,11,145,2000.000,0.000,2000.000,'DEMO_SEED',192,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:43'),
(189,'ADJUSTMENT',4,185,13,146,1000.000,0.000,1000.000,'DEMO_SEED',193,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:43'),
(190,'ADJUSTMENT',4,186,13,147,1000.000,0.000,1000.000,'DEMO_SEED',194,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:43'),
(191,'ADJUSTMENT',4,187,14,148,12000.000,0.000,12000.000,'DEMO_SEED',195,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:43'),
(192,'ADJUSTMENT',4,188,14,149,12000.000,0.000,12000.000,'DEMO_SEED',196,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:44'),
(193,'ADJUSTMENT',4,189,15,150,12000.000,0.000,12000.000,'DEMO_SEED',197,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:44'),
(194,'ADJUSTMENT',4,190,15,151,12000.000,0.000,12000.000,'DEMO_SEED',198,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:44'),
(195,'ADJUSTMENT',4,191,16,152,500.000,0.000,500.000,'DEMO_SEED',199,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:44'),
(196,'ADJUSTMENT',4,192,16,153,500.000,0.000,500.000,'DEMO_SEED',200,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:45'),
(197,'ADJUSTMENT',5,193,1,154,500.000,0.000,500.000,'DEMO_SEED',201,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:45'),
(198,'ADJUSTMENT',5,194,1,155,500.000,0.000,500.000,'DEMO_SEED',202,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:45'),
(199,'ADJUSTMENT',5,195,2,156,100.000,0.000,100.000,'DEMO_SEED',203,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:45'),
(200,'ADJUSTMENT',5,196,2,157,100.000,0.000,100.000,'DEMO_SEED',204,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:46'),
(201,'ADJUSTMENT',5,197,3,158,10.000,0.000,10.000,'DEMO_SEED',205,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:46'),
(202,'ADJUSTMENT',5,198,3,159,10.000,0.000,10.000,'DEMO_SEED',206,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:46'),
(203,'ADJUSTMENT',5,199,4,160,12000.000,0.000,12000.000,'DEMO_SEED',207,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:46'),
(204,'ADJUSTMENT',5,200,4,161,12000.000,0.000,12000.000,'DEMO_SEED',208,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:46'),
(205,'ADJUSTMENT',5,201,6,162,500.000,0.000,500.000,'DEMO_SEED',209,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:47'),
(206,'ADJUSTMENT',5,202,6,163,500.000,0.000,500.000,'DEMO_SEED',210,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:47'),
(207,'ADJUSTMENT',5,203,7,164,100.000,0.000,100.000,'DEMO_SEED',211,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:47'),
(208,'ADJUSTMENT',5,204,7,165,100.000,0.000,100.000,'DEMO_SEED',212,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:47'),
(209,'ADJUSTMENT',5,205,8,166,100.000,0.000,100.000,'DEMO_SEED',213,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:47'),
(210,'ADJUSTMENT',5,206,8,167,100.000,0.000,100.000,'DEMO_SEED',214,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:48'),
(211,'ADJUSTMENT',5,207,9,168,12000.000,0.000,12000.000,'DEMO_SEED',215,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:48'),
(212,'ADJUSTMENT',5,208,9,169,12000.000,0.000,12000.000,'DEMO_SEED',216,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:48'),
(213,'ADJUSTMENT',5,209,10,170,12000.000,0.000,12000.000,'DEMO_SEED',217,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:48'),
(214,'ADJUSTMENT',5,210,10,171,12000.000,0.000,12000.000,'DEMO_SEED',218,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:48'),
(215,'ADJUSTMENT',5,211,11,172,2000.000,0.000,2000.000,'DEMO_SEED',219,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:49'),
(216,'ADJUSTMENT',5,212,11,173,2000.000,0.000,2000.000,'DEMO_SEED',220,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:49'),
(217,'ADJUSTMENT',5,213,13,174,1000.000,0.000,1000.000,'DEMO_SEED',221,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:49'),
(218,'ADJUSTMENT',5,214,13,175,1000.000,0.000,1000.000,'DEMO_SEED',222,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:49'),
(219,'ADJUSTMENT',5,215,14,176,12000.000,0.000,12000.000,'DEMO_SEED',223,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:49'),
(220,'ADJUSTMENT',5,216,14,177,12000.000,0.000,12000.000,'DEMO_SEED',224,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:50'),
(221,'ADJUSTMENT',5,217,15,178,12000.000,0.000,12000.000,'DEMO_SEED',225,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:50'),
(222,'ADJUSTMENT',5,218,15,179,12000.000,0.000,12000.000,'DEMO_SEED',226,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:50'),
(223,'ADJUSTMENT',5,219,16,180,500.000,0.000,500.000,'DEMO_SEED',227,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:50'),
(224,'ADJUSTMENT',5,220,16,181,500.000,0.000,500.000,'DEMO_SEED',228,'DEMO-20261206191721-bfb2',NULL,'Synthetic demo stock adjustment','2026-12-06 18:17:50'),
(225,'ISSUE',1,1,1,1,-18.000,2284.000,2266.000,'STOCK_ISSUE',6,'PX-20261206-BE40EC',14,'Xuất theo điều phối của Quản lý kho tại KNL-01 (FEFO).','2026-12-06 19:05:38'),
(226,'ISSUE',1,83,2,44,-2.000,100.000,98.000,'STOCK_ISSUE',6,'PX-20261206-BE40EC',14,'Xuất theo điều phối của Quản lý kho tại KNL-01 (FEFO).','2026-12-06 19:05:39'),
(227,'ISSUE',1,85,3,46,-1.000,10.000,9.000,'STOCK_ISSUE',6,'PX-20261206-BE40EC',14,'Xuất theo điều phối của Quản lý kho tại KNL-01 (FEFO).','2026-12-06 19:05:39'),
(228,'ISSUE',1,99,11,60,-200.000,2000.000,1800.000,'STOCK_ISSUE',6,'PX-20261206-BE40EC',14,'Xuất theo điều phối của Quản lý kho tại KNL-01 (FEFO).','2026-12-06 19:05:40'),
(229,'ISSUE',1,102,13,63,-365.000,1000.000,635.000,'STOCK_ISSUE',6,'PX-20261206-BE40EC',14,'Xuất theo điều phối của Quản lý kho tại KNL-01 (FEFO).','2026-12-06 19:05:41'),
(230,'ISSUE',1,103,14,64,-1200.000,12000.000,10800.000,'STOCK_ISSUE',6,'PX-20261206-BE40EC',14,'Xuất theo điều phối của Quản lý kho tại KNL-01 (FEFO).','2026-12-06 19:05:41'),
(231,'ISSUE',1,105,15,66,-1200.000,12000.000,10800.000,'STOCK_ISSUE',6,'PX-20261206-BE40EC',14,'Xuất theo điều phối của Quản lý kho tại KNL-01 (FEFO).','2026-12-06 19:05:42'),
(232,'ISSUE',1,107,16,68,-50.000,500.000,450.000,'STOCK_ISSUE',6,'PX-20261206-BE40EC',14,'Xuất theo điều phối của Quản lý kho tại KNL-01 (FEFO).','2026-12-06 19:05:43'),
(233,'ADJUSTMENT',4,56,10,34,-9000.000,10000.000,1000.000,'INVENTORY_AUDIT',25,'KK-20261207-947DE1',2,NULL,'2026-12-06 19:10:15'),
(234,'ADJUSTMENT',4,61,11,35,-9000.000,10000.000,1000.000,'INVENTORY_AUDIT',25,'KK-20261207-947DE1',2,NULL,'2026-12-06 19:10:15'),
(235,'RECEIPT',6,11,12,182,50.000,0.000,50.000,'STOCK_RECEIPT',14,'PN-TP-20261206-412893',3,NULL,'2026-12-06 19:46:45'),
(236,'ISSUE',6,11,12,182,-30.000,50.000,20.000,'STOCK_ISSUE',7,'PX-20261206-00A356',19,'Tự phân bổ FEFO; chờ Quản lý kho duyệt và ghi sổ.','2026-12-06 20:18:21'),
(237,'ADJUSTMENT',1,1,2,22,0.500,1696.500,1697.000,'INTEGER_MIGRATION',21,'ROUND-21-020B7B54',NULL,'Lam tron ton kho demo','2026-12-06 20:34:59'),
(238,'ADJUSTMENT',1,1,3,20,-0.200,163999.200,163999.000,'INTEGER_MIGRATION',19,'ROUND-19-9D97CF9B',NULL,'Lam tron ton kho demo','2026-12-06 20:34:59'),
(239,'TRANSFER_OUT',1,103,14,64,-50.000,10800.000,10750.000,'STOCK_TRANSFER',1,'DC-20261206-B7003B',14,'Nhân viên xác nhận thực xuất','2026-12-06 21:25:54'),
(240,'TRANSFER_IN',2,125,14,64,50.000,0.000,50.000,'STOCK_TRANSFER',1,'DC-20261206-B7003B',15,'Nhân viên xác nhận thực nhận','2026-12-06 21:26:44');
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_receipt_items`
--

DROP TABLE IF EXISTS `stock_receipt_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_receipt_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `stock_receipt_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `lot_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `quantity` decimal(18,3) NOT NULL,
  `unit_price` decimal(15,2) DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `stock_receipt_id` (`stock_receipt_id`),
  KEY `product_id` (`product_id`),
  KEY `lot_id` (`lot_id`),
  KEY `location_id` (`location_id`),
  CONSTRAINT `stock_receipt_items_ibfk_1` FOREIGN KEY (`stock_receipt_id`) REFERENCES `stock_receipts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_receipt_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `stock_receipt_items_ibfk_3` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`),
  CONSTRAINT `stock_receipt_items_ibfk_4` FOREIGN KEY (`location_id`) REFERENCES `warehouse_locations` (`id`),
  CONSTRAINT `chk_int_stock_receipt_items_quantity` CHECK (`quantity` is null or `quantity` = floor(`quantity`))
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_receipt_items`
--

LOCK TABLES `stock_receipt_items` WRITE;
/*!40000 ALTER TABLE `stock_receipt_items` DISABLE KEYS */;
INSERT INTO `stock_receipt_items` VALUES
(1,1,1,1,1,2000.000,22000.00),
(2,2,1,13,1,800.000,22000.00),
(3,3,9,15,1,95000.000,350.00),
(4,4,10,16,1,95000.000,250.00),
(5,5,4,17,4,85000.000,1200.00),
(6,6,11,18,4,98000.000,850.00),
(7,7,8,19,1,9600.000,42000.00),
(8,8,3,20,1,164000.000,950000.00),
(9,9,7,21,1,9800.000,145000.00),
(10,10,2,22,1,1700.000,180000.00),
(11,11,6,23,1,99000.000,28000.00),
(12,12,1,24,1,4000.000,22000.00),
(13,13,12,25,12,100.000,95000.00),
(14,14,12,182,11,50.000,95000.00);
/*!40000 ALTER TABLE `stock_receipt_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_receipts`
--

DROP TABLE IF EXISTS `stock_receipts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_receipts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `receipt_code` varchar(50) NOT NULL,
  `receipt_type` enum('RAW_MATERIAL','FINISHED_GOODS','DEFECTIVE_RETURN') NOT NULL,
  `reference_doc` varchar(50) NOT NULL,
  `qc_inspection_id` int(11) DEFAULT NULL,
  `warehouse_id` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `status` enum('PENDING','APPROVED','RECEIVED','REJECTED') DEFAULT 'RECEIVED',
  `receipt_date` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `receipt_code` (`receipt_code`),
  KEY `warehouse_id` (`warehouse_id`),
  KEY `created_by` (`created_by`),
  KEY `approved_by` (`approved_by`),
  KEY `qc_inspection_id` (`qc_inspection_id`),
  CONSTRAINT `stock_receipts_ibfk_1` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`),
  CONSTRAINT `stock_receipts_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `stock_receipts_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`),
  CONSTRAINT `stock_receipts_ibfk_4` FOREIGN KEY (`qc_inspection_id`) REFERENCES `qc_inspections` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_receipts`
--

LOCK TABLES `stock_receipts` WRITE;
/*!40000 ALTER TABLE `stock_receipts` DISABLE KEYS */;
INSERT INTO `stock_receipts` VALUES
(1,'PN-NVL-20261101-001','RAW_MATERIAL','PO-2026-11-001',1,1,4,3,'RECEIVED','2026-11-01 10:15:00','Phiếu nhập đường tinh luyện vào KNL-01','2026-12-04 18:19:33'),
(2,'PN-NVL-20261205033455-7B5F63','RAW_MATERIAL','PO-CHO-NHAP-20261201-01',2,1,4,3,'RECEIVED','2026-12-05 02:35:10','','2026-12-05 02:34:53'),
(3,'PN-NVL-20261205034253-9AE339','RAW_MATERIAL','PO-20261205-07AE64',3,1,4,3,'RECEIVED','2026-12-05 02:43:14','','2026-12-05 02:42:52'),
(4,'PN-NVL-20261205034643-932FBE','RAW_MATERIAL','PO-20261205-4E554B',4,1,4,3,'RECEIVED','2026-12-05 02:46:56','','2026-12-05 02:46:42'),
(5,'PN-NVL-20261205035635-6E4242','RAW_MATERIAL','PO-20261205-406FB7',5,2,4,3,'RECEIVED','2026-12-05 02:57:58','','2026-12-05 02:56:34'),
(6,'PN-NVL-20261205040502-DDDF17','RAW_MATERIAL','PO-20261205-510B46',6,2,4,3,'RECEIVED','2026-12-05 03:05:18','','2026-12-05 03:05:01'),
(7,'PN-NVL-20261205040842-A84819','RAW_MATERIAL','PO-20261205-F0B5F6',7,1,4,3,'RECEIVED','2026-12-05 03:08:56','','2026-12-05 03:08:40'),
(8,'PN-NVL-20261205041335-DF84D0','RAW_MATERIAL','PO-20261205-CD1A50',8,1,4,3,'RECEIVED','2026-12-05 03:13:51','','2026-12-05 03:13:34'),
(9,'PN-NVL-20261205041808-4FC303','RAW_MATERIAL','PO-20261205-252645',9,1,4,3,'RECEIVED','2026-12-05 03:18:19','','2026-12-05 03:18:06'),
(10,'PN-NVL-20261205042256-9AF9EE','RAW_MATERIAL','PO-20261205-F18F79',10,1,4,3,'RECEIVED','2026-12-05 03:23:21','','2026-12-05 03:22:54'),
(11,'PN-NVL-20261205042618-5BD00E','RAW_MATERIAL','PO-20261205-7443CA',11,1,4,3,'RECEIVED','2026-12-05 03:26:32','','2026-12-05 03:26:17'),
(12,'PN-NVL-20261205043015-4FE17B','RAW_MATERIAL','PO-20261205-4E6FCA',12,1,4,3,'RECEIVED','2026-12-05 03:30:28','','2026-12-05 03:30:13'),
(13,'PN-TP-20261205-398C72','FINISHED_GOODS','YCN-TP-20261205-6BEB1A',13,7,4,3,'RECEIVED','2026-12-05 03:41:17',NULL,'2026-12-05 03:41:02'),
(14,'PN-TP-20261206-412893','FINISHED_GOODS','YCN-TP-20261206-A80638',14,6,19,3,'RECEIVED','2026-12-06 19:46:46',NULL,'2026-12-06 19:46:13');
/*!40000 ALTER TABLE `stock_receipts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_transfer_items`
--

DROP TABLE IF EXISTS `stock_transfer_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_transfer_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transfer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `lot_id` int(11) NOT NULL,
  `from_location_id` int(11) NOT NULL,
  `to_location_id` int(11) DEFAULT NULL,
  `quantity` decimal(18,3) NOT NULL,
  `received_quantity` decimal(18,3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `transfer_id` (`transfer_id`),
  KEY `product_id` (`product_id`),
  KEY `lot_id` (`lot_id`),
  KEY `from_location_id` (`from_location_id`),
  KEY `to_location_id` (`to_location_id`),
  CONSTRAINT `stock_transfer_items_ibfk_1` FOREIGN KEY (`transfer_id`) REFERENCES `stock_transfers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_transfer_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `stock_transfer_items_ibfk_3` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`),
  CONSTRAINT `stock_transfer_items_ibfk_4` FOREIGN KEY (`from_location_id`) REFERENCES `warehouse_locations` (`id`),
  CONSTRAINT `stock_transfer_items_ibfk_5` FOREIGN KEY (`to_location_id`) REFERENCES `warehouse_locations` (`id`),
  CONSTRAINT `chk_int_stock_transfer_items_quantity` CHECK (`quantity` is null or `quantity` = floor(`quantity`))
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_transfer_items`
--

LOCK TABLES `stock_transfer_items` WRITE;
/*!40000 ALTER TABLE `stock_transfer_items` DISABLE KEYS */;
INSERT INTO `stock_transfer_items` VALUES
(1,1,14,64,103,125,50.000,50.000);
/*!40000 ALTER TABLE `stock_transfer_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_transfers`
--

DROP TABLE IF EXISTS `stock_transfers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_transfers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transfer_code` varchar(50) NOT NULL,
  `from_warehouse_id` int(11) NOT NULL,
  `to_warehouse_id` int(11) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `defective_return_id` int(11) DEFAULT NULL,
  `status` enum('PENDING','IN_TRANSIT','COMPLETED','REJECTED') DEFAULT 'PENDING',
  `transfer_date` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `requested_product_id` int(11) DEFAULT NULL,
  `requested_quantity` decimal(18,3) DEFAULT NULL,
  `dispatched_by` int(11) DEFAULT NULL,
  `received_by` int(11) DEFAULT NULL,
  `received_at` datetime DEFAULT NULL,
  `resolution_note` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transfer_code` (`transfer_code`),
  KEY `from_warehouse_id` (`from_warehouse_id`),
  KEY `to_warehouse_id` (`to_warehouse_id`),
  KEY `created_by` (`created_by`),
  KEY `approved_by` (`approved_by`),
  CONSTRAINT `stock_transfers_ibfk_1` FOREIGN KEY (`from_warehouse_id`) REFERENCES `warehouses` (`id`),
  CONSTRAINT `stock_transfers_ibfk_2` FOREIGN KEY (`to_warehouse_id`) REFERENCES `warehouses` (`id`),
  CONSTRAINT `stock_transfers_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `stock_transfers_ibfk_4` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_transfers`
--

LOCK TABLES `stock_transfers` WRITE;
/*!40000 ALTER TABLE `stock_transfers` DISABLE KEYS */;
INSERT INTO `stock_transfers` VALUES
(1,'DC-20261206-B7003B',1,2,14,3,NULL,'COMPLETED','2026-12-06 21:25:54','kho đầy','2026-12-06 21:20:38',14,50.000,14,15,'2026-12-06 21:26:44','');
/*!40000 ALTER TABLE `stock_transfers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `suppliers`
--

DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suppliers`
--

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
INSERT INTO `suppliers` VALUES
(1,'NCC-SUGAR','Nhà cung cấp Đường tinh luyện','Nguyễn Minh An','02837770001','sugar@example.com','Khu công nghiệp Biên Hòa, Đồng Nai','2026-12-04 18:19:31'),
(2,'NCC-INGREDIENT','Nhà cung cấp nguyên liệu đồ uống','Trần Thu Hà','02837770002','ingredient@example.com','Khu công nghiệp Tân Tạo, TP.HCM','2026-12-04 18:19:31'),
(3,'NCC-PACK','Nhà cung cấp bao bì thực phẩm','Lê Quốc Bảo','02837770003','packaging@example.com','Khu công nghiệp VSIP 1, Bình Dương','2026-12-04 18:19:31');
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role_id` int(11) NOT NULL,
  `employee_code` varchar(20) DEFAULT NULL,
  `account_code` varchar(20) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `workshop_id` int(11) DEFAULT NULL,
  `warehouse_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `employee_code` (`employee_code`),
  UNIQUE KEY `account_code` (`account_code`),
  KEY `role_id` (`role_id`),
  KEY `workshop_id` (`workshop_id`),
  KEY `fk_users_warehouse` (`warehouse_id`),
  CONSTRAINT `fk_users_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
  CONSTRAINT `users_ibfk_2` FOREIGN KEY (`workshop_id`) REFERENCES `workshops` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,1,'NV26010001','TK260001','admin','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Vũ Quản Trị Hệ Thống','admin@factory.com','0901000001',NULL,NULL,1,'2026-12-07 05:37:23','2026-12-04 18:19:30'),
(2,2,'NV26020002','TK260002','giamdoc','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Trần Tổng Giám Đốc','director@factory.com','0901000002',NULL,NULL,1,'2026-12-07 02:09:12','2026-12-04 18:19:30'),
(3,3,'NV26030003','TK260003','quanlykho','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Lê Quản Lý Kho','warehouse.manager@factory.com','0901000003',NULL,NULL,1,'2026-12-07 02:08:11','2026-12-04 18:19:30'),
(4,4,'NV26040004','TK260004','thukho','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nguyễn Nhân Viên Thủ Kho','thukho@factory.com','0901000004',NULL,NULL,1,'2026-12-06 11:21:56','2026-12-04 18:19:30'),
(5,5,'NV26050005','TK260005','qaqc','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Phạm Kiểm Định QA/QC','qc@factory.com','0901000005',NULL,NULL,1,'2026-12-06 19:12:27','2026-12-04 18:19:30'),
(6,6,'NV26060006','TK260006','muahang','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Hoàng Nhân Viên Mua Hàng','procurement@factory.com','0901000006',NULL,NULL,1,'2026-12-06 14:56:55','2026-12-04 18:19:30'),
(7,7,'NV26070007','TK260007','xuong1','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Đặng Quản Đốc Xưởng 1','workshop@factory.com','0901000007',1,NULL,1,'2026-12-06 20:53:28','2026-12-04 18:19:30'),
(8,8,'NV26080008','TK260008','kehoach','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Bùi Kỹ Sư Kế Hoạch','planning@factory.com','0901000008',NULL,NULL,1,'2026-12-06 20:25:22','2026-12-04 18:19:30'),
(9,9,'NV26090009','TK260009','banhang','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Đỗ Chuyên Viên Bán Hàng','sales@factory.com','0901000009',NULL,NULL,1,'2026-12-06 10:50:10','2026-12-04 18:19:30'),
(10,7,'NV26070011','TK260011','xuong2','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Quản đốc phân xưởng 2',NULL,NULL,2,NULL,1,'2026-12-06 16:57:17','2026-12-06 14:49:14'),
(11,7,'NV26070012','TK260012','xuong3','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Quản đốc phân xưởng 3',NULL,NULL,3,NULL,1,NULL,'2026-12-06 14:49:14'),
(12,7,'NV26070013','TK260013','xuong4','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Quản đốc phân xưởng 4',NULL,NULL,4,NULL,1,NULL,'2026-12-06 14:49:14'),
(13,7,'NV26070014','TK260014','xuong5','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Quản đốc phân xưởng 5',NULL,NULL,5,NULL,1,NULL,'2026-12-06 14:49:14'),
(14,4,'NV26040018','TK260018','knl01','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho nguyên liệu 01',NULL,NULL,NULL,1,1,'2026-12-06 21:14:31','2026-12-06 14:49:14'),
(15,4,'NV26040019','TK260019','knl02','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho nguyên liệu 02',NULL,NULL,NULL,2,1,'2026-12-06 21:26:26','2026-12-06 14:49:14'),
(16,4,'NV26040020','TK260020','knl03','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho nguyên liệu 03',NULL,NULL,NULL,3,1,NULL,'2026-12-06 14:49:14'),
(17,4,'NV26040021','TK260021','knl04','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho nguyên liệu 04',NULL,NULL,NULL,4,1,NULL,'2026-12-06 14:49:14'),
(18,4,'NV26040022','TK260022','knl05','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho nguyên liệu 05',NULL,NULL,NULL,5,1,NULL,'2026-12-06 14:49:14'),
(19,4,'NV26040023','TK260023','ktp01','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho thành phẩm 01',NULL,NULL,NULL,6,1,'2026-12-06 19:46:33','2026-12-06 14:49:14'),
(20,4,'NV26040024','TK260024','ktp02','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho thành phẩm 02',NULL,NULL,NULL,7,1,'2026-12-07 00:53:17','2026-12-06 14:49:14'),
(21,4,'NV26040025','TK260025','ktp03','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho thành phẩm 03',NULL,NULL,NULL,8,1,NULL,'2026-12-06 14:49:14'),
(22,4,'NV26040026','TK260026','ktp04','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho thành phẩm 04',NULL,NULL,NULL,9,1,NULL,'2026-12-06 14:49:14'),
(23,4,'NV26040027','TK260027','ktp05','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho thành phẩm 05',NULL,NULL,NULL,10,1,NULL,'2026-12-06 14:49:14'),
(24,4,'NV26040028','TK260028','khl01','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho Cách ly hàng lỗi & hàng trả về',NULL,NULL,NULL,11,1,'2026-12-06 22:14:18','2026-12-06 14:49:14');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `warehouse_locations`
--

DROP TABLE IF EXISTS `warehouse_locations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `warehouse_locations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `warehouse_id` int(11) NOT NULL,
  `zone_id` int(11) DEFAULT NULL,
  `location_code` varchar(50) NOT NULL,
  `aisle` varchar(20) NOT NULL,
  `rack` varchar(20) NOT NULL,
  `shelf` varchar(20) NOT NULL,
  `bin` varchar(20) NOT NULL,
  `max_weight_kg` decimal(10,2) DEFAULT 1000.00,
  `is_occupied` tinyint(1) DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `location_code` (`location_code`),
  KEY `warehouse_id` (`warehouse_id`),
  KEY `zone_id` (`zone_id`),
  CONSTRAINT `warehouse_locations_ibfk_1` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `warehouse_locations_ibfk_2` FOREIGN KEY (`zone_id`) REFERENCES `warehouse_zones` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=221 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `warehouse_locations`
--

LOCK TABLES `warehouse_locations` WRITE;
/*!40000 ALTER TABLE `warehouse_locations` DISABLE KEYS */;
INSERT INTO `warehouse_locations` VALUES
(1,1,1,'KNL01-A-R01-S01-B01','A','R01','S01','B01',2000.00,1,1),
(2,1,1,'KNL01-A-R01-S01-B02','A','R01','S01','B02',2000.00,1,1),
(3,1,2,'KNL01-A-R01-S02-B01','A','R01','S02','B01',2000.00,0,1),
(4,2,3,'KNL02-A-R01-S01-B01','A','R01','S01','B01',1500.00,1,1),
(5,2,3,'KNL02-A-R01-S01-B02','A','R01','S01','B02',1500.00,0,1),
(6,3,4,'KNL03-A-R01-S01-B03','A','R01','S01','B03',1500.00,1,1),
(7,4,5,'KNL04-B-R01-S01-B01','B','R01','S01','B01',2500.00,1,1),
(8,4,5,'KNL04-B-R01-S01-B02','B','R01','S01','B02',2500.00,0,1),
(9,5,6,'KNL05-B-R01-S01-B01','B','R01','S01','B01',2000.00,1,1),
(10,6,7,'KTP01-B-R05-S01-B01','B','R05','S01','B01',3000.00,1,1),
(11,6,7,'KTP01-B-R05-S01-B02','B','R05','S01','B02',3000.00,1,1),
(12,7,8,'KTP02-A-R01-S01-B01','A','R01','S01','B01',3000.00,0,1),
(13,8,9,'KTP03-A-R01-S01-B01','A','R01','S01','B01',3000.00,0,1),
(14,9,10,'KTP04-A-R01-S01-B01','A','R01','S01','B01',1500.00,0,1),
(15,10,11,'KTP05-A-R01-S01-B01','A','R01','S01','B01',3000.00,0,1),
(16,11,12,'KHL01-ERR-R01-S01-B01','ERR','R01','S01','B01',1500.00,0,1),
(17,2,3,'KNL02-D-R01-S01-B1','D','R01','S01','B1',2000.00,1,1),
(18,3,4,'KNL03-D-R01-S01-B1','D','R01','S01','B1',2000.00,1,1),
(19,4,5,'KNL04-D-R01-S01-B1','D','R01','S01','B1',2000.00,1,1),
(20,5,6,'KNL05-D-R01-S01-B1','D','R01','S01','B1',2000.00,1,1),
(21,1,1,'KNL01-D-R01-S01-B2','D','R01','S01','B2',2000.00,1,1),
(22,3,4,'KNL03-D-R01-S01-B2','D','R01','S01','B2',2000.00,1,1),
(23,4,5,'KNL04-D-R01-S01-B2','D','R01','S01','B2',2000.00,1,1),
(24,5,6,'KNL05-D-R01-S01-B2','D','R01','S01','B2',2000.00,1,1),
(25,1,1,'KNL01-D-R01-S01-B3','D','R01','S01','B3',2000.00,1,1),
(26,2,3,'KNL02-D-R01-S01-B3','D','R01','S01','B3',2000.00,1,1),
(27,4,5,'KNL04-D-R01-S01-B3','D','R01','S01','B3',2000.00,1,1),
(28,5,6,'KNL05-D-R01-S01-B3','D','R01','S01','B3',2000.00,1,1),
(29,1,1,'KNL01-D-R01-S01-B4','D','R01','S01','B4',2000.00,1,1),
(30,2,3,'KNL02-D-R01-S01-B4','D','R01','S01','B4',2000.00,1,1),
(31,3,4,'KNL03-D-R01-S01-B4','D','R01','S01','B4',2000.00,1,1),
(32,4,5,'KNL04-D-R01-S01-B4','D','R01','S01','B4',2000.00,1,1),
(33,5,6,'KNL05-D-R01-S01-B4','D','R01','S01','B4',2000.00,1,1),
(34,1,1,'KNL01-D-R01-S01-B6','D','R01','S01','B6',2000.00,1,1),
(35,2,3,'KNL02-D-R01-S01-B6','D','R01','S01','B6',2000.00,1,1),
(36,3,4,'KNL03-D-R01-S01-B6','D','R01','S01','B6',2000.00,1,1),
(37,4,5,'KNL04-D-R01-S01-B6','D','R01','S01','B6',2000.00,1,1),
(38,5,6,'KNL05-D-R01-S01-B6','D','R01','S01','B6',2000.00,1,1),
(39,1,1,'KNL01-D-R01-S01-B7','D','R01','S01','B7',2000.00,1,1),
(40,3,4,'KNL03-D-R01-S01-B7','D','R01','S01','B7',2000.00,1,1),
(41,4,5,'KNL04-D-R01-S01-B7','D','R01','S01','B7',2000.00,1,1),
(42,5,6,'KNL05-D-R01-S01-B7','D','R01','S01','B7',2000.00,1,1),
(43,1,1,'KNL01-D-R01-S01-B8','D','R01','S01','B8',2000.00,1,1),
(44,2,3,'KNL02-D-R01-S01-B8','D','R01','S01','B8',2000.00,1,1),
(45,3,4,'KNL03-D-R01-S01-B8','D','R01','S01','B8',2000.00,1,1),
(46,4,5,'KNL04-D-R01-S01-B8','D','R01','S01','B8',2000.00,1,1),
(47,5,6,'KNL05-D-R01-S01-B8','D','R01','S01','B8',2000.00,1,1),
(48,1,1,'KNL01-D-R01-S01-B9','D','R01','S01','B9',2000.00,1,1),
(49,2,3,'KNL02-D-R01-S01-B9','D','R01','S01','B9',2000.00,1,1),
(50,3,4,'KNL03-D-R01-S01-B9','D','R01','S01','B9',2000.00,1,1),
(51,4,5,'KNL04-D-R01-S01-B9','D','R01','S01','B9',2000.00,1,1),
(52,5,6,'KNL05-D-R01-S01-B9','D','R01','S01','B9',2000.00,1,1),
(53,1,1,'KNL01-D-R01-S01-B10','D','R01','S01','B10',2000.00,1,1),
(54,2,3,'KNL02-D-R01-S01-B10','D','R01','S01','B10',2000.00,1,1),
(55,3,4,'KNL03-D-R01-S01-B10','D','R01','S01','B10',2000.00,1,1),
(56,4,5,'KNL04-D-R01-S01-B10','D','R01','S01','B10',2000.00,1,1),
(57,5,6,'KNL05-D-R01-S01-B10','D','R01','S01','B10',2000.00,1,1),
(58,1,1,'KNL01-D-R01-S01-B11','D','R01','S01','B11',2000.00,1,1),
(59,2,3,'KNL02-D-R01-S01-B11','D','R01','S01','B11',2000.00,1,1),
(60,3,4,'KNL03-D-R01-S01-B11','D','R01','S01','B11',2000.00,1,1),
(61,4,5,'KNL04-D-R01-S01-B11','D','R01','S01','B11',2000.00,1,1),
(62,5,6,'KNL05-D-R01-S01-B11','D','R01','S01','B11',2000.00,1,1),
(81,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-1-1','DEMO','1','01','1',2000.00,1,1),
(82,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-1-2','DEMO','1','01','2',2000.00,1,1),
(83,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-2-1','DEMO','2','01','1',2000.00,1,1),
(84,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-2-2','DEMO','2','01','2',2000.00,1,1),
(85,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-3-1','DEMO','3','01','1',2000.00,1,1),
(86,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-3-2','DEMO','3','01','2',2000.00,1,1),
(87,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-4-1','DEMO','4','01','1',2000.00,1,1),
(88,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-4-2','DEMO','4','01','2',2000.00,1,1),
(89,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-6-1','DEMO','6','01','1',2000.00,1,1),
(90,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-6-2','DEMO','6','01','2',2000.00,1,1),
(91,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-7-1','DEMO','7','01','1',2000.00,1,1),
(92,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-7-2','DEMO','7','01','2',2000.00,1,1),
(93,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-8-1','DEMO','8','01','1',2000.00,1,1),
(94,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-8-2','DEMO','8','01','2',2000.00,1,1),
(95,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-9-1','DEMO','9','01','1',2000.00,1,1),
(96,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-9-2','DEMO','9','01','2',2000.00,1,1),
(97,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-10-1','DEMO','10','01','1',2000.00,1,1),
(98,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-10-2','DEMO','10','01','2',2000.00,1,1),
(99,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-11-1','DEMO','11','01','1',2000.00,1,1),
(100,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-11-2','DEMO','11','01','2',2000.00,1,1),
(101,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-13-1','DEMO','13','01','1',2000.00,1,1),
(102,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-13-2','DEMO','13','01','2',2000.00,1,1),
(103,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-14-1','DEMO','14','01','1',2000.00,1,1),
(104,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-14-2','DEMO','14','01','2',2000.00,1,1),
(105,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-15-1','DEMO','15','01','1',2000.00,1,1),
(106,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-15-2','DEMO','15','01','2',2000.00,1,1),
(107,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-16-1','DEMO','16','01','1',2000.00,1,1),
(108,1,NULL,'KNL-01-D-DEMO-20261206191721-bfb2-16-2','DEMO','16','01','2',2000.00,1,1),
(109,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-1-1','DEMO','1','01','1',2000.00,1,1),
(110,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-1-2','DEMO','1','01','2',2000.00,1,1),
(111,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-2-1','DEMO','2','01','1',2000.00,1,1),
(112,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-2-2','DEMO','2','01','2',2000.00,1,1),
(113,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-3-1','DEMO','3','01','1',2000.00,1,1),
(114,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-3-2','DEMO','3','01','2',2000.00,1,1),
(115,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-4-1','DEMO','4','01','1',2000.00,1,1),
(116,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-4-2','DEMO','4','01','2',2000.00,1,1),
(117,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-6-1','DEMO','6','01','1',2000.00,1,1),
(118,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-6-2','DEMO','6','01','2',2000.00,1,1),
(119,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-7-1','DEMO','7','01','1',2000.00,1,1),
(120,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-7-2','DEMO','7','01','2',2000.00,1,1),
(121,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-8-1','DEMO','8','01','1',2000.00,1,1),
(122,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-8-2','DEMO','8','01','2',2000.00,1,1),
(123,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-9-1','DEMO','9','01','1',2000.00,1,1),
(124,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-9-2','DEMO','9','01','2',2000.00,1,1),
(125,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-10-1','DEMO','10','01','1',2000.00,1,1),
(126,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-10-2','DEMO','10','01','2',2000.00,1,1),
(127,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-11-1','DEMO','11','01','1',2000.00,1,1),
(128,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-11-2','DEMO','11','01','2',2000.00,1,1),
(129,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-13-1','DEMO','13','01','1',2000.00,1,1),
(130,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-13-2','DEMO','13','01','2',2000.00,1,1),
(131,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-14-1','DEMO','14','01','1',2000.00,1,1),
(132,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-14-2','DEMO','14','01','2',2000.00,1,1),
(133,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-15-1','DEMO','15','01','1',2000.00,1,1),
(134,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-15-2','DEMO','15','01','2',2000.00,1,1),
(135,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-16-1','DEMO','16','01','1',2000.00,1,1),
(136,2,NULL,'KNL-02-D-DEMO-20261206191721-bfb2-16-2','DEMO','16','01','2',2000.00,1,1),
(137,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-1-1','DEMO','1','01','1',2000.00,1,1),
(138,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-1-2','DEMO','1','01','2',2000.00,1,1),
(139,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-2-1','DEMO','2','01','1',2000.00,1,1),
(140,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-2-2','DEMO','2','01','2',2000.00,1,1),
(141,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-3-1','DEMO','3','01','1',2000.00,1,1),
(142,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-3-2','DEMO','3','01','2',2000.00,1,1),
(143,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-4-1','DEMO','4','01','1',2000.00,1,1),
(144,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-4-2','DEMO','4','01','2',2000.00,1,1),
(145,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-6-1','DEMO','6','01','1',2000.00,1,1),
(146,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-6-2','DEMO','6','01','2',2000.00,1,1),
(147,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-7-1','DEMO','7','01','1',2000.00,1,1),
(148,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-7-2','DEMO','7','01','2',2000.00,1,1),
(149,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-8-1','DEMO','8','01','1',2000.00,1,1),
(150,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-8-2','DEMO','8','01','2',2000.00,1,1),
(151,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-9-1','DEMO','9','01','1',2000.00,1,1),
(152,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-9-2','DEMO','9','01','2',2000.00,1,1),
(153,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-10-1','DEMO','10','01','1',2000.00,1,1),
(154,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-10-2','DEMO','10','01','2',2000.00,1,1),
(155,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-11-1','DEMO','11','01','1',2000.00,1,1),
(156,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-11-2','DEMO','11','01','2',2000.00,1,1),
(157,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-13-1','DEMO','13','01','1',2000.00,1,1),
(158,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-13-2','DEMO','13','01','2',2000.00,1,1),
(159,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-14-1','DEMO','14','01','1',2000.00,1,1),
(160,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-14-2','DEMO','14','01','2',2000.00,1,1),
(161,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-15-1','DEMO','15','01','1',2000.00,1,1),
(162,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-15-2','DEMO','15','01','2',2000.00,1,1),
(163,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-16-1','DEMO','16','01','1',2000.00,1,1),
(164,3,NULL,'KNL-03-D-DEMO-20261206191721-bfb2-16-2','DEMO','16','01','2',2000.00,1,1),
(165,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-1-1','DEMO','1','01','1',2000.00,1,1),
(166,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-1-2','DEMO','1','01','2',2000.00,1,1),
(167,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-2-1','DEMO','2','01','1',2000.00,1,1),
(168,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-2-2','DEMO','2','01','2',2000.00,1,1),
(169,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-3-1','DEMO','3','01','1',2000.00,1,1),
(170,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-3-2','DEMO','3','01','2',2000.00,1,1),
(171,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-4-1','DEMO','4','01','1',2000.00,1,1),
(172,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-4-2','DEMO','4','01','2',2000.00,1,1),
(173,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-6-1','DEMO','6','01','1',2000.00,1,1),
(174,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-6-2','DEMO','6','01','2',2000.00,1,1),
(175,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-7-1','DEMO','7','01','1',2000.00,1,1),
(176,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-7-2','DEMO','7','01','2',2000.00,1,1),
(177,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-8-1','DEMO','8','01','1',2000.00,1,1),
(178,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-8-2','DEMO','8','01','2',2000.00,1,1),
(179,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-9-1','DEMO','9','01','1',2000.00,1,1),
(180,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-9-2','DEMO','9','01','2',2000.00,1,1),
(181,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-10-1','DEMO','10','01','1',2000.00,1,1),
(182,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-10-2','DEMO','10','01','2',2000.00,1,1),
(183,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-11-1','DEMO','11','01','1',2000.00,1,1),
(184,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-11-2','DEMO','11','01','2',2000.00,1,1),
(185,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-13-1','DEMO','13','01','1',2000.00,1,1),
(186,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-13-2','DEMO','13','01','2',2000.00,1,1),
(187,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-14-1','DEMO','14','01','1',2000.00,1,1),
(188,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-14-2','DEMO','14','01','2',2000.00,1,1),
(189,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-15-1','DEMO','15','01','1',2000.00,1,1),
(190,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-15-2','DEMO','15','01','2',2000.00,1,1),
(191,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-16-1','DEMO','16','01','1',2000.00,1,1),
(192,4,NULL,'KNL-04-D-DEMO-20261206191721-bfb2-16-2','DEMO','16','01','2',2000.00,1,1),
(193,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-1-1','DEMO','1','01','1',2000.00,1,1),
(194,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-1-2','DEMO','1','01','2',2000.00,1,1),
(195,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-2-1','DEMO','2','01','1',2000.00,1,1),
(196,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-2-2','DEMO','2','01','2',2000.00,1,1),
(197,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-3-1','DEMO','3','01','1',2000.00,1,1),
(198,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-3-2','DEMO','3','01','2',2000.00,1,1),
(199,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-4-1','DEMO','4','01','1',2000.00,1,1),
(200,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-4-2','DEMO','4','01','2',2000.00,1,1),
(201,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-6-1','DEMO','6','01','1',2000.00,1,1),
(202,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-6-2','DEMO','6','01','2',2000.00,1,1),
(203,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-7-1','DEMO','7','01','1',2000.00,1,1),
(204,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-7-2','DEMO','7','01','2',2000.00,1,1),
(205,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-8-1','DEMO','8','01','1',2000.00,1,1),
(206,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-8-2','DEMO','8','01','2',2000.00,1,1),
(207,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-9-1','DEMO','9','01','1',2000.00,1,1),
(208,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-9-2','DEMO','9','01','2',2000.00,1,1),
(209,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-10-1','DEMO','10','01','1',2000.00,1,1),
(210,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-10-2','DEMO','10','01','2',2000.00,1,1),
(211,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-11-1','DEMO','11','01','1',2000.00,1,1),
(212,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-11-2','DEMO','11','01','2',2000.00,1,1),
(213,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-13-1','DEMO','13','01','1',2000.00,1,1),
(214,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-13-2','DEMO','13','01','2',2000.00,1,1),
(215,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-14-1','DEMO','14','01','1',2000.00,1,1),
(216,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-14-2','DEMO','14','01','2',2000.00,1,1),
(217,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-15-1','DEMO','15','01','1',2000.00,1,1),
(218,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-15-2','DEMO','15','01','2',2000.00,1,1),
(219,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-16-1','DEMO','16','01','1',2000.00,1,1),
(220,5,NULL,'KNL-05-D-DEMO-20261206191721-bfb2-16-2','DEMO','16','01','2',2000.00,1,1);
/*!40000 ALTER TABLE `warehouse_locations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `warehouse_zones`
--

DROP TABLE IF EXISTS `warehouse_zones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `warehouse_zones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `warehouse_id` int(11) NOT NULL,
  `zone_code` varchar(50) NOT NULL,
  `zone_name` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `warehouse_id` (`warehouse_id`),
  CONSTRAINT `warehouse_zones_ibfk_1` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `warehouse_zones`
--

LOCK TABLES `warehouse_zones` WRITE;
/*!40000 ALTER TABLE `warehouse_zones` DISABLE KEYS */;
INSERT INTO `warehouse_zones` VALUES
(1,1,'ZONE-A1','Đường tinh luyện và nguyên liệu khô'),
(2,1,'ZONE-A2','Siro nền và nguyên liệu chờ kiểm tra'),
(3,2,'ZONE-A3','Nước cốt và hương liệu'),
(4,3,'ZONE-A4','CO₂ thực phẩm và phụ gia'),
(5,4,'ZONE-B1','Chai PET và nắp chai'),
(6,5,'ZONE-B2','Nhãn chai, màng co & thùng carton'),
(7,6,'ZONE-TP1','Khu lưu trữ thành phẩm 01'),
(8,7,'ZONE-TP2','Khu lưu trữ thành phẩm 02'),
(9,8,'ZONE-TP3','Khu lưu trữ thành phẩm 03'),
(10,9,'ZONE-TP4','Khu lưu trữ thành phẩm 04'),
(11,10,'ZONE-TP5','Khu lưu trữ thành phẩm 05'),
(12,11,'ZONE-ERR','Khu chờ QA/QC thẩm định hàng lỗi & trả về');
/*!40000 ALTER TABLE `warehouse_zones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `warehouses`
--

DROP TABLE IF EXISTS `warehouses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `warehouses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `type` enum('RAW_MATERIAL','FINISHED_GOODS','DEFECTIVE_RETURN') NOT NULL,
  `capacity_m3` decimal(12,2) DEFAULT 1000.00,
  `manager_id` int(11) DEFAULT NULL,
  `location_description` varchar(255) DEFAULT NULL,
  `status` enum('ACTIVE','MAINTENANCE','INACTIVE') DEFAULT 'ACTIVE',
  `is_audit_locked` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `manager_id` (`manager_id`),
  CONSTRAINT `warehouses_ibfk_1` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `warehouses`
--

LOCK TABLES `warehouses` WRITE;
/*!40000 ALTER TABLE `warehouses` DISABLE KEYS */;
INSERT INTO `warehouses` VALUES
(1,'KNL-01','Kho nguyên liệu 01','RAW_MATERIAL',2500.00,3,'Khu A - kho nguyên liệu 01','ACTIVE',0,'2026-12-04 18:19:30'),
(2,'KNL-02','Kho nguyên liệu 02','RAW_MATERIAL',1800.00,3,'Khu A - kho nguyên liệu 02','ACTIVE',0,'2026-12-04 18:19:30'),
(3,'KNL-03','Kho nguyên liệu 03','RAW_MATERIAL',800.00,3,'Khu vực kho nguyên liệu 03','ACTIVE',0,'2026-12-04 18:19:30'),
(4,'KNL-04','Kho nguyên liệu 04','RAW_MATERIAL',3000.00,3,'Khu B - kho nguyên liệu 04','ACTIVE',0,'2026-12-04 18:19:30'),
(5,'KNL-05','Kho nguyên liệu 05','RAW_MATERIAL',2000.00,3,'Khu B - kho nguyên liệu 05','ACTIVE',0,'2026-12-04 18:19:30'),
(6,'KTP-01','Kho thành phẩm 01','FINISHED_GOODS',3500.00,3,'Khu vực kho thành phẩm 01','ACTIVE',0,'2026-12-04 18:19:30'),
(7,'KTP-02','Kho thành phẩm 02','FINISHED_GOODS',4000.00,3,'Khu vực kho thành phẩm 02','ACTIVE',0,'2026-12-04 18:19:30'),
(8,'KTP-03','Kho thành phẩm 03','FINISHED_GOODS',3000.00,3,'Khu vực kho thành phẩm 03','ACTIVE',0,'2026-12-04 18:19:30'),
(9,'KTP-04','Kho thành phẩm 04','FINISHED_GOODS',900.00,3,'Khu vực kho thành phẩm 04','ACTIVE',0,'2026-12-04 18:19:30'),
(10,'KTP-05','Kho thành phẩm 05','FINISHED_GOODS',2800.00,3,'Khu vực kho thành phẩm 05','ACTIVE',0,'2026-12-04 18:19:30'),
(11,'KHL-01','Kho cách ly hàng lỗi & hàng trả về','DEFECTIVE_RETURN',1500.00,3,'Khu cách ly chờ QA/QC xử lý','ACTIVE',0,'2026-12-04 18:19:30');
/*!40000 ALTER TABLE `warehouses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `workshops`
--

DROP TABLE IF EXISTS `workshops`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `workshops` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `workshop_code` varchar(20) NOT NULL,
  `workshop_name` varchar(100) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  PRIMARY KEY (`id`),
  UNIQUE KEY `workshop_code` (`workshop_code`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `workshops`
--

LOCK TABLES `workshops` WRITE;
/*!40000 ALTER TABLE `workshops` DISABLE KEYS */;
INSERT INTO `workshops` VALUES
(1,'PX01','Phân xưởng 1','Khu sản xuất trung tâm - Tầng 1','0283888101','ACTIVE'),
(2,'PX02','Phân xưởng 2','Khu dây chuyền PET - Line A','0283888102','ACTIVE'),
(3,'PX03','Phân xưởng 3','Khu dây chuyền Lon - Line B','0283888103','ACTIVE'),
(4,'PX04','Phân xưởng 4','Khu đóng gói tự động','0283888104','ACTIVE'),
(5,'PX05','Phân xưởng 5','Khu xử lý kỹ thuật xưởng','0283888105','ACTIVE');
/*!40000 ALTER TABLE `workshops` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'quanlykhohang_db'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-07  6:11:32
