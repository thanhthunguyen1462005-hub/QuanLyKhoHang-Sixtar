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
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_batches`
--

LOCK TABLES `audit_batches` WRITE;
/*!40000 ALTER TABLE `audit_batches` DISABLE KEYS */;
INSERT INTO `audit_batches` VALUES
(1,'DOT-KK-2026-Q4','Đợt kiểm kê định kỳ Quý 4/2026','PERIODIC','2026-11-01','2026-12-15','2026-12-20','COMPLETED',2,'Kiểm kê định kỳ các kho nguyên liệu và thành phẩm','2026-12-05 02:54:15'),
(2,'DOT-KK-2027-Q2','Đợt kiểm kê quý 1 năm 2027','PERIODIC','2027-03-12','2027-03-17','2027-03-18','PLANNED',2,NULL,'2026-12-05 08:11:33'),
(3,'DOT-KK-2026-DX1','Đột xuất kiểm kê','ADHOC','2026-12-05','2026-12-06','2026-12-07','COMPLETED',2,NULL,'2026-12-05 09:26:29'),
(4,'DOT-KK-2026-DX2','Đột xuất kiểm kê lần 2','ADHOC','2026-12-05','2026-12-06','2026-12-07','COMPLETED',2,NULL,'2026-12-05 09:42:30'),
(5,'DOT-KK-2026-Q3','Đợt kiểm kê quý 4 năm 2026','PERIODIC','2026-12-05','2026-12-18','2026-12-19','IN_PROGRESS',2,NULL,'2026-12-05 11:58:03');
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
) ENGINE=InnoDB AUTO_INCREMENT=295 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES
(1,1,'INITIALIZE','SYSTEM','0',NULL,NULL,'Hệ thống Quản lý Kho Thông minh (Coca-Cola WMS) được khởi tạo đầy đủ.','2026-12-05 02:54:16'),
(2,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-05 02:54:23'),
(3,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-05 02:54:46'),
(4,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-05 02:54:56'),
(5,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-05 03:22:54'),
(6,1,'LOGIN','AUTHENTICATION','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-05 03:23:04'),
(7,1,'LOGOUT','AUTHENTICATION','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-05 03:25:07'),
(8,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-05 03:25:13'),
(9,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-05 03:25:32'),
(10,7,'LOGIN','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-05 03:25:37'),
(11,7,'LOGOUT','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-05 03:26:04'),
(12,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-05 03:26:09'),
(13,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-05 04:24:34'),
(14,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-05 04:24:42'),
(15,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-05 04:56:21'),
(16,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-05 04:56:28'),
(17,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-05 06:27:56'),
(18,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-05 06:28:01'),
(19,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-05 06:28:04'),
(20,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-05 06:28:09'),
(21,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-05 06:29:59'),
(22,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-05 06:30:05'),
(23,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-05 06:30:15'),
(24,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-05 06:30:21'),
(25,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 06:36:48'),
(26,4,'CREATE_AND_RECEIVE','STOCK_RECEIPT','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"reference\":\"PO-CHO-NHAP-20261201-01\",\"request\":\"YCN-CHO-NHAP-001\",\"differences\":[{\"lot\":\"LOT-CHO-NHAP-001\",\"allowed\":800,\"actual\":500,\"difference\":-300,\"unit\":\"Kg\"}]}','2026-12-05 06:38:56'),
(27,4,'CREATE_AND_RECEIVE','STOCK_RECEIPT','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"reference\":\"PO-CHO-NHAP-20261201-01\",\"request\":\"YCN-CHO-NHAP-001\",\"differences\":[{\"lot\":\"LOT-CHO-NHAP-001\",\"allowed\":300,\"actual\":300,\"difference\":0,\"unit\":\"Kg\"}]}','2026-12-05 06:41:50'),
(28,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 06:42:42'),
(29,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 06:42:48'),
(30,6,'CREATE','PURCHASE_ORDER','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-B3A301\",\"lines\":2}','2026-12-05 06:43:58'),
(31,6,'LOGOUT','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 06:44:07'),
(32,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 06:44:12'),
(33,3,'START_QC','PURCHASE_ORDER','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-B3A301\",\"qc_requests\":[\"YCK-NL-20261205-64FEF0\",\"YCK-NL-20261205-77B73E\"]}','2026-12-05 06:46:02'),
(34,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 06:46:08'),
(35,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 06:46:15'),
(36,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 06:47:18'),
(37,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 06:47:25'),
(38,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 06:48:56'),
(39,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 06:49:01'),
(40,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 06:49:26'),
(41,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 06:49:33'),
(42,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 06:50:16'),
(43,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 06:50:21'),
(44,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 06:50:33'),
(45,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 06:50:39'),
(46,3,'REJECT','PURCHASE_ORDER','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"reason\":\"chưa đủ\"}','2026-12-05 06:51:41'),
(47,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 06:51:45'),
(48,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 06:51:50'),
(49,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 06:52:04'),
(50,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 06:54:16'),
(51,6,'CREATE','PURCHASE_ORDER','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-3237CA\",\"lines\":1}','2026-12-05 06:54:52'),
(52,6,'LOGOUT','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 06:54:58'),
(53,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 06:55:06'),
(54,3,'START_QC','PURCHASE_ORDER','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-3237CA\",\"qc_requests\":[\"YCK-NL-20261205-47EA6E\"]}','2026-12-05 06:55:45'),
(55,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 06:55:49'),
(56,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 06:55:55'),
(57,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 06:56:21'),
(58,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 06:56:26'),
(59,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 06:56:43'),
(60,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 06:56:48'),
(61,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 06:57:05'),
(62,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 06:57:10'),
(63,3,'APPROVE_FOR_RECEIPT','PURCHASE_ORDER','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"qc_codes\":[\"QC-20261205-1CF15EE8\"],\"warehouse\":\"KNL-01\"}','2026-12-05 06:57:26'),
(64,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 06:57:34'),
(65,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 06:57:40'),
(66,4,'CREATE_AND_RECEIVE','STOCK_RECEIPT','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"reference\":\"PO-20261205-3237CA\",\"request\":\"YCN-NL-20261205-2A51B1\",\"differences\":[{\"lot\":\"DH12345\",\"allowed\":10000,\"actual\":5000,\"difference\":-5000,\"unit\":\"Cái\"}]}','2026-12-05 06:58:37'),
(67,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 07:00:57'),
(68,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 07:01:08'),
(69,6,'CREATE','PURCHASE_ORDER','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-57031D\",\"lines\":2}','2026-12-05 07:02:01'),
(70,6,'LOGOUT','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 07:02:06'),
(71,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 07:02:12'),
(72,3,'START_QC','PURCHASE_ORDER','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-57031D\",\"qc_requests\":[\"YCK-NL-20261205-AD8026\",\"YCK-NL-20261205-997C8F\"]}','2026-12-05 07:03:02'),
(73,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 07:03:05'),
(74,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 07:03:10'),
(75,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 07:03:51'),
(76,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 07:03:54'),
(77,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 07:04:21'),
(78,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 07:04:25'),
(79,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 07:04:37'),
(80,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 07:04:42'),
(81,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 07:06:11'),
(82,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 07:06:17'),
(83,6,'CREATE','PURCHASE_ORDER','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-4FE8E9\",\"lines\":2}','2026-12-05 07:06:58'),
(84,6,'LOGOUT','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 07:07:04'),
(85,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 07:07:10'),
(86,3,'START_QC','PURCHASE_ORDER','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-4FE8E9\",\"qc_requests\":[\"YCK-NL-20261205-B4AF10\",\"YCK-NL-20261205-6F5EA7\"]}','2026-12-05 07:07:48'),
(87,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 07:07:52'),
(88,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 07:07:57'),
(89,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 07:08:29'),
(90,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 07:08:32'),
(91,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 07:09:20'),
(92,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 07:09:25'),
(93,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 07:10:09'),
(94,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-05 07:14:18'),
(95,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-05 07:14:23'),
(96,3,'APPROVE_FOR_RECEIPT','PURCHASE_ORDER','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"qc_codes\":[\"QC-20261205-01444A3E\",\"QC-20261205-379D3188\"],\"warehouse\":\"KNL-01\"}','2026-12-05 07:23:27'),
(97,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-05 07:25:02'),
(98,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-05 07:26:10'),
(99,3,'VIEW','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"from\":\"2026-12-01\",\"to\":\"2026-12-05\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-05 07:27:15'),
(100,3,'VIEW','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"from\":\"2026-12-01\",\"to\":\"2026-12-05\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-05 07:34:22'),
(101,3,'CREATE','INVENTORY_AUDIT','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"audit_code\":\"KK-20261205-CE6CB7\",\"warehouse_id\":2}','2026-12-05 07:37:12'),
(102,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 07:38:43'),
(103,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 07:38:49'),
(104,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 07:39:31'),
(105,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 07:39:37'),
(106,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 07:39:47'),
(107,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 07:40:01'),
(108,2,'VIEW','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"from\":\"2026-12-01\",\"to\":\"2026-12-05\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-05 07:47:19'),
(109,2,'CREATE','AUDIT_BATCH','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"batch_code\":\"DOT-KK-2027-Q2\",\"audit_type\":\"PERIODIC\"}','2026-12-05 08:11:33'),
(110,2,'APPROVE','INVENTORY_AUDIT','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"audit_code\":\"KK-2026-11-05\",\"inventory_adjustments\":[{\"sku\":\"NVL-SIRO-01\",\"from\":2319,\"to\":2317}]}','2026-12-05 08:22:17'),
(111,4,'UPDATE','INVENTORY_AUDIT','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"COUNT_CAPTURED\"}','2026-12-05 08:29:25'),
(112,3,'VIEW','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"from\":\"2026-12-01\",\"to\":\"2026-12-05\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-05 08:41:31'),
(113,4,'UPDATE','INVENTORY_AUDIT','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"COUNT_CAPTURED\"}','2026-12-05 09:11:07'),
(114,4,'SUBMIT','INVENTORY_AUDIT','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-05 09:11:07'),
(115,3,'VERIFY','INVENTORY_AUDIT','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-12-05 09:11:18'),
(116,2,'APPROVE','INVENTORY_AUDIT','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261205-CE6CB7\",\"inventory_adjustments\":[{\"sku\":\"NVL-FLAVOR-02\",\"from\":120,\"to\":100}]}','2026-12-05 09:11:43'),
(117,3,'CREATE','INVENTORY_AUDIT','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"audit_code\":\"KK-20261205-8E86C7\",\"warehouse_id\":3}','2026-12-05 09:13:15'),
(118,4,'UPDATE','INVENTORY_AUDIT','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"COUNT_CAPTURED\"}','2026-12-05 09:14:47'),
(119,4,'SUBMIT','INVENTORY_AUDIT','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-05 09:14:47'),
(120,3,'VERIFY','INVENTORY_AUDIT','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-12-05 09:14:58'),
(121,2,'APPROVE','INVENTORY_AUDIT','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261205-8E86C7\",\"inventory_adjustments\":[]}','2026-12-05 09:15:10'),
(122,2,'COMPLETE','AUDIT_BATCH','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"batch_code\":\"DOT-KK-2026-Q4\"}','2026-12-05 09:18:31'),
(123,3,'CREATE','AUDIT_REPORT','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"report_code\":\"BCKK-20261205-088A34\",\"batch_id\":1,\"total_warehouses\":3,\"total_audits\":3}','2026-12-05 09:19:33'),
(124,2,'CREATE','AUDIT_BATCH','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"batch_code\":\"DOT-KK-2026-DX1\",\"audit_type\":\"ADHOC\"}','2026-12-05 09:26:29'),
(125,NULL,'AUTO_START','AUDIT_BATCH','3',NULL,NULL,'{\"batch_code\":\"DOT-KK-2026-DX1\",\"trigger\":\"scheduled_start\"}','2026-12-05 09:26:29'),
(126,3,'CREATE','INVENTORY_AUDIT','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"audit_code\":\"KK-20261205-40B611\",\"warehouse_id\":4}','2026-12-05 09:27:23'),
(127,4,'CREATE','INVENTORY_AUDIT_ITEM','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"item_condition\":\"UNIDENTIFIED\",\"product_id\":4}','2026-12-05 09:29:30'),
(128,4,'UPDATE','INVENTORY_AUDIT','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"COUNT_CAPTURED\"}','2026-12-05 09:30:02'),
(129,4,'SUBMIT','INVENTORY_AUDIT','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-05 09:30:02'),
(130,3,'VERIFY','INVENTORY_AUDIT','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-12-05 09:30:19'),
(131,2,'APPROVE','INVENTORY_AUDIT','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261205-40B611\",\"inventory_adjustments\":[{\"sku\":\"BB-CAP-02\",\"from\":5000,\"to\":4000},{\"sku\":\"BB-PET-01\",\"unidentified_quantity\":1000,\"stock_adjusted\":false}]}','2026-12-05 09:30:53'),
(132,2,'COMPLETE','AUDIT_BATCH','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"batch_code\":\"DOT-KK-2026-DX1\"}','2026-12-05 09:31:38'),
(133,2,'CREATE','AUDIT_BATCH','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"batch_code\":\"DOT-KK-2026-DX2\",\"audit_type\":\"ADHOC\"}','2026-12-05 09:42:30'),
(134,NULL,'AUTO_START','AUDIT_BATCH','4',NULL,NULL,'{\"batch_code\":\"DOT-KK-2026-DX2\",\"trigger\":\"scheduled_start\"}','2026-12-05 09:42:30'),
(135,3,'CREATE','INVENTORY_AUDIT','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"audit_code\":\"KK-20261205-0558FB\",\"warehouse_id\":5}','2026-12-05 09:43:24'),
(136,3,'CREATE','INVENTORY_AUDIT','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"audit_code\":\"KK-20261205-DF8F88\",\"warehouse_id\":4}','2026-12-05 09:48:36'),
(137,3,'CREATE','AUDIT_REPORT','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"report_code\":\"BCKK-20261205-38BD0A\",\"batch_id\":3,\"total_warehouses\":1,\"total_audits\":1}','2026-12-05 09:50:58'),
(138,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 10:06:42'),
(139,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 10:06:50'),
(140,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 10:14:07'),
(141,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 10:14:11'),
(142,4,'UPDATE','INVENTORY_AUDIT','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"COUNT_CAPTURED\"}','2026-12-05 10:14:32'),
(143,4,'SUBMIT','INVENTORY_AUDIT','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-05 10:14:32'),
(144,4,'UPDATE','INVENTORY_AUDIT','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"COUNT_CAPTURED\"}','2026-12-05 10:14:49'),
(145,4,'SUBMIT','INVENTORY_AUDIT','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-05 10:14:49'),
(146,3,'VERIFY','INVENTORY_AUDIT','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-12-05 10:15:01'),
(147,3,'VERIFY','INVENTORY_AUDIT','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-12-05 10:15:06'),
(148,2,'APPROVE','INVENTORY_AUDIT','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261205-DF8F88\",\"inventory_adjustments\":[{\"sku\":\"BB-PET-01\",\"from\":18000,\"to\":500}]}','2026-12-05 10:15:22'),
(149,2,'APPROVE','INVENTORY_AUDIT','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261205-0558FB\",\"inventory_adjustments\":[{\"sku\":\"BB-LABEL-03\",\"from\":5000,\"to\":400},{\"sku\":\"BB-SHRINK-04\",\"from\":2000,\"to\":700}]}','2026-12-05 10:15:26'),
(150,2,'COMPLETE','AUDIT_BATCH','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"batch_code\":\"DOT-KK-2026-DX2\"}','2026-12-05 10:15:41'),
(151,3,'CREATE','AUDIT_REPORT','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"report_code\":\"BCKK-20261205-E1248D\",\"batch_id\":4,\"total_warehouses\":2,\"total_audits\":2}','2026-12-05 10:16:05'),
(152,2,'CREATE','AUDIT_BATCH','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"batch_code\":\"DOT-KK-2026-Q3\",\"audit_type\":\"PERIODIC\"}','2026-12-05 11:58:03'),
(153,NULL,'AUTO_START','AUDIT_BATCH','5',NULL,NULL,'{\"batch_code\":\"DOT-KK-2026-Q3\",\"trigger\":\"scheduled_start\"}','2026-12-05 11:58:03'),
(154,3,'CREATE','INVENTORY_AUDIT','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"audit_code\":\"KK-20261205-3213B9\",\"warehouse_id\":1}','2026-12-05 11:58:37'),
(155,4,'UPDATE','INVENTORY_AUDIT','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"event\":\"COUNT_CAPTURED\"}','2026-12-05 12:10:09'),
(156,4,'SUBMIT','INVENTORY_AUDIT','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',NULL,'2026-12-05 12:10:09'),
(157,3,'CREATE','INVENTORY_AUDIT','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"audit_code\":\"KK-20261205-B9FC32\",\"warehouse_id\":2}','2026-12-05 12:13:04'),
(158,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 13:39:16'),
(159,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 13:39:20'),
(160,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 13:39:20'),
(161,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 17:27:05'),
(162,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 17:27:09'),
(163,3,'APPROVE_FOR_RECEIPT','PURCHASE_ORDER','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"qc_codes\":[\"QC-20261205-08252D3A\"],\"warehouse\":\"KNL-03\"}','2026-12-05 17:27:43'),
(164,6,'CREATE','PURCHASE_ORDER','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261205-FEE7CF\",\"lines\":2}','2026-12-05 17:29:39'),
(165,3,'START_QC','PURCHASE_ORDER','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"code\":\"PO-20261205-FEE7CF\",\"qc_requests\":[\"YCK-NL-20261205-62F05F\",\"YCK-NL-20261205-8B37AB\"]}','2026-12-05 17:30:23'),
(166,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 17:31:17'),
(167,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 17:31:24'),
(168,3,'APPROVE_FOR_RECEIPT','PURCHASE_ORDER','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"qc_codes\":[\"QC-20261205-6394F585\"],\"warehouse\":\"KNL-03\"}','2026-12-05 17:48:50'),
(169,6,'LOGOUT','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 17:49:55'),
(170,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 17:50:01'),
(171,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-05 18:00:29'),
(172,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-05 18:00:35'),
(173,2,'VIEW','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"from\":\"2026-12-01\",\"to\":\"2026-12-05\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-05 18:00:54'),
(174,2,'VIEW','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"from\":\"2026-12-01\",\"to\":\"2026-12-05\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-05 18:01:41'),
(175,2,'VIEW','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"from\":\"2026-11-01\",\"to\":\"2026-12-05\",\"report_type\":\"movements\",\"product_id\":1,\"product_sku\":\"NVL-SIRO-01\",\"product_name\":\"Đường tinh luyện sản xuất siro\"}','2026-12-05 18:02:40'),
(176,2,'VIEW','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"from\":\"2026-11-01\",\"to\":\"2026-12-05\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-05 18:09:29'),
(177,2,'EXPORT_EXCEL','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"from\":\"2026-11-01\",\"to\":\"2026-12-05\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-05 18:10:13'),
(178,2,'EXPORT_PDF','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"from\":\"2026-11-01\",\"to\":\"2026-12-05\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-05 18:12:26'),
(179,2,'EXPORT_PDF','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"from\":\"2026-11-01\",\"to\":\"2026-12-05\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-05 18:12:36'),
(180,2,'VIEW','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"from\":\"2026-09-09\",\"to\":\"2026-10-16\",\"report_type\":\"all\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-05 18:16:12'),
(181,2,'VIEW','EXECUTIVE_REPORT',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"from\":\"2026-09-09\",\"to\":\"2026-10-16\",\"report_type\":\"movements\",\"product_id\":null,\"product_sku\":null,\"product_name\":null}','2026-12-05 18:16:43'),
(182,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 03:51:07'),
(183,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 03:51:16'),
(184,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 03:51:35'),
(185,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 03:51:40'),
(186,3,'VERIFY','INVENTORY_AUDIT','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36',NULL,'2026-12-06 03:51:52'),
(187,2,'APPROVE','INVENTORY_AUDIT','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261205-3213B9\",\"inventory_adjustments\":[{\"sku\":\"NVL-SIRO-01\",\"from\":2317,\"to\":100},{\"sku\":\"NVL-SIRO-01\",\"from\":2795,\"to\":500},{\"sku\":\"NVL-GLUCOSE-02\",\"from\":600,\"to\":900},{\"sku\":\"NVL-SIRO-01\",\"from\":800,\"to\":5000},{\"sku\":\"BB-LABEL-03\",\"from\":5000,\"to\":1000}]}','2026-12-06 03:53:58'),
(188,3,'CREATE','INVENTORY_AUDIT','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261206-5AEC47\",\"warehouse_id\":3}','2026-12-06 03:56:53'),
(189,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 03:57:11'),
(190,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 03:57:17'),
(191,4,'UPDATE','INVENTORY_AUDIT','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"event\":\"COUNT_CAPTURED\"}','2026-12-06 03:57:52'),
(192,4,'SUBMIT','INVENTORY_AUDIT','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36',NULL,'2026-12-06 03:57:52'),
(193,3,'VERIFY','INVENTORY_AUDIT','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-12-06 03:58:09'),
(194,2,'REJECT','INVENTORY_AUDIT','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261206-5AEC47\",\"rejection_reason\":\"không có nguyên nhân\"}','2026-12-06 03:58:34'),
(195,3,'CREATE','INVENTORY_AUDIT','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"audit_code\":\"KK-20261206-786D7E\",\"warehouse_id\":3}','2026-12-06 04:00:19'),
(196,4,'UPDATE','INVENTORY_AUDIT','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"event\":\"COUNT_CAPTURED\"}','2026-12-06 04:00:54'),
(197,4,'SUBMIT','INVENTORY_AUDIT','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36',NULL,'2026-12-06 04:00:54'),
(198,3,'VERIFY','INVENTORY_AUDIT','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-12-06 04:01:04'),
(199,2,'APPROVE','INVENTORY_AUDIT','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261206-786D7E\",\"inventory_adjustments\":[{\"sku\":\"NVL-CO2-01\",\"from\":36,\"to\":1000},{\"sku\":\"NVL-CITRIC-02\",\"from\":302,\"to\":500}]}','2026-12-06 04:05:05'),
(200,4,'UPDATE','INVENTORY_AUDIT','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"event\":\"COUNT_CAPTURED\"}','2026-12-06 04:05:25'),
(201,4,'SUBMIT','INVENTORY_AUDIT','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36',NULL,'2026-12-06 04:05:25'),
(202,3,'VERIFY','INVENTORY_AUDIT','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-12-06 04:05:43'),
(203,2,'APPROVE','INVENTORY_AUDIT','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261205-B9FC32\",\"inventory_adjustments\":[{\"sku\":\"NVL-COCA-01\",\"from\":240,\"to\":5000},{\"sku\":\"NVL-FLAVOR-02\",\"from\":100,\"to\":1000}]}','2026-12-06 04:05:54'),
(204,3,'CREATE','INVENTORY_AUDIT','11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"audit_code\":\"KK-20261206-700416\",\"warehouse_id\":3}','2026-12-06 04:07:39'),
(205,4,'CREATE','INVENTORY_AUDIT_ITEM','11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"item_condition\":\"UNIDENTIFIED\",\"product_id\":3}','2026-12-06 04:08:40'),
(206,4,'UPDATE','INVENTORY_AUDIT','11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"event\":\"COUNT_CAPTURED\"}','2026-12-06 04:08:56'),
(207,4,'SUBMIT','INVENTORY_AUDIT','11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36',NULL,'2026-12-06 04:08:56'),
(208,3,'VERIFY','INVENTORY_AUDIT','11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0',NULL,'2026-12-06 04:09:06'),
(209,2,'APPROVE','INVENTORY_AUDIT','11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"audit_code\":\"KK-20261206-700416\",\"inventory_adjustments\":[{\"sku\":\"NVL-CO2-01\",\"from\":1000,\"to\":5000},{\"sku\":\"NVL-CO2-01\",\"unidentified_quantity\":100,\"stock_adjusted\":false}]}','2026-12-06 04:09:51'),
(210,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 04:12:33'),
(211,1,'LOGIN','AUTHENTICATION','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 04:12:39'),
(212,1,'INSERT','USER_ACCOUNT','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"username\":\"nvtest01\",\"fullname\":\"Nguyễn Văn Test\",\"role_id\":4,\"account_code\":\"TK260010\"}','2026-12-06 04:13:49'),
(213,1,'UPDATE','USER_ACCOUNT','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"username\":\"nvtest01\",\"before\":{\"username\":\"nvtest01\",\"fullname\":\"Nguyễn Văn Test\",\"role_id\":4,\"email\":null,\"phone\":null,\"workshop_id\":null},\"after\":{\"fullname\":\"Nguyễn Văn An\",\"role_id\":4,\"password_reset\":false}}','2026-12-06 04:18:41'),
(214,1,'UPDATE','USER_ACCOUNT','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"username\":\"nvtest01\",\"before\":{\"username\":\"nvtest01\",\"fullname\":\"Nguyễn Văn An\",\"role_id\":4,\"email\":null,\"phone\":null,\"workshop_id\":null},\"after\":{\"fullname\":\"Nguyễn Văn An\",\"role_id\":4,\"password_reset\":true}}','2026-12-06 04:21:44'),
(215,1,'LOCK','USER_ACCOUNT','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"username\":\"nvtest01\",\"is_active\":0}','2026-12-06 04:22:40'),
(216,1,'UNLOCK','USER_ACCOUNT','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"username\":\"nvtest01\",\"is_active\":1}','2026-12-06 04:25:03'),
(217,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 04:25:10'),
(218,10,'LOGIN','AUTHENTICATION','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 04:25:35'),
(219,10,'LOGOUT','AUTHENTICATION','10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 04:31:53'),
(220,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 04:31:57'),
(221,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-06 06:02:53'),
(222,9,'LOGIN','AUTHENTICATION','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-06 06:03:02'),
(223,1,'LOGOUT','AUTHENTICATION','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 08:03:19'),
(224,7,'LOGIN','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 08:03:26'),
(225,7,'LOGOUT','AUTHENTICATION','7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 08:13:32'),
(226,11,'LOGIN','AUTHENTICATION','11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 08:13:39'),
(227,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 08:18:19'),
(228,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 08:18:33'),
(229,3,'APPROVE','MATERIAL_REQUEST','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"code\":\"YCNL-20261206-B644FD9E1305\",\"warehouse_id\":1}','2026-12-06 08:18:59'),
(230,3,'CREATE','STOCK_ISSUE','1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"reference\":\"YCNL-20261206-B644FD9E1305\",\"warehouse\":\"KNL-02\"}','2026-12-06 08:49:31'),
(231,9,'LOGOUT','AUTHENTICATION','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-06 08:50:49'),
(232,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-06 08:50:54'),
(233,4,'CREATE','STOCK_ISSUE','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"reference\":\"YCNL-20261206-B644FD9E1305\",\"warehouse\":\"KNL-01\"}','2026-12-06 08:51:10'),
(234,3,'APPROVE_AND_ISSUE','STOCK_ISSUE','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"reference\":\"YCNL-20261206-B644FD9E1305\"}','2026-12-06 08:51:48'),
(235,11,'LOGOUT','AUTHENTICATION','11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 10:28:47'),
(236,13,'LOGIN','AUTHENTICATION','13','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 10:28:52'),
(237,13,'LOGOUT','AUTHENTICATION','13','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 10:51:44'),
(238,11,'LOGIN','AUTHENTICATION','11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 10:51:49'),
(239,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng xuất thành công.','2026-12-06 10:52:06'),
(240,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','Đăng nhập thành công.','2026-12-06 10:52:11'),
(241,11,'LOGOUT','AUTHENTICATION','11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 10:53:58'),
(242,8,'LOGIN','AUTHENTICATION','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 10:54:03'),
(243,8,'LOGOUT','AUTHENTICATION','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 10:55:41'),
(244,11,'LOGIN','AUTHENTICATION','11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 10:55:45'),
(245,3,'APPROVE','MATERIAL_REQUEST','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"code\":\"YCNL-20261206-6F0DB79E4574\",\"warehouse_id\":2}','2026-12-06 10:56:54'),
(246,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 10:57:12'),
(247,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 10:57:17'),
(248,4,'CREATE','STOCK_ISSUE','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','{\"reference\":\"YCNL-20261206-6F0DB79E4574\",\"warehouse\":\"KNL-02\"}','2026-12-06 10:58:01'),
(249,3,'FULFILL','MATERIAL_REQUEST','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"code\":\"YCNL-20261206-6F0DB79E4574\"}','2026-12-06 10:58:29'),
(250,3,'APPROVE_AND_ISSUE','STOCK_ISSUE','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"reference\":\"YCNL-20261206-6F0DB79E4574\"}','2026-12-06 10:58:29'),
(251,11,'LOGOUT','AUTHENTICATION','11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 11:00:48'),
(252,8,'LOGIN','AUTHENTICATION','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 11:00:55'),
(253,8,'LOGOUT','AUTHENTICATION','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 11:01:40'),
(254,11,'LOGIN','AUTHENTICATION','11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 11:01:51'),
(255,11,'LOGOUT','AUTHENTICATION','11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 11:10:24'),
(256,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 11:10:31'),
(257,3,'CREATE','INVENTORY_AUDIT','12','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','{\"audit_code\":\"KK-20261206-0B2FF2\",\"warehouse_id\":2}','2026-12-06 11:10:56'),
(258,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 13:07:33'),
(259,4,'LOGIN','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 13:07:42'),
(260,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 13:11:12'),
(261,23,'LOGIN','AUTHENTICATION','23','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 13:11:27'),
(262,23,'LOGOUT','AUTHENTICATION','23','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 13:11:47'),
(263,18,'LOGIN','AUTHENTICATION','18','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 13:12:09'),
(264,18,'LOGOUT','AUTHENTICATION','18','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 13:22:43'),
(265,23,'LOGIN','AUTHENTICATION','23','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 13:24:41'),
(266,23,'LOGOUT','AUTHENTICATION','23','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 13:25:09'),
(267,23,'LOGIN','AUTHENTICATION','23','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 13:25:49'),
(268,23,'LOGOUT','AUTHENTICATION','23','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 13:53:16'),
(269,2,'LOGIN','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 13:53:19'),
(270,2,'LOGOUT','AUTHENTICATION','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 13:53:31'),
(271,18,'LOGIN','AUTHENTICATION','18','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 13:53:57'),
(272,18,'LOGOUT','AUTHENTICATION','18','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 14:10:56'),
(273,23,'LOGIN','AUTHENTICATION','23','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 14:11:03'),
(274,23,'LOGOUT','AUTHENTICATION','23','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 14:16:41'),
(275,28,'LOGIN','AUTHENTICATION','28','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 14:16:48'),
(276,28,'LOGOUT','AUTHENTICATION','28','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 14:30:47'),
(277,9,'LOGIN','AUTHENTICATION','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 14:30:54'),
(278,9,'CREATE','SALES_ORDER','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"SO-20261206-A94A28\",\"lines\":2}','2026-12-06 14:31:39'),
(279,9,'LOGOUT','AUTHENTICATION','9','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 14:31:47'),
(280,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 14:31:57'),
(281,3,'APPROVE','SALES_ORDER','2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"warehouse\":\"KTP-01\",\"reserved_quantity\":562,\"production_shortages\":[\"TP-COCA-500: 4.438,000\",\"TP-COCA-330: 1.000,000\"]}','2026-12-06 14:32:11'),
(282,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 14:32:22'),
(283,6,'LOGIN','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 14:32:28'),
(284,6,'CREATE','PURCHASE_ORDER','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261206-2A9292\",\"lines\":2}','2026-12-06 14:32:59'),
(285,6,'LOGOUT','AUTHENTICATION','6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 14:33:04'),
(286,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 14:33:13'),
(287,3,'START_QC','PURCHASE_ORDER','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"code\":\"PO-20261206-2A9292\",\"qc_requests\":[\"YCK-NL-20261206-D337EB\",\"YCK-NL-20261206-4BEF7D\"]}','2026-12-06 14:33:58'),
(288,3,'LOGOUT','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 14:34:06'),
(289,5,'LOGIN','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 14:34:14'),
(290,5,'LOGOUT','AUTHENTICATION','5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 14:34:46'),
(291,3,'LOGIN','AUTHENTICATION','3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 14:34:51'),
(292,3,'APPROVE_FOR_RECEIPT','PURCHASE_ORDER','8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','{\"qc_codes\":[\"QC-20261206-A06E6332\",\"QC-20261206-9380EF38\"],\"warehouse\":\"KNL-01\"}','2026-12-06 14:35:42'),
(293,4,'LOGOUT','AUTHENTICATION','4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng xuất thành công.','2026-12-06 14:58:53'),
(294,28,'LOGIN','AUTHENTICATION','28','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','Đăng nhập thành công.','2026-12-06 14:58:59');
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
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_reports`
--

LOCK TABLES `audit_reports` WRITE;
/*!40000 ALTER TABLE `audit_reports` DISABLE KEYS */;
INSERT INTO `audit_reports` VALUES
(1,'BCKK-20261205-088A34',1,3,3,0.00,0.00,'{\"batch\":{\"id\":1,\"batch_code\":\"DOT-KK-2026-Q4\",\"title\":\"Đợt kiểm kê định kỳ Quý 4/2026\",\"audit_type\":\"PERIODIC\",\"start_date\":\"2026-11-01\",\"end_date\":\"2026-12-15\",\"status\":\"COMPLETED\"},\"summary\":{\"total_warehouses\":3,\"total_audits\":3,\"warehouses_with_difference\":2,\"warehouses_without_difference\":1},\"warehouses\":[{\"warehouse_id\":1,\"warehouse_code\":\"KNL-01\",\"warehouse_name\":\"Kho Đường tinh luyện & siro nền\",\"audit_codes\":[\"KK-2026-11-05\"],\"total_lines\":1,\"surplus_lines\":0,\"shortage_lines\":1,\"matched_lines\":0,\"has_difference\":true},{\"warehouse_id\":2,\"warehouse_code\":\"KNL-02\",\"warehouse_name\":\"Kho Nước cốt & hương liệu đồ uống\",\"audit_codes\":[\"KK-20261205-CE6CB7\"],\"total_lines\":2,\"surplus_lines\":0,\"shortage_lines\":1,\"matched_lines\":1,\"has_difference\":true},{\"warehouse_id\":3,\"warehouse_code\":\"KNL-03\",\"warehouse_name\":\"Kho CO₂ thực phẩm & phụ gia\",\"audit_codes\":[\"KK-20261205-8E86C7\"],\"total_lines\":2,\"surplus_lines\":0,\"shortage_lines\":0,\"matched_lines\":2,\"has_difference\":false}],\"details\":[{\"audit_code\":\"KK-2026-11-05\",\"warehouse_code\":\"KNL-01\",\"warehouse_name\":\"Kho Đường tinh luyện & siro nền\",\"lot_number\":\"LOT-SIRO-2026-110\",\"sku\":\"NVL-SIRO-01\",\"product_name\":\"Đường tinh luyện sản xuất siro\",\"product_type\":\"RAW_MATERIAL\",\"unit\":\"Kg\",\"system_quantity\":2319,\"actual_quantity\":2317,\"difference\":-2,\"discrepancy_reason\":\"Hao hụt cân đối chiếu đường khi cấp pha chế.\"},{\"audit_code\":\"KK-20261205-CE6CB7\",\"warehouse_code\":\"KNL-02\",\"warehouse_name\":\"Kho Nước cốt & hương liệu đồ uống\",\"lot_number\":\"LOT-CONC-2026-044\",\"sku\":\"NVL-COCA-01\",\"product_name\":\"Nước cốt cô đặc hương Coca-Cola\",\"product_type\":\"RAW_MATERIAL\",\"unit\":\"Kg\",\"system_quantity\":240,\"actual_quantity\":240,\"difference\":0,\"discrepancy_reason\":\"\"},{\"audit_code\":\"KK-20261205-CE6CB7\",\"warehouse_code\":\"KNL-02\",\"warehouse_name\":\"Kho Nước cốt & hương liệu đồ uống\",\"lot_number\":\"LOT-DEMO-FLAVOR-004\",\"sku\":\"NVL-FLAVOR-02\",\"product_name\":\"Hương liệu thực phẩm dùng cho nước giải khát\",\"product_type\":\"RAW_MATERIAL\",\"unit\":\"Kg\",\"system_quantity\":120,\"actual_quantity\":100,\"difference\":-20,\"discrepancy_reason\":\"\"},{\"audit_code\":\"KK-20261205-8E86C7\",\"warehouse_code\":\"KNL-03\",\"warehouse_name\":\"Kho CO₂ thực phẩm & phụ gia\",\"lot_number\":\"LOT-DEMO-CITRIC-006\",\"sku\":\"NVL-CITRIC-02\",\"product_name\":\"Axit citric thực phẩm điều chỉnh độ chua\",\"product_type\":\"RAW_MATERIAL\",\"unit\":\"Kg\",\"system_quantity\":302,\"actual_quantity\":302,\"difference\":0,\"discrepancy_reason\":\"\"},{\"audit_code\":\"KK-20261205-8E86C7\",\"warehouse_code\":\"KNL-03\",\"warehouse_name\":\"Kho CO₂ thực phẩm & phụ gia\",\"lot_number\":\"LOT-CO2-2026-044\",\"sku\":\"NVL-CO2-01\",\"product_name\":\"Khí CO₂ tinh khiết cấp thực phẩm\",\"product_type\":\"RAW_MATERIAL\",\"unit\":\"Bình\",\"system_quantity\":36,\"actual_quantity\":36,\"difference\":0,\"discrepancy_reason\":\"\"}]}',3,'2026-12-05 09:19:33'),
(2,'BCKK-20261205-38BD0A',3,1,1,0.00,0.00,'{\"batch\":{\"id\":3,\"batch_code\":\"DOT-KK-2026-DX1\",\"title\":\"Đột xuất kiểm kê\",\"audit_type\":\"ADHOC\",\"start_date\":\"2026-12-05\",\"end_date\":\"2026-12-06\",\"status\":\"COMPLETED\"},\"summary\":{\"total_warehouses\":1,\"total_audits\":1,\"warehouses_with_difference\":1,\"warehouses_without_difference\":0},\"warehouses\":[{\"warehouse_id\":4,\"warehouse_code\":\"KNL-04\",\"warehouse_name\":\"Kho Chai PET, nắp chai & lon nhôm\",\"audit_codes\":[\"KK-20261205-40B611\"],\"total_lines\":3,\"surplus_lines\":1,\"shortage_lines\":1,\"matched_lines\":1,\"has_difference\":true}],\"details\":[{\"audit_code\":\"KK-20261205-40B611\",\"warehouse_code\":\"KNL-04\",\"warehouse_name\":\"Kho Chai PET, nắp chai & lon nhôm\",\"lot_number\":\"LOT-DEMO-CAP-008\",\"sku\":\"BB-CAP-02\",\"product_name\":\"Nắp chai nhựa thực phẩm\",\"product_type\":\"RAW_MATERIAL\",\"unit\":\"Cái\",\"system_quantity\":5000,\"actual_quantity\":4000,\"difference\":-1000,\"discrepancy_reason\":\"\"},{\"audit_code\":\"KK-20261205-40B611\",\"warehouse_code\":\"KNL-04\",\"warehouse_name\":\"Kho Chai PET, nắp chai & lon nhôm\",\"lot_number\":\"Chưa xác định lô\",\"sku\":\"BB-PET-01\",\"product_name\":\"Phôi chai PET dùng cho nước giải khát\",\"product_type\":\"RAW_MATERIAL\",\"unit\":\"Cái\",\"system_quantity\":0,\"actual_quantity\":1000,\"difference\":1000,\"discrepancy_reason\":\"bị hư hỏng\"},{\"audit_code\":\"KK-20261205-40B611\",\"warehouse_code\":\"KNL-04\",\"warehouse_name\":\"Kho Chai PET, nắp chai & lon nhôm\",\"lot_number\":\"LOT-PET-2026-090\",\"sku\":\"BB-PET-01\",\"product_name\":\"Phôi chai PET dùng cho nước giải khát\",\"product_type\":\"RAW_MATERIAL\",\"unit\":\"Cái\",\"system_quantity\":18000,\"actual_quantity\":18000,\"difference\":0,\"discrepancy_reason\":\"\"}]}',3,'2026-12-05 09:50:58'),
(3,'BCKK-20261205-E1248D',4,2,2,0.00,0.00,'{\"batch\":{\"id\":4,\"batch_code\":\"DOT-KK-2026-DX2\",\"title\":\"Đột xuất kiểm kê lần 2\",\"audit_type\":\"ADHOC\",\"start_date\":\"2026-12-05\",\"end_date\":\"2026-12-06\",\"status\":\"COMPLETED\"},\"summary\":{\"total_warehouses\":2,\"total_audits\":2,\"warehouses_with_difference\":2,\"warehouses_without_difference\":0},\"warehouses\":[{\"warehouse_id\":4,\"warehouse_code\":\"KNL-04\",\"warehouse_name\":\"Kho Chai PET, nắp chai & lon nhôm\",\"audit_codes\":[\"KK-20261205-DF8F88\"],\"total_lines\":2,\"surplus_lines\":0,\"shortage_lines\":1,\"matched_lines\":1,\"has_difference\":true},{\"warehouse_id\":5,\"warehouse_code\":\"KNL-05\",\"warehouse_name\":\"Kho Nhãn chai, màng co & thùng carton\",\"audit_codes\":[\"KK-20261205-0558FB\"],\"total_lines\":2,\"surplus_lines\":0,\"shortage_lines\":2,\"matched_lines\":0,\"has_difference\":true}],\"details\":[{\"audit_code\":\"KK-20261205-DF8F88\",\"warehouse_code\":\"KNL-04\",\"warehouse_name\":\"Kho Chai PET, nắp chai & lon nhôm\",\"lot_number\":\"LOT-DEMO-CAP-008\",\"sku\":\"BB-CAP-02\",\"product_name\":\"Nắp chai nhựa thực phẩm\",\"product_type\":\"RAW_MATERIAL\",\"unit\":\"Cái\",\"system_quantity\":4000,\"actual_quantity\":4000,\"difference\":0,\"discrepancy_reason\":\"\"},{\"audit_code\":\"KK-20261205-DF8F88\",\"warehouse_code\":\"KNL-04\",\"warehouse_name\":\"Kho Chai PET, nắp chai & lon nhôm\",\"lot_number\":\"LOT-PET-2026-090\",\"sku\":\"BB-PET-01\",\"product_name\":\"Phôi chai PET dùng cho nước giải khát\",\"product_type\":\"RAW_MATERIAL\",\"unit\":\"Cái\",\"system_quantity\":18000,\"actual_quantity\":500,\"difference\":-17500,\"discrepancy_reason\":\"\"},{\"audit_code\":\"KK-20261205-0558FB\",\"warehouse_code\":\"KNL-05\",\"warehouse_name\":\"Kho Nhãn chai, màng co & thùng carton\",\"lot_number\":\"LOT-DEMO-LABEL-009\",\"sku\":\"BB-LABEL-03\",\"product_name\":\"Nhãn chai Coca-Cola\",\"product_type\":\"RAW_MATERIAL\",\"unit\":\"Cái\",\"system_quantity\":5000,\"actual_quantity\":400,\"difference\":-4600,\"discrepancy_reason\":\"\"},{\"audit_code\":\"KK-20261205-0558FB\",\"warehouse_code\":\"KNL-05\",\"warehouse_name\":\"Kho Nhãn chai, màng co & thùng carton\",\"lot_number\":\"LOT-DEMO-SHRINK-010\",\"sku\":\"BB-SHRINK-04\",\"product_name\":\"Màng co đóng gói lốc nước giải khát\",\"product_type\":\"RAW_MATERIAL\",\"unit\":\"Cái\",\"system_quantity\":2000,\"actual_quantity\":700,\"difference\":-1300,\"discrepancy_reason\":\"\"}]}',3,'2026-12-05 10:16:05');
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
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
(5,'Nước ngọt thành phẩm','CAT-SOFT-DRINK','FINISHED_GOODS');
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
(1,'KH-DISTRIBUTOR-01','Nhà phân phối nước giải khát miền Nam','02837771001','distribution@example.com','TP. Hồ Chí Minh','2026-12-05 02:54:14'),
(2,'KH-RETAIL-01','Hệ thống siêu thị & bán lẻ toàn quốc','02837771002','retail@example.com','TP. Hồ Chí Minh','2026-12-05 02:54:14');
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
  CONSTRAINT `defective_return_dispositions_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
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
  CONSTRAINT `finished_goods_inbound_requests_ibfk_8` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `finished_goods_inbound_requests`
--

LOCK TABLES `finished_goods_inbound_requests` WRITE;
/*!40000 ALTER TABLE `finished_goods_inbound_requests` DISABLE KEYS */;
INSERT INTO `finished_goods_inbound_requests` VALUES
(1,'YCN-TP-2026-001',2,3,12,14,50.000,NULL,NULL,NULL,'WAITING_QC',7,'Xưởng 3 hoàn thành lô 330ml, chờ QA/QC kiểm định','2026-12-05 02:54:15');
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
INSERT INTO `in_app_notifications` VALUES
(1,3,9,'Biên bản kiểm kê bị từ chối','Biên bản KK-20261206-5AEC47 bị từ chối. Lý do: không có nguyên nhân',0,'2026-12-06 03:58:34');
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
  CONSTRAINT `inventory_ibfk_4` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory`
--

LOCK TABLES `inventory` WRITE;
/*!40000 ALTER TABLE `inventory` DISABLE KEYS */;
INSERT INTO `inventory` VALUES
(1,1,1,1,1,50.000,0.000,'2026-12-06 08:51:48'),
(2,1,2,1,2,500.000,0.000,'2026-12-06 03:53:58'),
(3,2,4,2,3,4965.000,0.000,'2026-12-06 10:58:29'),
(4,3,6,3,4,5000.000,0.000,'2026-12-06 04:09:51'),
(5,4,7,4,5,500.000,0.000,'2026-12-05 10:15:22'),
(6,6,10,5,6,682.000,682.000,'2026-12-06 14:32:11'),
(7,1,1,6,7,900.000,0.000,'2026-12-06 03:53:58'),
(8,2,4,7,8,1000.000,0.000,'2026-12-06 04:05:54'),
(9,3,6,8,9,500.000,0.000,'2026-12-06 04:05:05'),
(10,4,7,9,10,4000.000,0.000,'2026-12-05 09:30:53'),
(11,5,9,10,11,400.000,0.000,'2026-12-05 10:15:26'),
(12,5,9,11,12,700.000,0.000,'2026-12-05 10:15:26'),
(13,1,3,1,13,5000.000,0.000,'2026-12-06 03:53:58'),
(14,1,3,10,17,1000.000,0.000,'2026-12-06 03:53:58'),
(15,2,17,1,24,650.000,0.000,'2026-12-06 10:58:29'),
(16,3,18,1,24,1000.000,0.000,'2026-12-06 10:28:06'),
(17,4,19,1,24,1000.000,0.000,'2026-12-06 10:28:06'),
(18,5,20,1,24,1000.000,0.000,'2026-12-06 10:28:06'),
(19,1,21,2,25,1000.000,0.000,'2026-12-06 10:28:06'),
(20,3,22,2,25,1000.000,0.000,'2026-12-06 10:28:06'),
(21,4,23,2,25,1000.000,0.000,'2026-12-06 10:28:06'),
(22,5,24,2,25,1000.000,0.000,'2026-12-06 10:28:06'),
(23,1,25,3,26,50.000,0.000,'2026-12-06 10:28:06'),
(24,2,26,3,26,42.000,0.000,'2026-12-06 10:58:29'),
(25,4,27,3,26,50.000,0.000,'2026-12-06 10:28:06'),
(26,5,28,3,26,50.000,0.000,'2026-12-06 10:28:06'),
(27,1,29,4,27,10000.000,0.000,'2026-12-06 10:28:06'),
(28,2,30,4,27,10000.000,0.000,'2026-12-06 10:28:06'),
(29,3,31,4,27,10000.000,0.000,'2026-12-06 10:28:06'),
(30,4,32,4,27,9500.000,0.000,'2026-12-06 10:28:06'),
(31,5,33,4,27,10000.000,0.000,'2026-12-06 10:28:06'),
(32,1,34,6,28,100.000,0.000,'2026-12-06 10:28:06'),
(33,2,35,6,28,1000.000,0.000,'2026-12-06 10:28:06'),
(34,3,36,6,28,1000.000,0.000,'2026-12-06 10:28:06'),
(35,4,37,6,28,1000.000,0.000,'2026-12-06 10:28:06'),
(36,5,38,6,28,1000.000,0.000,'2026-12-06 10:28:06'),
(37,1,39,7,29,1000.000,0.000,'2026-12-06 10:28:06'),
(38,3,40,7,29,1000.000,0.000,'2026-12-06 10:28:06'),
(39,4,41,7,29,1000.000,0.000,'2026-12-06 10:28:06'),
(40,5,42,7,29,1000.000,0.000,'2026-12-06 10:28:06'),
(41,1,43,8,30,1000.000,0.000,'2026-12-06 10:28:06'),
(42,2,44,8,30,1000.000,0.000,'2026-12-06 10:28:06'),
(43,3,45,8,30,500.000,0.000,'2026-12-06 10:28:06'),
(44,4,46,8,30,1000.000,0.000,'2026-12-06 10:28:06'),
(45,5,47,8,30,1000.000,0.000,'2026-12-06 10:28:06'),
(46,1,48,9,31,10000.000,0.000,'2026-12-06 10:28:06'),
(47,2,49,9,31,10000.000,0.000,'2026-12-06 10:28:06'),
(48,3,50,9,31,10000.000,0.000,'2026-12-06 10:28:06'),
(49,4,51,9,31,6000.000,0.000,'2026-12-06 10:28:06'),
(50,5,52,9,31,10000.000,0.000,'2026-12-06 10:28:06'),
(51,1,53,10,32,9000.000,0.000,'2026-12-06 10:28:06'),
(52,2,54,10,32,10000.000,0.000,'2026-12-06 10:28:06'),
(53,3,55,10,32,10000.000,0.000,'2026-12-06 10:28:06'),
(54,4,56,10,32,10000.000,0.000,'2026-12-06 10:28:06'),
(55,5,57,10,32,9600.000,0.000,'2026-12-06 10:28:06'),
(56,1,58,11,33,10000.000,0.000,'2026-12-06 10:28:06'),
(57,2,59,11,33,10000.000,0.000,'2026-12-06 10:28:06'),
(58,3,60,11,33,10000.000,0.000,'2026-12-06 10:28:06'),
(59,4,61,11,33,10000.000,0.000,'2026-12-06 10:28:06'),
(60,5,62,11,33,9300.000,0.000,'2026-12-06 10:28:06');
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
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_adjustments`
--

LOCK TABLES `inventory_adjustments` WRITE;
/*!40000 ALTER TABLE `inventory_adjustments` DISABLE KEYS */;
INSERT INTO `inventory_adjustments` VALUES
(1,'KKDC-20261205-025A88',1,1,1,1,1,'DECREASE',2319.000,2317.000,-2.000,'Hao hụt cân đối chiếu đường khi cấp pha chế.',2,'2026-12-05 08:22:17'),
(2,'KKDC-20261205-2EA2AE',2,2,4,7,8,'DECREASE',120.000,100.000,-20.000,NULL,2,'2026-12-05 09:11:43'),
(3,'KKDC-20261205-BFB4CE',4,4,7,9,10,'DECREASE',5000.000,4000.000,-1000.000,NULL,2,'2026-12-05 09:30:53'),
(4,'KKDC-20261205-6C1214',6,4,7,4,5,'DECREASE',18000.000,500.000,-17500.000,NULL,2,'2026-12-05 10:15:22'),
(5,'KKDC-20261205-BEC6A0',5,5,9,10,11,'DECREASE',5000.000,400.000,-4600.000,NULL,2,'2026-12-05 10:15:26'),
(6,'KKDC-20261205-767502',5,5,9,11,12,'DECREASE',2000.000,700.000,-1300.000,NULL,2,'2026-12-05 10:15:26'),
(7,'KKDC-20261206-9C2313',7,1,1,1,1,'DECREASE',2317.000,100.000,-2217.000,NULL,2,'2026-12-06 03:53:58'),
(8,'KKDC-20261206-D9D2E0',7,1,2,1,2,'DECREASE',2795.000,500.000,-2295.000,NULL,2,'2026-12-06 03:53:58'),
(9,'KKDC-20261206-87F624',7,1,1,6,7,'INCREASE',600.000,900.000,300.000,NULL,2,'2026-12-06 03:53:58'),
(10,'KKDC-20261206-158F67',7,1,3,1,13,'INCREASE',800.000,5000.000,4200.000,NULL,2,'2026-12-06 03:53:58'),
(11,'KKDC-20261206-986CB0',7,1,3,10,17,'DECREASE',5000.000,1000.000,-4000.000,NULL,2,'2026-12-06 03:53:58'),
(12,'KKDC-20261206-68C165',10,3,6,3,4,'INCREASE',36.000,1000.000,964.000,NULL,2,'2026-12-06 04:05:05'),
(13,'KKDC-20261206-A81F7A',10,3,6,8,9,'INCREASE',302.000,500.000,198.000,NULL,2,'2026-12-06 04:05:05'),
(14,'KKDC-20261206-7AE893',8,2,4,2,3,'INCREASE',240.000,5000.000,4760.000,NULL,2,'2026-12-06 04:05:54'),
(15,'KKDC-20261206-5BDB7E',8,2,4,7,8,'INCREASE',100.000,1000.000,900.000,NULL,2,'2026-12-06 04:05:54'),
(16,'KKDC-20261206-2C30A0',11,3,6,3,4,'INCREASE',1000.000,5000.000,4000.000,NULL,2,'2026-12-06 04:09:51');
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
  CONSTRAINT `inventory_audit_items_ibfk_4` FOREIGN KEY (`location_id`) REFERENCES `warehouse_locations` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_audit_items`
--

LOCK TABLES `inventory_audit_items` WRITE;
/*!40000 ALTER TABLE `inventory_audit_items` DISABLE KEYS */;
INSERT INTO `inventory_audit_items` VALUES
(1,1,1,1,1,2319.000,2317.000,-2.000,'NORMAL','Hao hụt cân đối chiếu đường khi cấp pha chế.','Điều chỉnh giảm 2 Kg sau khi Ban Giám đốc phê duyệt.'),
(2,2,2,3,4,240.000,240.000,0.000,'NORMAL',NULL,NULL),
(3,2,7,8,4,120.000,100.000,-20.000,'EXPIRED',NULL,'đưa về kho hàng lỗi'),
(5,3,3,4,6,36.000,36.000,0.000,'NORMAL',NULL,NULL),
(6,3,8,9,6,302.000,302.000,0.000,'NORMAL',NULL,NULL),
(8,4,4,5,7,18000.000,18000.000,0.000,'NORMAL',NULL,NULL),
(9,4,9,10,7,5000.000,4000.000,-1000.000,'NORMAL',NULL,NULL),
(11,4,4,NULL,7,0.000,1000.000,1000.000,'UNIDENTIFIED','bị hư hỏng','Giữ riêng; không đưa vào tồn kho khả dụng cho đến khi xác minh nguồn gốc và chất lượng.'),
(12,5,10,11,9,5000.000,400.000,-4600.000,'NORMAL',NULL,NULL),
(13,5,11,12,9,2000.000,700.000,-1300.000,'NORMAL',NULL,NULL),
(15,6,4,5,7,18000.000,500.000,-17500.000,'NORMAL',NULL,NULL),
(16,6,9,10,7,4000.000,4000.000,0.000,'NORMAL',NULL,NULL),
(18,7,1,1,1,2317.000,100.000,-2217.000,'NORMAL',NULL,NULL),
(19,7,1,2,2,2795.000,500.000,-2295.000,'NORMAL',NULL,NULL),
(20,7,6,7,1,600.000,900.000,300.000,'NORMAL',NULL,NULL),
(21,7,1,13,3,800.000,5000.000,4200.000,'NORMAL',NULL,NULL),
(22,7,10,17,3,5000.000,1000.000,-4000.000,'NORMAL',NULL,NULL),
(25,8,2,3,4,240.000,5000.000,4760.000,'NORMAL',NULL,NULL),
(26,8,7,8,4,100.000,1000.000,900.000,'NORMAL',NULL,NULL),
(28,9,3,4,6,36.000,5000.000,4964.000,'NORMAL',NULL,NULL),
(29,9,8,9,6,302.000,1000.000,698.000,'NORMAL',NULL,NULL),
(31,10,3,4,6,36.000,1000.000,964.000,'NORMAL',NULL,NULL),
(32,10,8,9,6,302.000,500.000,198.000,'NORMAL',NULL,NULL),
(34,11,3,4,6,1000.000,5000.000,4000.000,'NORMAL',NULL,NULL),
(35,11,8,9,6,500.000,500.000,0.000,'NORMAL',NULL,NULL),
(37,11,3,NULL,6,0.000,100.000,100.000,'UNIDENTIFIED','không có nhãn','Giữ riêng; không đưa vào tồn kho khả dụng cho đến khi xác minh nguồn gốc và chất lượng.'),
(38,12,2,3,4,4965.000,NULL,NULL,'NORMAL',NULL,NULL),
(39,12,7,8,4,1000.000,NULL,NULL,'NORMAL',NULL,NULL),
(40,12,1,24,17,650.000,NULL,NULL,'NORMAL',NULL,NULL),
(41,12,3,26,26,42.000,NULL,NULL,'NORMAL',NULL,NULL),
(42,12,4,27,30,10000.000,NULL,NULL,'NORMAL',NULL,NULL),
(43,12,6,28,35,1000.000,NULL,NULL,'NORMAL',NULL,NULL),
(44,12,8,30,44,1000.000,NULL,NULL,'NORMAL',NULL,NULL),
(45,12,9,31,49,10000.000,NULL,NULL,'NORMAL',NULL,NULL),
(46,12,10,32,54,10000.000,NULL,NULL,'NORMAL',NULL,NULL),
(47,12,11,33,59,10000.000,NULL,NULL,'NORMAL',NULL,NULL);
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
  CONSTRAINT `inventory_audits_ibfk_1` FOREIGN KEY (`batch_id`) REFERENCES `audit_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inventory_audits_ibfk_2` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`),
  CONSTRAINT `inventory_audits_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `inventory_audits_ibfk_4` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`),
  CONSTRAINT `inventory_audits_ibfk_5` FOREIGN KEY (`approved_by_director`) REFERENCES `users` (`id`),
  CONSTRAINT `inventory_audits_ibfk_6` FOREIGN KEY (`rejected_by_director`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_audits`
--

LOCK TABLES `inventory_audits` WRITE;
/*!40000 ALTER TABLE `inventory_audits` DISABLE KEYS */;
INSERT INTO `inventory_audits` VALUES
(1,1,'KK-2026-11-05',1,'Kiểm kê nắp chai nhựa & đường tinh luyện tại KNL-01','2026-11-02','2026-11-02 08:00:00',4,3,2,'APPROVED','Biên bản đã được Quản lý kho xác minh, chờ Ban Giám đốc phê duyệt.','2026-12-05 02:54:15','2026-12-05 15:22:17',NULL,NULL,NULL),
(2,1,'KK-20261205-CE6CB7',2,'kiểm kê','2026-12-05','2026-12-05 14:37:12',3,3,2,'APPROVED',NULL,'2026-12-05 07:37:12','2026-12-05 16:11:43',NULL,NULL,NULL),
(3,1,'KK-20261205-8E86C7',3,'Kiểm kê kho NVL-3','2026-12-05','2026-12-05 16:13:15',3,3,2,'APPROVED',NULL,'2026-12-05 09:13:15','2026-12-05 16:15:10',NULL,NULL,NULL),
(4,3,'KK-20261205-40B611',4,'Kiểm kê kho nguyên liệu 4','2026-12-05','2026-12-05 16:27:23',3,3,2,'APPROVED',NULL,'2026-12-05 09:27:23','2026-12-05 16:30:53',NULL,NULL,NULL),
(5,4,'KK-20261205-0558FB',5,'kiểm kê đột xuất lần 2','2026-12-05','2026-12-05 16:43:24',3,3,2,'APPROVED',NULL,'2026-12-05 09:43:24','2026-12-05 17:15:26',NULL,NULL,NULL),
(6,4,'KK-20261205-DF8F88',4,'kiêm kê kho 4 đột xuất lần 2','2026-12-05','2026-12-05 16:48:36',3,3,2,'APPROVED',NULL,'2026-12-05 09:48:36','2026-12-05 17:15:22',NULL,NULL,NULL),
(7,5,'KK-20261205-3213B9',1,'kiểm kê kho nguyên liệu 1','2026-12-05','2026-12-05 18:58:37',3,3,2,'APPROVED',NULL,'2026-12-05 11:58:37','2026-12-06 10:53:58',NULL,NULL,NULL),
(8,5,'KK-20261205-B9FC32',2,'kiểm kê kho số 2','2026-12-05','2026-12-05 19:13:04',3,3,2,'APPROVED',NULL,'2026-12-05 12:13:04','2026-12-06 11:05:54',NULL,NULL,NULL),
(9,5,'KK-20261206-5AEC47',3,'kiểm kê số 2','2026-12-06','2026-12-06 10:56:53',3,3,NULL,'REJECTED',NULL,'2026-12-06 03:56:53',NULL,2,'2026-12-06 10:58:34','không có nguyên nhân'),
(10,NULL,'KK-20261206-786D7E',3,'kiểm kê s2','2026-12-06','2026-12-06 11:00:19',3,3,2,'APPROVED',NULL,'2026-12-06 04:00:19','2026-12-06 11:05:05',NULL,NULL,NULL),
(11,5,'KK-20261206-700416',3,'kiemkes3','2026-12-06','2026-12-06 11:07:39',3,3,2,'APPROVED',NULL,'2026-12-06 04:07:39','2026-12-06 11:09:51',NULL,NULL,NULL),
(12,5,'KK-20261206-0B2FF2',2,'kiêm kê ss2','2026-12-06','2026-12-06 18:10:56',3,NULL,NULL,'IN_PROGRESS',NULL,'2026-12-06 11:10:56',NULL,NULL,NULL,NULL);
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
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `material_request_items`
--

LOCK TABLES `material_request_items` WRITE;
/*!40000 ALTER TABLE `material_request_items` DISABLE KEYS */;
INSERT INTO `material_request_items` VALUES
(1,1,1,0.500000,50.000000,'Kg'),
(2,1,2,0.050000,5.000000,'Kg'),
(3,1,3,0.010000,1.000000,'Bình'),
(4,1,4,24.000000,2400.000000,'Cái'),
(5,2,1,0.350000,350.000000,'Kg'),
(6,2,2,0.035000,35.000000,'Kg'),
(7,2,3,0.008000,8.000000,'Bình'),
(8,3,1,0.500000,500.000000,'Kg'),
(9,3,2,0.050000,50.000000,'Kg'),
(10,3,3,0.010000,10.000000,'Bình'),
(11,3,4,24.000000,24000.000000,'Cái');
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
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `material_requests`
--

LOCK TABLES `material_requests` WRITE;
/*!40000 ALTER TABLE `material_requests` DISABLE KEYS */;
INSERT INTO `material_requests` VALUES
(1,'YCNL-20261206-B644FD9E1305',1,NULL,'2026-12-06','NORMAL','APPROVED',1,3,'2026-12-06 15:18:59',NULL,NULL,11,'2026-12-06 08:18:00'),
(2,'YCNL-20261206-6F0DB79E4574',3,NULL,'2026-12-06','NORMAL','FULFILLED',2,3,'2026-12-06 17:56:54',NULL,NULL,11,'2026-12-06 10:55:59'),
(3,'YCNL-20261206-E52B7396C5B6',4,NULL,'2026-12-06','NORMAL','PENDING',NULL,NULL,NULL,NULL,NULL,11,'2026-12-06 11:02:05');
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
  CONSTRAINT `po_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `po_items`
--

LOCK TABLES `po_items` WRITE;
/*!40000 ALTER TABLE `po_items` DISABLE KEYS */;
INSERT INTO `po_items` VALUES
(1,1,1,2000.000,2000.000,22000.00),
(2,2,1,800.000,800.000,22000.00),
(3,3,9,100000.000,0.000,500000.00),
(4,3,4,5000.000,0.000,1000.00),
(5,4,10,10000.000,5000.000,5000.00),
(6,5,7,500.000,0.000,5000.00),
(7,5,6,50.000,0.000,1000.00),
(8,6,6,100.000,0.000,5000.00),
(9,6,1,50.000,0.000,1000.00),
(10,7,10,5000.000,0.000,1000.00),
(11,7,11,9000.000,0.000,5000.00),
(12,8,9,5000.000,0.000,5000.00),
(13,8,10,100.000,0.000,1000.00);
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
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_lots`
--

LOCK TABLES `product_lots` WRITE;
/*!40000 ALTER TABLE `product_lots` DISABLE KEYS */;
INSERT INTO `product_lots` VALUES
(1,1,'LOT-SIRO-2026-110',1,'2026-10-20','2027-01-15',22000.00,'PASSED','Lô đường tinh luyện chuẩn bị xuất FEFO','2026-12-05 02:54:14'),
(2,1,'LOT-SIRO-2026-111',1,'2026-10-28','2027-06-28',22000.00,'PASSED','Lô đường tinh luyện mới','2026-12-05 02:54:14'),
(3,2,'LOT-CONC-2026-044',2,'2026-10-01','2026-12-25',180000.00,'PASSED','Lô nước cốt cận hạn ưu tiên FEFO','2026-12-05 02:54:14'),
(4,3,'LOT-CO2-2026-044',2,'2026-10-10','2027-10-10',950000.00,'PASSED',NULL,'2026-12-05 02:54:14'),
(5,4,'LOT-PET-2026-090',3,'2026-09-10','2028-09-10',1200.00,'PASSED',NULL,'2026-12-05 02:54:14'),
(6,5,'LOT-CC-2026-108',NULL,'2026-10-15','2027-05-01',85000.00,'PASSED','Thành phẩm xuất xưởng đạt chuẩn','2026-12-05 02:54:14'),
(7,6,'LOT-DEMO-GLUCOSE-002',1,'2026-10-20','2027-10-20',28000.00,'PASSED',NULL,'2026-12-05 02:54:14'),
(8,7,'LOT-DEMO-FLAVOR-004',2,'2026-10-20','2027-10-20',145000.00,'PASSED',NULL,'2026-12-05 02:54:14'),
(9,8,'LOT-DEMO-CITRIC-006',2,'2026-10-20','2027-10-20',42000.00,'PASSED',NULL,'2026-12-05 02:54:14'),
(10,9,'LOT-DEMO-CAP-008',3,'2026-10-20','2027-10-20',350.00,'PASSED',NULL,'2026-12-05 02:54:14'),
(11,10,'LOT-DEMO-LABEL-009',3,'2026-10-20','2027-10-20',250.00,'PASSED',NULL,'2026-12-05 02:54:14'),
(12,11,'LOT-DEMO-SHRINK-010',3,'2026-10-20','2027-10-20',850.00,'PASSED',NULL,'2026-12-05 02:54:14'),
(13,1,'LOT-CHO-NHAP-001',1,'2026-11-25','2027-11-25',22000.00,'PASSED','Lô chờ nhập kho từ PO','2026-12-05 02:54:14'),
(14,12,'LOT-CC330-2026-110',NULL,'2026-11-20','2027-08-20',95000.00,'PENDING','Lô thành phẩm 330ml chờ QA/QC kiểm định','2026-12-05 02:54:14'),
(15,9,'DH9999',3,'2026-12-04','2027-12-16',500000.00,'PASSED','Lô giao theo PO PO-20261205-B3A301','2026-12-05 06:46:02'),
(16,4,'DH9999',3,'2026-12-04','2027-12-16',1000.00,'PASSED','Lô giao theo PO PO-20261205-B3A301','2026-12-05 06:46:02'),
(17,10,'DH12345',3,'2026-12-03','2027-12-15',5000.00,'PASSED','Lô giao theo PO PO-20261205-3237CA','2026-12-05 06:55:45'),
(18,7,'DH1568',1,'2026-12-01','2027-10-05',5000.00,'REJECTED','Lô giao theo PO PO-20261205-57031D','2026-12-05 07:03:02'),
(19,6,'DH1478',1,'2026-12-01','2027-12-25',1000.00,'PASSED','Lô giao theo PO PO-20261205-57031D','2026-12-05 07:03:02'),
(20,6,'DH123',1,'2026-12-03','2027-12-24',5000.00,'PASSED','Lô giao theo PO PO-20261205-4FE8E9','2026-12-05 07:07:48'),
(21,1,'DH124',1,'2026-11-30','2027-01-07',1000.00,'PASSED','Lô giao theo PO PO-20261205-4FE8E9','2026-12-05 07:07:48'),
(22,10,'DH789',3,'2026-12-05','2027-12-30',1000.00,'REJECTED','Lô giao theo PO PO-20261205-FEE7CF','2026-12-05 17:30:23'),
(23,11,'DH978',3,'2026-12-05','2027-12-30',5000.00,'PASSED','Lô giao theo PO PO-20261205-FEE7CF','2026-12-05 17:30:23'),
(24,1,'DEMO-NVL-20261206-NVL-SIRO-01',NULL,'2026-12-06','2027-12-06',22000.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 10:28:06'),
(25,2,'DEMO-NVL-20261206-NVL-COCA-01',NULL,'2026-12-06','2027-12-06',180000.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 10:28:06'),
(26,3,'DEMO-NVL-20261206-NVL-CO2-01',NULL,'2026-12-06','2027-12-06',950000.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 10:28:06'),
(27,4,'DEMO-NVL-20261206-BB-PET-01',NULL,'2026-12-06','2027-12-06',1200.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 10:28:06'),
(28,6,'DEMO-NVL-20261206-NVL-GLUCOSE-02',NULL,'2026-12-06','2027-12-06',28000.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 10:28:06'),
(29,7,'DEMO-NVL-20261206-NVL-FLAVOR-02',NULL,'2026-12-06','2027-12-06',145000.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 10:28:06'),
(30,8,'DEMO-NVL-20261206-NVL-CITRIC-02',NULL,'2026-12-06','2027-12-06',42000.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 10:28:06'),
(31,9,'DEMO-NVL-20261206-BB-CAP-02',NULL,'2026-12-06','2027-12-06',350.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 10:28:06'),
(32,10,'DEMO-NVL-20261206-BB-LABEL-03',NULL,'2026-12-06','2027-12-06',250.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 10:28:06'),
(33,11,'DEMO-NVL-20261206-BB-SHRINK-04',NULL,'2026-12-06','2027-12-06',850.00,'PASSED','Dữ liệu lô nguyên liệu mẫu phục vụ demo','2026-12-06 10:28:06'),
(39,9,'DH546',3,'2026-12-02','2027-01-08',5000.00,'PASSED','Lô giao theo PO PO-20261206-2A9292','2026-12-06 14:33:58'),
(40,10,'DH852',3,'2026-12-01','2027-12-31',1000.00,'PASSED','Lô giao theo PO PO-20261206-2A9292','2026-12-06 14:33:58');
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
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `production_bom`
--

LOCK TABLES `production_bom` WRITE;
/*!40000 ALTER TABLE `production_bom` DISABLE KEYS */;
INSERT INTO `production_bom` VALUES
(1,5,1,0.500000,'2026-12-05 02:54:14'),
(2,5,2,0.050000,'2026-12-05 02:54:14'),
(3,5,3,0.010000,'2026-12-05 02:54:14'),
(4,5,4,24.000000,'2026-12-05 02:54:14'),
(5,12,1,0.350000,'2026-12-05 02:54:14'),
(6,12,2,0.035000,'2026-12-05 02:54:14'),
(7,12,3,0.008000,'2026-12-05 02:54:14');
/*!40000 ALTER TABLE `production_bom` ENABLE KEYS */;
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
  `status` enum('PLANNED','IN_PROGRESS','COMPLETED','CANCELLED') NOT NULL DEFAULT 'PLANNED',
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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `production_plans`
--

LOCK TABLES `production_plans` WRITE;
/*!40000 ALTER TABLE `production_plans` DISABLE KEYS */;
INSERT INTO `production_plans` VALUES
(1,'KHSX-20261102-9FC82C85',5,2,100,0,'2026-12-01','2026-12-20','PLANNED',NULL,8,'Kế hoạch sản xuất Coca-Cola Original 500 ml tháng 12','2026-12-05 02:54:14','2026-12-05 02:54:14'),
(2,'KHSX-20261201-002',12,3,50,0,'2026-12-02','2026-12-25','IN_PROGRESS',NULL,8,'Kế hoạch sản xuất Coca-Cola lon 330 ml','2026-12-05 02:54:14','2026-12-05 02:54:14'),
(3,'KHSX-2026-8F1C3BEBBBFA',12,NULL,1000,0,'2026-12-06','2026-12-11','PLANNED',NULL,8,NULL,'2026-12-06 10:54:29','2026-12-06 10:54:29'),
(4,'KHSX-2026-70E4D2A67775',5,NULL,1000,0,'2026-12-06','2026-12-12','PLANNED',NULL,8,NULL,'2026-12-06 11:01:36','2026-12-06 11:01:36');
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
  PRIMARY KEY (`id`),
  UNIQUE KEY `sku` (`sku`),
  UNIQUE KEY `barcode` (`barcode`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES
(1,'NVL-SIRO-01','893600001101','Đường tinh luyện sản xuất siro',1,'Kg','RAW_MATERIAL',500,10000,22000.00,0.00,NULL,'ACTIVE','2026-12-05 02:54:14'),
(2,'NVL-COCA-01','893600001102','Nước cốt cô đặc hương Coca-Cola',2,'Kg','RAW_MATERIAL',100,2000,180000.00,0.00,NULL,'ACTIVE','2026-12-05 02:54:14'),
(3,'NVL-CO2-01','893600001103','Khí CO₂ tinh khiết cấp thực phẩm',3,'Bình','RAW_MATERIAL',20,200,950000.00,0.00,NULL,'ACTIVE','2026-12-05 02:54:14'),
(4,'BB-PET-01','893600001104','Phôi chai PET dùng cho nước giải khát',4,'Cái','RAW_MATERIAL',5000,100000,1200.00,0.00,NULL,'ACTIVE','2026-12-05 02:54:14'),
(5,'TP-COCA-500','893600001201','Coca-Cola Original 500 ml (thùng 24 chai PET)',5,'Thùng','FINISHED_GOODS',100,3000,85000.00,120000.00,NULL,'ACTIVE','2026-12-05 02:54:14'),
(6,'NVL-GLUCOSE-02','8992600000002','Siro glucose thực phẩm',1,'Kg','RAW_MATERIAL',200,100000,28000.00,0.00,NULL,'ACTIVE','2026-12-05 02:54:14'),
(7,'NVL-FLAVOR-02','8992600000004','Hương liệu thực phẩm dùng cho nước giải khát',2,'Kg','RAW_MATERIAL',50,10000,145000.00,0.00,NULL,'ACTIVE','2026-12-05 02:54:14'),
(8,'NVL-CITRIC-02','8992600000006','Axit citric thực phẩm điều chỉnh độ chua',3,'Kg','RAW_MATERIAL',50,10000,42000.00,0.00,NULL,'ACTIVE','2026-12-05 02:54:14'),
(9,'BB-CAP-02','8992600000008','Nắp chai nhựa thực phẩm',4,'Cái','RAW_MATERIAL',1000,100000,350.00,0.00,NULL,'ACTIVE','2026-12-05 02:54:14'),
(10,'BB-LABEL-03','8992600000009','Nhãn chai Coca-Cola',4,'Cái','RAW_MATERIAL',1000,100000,250.00,0.00,NULL,'ACTIVE','2026-12-05 02:54:14'),
(11,'BB-SHRINK-04','8992600000010','Màng co đóng gói lốc nước giải khát',4,'Cái','RAW_MATERIAL',500,100000,850.00,0.00,NULL,'ACTIVE','2026-12-05 02:54:14'),
(12,'TP-COCA-330','893600001202','Coca-Cola Original 330 ml (thùng 24 lon)',5,'Thùng','FINISHED_GOODS',80,2500,95000.00,138000.00,NULL,'ACTIVE','2026-12-05 02:54:14');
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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_orders`
--

LOCK TABLES `purchase_orders` WRITE;
/*!40000 ALTER TABLE `purchase_orders` DISABLE KEYS */;
INSERT INTO `purchase_orders` VALUES
(1,'PO-2026-11-001',1,6,'2026-11-01','2026-11-05','COMPLETED',44000000.00,'Đơn mua đường tinh luyện','2026-12-05 02:54:15'),
(2,'PO-CHO-NHAP-20261201-01',1,6,'2026-12-01','2026-12-05','COMPLETED',17600000.00,'Đơn mua hàng đã kiểm định QC đạt, chờ lập phiếu nhập kho','2026-12-05 02:54:15'),
(3,'PO-20261205-B3A301',3,6,'2026-12-05','2026-12-08','CANCELLED',50005000000.00,'\nTừ chối: chưa đủ','2026-12-05 06:43:58'),
(4,'PO-20261205-3237CA',3,6,'2026-12-05','2026-12-08','APPROVED_FOR_RECEIPT',50000000.00,NULL,'2026-12-05 06:54:52'),
(5,'PO-20261205-57031D',1,6,'2026-12-05','2026-12-09','APPROVED_FOR_RECEIPT',2550000.00,NULL,'2026-12-05 07:02:01'),
(6,'PO-20261205-4FE8E9',1,6,'2026-12-05',NULL,'APPROVED_FOR_RECEIPT',550000.00,NULL,'2026-12-05 07:06:58'),
(7,'PO-20261205-FEE7CF',3,6,'2026-12-05','2026-11-25','APPROVED_FOR_RECEIPT',50000000.00,NULL,'2026-12-05 17:29:39'),
(8,'PO-20261206-2A9292',3,6,'2026-12-06',NULL,'APPROVED_FOR_RECEIPT',25100000.00,NULL,'2026-12-06 14:32:59');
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
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
(4,7,'PASSED',NULL),
(4,22,'PASSED',NULL),
(4,37,'PASSED',NULL),
(5,9,'PASSED',NULL),
(5,24,'PASSED',NULL),
(5,39,'PASSED',NULL),
(6,4,'PASSED',NULL),
(6,19,'REJECTED',NULL),
(6,34,'REJECTED',NULL),
(7,2,'PASSED',NULL),
(7,17,'PASSED',NULL),
(7,32,'PASSED',NULL),
(8,2,'PASSED',NULL),
(8,17,'PASSED',NULL),
(8,32,'PASSED',NULL),
(9,1,'PASSED',NULL),
(9,16,'PASSED',NULL),
(9,31,'PASSED',NULL),
(10,9,'PASSED',NULL),
(10,24,'REJECTED',NULL),
(10,39,'PASSED',NULL),
(11,10,'PASSED',NULL),
(11,25,'PASSED',NULL),
(11,40,'PASSED',NULL),
(12,8,'PASSED',NULL),
(12,23,'PASSED',NULL),
(12,38,'PASSED',NULL),
(13,9,'PASSED',NULL),
(13,24,'PASSED',NULL),
(13,39,'PASSED',NULL);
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
  CONSTRAINT `qc_inspections_ibfk_1` FOREIGN KEY (`inspector_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qc_inspections`
--

LOCK TABLES `qc_inspections` WRITE;
/*!40000 ALTER TABLE `qc_inspections` DISABLE KEYS */;
INSERT INTO `qc_inspections` VALUES
(1,'QC-2026-11-01','INCOMING_MATERIAL','PO-2026-11-001',5,'2026-11-01 09:30:00','PASSED',2000.000,0.000,NULL,'Đạt chuẩn VSATTP','APPROVED'),
(2,'QC-CHO-NHAP-001','INCOMING_MATERIAL','PO-CHO-NHAP-20261201-01',5,'2026-12-01 10:00:00','PASSED',800.000,0.000,NULL,'Đạt chuẩn nhập kho nguyên liệu','APPROVED'),
(3,'QC-20261205-182468EB','INCOMING_MATERIAL','PO-20261205-B3A301',5,'2026-12-05 13:47:12','PASSED',100000.000,0.000,NULL,'Lô: DH9999 · Số lượng giao: 100000','APPROVED'),
(4,'QC-20261205-6DE05B07','INCOMING_MATERIAL','PO-20261205-B3A301',5,'2026-12-05 13:49:21','PASSED',5000.000,0.000,NULL,'Lô: DH9999 · Số lượng giao: 5000','APPROVED'),
(5,'QC-20261205-1CF15EE8','INCOMING_MATERIAL','PO-20261205-3237CA',5,'2026-12-05 13:56:17','PASSED',10000.000,0.000,NULL,'Lô: DH12345 · Số lượng giao: 10000','APPROVED'),
(6,'QC-20261205-7FD4702A','INCOMING_MATERIAL','PO-20261205-57031D',5,'2026-12-05 14:03:36','REJECTED',0.000,500.000,'không dạt tiêu chuẩn','Lô: DH1568 · Số lượng giao: 500','APPROVED'),
(7,'QC-20261205-08252D3A','INCOMING_MATERIAL','PO-20261205-57031D',5,'2026-12-05 14:03:47','PASSED',50.000,0.000,NULL,'Lô: DH1478 · Số lượng giao: 50','APPROVED'),
(8,'QC-20261205-01444A3E','INCOMING_MATERIAL','PO-20261205-4FE8E9',5,'2026-12-05 14:08:12','PASSED',100.000,0.000,NULL,'Lô: DH123 · Số lượng giao: 100','APPROVED'),
(9,'QC-20261205-379D3188','INCOMING_MATERIAL','PO-20261205-4FE8E9',5,'2026-12-05 14:08:26','PASSED',50.000,0.000,NULL,'Lô: DH124 · Số lượng giao: 50','APPROVED'),
(10,'QC-20261205-4C487373','INCOMING_MATERIAL','PO-20261205-FEE7CF',5,'2026-12-06 00:32:22','REJECTED',0.000,5000.000,'không đạt chất lượng','Lô: DH789 · Số lượng giao: 5000','APPROVED'),
(11,'QC-20261205-6394F585','INCOMING_MATERIAL','PO-20261205-FEE7CF',5,'2026-12-06 00:48:33','PASSED',9000.000,0.000,NULL,'Lô: DH978 · Số lượng giao: 9000','APPROVED'),
(12,'QC-20261206-A06E6332','INCOMING_MATERIAL','PO-20261206-2A9292',5,'2026-12-06 21:34:28','PASSED',5000.000,0.000,NULL,'Lô: DH546 · Số lượng giao: 5000','APPROVED'),
(13,'QC-20261206-9380EF38','INCOMING_MATERIAL','PO-20261206-2A9292',5,'2026-12-06 21:34:41','PASSED',100.000,0.000,NULL,'Lô: DH852 · Số lượng giao: 100','APPROVED');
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
(13,13);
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
  CONSTRAINT `qc_requests_ibfk_2` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qc_requests`
--

LOCK TABLES `qc_requests` WRITE;
/*!40000 ALTER TABLE `qc_requests` DISABLE KEYS */;
INSERT INTO `qc_requests` VALUES
(1,'YC-QC-001','INCOMING_MATERIAL','PO-CHO-NHAP-20261201-01',13,800.000,'COMPLETED',3,'2026-12-05 09:54:15'),
(2,'YC-QC-002','PRODUCTION_OUTPUT','KHSX-20261201-002',14,50.000,'PENDING',3,'2026-12-05 09:54:15'),
(3,'YCK-NL-20261205-64FEF0','INCOMING_MATERIAL','PO-20261205-B3A301',15,100000.000,'COMPLETED',3,'2026-12-05 13:46:02'),
(4,'YCK-NL-20261205-77B73E','INCOMING_MATERIAL','PO-20261205-B3A301',16,5000.000,'COMPLETED',3,'2026-12-05 13:46:02'),
(5,'YCK-NL-20261205-47EA6E','INCOMING_MATERIAL','PO-20261205-3237CA',17,10000.000,'COMPLETED',3,'2026-12-05 13:55:45'),
(6,'YCK-NL-20261205-AD8026','INCOMING_MATERIAL','PO-20261205-57031D',18,500.000,'COMPLETED',3,'2026-12-05 14:03:02'),
(7,'YCK-NL-20261205-997C8F','INCOMING_MATERIAL','PO-20261205-57031D',19,50.000,'COMPLETED',3,'2026-12-05 14:03:02'),
(8,'YCK-NL-20261205-B4AF10','INCOMING_MATERIAL','PO-20261205-4FE8E9',20,100.000,'COMPLETED',3,'2026-12-05 14:07:48'),
(9,'YCK-NL-20261205-6F5EA7','INCOMING_MATERIAL','PO-20261205-4FE8E9',21,50.000,'COMPLETED',3,'2026-12-05 14:07:48'),
(10,'YCK-NL-20261205-62F05F','INCOMING_MATERIAL','PO-20261205-FEE7CF',22,5000.000,'COMPLETED',3,'2026-12-06 00:30:23'),
(11,'YCK-NL-20261205-8B37AB','INCOMING_MATERIAL','PO-20261205-FEE7CF',23,9000.000,'COMPLETED',3,'2026-12-06 00:30:23'),
(12,'YCK-NL-20261206-D337EB','INCOMING_MATERIAL','PO-20261206-2A9292',39,5000.000,'COMPLETED',3,'2026-12-06 21:33:58'),
(13,'YCK-NL-20261206-4BEF7D','INCOMING_MATERIAL','PO-20261206-2A9292',40,100.000,'COMPLETED',3,'2026-12-06 21:33:58');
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
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `raw_material_inbound_requests`
--

LOCK TABLES `raw_material_inbound_requests` WRITE;
/*!40000 ALTER TABLE `raw_material_inbound_requests` DISABLE KEYS */;
INSERT INTO `raw_material_inbound_requests` VALUES
(1,'YCN-NL-2026-001',1,1,1,3,'RECEIPT_CREATED','Đã nhập kho KNL-01','2026-12-05 02:54:15'),
(2,'YCN-CHO-NHAP-001',2,2,1,3,'RECEIVED','Quản lý kho đã chỉ định kho KNL-01, chờ thủ kho lập phiếu nhập','2026-12-05 02:54:15'),
(3,'YCN-NL-20261205-2A51B1',4,5,1,3,'RECEIVED','Tạo từ PO PO-20261205-3237CA sau khi xác minh biên bản QC.','2026-12-05 06:57:26'),
(4,'YCN-NL-20261205-6F51CB',6,8,1,3,'WAITING_RECEIPT','Tạo từ PO PO-20261205-4FE8E9 sau khi xác minh biên bản QC.','2026-12-05 07:23:27'),
(5,'YCN-NL-20261205-FF38AC',6,9,1,3,'WAITING_RECEIPT','Tạo từ PO PO-20261205-4FE8E9 sau khi xác minh biên bản QC.','2026-12-05 07:23:27'),
(6,'YCN-NL-20261205-64B4CE',5,7,3,3,'WAITING_RECEIPT','Tạo từ PO PO-20261205-57031D sau khi xác minh biên bản QC.','2026-12-05 17:27:43'),
(7,'YCN-NL-20261205-C87395',7,11,3,3,'WAITING_RECEIPT','Tạo từ PO PO-20261205-FEE7CF sau khi xác minh biên bản QC.','2026-12-05 17:48:50'),
(8,'YCN-NL-20261206-B64916',8,12,1,3,'WAITING_RECEIPT','Tạo từ PO PO-20261206-2A9292 sau khi xác minh biên bản QC.','2026-12-06 14:35:42'),
(9,'YCN-NL-20261206-CB547D',8,13,1,3,'WAITING_RECEIPT','Tạo từ PO PO-20261206-2A9292 sau khi xác minh biên bản QC.','2026-12-06 14:35:42');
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
  CONSTRAINT `raw_material_qc_lot_details_ibfk_2` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `raw_material_qc_lot_details`
--

LOCK TABLES `raw_material_qc_lot_details` WRITE;
/*!40000 ALTER TABLE `raw_material_qc_lot_details` DISABLE KEYS */;
INSERT INTO `raw_material_qc_lot_details` VALUES
(1,1,1,2000.000,2000.000,0.000,'PASSED'),
(2,2,13,800.000,800.000,0.000,'PASSED'),
(3,3,15,100000.000,100000.000,0.000,'PASSED'),
(4,4,16,5000.000,5000.000,0.000,'PASSED'),
(5,5,17,10000.000,10000.000,0.000,'PASSED'),
(6,6,18,500.000,0.000,500.000,'REJECTED'),
(7,7,19,50.000,50.000,0.000,'PASSED'),
(8,8,20,100.000,100.000,0.000,'PASSED'),
(9,9,21,50.000,50.000,0.000,'PASSED'),
(10,10,22,5000.000,0.000,5000.000,'REJECTED'),
(11,11,23,9000.000,9000.000,0.000,'PASSED'),
(12,12,39,5000.000,5000.000,0.000,'PASSED'),
(13,13,40,100.000,100.000,0.000,'PASSED');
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
) ENGINE=InnoDB AUTO_INCREMENT=91 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `request_status_history`
--

LOCK TABLES `request_status_history` WRITE;
/*!40000 ALTER TABLE `request_status_history` DISABLE KEYS */;
INSERT INTO `request_status_history` VALUES
(1,'STOCK_RECEIPT','PN-NVL-20261205-A4B9AC',NULL,'RECEIVED','Kho',4,NULL,'2026-12-05 06:38:56'),
(2,'RAW_MATERIAL_INBOUND','YCN-CHO-NHAP-001','WAITING_RECEIPT','WAITING_RECEIPT','Kho',4,'Nhập một phần; còn số lượng chưa nhập.','2026-12-05 06:38:56'),
(3,'PURCHASE_ORDER','PO-CHO-NHAP-20261201-01','APPROVED_FOR_RECEIPT','COMPLETED','Kho',4,NULL,'2026-12-05 06:41:50'),
(4,'STOCK_RECEIPT','PN-NVL-20261205-9A37DF',NULL,'RECEIVED','Kho',4,NULL,'2026-12-05 06:41:50'),
(5,'RAW_MATERIAL_INBOUND','YCN-CHO-NHAP-001','WAITING_RECEIPT','RECEIVED','Kho',4,NULL,'2026-12-05 06:41:50'),
(6,'PURCHASE_ORDER','PO-20261205-B3A301',NULL,'PENDING','Mua hàng',6,NULL,'2026-12-05 06:43:58'),
(7,'PURCHASE_ORDER','PO-20261205-B3A301','PENDING','QC_INSPECTING','Kho',3,NULL,'2026-12-05 06:46:02'),
(8,'PURCHASE_ORDER','PO-20261205-B3A301','QC_INSPECTING','CANCELLED','Kho',3,'chưa đủ','2026-12-05 06:51:41'),
(9,'PURCHASE_ORDER','PO-20261205-3237CA',NULL,'PENDING','Mua hàng',6,NULL,'2026-12-05 06:54:52'),
(10,'PURCHASE_ORDER','PO-20261205-3237CA','PENDING','QC_INSPECTING','Kho',3,NULL,'2026-12-05 06:55:45'),
(11,'PURCHASE_ORDER','PO-20261205-3237CA','QC_INSPECTING','APPROVED_FOR_RECEIPT','Kho',3,NULL,'2026-12-05 06:57:26'),
(12,'STOCK_RECEIPT','PN-NVL-20261205-DD72D7',NULL,'RECEIVED','Kho',4,NULL,'2026-12-05 06:58:37'),
(13,'RAW_MATERIAL_INBOUND','YCN-NL-20261205-2A51B1','WAITING_RECEIPT','RECEIVED','Kho',4,'Hoàn thành nhập kho, có ghi nhận chênh lệch thiếu.','2026-12-05 06:58:37'),
(14,'PURCHASE_ORDER','PO-20261205-57031D',NULL,'PENDING','Mua hàng',6,NULL,'2026-12-05 07:02:01'),
(15,'PURCHASE_ORDER','PO-20261205-57031D','PENDING','QC_INSPECTING','Kho',3,NULL,'2026-12-05 07:03:02'),
(16,'PURCHASE_ORDER','PO-20261205-4FE8E9',NULL,'PENDING','Mua hàng',6,NULL,'2026-12-05 07:06:58'),
(17,'PURCHASE_ORDER','PO-20261205-4FE8E9','PENDING','QC_INSPECTING','Kho',3,NULL,'2026-12-05 07:07:48'),
(18,'PURCHASE_ORDER','PO-20261205-4FE8E9','QC_INSPECTING','APPROVED_FOR_RECEIPT','Kho',3,NULL,'2026-12-05 07:23:27'),
(19,'INVENTORY_AUDIT','KK-20261205-CE6CB7',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-05 07:37:12'),
(20,'AUDIT_BATCH','DOT-KK-2027-Q2',NULL,'PLANNED','Ban Giám đốc',2,NULL,'2026-12-05 08:11:33'),
(21,'INVENTORY_AUDIT','KK-2026-11-05','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-05 08:22:17'),
(22,'INVENTORY_AUDIT','KK-20261205-CE6CB7','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',4,NULL,'2026-12-05 09:11:07'),
(23,'INVENTORY_AUDIT','KK-20261205-CE6CB7','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-05 09:11:18'),
(24,'INVENTORY_AUDIT','KK-20261205-CE6CB7','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-05 09:11:43'),
(25,'INVENTORY_AUDIT','KK-20261205-8E86C7',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-05 09:13:15'),
(26,'INVENTORY_AUDIT','KK-20261205-8E86C7','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',4,NULL,'2026-12-05 09:14:47'),
(27,'INVENTORY_AUDIT','KK-20261205-8E86C7','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-05 09:14:58'),
(28,'INVENTORY_AUDIT','KK-20261205-8E86C7','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-05 09:15:10'),
(29,'AUDIT_BATCH','DOT-KK-2026-Q4','IN_PROGRESS','COMPLETED','Ban Giám đốc',2,NULL,'2026-12-05 09:18:31'),
(30,'AUDIT_BATCH','DOT-KK-2026-DX1',NULL,'PLANNED','Ban Giám đốc',2,NULL,'2026-12-05 09:26:29'),
(31,'AUDIT_BATCH','DOT-KK-2026-DX1','PLANNED','IN_PROGRESS','Hệ thống',NULL,'Tự động bắt đầu theo ngày bắt đầu của đợt.','2026-12-05 09:26:29'),
(32,'INVENTORY_AUDIT','KK-20261205-40B611',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-05 09:27:23'),
(33,'INVENTORY_AUDIT','KK-20261205-40B611','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',4,NULL,'2026-12-05 09:30:02'),
(34,'INVENTORY_AUDIT','KK-20261205-40B611','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-05 09:30:19'),
(35,'INVENTORY_AUDIT','KK-20261205-40B611','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-05 09:30:53'),
(36,'AUDIT_BATCH','DOT-KK-2026-DX1','IN_PROGRESS','COMPLETED','Ban Giám đốc',2,NULL,'2026-12-05 09:31:38'),
(37,'AUDIT_BATCH','DOT-KK-2026-DX2',NULL,'PLANNED','Ban Giám đốc',2,NULL,'2026-12-05 09:42:30'),
(38,'AUDIT_BATCH','DOT-KK-2026-DX2','PLANNED','IN_PROGRESS','Hệ thống',NULL,'Tự động bắt đầu theo ngày bắt đầu của đợt.','2026-12-05 09:42:30'),
(39,'INVENTORY_AUDIT','KK-20261205-0558FB',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-05 09:43:24'),
(40,'INVENTORY_AUDIT','KK-20261205-DF8F88',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-05 09:48:36'),
(41,'INVENTORY_AUDIT','KK-20261205-DF8F88','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',4,NULL,'2026-12-05 10:14:32'),
(42,'INVENTORY_AUDIT','KK-20261205-0558FB','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',4,NULL,'2026-12-05 10:14:49'),
(43,'INVENTORY_AUDIT','KK-20261205-DF8F88','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-05 10:15:01'),
(44,'INVENTORY_AUDIT','KK-20261205-0558FB','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-05 10:15:06'),
(45,'INVENTORY_AUDIT','KK-20261205-DF8F88','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-05 10:15:22'),
(46,'INVENTORY_AUDIT','KK-20261205-0558FB','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-05 10:15:26'),
(47,'AUDIT_BATCH','DOT-KK-2026-DX2','IN_PROGRESS','COMPLETED','Ban Giám đốc',2,NULL,'2026-12-05 10:15:41'),
(48,'AUDIT_BATCH','DOT-KK-2026-Q3',NULL,'PLANNED','Ban Giám đốc',2,NULL,'2026-12-05 11:58:03'),
(49,'AUDIT_BATCH','DOT-KK-2026-Q3','PLANNED','IN_PROGRESS','Hệ thống',NULL,'Tự động bắt đầu theo ngày bắt đầu của đợt.','2026-12-05 11:58:03'),
(50,'INVENTORY_AUDIT','KK-20261205-3213B9',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-05 11:58:37'),
(51,'INVENTORY_AUDIT','KK-20261205-3213B9','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',4,NULL,'2026-12-05 12:10:09'),
(52,'INVENTORY_AUDIT','KK-20261205-B9FC32',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-05 12:13:04'),
(53,'PURCHASE_ORDER','PO-20261205-57031D','QC_INSPECTING','APPROVED_FOR_RECEIPT','Kho',3,NULL,'2026-12-05 17:27:43'),
(54,'PURCHASE_ORDER','PO-20261205-FEE7CF',NULL,'PENDING','Mua hàng',6,NULL,'2026-12-05 17:29:39'),
(55,'PURCHASE_ORDER','PO-20261205-FEE7CF','PENDING','QC_INSPECTING','Kho',3,NULL,'2026-12-05 17:30:23'),
(56,'PURCHASE_ORDER','PO-20261205-FEE7CF','QC_INSPECTING','APPROVED_FOR_RECEIPT','Kho',3,NULL,'2026-12-05 17:48:50'),
(57,'INVENTORY_AUDIT','KK-20261205-3213B9','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-06 03:51:52'),
(58,'INVENTORY_AUDIT','KK-20261205-3213B9','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-06 03:53:58'),
(59,'INVENTORY_AUDIT','KK-20261206-5AEC47',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-06 03:56:53'),
(60,'INVENTORY_AUDIT','KK-20261206-5AEC47','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',4,NULL,'2026-12-06 03:57:52'),
(61,'INVENTORY_AUDIT','KK-20261206-5AEC47','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-06 03:58:09'),
(62,'INVENTORY_AUDIT','KK-20261206-5AEC47','WAITING_DIRECTOR','REJECTED','Ban Giám đốc',2,'không có nguyên nhân','2026-12-06 03:58:34'),
(63,'INVENTORY_AUDIT','KK-20261206-786D7E',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-06 04:00:19'),
(64,'INVENTORY_AUDIT','KK-20261206-786D7E','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',4,NULL,'2026-12-06 04:00:54'),
(65,'INVENTORY_AUDIT','KK-20261206-786D7E','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-06 04:01:04'),
(66,'INVENTORY_AUDIT','KK-20261206-786D7E','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-06 04:05:05'),
(67,'INVENTORY_AUDIT','KK-20261205-B9FC32','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',4,NULL,'2026-12-06 04:05:25'),
(68,'INVENTORY_AUDIT','KK-20261205-B9FC32','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-06 04:05:43'),
(69,'INVENTORY_AUDIT','KK-20261205-B9FC32','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-06 04:05:54'),
(70,'INVENTORY_AUDIT','KK-20261206-700416',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-06 04:07:39'),
(71,'INVENTORY_AUDIT','KK-20261206-700416','IN_PROGRESS','WAITING_MANAGER','Ban kiểm kê',4,NULL,'2026-12-06 04:08:56'),
(72,'INVENTORY_AUDIT','KK-20261206-700416','WAITING_MANAGER','WAITING_DIRECTOR','Quản lý kho',3,NULL,'2026-12-06 04:09:06'),
(73,'INVENTORY_AUDIT','KK-20261206-700416','WAITING_DIRECTOR','APPROVED','Ban Giám đốc',2,NULL,'2026-12-06 04:09:51'),
(74,'MATERIAL_REQUEST','YCNL-20261206-B644FD9E1305',NULL,'PENDING','Xưởng sản xuất',11,NULL,'2026-12-06 08:18:00'),
(75,'MATERIAL_REQUEST','YCNL-20261206-B644FD9E1305','PENDING','APPROVED','Kho',3,NULL,'2026-12-06 08:18:59'),
(76,'STOCK_ISSUE','PX-20261206-FF74AA',NULL,'WAITING_APPROVAL','Kho',3,NULL,'2026-12-06 08:49:31'),
(77,'STOCK_ISSUE','PX-20261206-92AE93',NULL,'WAITING_APPROVAL','Kho',4,NULL,'2026-12-06 08:51:10'),
(78,'STOCK_ISSUE','PX-20261206-92AE93','WAITING_APPROVAL','ISSUED','Kho',3,NULL,'2026-12-06 08:51:48'),
(79,'MATERIAL_REQUEST','YCNL-20261206-6F0DB79E4574',NULL,'PENDING','Xưởng sản xuất',11,NULL,'2026-12-06 10:55:59'),
(80,'MATERIAL_REQUEST','YCNL-20261206-6F0DB79E4574','PENDING','APPROVED','Kho',3,NULL,'2026-12-06 10:56:54'),
(81,'STOCK_ISSUE','PX-20261206-15A38E',NULL,'WAITING_APPROVAL','Kho',4,NULL,'2026-12-06 10:58:01'),
(82,'MATERIAL_REQUEST','YCNL-20261206-6F0DB79E4574','APPROVED','FULFILLED','Kho',3,NULL,'2026-12-06 10:58:29'),
(83,'STOCK_ISSUE','PX-20261206-15A38E','WAITING_APPROVAL','ISSUED','Kho',3,NULL,'2026-12-06 10:58:29'),
(84,'MATERIAL_REQUEST','YCNL-20261206-E52B7396C5B6',NULL,'PENDING','Xưởng sản xuất',11,NULL,'2026-12-06 11:02:05'),
(85,'INVENTORY_AUDIT','KK-20261206-0B2FF2',NULL,'IN_PROGRESS','Kho',3,NULL,'2026-12-06 11:10:56'),
(86,'SALES_ORDER','SO-20261206-A94A28',NULL,'PENDING','Bán hàng',9,NULL,'2026-12-06 14:31:39'),
(87,'SALES_ORDER','SO-20261206-A94A28','PENDING','APPROVED','Kho',3,NULL,'2026-12-06 14:32:11'),
(88,'PURCHASE_ORDER','PO-20261206-2A9292',NULL,'PENDING','Mua hàng',6,NULL,'2026-12-06 14:32:59'),
(89,'PURCHASE_ORDER','PO-20261206-2A9292','PENDING','QC_INSPECTING','Kho',3,NULL,'2026-12-06 14:33:58'),
(90,'PURCHASE_ORDER','PO-20261206-2A9292','QC_INSPECTING','APPROVED_FOR_RECEIPT','Kho',3,NULL,'2026-12-06 14:35:42');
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
(1,'admin','Quản trị hệ thống','Toàn quyền cấu hình, quản lý tài khoản và phân quyền','2026-12-05 02:54:14'),
(2,'director','Ban Giám đốc','Xem Dashboard, báo cáo KPI, phê duyệt biên bản kiểm kê cân bằng kho','2026-12-05 02:54:14'),
(3,'manager','Quản lý kho','Phê duyệt yêu cầu nhập/xuất/chuyển kho, chỉ định kho, xác minh kiểm kê','2026-12-05 02:54:14'),
(4,'staff','Nhân viên kho','Thực thi nhập/xuất kho, xếp kệ, quét mã vạch, kiểm đếm thực tế','2026-12-05 02:54:14'),
(5,'qc','QA/QC Chất lượng','Kiểm tra chất lượng nguyên liệu nhập, thành phẩm xưởng, hàng lỗi/trả về','2026-12-05 02:54:14'),
(6,'procurement','Bộ phận Mua hàng','Quản lý Nhà cung cấp, tạo Đơn mua hàng (PO) và yêu cầu nhập nguyên liệu','2026-12-05 02:54:14'),
(7,'workshop','Xưởng sản xuất','Lập yêu cầu nhận nguyên liệu và yêu cầu nhập thành phẩm','2026-12-05 02:54:14'),
(8,'planning','Lập kế hoạch','Theo dõi tồn kho, lập kế hoạch sản xuất','2026-12-05 02:54:14'),
(9,'sales','Bộ phận Bán hàng','Quản lý khách hàng, tạo đơn hàng bán thành phẩm','2026-12-05 02:54:14');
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
  CONSTRAINT `sales_order_inventory_reservations_ibfk_2` FOREIGN KEY (`inventory_id`) REFERENCES `inventory` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_order_inventory_reservations`
--

LOCK TABLES `sales_order_inventory_reservations` WRITE;
/*!40000 ALTER TABLE `sales_order_inventory_reservations` DISABLE KEYS */;
INSERT INTO `sales_order_inventory_reservations` VALUES
(1,1,6,120.000,0.000,'2026-12-05 02:54:15'),
(2,2,6,562.000,0.000,'2026-12-06 14:32:11');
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
(1,1,5,120,0,120000.00),
(2,2,5,5000,0,120000.00),
(3,2,12,1000,0,138000.00);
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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_orders`
--

LOCK TABLES `sales_orders` WRITE;
/*!40000 ALTER TABLE `sales_orders` DISABLE KEYS */;
INSERT INTO `sales_orders` VALUES
(1,'DH-2026-12-001',1,9,'2026-12-01','2026-12-05','APPROVED',6,3,'2026-12-05 09:54:15',14400000.00,'Đơn hàng giao nhà phân phối miền Nam - đã chỉ định kho KTP-01','2026-12-05 02:54:15'),
(2,'SO-20261206-A94A28',1,9,'2026-12-06','2026-12-18','APPROVED',6,3,'2026-12-06 21:32:11',738000000.00,NULL,'2026-12-06 14:31:39');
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
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_issue_items`
--

LOCK TABLES `stock_issue_items` WRITE;
/*!40000 ALTER TABLE `stock_issue_items` DISABLE KEYS */;
INSERT INTO `stock_issue_items` VALUES
(1,1,NULL,2,3,4,5.000,0.000),
(2,2,NULL,1,1,1,50.000,50.000),
(3,3,NULL,1,24,17,350.000,350.000),
(4,3,NULL,2,3,4,35.000,35.000),
(5,3,NULL,3,26,26,8.000,8.000);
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
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_issues`
--

LOCK TABLES `stock_issues` WRITE;
/*!40000 ALTER TABLE `stock_issues` DISABLE KEYS */;
INSERT INTO `stock_issues` VALUES
(1,'PX-20261206-FF74AA','TO_WORKSHOP','YCNL-20261206-B644FD9E1305',2,3,NULL,NULL,NULL,'WAITING_APPROVAL',NULL,'Phân bổ FEFO tại KNL-02; có thể lập phiếu tiếp theo từ kho khác để đáp ứng phần còn lại.','2026-12-06 08:49:31'),
(2,'PX-20261206-92AE93','TO_WORKSHOP','YCNL-20261206-B644FD9E1305',1,4,3,NULL,NULL,'ISSUED','2026-12-06 15:51:48','Phân bổ FEFO tại KNL-01; có thể lập phiếu tiếp theo từ kho khác để đáp ứng phần còn lại.','2026-12-06 08:51:10'),
(3,'PX-20261206-15A38E','TO_WORKSHOP','YCNL-20261206-6F0DB79E4574',2,4,3,NULL,NULL,'ISSUED','2026-12-06 17:58:29','Xuất theo điều phối của Quản lý kho tại KNL-02 (FEFO).','2026-12-06 10:58:01');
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
) ENGINE=InnoDB AUTO_INCREMENT=87 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_movements`
--

LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
INSERT INTO `stock_movements` VALUES
(1,'RECEIPT',1,3,1,13,500.000,0.000,500.000,'STOCK_RECEIPT',2,'PN-NVL-20261205-A4B9AC',4,'','2026-12-05 06:38:56'),
(2,'RECEIPT',1,3,1,13,300.000,500.000,800.000,'STOCK_RECEIPT',3,'PN-NVL-20261205-9A37DF',4,'','2026-12-05 06:41:50'),
(3,'RECEIPT',1,3,10,17,5000.000,0.000,5000.000,'STOCK_RECEIPT',4,'PN-NVL-20261205-DD72D7',4,'','2026-12-05 06:58:37'),
(4,'ADJUSTMENT',1,1,1,1,-2.000,2319.000,2317.000,'INVENTORY_AUDIT',1,'KK-2026-11-05',2,'Hao hụt cân đối chiếu đường khi cấp pha chế.','2026-12-05 08:22:17'),
(5,'ADJUSTMENT',2,4,7,8,-20.000,120.000,100.000,'INVENTORY_AUDIT',2,'KK-20261205-CE6CB7',2,NULL,'2026-12-05 09:11:43'),
(6,'ADJUSTMENT',4,7,9,10,-1000.000,5000.000,4000.000,'INVENTORY_AUDIT',4,'KK-20261205-40B611',2,NULL,'2026-12-05 09:30:53'),
(7,'ADJUSTMENT',4,7,4,5,-17500.000,18000.000,500.000,'INVENTORY_AUDIT',6,'KK-20261205-DF8F88',2,NULL,'2026-12-05 10:15:22'),
(8,'ADJUSTMENT',5,9,10,11,-4600.000,5000.000,400.000,'INVENTORY_AUDIT',5,'KK-20261205-0558FB',2,NULL,'2026-12-05 10:15:26'),
(9,'ADJUSTMENT',5,9,11,12,-1300.000,2000.000,700.000,'INVENTORY_AUDIT',5,'KK-20261205-0558FB',2,NULL,'2026-12-05 10:15:26'),
(10,'ADJUSTMENT',1,1,1,1,-2217.000,2317.000,100.000,'INVENTORY_AUDIT',7,'KK-20261205-3213B9',2,NULL,'2026-12-06 03:53:58'),
(11,'ADJUSTMENT',1,2,1,2,-2295.000,2795.000,500.000,'INVENTORY_AUDIT',7,'KK-20261205-3213B9',2,NULL,'2026-12-06 03:53:58'),
(12,'ADJUSTMENT',1,1,6,7,300.000,600.000,900.000,'INVENTORY_AUDIT',7,'KK-20261205-3213B9',2,NULL,'2026-12-06 03:53:58'),
(13,'ADJUSTMENT',1,3,1,13,4200.000,800.000,5000.000,'INVENTORY_AUDIT',7,'KK-20261205-3213B9',2,NULL,'2026-12-06 03:53:58'),
(14,'ADJUSTMENT',1,3,10,17,-4000.000,5000.000,1000.000,'INVENTORY_AUDIT',7,'KK-20261205-3213B9',2,NULL,'2026-12-06 03:53:58'),
(15,'ADJUSTMENT',3,6,3,4,964.000,36.000,1000.000,'INVENTORY_AUDIT',10,'KK-20261206-786D7E',2,NULL,'2026-12-06 04:05:05'),
(16,'ADJUSTMENT',3,6,8,9,198.000,302.000,500.000,'INVENTORY_AUDIT',10,'KK-20261206-786D7E',2,NULL,'2026-12-06 04:05:05'),
(17,'ADJUSTMENT',2,4,2,3,4760.000,240.000,5000.000,'INVENTORY_AUDIT',8,'KK-20261205-B9FC32',2,NULL,'2026-12-06 04:05:54'),
(18,'ADJUSTMENT',2,4,7,8,900.000,100.000,1000.000,'INVENTORY_AUDIT',8,'KK-20261205-B9FC32',2,NULL,'2026-12-06 04:05:54'),
(19,'ADJUSTMENT',3,6,3,4,4000.000,1000.000,5000.000,'INVENTORY_AUDIT',11,'KK-20261206-700416',2,NULL,'2026-12-06 04:09:51'),
(20,'ISSUE',1,1,1,1,-50.000,100.000,50.000,'STOCK_ISSUE',2,'PX-20261206-92AE93',3,'Phân bổ FEFO tại KNL-01; có thể lập phiếu tiếp theo từ kho khác để đáp ứng phần còn lại.','2026-12-06 08:51:48'),
(21,'ADJUSTMENT',2,17,1,24,1000.000,0.000,1000.000,'DEMO_SEED',15,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(22,'ADJUSTMENT',3,18,1,24,1000.000,0.000,1000.000,'DEMO_SEED',16,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(23,'ADJUSTMENT',4,19,1,24,1000.000,0.000,1000.000,'DEMO_SEED',17,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(24,'ADJUSTMENT',5,20,1,24,1000.000,0.000,1000.000,'DEMO_SEED',18,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(25,'ADJUSTMENT',1,21,2,25,1000.000,0.000,1000.000,'DEMO_SEED',19,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(26,'ADJUSTMENT',3,22,2,25,1000.000,0.000,1000.000,'DEMO_SEED',20,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(27,'ADJUSTMENT',4,23,2,25,1000.000,0.000,1000.000,'DEMO_SEED',21,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(28,'ADJUSTMENT',5,24,2,25,1000.000,0.000,1000.000,'DEMO_SEED',22,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(29,'ADJUSTMENT',1,25,3,26,50.000,0.000,50.000,'DEMO_SEED',23,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(30,'ADJUSTMENT',2,26,3,26,50.000,0.000,50.000,'DEMO_SEED',24,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(31,'ADJUSTMENT',4,27,3,26,50.000,0.000,50.000,'DEMO_SEED',25,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(32,'ADJUSTMENT',5,28,3,26,50.000,0.000,50.000,'DEMO_SEED',26,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(33,'ADJUSTMENT',1,29,4,27,10000.000,0.000,10000.000,'DEMO_SEED',27,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(34,'ADJUSTMENT',2,30,4,27,10000.000,0.000,10000.000,'DEMO_SEED',28,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(35,'ADJUSTMENT',3,31,4,27,10000.000,0.000,10000.000,'DEMO_SEED',29,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(36,'ADJUSTMENT',4,32,4,27,9500.000,0.000,9500.000,'DEMO_SEED',30,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(37,'ADJUSTMENT',5,33,4,27,10000.000,0.000,10000.000,'DEMO_SEED',31,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(38,'ADJUSTMENT',1,34,6,28,100.000,0.000,100.000,'DEMO_SEED',32,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(39,'ADJUSTMENT',2,35,6,28,1000.000,0.000,1000.000,'DEMO_SEED',33,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(40,'ADJUSTMENT',3,36,6,28,1000.000,0.000,1000.000,'DEMO_SEED',34,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(41,'ADJUSTMENT',4,37,6,28,1000.000,0.000,1000.000,'DEMO_SEED',35,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(42,'ADJUSTMENT',5,38,6,28,1000.000,0.000,1000.000,'DEMO_SEED',36,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(43,'ADJUSTMENT',1,39,7,29,1000.000,0.000,1000.000,'DEMO_SEED',37,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(44,'ADJUSTMENT',3,40,7,29,1000.000,0.000,1000.000,'DEMO_SEED',38,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(45,'ADJUSTMENT',4,41,7,29,1000.000,0.000,1000.000,'DEMO_SEED',39,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(46,'ADJUSTMENT',5,42,7,29,1000.000,0.000,1000.000,'DEMO_SEED',40,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(47,'ADJUSTMENT',1,43,8,30,1000.000,0.000,1000.000,'DEMO_SEED',41,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(48,'ADJUSTMENT',2,44,8,30,1000.000,0.000,1000.000,'DEMO_SEED',42,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(49,'ADJUSTMENT',3,45,8,30,500.000,0.000,500.000,'DEMO_SEED',43,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(50,'ADJUSTMENT',4,46,8,30,1000.000,0.000,1000.000,'DEMO_SEED',44,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(51,'ADJUSTMENT',5,47,8,30,1000.000,0.000,1000.000,'DEMO_SEED',45,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(52,'ADJUSTMENT',1,48,9,31,10000.000,0.000,10000.000,'DEMO_SEED',46,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(53,'ADJUSTMENT',2,49,9,31,10000.000,0.000,10000.000,'DEMO_SEED',47,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(54,'ADJUSTMENT',3,50,9,31,10000.000,0.000,10000.000,'DEMO_SEED',48,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(55,'ADJUSTMENT',4,51,9,31,6000.000,0.000,6000.000,'DEMO_SEED',49,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(56,'ADJUSTMENT',5,52,9,31,10000.000,0.000,10000.000,'DEMO_SEED',50,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(57,'ADJUSTMENT',1,53,10,32,9000.000,0.000,9000.000,'DEMO_SEED',51,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(58,'ADJUSTMENT',2,54,10,32,10000.000,0.000,10000.000,'DEMO_SEED',52,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(59,'ADJUSTMENT',3,55,10,32,10000.000,0.000,10000.000,'DEMO_SEED',53,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(60,'ADJUSTMENT',4,56,10,32,10000.000,0.000,10000.000,'DEMO_SEED',54,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(61,'ADJUSTMENT',5,57,10,32,9600.000,0.000,9600.000,'DEMO_SEED',55,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(62,'ADJUSTMENT',1,58,11,33,10000.000,0.000,10000.000,'DEMO_SEED',56,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(63,'ADJUSTMENT',2,59,11,33,10000.000,0.000,10000.000,'DEMO_SEED',57,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(64,'ADJUSTMENT',3,60,11,33,10000.000,0.000,10000.000,'DEMO_SEED',58,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(65,'ADJUSTMENT',4,61,11,33,10000.000,0.000,10000.000,'DEMO_SEED',59,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(66,'ADJUSTMENT',5,62,11,33,9300.000,0.000,9300.000,'DEMO_SEED',60,'DEMO-NVL-20261206',NULL,'Bổ sung dữ liệu tồn kho mẫu phục vụ demo','2026-12-06 10:28:06'),
(84,'ISSUE',2,17,1,24,-350.000,1000.000,650.000,'STOCK_ISSUE',3,'PX-20261206-15A38E',3,'Xuất theo điều phối của Quản lý kho tại KNL-02 (FEFO).','2026-12-06 10:58:29'),
(85,'ISSUE',2,4,2,3,-35.000,5000.000,4965.000,'STOCK_ISSUE',3,'PX-20261206-15A38E',3,'Xuất theo điều phối của Quản lý kho tại KNL-02 (FEFO).','2026-12-06 10:58:29'),
(86,'ISSUE',2,26,3,26,-8.000,50.000,42.000,'STOCK_ISSUE',3,'PX-20261206-15A38E',3,'Xuất theo điều phối của Quản lý kho tại KNL-02 (FEFO).','2026-12-06 10:58:29');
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
  CONSTRAINT `stock_receipt_items_ibfk_4` FOREIGN KEY (`location_id`) REFERENCES `warehouse_locations` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_receipt_items`
--

LOCK TABLES `stock_receipt_items` WRITE;
/*!40000 ALTER TABLE `stock_receipt_items` DISABLE KEYS */;
INSERT INTO `stock_receipt_items` VALUES
(1,1,1,1,1,2000.000,22000.00),
(2,2,1,13,3,500.000,22000.00),
(3,3,1,13,3,300.000,22000.00),
(4,4,10,17,3,5000.000,5000.00);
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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_receipts`
--

LOCK TABLES `stock_receipts` WRITE;
/*!40000 ALTER TABLE `stock_receipts` DISABLE KEYS */;
INSERT INTO `stock_receipts` VALUES
(1,'PN-NVL-20261101-001','RAW_MATERIAL','PO-2026-11-001',1,1,4,3,'RECEIVED','2026-11-01 10:15:00','Phiếu nhập đường tinh luyện vào KNL-01','2026-12-05 02:54:15'),
(2,'PN-NVL-20261205-A4B9AC','RAW_MATERIAL','PO-CHO-NHAP-20261201-01',2,1,4,NULL,'RECEIVED','2026-12-05 13:38:56','','2026-12-05 06:38:56'),
(3,'PN-NVL-20261205-9A37DF','RAW_MATERIAL','PO-CHO-NHAP-20261201-01',2,1,4,NULL,'RECEIVED','2026-12-05 13:41:50','','2026-12-05 06:41:50'),
(4,'PN-NVL-20261205-DD72D7','RAW_MATERIAL','PO-20261205-3237CA',5,1,4,NULL,'RECEIVED','2026-12-05 13:58:37','','2026-12-05 06:58:37');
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
  `to_location_id` int(11) NOT NULL,
  `quantity` decimal(18,3) NOT NULL,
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
  CONSTRAINT `stock_transfer_items_ibfk_5` FOREIGN KEY (`to_location_id`) REFERENCES `warehouse_locations` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_transfer_items`
--

LOCK TABLES `stock_transfer_items` WRITE;
/*!40000 ALTER TABLE `stock_transfer_items` DISABLE KEYS */;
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
  `to_warehouse_id` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `defective_return_id` int(11) DEFAULT NULL,
  `status` enum('PENDING','IN_TRANSIT','COMPLETED','REJECTED') DEFAULT 'PENDING',
  `transfer_date` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_transfers`
--

LOCK TABLES `stock_transfers` WRITE;
/*!40000 ALTER TABLE `stock_transfers` DISABLE KEYS */;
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
(1,'NCC-SUGAR','Nhà cung cấp Đường tinh luyện','Nguyễn Minh An','02837770001','sugar@example.com','Khu công nghiệp Biên Hòa, Đồng Nai','2026-12-05 02:54:14'),
(2,'NCC-INGREDIENT','Nhà cung cấp nguyên liệu đồ uống','Trần Thu Hà','02837770002','ingredient@example.com','Khu công nghiệp Tân Tạo, TP.HCM','2026-12-05 02:54:14'),
(3,'NCC-PACK','Nhà cung cấp bao bì thực phẩm','Lê Quốc Bảo','02837770003','packaging@example.com','Khu công nghiệp VSIP 1, Bình Dương','2026-12-05 02:54:14');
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
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,1,'NV26010001','TK260001','admin','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Vũ Quản Trị Hệ Thống','admin@factory.com','0901000001',NULL,NULL,1,'2026-12-06 11:12:39','2026-12-05 02:54:14'),
(2,2,'NV26020002','TK260002','giamdoc','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Trần Tổng Giám Đốc','director@factory.com','0901000002',NULL,NULL,1,'2026-12-06 20:53:19','2026-12-05 02:54:14'),
(3,3,'NV26030003','TK260003','quanlykho','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Lê Quản Lý Kho','warehouse.manager@factory.com','0901000003',NULL,NULL,1,'2026-12-06 21:34:51','2026-12-05 02:54:14'),
(4,4,'NV26040004','TK260004','thukho','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nguyễn Nhân Viên Thủ Kho','thukho@factory.com','0901000004',NULL,NULL,1,'2026-12-06 20:07:42','2026-12-05 02:54:14'),
(5,5,'NV26050005','TK260005','qaqc','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Phạm Kiểm Định QA/QC','qc@factory.com','0901000005',NULL,NULL,1,'2026-12-06 21:34:14','2026-12-05 02:54:14'),
(6,6,'NV26060006','TK260006','muahang','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Hoàng Nhân Viên Mua Hàng','procurement@factory.com','0901000006',NULL,NULL,1,'2026-12-06 21:32:28','2026-12-05 02:54:14'),
(7,7,'NV26070007','TK260007','xuong1','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Đặng Quản Đốc Xưởng 1','workshop@factory.com','0901000007',1,NULL,1,'2026-12-06 15:03:26','2026-12-05 02:54:14'),
(8,8,'NV26080008','TK260008','kehoach','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Bùi Kỹ Sư Kế Hoạch','planning@factory.com','0901000008',NULL,NULL,1,'2026-12-06 18:00:55','2026-12-05 02:54:14'),
(9,9,'NV26090009','TK260009','banhang','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Đỗ Chuyên Viên Bán Hàng','sales@factory.com','0901000009',NULL,NULL,1,'2026-12-06 21:30:54','2026-12-05 02:54:14'),
(10,4,'NV26040010','TK260010','nvtest01','$2y$10$Td1r6QQYBtvHzpEntzwJ8u7OQU.zIhHnnA8EkrZVYN5H50pJi6MGC','Nguyễn Văn An',NULL,NULL,NULL,NULL,1,'2026-12-06 11:25:35','2026-12-06 04:13:49'),
(11,7,'NV26070011','TK260011','xuong2','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Quản đốc phân xưởng 2',NULL,NULL,2,NULL,1,'2026-12-06 18:01:51','2026-12-06 08:11:01'),
(12,7,'NV26070012','TK260012','xuong3','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Quản đốc phân xưởng 3',NULL,NULL,3,NULL,1,NULL,'2026-12-06 08:11:01'),
(13,7,'NV26070013','TK260013','xuong4','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Quản đốc phân xưởng 4',NULL,NULL,4,NULL,1,'2026-12-06 17:28:52','2026-12-06 08:11:01'),
(14,7,'NV26070014','TK260014','xuong5','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Quản đốc phân xưởng 5',NULL,NULL,5,NULL,1,NULL,'2026-12-06 08:11:01'),
(18,4,'NV26040018','TK260018','knl01','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho nguyên liệu 01',NULL,NULL,NULL,1,1,'2026-12-06 20:53:57','2026-12-06 11:24:08'),
(19,4,'NV26040019','TK260019','knl02','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho nguyên liệu 02',NULL,NULL,NULL,2,1,NULL,'2026-12-06 11:24:08'),
(20,4,'NV26040020','TK260020','knl03','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho nguyên liệu 03',NULL,NULL,NULL,3,1,NULL,'2026-12-06 11:24:08'),
(21,4,'NV26040021','TK260021','knl04','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho nguyên liệu 04',NULL,NULL,NULL,4,1,NULL,'2026-12-06 11:24:08'),
(22,4,'NV26040022','TK260022','knl05','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho nguyên liệu 05',NULL,NULL,NULL,5,1,NULL,'2026-12-06 11:24:08'),
(23,4,'NV26040023','TK260023','ktp01','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho thành phẩm 01',NULL,NULL,NULL,6,1,'2026-12-06 21:11:03','2026-12-06 11:24:08'),
(24,4,'NV26040024','TK260024','ktp02','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho thành phẩm 02',NULL,NULL,NULL,7,1,NULL,'2026-12-06 11:24:08'),
(25,4,'NV26040025','TK260025','ktp03','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho thành phẩm 03',NULL,NULL,NULL,8,1,NULL,'2026-12-06 11:24:08'),
(26,4,'NV26040026','TK260026','ktp04','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho thành phẩm 04',NULL,NULL,NULL,9,1,NULL,'2026-12-06 11:24:08'),
(27,4,'NV26040027','TK260027','ktp05','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho thành phẩm 05',NULL,NULL,NULL,10,1,NULL,'2026-12-06 11:24:08'),
(28,4,'NV26040028','TK260028','khl01','$2y$10$lsHP/zsTkiYvxVFMHI.fF.zQ4.DLQpSisOsSChidNG9SavRVhsmUi','Nhân viên Kho Cách ly hàng lỗi & hàng trả về',NULL,NULL,NULL,11,1,'2026-12-06 21:58:59','2026-12-06 11:24:08');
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
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `warehouse_locations`
--

LOCK TABLES `warehouse_locations` WRITE;
/*!40000 ALTER TABLE `warehouse_locations` DISABLE KEYS */;
INSERT INTO `warehouse_locations` VALUES
(1,1,1,'KNL01-A-R01-S01-B01','A','R01','S01','B01',2000.00,1,1),
(2,1,1,'KNL01-A-R01-S01-B02','A','R01','S01','B02',2000.00,1,1),
(3,1,2,'KNL01-A-R01-S02-B01','A','R01','S02','B01',2000.00,1,1),
(4,2,3,'KNL02-A-R01-S01-B01','A','R01','S01','B01',1500.00,1,1),
(5,2,3,'KNL02-A-R01-S01-B02','A','R01','S01','B02',1500.00,0,1),
(6,3,4,'KNL03-A-R01-S01-B03','A','R01','S01','B03',1500.00,1,1),
(7,4,5,'KNL04-B-R01-S01-B01','B','R01','S01','B01',2500.00,1,1),
(8,4,5,'KNL04-B-R01-S01-B02','B','R01','S01','B02',2500.00,0,1),
(9,5,6,'KNL05-B-R01-S01-B01','B','R01','S01','B01',2000.00,1,1),
(10,6,7,'KTP01-B-R05-S01-B01','B','R05','S01','B01',3000.00,1,1),
(11,6,7,'KTP01-B-R05-S01-B02','B','R05','S01','B02',3000.00,0,1),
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
(62,5,6,'KNL05-D-R01-S01-B11','D','R01','S01','B11',2000.00,1,1);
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
(1,1,'ZONE-A1','Khu lưu trữ nguyên liệu ZONE-A1'),
(2,1,'ZONE-A2','Khu lưu trữ nguyên liệu ZONE-A2'),
(3,2,'ZONE-A3','Khu lưu trữ nguyên liệu ZONE-A3'),
(4,3,'ZONE-A4','Khu lưu trữ nguyên liệu ZONE-A4'),
(5,4,'ZONE-B1','Khu lưu trữ nguyên liệu ZONE-B1'),
(6,5,'ZONE-B2','Khu lưu trữ nguyên liệu ZONE-B2'),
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
(1,'KNL-01','Kho nguyên liệu 01','RAW_MATERIAL',2500.00,3,'Khu vực kho nguyên liệu 01','ACTIVE',0,'2026-12-05 02:54:14'),
(2,'KNL-02','Kho nguyên liệu 02','RAW_MATERIAL',1800.00,3,'Khu vực kho nguyên liệu 02','ACTIVE',1,'2026-12-05 02:54:14'),
(3,'KNL-03','Kho nguyên liệu 03','RAW_MATERIAL',800.00,3,'Khu vực kho nguyên liệu 03','ACTIVE',0,'2026-12-05 02:54:14'),
(4,'KNL-04','Kho nguyên liệu 04','RAW_MATERIAL',3000.00,3,'Khu vực kho nguyên liệu 04','ACTIVE',0,'2026-12-05 02:54:14'),
(5,'KNL-05','Kho nguyên liệu 05','RAW_MATERIAL',2000.00,3,'Khu vực kho nguyên liệu 05','ACTIVE',0,'2026-12-05 02:54:14'),
(6,'KTP-01','Kho thành phẩm 01','FINISHED_GOODS',3500.00,3,'Khu vực kho thành phẩm 01','ACTIVE',0,'2026-12-05 02:54:14'),
(7,'KTP-02','Kho thành phẩm 02','FINISHED_GOODS',4000.00,3,'Khu vực kho thành phẩm 02','ACTIVE',0,'2026-12-05 02:54:14'),
(8,'KTP-03','Kho thành phẩm 03','FINISHED_GOODS',3000.00,3,'Khu vực kho thành phẩm 03','ACTIVE',0,'2026-12-05 02:54:14'),
(9,'KTP-04','Kho thành phẩm 04','FINISHED_GOODS',900.00,3,'Khu vực kho thành phẩm 04','ACTIVE',0,'2026-12-05 02:54:14'),
(10,'KTP-05','Kho thành phẩm 05','FINISHED_GOODS',2800.00,3,'Khu vực kho thành phẩm 05','ACTIVE',0,'2026-12-05 02:54:14'),
(11,'KHL-01','Kho Cách ly hàng lỗi & hàng trả về','DEFECTIVE_RETURN',1500.00,3,'Khu cách ly chờ QA/QC xử lý','ACTIVE',0,'2026-12-05 02:54:14');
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

-- Dump completed on 2026-12-07  5:58:06
