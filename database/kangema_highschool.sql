-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 12, 2026 at 05:46 PM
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
-- Database: `kangema_highschool`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_performance`
--

CREATE TABLE `academic_performance` (
  `id` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `mean_score` decimal(4,2) NOT NULL,
  `mean_grade` varchar(5) NOT NULL,
  `candidates` int(11) NOT NULL,
  `university_transition_rate` decimal(5,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `academic_performance`
--

INSERT INTO `academic_performance` (`id`, `year`, `mean_score`, `mean_grade`, `candidates`, `university_transition_rate`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 2020, 6.20, 'C', 150, 30.00, NULL, 1, '2026-08-24 21:24:46', '2026-08-24 21:24:46'),
(2, 2021, 6.92, 'C+', 120, 45.00, NULL, 1, '2026-08-24 21:43:05', '2026-08-24 21:43:05'),
(3, 2023, 7.50, 'B+', 200, 70.00, NULL, 1, '2026-08-24 21:45:04', '2026-08-24 21:45:04'),
(10, 2024, 8.09, 'B+', 400, 79.97, NULL, 1, '2026-08-25 00:46:37', '2026-08-25 00:46:37'),
(11, 2025, 7.54, 'B-', 500, 64.98, NULL, 1, '2026-08-25 00:47:18', '2026-08-25 00:47:18'),
(12, 2026, 9.12, 'A-', 400, 86.96, NULL, 3, '2026-08-25 01:17:55', '2026-08-25 01:17:55');

-- --------------------------------------------------------

--
-- Table structure for table `academic_results`
--

CREATE TABLE `academic_results` (
  `id` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `grade_band` varchar(5) NOT NULL,
  `student_count` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `academic_results`
--

INSERT INTO `academic_results` (`id`, `year`, `grade_band`, `student_count`) VALUES
(3, 2024, 'B-', 234),
(4, 2023, 'C+', 321),
(6, 2026, 'A', 31),
(7, 2026, 'A-', 21),
(8, 2026, 'B+', 12),
(9, 2026, 'B', 54),
(10, 2026, 'C+', 44),
(11, 2026, 'B-', 21),
(12, 2026, 'C-', 5),
(13, 2026, 'D+', 1),
(14, 2025, 'A', 6),
(15, 2025, 'A-', 3),
(16, 2025, 'B+', 43),
(17, 2025, 'B', 32),
(18, 2025, 'B-', 21),
(19, 2025, 'C+', 13),
(20, 2025, 'C-', 11);

-- --------------------------------------------------------

--
-- Table structure for table `achievements`
--

CREATE TABLE `achievements` (
  `id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `category` varchar(60) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `achievements`
--

INSERT INTO `achievements` (`id`, `title`, `description`, `year`, `category`, `created_at`) VALUES
(1, 'Strong Academic Performance', 'Kangema High School continues to strengthen academic performance through dedicated teaching, consistent assessment, and focused support for learners.', 2025, 'academic', '2026-08-25 00:52:45'),
(2, 'STEM Excellence', 'Students continue to develop practical skills and scientific thinking through active participation in science, technology, engineering, and mathematics activities.', 2025, 'stem', '2026-08-25 00:52:45'),
(3, 'Mathematics Improvement', 'The school has continued to strengthen Mathematics performance through regular practice, learner support, and targeted academic interventions.', 2025, 'academic', '2026-08-25 00:52:45'),
(4, 'Talent Development', 'Kangema High School provides opportunities for learners to develop their talents in academics, sports, creative arts, and other co-curricular activities.', 2025, 'co-curricular', '2026-08-25 00:52:45');

-- --------------------------------------------------------

--
-- Table structure for table `alumni`
--

CREATE TABLE `alumni` (
  `id` int(11) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `graduation_year` int(11) DEFAULT NULL,
  `admission_year` int(11) DEFAULT NULL,
  `class_stream` varchar(30) DEFAULT NULL,
  `admission_no` varchar(20) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `user_id` int(11) DEFAULT NULL,
  `applied_note` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `alumni`
--

INSERT INTO `alumni` (`id`, `full_name`, `graduation_year`, `admission_year`, `class_stream`, `admission_no`, `email`, `phone`, `status`, `user_id`, `applied_note`, `created_at`, `updated_at`) VALUES
(2, 'douglas mwangi njuguna', 2025, NULL, NULL, NULL, 'douglasnjuguna76@gmail.com', '0768466612', 'approved', 5, NULL, '2026-08-29 22:19:59', '2026-08-29 22:22:08'),
(5, 'douglas njuguna', 2012, 2004, '4B', NULL, 'douglasnjuguna74@gmail.com', '0768466612', 'approved', 6, NULL, '2026-08-29 23:25:07', '2026-08-29 23:26:59');

-- --------------------------------------------------------

--
-- Table structure for table `alumni_events`
--

CREATE TABLE `alumni_events` (
  `id` int(11) NOT NULL,
  `title` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `event_date` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `alumni_events`
--

INSERT INTO `alumni_events` (`id`, `title`, `description`, `event_date`, `created_at`) VALUES
(1, 'Alumni Homecoming Weekend', 'An opportunity for old students to reconnect, tour the school, meet current students and celebrate the school\'s achievements.', '2026-12-19', '2026-09-04 21:07:42'),
(2, 'Annual Alumni Fundraising Dinner', 'A gala dinner to raise funds for the school\'s development projects and scholarships for needy students.', '2026-11-28', '2026-09-04 21:07:42'),
(3, 'Mentorship & Careers Talk', 'Alumni from various professions share career guidance and mentorship with current students ahead of national exams.', '2026-10-17', '2026-09-04 21:07:42');

-- --------------------------------------------------------

--
-- Table structure for table `alumni_stories`
--

CREATE TABLE `alumni_stories` (
  `id` int(11) NOT NULL,
  `alumni_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `content` text NOT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `status` enum('draft','submitted','published','rejected') NOT NULL DEFAULT 'draft',
  `review_note` varchar(255) DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `alumni_stories`
--

INSERT INTO `alumni_stories` (`id`, `alumni_id`, `title`, `content`, `photo_path`, `status`, `review_note`, `published_at`, `created_at`, `updated_at`) VALUES
(5, 2, 'From KCSE to Campus, Hustling to Piloting: My Journey', 'My journey from KCSE to campus, through the challenges of hustling and building a career, has taught me that success is not always a straight path. Every setback, opportunity, and sacrifice has brought me closer to my dreams.\r\n\r\nMy Story\r\n\r\nAfter completing my KCSE, I stepped into a new chapter of my life with dreams, expectations, and many questions about the future. Like many young people, I knew where I wanted to go, but I did not always know exactly how I would get there.\r\n\r\nCampus: More Than Just a Degree\r\n\r\nJoining campus was an important milestone. I pursued my studies with the hope that education would open doors to a better future. But campus life taught me much more than what was written in books.\r\n\r\nThere were moments when things were difficult. I had to learn how to manage limited resources, make difficult decisions, and keep moving forward even when the results were not immediate.\r\n\r\nI discovered that a degree is important, but so are discipline, resilience, relationships, practical skills, and the willingness to keep learning.\r\n\r\nThe Hustling Season\r\n\r\nAfter campus came another reality: building a career.\r\n\r\nI had to hustle, look for opportunities, develop my skills, and sometimes take opportunities that were not exactly what I had imagined. There were days of uncertainty and moments when I questioned whether I was making progress.\r\n\r\nBut every experience taught me something.\r\n\r\nSome opportunities gave me money. Others gave me experience. Some introduced me to new people. Others taught me what I did not want. Together, they helped shape the person I was becoming.\r\n\r\nThe Dream of Piloting\r\n\r\nThrough all these seasons, I continued to hold on to a bigger dream — piloting.\r\n\r\nFor me, becoming a pilot represents more than flying an aircraft. It represents ambition, discipline, courage, and the willingness to pursue something that once seemed far away.\r\n\r\nThe journey toward the cockpit is another chapter, and I know it will require hard work, preparation, sacrifice, and patience.\r\n\r\nI Am Still Becoming\r\n\r\nLooking back, I have learned that success is not about having everything figured out from the beginning.\r\n\r\nSometimes you start with a dream.\r\n\r\nThen you study.\r\n\r\nYou struggle.\r\n\r\nYou hustle.\r\n\r\nYou learn.\r\n\r\nYou fail.\r\n\r\nYou try again.\r\n\r\nAnd slowly, the dream begins to look possible.\r\n\r\nMy journey from KCSE to campus, from campus to hustling, and from hustling toward piloting is still being written.\r\n\r\nI may not be where I ultimately want to be yet, but I am proud of how far I have come.\r\n\r\nThe destination is the dream. The journey is the story. And I am still flying toward mine.', '/uploads/alumni/images-1.jfif', 'published', NULL, '2026-08-29 22:56:47', '2026-08-29 22:54:42', '2026-08-29 22:56:47'),
(6, 5, 'From D+ to B+ in One Year: How I Transformed My Academic Journey', 'A D+ was not the end of my academic journey. Within one year, I transformed my performance to a B+, proving to myself that a difficult starting point does not have to determine the final destination.\r\n\r\nMy Journey from D+ to B+\r\n\r\nThere was a time when seeing a D+ on my academic record made me question what I was capable of achieving.\r\n\r\nIt was not the result I wanted. But instead of accepting it as a definition of my ability, I decided to treat it as a starting point.\r\n\r\nI gave myself one year to change the story.\r\n\r\nI Changed My Mindset\r\n\r\nThe first thing I changed was how I looked at my performance.\r\n\r\nI stopped telling myself that I was simply \"not good at school.\" Instead, I started asking a different question:\r\n\r\n\"What exactly am I doing wrong, and what can I change?\"\r\n\r\nThat question changed everything.\r\n\r\nI realized that improving academically was not about suddenly becoming the smartest person in the room. It was about becoming more intentional with my time, identifying my weaknesses, and consistently working on them.\r\n\r\nI Became More Disciplined\r\n\r\nI created a routine and became more serious about my studies.\r\n\r\nInstead of waiting until examinations were close, I started working consistently. I revised topics I struggled with, practiced questions, reviewed my mistakes, and sought help when I did not understand something.\r\n\r\nEvery small improvement mattered.\r\n\r\nI Learned From My Mistakes\r\n\r\nOne of the biggest changes was learning to look at mistakes differently.\r\n\r\nA wrong answer was no longer simply a failure. It became an opportunity to understand where I had gone wrong.\r\n\r\nI paid attention to the questions I repeatedly struggled with and worked on those areas until they became easier.\r\n\r\nOne Year Later\r\n\r\nAfter a year of consistent effort, the results were completely different.\r\n\r\nI moved from D+ to B+.\r\n\r\nThe grade itself was exciting, but what meant even more to me was knowing that I had changed my own belief about what was possible.\r\n\r\nThe journey taught me something I have carried with me ever since:\r\n\r\nYour current results are a snapshot, not your entire story.\r\n\r\nThe Lesson\r\n\r\nMy transition from D+ to B+ did not happen overnight.\r\n\r\nIt came from changing my mindset, becoming disciplined, studying consistently, learning from mistakes, and refusing to give up on myself.\r\n\r\nThat experience gave me confidence beyond academics. It taught me that when I set a clear goal and commit myself to the process, significant change is possible.\r\n\r\nToday, whenever I face a difficult challenge, I remember where I started.\r\n\r\nD+ was part of my story. B+ was proof that I could rewrite it.', '/uploads/alumni/glen.webp', 'published', NULL, '2026-08-29 23:42:51', '2026-08-29 23:40:54', '2026-08-29 23:42:51');

-- --------------------------------------------------------

--
-- Table structure for table `assets`
--

CREATE TABLE `assets` (
  `id` int(11) NOT NULL,
  `asset_tag` varchar(40) NOT NULL,
  `name` varchar(150) NOT NULL,
  `category` varchar(60) NOT NULL,
  `facility_id` int(11) DEFAULT NULL,
  `location_text` varchar(120) DEFAULT NULL,
  `condition_state` enum('good','fair','poor','condemned') NOT NULL DEFAULT 'good',
  `status` enum('active','under_repair','idle','disposed') NOT NULL DEFAULT 'active',
  `serial_number` varchar(80) DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `purchase_date` date DEFAULT NULL,
  `purchase_cost` decimal(12,2) DEFAULT NULL,
  `responsible_user` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `assets`
--

INSERT INTO `assets` (`id`, `asset_tag`, `name`, `category`, `facility_id`, `location_text`, `condition_state`, `status`, `serial_number`, `quantity`, `purchase_date`, `purchase_cost`, `responsible_user`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'KHS-AST-0001', 'douglas njuguna', 'Furniture', NULL, 'class', 'good', 'active', '2333', 1, '2026-08-26', 1000.00, 3, 'I removed claims such as “Top 3 in County” and “100% Mathematics Pass Rate” because those are specific factual achievements and shouldn\'t be presented as real unless Kangema High School has actually achieved and verified them.', '2026-08-25 01:20:56', '2026-08-25 01:20:56');

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

CREATE TABLE `assignments` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `subject` varchar(100) NOT NULL,
  `year` smallint(6) NOT NULL,
  `term` tinyint(4) NOT NULL DEFAULT 1,
  `description` varchar(500) DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `status` enum('draft','published','archived') NOT NULL DEFAULT 'draft',
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `assignments`
--

INSERT INTO `assignments` (`id`, `title`, `subject`, `year`, `term`, `description`, `file_path`, `uploaded_by`, `status`, `published_at`, `created_at`, `updated_at`) VALUES
(2, 'Form 2 Mathematics End-Term 1 Examination', 'Mathematics', 2026, 1, 'Complete Form 2 Mathematics examination paper for Term 1.', '/uploads/assignments/form-2-mathematics-term-1-exam.docx', 1, 'published', '2026-09-07 22:23:56', '2026-09-07 22:23:56', '2026-09-07 22:23:56'),
(3, 'KCSE Mathematics Paper 1 Practice', 'Mathematics', 2026, 2, 'Paper 1 practice paper under examination conditions.', '/uploads/assignments/kcse-mathematics-paper-1-practice.docx', 1, 'published', '2026-09-07 22:23:56', '2026-09-07 22:23:56', '2026-09-07 22:23:56'),
(4, 'Form 2 Computer Studies End-Term 1 Examination', 'Computer Studies', 2026, 1, 'Form 2 Computer Studies examination paper for Term 1.', '/uploads/assignments/form-2-computer-studies-term-1-exam.doc', 1, 'published', '2026-09-07 22:23:56', '2026-09-07 22:23:56', '2026-09-07 22:23:56'),
(5, 'ICT Practical Assignment: Microsoft Publisher', 'Computer Studies', 2026, 2, 'Practical work set covering Microsoft Publisher skills (25 questions).', '/uploads/assignments/ict-practical-microsoft-publisher.docx', 1, 'published', '2026-09-07 22:23:56', '2026-09-07 22:23:56', '2026-09-07 22:23:56'),
(7, 'PAPER 2 exam', 'Computer Studies', 2026, 2, 'read and make notes', '/uploads/assignments/attachment-letter.pdf', 11, 'published', '2026-09-11 20:40:15', '2026-09-11 21:40:15', '2026-09-11 21:40:15');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(120) NOT NULL,
  `entity` varchar(80) DEFAULT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `entity`, `entity_id`, `details`, `ip_address`, `created_at`) VALUES
(1, 1, 'login', 'users', 1, '', '::1', '2026-08-24 21:10:44'),
(2, 1, 'update', 'school_settings', NULL, 'General settings updated', '::1', '2026-08-24 21:22:12'),
(3, 1, 'update', 'school_settings', NULL, 'General settings updated', '::1', '2026-08-24 21:23:30'),
(4, 1, 'create', 'academic_performance', 1, 'Year 2020', '::1', '2026-08-24 21:24:46'),
(5, 1, 'create', 'academic_performance', 2, 'Year 2021', '::1', '2026-08-24 21:43:05'),
(6, 1, 'create', 'academic_performance', 3, 'Year 2023', '::1', '2026-08-24 21:45:04'),
(7, 1, 'publish', 'results_publication', 2020, 'Year 2020', '::1', '2026-08-24 21:46:37'),
(8, 1, 'publish', 'results_publication', 2023, 'Year 2023', '::1', '2026-08-24 21:46:40'),
(9, 1, 'publish', 'results_publication', 2021, 'Year 2021', '::1', '2026-08-24 21:46:43'),
(10, 1, 'create', 'fees_structure', 1, 'Form 4 Y2026 T2 = 100000', '::1', '2026-08-24 22:07:44'),
(11, 1, 'create', 'fees_structure', 2, 'Form 1 Y2026 T1 = 90000', '::1', '2026-08-24 22:08:18'),
(12, 1, 'create', 'fees_structure', 3, 'Form 3 Y2026 T1 = 190990', '::1', '2026-08-24 22:09:40'),
(13, 1, 'create', 'fees_structure', 4, 'Form 1 Y2025 T1 = 23456', '::1', '2026-08-24 22:30:25'),
(14, 1, 'create', 'fees_structure', 5, 'Form 2 Y2026 T3 = 7687', '::1', '2026-08-24 22:36:29'),
(15, NULL, 'status_Under_Review', 'enquiries', 1, 'reviewing', NULL, '2026-08-24 22:51:15'),
(16, NULL, 'status_Responded', 'enquiries', 1, 'replied by email', NULL, '2026-08-24 22:51:15'),
(17, NULL, 'status_Closed', 'enquiries', 1, '', NULL, '2026-08-24 22:51:15'),
(18, NULL, 'status_Assigned', 'maintenance_reports', 1, '', NULL, '2026-08-24 22:51:15'),
(19, NULL, 'status_In_Progress', 'maintenance_reports', 1, '', NULL, '2026-08-24 22:51:15'),
(20, NULL, 'status_Completed', 'maintenance_reports', 1, '', NULL, '2026-08-24 22:51:15'),
(21, NULL, 'status_Verified', 'maintenance_reports', 1, '', NULL, '2026-08-24 22:51:15'),
(22, NULL, 'status_Assigned', 'feedback_submissions', 1, '', NULL, '2026-08-24 22:51:15'),
(23, NULL, 'status_Investigating', 'feedback_submissions', 1, '', NULL, '2026-08-24 22:51:15'),
(24, NULL, 'status_Resolved', 'feedback_submissions', 1, 'done', NULL, '2026-08-24 22:51:15'),
(25, NULL, 'status_Under_Review', 'enquiries', 2, 'reviewing', NULL, '2026-08-24 22:54:35'),
(26, NULL, 'status_Responded', 'enquiries', 2, 'replied by email', NULL, '2026-08-24 22:54:35'),
(27, NULL, 'status_Closed', 'enquiries', 2, '', NULL, '2026-08-24 22:54:35'),
(28, NULL, 'status_Assigned', 'maintenance_reports', 2, '', NULL, '2026-08-24 22:54:35'),
(29, NULL, 'status_In_Progress', 'maintenance_reports', 2, '', NULL, '2026-08-24 22:54:35'),
(30, NULL, 'status_Completed', 'maintenance_reports', 2, '', NULL, '2026-08-24 22:54:35'),
(31, NULL, 'status_Verified', 'maintenance_reports', 2, '', NULL, '2026-08-24 22:54:35'),
(32, NULL, 'status_Assigned', 'feedback_submissions', 2, '', NULL, '2026-08-24 22:54:35'),
(33, NULL, 'status_Investigating', 'feedback_submissions', 2, '', NULL, '2026-08-24 22:54:35'),
(34, NULL, 'status_Resolved', 'feedback_submissions', 2, 'done', NULL, '2026-08-24 22:54:35'),
(35, NULL, 'status_Approved', 'news', 1, 'fast-track', NULL, '2026-08-24 22:54:35'),
(36, NULL, 'status_Published', 'news', 1, '', NULL, '2026-08-24 22:54:35'),
(37, 1, 'status_Approved', 'news', 2, 'Published at creation', '::1', '2026-08-24 23:11:09'),
(38, 1, 'status_Published', 'news', 2, 'Published at creation', '::1', '2026-08-24 23:11:09'),
(39, 1, 'create', 'news', 2, 'School Reopens After Half-Term', '::1', '2026-08-24 23:11:09'),
(40, 1, 'create', 'users', 3, 'douglas njuguna (manager)', '::1', '2026-08-24 23:47:45'),
(41, 1, 'logout', 'users', 1, '', '::1', '2026-08-24 23:52:07'),
(42, 3, 'login', 'users', 3, '', '::1', '2026-08-24 23:52:31'),
(43, 3, 'logout', 'users', 3, '', '::1', '2026-08-24 23:54:19'),
(44, 1, 'login', 'users', 1, '', '::1', '2026-08-24 23:54:31'),
(45, 1, 'logout', 'users', 1, '', '::1', '2026-08-24 23:57:22'),
(46, 1, 'login', 'users', 1, '', '::1', '2026-08-24 23:57:43'),
(47, 1, 'assign', 'feedback_submissions', 3, 'Assigned to user #3', '::1', '2026-08-25 00:13:33'),
(48, 1, 'status_Assigned', 'feedback_submissions', 3, 'give 2 days', '::1', '2026-08-25 00:14:30'),
(49, 1, 'update', 'maintenance_reports', 3, '', '::1', '2026-08-25 00:18:17'),
(50, 1, 'create', 'academic_performance', 10, 'Year 2024', '::1', '2026-08-25 00:46:37'),
(51, 1, 'create', 'academic_performance', 11, 'Year 2025', '::1', '2026-08-25 00:47:18'),
(52, 1, 'logout', 'users', 1, '', '::1', '2026-08-25 01:09:56'),
(53, 3, 'login', 'users', 3, '', '::1', '2026-08-25 01:10:19'),
(54, NULL, 'status_Under_Review', 'enquiries', 6, 'reviewing', NULL, '2026-08-25 01:14:42'),
(55, NULL, 'status_Responded', 'enquiries', 6, 'replied by email', NULL, '2026-08-25 01:14:42'),
(56, NULL, 'status_Closed', 'enquiries', 6, '', NULL, '2026-08-25 01:14:42'),
(57, NULL, 'status_Assigned', 'maintenance_reports', 4, '', NULL, '2026-08-25 01:14:42'),
(58, NULL, 'status_In_Progress', 'maintenance_reports', 4, '', NULL, '2026-08-25 01:14:42'),
(59, NULL, 'status_Completed', 'maintenance_reports', 4, '', NULL, '2026-08-25 01:14:42'),
(60, NULL, 'status_Verified', 'maintenance_reports', 4, '', NULL, '2026-08-25 01:14:42'),
(61, NULL, 'status_Assigned', 'feedback_submissions', 4, '', NULL, '2026-08-25 01:14:42'),
(62, NULL, 'status_Investigating', 'feedback_submissions', 4, '', NULL, '2026-08-25 01:14:42'),
(63, NULL, 'status_Resolved', 'feedback_submissions', 4, 'done', NULL, '2026-08-25 01:14:42'),
(64, NULL, 'status_Approved', 'news', 3, 'fast-track', NULL, '2026-08-25 01:14:42'),
(65, NULL, 'status_Published', 'news', 3, '', NULL, '2026-08-25 01:14:42'),
(66, 3, 'publish', 'results_publication', 2025, 'Year 2025', '::1', '2026-08-25 01:16:44'),
(67, 3, 'publish', 'results_publication', 2024, 'Year 2024', '::1', '2026-08-25 01:16:48'),
(68, 3, 'create', 'academic_performance', 12, 'Year 2026', '::1', '2026-08-25 01:17:55'),
(69, 3, 'logout', 'users', 3, '', '::1', '2026-08-25 01:18:12'),
(70, 1, 'login', 'users', 1, '', '::1', '2026-08-25 01:19:19'),
(71, 1, 'create', 'assets', 1, 'KHS-AST-0001 — douglas njuguna', '::1', '2026-08-25 01:20:56'),
(72, 1, 'create', 'subjects', 9, 'Computer Studies 2025', '::1', '2026-08-25 01:22:35'),
(73, 1, 'publish', 'results_publication', 2026, 'Year 2026', '::1', '2026-08-25 01:22:43'),
(74, 1, 'create', 'events', 1, 'douglas njuguna', '::1', '2026-08-25 01:26:33'),
(75, 1, 'unpublish', 'results_publication', 2026, 'Year 2026', '::1', '2026-08-25 01:56:11'),
(76, 1, 'publish', 'results_publication', 2026, 'Year 2026', '::1', '2026-08-25 01:56:39'),
(77, 1, 'create', 'development_projects', 1, 'douglas njuguna', '::1', '2026-08-25 02:07:46'),
(78, 1, 'status_Completed', 'development_projects', 1, '', '::1', '2026-08-25 02:08:17'),
(79, 1, 'create', 'development_projects', 2, 'douglas njuguna', '::1', '2026-08-25 02:09:12'),
(80, 1, 'login', 'users', 1, '', '::1', '2026-08-25 22:21:48'),
(81, 1, 'login', 'users', 1, '', '::1', '2026-08-26 19:44:21'),
(82, 1, 'update', 'maintenance_reports', 5, '', '::1', '2026-08-26 19:50:15'),
(83, 1, 'status_Assigned', 'maintenance_reports', 5, '', '::1', '2026-08-26 19:50:51'),
(84, 1, 'create', 'academic_results', 1, '2026 A = 300', '::1', '2026-08-26 19:52:45'),
(85, 1, 'create', 'subjects', 10, 'Business Studies 2026', '::1', '2026-08-26 19:59:48'),
(86, 1, 'create', 'subjects', 11, 'English 2026', '::1', '2026-08-26 20:00:00'),
(87, 1, 'create', 'subjects', 12, 'Christian Religious Education 2026', '::1', '2026-08-26 20:00:21'),
(88, 1, 'create', 'subjects', 13, 'Home Science 2026', '::1', '2026-08-26 20:00:31'),
(89, 1, 'create', 'subjects', 14, 'Biology 2026', '::1', '2026-08-26 20:00:44'),
(90, 1, 'create', 'subjects', 15, 'Agriculture 2026', '::1', '2026-08-26 20:02:17'),
(91, 1, 'create', 'academic_results', 2, '2025 B+ = 456', '::1', '2026-08-26 20:02:47'),
(92, 1, 'create', 'academic_results', 3, '2024 B- = 234', '::1', '2026-08-26 20:03:02'),
(93, 1, 'create', 'academic_results', 4, '2023 C+ = 321', '::1', '2026-08-26 20:03:18'),
(94, 1, 'update', 'academic_results', 1, '2026 A = 411', '::1', '2026-08-26 20:04:12'),
(95, 1, 'update', 'school_settings', NULL, 'General settings updated', '::1', '2026-08-26 20:14:00'),
(96, 1, 'login', 'users', 1, '', '::1', '2026-08-26 20:15:38'),
(97, 1, 'create', 'facilities', 1, 'Dormitory', '::1', '2026-08-26 20:20:10'),
(98, 1, 'create', 'best_students', 1, 'douglas njuguna 2026', '::1', '2026-08-26 20:26:15'),
(99, 1, 'update', 'best_students', 1, 'douglas njuguna 2026', '::1', '2026-08-26 20:41:57'),
(100, 1, 'update', 'best_students', 1, 'douglas njuguna 2026', '::1', '2026-08-26 20:42:20'),
(101, 1, 'create', 'facilities', 2, 'Fully Functional Labs', '::1', '2026-08-26 20:47:03'),
(102, 1, 'update', 'best_students', 1, 'douglas njuguna 2026', '::1', '2026-08-26 20:47:35'),
(103, 1, 'create', 'facilities', 3, 'Spacious & Modern Classrooms', '::1', '2026-08-26 21:04:37'),
(104, 1, 'create', 'events', 2, 'Celebrating Talent Through Drama', '::1', '2026-08-26 21:12:01'),
(105, 1, 'status_Approved', 'news', 4, 'Approved at creation', '::1', '2026-08-26 21:15:24'),
(106, 1, 'create', 'news', 4, 'Welcoming New Teachers to Our Team', '::1', '2026-08-26 21:15:24'),
(107, 1, 'status_Published', 'news', 4, 'Changed via article editor', '::1', '2026-08-26 21:16:08'),
(108, 1, 'update', 'news', 4, 'Welcoming New Teachers to Our Team', '::1', '2026-08-26 21:16:08'),
(109, 1, 'status_Approved', 'news', 5, 'Published at creation', '::1', '2026-08-26 22:39:58'),
(110, 1, 'status_Published', 'news', 5, 'Published at creation', '::1', '2026-08-26 22:39:58'),
(111, 1, 'create', 'news', 5, 'Rising Through Sports', '::1', '2026-08-26 22:39:58'),
(112, 1, 'update', 'news', 5, 'Rising Through Sports', '::1', '2026-08-26 22:43:40'),
(113, 1, 'create', 'blogs', 1, 'Sports Excellence: Building Talent and Teamwork', '::1', '2026-08-26 22:46:34'),
(114, 1, 'update', 'blogs', 1, 'Sports Excellence: Building Talent and Teamwork', '::1', '2026-08-26 22:46:43'),
(115, 1, 'login', 'users', 1, '', '::1', '2026-08-27 21:06:28'),
(116, 1, 'update', 'school_settings', NULL, 'General settings updated', '::1', '2026-08-27 21:08:22'),
(117, 1, 'create', 'documents', 1, 'At Kangema High School', '::1', '2026-08-27 21:24:27'),
(118, 1, 'status_Reviewed', 'documents', 1, '', '::1', '2026-08-27 21:25:17'),
(119, 1, 'status_Approved', 'documents', 1, '', '::1', '2026-08-27 21:25:20'),
(120, 1, 'status_Published', 'documents', 1, '', '::1', '2026-08-27 21:25:24'),
(121, 1, 'create', 'best_students', 2, 'jeremy onyango 2025', '::1', '2026-08-27 21:40:28'),
(122, 1, 'create', 'best_students', 3, 'Hilton kirango 2024', '::1', '2026-08-27 21:43:14'),
(123, 1, 'login', 'users', 1, '', '::1', '2026-08-29 21:25:13'),
(124, 1, 'create', 'blogs', 2, 'Kangema High School Celebrates Strong 2025 Academic Performance', '::1', '2026-08-29 21:33:01'),
(125, 1, 'update', 'blogs', 2, 'Kangema High School Celebrates Strong 2025 Academic Performance', '::1', '2026-08-29 21:36:24'),
(126, 1, 'create', 'blogs', 3, 'A Journey of Excellence from Form One to KCSE', '::1', '2026-08-29 21:44:22'),
(127, 1, 'update', 'blogs', 2, 'Kangema High School Celebrates Strong 2025 Academic Performance', '::1', '2026-08-29 21:50:40'),
(128, 1, 'update', 'blogs', 1, 'Sports Excellence: Building Talent and Teamwork', '::1', '2026-08-29 21:51:21'),
(129, 1, 'create', 'alumni', 2, 'Application received for douglas mwangi njuguna', '::1', '2026-08-29 22:19:59'),
(130, 1, 'approve', 'alumni', 2, 'Account created (douglasnjuguna76) for douglas mwangi njuguna', '::1', '2026-08-29 22:22:08'),
(131, 1, 'logout', 'users', 1, '', '::1', '2026-08-29 22:23:16'),
(132, 5, 'login', 'users', 5, '', '::1', '2026-08-29 22:24:01'),
(133, 5, 'create', 'alumni_stories', 3, 'Story by douglas mwangi njuguna', '::1', '2026-08-29 22:26:30'),
(134, 5, 'logout', 'users', 5, '', '::1', '2026-08-29 22:27:18'),
(135, 1, 'login', 'users', 1, '', '::1', '2026-08-29 22:29:24'),
(136, 1, 'approve', 'alumni_stories', 3, 'Story published', '::1', '2026-08-29 22:30:51'),
(137, 1, 'logout', 'users', 1, '', '::1', '2026-08-29 22:31:37'),
(138, 1, 'login', 'users', 1, '', '::1', '2026-08-29 22:41:55'),
(139, 1, 'update', 'users', 1, 'Password changed by self', '::1', '2026-08-29 22:42:40'),
(140, 1, 'update', 'users', 5, 'Password changed for alumnus douglas mwangi njuguna', '::1', '2026-08-29 22:46:08'),
(141, 1, 'logout', 'users', 1, '', '::1', '2026-08-29 22:50:31'),
(142, 5, 'login', 'users', 5, '', '::1', '2026-08-29 22:53:33'),
(143, 5, 'create', 'alumni_stories', 5, 'Story by douglas mwangi njuguna', '::1', '2026-08-29 22:54:42'),
(144, 5, 'update', 'alumni_stories', 5, 'Story updated by douglas mwangi njuguna', '::1', '2026-08-29 22:54:49'),
(145, 5, 'logout', 'users', 5, '', '::1', '2026-08-29 22:55:42'),
(146, 1, 'login', 'users', 1, '', '::1', '2026-08-29 22:56:10'),
(147, 1, 'approve', 'alumni_stories', 5, 'Story published', '::1', '2026-08-29 22:56:47'),
(148, 1, 'logout', 'users', 1, '', '::1', '2026-08-29 22:57:29'),
(149, NULL, 'create', 'alumni', 5, 'Application received for douglas njuguna', '::1', '2026-08-29 23:25:07'),
(150, 1, 'login', 'users', 1, '', '::1', '2026-08-29 23:26:32'),
(151, 1, 'approve', 'alumni', 5, 'Account created (douglasnjuguna74) for douglas njuguna', '::1', '2026-08-29 23:26:59'),
(152, 1, 'update', 'users', 6, 'Password changed for alumnus douglas njuguna', '::1', '2026-08-29 23:28:03'),
(153, 1, 'logout', 'users', 1, '', '::1', '2026-08-29 23:37:06'),
(154, 6, 'login', 'users', 6, '', '::1', '2026-08-29 23:37:56'),
(155, 6, 'create', 'alumni_stories', 6, 'Story by douglas njuguna', '::1', '2026-08-29 23:40:54'),
(156, 6, 'logout', 'users', 6, '', '::1', '2026-08-29 23:41:43'),
(157, 1, 'login', 'users', 1, '', '::1', '2026-08-29 23:42:14'),
(158, 1, 'approve', 'alumni_stories', 6, 'Story published', '::1', '2026-08-29 23:42:51'),
(159, 1, 'login', 'users', 1, '', '::1', '2026-08-30 12:02:16'),
(160, 1, 'update', 'leadership', 1, 'jeremy onyango', '::1', '2026-08-30 12:08:40'),
(161, 1, 'update', 'leadership', 2, 'Maona .Q Kimanu', '::1', '2026-08-30 12:09:45'),
(162, 1, 'login', 'users', 1, '', '::1', '2026-08-30 19:49:11'),
(163, 1, 'create', 'leadership', 3, 'Hilton kirango', '::1', '2026-08-30 19:58:44'),
(164, 1, 'update', 'leadership', 2, 'Maona .Q Kimanu', '::1', '2026-08-30 19:58:59'),
(165, 1, 'create', 'leadership', 4, 'douglas mwangi njuguna', '::1', '2026-08-30 20:00:18'),
(166, 1, 'create', 'leadership', 5, 'Kimende L.', '::1', '2026-08-30 20:04:58'),
(167, 1, 'create', 'leadership', 6, 'Jeff M Koinange', '::1', '2026-08-30 20:06:30'),
(168, 1, 'create', 'leadership', 7, 'Manase J. Kimotho', '::1', '2026-08-30 20:07:53'),
(169, 1, 'create', 'leadership', 8, 'kawaya w. waweru', '::1', '2026-08-30 20:09:26'),
(170, 1, 'create', 'leadership', 9, 'Maona .Q Kimanu', '::1', '2026-08-30 20:11:07'),
(171, 1, 'create', 'leadership', 10, 'Mary Maina', '::1', '2026-08-30 20:11:55'),
(172, 1, 'create', 'leadership', 11, 'Martin M', '::1', '2026-08-30 20:13:14'),
(173, 1, 'update', 'leadership', 9, 'Maona .Q Kimanu', '::1', '2026-08-30 20:14:03'),
(174, 1, 'update', 'leadership', 11, 'Martin M', '::1', '2026-08-30 20:14:40'),
(175, 1, 'create', 'leadership', 12, 'Jeff Nyaga', '::1', '2026-08-30 20:15:40'),
(176, 1, 'update', 'leadership', 12, 'Jeff Nyaga', '::1', '2026-08-30 20:15:57'),
(177, 1, 'create', 'academic_results', 5, '2026 B+ = 411', '::1', '2026-08-30 20:17:56'),
(178, 1, 'delete', 'academic_results', 1, '', '::1', '2026-08-30 20:18:05'),
(179, 1, 'delete', 'academic_results', 5, '', '::1', '2026-08-30 20:18:09'),
(180, 1, 'create', 'academic_results', 6, '2026 A = 34', '::1', '2026-08-30 20:18:15'),
(181, 1, 'create', 'academic_results', 7, '2026 A- = 21', '::1', '2026-08-30 20:18:22'),
(182, 1, 'create', 'academic_results', 8, '2026 B+ = 12', '::1', '2026-08-30 20:18:32'),
(183, 1, 'create', 'academic_results', 9, '2026 B = 54', '::1', '2026-08-30 20:18:42'),
(184, 1, 'create', 'academic_results', 10, '2026 C+ = 44', '::1', '2026-08-30 20:18:56'),
(185, 1, 'create', 'academic_results', 11, '2026 B- = 21', '::1', '2026-08-30 20:19:05'),
(186, 1, 'create', 'academic_results', 12, '2026 C- = 5', '::1', '2026-08-30 20:19:19'),
(187, 1, 'create', 'academic_results', 13, '2026 D+ = 1', '::1', '2026-08-30 20:19:30'),
(188, 1, 'delete', 'academic_results', 2, '', '::1', '2026-08-30 20:20:04'),
(189, 1, 'create', 'academic_results', 14, '2025 A = 6', '::1', '2026-08-30 20:20:12'),
(190, 1, 'status_Approved', 'development_projects', 2, '', '::1', '2026-08-30 20:48:23'),
(191, 1, 'status_Funded', 'development_projects', 2, '', '::1', '2026-08-30 20:51:25'),
(192, 1, 'status_In_Progress', 'development_projects', 2, '', '::1', '2026-08-30 20:51:30'),
(193, 1, 'status_Completed', 'development_projects', 2, '', '::1', '2026-08-30 20:51:33'),
(194, 1, 'assign', 'feedback_submissions', 5, 'Assigned to user #5', '::1', '2026-08-30 20:52:13'),
(195, 1, 'status_Assigned', 'feedback_submissions', 5, '', '::1', '2026-08-30 20:52:21'),
(196, 1, 'status_Investigating', 'feedback_submissions', 5, '', '::1', '2026-08-30 20:52:38'),
(197, 1, 'login', 'users', 1, '', '::1', '2026-09-01 20:20:30'),
(198, 1, 'create', 'academic_results', 15, '2025 A- = 3', '::1', '2026-09-01 20:37:30'),
(199, 1, 'create', 'academic_results', 16, '2025 B+ = 43', '::1', '2026-09-01 20:37:39'),
(200, 1, 'create', 'academic_results', 17, '2025 B = 32', '::1', '2026-09-01 20:38:07'),
(201, 1, 'create', 'academic_results', 18, '2025 B- = 21', '::1', '2026-09-01 20:38:14'),
(202, 1, 'create', 'academic_results', 19, '2025 C+ = 13', '::1', '2026-09-01 20:38:24'),
(203, 1, 'create', 'academic_results', 20, '2025 C- = 11', '::1', '2026-09-01 20:38:38'),
(204, 1, 'update', 'development_projects', 2, 'Construction of a Modern Science Laboratory', '::1', '2026-09-01 20:53:59'),
(205, 1, 'update', 'development_projects', 2, 'Construction of a Modern Science Laboratory', '::1', '2026-09-01 20:54:31'),
(206, 1, 'create', 'development_projects', 3, 'Construction of a Modern School Library', '::1', '2026-09-01 20:55:48'),
(207, 1, 'create', 'development_projects', 4, 'Construction of a New Boys’ Dormitory', '::1', '2026-09-01 20:57:43'),
(208, 1, 'delete', 'development_projects', 1, 'douglas njuguna', '::1', '2026-09-01 21:00:31'),
(209, 1, 'update', 'development_projects', 3, 'Construction of a Modern School Library', '::1', '2026-09-01 21:01:31'),
(210, 1, 'create', 'financial_documents', 2, 'Financial Performance Report', '::1', '2026-09-01 21:10:10'),
(211, NULL, 'create', 'newsletter_subscribers', 4, 'daggie841@gmail.com', '10.31.66.100', '2026-09-01 21:21:10'),
(212, 1, 'create', 'financial_documents', 3, 'Annual School Financial and Development Report', '::1', '2026-09-01 21:49:12'),
(213, 1, 'create', 'development_projects', 5, 'Construction of a Modern Dining Hall', '::1', '2026-09-01 21:58:28'),
(214, 1, 'status_Approved', 'development_projects', 5, '', '::1', '2026-09-01 21:58:41'),
(215, 1, 'create', 'financial_documents', 4, 'erxgregtr', '::1', '2026-09-01 22:00:26'),
(216, 1, 'status_Funded', 'development_projects', 5, '', '::1', '2026-09-01 22:03:06'),
(217, 1, 'create', 'newsletter_dispatches', 0, 'Dispatch \"Term 2, 2026 Edition A Term of Growth, Achievement and Progress\" to 1 subscribers', '::1', '2026-09-01 22:08:51'),
(218, 1, 'create', 'blogs', 4, 'Kangema High School Continues to Invest in Better Learning Facilities', '::1', '2026-09-01 22:15:21'),
(219, 1, 'status_Approved', 'news', 6, 'Published at creation', '::1', '2026-09-01 22:21:08'),
(220, 1, 'status_Published', 'news', 6, 'Published at creation', '::1', '2026-09-01 22:21:08'),
(221, 1, 'create', 'news', 6, 'Academic Excellence Day', '::1', '2026-09-01 22:21:08'),
(222, 1, 'login', 'users', 1, '', '::1', '2026-09-02 20:13:52'),
(223, 1, 'update', 'school_settings', NULL, 'Foundation section updated', '::1', '2026-09-02 20:24:38'),
(224, 1, 'update', 'school_settings', NULL, 'Foundation section updated', '::1', '2026-09-02 20:24:49'),
(225, 1, 'update', 'school_settings', NULL, 'General settings updated', '::1', '2026-09-02 21:30:35'),
(226, 1, 'update', 'school_settings', NULL, 'General settings updated', '::1', '2026-09-02 21:46:12'),
(227, 1, 'create', 'newsletter_dispatches', 0, 'Dispatch \"Request for Login Credentials\" to 1 subscribers', '::1', '2026-09-02 21:55:26'),
(228, 1, 'create', 'newsletter_dispatches', 0, 'Dispatch \"Education extends beyond the classroom\" to 1 subscribers', '::1', '2026-09-02 22:08:08'),
(229, 1, 'create', 'users', 7, 'Hettie McClure (Qwe)', '::1', '2026-09-02 22:12:06'),
(230, 1, 'logout', 'users', 1, '', '::1', '2026-09-02 22:13:26'),
(231, 7, 'login', 'users', 7, '', '::1', '2026-09-02 22:13:35'),
(232, 7, 'assign', 'maintenance_reports', 3, 'Assigned to user #5', '::1', '2026-09-02 22:14:33'),
(233, 7, 'update', 'maintenance_reports', 3, '', '::1', '2026-09-02 22:14:44'),
(234, 7, 'status_Assigned', 'maintenance_reports', 3, '', '::1', '2026-09-02 22:15:19'),
(235, 7, 'status_In_Progress', 'maintenance_reports', 3, '', '::1', '2026-09-02 22:15:31'),
(236, 7, 'update', 'users', 7, 'Profile photo uploaded by self', '::1', '2026-09-02 22:16:39'),
(237, 7, 'logout', 'users', 7, '', '::1', '2026-09-02 22:19:07'),
(238, NULL, 'login', 'users', 9, '', '127.0.0.1', '2026-09-02 22:24:54'),
(239, 1, 'login', 'users', 1, '', '::1', '2026-09-02 22:47:30'),
(240, 1, 'login', 'users', 1, '', '10.31.66.100', '2026-09-04 21:57:23'),
(241, 1, 'login', 'users', 1, '', '10.31.66.100', '2026-09-04 22:01:40'),
(242, 1, 'update', 'academic_results', 6, '2026 A = 31', '10.31.66.100', '2026-09-04 22:03:06'),
(243, 1, 'update', 'facilities', 3, 'Spacious & Modern Classrooms', '10.31.66.100', '2026-09-04 22:05:31'),
(244, 1, 'update', 'facilities', 3, 'Spacious & Modern Classrooms', '10.31.66.100', '2026-09-04 22:05:42'),
(245, 1, 'status_Assigned', 'maintenance_reports', 6, '', '10.31.66.100', '2026-09-04 22:07:27'),
(246, 1, 'assign', 'enquiries', 5, 'Assigned to user #7', '10.31.66.100', '2026-09-04 22:10:14'),
(247, 1, 'status_Under_Review', 'enquiries', 5, 'Working on it', '10.31.66.100', '2026-09-04 22:10:44'),
(248, 1, 'login', 'users', 1, '', '::1', '2026-09-04 22:12:54'),
(249, 1, 'login', 'users', 1, '', '10.31.66.100', '2026-09-04 22:49:14'),
(250, 1, 'update', 'users', 1, 'Profile photo uploaded by self', '10.31.66.100', '2026-09-04 22:50:47'),
(251, 1, 'update', 'news', 13, 'Students Shine at County Science and Engineering Congress', '10.31.66.100', '2026-09-04 23:05:28'),
(252, 1, 'update', 'news', 13, 'Students Shine at County Science and Engineering Congress', '10.31.66.100', '2026-09-04 23:05:32'),
(253, 1, 'login', 'users', 1, '', '::1', '2026-09-07 22:28:55'),
(254, 1, 'logout', 'users', 1, '', '::1', '2026-09-07 22:38:34'),
(255, NULL, 'create', 'users', 10, 'Teacher registration: Test Teacher (testteacher7062)', '::1', '2026-09-10 23:53:01'),
(256, NULL, 'login', 'users', 10, '', '::1', '2026-09-10 23:53:49'),
(257, NULL, 'create', 'assignments', 6, 'Mathematics Y2026 T3: End-to-End Test Assignment (teacher upload)', '::1', '2026-09-10 23:55:25'),
(258, NULL, 'delete', 'assignments', 6, 'Mathematics Y2026 T3: End-to-End Test Assignment (teacher: 10)', '::1', '2026-09-10 23:56:05'),
(259, NULL, 'create', 'users', 11, 'Teacher registration: mary moraa (mary)', '::1', '2026-09-11 00:01:05'),
(260, 1, 'login', 'users', 1, '', '::1', '2026-09-11 00:02:01'),
(261, 1, 'status', 'users', 11, 'Activated — mary moraa (mary)', '::1', '2026-09-11 00:03:08'),
(262, 1, 'logout', 'users', 1, '', '::1', '2026-09-11 00:03:20'),
(263, 11, 'login', 'users', 11, '', '::1', '2026-09-11 00:03:23'),
(264, 11, 'logout', 'users', 11, '', '::1', '2026-09-11 00:04:44'),
(265, 7, 'login', 'users', 7, '', '::1', '2026-09-11 00:04:47'),
(266, 7, 'logout', 'users', 7, '', '::1', '2026-09-11 00:05:14'),
(267, 1, 'login', 'users', 1, '', '::1', '2026-09-11 00:05:19'),
(268, 11, 'login', 'users', 11, '', '::1', '2026-09-11 21:38:44'),
(269, 11, 'create', 'assignments', 7, 'Computer Studies Y2026 T2: PAPER 2 exam (teacher upload)', '::1', '2026-09-11 21:40:15'),
(270, 11, 'logout', 'users', 11, '', '::1', '2026-09-11 21:57:21');

-- --------------------------------------------------------

--
-- Table structure for table `best_students`
--

CREATE TABLE `best_students` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `year` smallint(5) UNSIGNED NOT NULL,
  `grade` varchar(3) NOT NULL,
  `points` decimal(4,1) DEFAULT NULL,
  `course` varchar(120) DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `sort_order` tinyint(3) UNSIGNED DEFAULT 0,
  `is_featured` tinyint(1) DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `best_students`
--

INSERT INTO `best_students` (`id`, `full_name`, `year`, `grade`, `points`, `course`, `photo_path`, `description`, `sort_order`, `is_featured`, `created_at`) VALUES
(1, 'douglas njuguna', 2026, 'B+', 9.8, NULL, '/uploads/students/black-kid-student-holding-books-260nw-2620608443-5b35381b.webp', 'Top Achiever – KCSE 2026\r\n\r\nWith an outstanding score of **9.78**, our top-performing student has demonstrated exceptional academic excellence, discipline, determination, and commitment to success.\r\n\r\n “Excellence is not achieved by chance; it is built through consistency, hard work, and the courag', 1, 1, '2026-08-26 20:26:15'),
(2, 'jeremy onyango', 2025, 'B', 7.4, NULL, '/uploads/students/images-1.jfif', NULL, 0, 1, '2026-08-27 21:40:28'),
(3, 'Hilton kirango', 2024, 'C+', 6.1, NULL, '/uploads/students/hilton.jfif', NULL, 0, 1, '2026-08-27 21:43:14');

-- --------------------------------------------------------

--
-- Table structure for table `blogs`
--

CREATE TABLE `blogs` (
  `id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `excerpt` varchar(300) DEFAULT NULL,
  `content_blocks` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`content_blocks`)),
  `featured_image` varchar(255) DEFAULT NULL,
  `author_id` int(11) DEFAULT NULL,
  `status` enum('draft','published') DEFAULT 'draft',
  `seo_title` varchar(70) DEFAULT NULL,
  `seo_description` varchar(160) DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `blogs`
--

INSERT INTO `blogs` (`id`, `title`, `slug`, `excerpt`, `content_blocks`, `featured_image`, `author_id`, `status`, `seo_title`, `seo_description`, `published_at`, `created_at`, `updated_at`) VALUES
(1, 'Sports Excellence: Building Talent and Teamwork', 'sports-excellence-building-talent-and-teamwork-12394e', 'Our students continue to demonstrate outstanding talent, teamwork, discipline, and determination through various sporting activities and competitions.', '[{\"type\":\"text\",\"content\":\"<p>The sports fields at Kangema High School are more than grounds for play — they are arenas where talent is discovered, discipline is forged, and teamwork comes alive. This term, our students have continued to shine across a wide range of sporting activities and competitions, proving that excellence runs far beyond the classroom.<\\/p>\"},{\"type\":\"text\",\"content\":\"<p>From football and athletics to volleyball and rugby, our teams have trained with remarkable consistency and commitment. Under the guidance of our dedicated coaches, our young men have sharpened their skills, raised their fitness levels, and grown in confidence both on and off the pitch.<\\/p>\"},{\"type\":\"text\",\"content\":\"<p>Participation in inter-school competitions has given our students the chance to test their abilities against strong opposition, learn from victory and defeat alike, and represent the school with pride and dignity. Every match is an opportunity to demonstrate the values we hold dear — teamwork, discipline, and determination.<\\/p>\"},{\"type\":\"text\",\"content\":\"<p>We congratulate all our athletes, coaches, and supporters for their hard work this season. The journey does not end here. We look forward to even greater achievements in the competitions ahead, and we invite the entire school community to continue cheering our teams to glory.<\\/p>\"},{\"type\":\"image\",\"src\":\"\\/uploads\\/blogs\\/Kangema-High-School-Kenya-SchoolFinder-TortoisePathcom-1-a4dc8349.jpeg\",\"alt\":\"\",\"caption\":\"\"}]', '/uploads/blogs/Rising-Through-Sports.jfif', 1, 'published', NULL, NULL, '2026-08-26 21:46:43', '2026-08-26 22:46:34', '2026-08-29 21:51:21'),
(2, 'Kangema High School Celebrates Strong 2025 Academic Performance', 'kangema-high-school-celebrates-strong-2025-academic-performance-0c368c', 'Our  High School proudly celebrates a strong academic performance in 2025, with students and teachers demonstrating commitment, discipline, and a continued pursuit of excellence.', '[{\"type\":\"text\",\"content\":\"<p>Kangema High School proudly celebrates a strong academic performance in 2025, with students and teachers demonstrating commitment, discipline, and a continued pursuit of excellence. The results are a reflection of the collective effort of our learners, the unwavering dedication of our teaching staff, and the support of parents and the wider school community.<\\/p>\"},{\"type\":\"image\",\"src\":\"\\/uploads\\/blogs\\/images-1.jfif\",\"alt\":\"Students at Kangema High School\",\"caption\":\"Our students remain focused on academic excellence.\"},{\"type\":\"text\",\"content\":\"<p>We congratulate every student who worked hard throughout the year and encourage the entire school to build on this achievement. Together, we continue to shape confident, disciplined, responsible, and innovative young people prepared to make a meaningful impact in the world.<\\/p>\"}]', '/uploads/blogs/Cal-students.jpg', 1, 'published', 'Kangema High School 2025 Academic Performance', 'Kangema High School 2025 Academic Performance', '2026-08-29 20:36:24', '2026-08-29 21:33:01', '2026-08-29 21:50:40'),
(3, 'A Journey of Excellence from Form One to KCSE', 'a-journey-of-excellence-from-form-one-to-kcse-801c9b', 'Stanley Kamau has been a shining example of consistency and determination, maintaining a strong academic journey from his admission to Form One in 2021 through to the 2025 KCSE examinations.', '[{\"type\":\"text\",\"content\":\"Kangema High School proudly celebrates the outstanding academic journey of Stanley Kamau, who joined the school in Form One in 2021 and remained among the school\'s leading students throughout his secondary school education.\\r\\n\\r\\nFrom his first year at Kangema High School, Stanley demonstrated commitment to his studies, discipline, and a strong desire to excel. Year after year, he continued to distinguish himself academically and became an inspiration to fellow students.\\r\\n\\r\\nConsistency from Form One to KCSE\\r\\n\\r\\nStanley\'s achievement was not the result of a single examination. His success was built through years of consistent effort, determination, and support from his teachers and family.\\r\\n\\r\\nFrom Form One in 2021, through his subsequent years of study, Stanley maintained an impressive academic record and continued to demonstrate the qualities of a dedicated learner.\\r\\n\\r\\nFinishing Strong at KCSE\\r\\n\\r\\nIn the 2025 KCSE examinations, Stanley\'s hard work culminated in an excellent performance. His journey from Form One to KCSE is a testament to what can be achieved through discipline, consistency, and commitment to academic excellence.\\r\\n\\r\\nAn Inspiration to Other Students\\r\\n\\r\\nStanley\'s story serves as an encouragement to current and future students of Kangema High School. His journey shows that academic excellence is built over time through consistent effort and a positive attitude towards learning.\\r\\n\\r\\nThe school congratulates Stanley Kamau for his remarkable journey and wishes him every success in his future endeavours.\\r\\n\\r\\nFrom Form One in 2021 to KCSE in 2025 — a journey of consistency, commitment, and excellence.\"}]', '/uploads/blogs/black-kid-student-holding-books-260nw-2620608443-ffa03efb.webp', 1, 'published', NULL, NULL, '2026-08-29 20:44:22', '2026-08-29 21:44:22', '2026-08-29 21:44:22'),
(4, 'Kangema High School Continues to Invest in Better Learning Facilities', 'kangema-high-school-continues-to-invest-in-better-learning-facilities-d44e94', 'Kangema High School continues to improve its learning environment through strategic investments in modern facilities, student welfare, academic programs, and infrastructure development.', '[{\"type\":\"text\",\"content\":\"At Kangema High School, we believe that a supportive learning environment plays an important role in helping students achieve their academic and personal goals. The school continues to invest in facilities and programs designed to create a safe, comfortable, and inspiring environment for every learner.\"},{\"type\":\"image\",\"src\":\"\\/uploads\\/blogs\\/Kangema-High-School-Kenya-SchoolFinder-TortoisePathcom-1-eca6a3ff.jpeg\",\"alt\":\"\",\"caption\":\"\"},{\"type\":\"text\",\"content\":\"Among the ongoing developments is the construction and improvement of key facilities, including the modern dining hall. The project is designed to provide students with a spacious, hygienic, and comfortable environment during meal times while improving the overall student welfare experience.\\r\\n\\r\\nText Block:\\r\\nThe school is also strengthening academic programs by supporting practical learning, revision activities, science and innovation initiatives, sports, clubs, and other co-curricular activities. These programs give students opportunities to develop knowledge, creativity, teamwork, leadership, and confidence.\\r\\n\\r\\nText Block:\\r\\nWe appreciate the commitment of our teachers, students, parents, alumni, and other stakeholders who continue to support the school\'s vision. Through teamwork and responsible investment, Kangema High School remains committed to building a stronger foundation for academic excellence and holistic student development.\"},{\"type\":\"image\",\"src\":\"\\/uploads\\/blogs\\/Kangema-High-School-Kenya-SchoolFinder-TortoisePathcom-1-1ec22d37.jpeg\",\"alt\":\"\",\"caption\":\"\"},{\"type\":\"text\",\"content\":\"Text Block:\\r\\nAs we look ahead, the school will continue pursuing projects and initiatives that improve learning facilities, strengthen student welfare, and prepare our learners for a successful future.\"}]', '/uploads/blogs/2.jfif', 1, 'published', 'Kangema High School 2025 Academic Performance', 'Kangema High School 2025 Academic Performance', '2026-09-01 21:15:21', '2026-09-01 22:15:21', '2026-09-01 22:15:21');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `subject` varchar(180) DEFAULT NULL,
  `message` text NOT NULL,
  `status` enum('unread','read','replied') NOT NULL DEFAULT 'unread',
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `full_name`, `email`, `phone`, `subject`, `message`, `status`, `ip_address`, `created_at`) VALUES
(1, 'Jamestown kiguhu', 'tomdaggie1@gmail.com', '0768466612', 'Tends application', 'One of the most important features of the system is real-time availability. This means:\r\n    • When one client books a slot, it is instantly hidden from all other clients.\r\n    • No two clients can ever accidentally book the same time.\r\n    • If a booking is cancelled, the slot is immediately returned to availability.\r\n    • Your admin dashboard always shows the current state of all bookings.\r\n\r\nThis eliminates the chaos of managing bookings manually through phone calls, messages, or paper diaries — where double-bookings and missed appointments are common.\r\n\r\n2.3  Booking Confirmation\r\nEvery time a client completes a booking, the system records and confirms it. The confirmation includes:\r\n    • The service booked\r\n    • The date and time of the appointment\r\n    • The client\'s name and contact details\r\n    • A unique booking reference\r\n\r\nClients can use their booking reference or contact information to cancel or enquire about their appointment if needed.', 'unread', '10.31.66.100', '2026-09-04 20:31:05'),
(2, 'Jamestown kiguhu', 'tomdaggie1@gmail.com', '0768466612', 'Tends application', 'One of the most important features of the system is real-time availability. This means:\r\n    • When one client books a slot, it is instantly hidden from all other clients.\r\n    • No two clients can ever accidentally book the same time.\r\n    • If a booking is cancelled, the slot is immediately returned to availability.\r\n    • Your admin dashboard always shows the current state of all bookings.\r\n\r\nThis eliminates the chaos of managing bookings manually through phone calls, messages, or paper diaries — where double-bookings and missed appointments are common.\r\n\r\n2.3  Booking Confirmation\r\nEvery time a client completes a booking, the system records and confirms it. The confirmation includes:\r\n    • The service booked\r\n    • The date and time of the appointment\r\n    • The client\'s name and contact details\r\n    • A unique booking reference\r\n\r\nClients can use their booking reference or contact information to cancel or enquire about their appointment if needed.', 'read', '10.31.66.100', '2026-09-04 20:31:19');

-- --------------------------------------------------------

--
-- Table structure for table `development_projects`
--

CREATE TABLE `development_projects` (
  `id` int(11) NOT NULL,
  `name` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `estimated_cost` decimal(12,2) DEFAULT NULL,
  `amount_raised` decimal(12,2) DEFAULT 0.00,
  `status` enum('proposed','approved','funded','in_progress','completed') NOT NULL DEFAULT 'proposed',
  `image_path` varchar(255) DEFAULT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `development_projects`
--

INSERT INTO `development_projects` (`id`, `name`, `description`, `estimated_cost`, `amount_raised`, `status`, `image_path`, `is_public`, `created_at`, `updated_at`) VALUES
(2, 'Construction of a Modern Science Laboratory', 'The school is constructing a modern science laboratory to provide students with a safe, well-equipped environment for practical learning in Biology, Chemistry, and Physics. The project will include laboratory workstations, water and electricity connections, storage facilities, safety equipment.', 5500000.00, 5500000.00, 'completed', NULL, 1, '2026-08-25 02:09:12', '2026-09-01 20:54:31'),
(3, 'Construction of a Modern School Library', 'The school is undertaking the construction of a modern library to provide students with a quiet, accessible, and well-equipped environment for reading, research, and independent study. The facility will include spacious reading areas, bookshelves, study tables, adequate lighting, ventilation, and di', 4500000.00, 0.00, 'proposed', NULL, 1, '2026-09-01 20:55:48', '2026-09-01 21:01:31'),
(4, 'Construction of a New Boys’ Dormitory', 'The school is constructing a modern boys’ dormitory to provide safe, comfortable, and adequate accommodation for students. The facility will include spacious sleeping areas, bathrooms and washrooms, proper ventilation, electricity, water supply, emergency exits, and essential safety installations.', 8500000.00, 5200000.00, 'in_progress', NULL, 1, '2026-09-01 20:57:43', '2026-09-01 20:57:43'),
(5, 'Construction of a Modern Dining Hall', 'The school is constructing a modern dining hall to provide students with a clean, spacious, and comfortable environment for meals. The facility will include adequate seating capacity, a modern kitchen area, food storage facilities, proper ventilation, clean water supply, drainage, and appropriates.', 6800000.00, 34567000.00, 'funded', NULL, 1, '2026-09-01 21:58:28', '2026-09-01 22:03:06');

-- --------------------------------------------------------

--
-- Table structure for table `documents`
--

CREATE TABLE `documents` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `owner_id` int(11) DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `status` enum('draft','reviewed','approved','published','archived') NOT NULL DEFAULT 'draft',
  `access_level` enum('public','staff','admin') NOT NULL DEFAULT 'staff',
  `description` varchar(500) DEFAULT NULL,
  `review_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT current_timestamp(),
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `documents`
--

INSERT INTO `documents` (`id`, `title`, `category_id`, `owner_id`, `file_path`, `version`, `status`, `access_level`, `description`, `review_date`, `expiry_date`, `uploaded_at`, `published_at`, `created_at`, `updated_at`) VALUES
(1, 'At Kangema High School', 6, 1, '/uploads/documents/attachment-letter.pdf', 1, 'published', 'public', 'At Kangema High School, we believe education is more than academic success—it is about developing confident, disciplined, responsible, and innovative young people prepared to make a meaningful impact', '2026-08-27', NULL, '2026-08-27 21:24:27', '2026-08-27 21:25:24', '2026-08-27 21:24:27', '2026-08-27 21:25:24'),
(2, 'Kangema High School E-Portal Project Cost Estimate', 7, 1, '/uploads/documents/kangema-portal-project-cost-estimate.docx', 1, 'published', 'public', 'Best-and-fair quotation for the school e-portal project: full cost breakdown per module (KES), payment schedule, recurring annual costs, timeline and validity.', NULL, NULL, '2026-09-07 23:17:59', '2026-09-07 23:17:59', '2026-09-07 23:17:59', '2026-09-07 23:17:59');

-- --------------------------------------------------------

--
-- Table structure for table `document_categories`
--

CREATE TABLE `document_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `document_categories`
--

INSERT INTO `document_categories` (`id`, `name`) VALUES
(4, 'Application Forms'),
(5, 'Circulars'),
(3, 'Fee Structure'),
(7, 'Financial Reports'),
(2, 'Joining Instructions'),
(6, 'Policies'),
(1, 'School Calendar'),
(8, 'School Rules');

-- --------------------------------------------------------

--
-- Table structure for table `enquiries`
--

CREATE TABLE `enquiries` (
  `id` int(11) NOT NULL,
  `student_name` varchar(120) NOT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female') DEFAULT NULL,
  `current_school` varchar(150) DEFAULT NULL,
  `intended_form` tinyint(3) UNSIGNED DEFAULT NULL,
  `intended_term` tinyint(3) UNSIGNED DEFAULT NULL,
  `intended_year` smallint(6) DEFAULT NULL,
  `enquiry_type` enum('new_joiner','transfer') NOT NULL DEFAULT 'new_joiner',
  `result_slip_path` varchar(255) DEFAULT NULL,
  `parent_name` varchar(120) NOT NULL,
  `parent_email` varchar(150) NOT NULL,
  `parent_phone` varchar(30) DEFAULT NULL,
  `message` text NOT NULL,
  `status` enum('new','under_review','responded','closed') NOT NULL DEFAULT 'new',
  `assigned_to` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `enquiries`
--

INSERT INTO `enquiries` (`id`, `student_name`, `date_of_birth`, `gender`, `current_school`, `intended_form`, `intended_term`, `intended_year`, `enquiry_type`, `result_slip_path`, `parent_name`, `parent_email`, `parent_phone`, `message`, `status`, `assigned_to`, `ip_address`, `created_at`, `updated_at`) VALUES
(3, 'douglas mwangi njuguna', '2026-07-29', 'male', 'kilimani', 1, NULL, 2026, 'new_joiner', NULL, 'gamis', 'daggie841@gmail.com', '0768466612', 'is  there a vacancy', 'new', NULL, '::1', '2026-08-24 23:14:24', '2026-08-24 23:14:24'),
(5, 'Hettie McClure', '2026-08-06', 'male', 'cheregani', 2, 1, 2026, 'transfer', 'admissions/1de4ace3f28b5eba6996ff92ca444500.webp', 'gamis', 'daggie841@gmail.com', '9077174614', 'i want to join your school', 'under_review', 7, '::1', '2026-08-24 23:35:37', '2026-09-04 22:10:44');

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `name` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `event_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `venue` varchar(150) DEFAULT NULL,
  `featured_image` varchar(255) DEFAULT NULL,
  `registration_info` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `name`, `description`, `event_date`, `start_time`, `end_time`, `venue`, `featured_image`, `registration_info`, `created_at`) VALUES
(1, 'douglas njuguna', 'I removed claims such as “Top 3 in County” and “100% Mathematics Pass Rate” because those are specific factual achievements and shouldn\'t be presented as real unless Kangema High School has actually achieved and verified them.', '2026-08-26', '16:29:00', '17:32:00', 'city stadium', '/uploads/news/719ff263df135e597b9659c0a37ce66b.png', NULL, '2026-08-25 01:26:33'),
(2, 'Celebrating Talent Through Drama', 'Our school proudly hosted a vibrant Drama Festival, giving students an opportunity to showcase their creativity, confidence, teamwork, and acting talent. The event brought together learners, teachers, and guests for an inspiring celebration of performing arts, culture, and self-expression.', '2026-08-27', '10:10:00', '16:30:00', 'Kangema Dinning Hall', '/uploads/news/Regional-Music-Festivals-at-Makueni.jpeg', NULL, '2026-08-26 21:12:01');

-- --------------------------------------------------------

--
-- Table structure for table `facilities`
--

CREATE TABLE `facilities` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('operational','upgrade_in_progress','planned') NOT NULL DEFAULT 'operational',
  `cover_image` varchar(255) DEFAULT NULL,
  `date_added` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `facilities`
--

INSERT INTO `facilities` (`id`, `name`, `description`, `status`, `cover_image`, `date_added`, `created_at`, `updated_at`) VALUES
(1, 'Dormitory', 'A new modern dormitory worth KSh 20 million was successfully constructed and completed during the 2025/2026 financial year. The facility is now fully operational and in use, providing students with improved accommodation, comfort, safety, and a conducive environment for rest and learning.', 'operational', '/uploads/facilities/2512dd9d96bb26c6e64d3498f211dcad.jpg', '2026-08-20', '2026-08-26 20:20:10', '2026-08-26 20:20:10'),
(2, 'Fully Functional Labs', 'Our school is proud to provide modern, well-equipped science laboratories designed to support practical learning and innovation. With quality equipment, safe learning spaces, and hands-on experiences, our laboratories help students develop scientific skills, curiosity, confidence, and a deeper under', 'operational', '/uploads/facilities/IMG-9071-original.jpg', '2026-08-26', '2026-08-26 20:47:03', '2026-08-26 20:47:03'),
(3, 'Spacious & Modern Classrooms', 'Our school provides spacious, well-equipped and comfortable classrooms designed to create a positive learning environment. Each classroom supports focused teaching, active student participation, and effective learning, helping learners achieve their academic goals while enjoying a safe, organized.', 'upgrade_in_progress', '/uploads/facilities/Kangema-High-School-Kenya-SchoolFinder-TortoisePathcom-1.jpeg', '2026-08-26', '2026-08-26 21:04:37', '2026-09-04 22:05:31');

-- --------------------------------------------------------

--
-- Table structure for table `facility_images`
--

CREATE TABLE `facility_images` (
  `id` int(11) NOT NULL,
  `facility_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `caption` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `facility_images`
--

INSERT INTO `facility_images` (`id`, `facility_id`, `image_path`, `caption`) VALUES
(1, 1, 'uploads/gallery/kangema-campus.jpg', 'The boarding wing of the school'),
(2, 1, 'uploads/gallery/school-group.jpg', 'Students outside the dormitories'),
(3, 2, 'uploads/gallery/science-labs.jpg', 'The main science laboratory'),
(4, 2, 'uploads/gallery/study-lab.jpg', 'Students working in the lab'),
(5, 3, 'uploads/gallery/classroom-session.jpg', 'A modern classroom in session'),
(6, 3, 'uploads/gallery/campus-walk.jpg', 'Classroom block walkway');

-- --------------------------------------------------------

--
-- Table structure for table `feedback_submissions`
--

CREATE TABLE `feedback_submissions` (
  `id` int(11) NOT NULL,
  `tracking_code` char(12) NOT NULL,
  `type` enum('complaint','compliment','suggestion') NOT NULL DEFAULT 'complaint',
  `subject` varchar(180) NOT NULL,
  `message` text NOT NULL,
  `is_anonymous` tinyint(1) NOT NULL DEFAULT 0,
  `submitter_name` varchar(120) DEFAULT NULL,
  `contact_email` varchar(150) DEFAULT NULL,
  `contact_phone` varchar(30) DEFAULT NULL,
  `status` enum('submitted','assigned','investigating','resolved','closed') NOT NULL DEFAULT 'submitted',
  `assigned_to` int(11) DEFAULT NULL,
  `resolution_note` text DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `feedback_submissions`
--

INSERT INTO `feedback_submissions` (`id`, `tracking_code`, `type`, `subject`, `message`, `is_anonymous`, `submitter_name`, `contact_email`, `contact_phone`, `status`, `assigned_to`, `resolution_note`, `resolved_at`, `ip_address`, `created_at`, `updated_at`) VALUES
(3, 'KHS-FB-9MBFP', 'complaint', 'Request for Login Credentials', 'i want to login', 0, 'douglas mwangi njuguna', 'daggie841@gmail.com', '0768466612', 'assigned', 3, NULL, NULL, '::1', '2026-08-24 23:58:46', '2026-08-25 00:14:30'),
(5, 'KHS-FB-BHCY7', 'complaint', 'Request for Login Credentials', 'Raise a complaint or share feedback\r\nEvery submission receives a tracking code. Keep it safe — enter it below any time to follow your matter from receipt through investigation to resolution.', 0, 'douglas njuguna', 'douglasnjuguna76@gmail.com', '0768466612', 'investigating', 5, NULL, NULL, '::1', '2026-08-30 20:29:44', '2026-08-30 20:52:38');

-- --------------------------------------------------------

--
-- Table structure for table `fees_structure`
--

CREATE TABLE `fees_structure` (
  `id` int(11) NOT NULL,
  `form_level` tinyint(4) NOT NULL,
  `year` smallint(6) NOT NULL,
  `term` tinyint(4) NOT NULL DEFAULT 1,
  `amount` decimal(10,2) NOT NULL,
  `document_path` varchar(255) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
PARTITION BY RANGE (`year`)
(
PARTITION p_before_2024 VALUES LESS THAN (2024) ENGINE=InnoDB,
PARTITION p_2024 VALUES LESS THAN (2025) ENGINE=InnoDB,
PARTITION p_2025 VALUES LESS THAN (2026) ENGINE=InnoDB,
PARTITION p_2026 VALUES LESS THAN (2027) ENGINE=InnoDB,
PARTITION p_2027 VALUES LESS THAN (2028) ENGINE=InnoDB,
PARTITION p_max VALUES LESS THAN MAXVALUE ENGINE=InnoDB
);

--
-- Dumping data for table `fees_structure`
--

INSERT INTO `fees_structure` (`id`, `form_level`, `year`, `term`, `amount`, `document_path`, `updated_at`) VALUES
(4, 1, 2025, 1, 23456.00, '/uploads/finance/4f81099d5a5a6102de0c4fe6d5414572.pdf', '2026-08-24 22:30:25'),
(1, 4, 2026, 2, 100000.00, '/uploads/finance/6ae73e70cae73dcc5cbc24cef4f018d0.pdf', '2026-08-24 22:07:44'),
(2, 1, 2026, 1, 90000.00, '/uploads/finance/ae3e8cafe7180930acb18ffcf937a386.pdf', '2026-08-24 22:08:18'),
(3, 3, 2026, 1, 190990.00, NULL, '2026-08-24 22:09:40'),
(5, 2, 2026, 3, 7687.00, '/uploads/finance/4f643cfab03fa8c132c0950f64f5c274.pdf', '2026-08-24 22:36:29');

-- --------------------------------------------------------

--
-- Table structure for table `financial_documents`
--

CREATE TABLE `financial_documents` (
  `id` int(11) NOT NULL,
  `title` varchar(180) NOT NULL,
  `period` varchar(40) DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT 1,
  `uploaded_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `financial_documents`
--

INSERT INTO `financial_documents` (`id`, `title`, `period`, `file_path`, `is_public`, `uploaded_at`) VALUES
(2, 'Financial Performance Report', '2026', '/uploads/finance/attachment-letter.pdf', 1, '2026-09-01 21:10:10'),
(3, 'Annual School Financial and Development Report', 'January – December 2026', '/uploads/finance/Transcript-SMAIT00007021-Final-results.pdf', 1, '2026-09-01 21:49:12'),
(4, 'erxgregtr', 'December 2026', '/uploads/finance/Transcript-SMAIT00007021-Final-results-386af386.pdf', 1, '2026-09-01 22:00:26');

-- --------------------------------------------------------

--
-- Table structure for table `gallery`
--

CREATE TABLE `gallery` (
  `id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `image_path` varchar(255) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gallery`
--

INSERT INTO `gallery` (`id`, `title`, `description`, `image_path`, `category_id`, `is_featured`, `uploaded_by`, `created_at`) VALUES
(1, 'Aerial view of the school campus', NULL, 'uploads/gallery/kangema-campus.jpg', 1, 1, 1, '2026-09-04 21:07:19'),
(2, 'Main gate of the school', NULL, 'uploads/gallery/kangema-gate.jpg', 6, 1, 1, '2026-09-04 21:07:19'),
(3, 'Fully equipped science laboratories', NULL, 'uploads/gallery/science-labs.jpg', 6, 1, 1, '2026-09-04 21:07:19'),
(4, 'Student council leadership team', NULL, 'uploads/gallery/student-leaders.jpg', 4, 1, 1, '2026-09-04 21:07:19'),
(5, 'A classroom session in progress', NULL, 'uploads/gallery/classroom-session.jpg', 2, 1, 1, '2026-09-04 21:07:19'),
(6, 'Students together after assembly', NULL, 'uploads/gallery/school-group.jpg', 1, 1, 1, '2026-09-04 21:07:19'),
(7, 'Morning school assembly', NULL, 'uploads/gallery/assembly.jpg', 1, 1, 1, '2026-09-04 21:07:19'),
(8, 'Students in the school grounds', NULL, 'uploads/gallery/students-portrait.jpg', 4, 1, 1, '2026-09-04 21:07:19'),
(9, 'Walking through the campus', NULL, 'uploads/gallery/campus-walk.jpg', 1, 1, 1, '2026-09-04 21:07:19'),
(10, 'Inter-house sports competition', NULL, 'uploads/gallery/sports-day.jpg', 3, 1, 1, '2026-09-04 21:07:19'),
(11, 'Students collaborating in the lab', NULL, 'uploads/gallery/study-lab.jpg', 2, 1, 1, '2026-09-04 21:07:19'),
(12, 'School life in pictures', NULL, 'uploads/gallery/students-collage.jpg', 4, 1, 1, '2026-09-04 21:07:19'),
(13, 'Harambee and community fundraising', NULL, 'uploads/gallery/event-1.jpg', 5, 1, 1, '2026-09-04 21:07:19'),
(14, 'Community gathering on campus', NULL, 'uploads/gallery/event-2.jpg', 5, 1, 1, '2026-09-04 21:07:19'),
(15, 'Alumni visiting during the holiday', NULL, 'uploads/gallery/event-3.jpg', 7, 1, 1, '2026-09-04 21:07:19'),
(16, 'Parents and students at the annual event', NULL, 'uploads/gallery/event-4.jpg', 5, 1, 1, '2026-09-04 21:07:19'),
(17, 'Celebrating academic achievement', NULL, 'uploads/gallery/event-5.jpg', 2, 1, 1, '2026-09-04 21:07:19'),
(18, 'Community members hosting a fundraiser', NULL, 'uploads/gallery/event-6.jpg', 5, 1, 1, '2026-09-04 21:07:19'),
(19, 'Guests arriving for the school event', NULL, 'uploads/gallery/event-7.jpg', 5, 1, 1, '2026-09-04 21:07:19'),
(20, 'The crowd during the annual get-together', NULL, 'uploads/gallery/event-8.jpg', 5, 1, 1, '2026-09-04 21:07:19');

-- --------------------------------------------------------

--
-- Table structure for table `gallery_categories`
--

CREATE TABLE `gallery_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gallery_categories`
--

INSERT INTO `gallery_categories` (`id`, `name`) VALUES
(2, 'Academics'),
(7, 'Alumni'),
(5, 'Events'),
(6, 'Facilities'),
(1, 'School'),
(3, 'Sports'),
(4, 'Students');

-- --------------------------------------------------------

--
-- Table structure for table `leadership`
--

CREATE TABLE `leadership` (
  `id` int(11) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `position` varchar(120) NOT NULL,
  `category` enum('administration','department','board') NOT NULL DEFAULT 'administration',
  `photo_path` varchar(255) DEFAULT NULL,
  `biography` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leadership`
--

INSERT INTO `leadership` (`id`, `full_name`, `position`, `category`, `photo_path`, `biography`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'jeremy onyango', 'Principal', 'administration', '/uploads/facilities/images-2.jfif', 'Replace with the current Principal\'s verified biography.', 1, 1, '2026-08-24 23:03:49', '2026-08-30 12:08:40'),
(2, 'Maona .Q Kimanu', 'Deputy Principal', 'administration', '/uploads/facilities/images-3.jfif', 'Replace with the current Deputy Principal\'s verified biography.', 3, 1, '2026-08-24 23:03:49', '2026-08-30 19:58:59'),
(3, 'Hilton kirango', 'Sinior Principal', 'administration', '/uploads/facilities/glen.webp', NULL, 2, 1, '2026-08-30 19:58:44', '2026-08-30 19:58:44'),
(4, 'douglas mwangi njuguna', 'D.O.S', 'administration', '/uploads/facilities/images-4.jfif', NULL, 4, 1, '2026-08-30 20:00:18', '2026-08-30 20:00:18'),
(5, 'Kimende L.', 'BOM Chair', 'board', '/uploads/facilities/images-5.jfif', NULL, 1, 1, '2026-08-30 20:04:58', '2026-08-30 20:04:58'),
(6, 'Jeff M Koinange', 'Treasurer', 'board', '/uploads/facilities/images-6.jfif', NULL, 0, 1, '2026-08-30 20:06:30', '2026-08-30 20:06:30'),
(7, 'Manase J. Kimotho', 'Chef Finance Officer', 'board', '/uploads/facilities/images-7.jfif', NULL, 0, 1, '2026-08-30 20:07:53', '2026-08-30 20:07:53'),
(8, 'kawaya w. waweru', 'Form master', 'board', '/uploads/facilities/images-8.jfif', NULL, 0, 1, '2026-08-30 20:09:26', '2026-08-30 20:09:26'),
(9, 'Maona .Q Kimanu', 'Science Depertment', 'department', '/uploads/facilities/teacher3.jpeg', NULL, 1, 1, '2026-08-30 20:11:07', '2026-08-30 20:14:03'),
(10, 'Mary Maina', 'Guidance & counseling', 'department', '/uploads/facilities/founder.webp', NULL, 0, 1, '2026-08-30 20:11:55', '2026-08-30 20:11:55'),
(11, 'Martin M', 'English Depertment', 'department', '/uploads/facilities/teacher2.jpeg', NULL, 0, 1, '2026-08-30 20:13:14', '2026-08-30 20:14:40'),
(12, 'Jeff Nyaga', 'Mathematics Depertment', 'department', '/uploads/facilities/teacher4.jpeg', NULL, 0, 1, '2026-08-30 20:15:40', '2026-08-30 20:15:57');

-- --------------------------------------------------------

--
-- Table structure for table `maintenance_reports`
--

CREATE TABLE `maintenance_reports` (
  `id` int(11) NOT NULL,
  `reference_code` char(12) NOT NULL,
  `source` enum('public','staff') NOT NULL DEFAULT 'public',
  `reporter_name` varchar(120) DEFAULT NULL,
  `reporter_phone` varchar(30) DEFAULT NULL,
  `facility_id` int(11) DEFAULT NULL,
  `asset_id` int(11) DEFAULT NULL,
  `location_text` varchar(120) DEFAULT NULL,
  `title` varchar(180) NOT NULL,
  `description` text NOT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `priority` enum('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `status` enum('reported','assigned','in_progress','completed','verified') NOT NULL DEFAULT 'reported',
  `assigned_to` int(11) DEFAULT NULL,
  `completion_note` text DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `maintenance_reports`
--

INSERT INTO `maintenance_reports` (`id`, `reference_code`, `source`, `reporter_name`, `reporter_phone`, `facility_id`, `asset_id`, `location_text`, `title`, `description`, `photo_path`, `priority`, `status`, `assigned_to`, `completion_note`, `completed_at`, `verified_by`, `verified_at`, `ip_address`, `created_at`, `updated_at`) VALUES
(3, 'KHS-MR-HXDF7', 'public', 'james', NULL, NULL, NULL, 'class', 'broken chair', 'horible', '/uploads/maintenance/638c7eb1aa08609f321cdf352813a126.webp', 'medium', 'in_progress', 5, NULL, NULL, NULL, NULL, '::1', '2026-08-25 00:17:14', '2026-09-02 22:15:31'),
(5, 'KHS-MR-8V7CR', 'public', 'Mary mwango', '0768466612', NULL, NULL, 'Class', 'Snake in class', 'Snake cobra', '/uploads/maintenance/fe696d8666f755553394a94e4cb31a19.jpg', 'high', 'assigned', NULL, NULL, NULL, NULL, NULL, '10.31.66.100', '2026-08-25 02:02:12', '2026-08-26 19:50:51'),
(6, 'KHS-MR-4XFCQ', 'public', NULL, NULL, 2, NULL, 'Gffg', 'Dghj', 'Ghjk', '/uploads/maintenance/1000809223.jpg', 'high', 'assigned', NULL, NULL, NULL, NULL, NULL, '10.31.66.100', '2026-09-04 20:35:32', '2026-09-04 22:07:27');

-- --------------------------------------------------------

--
-- Table structure for table `news`
--

CREATE TABLE `news` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `slug` varchar(220) NOT NULL,
  `featured_image` varchar(255) DEFAULT NULL,
  `content` mediumtext NOT NULL,
  `author_id` int(11) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `status` enum('draft','review','approved','published','archived') NOT NULL DEFAULT 'draft',
  `seo_title` varchar(160) DEFAULT NULL,
  `seo_description` varchar(300) DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `news`
--

INSERT INTO `news` (`id`, `title`, `slug`, `featured_image`, `content`, `author_id`, `category_id`, `status`, `seo_title`, `seo_description`, `published_at`, `created_at`, `updated_at`) VALUES
(2, 'School Reopens After Half-Term', 'school-reopens-after-half-term-d10335', '/uploads/news/08a281c778c61ee9cf82a15e181ebee5.webp', 'Kangema High School is delighted to welcome all students back after the half-term break. We look forward to renewed focus, active participation, and continued academic excellence as we begin the next phase together.', 1, 7, 'published', 'Kangema High School is delighted to welcome all students back after the half-term break. We look forward to renewed focus, active participation, and continued a', 'Kangema High School is delighted to welcome all students back after the half-term break. We look forward to renewed focus, active participation, and continued academic excellence as we begin the next phase together.', '2026-08-24 23:11:09', '2026-08-24 23:11:09', '2026-08-24 23:11:09'),
(4, 'Welcoming New Teachers to Our Team', 'welcoming-new-teachers-to-our-team-bb8440', '/uploads/news/images.jfif', 'We are delighted to welcome new teachers to our dedicated team of educators. Their experience, passion, and commitment will strengthen our teaching programmes and provide students with quality guidance, support, and an enriched learning experience.', 1, 7, 'published', 'Kangema High School is delighted to welcome all students back after th', 'Kangema High School is delighted to welcome all students back after the half-term break. We look forward to renewed focus, active participation, and continued a', '2026-08-26 21:16:08', '2026-08-26 21:15:24', '2026-08-26 21:16:08'),
(5, 'Rising Through Sports', 'rising-through-sports-170770', '/uploads/news/Rising-Through-Sports.jfif', 'Our students continue to shine in sports, demonstrating teamwork, discipline, determination, and talent. Through regular training and competitive events, our teams are developing their skills, building confidence, and proudly representing the school in various sporting activities.', 1, 2, 'published', 'Kangema High School is delighted to welcome all students back after th', 'Kangema High School is delighted to welcome all students back after the half-term break. We look forward to renewed focus, active participation, and continued a', '2026-08-26 22:39:58', '2026-08-26 22:39:58', '2026-08-26 22:39:58'),
(6, 'Academic Excellence Day', 'academic-excellence-day-95d38f', '/uploads/news/3.jpg', '18 September 2026\r\nStudents will participate in academic presentations, revision sessions, exhibitions, and mentorship activities designed to promote academic excellence.\r\n\r\n2. Inter-House Sports Competition\r\nDate: 25 September 2026\r\nStudents will compete in athletics, football, volleyball, and other sporting activities while promoting teamwork, discipline, and healthy competition.\r\n\r\n3. Parents and Teachers Meeting\r\nDate: 2 October 2026\r\nParents and teachers will meet to discuss students’ academic progress, discipline, welfare, and ways of strengthening collaboration between home and school.\r\n\r\n4. Science and Innovation Exhibition\r\nDate: 9 October 2026\r\nStudents will showcase science projects, technological innovations, and creative solutions to real-world challenges.\r\n\r\n5. Career Guidance and Mentorship Day\r\nDate: 16 October 2026\r\nStudents will interact with professionals and mentors to learn about different career paths, higher education opportunities, and skills needed for the future.', 1, 3, 'published', 'Kangema High School is delighted to welcome all students back after th', 'Kangema High School is delighted to welcome all students back after the half-term break. We look forward to renewed focus, active participation, and continued a', '2026-09-01 22:21:08', '2026-09-01 22:21:08', '2026-09-01 22:21:08'),
(7, 'Boys Volleyball Team Storms into Sub-County Championships', 'boys-volleyball-team-storms-into-sub-county-championships', NULL, '<p>Kangema High School\'s boys\' volleyball team put in a commanding display at the Murang\'a County Inter-Schools Sports Festival held on Saturday, sweeping aside Mathioya Mixed 25-18, 25-16 in the boys\' quarter-finals.</p>\n<p>Coach Mr. Njoroge praised the side\'s discipline and teamwork, noting that the players had trained hard during the mid-term break. \"The boys are gelling well this season,\" he said. Setter Daniel Kariuki orchestrated attacks from the net while libero Kevin Mwangi controlled the back court throughout the match.</p>\n<p>The team is now preparing for the sub-county round where they will face stiff competition from St. Mary\'s Kiandutu and Mang\'u High School. The school\'s growing volleyball programme has attracted 24 junior players this term, up from 12 last year.</p>', 1, 2, 'published', NULL, NULL, '2026-08-28 10:00:00', '2026-09-04 21:24:55', '2026-09-04 21:24:55'),
(8, 'Football Team Cruises Past Igoji in Friendly Tie', 'football-team-cruises-past-igoi-in-friendly-tie', NULL, '<p>Kangema High School\'s football team recorded an impressive 3-1 victory over Igoji Secondary in a competitive friendly match played at the school\'s main pitch on Wednesday afternoon.</p>\n<p>Striker Brian Kamau opened the scoring in the 12th minute with a low drive from outside the box, before midfielder Andrew Maina doubled the lead just before half-time with a well-placed header from a corner. Igoji pulled one back from the spot in the 61st minute, but captain Martin Njenga sealed the win with a composed finish in the 78th minute.</p>\n<p>Head of Sports Department Mr. Gichuru commended the boys\' fitness and tactical awareness, particularly the new defensive structure deployed at the back. The team will next face Murang\'a High School in the Murang\'a County Schools Sports Association (MCSSA) league fixtures later this month as the side bids for a return to the regional finals.</p>', 1, 2, 'published', NULL, NULL, '2026-08-30 09:30:00', '2026-09-04 21:24:55', '2026-09-04 21:24:55'),
(9, 'Official Notice: Third Term Opening and Reporting Procedures', 'official-notice-third-term-opening-and-reporting-procedures', NULL, '<p>The Board of Management wishes to inform all parents, guardians and students that the Third Term of the 2026 academic year will officially begin on <strong>Monday, 14th September 2026</strong>.</p>\n<p>All boarders are expected to report between <strong>8:00 a.m. and 11:00 a.m.</strong> on the opening day. Day scholars should report by 7:45 a.m. for the official opening assembly scheduled for 9:00 a.m.</p>\n<p>Parents are reminded to settle fee balances at the school\'s accounts office or through the M-Pesa paybill before reporting day. Students should come fully kitted in the school uniform and are reminded that personal electronic devices are prohibited on campus.</p>', 1, 4, 'published', NULL, NULL, '2026-09-01 08:00:00', '2026-09-04 21:27:43', '2026-09-04 21:27:43'),
(10, 'Notice: PTA General Meeting on 26th September 2026', 'notice-pta-general-meeting-on-26th-september-2026', NULL, '<p>The school administration wishes to notify parents and guardians that the annual <strong>Parents\' and Teachers\' Association (PTA) General Meeting</strong> will be held on <strong>Saturday, 26th September 2026</strong> at the school assembly hall starting at 10:00 a.m.</p>\n<p>The agenda will include: the Term Two academic performance report, the Class of 2026 KCSE examination readiness, school development projects, and the election of office bearers for the new academic year.</p>\n<p>All parents and guardians are cordially invited. Minutes of the previous meeting and the audited accounts will be available for review at the administration office and on the school website from Friday, 25th September 2026.</p>', 1, 4, 'published', NULL, NULL, '2026-09-01 08:30:00', '2026-09-04 21:27:43', '2026-09-04 21:27:43'),
(11, 'Kangema High Celebrates Best KCSE Results in a Decade', 'kangema-high-celebrates-best-kcse-results-in-a-decade', 'uploads/gallery/school-group.jpg', '<p>Kangema High School has recorded its best Kenya Certificate of Secondary Education (KCSE) performance in a decade, with the 2025 cohort posting a mean score that places the school among the top performers in Murang\'a County.</p>\n<p>The school achieved a mean score of <strong>8.42</strong> (B-), a notable improvement from 7.91 the previous year, with a university entry rate of <strong>68%</strong>. Top student Brian Kamau scored A- with 81 points.</p>\n<p>Principal Mrs. Wanjiru Muthoni attributed the results to the discipline of the learners, the dedication of the teaching staff, and the strong partnership with parents. \"These results are a testament to the transformation happening at Kangema High,\" she said.</p>', 1, 5, 'published', NULL, NULL, '2026-06-15 09:00:00', '2026-09-04 21:29:49', '2026-09-04 21:29:49'),
(12, 'County Sports Festival: Kangema High Clinches Overall Title', 'county-sports-festival-kangema-high-clinches-overall-title', 'uploads/gallery/sports-day.jpg', '<p>Kangema High School emerged overall champions at the 2026 Murang\'a County Schools Sports Festival, outshining 27 other schools across ten sporting disciplines.</p>\n<p>The school topped the standings with <strong>152 points</strong>, powered by victories in boys\' volleyball, athletics cross-country and lawn tennis. The girls\' team also impressed, finishing third overall with a silver medal in the 4x400m relay.</p>\n<p>Head of Sports Mr. Gichuru thanked the coaching panel and the students who balanced their training alongside their academic work throughout the term.</p>', 1, 5, 'published', NULL, NULL, '2026-07-02 14:00:00', '2026-09-04 21:29:49', '2026-09-04 21:29:49'),
(13, 'Students Shine at County Science and Engineering Congress', 'students-shine-at-county-science-and-engineering-congress', 'uploads/gallery/science-labs.jpg', 'Four Kangema High students have been selected to represent Murang\'a County at the National Science and Engineering Congress following an outstanding performance at the county level.\r\nThe team, mentored by Mr. Njoroge, presented a water purification prototype and a low-cost greenhouse design. Form Three student Martin Njenga walked away with the top award in the innovation category.\r\nThe prototypes were developed using the school\'s upgraded science laboratories, which were commissioned earlier this year with funding from parents and alumni.', 1, 5, 'published', NULL, NULL, '2026-05-20 11:30:00', '2026-09-04 21:29:49', '2026-09-04 23:05:28'),
(14, 'School Choir Wins Regional Music Festival Award', 'school-choir-wins-regional-music-festival-award', 'uploads/gallery/event-4.jpg', '<p>Kangema High School\'s choir has been crowned regional champions at the Kenya National Music Festival, earning a ticket to the national finals in Nairobi.</p>\n<p>The choir claimed first position in the secondary schools\' folk category with a rendition that fused traditional Gikuyu instrumentation with contemporary harmony. A soloist, Kevin Mwangi, also placed second in the solo performance category.</p>\n<p>The winning performance was the highlight of the school\'s annual cultural day, attended by parents, alumni and the local community.</p>', 1, 5, 'published', NULL, NULL, '2026-08-12 16:00:00', '2026-09-04 21:29:49', '2026-09-04 21:29:49');

-- --------------------------------------------------------

--
-- Table structure for table `newsletter_dispatches`
--

CREATE TABLE `newsletter_dispatches` (
  `id` int(11) NOT NULL,
  `subject` varchar(240) NOT NULL,
  `sender` varchar(120) NOT NULL DEFAULT '',
  `recipient_count` int(11) NOT NULL DEFAULT 0,
  `sent_count` int(11) NOT NULL DEFAULT 0,
  `failed_count` int(11) NOT NULL DEFAULT 0,
  `dispatched_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `newsletter_dispatches`
--

INSERT INTO `newsletter_dispatches` (`id`, `subject`, `sender`, `recipient_count`, `sent_count`, `failed_count`, `dispatched_at`) VALUES
(3, 'Financial report published: Annual School Financial and Development Report', 'admin', 1, 1, 0, '2026-09-01 21:49:12'),
(4, 'Financial report published: erxgregtr', 'admin', 1, 0, 1, '2026-09-01 22:00:26'),
(5, 'Styled HTML test', 'admin', 1, 1, 0, '2026-09-01 22:02:36'),
(6, 'Term 2, 2026 Edition A Term of Growth, Achievement and Progress', 'admin', 1, 1, 0, '2026-09-01 22:08:48'),
(7, 'New blog post: Kangema High School Continues to Invest in Better Learning Facilities', 'admin', 1, 1, 0, '2026-09-01 22:15:21'),
(8, 'Content check: styled HTML email', 'admin', 1, 1, 0, '2026-09-01 22:16:57'),
(9, 'Verify no PHP warning', 'admin', 1, 1, 0, '2026-09-01 22:17:31'),
(10, 'New announcement: Academic Excellence Day', 'admin', 1, 1, 0, '2026-09-01 22:21:08'),
(11, 'Request for Login Credentials', 'admin', 1, 1, 0, '2026-09-02 21:55:23'),
(12, 'Education extends beyond the classroom', 'admin', 1, 1, 0, '2026-09-02 22:08:04'),
(13, 'Facility updated: Spacious & Modern Classrooms', 'admin', 1, 0, 1, '2026-09-04 22:05:31'),
(14, 'Facility updated: Spacious & Modern Classrooms', 'admin', 1, 0, 1, '2026-09-04 22:05:42'),
(15, 'Announcement updated: Students Shine at County Science and Engineering Congress', 'admin', 1, 1, 0, '2026-09-04 23:05:28'),
(16, 'Announcement updated: Students Shine at County Science and Engineering Congress', 'admin', 1, 1, 0, '2026-09-04 23:05:32');

-- --------------------------------------------------------

--
-- Table structure for table `newsletter_dispatch_recipients`
--

CREATE TABLE `newsletter_dispatch_recipients` (
  `id` int(11) NOT NULL,
  `dispatch_id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `status` enum('sent','failed') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `newsletter_dispatch_recipients`
--

INSERT INTO `newsletter_dispatch_recipients` (`id`, `dispatch_id`, `email`, `status`) VALUES
(6, 3, 'daggie841@gmail.com', 'sent'),
(7, 4, 'daggie841@gmail.com', 'failed'),
(8, 5, 'daggie841@gmail.com', 'sent'),
(9, 6, 'daggie841@gmail.com', 'sent'),
(10, 7, 'daggie841@gmail.com', 'sent'),
(11, 8, 'daggie841@gmail.com', 'sent'),
(12, 9, 'daggie841@gmail.com', 'sent'),
(13, 10, 'daggie841@gmail.com', 'sent'),
(14, 11, 'daggie841@gmail.com', 'sent'),
(15, 12, 'daggie841@gmail.com', 'sent'),
(16, 13, 'daggie841@gmail.com', 'failed'),
(17, 14, 'daggie841@gmail.com', 'failed'),
(18, 15, 'daggie841@gmail.com', 'sent'),
(19, 16, 'daggie841@gmail.com', 'sent');

-- --------------------------------------------------------

--
-- Table structure for table `newsletter_subscribers`
--

CREATE TABLE `newsletter_subscribers` (
  `id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `subscribed_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `newsletter_subscribers`
--

INSERT INTO `newsletter_subscribers` (`id`, `email`, `is_active`, `subscribed_at`) VALUES
(4, 'daggie841@gmail.com', 1, '2026-09-02 19:50:52');

-- --------------------------------------------------------

--
-- Table structure for table `news_categories`
--

CREATE TABLE `news_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `news_categories`
--

INSERT INTO `news_categories` (`id`, `name`) VALUES
(1, 'Academic'),
(5, 'Achievements'),
(6, 'Alumni'),
(4, 'Announcements'),
(3, 'Events'),
(7, 'School News'),
(2, 'Sports');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'general',
  `title` varchar(150) NOT NULL,
  `body` text DEFAULT NULL,
  `link` varchar(255) DEFAULT NULL,
  `target_role` varchar(50) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `type`, `title`, `body`, `link`, `target_role`, `is_read`, `created_at`) VALUES
(3, 'maintenance', 'New maintenance report (high)', 'broken chair — ref KHS-MR-HXDF7\nLocation: class', '/admin/maintenance/list.php', NULL, 1, '2026-08-25 00:17:14'),
(4, 'maintenance', 'New maintenance report (urgent)', 'Snake in class — ref KHS-MR-8V7CR\nLocation: Class', '/admin/maintenance/list.php', NULL, 1, '2026-08-25 02:02:12'),
(5, 'security', 'Failed admin logins: \'admin\'', '3 wrong password attempts from IP ::1.', '/admin/users/list.php', 'super_admin', 1, '2026-08-29 21:10:31'),
(6, 'security', 'Failed admin logins: \'admin\'', '4 wrong password attempts from IP unknown.', '/admin/users/list.php', 'super_admin', 1, '2026-08-29 21:23:06'),
(7, 'general', 'New alumni story submitted: From KCSE to Campus, Hustling to Piloting: My Journey', 'douglas mwangi njuguna (Class of 2025) submitted a story for review.', '/admin/alumni/stories.php', 'content_manager', 0, '2026-08-29 22:26:30'),
(8, 'security', 'Failed admin logins: \'admin\'', '3 wrong password attempts from IP ::1.', '/admin/users/list.php', 'super_admin', 1, '2026-08-29 22:28:25'),
(9, 'general', 'New alumni story submitted: From KCSE to Campus, Hustling to Piloting: My Journey', 'douglas mwangi njuguna (Class of 2025) submitted a story for review.', '/admin/alumni/stories.php', 'content_manager', 0, '2026-08-29 22:54:49'),
(10, 'general', 'New alumni story submitted: From D+ to B+ in One Year: How I Transformed My Academic Journey', 'douglas njuguna (Class of 2012) submitted a story for review.', '/admin/alumni/stories.php', 'content_manager', 0, '2026-08-29 23:40:54'),
(11, 'feedback', 'New complaint received', 'Subject: Request for Login Credentials\nTracking code: KHS-FB-BHCY7\nFrom: douglas njuguna <douglasnjuguna76@gmail.com>', '/admin/feedback/list.php', NULL, 1, '2026-08-30 20:29:44'),
(12, 'security', 'Failed admin logins: \'otptester\'', '3 wrong password attempts from IP 127.0.0.1.', '/admin/users/list.php', 'super_admin', 0, '2026-09-02 22:24:24'),
(13, 'security', 'Admin account locked: \'otptester\'', 'Locked after 5 failed password attempts from IP 127.0.0.1. An unlock code was emailed to the account holder.', '/admin/users/list.php', 'super_admin', 0, '2026-09-02 22:24:30'),
(14, 'security', 'Failed admin logins: \'otptester2\'', '3 wrong password attempts from IP 127.0.0.1.', '/admin/users/list.php', 'super_admin', 0, '2026-09-02 22:24:44'),
(15, 'security', 'Admin account locked: \'otptester2\'', 'Locked after 5 failed password attempts from IP 127.0.0.1. An unlock code was emailed to the account holder.', '/admin/users/list.php', 'super_admin', 0, '2026-09-02 22:24:51'),
(16, 'security', 'Failed admin logins: \'admin\'', '3 wrong password attempts from IP ::1.', '/admin/users/list.php', 'super_admin', 0, '2026-09-02 22:27:08'),
(17, 'security', 'Admin account locked: \'admin\'', 'Locked after 5 failed password attempts from IP ::1. An unlock code was emailed to the account holder.', '/admin/users/list.php', 'super_admin', 0, '2026-09-02 22:27:28'),
(18, 'message', 'New contact message: Tends application', 'From: Jamestown kiguhu <tomdaggie1@gmail.com>\n0768466612', '/admin/messages/list.php', NULL, 0, '2026-09-04 20:31:05'),
(19, 'message', 'New contact message: Tends application', 'From: Jamestown kiguhu <tomdaggie1@gmail.com>\n0768466612', '/admin/messages/list.php', NULL, 1, '2026-09-04 20:31:19'),
(20, 'maintenance', 'New maintenance report (high)', 'Dghj — ref KHS-MR-4XFCQ\nLocation: Gffg', '/admin/maintenance/list.php', NULL, 1, '2026-09-04 20:35:32'),
(22, 'general', 'New teacher registration awaiting approval', 'mary moraa (lee8417674@gmail.com) has registered to upload assignments. Approve the account under Admin > Teacher Accounts.', '/admin/teacher/list.php', 'academic_manager', 0, '2026-09-11 00:01:05');

-- --------------------------------------------------------

--
-- Table structure for table `page_visits`
--

CREATE TABLE `page_visits` (
  `id` int(11) NOT NULL,
  `page` varchar(80) NOT NULL,
  `path` varchar(255) NOT NULL DEFAULT '',
  `visited_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `page_visits`
--

INSERT INTO `page_visits` (`id`, `page`, `path`, `visited_at`) VALUES
(1, 'finance.php', '/kangema-portal/pages/finance.php?year=2025&term=2', '2026-09-01 20:39:59'),
(2, 'index.php', '/kangema-portal/', '2026-09-01 20:40:05'),
(3, 'about.php', '/kangema-portal/pages/about.php', '2026-09-01 20:40:05'),
(4, 'contact.php', '/kangema-portal/pages/contact.php', '2026-09-01 20:40:05'),
(5, 'finance.php', '/kangema-portal/pages/finance.php?year=2025&term=1', '2026-09-01 20:40:06'),
(6, 'finance.php', '/kangema-portal/pages/finance.php?year=2025&term=3', '2026-09-01 20:40:15'),
(7, 'finance.php', '/kangema-portal/pages/finance.php', '2026-09-01 20:42:27'),
(8, 'finance.php', '/kangema-portal/pages/finance.php?year=2026&term=0', '2026-09-01 20:42:30'),
(9, 'finance.php', '/kangema-portal/pages/finance.php?year=2026&term=0', '2026-09-01 20:42:56'),
(10, 'finance.php', '/kangema-portal/pages/finance.php', '2026-09-01 20:45:00'),
(11, 'finance.php', '/kangema-portal/pages/finance.php?year=2026&term=0', '2026-09-01 20:46:03'),
(12, 'finance.php', '/kangema-portal/pages/finance.php?year=2026&term=0', '2026-09-01 20:46:08'),
(13, 'finance.php', '/kangema-portal/pages/finance.php?year=2025&term=1', '2026-09-01 20:46:15'),
(14, 'finance.php', '/kangema-portal/pages/finance.php?year=2025&term=3', '2026-09-01 20:46:51'),
(15, 'finance.php', '/kangema-portal/pages/finance.php?year=2026&term=2', '2026-09-01 20:46:57'),
(16, 'contact.php', '/kangema-portal/pages/contact.php', '2026-09-01 20:49:39'),
(17, 'news.php', '/kangema-portal/pages/news.php', '2026-09-01 20:49:45'),
(18, 'finance.php', '/kangema-portal/pages/finance.php?year=2025&term=1', '2026-09-01 20:55:52'),
(19, 'finance.php', '/kangema-portal/pages/finance.php?year=2025&term=1', '2026-09-01 20:55:57'),
(20, 'finance.php', '/kangema-portal/pages/finance.php?year=2025&term=1', '2026-09-01 20:55:58'),
(21, 'finance.php', '/kangema-portal/pages/finance.php?year=2025&term=1', '2026-09-01 20:55:59'),
(22, 'finance.php', '/kangema-portal/pages/finance.php?year=2025&term=1', '2026-09-01 20:56:01'),
(23, 'finance.php', '/kangema-portal/pages/finance.php?year=2025&term=1', '2026-09-01 20:58:07'),
(24, 'news.php', '/kangema-portal/pages/news.php', '2026-09-01 20:59:37'),
(25, 'facilities.php', '/kangema-portal/pages/facilities.php', '2026-09-01 20:59:47'),
(26, 'finance.php', '/kangema-portal/pages/finance.php?year=2025&term=1', '2026-09-01 21:00:54'),
(27, 'finance.php', '/kangema-portal/pages/finance.php?year=2025&term=1', '2026-09-01 21:01:50'),
(28, 'facilities.php', '/kangema-portal/pages/facilities.php', '2026-09-01 21:04:07'),
(29, 'facilities.php', '/kangema-portal/pages/facilities.php', '2026-09-01 21:05:58'),
(30, 'finance.php', '/kangema-portal/pages/finance.php?year=2025&term=1', '2026-09-01 21:08:44'),
(31, 'finance.php', '/kangema-portal/pages/finance.php?year=2025&term=1', '2026-09-01 21:10:26'),
(32, 'temp_test_nl.php', '', '2026-09-01 21:11:19'),
(33, 'temp_test_nl_sub.php', '', '2026-09-01 21:11:23'),
(34, 'temp_test_nl_dismiss.php', '', '2026-09-01 21:11:23'),
(35, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:11:28'),
(36, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:11:34'),
(37, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:11:40'),
(38, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:11:40'),
(39, 'facilities.php', '/kangema-portal/pages/facilities.php', '2026-09-01 21:12:20'),
(40, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:12:21'),
(41, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:12:24'),
(42, 'news.php', '/kangema-portal/pages/news.php', '2026-09-01 21:12:38'),
(43, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:12:41'),
(44, 'finance.php', '/kangema-portal/pages/finance.php?year=2025&term=1', '2026-09-01 21:13:03'),
(45, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:13:06'),
(46, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:13:42'),
(47, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:13:44'),
(48, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:13:51'),
(49, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:13:53'),
(50, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-01 21:14:05'),
(51, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-01 21:14:07'),
(52, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-01 21:14:09'),
(53, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-01 21:14:11'),
(54, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:14:19'),
(55, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:16:11'),
(56, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:17:59'),
(57, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:18:17'),
(58, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:18:38'),
(59, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:18:43'),
(60, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:20:18'),
(61, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:20:39'),
(62, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:20:56'),
(63, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:20:59'),
(64, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:21:10'),
(65, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:21:17'),
(66, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:21:22'),
(67, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:21:33'),
(68, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:24:03'),
(69, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:24:04'),
(70, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:24:56'),
(71, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:25:04'),
(72, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:25:11'),
(73, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:25:18'),
(74, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:25:20'),
(75, 'about.php', '/kangema-portal/pages/about.php', '2026-09-01 21:25:23'),
(76, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:25:24'),
(77, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:27:12'),
(78, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:27:13'),
(79, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:27:15'),
(80, 'history.php', '/kangema-portal/pages/history.php', '2026-09-01 21:27:32'),
(81, 'history.php', '/kangema-portal/pages/history.php', '2026-09-01 21:27:34'),
(82, 'news.php', '/kangema-portal/pages/news.php', '2026-09-01 21:27:58'),
(83, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:28:02'),
(84, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:28:29'),
(85, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:35:37'),
(86, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:55:10'),
(87, 'about.php', '/kangema-portal/pages/about.php', '2026-09-01 21:56:10'),
(88, 'index.php', '/kangema-portal/index.php', '2026-09-01 21:59:05'),
(89, 'about.php', '/kangema-portal/pages/about.php', '2026-09-01 22:16:20'),
(90, 'index.php', '/kangema-portal/index.php', '2026-09-01 22:16:23'),
(91, 'article.php', '/kangema-portal/pages/article.php?slug=kangema-high-school-continues-to-invest-in-better-learning-facilities-d44e94', '2026-09-01 22:17:00'),
(92, 'blog.php', '/kangema-portal/pages/blog.php', '2026-09-01 22:17:11'),
(93, 'index.php', '/kangema-portal/index.php', '2026-09-01 22:17:32'),
(94, 'index.php', '/kangema-portal/index.php', '2026-09-01 22:22:37'),
(95, 'index.php', '/kangema-portal/', '2026-09-02 19:45:49'),
(96, 'article.php', '/kangema-portal/pages/article.php?slug=a-journey-of-excellence-from-form-one-to-kcse-801c9b', '2026-09-02 19:46:42'),
(97, 'blog.php', '/kangema-portal/pages/blog.php', '2026-09-02 19:46:49'),
(98, 'article.php', '/kangema-portal/pages/article.php?slug=kangema-high-school-continues-to-invest-in-better-learning-facilities-d44e94', '2026-09-02 19:46:51'),
(99, 'finance.php', '/kangema-portal/pages/finance.php', '2026-09-02 19:47:13'),
(100, 'finance.php', '/kangema-portal/pages/finance.php?year=2026&term=0', '2026-09-02 19:47:18'),
(101, 'index.php', '/kangema-portal/index.php', '2026-09-02 19:49:37'),
(102, 'news.php', '/kangema-portal/pages/news.php', '2026-09-02 19:50:26'),
(103, 'index.php', '/kangema-portal/index.php', '2026-09-02 19:50:29'),
(104, 'index.php', '/kangema-portal/index.php', '2026-09-02 19:50:52'),
(105, 'index.php', '/kangema-portal/index.php', '2026-09-02 19:51:00'),
(106, 'index.php', '/kangema-portal/index.php', '2026-09-02 19:53:35'),
(107, 'index.php', '/kangema-portal/index.php', '2026-09-02 19:53:36'),
(108, 'index.php', '/kangema-portal/index.php', '2026-09-02 19:53:43'),
(109, 'index.php', '/kangema-portal/index.php', '2026-09-02 19:55:01'),
(110, 'index.php', '/kangema-portal/index.php', '2026-09-02 19:55:07'),
(111, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:00:02'),
(112, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:03:19'),
(113, 'contact.php', '/kangema-portal/pages/contact.php', '2026-09-02 20:03:31'),
(114, 'khs_render.php', '', '2026-09-02 20:11:21'),
(115, 'khs_e2e.php', '', '2026-09-02 20:12:03'),
(116, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:12:36'),
(117, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:13:20'),
(118, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:24:56'),
(119, 'khs_final.php', '', '2026-09-02 20:26:42'),
(120, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:28:37'),
(121, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:28:38'),
(122, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:28:41'),
(123, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:30:27'),
(124, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:33:08'),
(125, 'khs_rend.php', '', '2026-09-02 20:33:45'),
(126, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:34:22'),
(127, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:34:26'),
(128, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:34:35'),
(129, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:37:02'),
(130, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:37:49'),
(131, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:38:02'),
(132, 'khs_rend2.php', '', '2026-09-02 20:42:27'),
(133, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:44:01'),
(134, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:44:32'),
(135, 'news.php', '/kangema-portal/pages/news.php', '2026-09-02 20:45:02'),
(136, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:45:05'),
(137, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:50:33'),
(138, 'index.php', '/kangema-portal/index.php', '2026-09-02 20:50:36'),
(139, 'index.php', '/kangema-portal/', '2026-09-02 20:51:06'),
(140, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:08:21'),
(141, 'index.php', '/kangema-portal/', '2026-09-02 21:12:21'),
(142, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:23:21'),
(143, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:28:53'),
(144, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:30:38'),
(145, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:31:19'),
(146, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:31:26'),
(147, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:32:44'),
(148, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:33:29'),
(149, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:36:38'),
(150, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:36:46'),
(151, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:36:53'),
(152, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:36:54'),
(153, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:37:17'),
(154, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:38:04'),
(155, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:38:21'),
(156, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:38:29'),
(157, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:39:08'),
(158, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:39:09'),
(159, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:42:15'),
(160, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:42:58'),
(161, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:43:02'),
(162, 'finance.php', '/kangema-portal/pages/finance.php', '2026-09-02 21:43:33'),
(163, 'facilities.php', '/kangema-portal/pages/facilities.php', '2026-09-02 21:43:34'),
(164, 'facilities.php', '/kangema-portal/pages/facilities.php', '2026-09-02 21:43:35'),
(165, 'gallery.php', '/kangema-portal/pages/gallery.php', '2026-09-02 21:43:48'),
(166, 'gallery.php', '/kangema-portal/pages/gallery.php', '2026-09-02 21:46:17'),
(167, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:46:19'),
(168, 'index.php', '/kangema-portal/index.php', '2026-09-02 21:46:32'),
(169, 'index.php', '/kangema-portal/index.php', '2026-09-02 22:43:59'),
(170, 'index.php', '/kangema-portal/', '2026-09-02 22:52:37'),
(171, 'news.php', '/kangema-portal/pages/news.php', '2026-09-04 19:56:05'),
(172, 'index.php', '/kangema-portal/index.php', '2026-09-04 19:56:07'),
(173, 'about.php', '/kangema-portal/pages/about.php', '2026-09-04 19:58:15'),
(174, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-04 19:58:35'),
(175, 'results.php', '/kangema-portal/pages/results.php', '2026-09-04 20:00:03'),
(176, 'finance.php', '/kangema-portal/pages/finance.php', '2026-09-04 20:00:26'),
(177, 'gallery.php', '/kangema-portal/pages/gallery.php', '2026-09-04 20:02:41'),
(178, 'blog.php', '/kangema-portal/pages/blog.php', '2026-09-04 20:02:45'),
(179, 'article.php', '/kangema-portal/pages/article.php?slug=kangema-high-school-celebrates-strong-2025-academic-performance-0c368c', '2026-09-04 20:03:22'),
(180, 'blog.php', '/kangema-portal/pages/blog.php', '2026-09-04 20:03:29'),
(181, 'about.php', '/kangema-portal/pages/about.php', '2026-09-04 20:03:41'),
(182, 'events.php', '/kangema-portal/pages/events.php', '2026-09-04 20:03:49'),
(183, 'index.php', '/kangema-portal/index.php', '2026-09-04 20:04:01'),
(184, 'contact.php', '/kangema-portal/pages/contact.php', '2026-09-04 20:04:34'),
(185, 'contact.php', '/kangema-portal/pages/contact.php', '2026-09-04 20:06:17'),
(186, 'admissions.php', '/kangema-portal/pages/admissions.php', '2026-09-04 20:06:23'),
(187, 'feedback.php', '/kangema-portal/pages/feedback.php', '2026-09-04 20:07:08'),
(188, 'contact.php', '/kangema-portal/pages/contact.php', '2026-09-04 20:08:44'),
(189, 'contact.php', '/kangema-portal/pages/contact.php', '2026-09-04 20:28:43'),
(190, 'contact.php', '/kangema-portal/pages/contact.php', '2026-09-04 20:31:27'),
(191, 'contact.php', '/kangema-portal/pages/contact.php', '2026-09-04 20:31:33'),
(192, 'facilities.php', '/kangema-portal/pages/facilities.php', '2026-09-04 20:34:23'),
(193, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-04 20:34:38'),
(194, 'report_issue.php', '/kangema-portal/pages/report_issue.php', '2026-09-04 20:34:56'),
(195, 'report_issue.php', '/kangema-portal/pages/report_issue.php', '2026-09-04 20:35:35'),
(196, 'gallery.php', '/kangema-portal/pages/gallery.php', '2026-09-04 21:08:17'),
(197, 'contact.php', '/kangema-portal/pages/contact.php', '2026-09-04 21:08:17'),
(198, 'alumni.php', '/kangema-portal/pages/alumni.php', '2026-09-04 21:08:17'),
(199, 'facilities.php', '/kangema-portal/pages/facilities.php', '2026-09-04 21:08:17'),
(200, 'history.php', '/kangema-portal/pages/history.php', '2026-09-04 21:08:17'),
(201, 'about.php', '/kangema-portal/pages/about.php', '2026-09-04 21:08:17'),
(202, 'events.php', '/kangema-portal/pages/events.php', '2026-09-04 21:08:17'),
(203, 'gallery.php', '/kangema-portal/pages/gallery.php', '2026-09-04 21:08:40'),
(204, 'contact.php', '/kangema-portal/pages/contact.php', '2026-09-04 21:08:40'),
(205, 'alumni.php', '/kangema-portal/pages/alumni.php', '2026-09-04 21:08:40'),
(206, 'history.php', '/kangema-portal/pages/history.php', '2026-09-04 21:08:40'),
(207, 'index.php', '/kangema-portal/', '2026-09-04 21:10:42'),
(208, 'blog.php', '/kangema-portal/pages/blog.php', '2026-09-04 21:11:04'),
(209, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-04 21:11:09'),
(210, 'facilities.php', '/kangema-portal/pages/facilities.php', '2026-09-04 21:11:18'),
(211, 'gallery.php', '/kangema-portal/pages/gallery.php', '2026-09-04 21:11:25'),
(212, 'about.php', '/kangema-portal/pages/about.php', '2026-09-04 21:11:56'),
(213, 'history.php', '/kangema-portal/pages/history.php', '2026-09-04 21:12:03'),
(214, 'news.php', '/kangema-portal/pages/news.php', '2026-09-04 21:12:23'),
(215, 'news.php', '/kangema-portal/pages/news.php?category=Academic', '2026-09-04 21:23:04'),
(216, 'news.php', '/kangema-portal/pages/news.php?category=Achievements', '2026-09-04 21:23:06'),
(217, 'news.php', '/kangema-portal/pages/news.php?category=Academic', '2026-09-04 21:23:08'),
(218, 'news.php', '/kangema-portal/pages/news.php', '2026-09-04 21:23:11'),
(219, 'news.php', '/kangema-portal/pages/news.php?category=School+News', '2026-09-04 21:23:18'),
(220, 'news.php', '/kangema-portal/pages/news.php?category=Sports', '2026-09-04 21:23:21'),
(221, 'news.php', '/kangema-portal/pages/news.php?category=Sports', '2026-09-04 21:25:02'),
(222, 'news.php', '/kangema-portal/pages/news.php?category=Sports', '2026-09-04 21:26:22'),
(223, 'article.php', '/kangema-portal/pages/article.php?slug=boys-volleyball-team-storms-into-sub-county-championships', '2026-09-04 21:26:42'),
(224, 'news.php', '/kangema-portal/pages/news.php?category=Announcements', '2026-09-04 21:26:59'),
(225, 'news.php', '/kangema-portal/pages/news.php?category=Announcements', '2026-09-04 21:27:23'),
(226, 'news.php', '/kangema-portal/pages/news.php?category=Announcements', '2026-09-04 21:27:48'),
(227, 'news.php', '/kangema-portal/pages/news.php?category=Announcements', '2026-09-04 21:28:22'),
(228, 'news.php', '/kangema-portal/pages/news.php?category=Alumni', '2026-09-04 21:28:53'),
(229, 'news.php', '/kangema-portal/pages/news.php?category=Achievements', '2026-09-04 21:28:55'),
(230, 'news.php', '/kangema-portal/pages/news.php?category=Achievements', '2026-09-04 21:29:56'),
(231, 'news.php', '/kangema-portal/pages/news.php?category=Achievements', '2026-09-04 21:30:31'),
(232, 'article.php', '/kangema-portal/pages/article.php?slug=students-shine-at-county-science-and-engineering-congress', '2026-09-04 21:31:04'),
(233, 'news.php', '/kangema-portal/pages/news.php', '2026-09-04 21:31:10'),
(234, 'report_issue.php', '/kangema-portal/pages/report_issue.php', '2026-09-04 21:32:23'),
(235, 'index.php', '/kangema-portal/index.php', '2026-09-04 21:32:42'),
(236, 'news.php', '/kangema-portal/pages/news.php', '2026-09-04 21:32:48'),
(237, 'finance.php', '/kangema-portal/pages/finance.php', '2026-09-04 21:33:56'),
(238, 'alumni.php', '/kangema-portal/pages/alumni.php', '2026-09-04 21:34:06'),
(239, 'article.php', '/kangema-portal/pages/article.php?slug=kangema-high-celebrates-best-kcse-results-in-a-decade', '2026-09-04 21:37:54'),
(240, 'index.php', '/kangema-portal/index.php', '2026-09-04 21:38:10'),
(241, 'index.php', '/kangema-portal/index.php', '2026-09-04 21:38:17'),
(242, 'index.php', '/kangema-portal/index.php', '2026-09-04 21:38:46'),
(243, 'article.php', '/kangema-portal/pages/article.php?slug=kangema-high-celebrates-best-kcse-results-in-a-decade', '2026-09-04 21:39:38'),
(244, 'article.php', '/kangema-portal/pages/article.php?slug=kangema-high-celebrates-best-kcse-results-in-a-decade', '2026-09-04 21:39:40'),
(245, 'alumni.php', '/kangema-portal/pages/alumni.php', '2026-09-04 21:40:07'),
(246, 'index.php', '/kangema-portal/index.php', '2026-09-04 21:43:35'),
(247, 'alumni.php', '/kangema-portal/pages/alumni.php', '2026-09-04 21:49:31'),
(248, 'documents.php', '/kangema-portal/pages/documents.php', '2026-09-04 21:49:55'),
(249, 'documents.php', '/kangema-portal/pages/documents.php?cat=6', '2026-09-04 21:49:58'),
(250, 'index.php', '/kangema-portal/index.php', '2026-09-04 21:50:07'),
(251, 'index.php', '/kangema-portal/index.php', '2026-09-04 21:50:16'),
(252, 'news.php', '/kangema-portal/pages/news.php', '2026-09-04 22:01:22'),
(253, 'news.php', '/kangema-portal/pages/news.php', '2026-09-04 22:48:51'),
(254, 'index.php', '/kangema-portal/', '2026-09-07 21:44:49'),
(255, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-07 21:44:55'),
(256, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-07 21:47:28'),
(257, 'index.php', '/kangema-portal/', '2026-09-07 21:50:00'),
(258, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-07 21:50:20'),
(259, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-07 21:52:16'),
(260, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-07 22:08:23'),
(261, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-07 22:08:35'),
(262, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-07 22:12:58'),
(263, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-07 22:17:09'),
(264, 'assignments.php', '/kangema-portal/pages/assignments.php?year=2026&term=1&subject=Mathematics', '2026-09-07 22:17:20'),
(265, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-07 22:17:58'),
(266, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-07 22:18:03'),
(267, 'facilities.php', '/kangema-portal/pages/facilities.php', '2026-09-07 22:18:09'),
(268, 'facilities.php', '/kangema-portal/pages/facilities.php', '2026-09-07 22:18:12'),
(269, 'facilities.php', '/kangema-portal/pages/facilities.php', '2026-09-07 22:18:13'),
(270, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-07 22:18:25'),
(271, 'assignments.php', '/kangema-portal/pages/assignments.php?year=2026&term=0&subject=', '2026-09-07 22:18:39'),
(272, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-07 22:18:58'),
(273, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-07 22:19:05'),
(274, 'assignments.php', '/kangema-portal/pages/assignments.php?year=2026&term=0&subject=', '2026-09-07 22:24:26'),
(275, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-07 22:27:23'),
(276, 'assignments.php', '/kangema-portal/pages/assignments.php?year=2026&term=1&subject=', '2026-09-07 22:27:47'),
(277, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-07 22:28:02'),
(278, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-07 22:28:05'),
(279, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-07 22:28:09'),
(280, 'index.php', '/kangema-portal/', '2026-09-07 22:39:23'),
(281, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-07 22:39:40'),
(282, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-07 22:59:15'),
(283, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-07 22:59:17'),
(284, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-07 22:59:18'),
(285, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-07 22:59:20'),
(286, 'finance.php', '/kangema-portal/pages/finance.php', '2026-09-07 22:59:26'),
(287, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-07 22:59:45'),
(288, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-07 23:00:30'),
(289, 'assignments.php', '/kangema-portal/pages/assignments.php?year=2026&term=1&subject=Mathematics', '2026-09-07 23:00:42'),
(290, 'finance.php', '/kangema-portal/pages/finance.php', '2026-09-07 23:02:05'),
(291, 'finance.php', '/kangema-portal/pages/finance.php', '2026-09-07 23:02:39'),
(292, 'documents.php', '/kangema-portal/pages/documents.php', '2026-09-07 23:18:06'),
(293, 'index.php', '/kangema-portal/', '2026-09-08 18:34:41'),
(294, 'index.php', '/kangema-portal/', '2026-09-08 18:34:48'),
(295, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-08 18:35:53'),
(296, 'documents.php', '/kangema-portal/pages/documents.php', '2026-09-08 18:36:17'),
(297, 'news.php', '/kangema-portal/pages/news.php', '2026-09-08 19:15:10'),
(298, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-08 19:15:13'),
(299, 'finance.php', '/kangema-portal/pages/finance.php', '2026-09-08 19:15:33'),
(300, 'finance.php', '/kangema-portal/pages/finance.php', '2026-09-08 19:15:36'),
(301, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-08 19:15:59'),
(302, 'finance.php', '/kangema-portal/pages/finance.php', '2026-09-08 22:02:11'),
(303, 'finance.php', '/kangema-portal/pages/finance.php', '2026-09-08 22:04:59'),
(304, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-08 22:05:47'),
(305, 'finance.php', '/kangema-portal/pages/finance.php', '2026-09-08 22:05:50'),
(306, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-08 22:06:06'),
(307, 'history.php', '/kangema-portal/pages/history.php', '2026-09-08 22:06:16'),
(308, 'about.php', '/kangema-portal/pages/about.php', '2026-09-08 22:11:28'),
(309, 'about.php', '/kangema-portal/pages/about.php', '2026-09-08 22:11:43'),
(310, 'about.php', '/kangema-portal/pages/about.php', '2026-09-08 22:11:54'),
(311, 'finance.php', '/kangema-portal/pages/finance.php', '2026-09-08 22:13:00'),
(312, 'about.php', '/kangema-portal/pages/about.php', '2026-09-08 22:13:01'),
(313, 'about.php', '/kangema-portal/pages/about.php', '2026-09-08 22:14:01'),
(314, 'about.php', '/kangema-portal/pages/about.php', '2026-09-08 22:14:20'),
(315, 'about.php', '/kangema-portal/pages/about.php', '2026-09-08 22:16:18'),
(316, 'about.php', '/kangema-portal/pages/about.php', '2026-09-08 22:16:46'),
(317, 'history.php', '/kangema-portal/pages/history.php', '2026-09-08 22:19:55'),
(318, 'about.php', '/kangema-portal/pages/about.php', '2026-09-08 22:20:07'),
(319, 'about.php', '/kangema-portal/pages/about.php', '2026-09-08 22:20:10'),
(320, 'about.php', '/kangema-portal/pages/about.php', '2026-09-08 22:20:13'),
(321, 'history.php', '/kangema-portal/pages/history.php', '2026-09-08 22:20:58'),
(322, 'history.php', '/kangema-portal/pages/history.php', '2026-09-08 22:21:03'),
(323, 'admissions.php', '/kangema-portal/pages/admissions.php', '2026-09-08 22:22:13'),
(324, 'about.php', '/kangema-portal/pages/about.php', '2026-09-08 22:22:21'),
(325, 'index.php', '/kangema-portal/index.php', '2026-09-08 22:23:37'),
(326, 'contact.php', '/kangema-portal/pages/contact.php', '2026-09-08 22:28:23'),
(327, 'index.php', '/kangema-portal/index.php', '2026-09-08 22:29:11'),
(328, 'contact.php', '/kangema-portal/pages/contact.php', '2026-09-08 22:29:16'),
(329, 'index.php', '/kangema-portal/', '2026-09-08 22:33:49'),
(330, 'about.php', '/kangema-portal/pages/about.php', '2026-09-08 22:34:05'),
(331, 'contact.php', '/kangema-portal/pages/contact.php', '2026-09-08 22:34:36'),
(332, 'leadership.php', '/kangema-portal/pages/leadership.php', '2026-09-08 22:36:07'),
(333, 'contact.php', '/kangema-portal/pages/contact.php', '2026-09-08 22:36:51'),
(334, 'contact.php', '/kangema-portal/pages/contact.php', '2026-09-08 22:39:09'),
(335, 'contact.php', '/kangema-portal/pages/contact.php', '2026-09-08 22:39:17'),
(336, 'index.php', '/kangema-portal/index.php', '2026-09-08 22:40:55'),
(337, 'about.php', '/kangema-portal/pages/about.php', '2026-09-08 23:04:47'),
(338, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-08 23:04:55'),
(339, 'news.php', '/kangema-portal/pages/news.php', '2026-09-08 23:05:19'),
(340, 'news.php', '/kangema-portal/pages/news.php', '2026-09-08 23:05:23'),
(341, 'blog.php', '/kangema-portal/pages/blog.php', '2026-09-08 23:05:24'),
(342, 'facilities.php', '/kangema-portal/pages/facilities.php', '2026-09-08 23:05:28'),
(343, 'index.php', '/kangema-portal/', '2026-09-10 23:19:25'),
(344, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-10 23:20:25'),
(345, 'contact.php', '/kangema-portal/pages/contact.php', '2026-09-10 23:23:50'),
(346, 'index.php', '/kangema-portal/index.php', '2026-09-10 23:24:25'),
(347, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-10 23:24:37'),
(348, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-10 23:27:12'),
(349, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-10 23:27:34'),
(350, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-10 23:27:42'),
(351, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-10 23:28:09'),
(352, 'teacher_register.php', '/kangema-portal/pages/teacher_register.php', '2026-09-10 23:51:37'),
(353, 'index.php', '/kangema-portal/index.php', '2026-09-10 23:51:37'),
(354, 'teacher_register.php', '/kangema-portal/pages/teacher_register.php', '2026-09-10 23:51:43'),
(355, 'teacher_register.php', '/kangema-portal/pages/teacher_register.php', '2026-09-10 23:52:02'),
(356, 'teacher_register.php', '/kangema-portal/pages/teacher_register.php', '2026-09-10 23:52:02'),
(357, 'teacher_register.php', '/kangema-portal/pages/teacher_register.php', '2026-09-10 23:52:24'),
(358, 'teacher_register.php', '/kangema-portal/pages/teacher_register.php', '2026-09-10 23:52:24'),
(359, 'teacher_register.php', '/kangema-portal/pages/teacher_register.php', '2026-09-10 23:52:31'),
(360, 'teacher_register.php', '/kangema-portal/pages/teacher_register.php', '2026-09-10 23:52:31'),
(361, 'teacher_register.php', '/kangema-portal/pages/teacher_register.php', '2026-09-10 23:53:01'),
(362, 'teacher_register.php', '/kangema-portal/pages/teacher_register.php', '2026-09-10 23:53:05'),
(363, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-10 23:55:42'),
(364, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-10 23:57:43'),
(365, 'teacher_register.php', '/kangema-portal/pages/teacher_register.php', '2026-09-10 23:57:51'),
(366, 'teacher_register.php', '/kangema-portal/pages/teacher_register.php', '2026-09-10 23:59:20'),
(367, 'teacher_register.php', '/kangema-portal/pages/teacher_register.php', '2026-09-11 00:01:09'),
(368, 'index.php', '/kangema-portal/', '2026-09-11 05:48:55'),
(369, 'academics.php', '/kangema-portal/pages/academics.php', '2026-09-11 05:49:01'),
(370, 'teacher_register.php', '/kangema-portal/pages/teacher_register.php', '2026-09-11 05:49:06'),
(371, 'index.php', '/kangema-portal/', '2026-09-11 21:38:12'),
(372, 'teacher_register.php', '/kangema-portal/pages/teacher_register.php', '2026-09-11 21:38:36'),
(373, 'index.php', '/kangema-portal/', '2026-09-11 21:57:27'),
(374, 'assignments.php', '/kangema-portal/pages/assignments.php', '2026-09-11 21:57:32'),
(375, 'index.php', '/kangema-portal/', '2026-09-12 18:37:02');

-- --------------------------------------------------------

--
-- Table structure for table `results_publication`
--

CREATE TABLE `results_publication` (
  `id` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 0,
  `principal_remarks` text DEFAULT NULL,
  `published_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `results_publication`
--

INSERT INTO `results_publication` (`id`, `year`, `is_published`, `principal_remarks`, `published_at`) VALUES
(1, 2020, 1, NULL, '2026-08-24 20:46:37'),
(2, 2023, 1, NULL, '2026-08-24 20:46:40'),
(3, 2021, 1, NULL, '2026-08-24 20:46:43'),
(4, 2025, 1, NULL, '2026-08-25 00:16:44'),
(5, 2024, 1, NULL, '2026-08-25 00:16:48'),
(6, 2026, 1, NULL, '2026-08-25 00:56:39');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `description`) VALUES
(1, 'super_admin', 'Full access to all modules and user management'),
(2, 'content_manager', 'Manages news, events, gallery, homepage content'),
(3, 'academic_manager', 'Manages academic performance, results, achievements'),
(4, 'finance_manager', 'Manages fees, financial reports, development projects'),
(5, 'editor', 'Can create and edit content, cannot manage administrators'),
(12, 'operations_manager', 'Manages maintenance work orders, assets and the document centre'),
(23, 'alumni', 'Approved alumni who can write and edit their own story'),
(25, 'teacher', 'Approved teacher who can log in and upload assignments');

-- --------------------------------------------------------

--
-- Table structure for table `routes`
--

CREATE TABLE `routes` (
  `id` int(11) NOT NULL,
  `step_order` int(11) NOT NULL DEFAULT 0,
  `origin_label` varchar(120) NOT NULL,
  `instructions` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `routes`
--

INSERT INTO `routes` (`id`, `step_order`, `origin_label`, `instructions`) VALUES
(1, 1, 'From Nairobi', 'Take the Thika Superhighway to Makutano (Murang\'a Town) junction, then follow the Murang\'a–Kangema road through Ndakaini to Kangema town. The school gate is on the Iyego/Kanorero Rd shortly after the town centre.'),
(2, 2, 'From Murang\'a Town', 'Leave Murang\'a Town towards Kangema on C68. Continue through Gatura and Mathioya as the road winds up the ridge. At Kangema town centre, take the Iyego/Kanorero Road — the school is about 1 km up the road on the right.'),
(3, 3, 'From Thika', 'Drive via Gatanga along the Murang\'a Road, then branch towards Kangema through Kambiti and Moringa. Continue onto the Kangema ridge road and follow signs to the school gate.'),
(4, 4, 'From Kangema Town Centre', 'From the main market in Kangema town, head east along Iyego/Kanorero Road for approximately 1 km. The school main gate and signpost are on the right-hand side.');

-- --------------------------------------------------------

--
-- Table structure for table `school_history`
--

CREATE TABLE `school_history` (
  `id` int(11) NOT NULL,
  `era_label` varchar(80) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `school_history`
--

INSERT INTO `school_history` (`id`, `era_label`, `title`, `description`, `sort_order`, `created_at`) VALUES
(1, 'Founding Years', 'School established', 'Kangema High School was founded to serve the young men of the greater Kangema and Iyego basin, providing a disciplined, quality secondary education within reach of the local community.', 1, '2026-08-24 23:03:49'),
(2, 'Early Growth', 'Boarding wing introduced', 'With enrolment rising, the school opened its boarding wing, bringing students together from across Murang\'a County and neighbouring regions under one campus community.', 2, '2026-08-24 23:03:49'),
(3, 'Academic Transformation', 'Rise in KCSE performance', 'Sustained investment in teaching and learning saw the school post steadily improving KCSE mean scores, building a strong reputation for academic excellence and discipline.', 3, '2026-08-24 23:03:49'),
(4, 'Modern Era', 'ICT & infrastructure expansion', 'The school continues to expand — modern classrooms, upgraded science laboratories and ICT resources keep Kangema High School at the forefront of learning and character formation.', 4, '2026-08-24 23:03:49');

-- --------------------------------------------------------

--
-- Table structure for table `school_settings`
--

CREATE TABLE `school_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `school_settings`
--

INSERT INTO `school_settings` (`id`, `setting_key`, `setting_value`, `updated_at`) VALUES
(1, 'school_name', 'Kangema High', '2026-08-24 21:22:12'),
(2, 'school_motto', 'To produce academically sound, self-respecting young men who will have a positive impact in the society', '2026-08-24 21:22:12'),
(3, 'school_tagline', 'Excellence, Discipline, Service', '2026-08-24 21:22:12'),
(4, 'school_intro', 'Education extends beyond the classroom, shaping character, building confidence, and preparing learners for life.', '2026-09-02 21:46:12'),
(5, 'principal_welcome', 'It is my great pleasure to welcome you to Kangema High School, a community dedicated to nurturing excellence, discipline, integrity, and responsible leadership.\r\n\r\nAt Kangema, we believe that every learner is gifted with unique abilities, dreams, and potential. Our responsibility is not only to provide quality academic education, but also to create an environment where young people develop confidence, strong character, creativity, discipline, and the values necessary to succeed in life.\r\n\r\nWe recognize that true success extends beyond examination results. It is reflected in the ability to think critically, overcome challenges, respect others, take responsibility, and use one\'s talents to make a positive contribution to society. Through the commitment of our teachers, support from parents and guardians, and determination of our learners, we continue to build a culture where hard work, consistency, and excellence are celebrated.', '2026-09-02 21:30:35'),
(6, 'years_of_excellence', '20', '2026-08-24 21:22:12'),
(7, 'student_population', '1345', '2026-08-24 21:22:12'),
(8, 'alumni_count', '4789', '2026-08-24 21:22:12'),
(9, 'physical_address', 'Murang\'a county, Iyego/Kanorero Rd, Kangema', '2026-08-24 21:22:12'),
(10, 'postal_address', 'P.O.Box: 63-10202 Kangema', '2026-08-24 21:22:12'),
(11, 'phone_primary', '+254-60322126', '2026-08-24 21:22:12'),
(12, 'email_primary', 'daggie841@gmail.com', '2026-08-24 21:22:12'),
(13, 'vision', 'To be a centre of excellence, nurturing responsible, innovative, and successful future leaders.', '2026-08-24 21:22:12'),
(14, 'mission', 'To provide quality education that nurtures excellence, character, skills, and responsible leadership.', '2026-08-24 21:22:12'),
(15, 'google_maps_embed', '', '2026-08-24 21:22:12'),
(16, 'foundation_title', 'More Than Academic Success', '2026-09-02 20:24:38'),
(17, 'foundation_content', 'Kangema High School, we believe that true education goes beyond examination results and academic achievements. Our foundation is built on the understanding that every student has unique talents, abilities, dreams, and potential that deserve to be nurtured. We therefore strive to create an environment where learners can grow academically, socially, emotionally, creatively, and personally.\r\n\r\nOur commitment to excellence is reflected in the way we support students both inside and outside the classroom. Through dedicated teaching, mentorship, guidance, practical learning, sports, clubs, societies, leadership opportunities, and talent development, we equip our learners with skills that prepare them for life beyond school. We encourage curiosity, discipline, responsibility, teamwork, integrity, resilience, and respect for others.\r\n\r\nWe also understand that students perform best when they learn in a safe, supportive, and inspiring environment. That is why we continue to improve our facilities, learning resources, student welfare programs, and school infrastructure. From classrooms and laboratories to dining, accommodation, sports, and other essential facilities, every investment is aimed at creating an environment where learners can focus, discover their strengths, and pursue their ambitions.\r\n\r\nOur teachers play a central role in this journey. Beyond delivering lessons, they mentor, guide, encourage, and challenge students to believe in themselves and strive for continuous improvement. We also value the partnership between the school, parents, guardians, alumni, and the wider community because meaningful education is a shared responsibility.\r\n\r\nAt Kangema High School, success is not measured only by grades. It is also seen in the confidence of a student who discovers a talent, the discipline of a learner who takes responsibility, the courage to overcome challenges, and the character of a young person prepared to make a positive contribution to society.\r\n\r\nOur foundation is therefore simple: educate the mind, develop character, discover talent, and prepare every learner for a purposeful future.', '2026-09-02 20:24:38'),
(18, 'foundation_image', '/uploads/foundation/Muranga-High-School-min.jpg', '2026-09-02 20:24:38');

-- --------------------------------------------------------

--
-- Table structure for table `seo_settings`
--

CREATE TABLE `seo_settings` (
  `id` int(11) NOT NULL,
  `page_slug` varchar(100) NOT NULL,
  `seo_title` varchar(160) DEFAULT NULL,
  `meta_description` varchar(300) DEFAULT NULL,
  `og_image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `seo_settings`
--

INSERT INTO `seo_settings` (`id`, `page_slug`, `seo_title`, `meta_description`, `og_image`) VALUES
(1, 'home', 'Kangema High School | Home', 'Kangema High School is a national-standard secondary school in Kangema, Murang\'a County, Kenya.', NULL),
(2, 'about', 'About Kangema High School', 'History, vision, mission and leadership of Kangema High School.', NULL),
(3, 'academics', 'Academic Performance | Kangema High School', 'KCSE performance trends and results for Kangema High School.', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `social_links`
--

CREATE TABLE `social_links` (
  `id` int(11) NOT NULL,
  `platform` varchar(40) NOT NULL,
  `url` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `social_links`
--

INSERT INTO `social_links` (`id`, `platform`, `url`, `is_active`) VALUES
(13, 'Facebook', '#', 1),
(14, 'X (Twitter)', '#', 1),
(15, 'Instagram', '#', 1),
(16, 'TikTok', '#', 1);

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `id` int(11) NOT NULL,
  `name` varchar(80) NOT NULL,
  `year` int(11) NOT NULL,
  `mean_grade` varchar(5) NOT NULL,
  `trend` enum('up','stable','down') NOT NULL DEFAULT 'stable'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `name`, `year`, `mean_grade`, `trend`) VALUES
(1, 'Mathematics', 2025, 'B+', 'up'),
(2, 'English', 2025, 'B', 'stable'),
(3, 'Kiswahili', 2025, 'B+', 'up'),
(4, 'Biology', 2025, 'B', 'up'),
(5, 'Chemistry', 2025, 'B-', 'stable'),
(6, 'Physics', 2025, 'B-', 'up'),
(7, 'Geography', 2025, 'B-', 'up'),
(8, 'History & Government', 2025, 'B', 'stable'),
(9, 'Computer Studies', 2025, 'A-', 'down'),
(10, 'Business Studies', 2026, 'B', 'up'),
(11, 'English', 2026, 'B+', 'stable'),
(12, 'Christian Religious Education', 2026, 'C+', 'down'),
(13, 'Home Science', 2026, 'A', 'up'),
(14, 'Biology', 2026, 'C+', 'up'),
(15, 'Agriculture', 2026, 'A-', 'up');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `username` varchar(60) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login_at` datetime DEFAULT NULL,
  `failed_login_attempts` int(11) NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `login_unlock_otp_hash` varchar(255) DEFAULT NULL,
  `login_unlock_otp_expires_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `role_id`, `full_name`, `profile_photo`, `username`, `email`, `password_hash`, `is_active`, `last_login_at`, `failed_login_attempts`, `locked_until`, `created_at`, `updated_at`, `login_unlock_otp_hash`, `login_unlock_otp_expires_at`) VALUES
(1, 1, 'Site Administrator', '/uploads/profiles/1000809303.jpg', 'admin', 'daggie841@gmail.com', '$2y$10$BgS8EEfE8g9CWGQVs9ZqC.M2pLCiehembBQ0wajFm7h.Spr/A4uqO', 1, '2026-09-11 00:05:19', 0, NULL, '2026-08-24 21:09:49', '2026-09-11 00:05:19', NULL, NULL),
(3, 3, 'douglas njuguna', NULL, 'manager', 'tomdaggie1@gmail.com', '$2y$10$KfkGM62NdBUhGQ5C0vw2F.SvqdtZnaBiH6RHd2E4oz0juq8NvNFKm', 1, '2026-08-25 01:10:19', 0, NULL, '2026-08-24 23:47:45', '2026-09-02 22:45:49', NULL, NULL),
(5, 23, 'douglas mwangi njuguna', NULL, 'douglasnjuguna76', 'douglasnjuguna76@gmail.com', '$2y$10$T3dfA.nTlK3xuEOuF37k5.1JOt8uRfWPmZloRI/xFvr5f81TY4aCi', 1, '2026-08-29 22:53:33', 0, NULL, '2026-08-29 22:22:08', '2026-08-29 22:53:33', NULL, NULL),
(6, 23, 'douglas njuguna', NULL, 'douglasnjuguna74', 'douglasnjuguna74@gmail.com', '$2y$10$qdZ6UnYHx7VuH.4.9ongZONCrMrYrPsxHc/zYBrT9drLfZzoib72K', 1, '2026-08-29 23:37:56', 0, NULL, '2026-08-29 23:26:59', '2026-08-29 23:37:56', NULL, NULL),
(7, 12, 'Hettie McClure', '/uploads/profiles/glen.webp', 'Qwe', 'douglasnjuguna7476@gmail.com', '$2y$10$SNyKkzIXdxJJfenY.txZxu3jkkFGudtLXyqSq08jrkCqDMREsdo52', 1, '2026-09-11 00:04:47', 0, NULL, '2026-09-02 22:12:06', '2026-09-11 00:04:47', NULL, NULL),
(11, 25, 'mary moraa', NULL, 'mary', 'lee8417674@gmail.com', '$2y$10$oT0JRZ3HV62FCKMrPwATlOPXRWf4Xa1/WxJjZjCN96X22/0i4ut0a', 1, '2026-09-11 21:38:44', 0, NULL, '2026-09-11 00:01:05', '2026-09-11 21:38:44', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `workflow_events`
--

CREATE TABLE `workflow_events` (
  `id` int(11) NOT NULL,
  `entity_type` varchar(40) NOT NULL,
  `entity_id` int(11) NOT NULL,
  `from_status` varchar(30) DEFAULT NULL,
  `to_status` varchar(30) NOT NULL,
  `note` varchar(500) DEFAULT NULL,
  `actor_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `workflow_events`
--

INSERT INTO `workflow_events` (`id`, `entity_type`, `entity_id`, `from_status`, `to_status`, `note`, `actor_id`, `ip_address`, `created_at`) VALUES
(51, 'maintenance', 5, NULL, 'reported', NULL, NULL, '10.31.66.100', '2026-08-25 02:02:12'),
(52, 'project', 1, NULL, 'proposed', NULL, 1, '::1', '2026-08-25 02:07:46'),
(53, 'project', 1, 'in_progress', 'completed', NULL, 1, '::1', '2026-08-25 02:08:17'),
(54, 'project', 2, NULL, 'proposed', NULL, 1, '::1', '2026-08-25 02:09:12'),
(55, 'maintenance', 5, 'reported', 'assigned', NULL, 1, '::1', '2026-08-26 19:50:51'),
(56, 'news', 4, NULL, 'draft', NULL, 1, '::1', '2026-08-26 21:15:24'),
(57, 'news', 4, 'draft', 'approved', 'Approved at creation', 1, '::1', '2026-08-26 21:15:24'),
(58, 'news', 4, 'approved', 'published', 'Changed via article editor', 1, '::1', '2026-08-26 21:16:08'),
(59, 'news', 5, NULL, 'draft', NULL, 1, '::1', '2026-08-26 22:39:58'),
(60, 'news', 5, 'draft', 'approved', 'Published at creation', 1, '::1', '2026-08-26 22:39:58'),
(61, 'news', 5, 'approved', 'published', 'Published at creation', 1, '::1', '2026-08-26 22:39:58'),
(62, 'document', 1, NULL, 'draft', NULL, 1, '::1', '2026-08-27 21:24:27'),
(63, 'document', 1, 'draft', 'reviewed', NULL, 1, '::1', '2026-08-27 21:25:17'),
(64, 'document', 1, 'reviewed', 'approved', NULL, 1, '::1', '2026-08-27 21:25:20'),
(65, 'document', 1, 'approved', 'published', NULL, 1, '::1', '2026-08-27 21:25:24'),
(66, 'feedback', 5, NULL, 'submitted', NULL, 1, '::1', '2026-08-30 20:29:44'),
(67, 'project', 2, 'proposed', 'approved', NULL, 1, '::1', '2026-08-30 20:48:23'),
(68, 'project', 2, 'approved', 'funded', NULL, 1, '::1', '2026-08-30 20:51:25'),
(69, 'project', 2, 'funded', 'in_progress', NULL, 1, '::1', '2026-08-30 20:51:30'),
(70, 'project', 2, 'in_progress', 'completed', NULL, 1, '::1', '2026-08-30 20:51:33'),
(71, 'feedback', 5, 'submitted', 'assigned', NULL, 1, '::1', '2026-08-30 20:52:21'),
(72, 'feedback', 5, 'assigned', 'investigating', NULL, 1, '::1', '2026-08-30 20:52:38'),
(73, 'project', 3, NULL, 'proposed', NULL, 1, '::1', '2026-09-01 20:55:48'),
(74, 'project', 4, NULL, 'proposed', NULL, 1, '::1', '2026-09-01 20:57:43'),
(75, 'project', 5, NULL, 'proposed', NULL, 1, '::1', '2026-09-01 21:58:28'),
(76, 'project', 5, 'proposed', 'approved', NULL, 1, '::1', '2026-09-01 21:58:41'),
(77, 'project', 5, 'approved', 'funded', NULL, 1, '::1', '2026-09-01 22:03:06'),
(78, 'news', 6, NULL, 'draft', NULL, 1, '::1', '2026-09-01 22:21:08'),
(79, 'news', 6, 'draft', 'approved', 'Published at creation', 1, '::1', '2026-09-01 22:21:08'),
(80, 'news', 6, 'approved', 'published', 'Published at creation', 1, '::1', '2026-09-01 22:21:08'),
(81, 'maintenance', 3, 'reported', 'assigned', NULL, 7, '::1', '2026-09-02 22:15:19'),
(82, 'maintenance', 3, 'assigned', 'in_progress', NULL, 7, '::1', '2026-09-02 22:15:31'),
(83, 'maintenance', 6, NULL, 'reported', NULL, NULL, '10.31.66.100', '2026-09-04 20:35:32'),
(84, 'maintenance', 6, 'reported', 'assigned', NULL, 1, '10.31.66.100', '2026-09-04 22:07:27'),
(85, 'enquiry', 5, 'new', 'under_review', 'Working on it', 1, '10.31.66.100', '2026-09-04 22:10:44');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `academic_performance`
--
ALTER TABLE `academic_performance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `year` (`year`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `academic_results`
--
ALTER TABLE `academic_results`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_year_band` (`year`,`grade_band`);

--
-- Indexes for table `achievements`
--
ALTER TABLE `achievements`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `alumni`
--
ALTER TABLE `alumni`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_alumni_email` (`email`),
  ADD UNIQUE KEY `uq_alumni_user` (`user_id`),
  ADD KEY `idx_alumni_status` (`status`);

--
-- Indexes for table `alumni_events`
--
ALTER TABLE `alumni_events`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `alumni_stories`
--
ALTER TABLE `alumni_stories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_alumni_story` (`alumni_id`),
  ADD KEY `idx_story_status` (`status`);

--
-- Indexes for table `assets`
--
ALTER TABLE `assets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `asset_tag` (`asset_tag`),
  ADD KEY `facility_id` (`facility_id`),
  ADD KEY `responsible_user` (`responsible_user`),
  ADD KEY `idx_asset_category` (`category`),
  ADD KEY `idx_asset_condition` (`condition_state`),
  ADD KEY `idx_asset_status` (`status`);

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_asgn_year_term` (`year`,`term`),
  ADD KEY `idx_asgn_subject` (`subject`),
  ADD KEY `idx_asgn_status` (`status`),
  ADD KEY `fk_asgn_uploader` (`uploaded_by`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `best_students`
--
ALTER TABLE `best_students`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bs_year` (`year`);

--
-- Indexes for table `blogs`
--
ALTER TABLE `blogs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `author_id` (`author_id`),
  ADD KEY `idx_blogs_status` (`status`),
  ADD KEY `idx_blogs_published` (`published_at`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `development_projects`
--
ALTER TABLE `development_projects`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `owner_id` (`owner_id`),
  ADD KEY `idx_doc_status` (`status`),
  ADD KEY `idx_doc_review` (`review_date`),
  ADD KEY `idx_doc_expiry` (`expiry_date`);

--
-- Indexes for table `document_categories`
--
ALTER TABLE `document_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `enquiries`
--
ALTER TABLE `enquiries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `assigned_to` (`assigned_to`),
  ADD KEY `idx_enq_status` (`status`),
  ADD KEY `idx_enq_created` (`created_at`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_events_date` (`event_date`);

--
-- Indexes for table `facilities`
--
ALTER TABLE `facilities`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `facility_images`
--
ALTER TABLE `facility_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `facility_id` (`facility_id`);

--
-- Indexes for table `feedback_submissions`
--
ALTER TABLE `feedback_submissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tracking_code` (`tracking_code`),
  ADD KEY `assigned_to` (`assigned_to`),
  ADD KEY `idx_fb_status` (`status`),
  ADD KEY `idx_fb_created` (`created_at`);

--
-- Indexes for table `fees_structure`
--
ALTER TABLE `fees_structure`
  ADD PRIMARY KEY (`id`,`year`),
  ADD UNIQUE KEY `uq_fee_form_year_term` (`form_level`,`year`,`term`),
  ADD KEY `idx_fee_year_term` (`year`,`term`);

--
-- Indexes for table `financial_documents`
--
ALTER TABLE `financial_documents`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `gallery`
--
ALTER TABLE `gallery`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `uploaded_by` (`uploaded_by`);

--
-- Indexes for table `gallery_categories`
--
ALTER TABLE `gallery_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `leadership`
--
ALTER TABLE `leadership`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `maintenance_reports`
--
ALTER TABLE `maintenance_reports`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reference_code` (`reference_code`),
  ADD KEY `facility_id` (`facility_id`),
  ADD KEY `asset_id` (`asset_id`),
  ADD KEY `assigned_to` (`assigned_to`),
  ADD KEY `verified_by` (`verified_by`),
  ADD KEY `idx_maint_status` (`status`),
  ADD KEY `idx_maint_priority` (`priority`),
  ADD KEY `idx_maint_created` (`created_at`);

--
-- Indexes for table `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `author_id` (`author_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `idx_news_status` (`status`);

--
-- Indexes for table `newsletter_dispatches`
--
ALTER TABLE `newsletter_dispatches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_nd_date` (`dispatched_at`);

--
-- Indexes for table `newsletter_dispatch_recipients`
--
ALTER TABLE `newsletter_dispatch_recipients`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ndr_dispatch` (`dispatch_id`);

--
-- Indexes for table `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ns_email` (`email`),
  ADD KEY `idx_ns_active` (`is_active`);

--
-- Indexes for table `news_categories`
--
ALTER TABLE `news_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notif_read` (`is_read`),
  ADD KEY `idx_notif_created` (`created_at`),
  ADD KEY `idx_notif_role` (`target_role`);

--
-- Indexes for table `page_visits`
--
ALTER TABLE `page_visits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pv_page` (`page`),
  ADD KEY `idx_pv_date` (`visited_at`);

--
-- Indexes for table `results_publication`
--
ALTER TABLE `results_publication`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `year` (`year`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `routes`
--
ALTER TABLE `routes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `school_history`
--
ALTER TABLE `school_history`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `school_settings`
--
ALTER TABLE `school_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `seo_settings`
--
ALTER TABLE `seo_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `page_slug` (`page_slug`);

--
-- Indexes for table `social_links`
--
ALTER TABLE `social_links`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_role` (`role_id`);

--
-- Indexes for table `workflow_events`
--
ALTER TABLE `workflow_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `actor_id` (`actor_id`),
  ADD KEY `idx_wf_entity` (`entity_type`,`entity_id`),
  ADD KEY `idx_wf_created` (`created_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `academic_performance`
--
ALTER TABLE `academic_performance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `academic_results`
--
ALTER TABLE `academic_results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `achievements`
--
ALTER TABLE `achievements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `alumni`
--
ALTER TABLE `alumni`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `alumni_events`
--
ALTER TABLE `alumni_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `alumni_stories`
--
ALTER TABLE `alumni_stories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `assets`
--
ALTER TABLE `assets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=271;

--
-- AUTO_INCREMENT for table `best_students`
--
ALTER TABLE `best_students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `blogs`
--
ALTER TABLE `blogs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `development_projects`
--
ALTER TABLE `development_projects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `documents`
--
ALTER TABLE `documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `document_categories`
--
ALTER TABLE `document_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `enquiries`
--
ALTER TABLE `enquiries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `facilities`
--
ALTER TABLE `facilities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `facility_images`
--
ALTER TABLE `facility_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `feedback_submissions`
--
ALTER TABLE `feedback_submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `fees_structure`
--
ALTER TABLE `fees_structure`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `financial_documents`
--
ALTER TABLE `financial_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `gallery`
--
ALTER TABLE `gallery`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `gallery_categories`
--
ALTER TABLE `gallery_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `leadership`
--
ALTER TABLE `leadership`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `maintenance_reports`
--
ALTER TABLE `maintenance_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `news`
--
ALTER TABLE `news`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `newsletter_dispatches`
--
ALTER TABLE `newsletter_dispatches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `newsletter_dispatch_recipients`
--
ALTER TABLE `newsletter_dispatch_recipients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `news_categories`
--
ALTER TABLE `news_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `page_visits`
--
ALTER TABLE `page_visits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=376;

--
-- AUTO_INCREMENT for table `results_publication`
--
ALTER TABLE `results_publication`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `routes`
--
ALTER TABLE `routes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `school_history`
--
ALTER TABLE `school_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `school_settings`
--
ALTER TABLE `school_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `seo_settings`
--
ALTER TABLE `seo_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `social_links`
--
ALTER TABLE `social_links`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `workflow_events`
--
ALTER TABLE `workflow_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=86;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `academic_performance`
--
ALTER TABLE `academic_performance`
  ADD CONSTRAINT `academic_performance_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `alumni`
--
ALTER TABLE `alumni`
  ADD CONSTRAINT `alumni_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `alumni_stories`
--
ALTER TABLE `alumni_stories`
  ADD CONSTRAINT `alumni_stories_ibfk_1` FOREIGN KEY (`alumni_id`) REFERENCES `alumni` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `assets`
--
ALTER TABLE `assets`
  ADD CONSTRAINT `assets_ibfk_1` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `assets_ibfk_2` FOREIGN KEY (`responsible_user`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `fk_asgn_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `blogs`
--
ALTER TABLE `blogs`
  ADD CONSTRAINT `blogs_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `document_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `documents_ibfk_2` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `enquiries`
--
ALTER TABLE `enquiries`
  ADD CONSTRAINT `enquiries_ibfk_1` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `facility_images`
--
ALTER TABLE `facility_images`
  ADD CONSTRAINT `facility_images_ibfk_1` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `feedback_submissions`
--
ALTER TABLE `feedback_submissions`
  ADD CONSTRAINT `feedback_submissions_ibfk_1` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `gallery`
--
ALTER TABLE `gallery`
  ADD CONSTRAINT `gallery_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `gallery_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `gallery_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `maintenance_reports`
--
ALTER TABLE `maintenance_reports`
  ADD CONSTRAINT `maintenance_reports_ibfk_1` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `maintenance_reports_ibfk_2` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `maintenance_reports_ibfk_3` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `maintenance_reports_ibfk_4` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `news`
--
ALTER TABLE `news`
  ADD CONSTRAINT `news_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `news_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `news_categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `newsletter_dispatch_recipients`
--
ALTER TABLE `newsletter_dispatch_recipients`
  ADD CONSTRAINT `fk_ndr_dispatch` FOREIGN KEY (`dispatch_id`) REFERENCES `newsletter_dispatches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);

--
-- Constraints for table `workflow_events`
--
ALTER TABLE `workflow_events`
  ADD CONSTRAINT `workflow_events_ibfk_1` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
