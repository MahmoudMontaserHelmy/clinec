-- MariaDB dump 10.19  Distrib 10.4.27-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: clinic_management
-- ------------------------------------------------------
-- Server version	10.4.27-MariaDB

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
-- Table structure for table `appointments`
--

DROP TABLE IF EXISTS `appointments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `appointments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint(20) unsigned NOT NULL,
  `appointment_code` varchar(40) NOT NULL,
  `patient_id` bigint(20) unsigned NOT NULL,
  `doctor_id` bigint(20) unsigned NOT NULL,
  `service_id` bigint(20) unsigned DEFAULT NULL,
  `visit_type` enum('examination','consultation','followup') NOT NULL DEFAULT 'examination',
  `booking_mode` enum('scheduled','walk_in') NOT NULL DEFAULT 'scheduled',
  `queue_date` date NOT NULL,
  `queue_number` int(10) unsigned NOT NULL,
  `scheduled_at` datetime DEFAULT NULL,
  `status` enum('booked','waiting','vitals_ready','in_consultation','completed','cancelled','no_show') NOT NULL DEFAULT 'booked',
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `arrived_at` timestamp NULL DEFAULT NULL,
  `vitals_at` timestamp NULL DEFAULT NULL,
  `called_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancel_reason` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_doctor_daily_queue` (`doctor_id`,`queue_date`,`queue_number`),
  UNIQUE KEY `appointments_appointment_code_unique` (`appointment_code`),
  KEY `appointments_service_id_foreign` (`service_id`),
  KEY `appointments_created_by_foreign` (`created_by`),
  KEY `idx_appt_doctor_queue` (`clinic_id`,`doctor_id`,`queue_date`,`status`,`queue_number`),
  KEY `idx_appt_slot_conflict` (`doctor_id`,`scheduled_at`,`status`),
  KEY `idx_appt_patient` (`patient_id`,`queue_date`),
  CONSTRAINT `appointments_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`),
  CONSTRAINT `appointments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `appointments_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`),
  CONSTRAINT `appointments_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
  CONSTRAINT `appointments_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `appointments`
--

LOCK TABLES `appointments` WRITE;
/*!40000 ALTER TABLE `appointments` DISABLE KEYS */;
INSERT INTO `appointments` VALUES (1,1,'APT-20261206-5982',5,2,1,'examination','scheduled','2026-12-06',1,'2026-12-06 20:36:00','completed',300.00,'2026-12-06 18:34:52',NULL,'2026-12-06 18:42:54','2026-12-06 18:43:26',NULL,NULL,NULL,6,'2026-12-06 18:34:45','2026-12-06 18:43:26'),(2,1,'APT-20261206-8632',6,1,NULL,'examination','walk_in','2026-12-06',1,'2026-12-06 20:40:47','cancelled',300.00,'2026-12-06 18:40:47',NULL,NULL,NULL,'2026-12-06 18:41:10',NULL,NULL,6,'2026-12-06 18:40:47','2026-12-06 18:41:10'),(3,1,'APT-20261206-2710',6,2,NULL,'examination','scheduled','2026-12-06',2,'2026-12-06 21:11:00','completed',250.00,'2026-12-06 18:42:38',NULL,'2026-12-06 18:48:59','2026-12-06 18:49:20',NULL,NULL,NULL,6,'2026-12-06 18:42:17','2026-12-06 18:49:20');
/*!40000 ALTER TABLE `appointments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(80) NOT NULL,
  `auditable_type` varchar(100) NOT NULL,
  `auditable_id` bigint(20) unsigned DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `audit_logs_clinic_id_foreign` (`clinic_id`),
  KEY `idx_audit_entity` (`auditable_type`,`auditable_id`,`created_at`),
  KEY `idx_audit_user` (`user_id`,`created_at`),
  CONSTRAINT `audit_logs_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,1,1,'user.login','User',1,NULL,'{\"role\":\"admin\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-06 18:29:28'),(2,1,1,'user.logout','User',1,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-06 18:31:35'),(3,1,3,'user.login','User',3,NULL,'{\"role\":\"doctor\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 18:32:59'),(4,1,6,'user.login','User',6,NULL,'{\"role\":\"reception\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-06 18:33:14'),(5,1,6,'patient.create','Patient',5,NULL,'{\"patient_code\":\"PT-1005\",\"full_name\":\"\\u0645\\u0646\\u062a\\u0635\\u0631 \\u062d\\u0644\\u0645\\u0649\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-06 18:34:00'),(6,1,6,'patient.view','Patient',5,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-06 18:34:01'),(7,1,6,'appointment.create','Appointment',1,NULL,'{\"patient_id\":5,\"doctor_id\":2,\"queue_number\":1,\"booking_mode\":\"scheduled\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-06 18:34:45'),(8,1,6,'appointment.arrived','Appointment',1,'{\"status\":\"booked\"}','{\"status\":\"waiting\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-06 18:34:53'),(9,1,6,'patient.create','Patient',6,NULL,'{\"patient_code\":\"PT-1006\",\"full_name\":\"\\u0634\\u0639\\u0628\\u0627\\u0646 \\u0639\\u0644\\u0649\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-06 18:38:49'),(10,1,6,'patient.view','Patient',6,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-06 18:38:50'),(11,1,6,'appointment.create','Appointment',2,NULL,'{\"patient_id\":6,\"doctor_id\":1,\"queue_number\":1,\"booking_mode\":\"walk_in\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-06 18:40:48'),(12,1,6,'appointment.cancel','Appointment',2,'{\"status\":\"waiting\"}','{\"status\":\"cancelled\",\"reason\":null}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-06 18:41:10'),(13,1,6,'appointment.create','Appointment',3,NULL,'{\"patient_id\":6,\"doctor_id\":2,\"queue_number\":2,\"booking_mode\":\"scheduled\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-06 18:42:19'),(14,1,6,'appointment.arrived','Appointment',3,'{\"status\":\"booked\"}','{\"status\":\"waiting\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-06 18:42:38'),(15,1,3,'appointment.call_in','Appointment',1,NULL,'{\"visit_id\":1}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 18:42:54'),(16,1,3,'visit.complete','Visit',1,'{\"status\":\"open\"}','{\"status\":\"completed\",\"next_appointment_id\":3}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 18:43:26'),(17,1,1,'user.login','User',1,NULL,'{\"role\":\"admin\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 18:47:02'),(18,1,1,'settings.update','ClinicSetting',1,NULL,'{\"nurse_escalation_seconds\":\"2\",\"max_escalation_attempts\":\"3\",\"default_slot_minutes\":\"20\",\"max_file_size_mb\":\"10\",\"archive_after_days\":\"365\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 18:48:22'),(19,1,3,'appointment.call_in','Appointment',3,NULL,'{\"visit_id\":2}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 18:48:59'),(20,1,3,'visit.complete','Visit',2,'{\"status\":\"open\"}','{\"status\":\"completed\",\"next_appointment_id\":null}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 18:49:20'),(21,1,3,'patient.view','Patient',6,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 18:52:48'),(22,1,3,'patient.view','Patient',6,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 18:53:19'),(23,1,6,'invoice.create','Invoice',1,NULL,'{\"total_amount\":\"300.00\",\"patient_id\":5}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-06 18:59:44'),(24,1,6,'payment.record','Payment',1,NULL,'{\"invoice_id\":1,\"amount\":300,\"method\":\"cash\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-06 18:59:47'),(25,1,1,'user.login','User',1,NULL,'{\"role\":\"admin\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-07 11:41:46'),(26,1,6,'user.logout','User',6,NULL,NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-07 11:42:37'),(27,1,4,'user.login','User',4,NULL,'{\"role\":\"nurse\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-07 11:42:47'),(28,1,4,'user.login','User',4,NULL,'{\"role\":\"nurse\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-07 14:23:56'),(29,1,1,'user.login','User',1,NULL,'{\"role\":\"admin\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-07 14:24:51'),(30,1,1,'settings.update','ClinicSetting',1,NULL,'{\"nurse_escalation_seconds\":\"4\",\"max_escalation_attempts\":\"3\",\"default_slot_minutes\":\"20\",\"max_file_size_mb\":\"10\",\"archive_after_days\":\"365\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-07 14:25:09');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clinic_settings`
--

DROP TABLE IF EXISTS `clinic_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `clinic_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint(20) unsigned NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_clinic_setting` (`clinic_id`,`setting_key`),
  CONSTRAINT `clinic_settings_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clinic_settings`
--

LOCK TABLES `clinic_settings` WRITE;
/*!40000 ALTER TABLE `clinic_settings` DISABLE KEYS */;
INSERT INTO `clinic_settings` VALUES (1,1,'nurse_escalation_seconds','4','مهلة إعادة تنبيه الممرض بالثواني بعد إنهاء الكشف','2026-12-06 17:56:56','2026-12-07 14:25:08'),(2,1,'max_escalation_attempts','3','الحد الأقصى لمرات إعادة التنبيه للممرض','2026-12-06 17:56:56','2026-12-07 14:25:09'),(3,1,'default_slot_minutes','20','المدة الافتراضية للكشف بالدقائق','2026-12-06 17:56:57','2026-12-07 14:25:09'),(4,1,'max_file_size_mb','10','الحد الأقصى لحجم الملف الطبي بالميجابايت','2026-12-06 17:56:57','2026-12-07 14:25:09'),(5,1,'archive_after_days','365','عدد الأيام قبل أرشفة الملفات القديمة','2026-12-06 17:56:57','2026-12-07 14:25:09');
/*!40000 ALTER TABLE `clinic_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clinics`
--

DROP TABLE IF EXISTS `clinics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `clinics` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `code` varchar(30) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clinics_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clinics`
--

LOCK TABLES `clinics` WRITE;
/*!40000 ALTER TABLE `clinics` DISABLE KEYS */;
INSERT INTO `clinics` VALUES (1,'عيادة الشفاء التخصصية','SHIFA-01','01000000001','القاهرة - مدينة نصر - شارع عباس العقاد',1,'2026-12-06 17:56:56','2026-12-06 17:56:56');
/*!40000 ALTER TABLE `clinics` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `daily_closures`
--

DROP TABLE IF EXISTS `daily_closures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `daily_closures` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint(20) unsigned NOT NULL,
  `closure_date` date NOT NULL,
  `total_cash` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_card` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_transfer` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_revenue` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_expenses` decimal(10,2) NOT NULL DEFAULT 0.00,
  `net_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `closed_by` bigint(20) unsigned NOT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `closed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_clinic_closure_date` (`clinic_id`,`closure_date`),
  KEY `daily_closures_closed_by_foreign` (`closed_by`),
  CONSTRAINT `daily_closures_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`),
  CONSTRAINT `daily_closures_closed_by_foreign` FOREIGN KEY (`closed_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `daily_closures`
--

LOCK TABLES `daily_closures` WRITE;
/*!40000 ALTER TABLE `daily_closures` DISABLE KEYS */;
/*!40000 ALTER TABLE `daily_closures` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `doctors`
--

DROP TABLE IF EXISTS `doctors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `doctors` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `specialty` varchar(120) NOT NULL,
  `room_number` varchar(30) DEFAULT NULL,
  `consultation_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `followup_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `consultation_slot_minutes` smallint(5) unsigned NOT NULL DEFAULT 20,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `doctors_user_id_unique` (`user_id`),
  KEY `idx_doctors_clinic` (`clinic_id`,`is_available`),
  CONSTRAINT `doctors_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`),
  CONSTRAINT `doctors_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `doctors`
--

LOCK TABLES `doctors` WRITE;
/*!40000 ALTER TABLE `doctors` DISABLE KEYS */;
INSERT INTO `doctors` VALUES (1,1,2,'باطنة وقلب','غرفة 1',300.00,100.00,20,1,'2026-12-06 17:56:57','2026-12-06 17:56:57'),(2,1,3,'طب الأطفال','غرفة 2',250.00,100.00,20,1,'2026-12-06 17:56:57','2026-12-06 17:56:57');
/*!40000 ALTER TABLE `doctors` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(191) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoice_items`
--

DROP TABLE IF EXISTS `invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoice_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint(20) unsigned NOT NULL,
  `service_id` bigint(20) unsigned DEFAULT NULL,
  `description` varchar(200) NOT NULL,
  `quantity` smallint(5) unsigned NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `invoice_items_invoice_id_foreign` (`invoice_id`),
  KEY `invoice_items_service_id_foreign` (`service_id`),
  CONSTRAINT `invoice_items_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `invoice_items_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_items`
--

LOCK TABLES `invoice_items` WRITE;
/*!40000 ALTER TABLE `invoice_items` DISABLE KEYS */;
INSERT INTO `invoice_items` VALUES (1,1,1,'كشف جديد',1,300.00,300.00);
/*!40000 ALTER TABLE `invoice_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint(20) unsigned NOT NULL,
  `invoice_number` varchar(40) NOT NULL,
  `appointment_id` bigint(20) unsigned DEFAULT NULL,
  `patient_id` bigint(20) unsigned NOT NULL,
  `doctor_id` bigint(20) unsigned NOT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `balance_due` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('unpaid','partial','paid','refunded','void') NOT NULL DEFAULT 'unpaid',
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoices_invoice_number_unique` (`invoice_number`),
  KEY `invoices_appointment_id_foreign` (`appointment_id`),
  KEY `invoices_created_by_foreign` (`created_by`),
  KEY `idx_inv_status_date` (`clinic_id`,`status`,`created_at`),
  KEY `idx_inv_doctor_date` (`doctor_id`,`created_at`),
  KEY `idx_inv_patient` (`patient_id`),
  CONSTRAINT `invoices_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invoices_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`),
  CONSTRAINT `invoices_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `invoices_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`),
  CONSTRAINT `invoices_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES (1,1,'INV-20261206-4707',1,5,2,300.00,0.00,300.00,300.00,0.00,'paid',6,'2026-12-06 18:59:44','2026-12-06 18:59:47');
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(100) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lab_radiology_requests`
--

DROP TABLE IF EXISTS `lab_radiology_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lab_radiology_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint(20) unsigned NOT NULL,
  `visit_id` bigint(20) unsigned NOT NULL,
  `patient_id` bigint(20) unsigned NOT NULL,
  `doctor_id` bigint(20) unsigned NOT NULL,
  `request_type` enum('radiology','lab') NOT NULL,
  `title` varchar(200) NOT NULL,
  `instructions` text DEFAULT NULL,
  `status` enum('requested','uploaded','reviewed') NOT NULL DEFAULT 'requested',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lab_radiology_requests_clinic_id_foreign` (`clinic_id`),
  KEY `lab_radiology_requests_doctor_id_foreign` (`doctor_id`),
  KEY `idx_req_visit` (`visit_id`,`status`),
  KEY `idx_req_patient` (`patient_id`,`created_at`),
  CONSTRAINT `lab_radiology_requests_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`),
  CONSTRAINT `lab_radiology_requests_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`),
  CONSTRAINT `lab_radiology_requests_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
  CONSTRAINT `lab_radiology_requests_visit_id_foreign` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lab_radiology_requests`
--

LOCK TABLES `lab_radiology_requests` WRITE;
/*!40000 ALTER TABLE `lab_radiology_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `lab_radiology_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `medical_files`
--

DROP TABLE IF EXISTS `medical_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `medical_files` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint(20) unsigned NOT NULL,
  `patient_id` bigint(20) unsigned NOT NULL,
  `visit_id` bigint(20) unsigned DEFAULT NULL,
  `request_id` bigint(20) unsigned DEFAULT NULL,
  `uploaded_by` bigint(20) unsigned NOT NULL,
  `category` enum('radiology','lab','report','prescription','other') NOT NULL DEFAULT 'other',
  `original_name` varchar(255) NOT NULL,
  `stored_path` varchar(500) NOT NULL,
  `storage_disk` varchar(50) NOT NULL DEFAULT 'private_medical',
  `mime_type` varchar(120) NOT NULL,
  `file_size_bytes` bigint(20) unsigned NOT NULL,
  `sha256_hash` char(64) NOT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `medical_files_clinic_id_foreign` (`clinic_id`),
  KEY `medical_files_request_id_foreign` (`request_id`),
  KEY `medical_files_uploaded_by_foreign` (`uploaded_by`),
  KEY `idx_files_patient_cat` (`patient_id`,`category`,`deleted_at`),
  KEY `idx_files_visit` (`visit_id`),
  CONSTRAINT `medical_files_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`),
  CONSTRAINT `medical_files_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
  CONSTRAINT `medical_files_request_id_foreign` FOREIGN KEY (`request_id`) REFERENCES `lab_radiology_requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `medical_files_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`),
  CONSTRAINT `medical_files_visit_id_foreign` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `medical_files`
--

LOCK TABLES `medical_files` WRITE;
/*!40000 ALTER TABLE `medical_files` DISABLE KEYS */;
/*!40000 ALTER TABLE `medical_files` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(191) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'2014_10_11_000000_create_clinics_table',1),(2,'2014_10_12_000000_create_users_table',1),(3,'2014_10_12_100000_create_password_resets_table',1),(4,'2019_08_19_000000_create_failed_jobs_table',1),(5,'2019_12_14_000001_create_personal_access_tokens_table',1),(6,'2026_01_01_000001_create_doctors_and_services_tables',1),(7,'2026_01_01_000002_create_patients_table',1),(8,'2026_01_01_000003_create_appointments_and_visits_tables',1),(9,'2026_01_01_000004_create_vital_signs_and_requests_tables',1),(10,'2026_01_01_000005_create_medical_files_table',1),(11,'2026_01_01_000006_create_billing_tables',1),(12,'2026_01_01_000007_create_notifications_and_escalations_tables',1),(13,'2026_01_01_000008_create_audit_logs_and_jobs_tables',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notification_escalations`
--

DROP TABLE IF EXISTS `notification_escalations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notification_escalations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint(20) unsigned NOT NULL,
  `completed_visit_id` bigint(20) unsigned NOT NULL,
  `next_appointment_id` bigint(20) unsigned NOT NULL,
  `status` enum('pending','acknowledged','cancelled','max_attempts_reached') NOT NULL DEFAULT 'pending',
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `max_attempts` tinyint(3) unsigned NOT NULL DEFAULT 3,
  `escalate_after_seconds` smallint(5) unsigned NOT NULL DEFAULT 120,
  `next_trigger_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `acknowledged_by` bigint(20) unsigned DEFAULT NULL,
  `acknowledged_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_escalations_completed_visit_id_unique` (`completed_visit_id`),
  KEY `notification_escalations_clinic_id_foreign` (`clinic_id`),
  KEY `notification_escalations_next_appointment_id_foreign` (`next_appointment_id`),
  KEY `notification_escalations_acknowledged_by_foreign` (`acknowledged_by`),
  KEY `idx_esc_pending` (`status`,`next_trigger_at`),
  CONSTRAINT `notification_escalations_acknowledged_by_foreign` FOREIGN KEY (`acknowledged_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `notification_escalations_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notification_escalations_completed_visit_id_foreign` FOREIGN KEY (`completed_visit_id`) REFERENCES `visits` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notification_escalations_next_appointment_id_foreign` FOREIGN KEY (`next_appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notification_escalations`
--

LOCK TABLES `notification_escalations` WRITE;
/*!40000 ALTER TABLE `notification_escalations` DISABLE KEYS */;
INSERT INTO `notification_escalations` VALUES (1,1,1,3,'cancelled',2,3,120,'2026-12-06 18:49:30',NULL,NULL,'2026-12-06 18:43:27');
/*!40000 ALTER TABLE `notification_escalations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `clinic_id` bigint(20) unsigned NOT NULL,
  `recipient_user_id` bigint(20) unsigned NOT NULL,
  `sender_user_id` bigint(20) unsigned DEFAULT NULL,
  `type` varchar(80) NOT NULL,
  `title` varchar(200) NOT NULL,
  `body` text NOT NULL,
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data`)),
  `action_url` varchar(255) DEFAULT NULL,
  `sound_type` varchar(50) NOT NULL DEFAULT 'default',
  `priority` enum('normal','high','urgent') NOT NULL DEFAULT 'normal',
  `idempotency_key` varchar(120) DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `acknowledged_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `notifications_idempotency_key_unique` (`idempotency_key`),
  KEY `notifications_sender_user_id_foreign` (`sender_user_id`),
  KEY `idx_notif_user_unread` (`recipient_user_id`,`read_at`,`created_at`),
  KEY `idx_notif_clinic_type` (`clinic_id`,`type`,`created_at`),
  CONSTRAINT `notifications_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notifications_recipient_user_id_foreign` FOREIGN KEY (`recipient_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notifications_sender_user_id_foreign` FOREIGN KEY (`sender_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES ('1672b7b5-d458-4e00-a384-871f1f07068c',1,5,3,'visit.ended.queue_empty','الكشف انتهى — لا يوجد مرضى في الانتظار','د. منى سالم: تم إنهاء الكشف، لا يوجد مرضى في قائمة الانتظار حالياً.','{\"completed_visit_id\":2,\"doctor_id\":2,\"doctor_name\":\"\\u062f. \\u0645\\u0646\\u0649 \\u0633\\u0627\\u0644\\u0645\",\"requires_ack\":false}','http://127.0.0.1:8000/nurse/dashboard','queue_empty','normal','visit-2-end-a4c0ec04-3183-4a61-96e7-b9331bc2e151:nurse:5',NULL,NULL,'2026-12-06 18:49:21'),('25fe262d-5807-4469-9717-71e7bad593d8',1,2,6,'appointment.cancelled','تم إلغاء حجز مريض','تم إلغاء حجز شعبان على (كشف) — دور #1','{\"appointment_id\":2,\"patient_id\":6,\"patient_name\":\"\\u0634\\u0639\\u0628\\u0627\\u0646 \\u0639\\u0644\\u0649\",\"visit_type\":\"examination\",\"visit_type_label\":\"\\u0643\\u0634\\u0641\",\"scheduled_at\":\"2026-12-06 20:40\",\"queue_number\":1,\"status\":\"cancelled\"}','http://127.0.0.1:8000/patients/6?appointment_id=2','urgent_cancel','high','appointment.cancelled:appt:2:v:1796582470',NULL,NULL,'2026-12-06 18:41:11'),('62bcacd4-b4b1-4ca1-8f54-c097196cc38f',1,3,6,'appointment.created','حجز مريض جديد','شعبان على — كشف — الميعاد: 21:11 — دور #2','{\"appointment_id\":3,\"patient_id\":6,\"patient_name\":\"\\u0634\\u0639\\u0628\\u0627\\u0646 \\u0639\\u0644\\u0649\",\"visit_type\":\"examination\",\"visit_type_label\":\"\\u0643\\u0634\\u0641\",\"scheduled_at\":\"2026-12-06 21:11\",\"queue_number\":2,\"status\":\"booked\"}','http://127.0.0.1:8000/patients/6?appointment_id=3','new_booking','normal','appointment.created:appt:3:v:1796582537',NULL,NULL,'2026-12-06 18:42:19'),('6bcdc817-5933-48b6-9a5e-caa15a60956d',1,4,NULL,'nurse.escalation_reminder','تذكير عاجل (#1): أدخل المريض التالي','د. منى سالم ينتظر دخول المريض: شعبان على (دور #2)','{\"escalation_id\":1,\"attempt\":1,\"next_appointment_id\":3,\"next_patient_name\":\"\\u0634\\u0639\\u0628\\u0627\\u0646 \\u0639\\u0644\\u0649\",\"next_queue_number\":2}','http://127.0.0.1:8000/nurse/dashboard','escalation_urgent','urgent','escalation:1:attempt:1:nurse:4',NULL,NULL,'2026-12-06 18:45:29'),('7b0683b4-2d36-4c58-adea-04d7f7abd7ed',1,4,3,'visit.ended.queue_empty','الكشف انتهى — لا يوجد مرضى في الانتظار','د. منى سالم: تم إنهاء الكشف، لا يوجد مرضى في قائمة الانتظار حالياً.','{\"completed_visit_id\":2,\"doctor_id\":2,\"doctor_name\":\"\\u062f. \\u0645\\u0646\\u0649 \\u0633\\u0627\\u0644\\u0645\",\"requires_ack\":false}','http://127.0.0.1:8000/nurse/dashboard','queue_empty','normal','visit-2-end-a4c0ec04-3183-4a61-96e7-b9331bc2e151:nurse:4',NULL,NULL,'2026-12-06 18:49:21'),('8084a914-4121-46cd-9d36-1930d818de9d',1,5,NULL,'nurse.escalation_reminder','تذكير عاجل (#1): أدخل المريض التالي','د. منى سالم ينتظر دخول المريض: شعبان على (دور #2)','{\"escalation_id\":1,\"attempt\":1,\"next_appointment_id\":3,\"next_patient_name\":\"\\u0634\\u0639\\u0628\\u0627\\u0646 \\u0639\\u0644\\u0649\",\"next_queue_number\":2}','http://127.0.0.1:8000/nurse/dashboard','escalation_urgent','urgent','escalation:1:attempt:1:nurse:5',NULL,NULL,'2026-12-06 18:45:29'),('8180ca15-65f2-4ab8-832a-ccc6c4ee75c3',1,4,NULL,'nurse.escalation_reminder','تذكير عاجل (#2): أدخل المريض التالي','د. منى سالم ينتظر دخول المريض: شعبان على (دور #2)','{\"escalation_id\":1,\"attempt\":2,\"next_appointment_id\":3,\"next_patient_name\":\"\\u0634\\u0639\\u0628\\u0627\\u0646 \\u0639\\u0644\\u0649\",\"next_queue_number\":2}','http://127.0.0.1:8000/nurse/dashboard','escalation_urgent','urgent','escalation:1:attempt:2:nurse:4',NULL,NULL,'2026-12-06 18:47:29'),('a8e1f03e-7405-43d2-a232-eaa23820b6d9',1,3,6,'patient.arrived','وصل مريض للعيادة','شعبان على وصل إلى صالة الانتظار (كشف) — دور #2','{\"appointment_id\":3,\"patient_id\":6,\"patient_name\":\"\\u0634\\u0639\\u0628\\u0627\\u0646 \\u0639\\u0644\\u0649\",\"visit_type\":\"examination\",\"visit_type_label\":\"\\u0643\\u0634\\u0641\",\"scheduled_at\":\"2026-12-06 21:11\",\"queue_number\":2,\"status\":\"waiting\"}','http://127.0.0.1:8000/patients/6?appointment_id=3','patient_arrived','normal','patient.arrived:appt:3:v:1796582558','2026-12-06 18:52:48',NULL,'2026-12-06 18:42:38'),('b0be4c75-3e60-4fd4-a345-002b0dbc9c88',1,5,NULL,'nurse.escalation_reminder','تذكير عاجل (#2): أدخل المريض التالي','د. منى سالم ينتظر دخول المريض: شعبان على (دور #2)','{\"escalation_id\":1,\"attempt\":2,\"next_appointment_id\":3,\"next_patient_name\":\"\\u0634\\u0639\\u0628\\u0627\\u0646 \\u0639\\u0644\\u0649\",\"next_queue_number\":2}','http://127.0.0.1:8000/nurse/dashboard','escalation_urgent','urgent','escalation:1:attempt:2:nurse:5',NULL,NULL,'2026-12-06 18:47:30'),('bd8b2dbb-ec51-4bd0-8b2e-495d7560ea6f',1,2,6,'appointment.created','حجز مريض جديد','شعبان على — كشف — الميعاد: 20:40 — دور #1','{\"appointment_id\":2,\"patient_id\":6,\"patient_name\":\"\\u0634\\u0639\\u0628\\u0627\\u0646 \\u0639\\u0644\\u0649\",\"visit_type\":\"examination\",\"visit_type_label\":\"\\u0643\\u0634\\u0641\",\"scheduled_at\":\"2026-12-06 20:40\",\"queue_number\":1,\"status\":\"waiting\"}','http://127.0.0.1:8000/patients/6?appointment_id=2','new_booking','normal','appointment.created:appt:2:v:1796582447',NULL,NULL,'2026-12-06 18:40:49'),('f5d89278-838a-4882-95d3-a818960815b8',1,3,6,'appointment.created','حجز مريض جديد','منتصر حلمى — كشف — الميعاد: 20:36 — دور #1','{\"appointment_id\":1,\"patient_id\":5,\"patient_name\":\"\\u0645\\u0646\\u062a\\u0635\\u0631 \\u062d\\u0644\\u0645\\u0649\",\"visit_type\":\"examination\",\"visit_type_label\":\"\\u0643\\u0634\\u0641\",\"scheduled_at\":\"2026-12-06 20:36\",\"queue_number\":1,\"status\":\"booked\"}','http://127.0.0.1:8000/patients/5?appointment_id=1','new_booking','normal','appointment.created:appt:1:v:1796582085',NULL,NULL,'2026-12-06 18:34:45'),('f8c8869b-b008-4e95-9d87-664951392d3b',1,4,3,'visit.ended.next_patient','الكشف انتهى — أدخل المريض التالي','د. منى سالم: الكشف انتهى، أدخل المريض التالي: شعبان على — دور رقم #2','{\"completed_visit_id\":1,\"doctor_id\":2,\"doctor_name\":\"\\u062f. \\u0645\\u0646\\u0649 \\u0633\\u0627\\u0644\\u0645\",\"next_appointment_id\":3,\"next_patient_id\":6,\"next_patient_name\":\"\\u0634\\u0639\\u0628\\u0627\\u0646 \\u0639\\u0644\\u0649\",\"next_queue_number\":2,\"requires_ack\":true,\"escalation_seconds\":120}','http://127.0.0.1:8000/nurse/dashboard','call_next','high','visit-1-end-9180c6af-d920-470f-bf85-50644ed9a4cf:nurse:4',NULL,NULL,'2026-12-06 18:43:27'),('f92f8b4f-9900-4c47-9e97-b982d582df87',1,3,6,'patient.arrived','وصل مريض للعيادة','منتصر حلمى وصل إلى صالة الانتظار (كشف) — دور #1','{\"appointment_id\":1,\"patient_id\":5,\"patient_name\":\"\\u0645\\u0646\\u062a\\u0635\\u0631 \\u062d\\u0644\\u0645\\u0649\",\"visit_type\":\"examination\",\"visit_type_label\":\"\\u0643\\u0634\\u0641\",\"scheduled_at\":\"2026-12-06 20:36\",\"queue_number\":1,\"status\":\"waiting\"}','http://127.0.0.1:8000/patients/5?appointment_id=1','patient_arrived','normal','patient.arrived:appt:1:v:1796582092',NULL,NULL,'2026-12-06 18:34:53'),('fe587419-de5b-443b-8d01-d8703bd92f0b',1,5,3,'visit.ended.next_patient','الكشف انتهى — أدخل المريض التالي','د. منى سالم: الكشف انتهى، أدخل المريض التالي: شعبان على — دور رقم #2','{\"completed_visit_id\":1,\"doctor_id\":2,\"doctor_name\":\"\\u062f. \\u0645\\u0646\\u0649 \\u0633\\u0627\\u0644\\u0645\",\"next_appointment_id\":3,\"next_patient_id\":6,\"next_patient_name\":\"\\u0634\\u0639\\u0628\\u0627\\u0646 \\u0639\\u0644\\u0649\",\"next_queue_number\":2,\"requires_ack\":true,\"escalation_seconds\":120}','http://127.0.0.1:8000/nurse/dashboard','call_next','high','visit-1-end-9180c6af-d920-470f-bf85-50644ed9a4cf:nurse:5',NULL,NULL,'2026-12-06 18:43:27');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_resets`
--

DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_resets` (
  `email` varchar(191) NOT NULL,
  `token` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  KEY `password_resets_email_index` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_resets`
--

LOCK TABLES `password_resets` WRITE;
/*!40000 ALTER TABLE `password_resets` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_resets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `patients`
--

DROP TABLE IF EXISTS `patients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `patients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint(20) unsigned NOT NULL,
  `patient_code` varchar(30) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `secondary_phone` varchar(30) DEFAULT NULL,
  `national_id` varchar(30) DEFAULT NULL,
  `gender` enum('male','female') NOT NULL,
  `birth_date` date DEFAULT NULL,
  `blood_type` enum('A+','A-','B+','B-','AB+','AB-','O+','O-','unknown') NOT NULL DEFAULT 'unknown',
  `address` varchar(255) DEFAULT NULL,
  `allergies` text DEFAULT NULL,
  `chronic_diseases` text DEFAULT NULL,
  `medical_history_notes` text DEFAULT NULL,
  `emergency_contact_name` varchar(150) DEFAULT NULL,
  `emergency_contact_phone` varchar(30) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `patients_patient_code_unique` (`patient_code`),
  KEY `patients_created_by_foreign` (`created_by`),
  KEY `idx_patients_search_name` (`clinic_id`,`full_name`),
  KEY `idx_patients_search_phone` (`clinic_id`,`phone`),
  KEY `idx_patients_national_id` (`national_id`),
  CONSTRAINT `patients_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`),
  CONSTRAINT `patients_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `patients`
--

LOCK TABLES `patients` WRITE;
/*!40000 ALTER TABLE `patients` DISABLE KEYS */;
INSERT INTO `patients` VALUES (1,1,'PT-1001','أحمد محمد علي','01112223331',NULL,NULL,'male','1985-04-12','A+',NULL,'حساسية من البنسلين','ضغط دم مرتفع','يتابع بانتظام كل شهر.',NULL,NULL,1,'2026-12-06 17:56:58','2026-12-06 17:56:58',NULL),(2,1,'PT-1002','سارة محمود حسن','01112223332',NULL,NULL,'female','1992-09-20','O+',NULL,'لا يوجد','السكري النوع الثاني','تحتاج متابعة سكر صائم.',NULL,NULL,1,'2026-12-06 17:56:58','2026-12-06 17:56:58',NULL),(3,1,'PT-1003','يوسف إبراهيم مصطفى','01112223333',NULL,NULL,'male','2018-02-10','B+',NULL,'حساسية من الأسبرين','لا يوجد','زيارة أطفال.',NULL,NULL,1,'2026-12-06 17:56:58','2026-12-06 17:56:58',NULL),(4,1,'PT-1004','فاطمة عبد الله سعيد','01112223334',NULL,NULL,'female','1978-11-05','AB+',NULL,'السلفا','ربو شعبي','تحمل بخاخ موسع شعب.',NULL,NULL,1,'2026-12-06 17:56:58','2026-12-06 17:56:58',NULL),(5,1,'PT-1005','منتصر حلمى','+201064280870',NULL,NULL,'male',NULL,'O-',NULL,NULL,NULL,NULL,NULL,NULL,6,'2026-12-06 18:34:00','2026-12-06 18:34:00',NULL),(6,1,'PT-1006','شعبان على','+201064280870',NULL,NULL,'male',NULL,'unknown',NULL,NULL,NULL,NULL,NULL,NULL,6,'2026-12-06 18:38:49','2026-12-06 18:38:49',NULL);
/*!40000 ALTER TABLE `patients` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint(20) unsigned NOT NULL,
  `invoice_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','card','bank_transfer','wallet') NOT NULL DEFAULT 'cash',
  `reference_no` varchar(80) DEFAULT NULL,
  `received_by` bigint(20) unsigned NOT NULL,
  `paid_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `notes` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payments_received_by_foreign` (`received_by`),
  KEY `idx_pay_date` (`clinic_id`,`paid_at`),
  KEY `idx_pay_invoice` (`invoice_id`),
  CONSTRAINT `payments_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`),
  CONSTRAINT `payments_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`),
  CONSTRAINT `payments_received_by_foreign` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (1,1,1,300.00,'cash',NULL,6,'2026-12-06 18:59:47',NULL);
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `personal_access_tokens`
--

DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(191) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` varchar(191) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_access_tokens`
--

LOCK TABLES `personal_access_tokens` WRITE;
/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `services`
--

DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `services` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint(20) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `category` enum('consultation','followup','review','procedure') NOT NULL DEFAULT 'consultation',
  `default_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_services_clinic` (`clinic_id`,`is_active`),
  CONSTRAINT `services_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `services`
--

LOCK TABLES `services` WRITE;
/*!40000 ALTER TABLE `services` DISABLE KEYS */;
INSERT INTO `services` VALUES (1,1,'كشف جديد','consultation',300.00,1,'2026-12-06 17:56:58','2026-12-06 17:56:58'),(2,1,'استشارة طبية','review',150.00,1,'2026-12-06 17:56:58','2026-12-06 17:56:58'),(3,1,'متابعة دورية','followup',100.00,1,'2026-12-06 17:56:58','2026-12-06 17:56:58'),(4,1,'رسم قلب (ECG)','procedure',200.00,1,'2026-12-06 17:56:58','2026-12-06 17:56:58'),(5,1,'قياس ضغط وسكر','procedure',50.00,1,'2026-12-06 17:56:58','2026-12-06 17:56:58');
/*!40000 ALTER TABLE `services` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint(20) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(190) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(191) NOT NULL,
  `role` enum('admin','doctor','nurse','reception') NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `notification_muted` tinyint(1) NOT NULL DEFAULT 0,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `idx_users_clinic_role` (`clinic_id`,`role`,`is_active`),
  CONSTRAINT `users_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,1,'م. أحمد مدير النظام','admin@clinic.local','01010000001',NULL,'$2y$10$ZepYNPMEK8kE5kyKBWAWs.1M3Lk8cfmoRWPcY0hkyQJKcVNCWipma','admin',1,0,'2026-12-07 14:24:51','0HRmbPjPKFbmVqGr8nO4PN1ju2MU9SCJGIcvHrupuJBw7Qop0XUIMiZLO75n','2026-12-06 17:56:57','2026-12-07 14:24:51',NULL),(2,1,'د. كريم أحمد','karim@clinic.local','01010000002',NULL,'$2y$10$ZepYNPMEK8kE5kyKBWAWs.1M3Lk8cfmoRWPcY0hkyQJKcVNCWipma','doctor',1,0,NULL,NULL,'2026-12-06 17:56:57','2026-12-06 17:56:57',NULL),(3,1,'د. منى سالم','mona@clinic.local','01010000003',NULL,'$2y$10$ZepYNPMEK8kE5kyKBWAWs.1M3Lk8cfmoRWPcY0hkyQJKcVNCWipma','doctor',1,0,'2026-12-06 18:32:59',NULL,'2026-12-06 17:56:57','2026-12-06 18:32:59',NULL),(4,1,'سمر علي (تمريض)','nurse1@clinic.local','01010000004',NULL,'$2y$10$ZepYNPMEK8kE5kyKBWAWs.1M3Lk8cfmoRWPcY0hkyQJKcVNCWipma','nurse',1,0,'2026-12-07 14:23:56',NULL,'2026-12-06 17:56:57','2026-12-07 14:23:56',NULL),(5,1,'هبة حسن (تمريض)','nurse2@clinic.local','01010000005',NULL,'$2y$10$ZepYNPMEK8kE5kyKBWAWs.1M3Lk8cfmoRWPcY0hkyQJKcVNCWipma','nurse',1,0,NULL,NULL,'2026-12-06 17:56:57','2026-12-06 17:56:57',NULL),(6,1,'محمود طارق (الاستقبال)','reception@clinic.local','01010000006',NULL,'$2y$10$ZepYNPMEK8kE5kyKBWAWs.1M3Lk8cfmoRWPcY0hkyQJKcVNCWipma','reception',1,0,'2026-12-06 18:33:14','tmXdTgArj47awTAkOPJeF8NNesyVgqzSRCLaSJfmCBRjQxEdEPsSOXcphSf3','2026-12-06 17:56:57','2026-12-06 18:33:14',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `visits`
--

DROP TABLE IF EXISTS `visits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `visits` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint(20) unsigned NOT NULL,
  `appointment_id` bigint(20) unsigned NOT NULL,
  `patient_id` bigint(20) unsigned NOT NULL,
  `doctor_id` bigint(20) unsigned NOT NULL,
  `chief_complaint` text DEFAULT NULL,
  `diagnosis` text DEFAULT NULL,
  `clinical_notes` text DEFAULT NULL,
  `prescription_text` longtext DEFAULT NULL,
  `follow_up_date` date DEFAULT NULL,
  `status` enum('open','completed') NOT NULL DEFAULT 'open',
  `started_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ended_at` timestamp NULL DEFAULT NULL,
  `duration_seconds` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `visits_appointment_id_unique` (`appointment_id`),
  KEY `visits_clinic_id_foreign` (`clinic_id`),
  KEY `idx_visits_patient_timeline` (`patient_id`,`started_at`),
  KEY `idx_visits_doctor_date` (`doctor_id`,`started_at`),
  CONSTRAINT `visits_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`),
  CONSTRAINT `visits_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`),
  CONSTRAINT `visits_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`),
  CONSTRAINT `visits_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `visits`
--

LOCK TABLES `visits` WRITE;
/*!40000 ALTER TABLE `visits` DISABLE KEYS */;
INSERT INTO `visits` VALUES (1,1,1,5,2,'تمام','مسمر',NULL,'دواء سريع','2026-12-07','completed','2026-12-06 18:42:54','2026-12-06 18:43:26',32,'2026-12-06 18:42:54','2026-12-06 18:43:26'),(2,1,3,6,2,'لبلبل','قفغاقفغا','فغعفعفع','قفاقغاغا','2026-12-07','completed','2026-12-06 18:48:59','2026-12-06 18:49:20',21,'2026-12-06 18:48:59','2026-12-06 18:49:20');
/*!40000 ALTER TABLE `visits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vital_signs`
--

DROP TABLE IF EXISTS `vital_signs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vital_signs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint(20) unsigned NOT NULL,
  `appointment_id` bigint(20) unsigned NOT NULL,
  `visit_id` bigint(20) unsigned DEFAULT NULL,
  `patient_id` bigint(20) unsigned NOT NULL,
  `recorded_by` bigint(20) unsigned NOT NULL,
  `bp_systolic` smallint(5) unsigned DEFAULT NULL,
  `bp_diastolic` smallint(5) unsigned DEFAULT NULL,
  `temperature` decimal(4,1) DEFAULT NULL,
  `pulse` smallint(5) unsigned DEFAULT NULL,
  `respiratory_rate` smallint(5) unsigned DEFAULT NULL,
  `weight` decimal(5,2) DEFAULT NULL,
  `height` decimal(5,2) DEFAULT NULL,
  `blood_sugar` decimal(5,1) DEFAULT NULL,
  `spo2` tinyint(3) unsigned DEFAULT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `vital_signs_clinic_id_foreign` (`clinic_id`),
  KEY `vital_signs_visit_id_foreign` (`visit_id`),
  KEY `vital_signs_recorded_by_foreign` (`recorded_by`),
  KEY `idx_vitals_appt` (`appointment_id`),
  KEY `idx_vitals_patient` (`patient_id`,`recorded_at`),
  CONSTRAINT `vital_signs_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `vital_signs_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`),
  CONSTRAINT `vital_signs_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
  CONSTRAINT `vital_signs_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`),
  CONSTRAINT `vital_signs_visit_id_foreign` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vital_signs`
--

LOCK TABLES `vital_signs` WRITE;
/*!40000 ALTER TABLE `vital_signs` DISABLE KEYS */;
/*!40000 ALTER TABLE `vital_signs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'clinic_management'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-07 16:43:18
