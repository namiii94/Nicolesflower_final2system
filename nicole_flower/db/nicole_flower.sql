-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 14, 2026 at 09:07 AM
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
-- Database: `nicole_flower`
--

-- --------------------------------------------------------

--
-- Table structure for table `bouquets`
--

CREATE TABLE `bouquets` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT 'default-bouquet.jpg',
  `category` varchar(50) DEFAULT 'bouquet',
  `stock` int(11) DEFAULT 0,
  `featured` tinyint(1) DEFAULT 0,
  `is_new` tinyint(1) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bouquets`
--

INSERT INTO `bouquets` (`id`, `name`, `description`, `price`, `image`, `category`, `stock`, `featured`, `is_new`, `status`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Lilac Rose Ribbon', 'Dreamy lilac roses, fresh greens & delicate pastel ribbons', 1180.00, 'lilac-rose-ribbon.jpg', 'bouquet', 10, 0, 0, 'active', '2026-12-08 12:41:46', '2026-12-12 13:07:40', NULL),
(2, 'Blue Rose Navy', 'Dusty blue roses, lush greens & a royal navy bow.', 550.00, 'blue-rose-navy.jpg', 'bouquet', 5, 0, 0, 'active', '2026-12-08 12:41:46', '2026-12-12 15:54:03', NULL),
(3, 'Sunflower Noir', 'Radiant golden sunflower, delicate fillers & sleek black wrapping', 500.00, 'sunflower-noir.jpg', 'bouquet', 10, 0, 1, 'active', '2026-12-08 12:41:46', '2026-12-12 15:48:37', NULL),
(4, 'Sunset Rose Noir', 'Passionate red roses, golden sunflowers & elegant dark accents', 2500.00, 'sunset-rose-noir.jpg', 'bouquet', 8, 1, 0, 'active', '2026-12-08 12:41:46', '2026-12-12 15:48:08', NULL),
(5, 'Red Rose & Statice', 'Deep red roses, delicate white fillers & lush green foliage.', 600.00, 'red-rose-statice.jpg', 'bouquet', 10, 0, 0, 'active', '2026-12-08 12:41:46', '2026-12-11 16:07:33', NULL),
(6, 'Lily Sunflower Rustic', 'Golden sunflower, elegant white lily & rustic burlap details.', 2000.00, 'lily-sunflower-rustic.jpg', 'bouquet', 8, 0, 0, 'active', '2026-12-08 12:41:46', '2026-12-10 14:51:04', NULL),
(7, 'Coral Carnation Peach', 'Soft coral carnations, rich greenery & warm peach wrapping', 950.00, 'coral-carnation-peach.jpg', 'bouquet', 10, 0, 1, 'active', '2026-12-08 12:41:46', '2026-12-10 14:51:23', NULL),
(8, 'White Tulips', 'Pure white tulips, soft greenery & graceful white wrapping.', 300.00, 'white-tulips.jpg', 'bouquet', 5, 0, 0, 'active', '2026-12-08 12:41:46', '2026-12-12 02:42:59', NULL),
(9, 'Orange Rose Peach Wrap', 'Warm orange roses, soft peach tones & elegant cream wrapping.', 350.00, 'orange-rose-peach-wrap.jpg', 'bouquet', 11, 0, 0, 'active', '2026-12-08 12:41:46', '2026-12-11 10:03:53', NULL),
(10, 'Red Rose Burlap', 'Classic red roses, delicate fillers & rustic burlap accents.', 1500.00, 'red-rose-burlap.jpg', 'bouquet', 10, 1, 0, 'active', '2026-12-08 12:41:46', '2026-12-11 16:35:26', NULL),
(11, 'Four Sunflower Noir', 'Golden sunflowers, deep dark centers & dramatic black wrapping.', 1600.00, 'four-sunflower-noir.jpg', 'bouquet', 8, 0, 1, 'active', '2026-12-08 12:41:46', '2026-12-10 14:48:42', NULL),
(12, 'Pink Rose Red Bow', 'Blush pink roses, fresh greenery & a vibrant red bow.', 450.00, 'pink-rose-red-bow.jpg', 'bouquet', 10, 0, 0, 'active', '2026-12-08 12:41:46', '2026-12-11 16:48:21', NULL),
(13, 'Fuchsia Rose & Lily', 'Garden rose, ranunculus, sweet pea & jasmine', 1000.00, 'Fuchsia Rose & Lily.jpg', 'signature', 9, 0, 1, 'active', '2026-12-08 12:41:46', '2026-12-12 01:52:14', NULL),
(14, 'Pink & Blue Rose Burlap', 'Dreamy pink, blue & lavender roses with rustic burlap touches.', 700.00, 'Pink & Blue Rose Burlap.jpg', 'signature', 10, 0, 1, 'active', '2026-12-08 12:41:46', '2026-12-11 09:38:56', NULL),
(15, 'Red Rose Crimson Bow', 'Romantic red roses, creamy blush accents & a bold crimson bow.', 400.00, 'Red Rose Crimson Bow.jpg', 'signature', 10, 0, 1, 'active', '2026-12-08 12:41:46', '2026-12-11 09:39:08', NULL),
(16, 'Blush Rose Mauve', 'Soft blush roses, mauve wraps & delicate trailing greens.', 800.00, 'Blush Rose Mauve.jpg', 'signature', 10, 0, 1, 'active', '2026-12-08 12:41:46', '2026-12-11 09:39:22', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `order_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `sender` enum('customer','owner') DEFAULT 'customer',
  `subject` varchar(200) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `user_id`, `order_id`, `name`, `email`, `sender`, `subject`, `message`, `is_read`, `created_at`) VALUES
(8, 11, NULL, 'Ana Barangas', 'mhaeyyy23@gmail.com', 'customer', NULL, 'How much po magpa-add ng chocolate?', 1, '2026-12-11 09:40:53'),
(9, 11, NULL, 'Ana Barangas', 'mhaeyyy23@gmail.com', 'owner', NULL, 'It cost 50 pesos it depends sa brand papo ng chocolate na wnat nyo', 1, '2026-12-11 10:10:02'),
(10, 14, NULL, 'Sehunnie', 'namiibarangas94@gmail.com', 'customer', NULL, 'Can I add chocolates here, and how much will it cost?', 1, '2026-12-12 15:45:00'),
(11, 14, NULL, 'Sehunnie', 'namiibarangas94@gmail.com', 'owner', NULL, 'Hello, yes pwede po it depends sa brand po ng chocolates na ipapa-add nyo', 1, '2026-12-12 15:49:49');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_number` varchar(20) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `customization` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `downpayment` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_status` enum('pending','paid') DEFAULT 'pending',
  `fulfillment_status` enum('pending','arranging','ready','complete') DEFAULT 'pending',
  `status` enum('pending','processing','completed','cancelled') DEFAULT 'pending',
  `payment_method` varchar(50) DEFAULT 'cash',
  `reference_number` varchar(100) DEFAULT NULL,
  `payment_proof` varchar(255) DEFAULT NULL,
  `pickup_date` date DEFAULT NULL,
  `pickup_time` varchar(50) DEFAULT NULL,
  `recipient_name` varchar(100) DEFAULT NULL,
  `gift_note` text DEFAULT NULL,
  `florist_note` text DEFAULT NULL,
  `shipping_address` text DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `order_number`, `subtotal`, `customization`, `total`, `downpayment`, `payment_status`, `fulfillment_status`, `status`, `payment_method`, `reference_number`, `payment_proof`, `pickup_date`, `pickup_time`, `recipient_name`, `gift_note`, `florist_note`, `shipping_address`, `phone`, `notes`, `created_at`, `updated_at`) VALUES
(11, 11, '1041', 1200.00, 0.00, 1200.00, 600.00, 'paid', 'ready', 'processing', 'GCash', '5000764682', 'proof_6b1b6b8bc1ee1.jpg', '2026-12-12', '1 pm – 3 pm', 'Ana Barangas', 'White symbolize purity', '', 'Nicole\'s Flowers & Greens shop', '09945065811', '', '2026-12-11 03:18:35', '2026-12-12 02:44:17'),
(12, 11, '1042', 350.00, 0.00, 350.00, 175.00, 'paid', 'arranging', 'processing', 'MariBank', '12457909765', 'proof_6b1bca897e0b3.png', '2026-12-13', '10 am – 12 pm', 'Ana Barangas', 'Red roses for romantic love and admiration', '', 'Nicole\'s Flowers & Greens shop', '09945065811', '', '2026-12-11 10:03:53', '2026-12-12 02:45:44'),
(13, 12, '1043', 2750.00, 0.00, 2750.00, 1375.00, 'paid', 'pending', 'pending', 'GCash', '50007646828', NULL, '2026-12-15', '3 pm – 5 pm', 'Lily Cruz', 'The calmness of blue roses', '', 'Nicole\'s Flowers & Greens shop', '09127893456', '', '2026-12-11 16:52:01', '2026-12-11 16:52:01'),
(14, 13, '1044', 1000.00, 0.00, 1000.00, 500.00, 'paid', 'pending', 'pending', 'GCash', '5008363439823', 'proof_6b1ca8ce35836.jpg', '2026-12-16', '10 am – 12 pm', 'Cham Cham', 'A little beauty for your day. With love, always.', '', 'F. Alix Street Brgy 9, Nasugbu, Batangas', '09945045891', '', '2026-12-12 01:52:14', '2026-12-12 01:52:14'),
(15, 12, '1045', 300.00, 0.00, 300.00, 150.00, 'paid', 'pending', 'pending', 'MariBank', '5009678353234', 'proof_6b1cb4b3b7002.jpg', '2026-12-14', '3 pm – 5 pm', 'Lily Cruz', 'A little beauty for your day. With love, always.', '', 'F. Alix Street Brgy 9, Nasugbu, Batangas', '09945065811', '', '2026-12-12 02:42:59', '2026-12-12 02:42:59'),
(16, 14, '1046', 550.00, 0.00, 550.00, 275.00, 'paid', 'pending', 'pending', 'GCash', '5008961257892', 'proof_6b1d6c4dbc737.jpg', '2026-12-14', '1 pm – 3 pm', 'Sehunnie', 'A little beauty for your day. With love, always.', '', 'F. Alix Street Brgy 9, Nasugbu, Philippines', '09945065811', '', '2026-12-12 15:46:21', '2026-12-12 15:46:21'),
(17, 14, '1047', 1650.00, 0.00, 1650.00, 825.00, 'paid', 'pending', 'pending', 'MariBank', '7980045321357', 'proof_6b1d6defaa27f.jpg', '2026-12-19', '10 am – 12 pm', 'Sehunnie', 'A little beauty for your day. With love, always.', '', 'F. Alix Street Brgy 9, Nasugbu, Philippines', '09945065811', '', '2026-12-12 15:53:19', '2026-12-12 15:53:19');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `bouquet_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `price` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `bouquet_id`, `quantity`, `price`, `created_at`) VALUES
(12, 11, 8, 4, 300.00, '2026-12-11 03:18:35'),
(13, 12, 9, 1, 350.00, '2026-12-11 10:03:53'),
(14, 13, 2, 5, 550.00, '2026-12-11 16:52:01'),
(15, 14, 13, 1, 1000.00, '2026-12-12 01:52:14'),
(16, 15, 8, 1, 300.00, '2026-12-12 02:42:59'),
(17, 16, 2, 1, 550.00, '2026-12-12 15:46:21'),
(18, 17, 2, 3, 550.00, '2026-12-12 15:53:19');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `key` varchar(100) NOT NULL,
  `value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `key`, `value`, `updated_at`) VALUES
(1, 'shop_name', 'Nicole\'s Flowers & Greens', '2026-12-08 12:41:46'),
(2, 'shop_phone', '09277937342', '2026-12-11 04:29:40'),
(3, 'shop_email', 'nicolesflowersgreens@gmail.com', '2026-12-08 13:32:34'),
(4, 'shop_address', 'F. Alix Street Brgy 9, Nasugbu, Philippines', '2026-12-12 13:06:57'),
(5, 'shop_open', '10 am – 6 pm', '2026-12-08 12:41:46'),
(6, 'downpayment_percent', '50', '2026-12-08 12:41:46'),
(7, 'payment_gcash', '09277937342', '2026-12-11 04:29:23'),
(8, 'payment_maya', '0912-345-6789', '2026-12-08 12:41:46'),
(9, 'payment_bank', 'Add account', '2026-12-08 12:41:46'),
(10, 'payment_cash', 'Pay at the shop', '2026-12-08 12:41:46'),
(38, 'payment_maribank', '09277937342', '2026-12-11 04:24:00');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('customer','owner') DEFAULT 'customer',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `address`, `password`, `role`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Nicole', 'nicolesflowersgreens@gmail.com', NULL, NULL, '$2y$10$K4jAd93IIYIqcKo/DqhRled0S1skL/Pw/Vcay/AWHV8NIGlwdK9iW', 'owner', 'active', '2026-12-08 12:41:46', '2026-12-08 13:34:57'),
(11, 'Ana Barangas', 'mhaeyyy23@gmail.com', '09945065811', NULL, '$2y$10$YkpP30LMOLMFJEL7HOjya.YTzkwptj2SGHjj16vUWzcJ6zZxZv3hq', 'customer', 'active', '2026-12-10 11:32:34', '2026-12-11 03:18:35'),
(12, 'Lily Cruz', 'misoxxx28@gmail.com', '09945065811', NULL, '$2y$10$Ry9zSSPgSngM8Gmp3Ehb1u1FALW4DT2p1j2iJJ4CMOMeA79.Ghfye', 'customer', 'active', '2026-12-11 16:19:43', '2026-12-12 02:42:59'),
(13, 'Cham Cham', 'barangasannah@gmail.com', '09945045891', NULL, '$2y$10$qv2S0ZP8B2ldF7YTnu/9jOX5pGymxWDZKwb5zSJJsWYcpS8AwxOhi', 'customer', 'active', '2026-12-12 01:04:34', '2026-12-12 01:52:14'),
(14, 'Sehunnie', 'namiibarangas94@gmail.com', '09945065811', NULL, '$2y$10$4aigFrAc0sW3HjIiYXvIueUQ3.b/UIVdTfQ7f2iL6xmHBLmZ1rwQa', 'customer', 'active', '2026-12-12 15:07:39', '2026-12-12 15:46:21');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bouquets`
--
ALTER TABLE `bouquets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `bouquet_id` (`bouquet_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `key` (`key`);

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
-- AUTO_INCREMENT for table `bouquets`
--
ALTER TABLE `bouquets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`bouquet_id`) REFERENCES `bouquets` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
