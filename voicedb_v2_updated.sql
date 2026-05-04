-- =====================================================
-- VOICE Complaint System - Updated Database Schema
-- Complaint Form: BISSU Official Form Structure
-- Generated: May 4, 2026
-- =====================================================

-- Database: `voicedb_v2` (rename from voicedb when ready)

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- ========== EXISTING TABLES (Keep as is) ==========

--
-- Table structure for table `activity_logs`
--
DROP TABLE IF EXISTS `activity_logs`;
CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `role` enum('admin','dean') NOT NULL,
  `action` varchar(255) NOT NULL,
  `target_type` varchar(50) DEFAULT NULL,
  `target_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `admin_profiles`
--
DROP TABLE IF EXISTS `admin_profiles`;
CREATE TABLE `admin_profiles` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `admin_profiles` (`id`, `user_id`, `name`, `created_at`) VALUES
(1, 2, 'adminmain', '2026-03-28 10:37:32');

--
-- Table structure for table `colleges`
--
DROP TABLE IF EXISTS `colleges`;
CREATE TABLE `colleges` (
  `id` int(11) NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(150) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `colleges` (`id`, `code`, `name`, `status`, `created_at`) VALUES
(1, 'CCIS', 'College of Computing and Information Sciences', 'active', '2026-03-28 08:50:35'),
(2, 'CTAS', 'College of Technology and Allied Sciences', 'active', '2026-03-28 10:23:29');

--
-- Table structure for table `complaint_categories`
--
DROP TABLE IF EXISTS `complaint_categories`;
CREATE TABLE `complaint_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `complaint_categories` (`id`, `name`, `is_active`) VALUES
(8, 'Facilities', 1),
(9, 'Internet / WiFi Issues', 1),
(10, 'Cleanliness / Sanitation', 1),
(11, 'Faculty / Teaching Concerns', 1),
(12, 'Staff Behavior', 1),
(13, 'Security Issues', 1),
(14, 'Bullying / Harassment', 1),
(15, 'Academic Concerns', 1),
(16, 'Enrollment / Registrar Issues', 1),
(17, 'Cafeteria / Food Services', 1),
(18, 'Maintenance Problems', 1),
(19, 'Parking Issues', 1),
(20, 'Library Concerns', 1),
(21, 'System / Website Errors', 1),
(22, 'Others', 1);

--
-- Table structure for table `dean_profiles`
--
DROP TABLE IF EXISTS `dean_profiles`;
CREATE TABLE `dean_profiles` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `college_id` int(11) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `office` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `profile_photo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `dean_profiles` (`id`, `user_id`, `first_name`, `last_name`, `college_id`, `phone`, `office`, `status`, `profile_photo`, `created_at`) VALUES
(4, 7, 'Mark', 'Pogi', 1, NULL, NULL, 'active', 'assets/images/profiles/dean_7_1774765676_44fb3d0e.jpg', '2026-03-29 06:00:42');

--
-- Table structure for table `programs`
--
DROP TABLE IF EXISTS `programs`;
CREATE TABLE `programs` (
  `id` int(11) NOT NULL,
  `college_id` int(11) NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(150) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `programs` (`id`, `college_id`, `code`, `name`, `status`, `created_at`) VALUES
(1, 1, 'BSIT', 'Bachelor of Science in Information Technology', 'active', '2026-03-28 08:51:11'),
(2, 1, 'COMSCIE', 'Bachelor of Science in Computer Science', 'active', '2026-03-28 08:51:38'),
(3, 2, 'BSELEX', 'Bachelor of Science in Electronics Technology', 'active', '2026-03-28 10:24:24');

--
-- Table structure for table `student_profiles`
--
DROP TABLE IF EXISTS `student_profiles`;
CREATE TABLE `student_profiles` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `student_number` varchar(20) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `college_id` int(11) DEFAULT NULL,
  `year_level` tinyint(4) DEFAULT NULL,
  `section` varchar(10) DEFAULT NULL,
  `school_year` varchar(20) DEFAULT NULL,
  `id_document` varchar(255) DEFAULT NULL,
  `status` enum('pending','active','inactive') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `program_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `student_profiles` (`id`, `user_id`, `student_number`, `first_name`, `last_name`, `middle_name`, `gender`, `contact_number`, `college_id`, `year_level`, `section`, `school_year`, `id_document`, `status`, `created_at`, `program_id`) VALUES
(1, 1, '123456', 'Dan', 'Montes', 'Mea Grace', 'female', '09123456789', 1, 3, 'A', '2025-2026', NULL, 'active', '2026-03-28 08:52:40', 1),
(2, 6, '125347', 'Ben', 'Toy', NULL, 'male', '09123456789', 1, 3, 'A', '2025-2026', NULL, 'active', '2026-03-29 05:47:26', 1),
(3, 10, '233243', 'benje', 'daraman', NULL, 'male', '09382637512', 1, 1, '32', '2024-2025', NULL, 'active', '2026-04-30 04:48:52', 1);

--
-- Table structure for table `users`
--
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','dean','student') NOT NULL,
  `profile_pic` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reset_token_hash` varchar(64) DEFAULT NULL,
  `reset_token_expires_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `profile_pic`, `is_active`, `created_at`, `reset_token_hash`, `reset_token_expires_at`) VALUES
(1, 'benje', 'dan@bisu.edu.ph', '123', 'student', NULL, 1, '2026-03-28 08:52:40', NULL, NULL),
(2, 'adminmain', 'adminmain@voice.local', '123', 'admin', 'assets/images/profiles/admin_2_1774694375.png', 1, '2026-03-28 09:41:54', NULL, NULL),
(6, 'benjeee', 'dan_mea_grace.montes@bisu.edu.ph', '123', 'student', NULL, 1, '2026-03-29 05:47:26', '4790aff221d00cc99ef24a200f63697e460bd5255af6af1e01c45369c3d8ace1', '2026-03-29 08:54:40'),
(7, 'markpogi', 'mark@bisu.edu.ph', '123', 'dean', NULL, 1, '2026-03-29 06:00:42', NULL, NULL),
(10, 'ben', 'benjame.daraman@bisu.edu.ph', '123', 'student', NULL, 1, '2026-04-30 04:48:52', NULL, NULL);

-- ========== NEW COMPLAINT TABLES ==========

--
-- Table structure for table `complaints` (NEW STRUCTURE)
--
DROP TABLE IF EXISTS `complaints`;
CREATE TABLE `complaints` (
  `id` int(11) NOT NULL,
  `ticket_no` varchar(20) NOT NULL,
  
  -- Complainant (Person Filing)
  `student_id` int(11) DEFAULT NULL,
  `complainant_name` varchar(100) NOT NULL,
  `complainant_address` text NOT NULL,
  `complainant_sex` enum('male','female','other') DEFAULT NULL,
  `complainant_age` int(3) DEFAULT NULL,
  `complainant_civil_status` varchar(50) DEFAULT NULL,
  `complainant_contact_details` varchar(255) DEFAULT NULL,
  
  -- Complaint Target
  `person_complained_of` varchar(100) NOT NULL,
  
  -- Incident Details
  `date_of_incident` date NOT NULL,
  `place_of_incident` varchar(255) NOT NULL,
  `time_of_incident` time DEFAULT NULL,
  `act_complained_of` text NOT NULL,
  `narrative_report` longtext NOT NULL,
  
  -- Classification
  `college_id` int(11) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  
  -- Evidence & Documentation
  `proof_of_complaint` text DEFAULT NULL,
  `attachments` varchar(255) DEFAULT NULL,
  
  -- Desired Outcome
  `desired_outcome` text DEFAULT NULL,
  
  -- Agreement & Signature
  `terms_agreement_accepted` tinyint(1) DEFAULT 1,
  `signature` varchar(255) DEFAULT NULL,
  
  -- Processing
  `status` enum('new','pending','under_review','resolved','closed') DEFAULT 'new',
  `is_anonymous` tinyint(1) DEFAULT 0,
  `approval_status` varchar(50) DEFAULT 'pending',
  `admin_id` int(11) DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `admin_reviewed_at` timestamp NULL DEFAULT NULL,
  
  -- Metadata
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `complaint_reactions`
--
DROP TABLE IF EXISTS `complaint_reactions`;
CREATE TABLE `complaint_reactions` (
  `id` int(11) NOT NULL,
  `complaint_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `reaction_type` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ========== OTHER TABLES (unchanged) ==========

--
-- Table structure for table `chatbot_conversations`
--
DROP TABLE IF EXISTS `chatbot_conversations`;
CREATE TABLE `chatbot_conversations` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `sender` enum('student','bot') NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `chatbot_settings`
--
DROP TABLE IF EXISTS `chatbot_settings`;
CREATE TABLE `chatbot_settings` (
  `id` int(11) NOT NULL,
  `bot_name` varchar(100) DEFAULT 'VOICE Support Bot',
  `welcome_message` text DEFAULT NULL,
  `fallback_message` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `chatbot_settings` (`id`, `bot_name`, `welcome_message`, `fallback_message`, `is_active`, `updated_at`) VALUES
(1, 'VOICE Support Bot', 'Hi! I\'m the VOICE Assistant. How can I help you today?', 'I\'m not sure about that. Please file a formal complaint.', 0, '2026-03-28 09:32:05');

--
-- Table structure for table `chatbot_triggers`
--
DROP TABLE IF EXISTS `chatbot_triggers`;
CREATE TABLE `chatbot_triggers` (
  `id` int(11) NOT NULL,
  `keywords` text NOT NULL,
  `response` text NOT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `chatbot_triggers` (`id`, `keywords`, `response`, `is_active`) VALUES
(3, 'mama', 'mama mo blue', 1),
(4, 'mo skwela paka?', 'di na', 1),
(5, 'kapoy', 'katog', 1),
(6, 'haha', 'wuts funny?', 1),
(7, 'wa nako kasabot', 'bisag ako wa napod', 1),
(8, 'kwarta', 'panarbaho uy waa ka', 1);

--
-- Table structure for table `notifications`
--
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `message` varchar(255) NOT NULL,
  `ticket_type` enum('complaint','suggestion') DEFAULT NULL,
  `ticket_id` int(11) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `password_resets`
--
DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `status_colors`
--
DROP TABLE IF EXISTS `status_colors`;
CREATE TABLE `status_colors` (
  `id` int(11) NOT NULL,
  `status_name` varchar(50) NOT NULL,
  `hex_color` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `status_colors` (`id`, `status_name`, `hex_color`) VALUES
(1, 'pending', '#F50A0A'),
(2, 'under_review', '#495469');

--
-- Table structure for table `suggestions`
--
DROP TABLE IF EXISTS `suggestions`;
CREATE TABLE `suggestions` (
  `id` int(11) NOT NULL,
  `ticket_no` varchar(20) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `college_id` int(11) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `is_anonymous` tinyint(1) DEFAULT 0,
  `status` enum('new','under_review','approved','implemented','declined','rejected') DEFAULT 'new',
  `is_forwarded` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `approval_status` varchar(50) DEFAULT 'pending',
  `admin_id` int(11) DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `admin_reviewed_at` timestamp NULL DEFAULT NULL,
  `visibility_status` varchar(50) DEFAULT 'private'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `suggestion_categories`
--
DROP TABLE IF EXISTS `suggestion_categories`;
CREATE TABLE `suggestion_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `ticket_replies`
--
DROP TABLE IF EXISTS `ticket_replies`;
CREATE TABLE `ticket_replies` (
  `id` int(11) NOT NULL,
  `ticket_type` enum('complaint','suggestion') NOT NULL,
  `ticket_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `sender_role` enum('student','dean','admin') NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

ALTER TABLE `admin_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

ALTER TABLE `chatbot_conversations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

ALTER TABLE `chatbot_settings`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `chatbot_triggers`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `colleges`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

ALTER TABLE `complaints`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ticket_no` (`ticket_no`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `college_id` (`college_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `admin_id` (`admin_id`),
  ADD KEY `idx_approval_status` (`approval_status`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_date_of_incident` (`date_of_incident`),
  ADD KEY `idx_created_at` (`created_at`);

ALTER TABLE `complaint_categories`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `complaint_reactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_reaction` (`complaint_id`,`student_id`),
  ADD KEY `complaint_id` (`complaint_id`),
  ADD KEY `student_id` (`student_id`);

ALTER TABLE `dean_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `college_id` (`college_id`);

ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `programs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `college_id` (`college_id`);

ALTER TABLE `status_colors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `status_name` (`status_name`);

ALTER TABLE `student_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `student_number` (`student_number`),
  ADD KEY `college_id` (`college_id`),
  ADD KEY `fk_student_program` (`program_id`);

ALTER TABLE `suggestions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ticket_no` (`ticket_no`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `college_id` (`college_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `admin_id` (`admin_id`);

ALTER TABLE `suggestion_categories`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `ticket_replies`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

ALTER TABLE `admin_profiles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `chatbot_conversations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

ALTER TABLE `chatbot_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `chatbot_triggers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

ALTER TABLE `colleges`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `complaints`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `complaint_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

ALTER TABLE `complaint_reactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `dean_profiles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `programs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

ALTER TABLE `status_colors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `student_profiles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

ALTER TABLE `suggestions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `suggestion_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `ticket_replies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Foreign Key Constraints
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `admin_profiles`
  ADD CONSTRAINT `admin_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `chatbot_conversations`
  ADD CONSTRAINT `chatbot_conversations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `complaints`
  ADD CONSTRAINT `complaints_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `student_profiles` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `complaints_ibfk_2` FOREIGN KEY (`college_id`) REFERENCES `colleges` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `complaints_ibfk_3` FOREIGN KEY (`category_id`) REFERENCES `complaint_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `complaints_ibfk_4` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `complaint_reactions`
  ADD CONSTRAINT `complaint_reactions_ibfk_1` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `complaint_reactions_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `student_profiles` (`id`) ON DELETE CASCADE;

ALTER TABLE `dean_profiles`
  ADD CONSTRAINT `dean_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `dean_profiles_ibfk_2` FOREIGN KEY (`college_id`) REFERENCES `colleges` (`id`) ON DELETE SET NULL;

ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `programs`
  ADD CONSTRAINT `programs_ibfk_1` FOREIGN KEY (`college_id`) REFERENCES `colleges` (`id`) ON DELETE CASCADE;

ALTER TABLE `student_profiles`
  ADD CONSTRAINT `student_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_profiles_ibfk_2` FOREIGN KEY (`college_id`) REFERENCES `colleges` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_student_program` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE SET NULL;

ALTER TABLE `suggestions`
  ADD CONSTRAINT `suggestions_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `student_profiles` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `suggestions_ibfk_2` FOREIGN KEY (`college_id`) REFERENCES `colleges` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `suggestions_ibfk_3` FOREIGN KEY (`category_id`) REFERENCES `suggestion_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `suggestions_ibfk_4` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `ticket_replies`
  ADD CONSTRAINT `ticket_replies_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE;

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
