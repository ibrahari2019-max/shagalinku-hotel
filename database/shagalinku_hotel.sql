-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 01, 2026 at 05:29 PM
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
-- Database: `shagalinku_hotel`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(60) NOT NULL,
  `email` varchar(160) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `email`, `password`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@shagalinkuhotel.com', '$2y$10$LzPqkS4ai2l/khsvMCDNzO3CotbWflPQbcPlAWYVZnrPy2qv7AA3C', '2026-12-01 15:34:36', '2026-12-01 15:51:43');

-- --------------------------------------------------------

--
-- Table structure for table `admin_activity_logs`
--

CREATE TABLE `admin_activity_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `admin_id` int(10) UNSIGNED NOT NULL,
  `action` varchar(80) NOT NULL,
  `booking_id` int(10) UNSIGNED DEFAULT NULL,
  `description` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_activity_logs`
--

INSERT INTO `admin_activity_logs` (`id`, `admin_id`, `action`, `booking_id`, `description`, `created_at`) VALUES
(6, 1, 'ADMIN_LOGIN', NULL, 'Administrator signed in.', '2026-12-01 15:52:08'),
(7, 1, 'BOOKING_APPROVED', 1, 'Verified payment and confirmed booking SHG-2026-727786EA.', '2026-12-01 15:52:46'),
(8, 1, 'ROOM_CREATED', NULL, 'Added room qqq (#qqq).', '2026-12-01 15:53:21'),
(9, 1, 'ROOM_DEACTIVATED', NULL, 'Room qqq (#qqq) set to Inactive.', '2026-12-01 15:53:57'),
(10, 1, 'ROOM_REACTIVATED', NULL, 'Room qqq (#qqq) set to Active.', '2026-12-01 15:54:04');

-- --------------------------------------------------------

--
-- Table structure for table `bank_settings`
--

CREATE TABLE `bank_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `bank_name` varchar(140) NOT NULL,
  `account_name` varchar(160) NOT NULL,
  `account_number` varchar(40) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bank_settings`
--

INSERT INTO `bank_settings` (`id`, `bank_name`, `account_name`, `account_number`, `updated_at`) VALUES
(1, 'Shagalinku Heritage Bank', 'Shagalinku Hotel & Suites Ltd', '0123456789', '2026-12-01 15:34:36');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_uid` varchar(32) NOT NULL,
  `customer_name` varchar(150) NOT NULL,
  `email` varchar(160) NOT NULL,
  `phone` varchar(40) NOT NULL,
  `state` varchar(80) NOT NULL,
  `address` varchar(255) NOT NULL,
  `room_id` int(10) UNSIGNED NOT NULL,
  `check_in` date NOT NULL,
  `check_out` date NOT NULL,
  `duration` int(10) UNSIGNED NOT NULL,
  `duration_type` enum('days','weeks','month') NOT NULL DEFAULT 'days',
  `billable_days` int(10) UNSIGNED NOT NULL,
  `price_per_day` decimal(12,2) NOT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `transaction_reference` varchar(120) NOT NULL DEFAULT '',
  `receipt_file` varchar(255) NOT NULL,
  `booking_status` enum('Pending','Confirmed','Rejected','Cancelled') NOT NULL DEFAULT 'Pending',
  `payment_status` enum('Pending Verification','Verified','Rejected') NOT NULL DEFAULT 'Pending Verification',
  `rejection_reason` text DEFAULT NULL,
  `verified_by` int(10) UNSIGNED DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `booking_uid`, `customer_name`, `email`, `phone`, `state`, `address`, `room_id`, `check_in`, `check_out`, `duration`, `duration_type`, `billable_days`, `price_per_day`, `total_amount`, `transaction_reference`, `receipt_file`, `booking_status`, `payment_status`, `rejection_reason`, `verified_by`, `verified_at`, `created_at`, `updated_at`) VALUES
(1, 'SHG-2026-727786EA', 'harira ibrahim', 'ibrahari2019@gmail.com', '+2348029876543', 'Kaduna', 'No 215 Quater 2 DAC/ABU Zaria', 1, '2026-12-01', '2026-12-02', 1, 'days', 1, 30000.00, 30000.00, '', '446d6cec037791dff2b2b4c09be36165.png', 'Confirmed', 'Verified', NULL, 1, '2026-12-01 16:52:46', '2026-12-01 15:35:35', '2026-12-01 15:52:46');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(140) NOT NULL,
  `email` varchar(160) NOT NULL,
  `phone` varchar(40) NOT NULL DEFAULT '',
  `subject` varchar(180) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(10) UNSIGNED NOT NULL,
  `room_name` varchar(140) NOT NULL,
  `room_number` varchar(30) NOT NULL,
  `room_type` varchar(80) NOT NULL,
  `description` text NOT NULL,
  `facilities` text NOT NULL,
  `image` varchar(255) NOT NULL DEFAULT '',
  `price_per_night` decimal(12,2) NOT NULL DEFAULT 30000.00,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `room_name`, `room_number`, `room_type`, `description`, `facilities`, `image`, `price_per_night`, `is_featured`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Executive Forest Suite', '101', 'Executive Suite', 'Designed with calm walnut joinery, crisp Egyptian cotton linens, and sunlit sheer drapery. Ideal for executives and extended retreats seeking quiet privacy.', 'King Bed, High-Speed Wi-Fi, Dedicated Workspace, Smart TV, Rain Shower, Complimentary Breakfast, 24/7 Room Service, Air Conditioning', 'assets/images/room-executive-suite.jpg', 30000.00, 1, 'Active', '2026-12-01 15:34:35', '2026-12-01 15:34:35'),
(2, 'Deluxe Ivory King', '102', 'Deluxe Room', 'A serene corner sanctuary featuring an upholstered cream headboard, bespoke brass lighting, and a fireside reading armchair overlooking our landscaped gardens.', 'King Bed, Garden View, Reading Lounge, High-Speed Wi-Fi, Minibar, Safe Box, Air Conditioning, Daily Housekeeping', 'assets/images/room-deluxe-king.jpg', 30000.00, 1, 'Active', '2026-12-01 15:34:35', '2026-12-01 15:34:35'),
(3, 'Royal Diplomat Suite', '201', 'Diplomat Suite', 'Our flagship residence combining a private entertaining lounge, custom walnut cabinetry, warm architectural cove lighting, and generous bedroom proportions.', 'Super King Bed, Private Lounge, Espresso Bar, Dining Nook, Smart TV, Bathtub & Rain Shower, Airport Pickup Option, Concierge Access', 'assets/images/room-royal-diplomat.jpg', 30000.00, 1, 'Active', '2026-12-01 15:34:35', '2026-12-01 15:34:35'),
(4, 'Standard Comfort Queen', '103', 'Standard Room', 'Thoughtfully appointed for restful solo or couple stays with warm timber furnishings, a dedicated writing desk, and serene acoustic insulation.', 'Queen Bed, Writing Desk, High-Speed Wi-Fi, Smart TV, En-Suite Walk-In Shower, Air Conditioning, Tea & Coffee Tray', 'assets/images/room-standard-comfort.jpg', 30000.00, 0, 'Active', '2026-12-01 15:34:35', '2026-12-01 15:34:35'),
(5, 'Garden Courtyard Deluxe', '104', 'Deluxe Room', 'Direct courtyard terrace ambiance with natural limestone textures, soft ambient evening lighting, and tailored hospitality comforts.', 'King Bed, Courtyard Access, High-Speed Wi-Fi, Smart TV, Minibar, Air Conditioning, In-Room Safe', 'assets/images/room-deluxe-king.jpg', 30000.00, 0, 'Active', '2026-12-01 15:34:35', '2026-12-01 15:34:35'),
(6, 'Heritage Executive Residence', '202', 'Executive Suite', 'Elevated upper-floor suite offering uninterrupted quiet, bespoke linen drapery, and generous seating for extended stays.', 'King Bed, Lounge Seating, Workspace, High-Speed Wi-Fi, Rain Shower, Complimentary Breakfast, Laundry Service', 'assets/images/room-executive-suite.jpg', 30000.00, 0, 'Active', '2026-12-01 15:34:35', '2026-12-01 15:34:35'),
(7, 'qqq', 'qqq', 'Deluxe Roomqq', 'qqqq', 'King Bed, High-Speed Wi-Fi, Smart TV, Air Conditioning, Daily Housekeeping', 'uploads/rooms/ba718ee04784cb6b93fd9eb9b9c8f37a.png', 30000.00, 1, 'Active', '2026-12-01 15:53:21', '2026-12-01 15:54:04');

-- --------------------------------------------------------

--
-- Table structure for table `room_images`
--

CREATE TABLE `room_images` (
  `id` int(10) UNSIGNED NOT NULL,
  `room_id` int(10) UNSIGNED NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `caption` varchar(160) NOT NULL DEFAULT '',
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `room_images`
--

INSERT INTO `room_images` (`id`, `room_id`, `image_path`, `caption`, `sort_order`, `created_at`) VALUES
(1, 1, 'assets/images/room-executive-suite.jpg', 'Executive Suite Bedroom', 1, '2026-12-01 15:34:35'),
(2, 1, 'assets/images/about-lobby.jpg', 'Hotel Lounge Access', 2, '2026-12-01 15:34:35'),
(3, 2, 'assets/images/room-deluxe-king.jpg', 'Deluxe King Interior', 1, '2026-12-01 15:34:35'),
(4, 2, 'assets/images/hero-exterior.jpg', 'Courtyard Surroundings', 2, '2026-12-01 15:34:35'),
(5, 3, 'assets/images/room-royal-diplomat.jpg', 'Royal Diplomat Living & Bedroom', 1, '2026-12-01 15:34:35'),
(6, 3, 'assets/images/about-lobby.jpg', 'Private Concierge Lobby', 2, '2026-12-01 15:34:35'),
(7, 4, 'assets/images/room-standard-comfort.jpg', 'Standard Comfort Room', 1, '2026-12-01 15:34:35'),
(8, 5, 'assets/images/room-deluxe-king.jpg', 'Courtyard Deluxe Room', 1, '2026-12-01 15:34:35'),
(9, 6, 'assets/images/room-executive-suite.jpg', 'Heritage Residence', 1, '2026-12-01 15:34:35'),
(10, 7, 'uploads/rooms/ba718ee04784cb6b93fd9eb9b9c8f37a.png', 'qqq', 1, '2026-12-01 15:53:21');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_admins_username` (`username`),
  ADD UNIQUE KEY `uq_admins_email` (`email`);

--
-- Indexes for table `admin_activity_logs`
--
ALTER TABLE `admin_activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_activity_admin` (`admin_id`),
  ADD KEY `idx_activity_booking` (`booking_id`),
  ADD KEY `idx_activity_created` (`created_at`);

--
-- Indexes for table `bank_settings`
--
ALTER TABLE `bank_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_bookings_uid` (`booking_uid`),
  ADD KEY `idx_bookings_email` (`email`),
  ADD KEY `idx_bookings_room_dates` (`room_id`,`booking_status`,`check_in`,`check_out`),
  ADD KEY `idx_bookings_status` (`booking_status`,`payment_status`),
  ADD KEY `idx_bookings_created_at` (`created_at`),
  ADD KEY `fk_bookings_verified_by` (`verified_by`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_contact_created` (`created_at`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_rooms_room_number` (`room_number`),
  ADD KEY `idx_rooms_status` (`status`),
  ADD KEY `idx_rooms_featured` (`is_featured`,`status`);

--
-- Indexes for table `room_images`
--
ALTER TABLE `room_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_room_images_room_id` (`room_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `admin_activity_logs`
--
ALTER TABLE `admin_activity_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `bank_settings`
--
ALTER TABLE `bank_settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `room_images`
--
ALTER TABLE `room_images`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_activity_logs`
--
ALTER TABLE `admin_activity_logs`
  ADD CONSTRAINT `fk_activity_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_activity_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_bookings_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bookings_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `room_images`
--
ALTER TABLE `room_images`
  ADD CONSTRAINT `fk_room_images_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
