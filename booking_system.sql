-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Apr 12, 2026 at 03:29 AM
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
-- Database: `booking_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `booking_number` varchar(20) NOT NULL,
  `service_type` varchar(100) NOT NULL,
  `booking_date` date NOT NULL,
  `booking_time` time NOT NULL,
  `duration` int(11) DEFAULT 60,
  `guests` int(11) DEFAULT 1,
  `status` enum('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cancellation_requests`
--

CREATE TABLE `cancellation_requests` (
  `id` int(11) NOT NULL,
  `reservation_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `original_amount` decimal(10,2) NOT NULL,
  `cancellation_fee` decimal(10,2) DEFAULT 0.00,
  `refund_amount` decimal(10,2) NOT NULL,
  `reason` text NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `subject` varchar(100) NOT NULL,
  `preferred_date` date DEFAULT NULL,
  `guests` varchar(50) DEFAULT NULL,
  `message` text NOT NULL,
  `subscribe` tinyint(1) DEFAULT 0,
  `status` enum('unread','read','replied','archived') DEFAULT 'unread',
  `admin_notes` text DEFAULT NULL,
  `replied_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `user_id`, `first_name`, `last_name`, `email`, `phone`, `subject`, `preferred_date`, `guests`, `message`, `subscribe`, `status`, `admin_notes`, `replied_at`, `created_at`) VALUES
(1, 11, 'Hazel Anne', 'Milano', 'hazelannemilano16@gmail.com', '09685121334', 'Concern / Issue', NULL, '1-2', 'BTS', 1, 'unread', NULL, NULL, '2026-03-23 02:12:34');

-- --------------------------------------------------------

--
-- Table structure for table `extension_requests`
--

CREATE TABLE `extension_requests` (
  `id` int(11) NOT NULL,
  `reservation_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `original_check_out` date NOT NULL,
  `requested_check_out` date NOT NULL,
  `additional_nights` int(11) NOT NULL,
  `additional_cost` decimal(10,2) NOT NULL,
  `new_total` decimal(10,2) NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `extension_requests`
--

INSERT INTO `extension_requests` (`id`, `reservation_id`, `user_id`, `original_check_out`, `requested_check_out`, `additional_nights`, `additional_cost`, `new_total`, `reason`, `status`, `admin_notes`, `requested_at`, `processed_at`) VALUES
(4, 24, 11, '0000-00-00', '2026-04-02', 2, 16000.00, 24000.00, '', 'approved', '', '2026-03-31 01:10:27', '2026-03-31 01:41:42'),
(5, 22, 11, '0000-00-00', '2026-04-03', 3, 10500.00, 14000.00, '', 'pending', NULL, '2026-03-31 01:43:05', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `success` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `type` enum('booking_confirmation','booking_reminder','booking_update','booking_cancellation','admin_message') NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `sent_via` enum('email','sms','both') DEFAULT 'email',
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `booking_id`, `type`, `subject`, `message`, `is_read`, `sent_via`, `sent_at`, `created_at`) VALUES
(32, 10, NULL, 'admin_message', 'Message from Tuburan 360', 'Dear Jorji Milano,\r\n\r\nThank you for being a valued customer of Tuburan 360.\r\n\r\nBest regards,\r\nTuburan 360 Management', 0, 'email', '2026-03-26 02:11:44', '2026-03-26 02:11:44'),
(34, 13, 20, '', 'Booking Status Updated', 'Your booking status has been updated to: Confirmed', 0, 'email', '2026-03-30 03:24:19', '2026-03-30 03:24:19'),
(35, 13, 20, '', 'Booking Status Updated', 'Your booking status has been updated to: Confirmed', 0, 'email', '2026-03-30 03:24:24', '2026-03-30 03:24:24'),
(36, 13, 20, '', 'Booking Status Updated', 'Your booking status has been updated to: Confirmed', 0, 'email', '2026-03-30 03:24:29', '2026-03-30 03:24:29'),
(37, 11, 22, '', 'Booking Confirmed', 'Your booking for ROBUSTA  has been confirmed! Booking #TUB69CA420EE767B20260330', 0, 'email', '2026-03-30 09:27:42', '2026-03-30 09:27:42'),
(41, 11, 24, '', 'Booking Confirmed', 'Your booking for CAMPING VAN has been confirmed! Booking #TUB69CA45B75AA1820260330', 0, 'email', '2026-03-30 09:43:19', '2026-03-30 09:43:19'),
(42, 11, 24, 'booking_confirmation', 'Booking Update - Tuburan 360 (Booking #TUB69CA45B75AA182026)', 'Dear Valued Guest,\r\n\r\nThis is a notification regarding your booking #TUB69CA45B75AA182026.\r\n\r\nIf you have any questions, please don\'t hesitate to contact us.\r\n\r\nBest regards,\r\nTuburan 360 Management', 0, 'email', '2026-03-31 00:28:21', '2026-03-31 00:28:21'),
(43, 11, 24, '', 'Extension Request Approved', 'Your request to extend your stay has been approved. New check-out date: Apr 02, 2026. Additional cost: ₱16,000.00', 0, 'email', '2026-03-31 01:41:36', '2026-03-31 01:41:36'),
(44, 11, NULL, 'admin_message', 'Message from Tuburan 360', 'Dear Hazel Anne Milano,\r\n\r\nThank you for being a valued customer of Tuburan 360.\r\n\r\nBest regards,\r\nTuburan 360 Management', 0, 'email', '2026-03-31 01:56:54', '2026-03-31 01:56:54'),
(45, 14, 25, '', 'Booking Confirmed', 'Your booking for ROBUSTA  has been confirmed! Booking #TUB69CE1BB2509E320260402', 0, 'email', '2026-04-02 07:33:06', '2026-04-02 07:33:06');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `email`, `token`, `expires_at`, `created_at`) VALUES
(1, 10, 'jorjimilano@gmail.com', '8ca3d1907d767d52bdb8923713c7af8714715a2dcbf02fc3f203e26329e38dc3', '2026-03-21 11:13:20', '2026-03-21 09:13:20');

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `reservation_number` varchar(20) NOT NULL,
  `check_in_date` date NOT NULL,
  `check_out_date` date NOT NULL,
  `guests` int(11) NOT NULL DEFAULT 1,
  `total_nights` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('confirmed','complete','cancelled','cancellation_requested') DEFAULT 'confirmed',
  `payment_status` enum('unpaid','paid','refunded') DEFAULT 'unpaid',
  `special_requests` text DEFAULT NULL,
  `guest_names` text DEFAULT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `payment_method` enum('cash','gcash','bank_transfer','credit_card') DEFAULT 'cash',
  `gcash_number` varchar(50) DEFAULT NULL,
  `gcash_name` varchar(100) DEFAULT NULL,
  `gcash_reference` varchar(100) DEFAULT NULL,
  `check_in_time` datetime DEFAULT NULL,
  `check_out_time` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `admin_notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reservations`
--

INSERT INTO `reservations` (`id`, `user_id`, `room_id`, `reservation_number`, `check_in_date`, `check_out_date`, `guests`, `total_nights`, `total_amount`, `status`, `payment_status`, `special_requests`, `guest_names`, `contact_phone`, `payment_method`, `gcash_number`, `gcash_name`, `gcash_reference`, `check_in_time`, `check_out_time`, `created_at`, `updated_at`, `admin_notes`) VALUES
(20, 13, 31, 'TUB202603303619', '2026-04-01', '2026-04-03', 6, 2, 10000.00, 'confirmed', 'unpaid', 'dogs and cats', 'Justin Andre Marquez', '09082838633', 'cash', NULL, NULL, NULL, NULL, NULL, '2026-03-30 03:21:19', '2026-03-30 03:24:29', 'okay naka\r\n'),
(22, 11, 24, 'TUB69CA420EE767B2026', '2026-03-30', '2026-03-31', 2, 1, 3500.00, 'confirmed', 'unpaid', '', NULL, '09695101442', 'cash', '', '', '', NULL, NULL, '2026-03-30 09:27:42', '2026-03-30 09:27:42', NULL),
(24, 11, 32, 'TUB69CA45B75AA182026', '2026-03-30', '2026-04-02', 2, 3, 24000.00, 'confirmed', 'unpaid', '', NULL, '09695101442', 'cash', '', '', '', NULL, NULL, '2026-03-30 09:43:19', '2026-03-31 01:41:36', NULL),
(25, 14, 26, 'TUB69CE1BB2509E32026', '2026-04-02', '2026-04-03', 2, 1, 4000.00, 'confirmed', 'unpaid', '', NULL, '0987253675676', 'cash', '', '', '', NULL, NULL, '2026-04-02 07:33:06', '2026-04-02 07:33:06', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(11) NOT NULL,
  `room_number` varchar(10) NOT NULL,
  `room_name` varchar(100) NOT NULL,
  `room_type` enum('standard','deluxe','suite','family','barkada','attic','camper van','superior') NOT NULL,
  `description` text DEFAULT NULL,
  `capacity` int(11) NOT NULL DEFAULT 2,
  `price_per_night` decimal(10,2) NOT NULL,
  `amenities` text DEFAULT NULL,
  `special_rates` text DEFAULT NULL,
  `size_sqm` int(11) DEFAULT NULL,
  `features` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`features`)),
  `amenities_list` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`amenities_list`)),
  `bed_type` varchar(50) DEFAULT NULL,
  `view_type` varchar(50) DEFAULT NULL,
  `floor_number` int(11) DEFAULT NULL,
  `is_available` tinyint(1) DEFAULT 1,
  `image_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `room_number`, `room_name`, `room_type`, `description`, `capacity`, `price_per_night`, `amenities`, `special_rates`, `size_sqm`, `features`, `amenities_list`, `bed_type`, `view_type`, `floor_number`, `is_available`, `image_url`, `created_at`) VALUES
(14, '7', 'ARABICA ', 'family', 'Add P500 for holidays/weekends', 4, 5000.00, '', '{\"weekend\":{\"enabled\":true,\"label\":\"Weekend Rate Available\",\"description\":\"Special weekend rates apply\"}}', 24, NULL, '[\"1 Double & 2 single beds\",\"balcony\",\"mountain view\",\"sitting\\/dining\",\"mini bar\",\"private toilet & shower\",\"towels\",\"Wi-Fi\",\"Smart TV\",\"A\\/C\"]', 'King', 'Ocean', 3, 1, NULL, '2026-03-11 08:33:36'),
(15, '1', 'LIBERICA', 'standard', 'Add P500 for holidays/weekends', 2, 3000.00, '', '{\"weekend\":{\"enabled\":true,\"label\":\"Weekend Rate Available\",\"description\":\"Special weekend rates apply\"}}', 14, NULL, '[\"1 Double bed\",\"view deck\",\"mountain view\",\"private toilet & shower\",\"towels\",\"A\\/C\"]', NULL, NULL, NULL, 1, NULL, '2026-03-17 01:18:56'),
(17, '6', 'ARABICA ', 'barkada', 'Add P500 for holidays/weekends', 10, 8000.00, '5 Bunk beds, mountain view, sitting/dining, mini bar, private toilet & shower, towels, wifi, TV, A/C', '{\"weekend\":{\"enabled\":true,\"label\":\"Weekend Rate Available\",\"description\":\"Special weekend rates apply\"}}', 29, NULL, '[\"5 Bunk beds\",\"mountain view\",\"sitting\\/dining\",\"mini bar\",\"private toilet & shower\",\"towels\",\"Wi-Fi\",\"Smart TV\",\"A\\/C\"]', NULL, NULL, NULL, 1, NULL, '2026-03-18 06:31:55'),
(18, '3', 'ARABICA', 'attic', 'Add P500 for holidays/weekends', 4, 4500.00, '', '{\"weekend\":{\"enabled\":true,\"label\":\"Weekend Rate Available\",\"description\":\"Special weekend rates apply\"}}', 14, NULL, '[\"2 double beds\",\"with attic\",\"coffee\\/tea station\",\"mini bar\",\"ensuite shower\",\"private toilet\",\"towels\",\"Wi-Fi\",\"Smart TV\",\"A\\/C\"]', NULL, NULL, NULL, 1, NULL, '2026-03-21 03:39:30'),
(19, '4', 'ARABICA', 'suite', 'Add P500 for holidays/weekends', 2, 6000.00, '', '{\"weekend\":{\"enabled\":true,\"label\":\"Weekend Rate Available\",\"description\":\"Special weekend rates apply\"}}', 24, NULL, '[\"1 Queen bed\",\"mountain view\",\"sitting\\/dining\",\"mini bar\",\"private toilet & bathtub\",\"towels\",\"Wi-Fi\",\"Smart TV\",\"A\\/C\"]', NULL, NULL, NULL, 1, NULL, '2026-03-21 03:43:50'),
(22, '2', 'LIBERICA', 'standard', 'Add P500 for holidays/weekends', 2, 3000.00, '', '{\"weekend\":{\"enabled\":true,\"label\":\"Weekend Rate Available\",\"description\":\"Special weekend rates apply\"}}', 14, NULL, '[\"1 Double bed\",\"view deck\",\"mountain view\",\"private toilet & shower\",\"towels\",\"A\\/C\"]', NULL, NULL, NULL, 1, NULL, '2026-03-21 03:48:25'),
(23, '5', 'ARABICA ', 'attic', 'Add P500 for holidays/weekends', 4, 4500.00, '', '{\"weekend\":{\"enabled\":true,\"label\":\"Weekend Rate Available\",\"description\":\"Special weekend rates apply\"}}', 14, NULL, '[\"2 double beds\",\"with attic\",\"coffee\\/tea station\",\"mini bar\",\"ensuite shower\",\"private toilet\",\" towels\",\"Wi-Fi\",\"Smart TV\",\"A\\/C\"]', NULL, NULL, NULL, 1, NULL, '2026-03-21 03:56:12'),
(24, '8', 'ROBUSTA ', 'superior', 'Add P500 for holidays/weekends', 3, 4000.00, '', '{\"weekend\":{\"enabled\":true,\"label\":\"Weekend Rate Available\",\"description\":\"Special weekend rates apply\"}}', 19, NULL, '[\"1 Double & 1 Single beds\",\"mountain view\",\"desk\\/dining\",\"mini bar\",\"private toilet & shower\",\"towels\",\"Wi-Fi\",\"Smart TV\",\"A\\/C\"]', NULL, NULL, NULL, 1, NULL, '2026-03-22 04:53:12'),
(25, '9', 'ROBUSTA ', 'barkada', 'Add P500 for holidays/weekends', 10, 10000.00, '', '{\"weekend\":{\"enabled\":true,\"label\":\"Weekend Rate Available\",\"description\":\"Special weekend rates apply\"}}', 29, NULL, '[\"5 Bunk beds\",\"mountain view\",\"desk\",\"dining\",\"mini bar\",\"coffee\\/tea station\",\"private toilet & shower\",\"towels\",\"Wi-Fi\",\"Smart TV\",\"A\\/C\"]', NULL, NULL, NULL, 1, NULL, '2026-03-22 04:57:23'),
(26, '10', 'ROBUSTA ', 'deluxe', 'Add P500 for holidays/weekends', 2, 4000.00, '1 Queen bed, mountain view, desk, dining, mini bar, coffee/tea station, private toilet & shower, towels, wifi, TV, A/C ', '{\"weekend\":{\"enabled\":true,\"label\":\"Weekend Rate Available\",\"description\":\"Special weekend rates apply\"}}', 19, NULL, '[\"1 Queen bed\",\"mountain view\",\"desk\",\"dining\",\"mini bar\",\"coffee\\/tea station\",\"private toilet & shower\",\"towels\",\"Wi-Fi\",\"Smart TV\",\"A\\/C\"]', NULL, NULL, NULL, 0, NULL, '2026-03-22 05:00:25'),
(27, '11', 'ROBUSTA ', 'family', 'Add P500 for holidays/weekends', 4, 5000.00, '', '{\"weekend\":{\"enabled\":true,\"label\":\"Weekend Rate Available\",\"description\":\"Special weekend rates apply\"}}', 22, NULL, '[\"2 Double beds\",\"mountain view\",\"desk\",\"dining\",\"mini bar\",\"coffee\\/tea station\",\"private toilet & shower\",\"towels\",\"Wi-Fi\",\"Smart TV\",\"A\\/C\"]', NULL, NULL, NULL, 1, NULL, '2026-03-22 05:06:26'),
(28, '12', 'ROBUSTA ', 'suite', 'Add P500 for holidays/weekends', 4, 5500.00, '', '{\"weekend\":{\"enabled\":true,\"label\":\"Weekend Rate Available\",\"description\":\"Special weekend rates apply\"}}', 22, NULL, '[\"2 Double beds,\",\"balcony\",\"mountain view\",\"desk\\/dining\",\"mini bar\",\"coffee\\/tea station\",\"private toilet & shower\",\"towels\",\"Wi-Fi\",\"Smart TV\",\"A\\/C\"]', NULL, NULL, NULL, 1, NULL, '2026-03-22 05:10:49'),
(29, '13', 'ROBUSTA ', 'barkada', 'Add P500 for holidays/weekends', 10, 12000.00, '2 Double & 3 Bunk beds, mountain view, desk/dining, mini bar, coffee/tea station, private toilet & shower, towels, wifi, TV, A/C', '{\"weekend\":{\"enabled\":true,\"label\":\"Weekend Rate Available\",\"description\":\"Special weekend rates apply\"}}', 29, NULL, '[\"2 Double & 3 Bunk beds\",\"mountain view\",\"desk\\/dining\",\"mini bar\",\"coffee\\/tea station\",\"private toilet & shower\",\"towels\",\"Wi-Fi\",\"Smart TV\",\"A\\/C\"]', NULL, NULL, NULL, 1, NULL, '2026-03-22 05:13:52'),
(30, '14', 'ROBUSTA ', 'family', 'Add P500 for holidays/weekends', 5, 5500.00, '', '{\"weekend\":{\"enabled\":true,\"label\":\"Weekend Rate Available\",\"description\":\"Special weekend rates apply\"}}', 24, NULL, '[\"2 Double & 1 Single beds\",\"mountain view\",\"desk\\/dining\",\"mini bar\",\"coffee\\/tea station\",\"private toilet & shower\",\"towels\",\"Wi-Fi\",\"Smart TV\",\"A\\/C\"]', NULL, NULL, NULL, 1, NULL, '2026-03-22 05:19:40'),
(31, '15', 'ROBUSTA ', 'family', 'Add P500 for holidays/weekends', 6, 5000.00, '3 Double beds, mountain view, desk/dining, mini bar, coffee/tea station, private toilet & shower, towels, wifi, TV, A/C', '{\"weekend\":{\"enabled\":true,\"label\":\"Weekend Rate Available\",\"description\":\"Special weekend rates apply\"}}', 24, NULL, '[\"3 Double beds\",\"mountain view\",\"desk\\/dining\",\"mini bar\",\"coffee\\/tea station\",\"private toilet & shower\",\"towels\",\"Wi-Fi\",\"Smart TV\",\"A\\/C\"]', NULL, NULL, NULL, 1, NULL, '2026-03-22 05:25:25'),
(32, '16', 'CAMPING VAN', 'standard', 'Add P500 for holidays/weekends', 4, 8000.00, 'Kitchenette; breakfast for four (served at the restaurant); microwave; refrigerator; toilet and shower; grilling station; linens, pillows, and towels; air conditioning; wall fans; dining area; extendable awning (shade); cupboards; coffee, tea, and drinking water; and a designated tent area.', NULL, 14, NULL, '[\"Kitchenette\",\"microwave\",\"refrigerator\",\"toilet\",\"shower\",\"grilling station\",\"linens\",\"pillows\",\"towels\",\"air conditioning\",\"wall fan\",\"dining area\",\"extendable awning (shade)\",\"cupboards\",\"tea\",\"drinking water\",\"coffee\",\"designated tent\"]', NULL, NULL, NULL, 0, NULL, '2026-03-22 05:31:19');

-- --------------------------------------------------------

--
-- Table structure for table `room_images`
--

CREATE TABLE `room_images` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `image_url` varchar(255) NOT NULL,
  `is_primary` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `room_images`
--

INSERT INTO `room_images` (`id`, `room_id`, `image_url`, `is_primary`) VALUES
(21, 15, 'uploads/rooms/1774152876_silver-1.jpg', 0),
(22, 15, 'uploads/rooms/1774152977_silver-2.jpg', 1),
(23, 15, 'uploads/rooms/1774152977_silver-3.jpg', 0),
(24, 15, 'uploads/rooms/1774152977_silver-4.jpg', 0),
(25, 15, 'uploads/rooms/1774152977_silver-5.jpg', 0),
(26, 22, 'uploads/rooms/1774153110_silver-1.jpg', 1),
(27, 22, 'uploads/rooms/1774153110_silver-2.jpg', 0),
(28, 22, 'uploads/rooms/1774153110_silver-3.jpg', 0),
(29, 22, 'uploads/rooms/1774153110_silver-4.jpg', 0),
(30, 22, 'uploads/rooms/1774153110_silver-5.jpg', 0),
(31, 18, 'uploads/rooms/1774153418_room-9.jpg', 0),
(32, 19, 'uploads/rooms/1774153562_488237177_649852931356800_1714398985645574085_n.jpg', 0),
(33, 19, 'uploads/rooms/1774153562_488452288_649852944690132_1716372107760066886_n.jpg', 1),
(34, 19, 'uploads/rooms/1774153562_488547956_649852818023478_8053841233232521440_n.jpg', 0),
(35, 19, 'uploads/rooms/1774153562_488912623_649852788023481_5997669777178520683_n.jpg', 0),
(36, 19, 'uploads/rooms/1774153562_488934999_649852814690145_86051575983005684_n.jpg', 0),
(37, 19, 'uploads/rooms/1774153562_489016874_649852821356811_7690277579706972635_n.jpg', 0),
(38, 19, 'uploads/rooms/1774153562_489023182_649852798023480_2581141891477216741_n.jpg', 0),
(39, 19, 'uploads/rooms/1774153562_489027246_649852794690147_2077263650245977994_n.jpg', 0),
(40, 23, 'uploads/rooms/1774153896_room-9.jpg', 1),
(41, 17, 'uploads/rooms/1774154701_arabica4.png', 1),
(42, 17, 'uploads/rooms/1774154701_arabica4-2.png', 0),
(43, 17, 'uploads/rooms/1774154701_arabica4-3.png', 0),
(44, 14, 'uploads/rooms/1774154903_room-11.jpg', 1),
(45, 24, 'uploads/rooms/1774155192_594040619_856482774027147_6011047778880922603_n.jpg', 1),
(46, 24, 'uploads/rooms/1774155192_596491083_856482844027140_4448572437957602702_n.jpg', 0),
(47, 24, 'uploads/rooms/1774155192_597247234_856482854027139_4917148687177151379_n.jpg', 0),
(48, 24, 'uploads/rooms/1774155192_597554582_856482780693813_4564584856105399641_n.jpg', 0),
(49, 25, 'uploads/rooms/1774155443_room-10.jpg', 1),
(50, 26, 'uploads/rooms/1774155625_489024038_649845578024202_3245339513103323784_n.jpg', 1),
(51, 26, 'uploads/rooms/1774155625_596491083_856482844027140_4448572437957602702_n.jpg', 0),
(52, 27, 'uploads/rooms/1774155986_robusta10.png', 1),
(53, 28, 'uploads/rooms/1774156249_robusta11.png', 1),
(54, 29, 'uploads/rooms/1774156432_488034153_649856511356442_3340701755282143964_n.jpg', 0),
(55, 29, 'uploads/rooms/1774156432_488620040_649856434689783_1103801793951733705_n.jpg', 0),
(56, 29, 'uploads/rooms/1774156432_489032609_649856424689784_81161053979058107_n.jpg', 0),
(57, 29, 'uploads/rooms/1774156432_489408150_649856438023116_6407444947191912992_n.jpg', 0),
(58, 29, 'uploads/rooms/1774156432_489618848_649856471356446_3354332410066396647_n.jpg', 1),
(59, 30, 'uploads/rooms/1774156780_robusta14.png', 1),
(60, 31, 'uploads/rooms/1774157125_robusta15.png', 1),
(61, 32, 'uploads/rooms/1774157479_595440412_871851695823588_7563460947460402948_n.jpg', 1),
(62, 32, 'uploads/rooms/1774157479_602457383_871851605823597_3956232878133851783_n.jpg', 0),
(63, 32, 'uploads/rooms/1774157479_602897279_871851599156931_7325423929036184392_n.jpg', 0),
(64, 32, 'uploads/rooms/1774157479_604662703_871851645823593_8462474757736621738_n.jpg', 0),
(65, 32, 'uploads/rooms/1774157479_604704342_871851675823590_7974774089490132503_n.jpg', 0),
(66, 32, 'uploads/rooms/1774157479_604806747_871851669156924_2371689770977467456_n.jpg', 0),
(67, 32, 'uploads/rooms/1774157479_605157067_871851585823599_832566713075330940_n.jpg', 0),
(68, 32, 'uploads/rooms/1774157479_605660678_871851625823595_3042417452736190572_n.jpg', 0),
(69, 32, 'uploads/rooms/1774157479_605780336_871851579156933_3662366352863769182_n.jpg', 0),
(71, 18, 'uploads/rooms/1774158874_69bf841a733b9.png', 0),
(72, 18, 'uploads/rooms/1774158939_attic2.png', 1),
(73, 23, 'uploads/rooms/1774158990_attic2.png', 0),
(74, 23, 'uploads/rooms/1774158990_attic1.png', 0),
(75, 14, 'uploads/rooms/1774159347_arabica5.png', 0),
(76, 14, 'uploads/rooms/1774159347_arabica5-1.png', 0),
(77, 25, 'uploads/rooms/1774159969_9-2.png', 0),
(78, 25, 'uploads/rooms/1774159969_9-1.png', 0),
(79, 28, 'uploads/rooms/1774161177_11-2.png', 0),
(80, 28, 'uploads/rooms/1774161177_11-1.png', 0),
(81, 30, 'uploads/rooms/1774161529_14-2.png', 0),
(82, 30, 'uploads/rooms/1774161529_14-1.png', 0),
(83, 31, 'uploads/rooms/1774161994_15-1.jpg', 0),
(84, 31, 'uploads/rooms/1774161994_15.png', 0),
(86, 15, 'uploads/rooms/1774232080_15.png', 0),
(87, 26, 'uploads/rooms/1774232125_unnamed-removebg-preview.png', 0),
(89, 31, 'uploads/rooms/1774233197_69c0a66d95e97.jpg', 0),
(90, 31, 'uploads/rooms/1774233211_69c0a67b5bbe2.png', 0);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `role` enum('admin','user') DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password`, `created_at`, `last_login`, `is_active`, `role`) VALUES
(6, 'System Administrator', 'admin@bookingsystem.com', '+1234567890', '$2y$10$9HStAADJWnCpwZOFsYVlZu7ZOUNOVrzwPxX7mxxn8reSig2aljzJa', '2026-03-11 03:25:49', '2026-04-12 00:39:07', 1, 'admin'),
(9, 'Atara Heartopia', 'atara@gmail.com', '0963728823', '$2y$10$1EtlY6ZnZXyrneLTrNhMq.NWSE4Z5KvR9PyW1JqlpwcKrwwa/2h0m', '2026-03-21 04:08:44', '2026-03-21 04:28:01', 1, 'user'),
(10, 'Jorji Milano', 'jorjimilano@gmail.com', '094636266222', '$2y$10$15Dl5jnowf5Nsw/WkGq4lODoXfZH9541neHpjpBWJ2dQb3JPUfzr.', '2026-03-21 07:38:49', '2026-03-21 08:27:11', 1, 'user'),
(11, 'Hazel Anne Milano', 'hazelannemilano16@gmail.com', '09685121334', '$2y$10$qHQjs9CWQHj5lsMiPhbmC.RT8qMqbeLQ3XUF8IGsdJnY5iIgN4/KW', '2026-03-23 01:03:29', '2026-03-31 00:30:24', 1, 'user'),
(12, 'Jardine Aranco', 'jardineavril143@gmail.com', '09673090121', '$2y$10$iSVd4H27w1IzIS2GDkQoFOZXnZP6xyYfE7vgp5KuUubAigtOO7N1m', '2026-03-30 02:44:58', '2026-03-31 02:52:15', 1, 'user'),
(13, 'Justin Andre Marquez', 'justinandremarquez4@gmail.com', '09082838633', '$2y$10$c/hzdCn5q9wtTHRpATLSgOoV5QI6huDzHpQkiAFGMB2QGlbMuZAxK', '2026-03-30 03:16:45', '2026-03-30 03:17:06', 1, 'user'),
(14, 'Jaelren Pearl', 'jjaelrenpearl@gmail.com', '987654213456', '$2y$10$3vGm5mdN1cQz5fwhj5.KmOXVqMDSdk9JjoHiFhAuolcv/uw4W1uX.', '2026-04-02 07:31:22', '2026-04-02 07:31:40', 1, 'user');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_number` (`booking_number`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `cancellation_requests`
--
ALTER TABLE `cancellation_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reservation_id` (`reservation_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `extension_requests`
--
ALTER TABLE `extension_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reservation_id` (`reservation_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email_ip` (`email`,`ip_address`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `idx_user_read` (`user_id`,`is_read`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_token` (`token`),
  ADD KEY `idx_expires` (`expires_at`),
  ADD KEY `idx_email` (`email`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reservation_number` (`reservation_number`),
  ADD KEY `room_id` (`room_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_dates` (`check_in_date`,`check_out_date`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `room_number` (`room_number`),
  ADD KEY `idx_type` (`room_type`),
  ADD KEY `idx_available` (`is_available`);

--
-- Indexes for table `room_images`
--
ALTER TABLE `room_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `room_id` (`room_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `cancellation_requests`
--
ALTER TABLE `cancellation_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `extension_requests`
--
ALTER TABLE `extension_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `room_images`
--
ALTER TABLE `room_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=91;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cancellation_requests`
--
ALTER TABLE `cancellation_requests`
  ADD CONSTRAINT `cancellation_requests_ibfk_1` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cancellation_requests_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD CONSTRAINT `contact_messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `extension_requests`
--
ALTER TABLE `extension_requests`
  ADD CONSTRAINT `extension_requests_ibfk_1` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `extension_requests_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`booking_id`) REFERENCES `reservations` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reservations_ibfk_2` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `room_images`
--
ALTER TABLE `room_images`
  ADD CONSTRAINT `room_images_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
