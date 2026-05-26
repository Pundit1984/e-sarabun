-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 11, 2026 at 07:14 AM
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
-- Database: `e_saraban`
--

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'ฝ่ายการเงินและบัญชี', 'ฝ่ายการเงินและบัญชี', '2026-02-04 06:48:59'),
(2, 'ฝ่ายบริหารงานทั่วไป', 'ฝ่ายบริหารงานทั่วไป', '2026-02-04 06:48:59'),
(3, 'ฝ่ายผลิตและจำหน่ายน้ำ', 'ฝ่ายผลิตและจำหน่ายน้ำประปา', '2026-02-04 06:48:59');

-- --------------------------------------------------------

--
-- Table structure for table `documents`
--

CREATE TABLE `documents` (
  `id` int(11) NOT NULL,
  `document_number` varchar(100) DEFAULT NULL,
  `title` varchar(500) NOT NULL,
  `from_organization` varchar(255) DEFAULT NULL,
  `document_type_id` int(11) DEFAULT NULL,
  `sender_id` int(11) DEFAULT NULL,
  `receiver_department_id` int(11) DEFAULT NULL,
  `receiver_section_id` int(11) DEFAULT NULL,
  `registration_number` varchar(100) DEFAULT NULL COMMENT 'เลขทะเบียน',
  `document_reference` varchar(100) DEFAULT NULL COMMENT 'ที่',
  `document_date` date DEFAULT NULL COMMENT 'ลงวันที่',
  `file_path` varchar(500) DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `file_size` int(11) DEFAULT NULL,
  `priority` enum('normal','urgent','very_urgent') DEFAULT 'normal',
  `status` enum('draft','sent','received','processed','archived') DEFAULT 'draft',
  `sent_date` datetime DEFAULT NULL,
  `received_date` datetime DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `parent_document_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `documents`
--

INSERT INTO `documents` (`id`, `document_number`, `title`, `from_organization`, `document_type_id`, `sender_id`, `receiver_department_id`, `receiver_section_id`, `registration_number`, `document_reference`, `document_date`, `file_path`, `file_name`, `file_size`, `priority`, `status`, `sent_date`, `received_date`, `due_date`, `notes`, `created_by`, `created_at`, `updated_at`, `parent_document_id`) VALUES
(120, 'กปภ.1/0001/02/2569', 'ทดสอบเอกสาร1', 'งานธุรการ ฝ่ายบริหาร', 1, 9, NULL, NULL, '001', '11', '2026-02-09', 'uploads/documents/120_1770619640_408.pdf', 'Network Diagram กองการประปา.pdf', 248170, 'very_urgent', 'received', '2026-02-09 13:47:41', '2026-02-26 11:27:18', '2026-02-11', '', 9, '2026-02-09 06:47:20', '2026-02-26 04:27:18', NULL),
(121, NULL, 'ทดสอบเอกสาร1', NULL, 1, 9, 1, NULL, NULL, NULL, NULL, 'uploads/documents/120_1770619640_408.pdf', 'Network Diagram กองการประปา.pdf', 248170, 'very_urgent', 'sent', '2026-02-09 13:47:41', NULL, '2026-02-11', '', 9, '2026-02-09 06:47:41', '2026-02-09 06:47:41', 120),
(122, NULL, 'ทดสอบเอกสาร1', NULL, 1, 9, 1, 1, NULL, NULL, NULL, 'uploads/documents/120_1770619640_408.pdf', 'Network Diagram กองการประปา.pdf', 248170, 'very_urgent', 'sent', '2026-02-09 13:47:41', NULL, '2026-02-11', '', 9, '2026-02-09 06:47:41', '2026-02-09 06:47:41', 120),
(123, NULL, 'ทดสอบเอกสาร1', NULL, 1, 9, 1, 2, NULL, NULL, NULL, 'uploads/documents/120_1770619640_408.pdf', 'Network Diagram กองการประปา.pdf', 248170, 'very_urgent', 'sent', '2026-02-09 13:47:41', NULL, '2026-02-11', '', 9, '2026-02-09 06:47:41', '2026-02-09 06:47:41', 120),
(124, NULL, 'ทดสอบเอกสาร1', NULL, 1, 9, 1, 3, NULL, NULL, NULL, 'uploads/documents/120_1770619640_408.pdf', 'Network Diagram กองการประปา.pdf', 248170, 'very_urgent', 'sent', '2026-02-09 13:47:41', NULL, '2026-02-11', '', 9, '2026-02-09 06:47:41', '2026-02-09 06:47:41', 120),
(125, NULL, 'ทดสอบเอกสาร1', NULL, 1, 9, 2, NULL, NULL, NULL, NULL, 'uploads/documents/120_1770619640_408.pdf', 'Network Diagram กองการประปา.pdf', 248170, 'very_urgent', 'received', '2026-02-09 13:47:41', '2026-02-10 08:33:42', '2026-02-11', '', 9, '2026-02-09 06:47:41', '2026-02-10 01:33:42', 120),
(126, NULL, 'ทดสอบเอกสาร1', NULL, 1, 9, 2, 4, NULL, NULL, NULL, 'uploads/documents/120_1770619640_408.pdf', 'Network Diagram กองการประปา.pdf', 248170, 'very_urgent', 'sent', '2026-02-09 13:47:41', NULL, '2026-02-11', '', 9, '2026-02-09 06:47:41', '2026-02-09 06:47:41', 120),
(127, NULL, 'ทดสอบเอกสาร1', NULL, 1, 9, 2, 5, NULL, NULL, NULL, 'uploads/documents/120_1770619640_408.pdf', 'Network Diagram กองการประปา.pdf', 248170, 'very_urgent', 'received', '2026-02-09 13:47:41', '2026-02-09 13:49:11', '2026-02-11', '', 9, '2026-02-09 06:47:41', '2026-02-09 06:49:11', 120),
(128, NULL, 'ทดสอบเอกสาร1', NULL, 1, 9, 2, 6, NULL, NULL, NULL, 'uploads/documents/120_1770619640_408.pdf', 'Network Diagram กองการประปา.pdf', 248170, 'very_urgent', 'received', '2026-02-09 13:47:41', '2026-02-09 13:48:03', '2026-02-11', '', 9, '2026-02-09 06:47:41', '2026-02-09 06:48:03', 120),
(129, NULL, 'ทดสอบเอกสาร1', NULL, 1, 9, 3, NULL, NULL, NULL, NULL, 'uploads/documents/120_1770619640_408.pdf', 'Network Diagram กองการประปา.pdf', 248170, 'very_urgent', 'sent', '2026-02-09 13:47:41', NULL, '2026-02-11', '', 9, '2026-02-09 06:47:41', '2026-02-09 06:47:41', 120),
(130, NULL, 'ทดสอบเอกสาร1', NULL, 1, 9, 3, 7, NULL, NULL, NULL, 'uploads/documents/120_1770619640_408.pdf', 'Network Diagram กองการประปา.pdf', 248170, 'very_urgent', 'sent', '2026-02-09 13:47:41', NULL, '2026-02-11', '', 9, '2026-02-09 06:47:41', '2026-02-09 06:47:41', 120),
(131, NULL, 'ทดสอบเอกสาร1', NULL, 1, 9, 3, 8, NULL, NULL, NULL, 'uploads/documents/120_1770619640_408.pdf', 'Network Diagram กองการประปา.pdf', 248170, 'very_urgent', 'sent', '2026-02-09 13:47:41', NULL, '2026-02-11', '', 9, '2026-02-09 06:47:41', '2026-02-09 06:47:41', 120),
(132, NULL, 'ทดสอบเอกสาร1', NULL, 1, 9, 3, 9, NULL, NULL, NULL, 'uploads/documents/120_1770619640_408.pdf', 'Network Diagram กองการประปา.pdf', 248170, 'very_urgent', 'sent', '2026-02-09 13:47:41', NULL, '2026-02-11', '', 9, '2026-02-09 06:47:41', '2026-02-09 06:47:41', 120),
(133, 'กปภ.5/0001/02/2569', 'testy', 'งานธุรการ ฝ่ายบริหาร', 5, 2, NULL, NULL, '002', '555', '2026-02-10', 'uploads/documents/133_1770689314_735.jpg', 'dashboard.jpg', 42049, 'urgent', 'sent', '2026-02-10 09:08:55', NULL, '2026-02-11', '', 2, '2026-02-10 02:08:34', '2026-02-10 02:08:55', NULL),
(134, NULL, 'testy', NULL, 5, 2, 1, 1, NULL, NULL, NULL, 'uploads/documents/133_1770689314_735.jpg', 'dashboard.jpg', 42049, 'urgent', 'received', '2026-02-10 09:08:55', '2026-02-10 09:09:21', '2026-02-11', '', 2, '2026-02-10 02:08:55', '2026-02-10 02:09:21', 133),
(135, NULL, 'testy', NULL, 5, 2, 1, 2, NULL, NULL, NULL, 'uploads/documents/133_1770689314_735.jpg', 'dashboard.jpg', 42049, 'urgent', 'sent', '2026-02-10 09:08:55', NULL, '2026-02-11', '', 2, '2026-02-10 02:08:55', '2026-02-10 02:08:55', 133),
(136, NULL, 'testy', NULL, 5, 2, 1, 3, NULL, NULL, NULL, 'uploads/documents/133_1770689314_735.jpg', 'dashboard.jpg', 42049, 'urgent', 'sent', '2026-02-10 09:08:55', NULL, '2026-02-11', '', 2, '2026-02-10 02:08:55', '2026-02-10 02:08:55', 133),
(137, 'กปภ.6/0001/02/2569', 'ทดสอบ', 'กองยุทธ์', 6, 9, NULL, NULL, '1234', '1111', '2026-02-10', 'uploads/documents/137_1770697504_986.pdf', 'tor_air.pdf', 10351248, 'normal', 'sent', '2026-02-10 11:27:28', NULL, '0000-00-00', '', 9, '2026-02-10 04:25:04', '2026-02-10 04:27:28', NULL),
(138, NULL, 'ทดสอบ', NULL, 6, 9, 3, NULL, NULL, NULL, NULL, 'uploads/documents/137_1770697504_986.pdf', 'tor_air.pdf', 10351248, 'normal', 'sent', '2026-02-10 11:27:28', NULL, '0000-00-00', '', 9, '2026-02-10 04:27:28', '2026-02-10 04:27:28', 137),
(139, NULL, 'ทดสอบ', NULL, 6, 9, 3, 7, NULL, NULL, NULL, 'uploads/documents/137_1770697504_986.pdf', 'tor_air.pdf', 10351248, 'normal', 'sent', '2026-02-10 11:27:28', NULL, '0000-00-00', '', 9, '2026-02-10 04:27:28', '2026-02-10 04:27:28', 137),
(140, NULL, 'ทดสอบ', NULL, 6, 9, 3, 8, NULL, NULL, NULL, 'uploads/documents/137_1770697504_986.pdf', 'tor_air.pdf', 10351248, 'normal', 'sent', '2026-02-10 11:27:28', NULL, '0000-00-00', '', 9, '2026-02-10 04:27:28', '2026-02-10 04:27:28', 137),
(141, NULL, 'ทดสอบ', NULL, 6, 9, 3, 9, NULL, NULL, NULL, 'uploads/documents/137_1770697504_986.pdf', 'tor_air.pdf', 10351248, 'normal', 'sent', '2026-02-10 11:27:28', NULL, '0000-00-00', '', 9, '2026-02-10 04:27:28', '2026-02-10 04:27:28', 137);

-- --------------------------------------------------------

--
-- Table structure for table `document_attachments`
--

CREATE TABLE `document_attachments` (
  `id` int(11) NOT NULL,
  `document_id` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_size` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `document_attachments`
--

INSERT INTO `document_attachments` (`id`, `document_id`, `file_path`, `file_name`, `file_size`, `created_at`) VALUES
(11, 120, 'uploads/documents/120_1770619640_408.pdf', 'Network Diagram กองการประปา.pdf', 248170, '2026-02-09 06:47:20'),
(12, 133, 'uploads/documents/133_1770689314_735.jpg', 'dashboard.jpg', 42049, '2026-02-10 02:08:34'),
(13, 137, 'uploads/documents/137_1770697504_986.pdf', 'tor_air.pdf', 10351248, '2026-02-10 04:25:04');

-- --------------------------------------------------------

--
-- Table structure for table `document_tracking`
--

CREATE TABLE `document_tracking` (
  `id` int(11) NOT NULL,
  `document_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `document_tracking`
--

INSERT INTO `document_tracking` (`id`, `document_id`, `user_id`, `action`, `notes`, `created_at`) VALUES
(57, 120, 9, 'สร้างเอกสาร', 'บันทึกร่างเอกสารใหม่', '2026-02-09 06:47:20'),
(58, 120, 9, 'ส่งเอกสาร', 'ส่งเอกสารสำเร็จไปยัง 12 หน่วยงาน', '2026-02-09 06:47:41'),
(59, 128, 3, 'รับทราบเอกสาร', 'รับทราบเอกสาร \"ทดสอบเอกสาร1\" เมื่อ 09/02/2026 07:48:03', '2026-02-09 06:48:03'),
(60, 127, 10, 'รับทราบเอกสาร', 'รับทราบเอกสาร \"ทดสอบเอกสาร1\" เมื่อ 09/02/2026 07:49:11', '2026-02-09 06:49:11'),
(61, 125, 5, 'รับทราบเอกสาร', 'รับทราบเอกสาร \"ทดสอบเอกสาร1\" เมื่อ 10/02/2026 02:33:42', '2026-02-10 01:33:42'),
(62, 133, 2, 'สร้างเอกสาร', 'บันทึกร่างเอกสารใหม่', '2026-02-10 02:08:34'),
(63, 133, 2, 'ส่งเอกสาร', 'ส่งเอกสารสำเร็จไปยัง 3 หน่วยงาน', '2026-02-10 02:08:55'),
(64, 134, 6, 'รับทราบเอกสาร', 'รับทราบเอกสาร \"testy\" เมื่อ 10/02/2026 03:09:21', '2026-02-10 02:09:21'),
(65, 137, 9, 'สร้างเอกสาร', 'บันทึกร่างเอกสารใหม่', '2026-02-10 04:25:04'),
(66, 137, 9, 'ส่งเอกสาร', 'ส่งเอกสารสำเร็จไปยัง 4 หน่วยงาน', '2026-02-10 04:27:28'),
(67, 120, 2, 'รับทราบเอกสาร', 'รับทราบเอกสาร \"ทดสอบเอกสาร1\" เมื่อ 26/02/2026 05:27:18', '2026-02-26 04:27:18');

-- --------------------------------------------------------

--
-- Table structure for table `document_types`
--

CREATE TABLE `document_types` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `document_types`
--

INSERT INTO `document_types` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'หนังสือภายนอก', 'ติดต่อระหว่างส่วนราชการหรือบุคคลภายนอก ใช้กระดาษตราครุฑ', '2026-02-04 06:48:59'),
(2, 'หนังสือภายใน', 'ติดต่อภายในกระทรวง/กรมเดียวกัน ใช้กระดาษบันทึกข้อความ', '2026-02-04 06:48:59'),
(3, 'หนังสือประทับตรา', 'ใช้ประทับตราแทนการลงชื่อโดยหัวหน้าส่วนราชการ', '2026-02-04 06:48:59'),
(4, 'หนังสือสั่งการ', 'คำสั่ง, ระเบียบ, ข้อบังคับ', '2026-02-04 06:48:59'),
(5, 'หนังสือประชาสัมพันธ์', 'ประกาศ, แถลงการณ์, ข่าว หนังสือเวียน', '2026-02-04 06:48:59'),
(6, 'หนังสือที่เจ้าหน้าที่ทำขึ้น/รับไว้', 'รายงานการประชุม, บันทึกข้อความ, หนังสือรับรอง', '2026-02-04 06:48:59'),
(7, 'หนังสืออื่นๆ', 'เอกสารอื่นๆ ที่ไม่อยู่ในประเภทข้างต้น', '2026-02-04 06:48:59');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `document_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `document_id`, `title`, `message`, `is_read`, `created_at`) VALUES
(47, 6, 121, 'เอกสารใหม่', 'มีเอกสารใหม่: ทดสอบเอกสาร1', 0, '2026-02-09 06:47:41'),
(48, 8, 124, 'เอกสารใหม่', 'มีเอกสารใหม่: ทดสอบเอกสาร1', 0, '2026-02-09 06:47:41'),
(49, 5, 125, 'เอกสารใหม่', 'มีเอกสารใหม่: ทดสอบเอกสาร1', 0, '2026-02-09 06:47:41'),
(50, 3, 128, 'เอกสารใหม่', 'มีเอกสารใหม่: ทดสอบเอกสาร1', 0, '2026-02-09 06:47:41'),
(51, 7, 129, 'เอกสารใหม่', 'มีเอกสารใหม่: ทดสอบเอกสาร1', 0, '2026-02-09 06:47:42'),
(52, 9, 128, 'มีผู้รับทราบเอกสาร', 'บัณฑิต ปานแก้ว ได้รับทราบเอกสาร \"ทดสอบเอกสาร1\" แล้ว', 0, '2026-02-09 06:48:03'),
(53, 9, 127, 'มีผู้รับทราบเอกสาร', 'นายสุพจน์	 บุญคงทอง ได้รับทราบเอกสาร \"ทดสอบเอกสาร1\" แล้ว', 0, '2026-02-09 06:49:11'),
(54, 9, 125, 'มีผู้รับทราบเอกสาร', 'น.ส.ยมนา  หอมหวล ได้รับทราบเอกสาร \"ทดสอบเอกสาร1\" แล้ว', 0, '2026-02-10 01:33:42'),
(55, 8, 136, 'เอกสารใหม่', 'มีเอกสารใหม่: testy', 0, '2026-02-10 02:08:55'),
(56, 2, 134, 'มีผู้รับทราบเอกสาร', 'น.ส.ธัญญลักษณ์  โชติชนะพงศ์ ได้รับทราบเอกสาร \"testy\" แล้ว', 0, '2026-02-10 02:09:21'),
(57, 7, 138, 'เอกสารใหม่', 'มีเอกสารใหม่: ทดสอบ', 0, '2026-02-10 04:27:28'),
(58, 9, 120, 'มีผู้รับทราบเอกสาร', 'ผู้ดูแล ระบบ ได้รับทราบเอกสาร \"ทดสอบเอกสาร1\" แล้ว', 0, '2026-02-26 04:27:18');

-- --------------------------------------------------------

--
-- Table structure for table `positions`
--

CREATE TABLE `positions` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `level` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `positions`
--

INSERT INTO `positions` (`id`, `name`, `level`, `created_at`) VALUES
(1, 'ผู้อำนวยการกองการประปา', 1, '2026-02-04 06:48:59'),
(2, 'หัวหน้าฝ่ายการเงินและบัญชี', 2, '2026-02-04 06:48:59'),
(3, 'หัวหน้าฝ่ายบริหารงานทั่วไป', 2, '2026-02-04 06:48:59'),
(4, 'หัวหน้าฝ่ายผลิตและจำหน่ายน้ำ', 2, '2026-02-04 06:48:59'),
(5, 'หัวหน้างานการเงินและบัญชี', 3, '2026-02-04 06:48:59'),
(6, 'หัวหน้างานจัดเก็บรายได้', 3, '2026-02-04 06:48:59'),
(7, 'หัวหน้างานพัสดุ', 3, '2026-02-04 06:48:59'),
(9, 'หัวหน้างานธุรการ', 3, '2026-02-04 06:48:59'),
(10, 'หัวหน้างานระบบคอมพิวเตอร์', 3, '2026-02-04 06:48:59'),
(11, 'หัวหน้างานจำหน่ายและบริการ', 3, '2026-02-04 06:48:59'),
(12, 'หัวหน้างานผลิต', 3, '2026-02-04 06:48:59'),
(13, 'หัวหน้างานมาตรวัดน้ำ', 3, '2026-02-04 06:48:59'),
(14, 'เจ้าหน้าที่งานสารบัญหลัก', 4, '2026-02-04 06:48:59'),
(15, 'เจ้าหน้าที่', 4, '2026-02-04 06:48:59'),
(16, 'เจ้าพนักงานธุรการ', 4, '2026-02-06 01:49:19'),
(17, 'ผู้ช่วยธุรการ', 4, '2026-02-06 04:18:06');

-- --------------------------------------------------------

--
-- Table structure for table `sections`
--

CREATE TABLE `sections` (
  `id` int(11) NOT NULL,
  `department_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sections`
--

INSERT INTO `sections` (`id`, `department_id`, `name`, `description`, `created_at`) VALUES
(1, 1, 'งานการเงินและบัญชี', 'งานการเงินและบัญชี', '2026-02-04 06:48:59'),
(2, 1, 'งานจัดเก็บรายได้', 'งานจัดเก็บรายได้', '2026-02-04 06:48:59'),
(3, 1, 'งานพัสดุ', 'งานพัสดุ', '2026-02-04 06:48:59'),
(4, 2, 'งานทั่วไป', 'งานทั่วไป', '2026-02-04 06:48:59'),
(5, 2, 'งานธุรการ', 'งานธุรการ', '2026-02-04 06:48:59'),
(6, 2, 'งานระบบคอมพิวเตอร์', 'งานระบบคอมพิวเตอร์', '2026-02-04 06:48:59'),
(7, 3, 'งานจำหน่ายและบริการ', 'งานจำหน่ายและบริการ', '2026-02-04 06:48:59'),
(8, 3, 'งานผลิต', 'งานผลิต', '2026-02-04 06:48:59'),
(9, 3, 'งานมาตรวัดน้ำ', 'งานมาตรวัดน้ำ', '2026-02-04 06:48:59');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user' COMMENT 'ระดับสิทธิ์ระบบ: admin=ผู้ดูแลระบบ, user=ผู้ใช้ทั่วไป',
  `user_role` enum('ผู้บริหารสูงสุด','หัวหน้าระดับฝ่าย','หัวหน้าระดับงาน','เจ้าหน้าที่ธุรการหลัก','เจ้าหน้าที่ธุรการฝ่าย/งาน','เจ้าหน้าที่ทั่วไป') DEFAULT 'เจ้าหน้าที่ทั่วไป' COMMENT 'บทบาทการทำงาน',
  `position_id` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `section_id` int(11) DEFAULT NULL,
  `telegram_chat_id` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `auto_logout_time` int(11) DEFAULT 60 COMMENT 'เวลาออกจากระบบอัตโนมัติ (นาที), 0 = ปิดการใช้งาน'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `first_name`, `last_name`, `role`, `user_role`, `position_id`, `department_id`, `section_id`, `telegram_chat_id`, `is_active`, `created_at`, `auto_logout_time`) VALUES
(2, 'admin', '$2y$10$0kXoUokV9xq/jzU.aEt5L.Zji.49F3RXU0/eP5zoVFS63lsRayjfe', 'admin@phuket.go.th', 'ผู้ดูแล', 'ระบบ', 'admin', 'ผู้บริหารสูงสุด', 1, 1, NULL, '8475469377', 1, '2026-02-04 07:02:34', 15),
(3, 'user1', '$2y$10$NFWOEc1S8JYIXee58epJoeJDrNALAAxGHzxcabqm2NR7.Hzw8VFJ6', '', 'บัณฑิต', 'ปานแก้ว', 'user', 'หัวหน้าระดับงาน', 10, 2, 6, '8475469377', 1, '2026-02-05 03:29:49', 180),
(5, 'user2', '$2y$10$TJWdwJ5dThyDExZnBncDX.O89mR7hZJxHdtT9vNUjWrPMcRo1iBAm', '', 'น.ส.ยมนา ', 'หอมหวล', 'user', 'หัวหน้าระดับฝ่าย', 3, 2, NULL, NULL, 1, '2026-02-05 03:46:40', 60),
(6, 'user3', '$2y$10$nFhy.GmrkVpVMOlOIkrgeO.s65CfZe3j6kMhU09A0qiS6PHfyHiWy', '', 'น.ส.ธัญญลักษณ์ ', 'โชติชนะพงศ์', 'user', 'หัวหน้าระดับฝ่าย', 2, 1, NULL, NULL, 1, '2026-02-05 03:47:57', 60),
(7, 'user4', '$2y$10$P97nZbBfWGdd/ImVT65.uupdQqOj2CCrDnf42.FG3bOGAhxRc/cB2', '', 'นายสิทธา ', 'เต็กไอ', 'user', 'หัวหน้าระดับฝ่าย', 4, 3, NULL, NULL, 1, '2026-02-05 03:52:08', 60),
(8, 'user5', '$2y$10$K2brVu5iOvNs0OfJH/Byn.PMSuKbuV7z2BMAR2dP7cFFwU0gt1DW2', '', 'นางสาวกาญจนา ', 'สงแก้ว', 'user', 'หัวหน้าระดับงาน', 7, 1, 3, NULL, 1, '2026-02-05 03:53:01', 60),
(9, 'user6', '$2y$10$fCW/DtQO7Hq1hBUfY9IebexC0iX7aDH5v2eamkMj.Avj5cSwoZMo.', '', 'น.ส.สาวิตรี	', 'ณ ชาตรี', 'user', 'เจ้าหน้าที่ธุรการหลัก', 14, 2, 5, NULL, 1, '2026-02-05 04:11:09', 60),
(10, 'user7', '$2y$10$DzFJ/6Xp6vhRpF9Q8/CMgOIiWJuss1ekuILaotJyiPP.yS6u74Edm', '', 'นายสุพจน์	', 'บุญคงทอง', 'user', 'เจ้าหน้าที่ธุรการฝ่าย/งาน', 16, 2, 5, NULL, 1, '2026-02-06 02:02:27', 480),
(11, 'user9', '$2y$10$NQM1xWYjN6Ydj4UnSr0kwuZGMiV8NYGalRy8hGstrUrvCAdjo3sVm', '', 'น.ส.ชลธิชา	', 'ลาวรรณ์', 'user', 'เจ้าหน้าที่ธุรการฝ่าย/งาน', 17, 1, 3, NULL, 1, '2026-02-06 04:19:01', 60);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `document_number` (`document_number`),
  ADD KEY `document_type_id` (`document_type_id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_department_id` (`receiver_department_id`),
  ADD KEY `receiver_section_id` (`receiver_section_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `parent_document_id` (`parent_document_id`);

--
-- Indexes for table `document_attachments`
--
ALTER TABLE `document_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `document_id` (`document_id`);

--
-- Indexes for table `document_tracking`
--
ALTER TABLE `document_tracking`
  ADD PRIMARY KEY (`id`),
  ADD KEY `document_id` (`document_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `document_types`
--
ALTER TABLE `document_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `document_id` (`document_id`);

--
-- Indexes for table `positions`
--
ALTER TABLE `positions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sections`
--
ALTER TABLE `sections`
  ADD PRIMARY KEY (`id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `position_id` (`position_id`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `section_id` (`section_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `documents`
--
ALTER TABLE `documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=142;

--
-- AUTO_INCREMENT for table `document_attachments`
--
ALTER TABLE `document_attachments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `document_tracking`
--
ALTER TABLE `document_tracking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=68;

--
-- AUTO_INCREMENT for table `document_types`
--
ALTER TABLE `document_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT for table `positions`
--
ALTER TABLE `positions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `sections`
--
ALTER TABLE `sections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`document_type_id`) REFERENCES `document_types` (`id`),
  ADD CONSTRAINT `documents_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `documents_ibfk_3` FOREIGN KEY (`receiver_department_id`) REFERENCES `departments` (`id`),
  ADD CONSTRAINT `documents_ibfk_4` FOREIGN KEY (`receiver_section_id`) REFERENCES `sections` (`id`),
  ADD CONSTRAINT `documents_ibfk_5` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `documents_ibfk_6` FOREIGN KEY (`parent_document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `document_attachments`
--
ALTER TABLE `document_attachments`
  ADD CONSTRAINT `document_attachments_ibfk_1` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `document_tracking`
--
ALTER TABLE `document_tracking`
  ADD CONSTRAINT `document_tracking_ibfk_1` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `document_tracking_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sections`
--
ALTER TABLE `sections`
  ADD CONSTRAINT `sections_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`position_id`) REFERENCES `positions` (`id`),
  ADD CONSTRAINT `users_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  ADD CONSTRAINT `users_ibfk_3` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
