-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Aug 21, 2025 at 12:22 AM
-- Server version: 10.11.10-MariaDB
-- PHP Version: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `u518057081_warehouse`
--

-- --------------------------------------------------------

--
-- Table structure for table `budget_items`
--

CREATE TABLE `budget_items` (
  `id` int(11) NOT NULL,
  `work_item_id` int(11) NOT NULL,
  `resource_type` enum('Material','Labor','Equipment') NOT NULL,
  `resource_id` int(11) NOT NULL COMMENT 'Merujuk ke ID di tabel master terkait',
  `volume` decimal(10,2) NOT NULL,
  `unit` varchar(50) NOT NULL COMMENT 'Satuan, cth: Hari, m3, Ls',
  `override_price` decimal(15,2) DEFAULT NULL COMMENT 'Harga khusus untuk item ini di proyek ini',
  `total_amount` decimal(15,2) NOT NULL COMMENT 'Volume * Harga Satuan'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `budget_items`
--

INSERT INTO `budget_items` (`id`, `work_item_id`, `resource_type`, `resource_id`, `volume`, `unit`, `override_price`, `total_amount`) VALUES
(2, 4, 'Material', 1, 350.00, 'M2', NULL, 52500000.00),
(3, 5, 'Material', 3, 500.00, 'KG', 23000.00, 11500000.00),
(4, 5, 'Material', 2, 100.00, 'M3', 2700000.00, 270000000.00),
(5, 6, 'Material', 5, 45.00, 'pcs', 5200.00, 234000.00),
(6, 6, 'Material', 3, 100.00, 'KG', 24700.00, 2470000.00),
(7, 6, 'Material', 4, 250.00, 'pcs', 2450.00, 612500.00),
(8, 7, 'Material', 6, 250.00, 'M2', 245000.00, 61250000.00),
(9, 8, 'Material', 3, 150.00, 'KG', 25000.00, 3750000.00),
(10, 7, 'Material', 7, 55.00, 'SAK', 79000.00, 4345000.00),
(11, 8, 'Material', 8, 125.00, 'SAK', 89000.00, 11125000.00),
(12, 9, 'Material', 9, 100.00, 'zak', 62000.00, 6200000.00),
(13, 9, 'Labor', 1, 7.00, 'day', 150000.00, 1050000.00);

-- --------------------------------------------------------

--
-- Table structure for table `change_orders`
--

CREATE TABLE `change_orders` (
  `id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `request_date` date NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `cost_impact` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Bisa positif (biaya tambah) atau negatif (biaya kurang)',
  `time_impact_days` int(11) NOT NULL DEFAULT 0,
  `status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approval_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `daily_equipment`
--

CREATE TABLE `daily_equipment` (
  `id` int(11) NOT NULL,
  `daily_report_id` int(11) NOT NULL,
  `equipment_name` varchar(255) NOT NULL COMMENT 'Contoh: Excavator PC200, Stamper',
  `hours_worked` decimal(5,2) NOT NULL COMMENT 'Jumlah jam alat beroperasi',
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `daily_manpower`
--

CREATE TABLE `daily_manpower` (
  `id` int(11) NOT NULL,
  `daily_report_id` int(11) NOT NULL,
  `work_item_id` int(11) NOT NULL COMMENT 'Dialokasikan ke pekerjaan apa',
  `role` varchar(100) NOT NULL COMMENT 'Contoh: Mandor, Tukang Batu, Pekerja',
  `quantity` int(5) NOT NULL COMMENT 'Jumlah orang',
  `daily_rate` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Tarif harian per orang',
  `total_cost` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'quantity * daily_rate'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `daily_reports`
--

CREATE TABLE `daily_reports` (
  `id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL COMMENT 'Siapa yang membuat laporan',
  `report_date` date NOT NULL,
  `weather_morning` enum('Cerah','Mendung','Hujan Ringan','Hujan Deras') NOT NULL,
  `weather_afternoon` enum('Cerah','Mendung','Hujan Ringan','Hujan Deras') NOT NULL,
  `general_notes` text DEFAULT NULL COMMENT 'Catatan umum atau kendala hari itu',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `daily_reports`
--

INSERT INTO `daily_reports` (`id`, `project_id`, `user_id`, `report_date`, `weather_morning`, `weather_afternoon`, `general_notes`, `created_at`) VALUES
(1, 4, 1, '2025-08-13', 'Cerah', 'Cerah', 'aman sentosa', '2025-08-13 07:31:52'),
(2, 5, 1, '2025-08-13', 'Cerah', 'Cerah', '', '2025-08-13 07:36:48'),
(3, 6, 3, '2025-08-14', 'Cerah', 'Cerah', 'oke gas', '2025-08-14 01:08:34'),
(4, 6, 3, '2025-08-14', 'Cerah', 'Cerah', 'oke', '2025-08-14 01:11:05'),
(5, 4, 3, '2025-08-14', 'Cerah', 'Cerah', 'ok', '2025-08-14 03:07:37'),
(6, 4, 3, '2025-08-14', 'Cerah', 'Cerah', 'ok', '2025-08-14 03:07:55'),
(7, 4, 3, '2025-08-14', 'Cerah', 'Cerah', 'oke', '2025-08-14 03:08:19');

-- --------------------------------------------------------

--
-- Table structure for table `daily_work_progress`
--

CREATE TABLE `daily_work_progress` (
  `id` int(11) NOT NULL,
  `daily_report_id` int(11) NOT NULL,
  `work_item_id` int(11) NOT NULL,
  `budget_item_id` int(11) DEFAULT NULL COMMENT 'Referensi ke budget_items.id yang dikerjakan',
  `description` text NOT NULL COMMENT 'Deskripsi pekerjaan, cth: Pengecoran 5 dari 10 kolom Zona A',
  `volume_completed` decimal(10,2) DEFAULT NULL COMMENT 'Volume pekerjaan yang selesai hari itu',
  `photo_documentation` varchar(255) DEFAULT NULL COMMENT 'Nama file foto bukti'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `daily_work_progress`
--

INSERT INTO `daily_work_progress` (`id`, `daily_report_id`, `work_item_id`, `budget_item_id`, `description`, `volume_completed`, `photo_documentation`) VALUES
(1, 1, 5, 3, 'aman', 15.00, NULL),
(2, 1, 5, 4, 'aman', 75.00, NULL),
(3, 2, 6, 7, 'ok', 57.00, NULL),
(4, 2, 6, 6, '', 25.00, NULL),
(5, 3, 7, 8, 'aman', 75.00, NULL),
(6, 4, 7, 10, 'aman', 25.00, NULL),
(7, 5, 5, 4, 'aman', 25.00, NULL),
(8, 6, 5, 3, 'aman', 485.00, NULL),
(9, 7, 4, 2, 'aman', 350.00, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `goods_receipts`
--

CREATE TABLE `goods_receipts` (
  `id` int(11) NOT NULL,
  `po_id` int(11) NOT NULL COMMENT 'Referensi ke purchase_orders.id',
  `project_id` int(11) DEFAULT NULL COMMENT 'Denormalisasi untuk mempermudah query laporan',
  `supplier_id` int(11) NOT NULL COMMENT 'Denormalisasi dari PO',
  `receipt_date` date NOT NULL COMMENT 'Tanggal barang diterima',
  `received_by_user_id` int(11) NOT NULL COMMENT 'Siapa yang menerima barang',
  `delivery_note_photo` varchar(255) DEFAULT NULL COMMENT 'Nama file foto surat jalan',
  `notes` text DEFAULT NULL COMMENT 'Catatan tambahan saat penerimaan',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `goods_receipts`
--

INSERT INTO `goods_receipts` (`id`, `po_id`, `project_id`, `supplier_id`, `receipt_date`, `received_by_user_id`, `delivery_note_photo`, `notes`, `created_at`) VALUES
(1, 2, 4, 2, '2025-08-13', 1, NULL, '', '2025-08-13 06:40:28'),
(2, 3, 5, 2, '2025-08-13', 1, NULL, 'oke', '2025-08-13 06:41:37'),
(3, 4, 6, 2, '2025-08-14', 3, NULL, '', '2025-08-14 01:30:15');

-- --------------------------------------------------------

--
-- Table structure for table `goods_receipt_items`
--

CREATE TABLE `goods_receipt_items` (
  `id` int(11) NOT NULL,
  `goods_receipt_id` int(11) NOT NULL COMMENT 'Referensi ke goods_receipts.id',
  `po_item_id` int(11) NOT NULL COMMENT 'Referensi ke po_items.id untuk melacak item asli',
  `resource_description` varchar(255) NOT NULL COMMENT 'Deskripsi item, disalin dari PO',
  `quantity_received` decimal(10,2) NOT NULL COMMENT 'Jumlah yang benar-benar diterima',
  `unit` varchar(50) NOT NULL COMMENT 'Satuan, disalin dari PO'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `goods_receipt_items`
--

INSERT INTO `goods_receipt_items` (`id`, `goods_receipt_id`, `po_item_id`, `resource_description`, `quantity_received`, `unit`) VALUES
(1, 1, 2, 'Semen MU 442', 50.00, ''),
(2, 2, 3, 'Semen MU 442', 10.00, ''),
(3, 3, 5, 'MU 442', 500.00, ''),
(4, 3, 6, 'MU 102', 500.00, '');

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `id` int(11) NOT NULL,
  `invoice_number` varchar(100) NOT NULL COMMENT 'Nomor tagihan dari supplier',
  `po_id` int(11) NOT NULL COMMENT 'Referensi ke purchase_orders.id',
  `supplier_id` int(11) NOT NULL,
  `project_id` int(11) DEFAULT NULL,
  `invoice_date` date NOT NULL COMMENT 'Tanggal yang tertera di tagihan',
  `due_date` date NOT NULL COMMENT 'Tanggal jatuh tempo tagihan',
  `total_amount` decimal(15,2) NOT NULL COMMENT 'Total nilai tagihan (termasuk pajak jika ada)',
  `status` enum('Pending','Partially Paid','Fully Paid','Overdue') NOT NULL DEFAULT 'Pending',
  `attachment_file` varchar(255) DEFAULT NULL COMMENT 'Nama file scan/PDF tagihan',
  `created_by_user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoices`
--

INSERT INTO `invoices` (`id`, `invoice_number`, `po_id`, `supplier_id`, `project_id`, `invoice_date`, `due_date`, `total_amount`, `status`, `attachment_file`, `created_by_user_id`, `created_at`) VALUES
(1, '565566712343453', 4, 2, 6, '2025-08-14', '2025-08-14', 82500000.00, 'Fully Paid', NULL, 3, '2025-08-14 01:36:39'),
(3, '565566712343453', 1, 1, 5, '2025-08-14', '2025-08-14', 150000.00, 'Fully Paid', NULL, 3, '2025-08-14 01:38:34');

-- --------------------------------------------------------

--
-- Table structure for table `invoice_payments`
--

CREATE TABLE `invoice_payments` (
  `id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL COMMENT 'Referensi ke invoices.id',
  `payment_date` date NOT NULL,
  `amount_paid` decimal(15,2) NOT NULL,
  `payment_method` varchar(100) DEFAULT NULL COMMENT 'Contoh: Bank Transfer, Cash',
  `notes` text DEFAULT NULL,
  `recorded_by_user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoice_payments`
--

INSERT INTO `invoice_payments` (`id`, `invoice_id`, `payment_date`, `amount_paid`, `payment_method`, `notes`, `recorded_by_user_id`, `created_at`) VALUES
(1, 3, '2025-08-14', 150000.00, 'TFT', 'OK', 3, '2025-08-14 01:40:26'),
(2, 1, '2025-08-14', 8250000.00, 'TFT', 'aman', 3, '2025-08-14 01:40:51'),
(3, 1, '2025-08-14', 74250000.00, 'TFT', 'aman', 3, '2025-08-14 01:41:15');

-- --------------------------------------------------------

--
-- Table structure for table `master_equipment`
--

CREATE TABLE `master_equipment` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `hourly_rate` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `master_labor`
--

CREATE TABLE `master_labor` (
  `id` int(11) NOT NULL,
  `role` varchar(255) NOT NULL,
  `daily_rate` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `master_labor`
--

INSERT INTO `master_labor` (`id`, `role`, `daily_rate`) VALUES
(1, 'Gaji Harian Tukang Biasa', 180000.00);

-- --------------------------------------------------------

--
-- Table structure for table `master_materials`
--

CREATE TABLE `master_materials` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `unit` varchar(50) NOT NULL COMMENT 'Contoh: sak, m3, batang',
  `standard_price` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `master_materials`
--

INSERT INTO `master_materials` (`id`, `name`, `unit`, `standard_price`) VALUES
(1, 'Tanah ', 'M2', 150000.00),
(2, 'Beton K-225', 'M3', 2500000.00),
(3, 'Besi Beton Polos', 'KG', 25000.00),
(4, 'paving blok', 'pcs', 2500.00),
(5, 'bata ringan ', 'pcs', 5600.00),
(6, 'PASIR COR', 'M2', 250000.00),
(7, 'MU 442', 'SAK', 79000.00),
(8, 'MU 102', 'SAK', 89000.00),
(9, 'Semen Tiga Roda ', 'zak', 60000.00);

-- --------------------------------------------------------

--
-- Table structure for table `po_items`
--

CREATE TABLE `po_items` (
  `id` int(11) NOT NULL,
  `po_id` int(11) NOT NULL,
  `description` varchar(255) NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `unit_price` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `po_items`
--

INSERT INTO `po_items` (`id`, `po_id`, `description`, `quantity`, `unit_price`) VALUES
(1, 1, 'galian skop', 1.00, 150000.00),
(2, 2, 'Semen MU 442', 50.00, 75000.00),
(3, 3, 'Semen MU 442', 20.00, 77000.00),
(4, 3, 'Semen MU 102', 30.00, 79000.00),
(5, 4, 'MU 442', 500.00, 78000.00),
(6, 4, 'MU 102', 500.00, 87000.00);

-- --------------------------------------------------------

--
-- Table structure for table `progress_updates`
--

CREATE TABLE `progress_updates` (
  `id` int(11) NOT NULL,
  `work_item_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `update_date` date NOT NULL,
  `description` text NOT NULL,
  `progress_percentage` int(3) NOT NULL,
  `photo_documentation` varchar(255) DEFAULT NULL COMMENT 'Nama file foto bukti',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `work_plan_file` varchar(255) DEFAULT NULL COMMENT 'Nama file gambar kerja',
  `spec_file` varchar(255) DEFAULT NULL COMMENT 'Nama file spesifikasi teknis',
  `start_date` date DEFAULT NULL,
  `completion_date` date DEFAULT NULL,
  `status` enum('Planning','Ongoing','Completed','On Hold','Cancelled') NOT NULL DEFAULT 'Planning',
  `total_budget` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_cost_real` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Akumulasi dari PO yang terbayar',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `projects`
--

INSERT INTO `projects` (`id`, `name`, `location`, `work_plan_file`, `spec_file`, `start_date`, `completion_date`, `status`, `total_budget`, `total_cost_real`, `created_at`) VALUES
(4, 'Pembangan Paving Depan', 'DEPAN', NULL, NULL, '2025-07-16', NULL, 'Completed', 334000000.00, 0.00, '2025-08-13 06:00:20'),
(5, 'Pematangan lahan', 'Lahan depan', NULL, NULL, '2025-08-13', NULL, 'Planning', 10566500.00, 150000.00, '2025-08-13 06:00:39'),
(6, 'pembanguan awal bangunan gudang', 'Depan', NULL, NULL, '2025-08-01', NULL, 'Planning', 80470000.00, 82500000.00, '2025-08-14 01:02:34');

-- --------------------------------------------------------

--
-- Table structure for table `project_schedules`
--

CREATE TABLE `project_schedules` (
  `id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `week_number` int(3) NOT NULL,
  `planned_progress` decimal(5,2) NOT NULL COMMENT 'Rencana progres kumulatif dalam persen'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `project_schedules`
--

INSERT INTO `project_schedules` (`id`, `project_id`, `week_number`, `planned_progress`) VALUES
(17, 4, 1, 100.00),
(18, 4, 2, 100.00);

-- --------------------------------------------------------

--
-- Table structure for table `purchase_orders`
--

CREATE TABLE `purchase_orders` (
  `id` int(11) NOT NULL,
  `po_number` varchar(50) NOT NULL,
  `project_id` int(11) DEFAULT NULL,
  `work_item_id` int(11) DEFAULT NULL COMMENT 'Menghubungkan PO ke sub-tugas spesifik',
  `supplier_id` int(11) NOT NULL,
  `order_date` date NOT NULL,
  `total_amount` decimal(15,2) NOT NULL,
  `payment_status` enum('Unpaid','DP','Paid','Invoiced') NOT NULL DEFAULT 'Unpaid',
  `dp_amount` decimal(15,2) DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `status` enum('Draft','Approved','Cancelled') NOT NULL DEFAULT 'Draft',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_orders`
--

INSERT INTO `purchase_orders` (`id`, `po_number`, `project_id`, `work_item_id`, `supplier_id`, `order_date`, `total_amount`, `payment_status`, `dp_amount`, `due_date`, `status`, `created_by`, `created_at`) VALUES
(1, 'PO/WRH/20250813/55CD5E', 5, NULL, 1, '2025-08-13', 150000.00, 'Invoiced', 0.00, NULL, 'Approved', 1, '2025-08-13 06:11:54'),
(2, 'PO/WRH/20250813/8C1DBE', 4, 4, 2, '2025-08-13', 3750000.00, 'Unpaid', 0.00, NULL, 'Approved', 1, '2025-08-13 06:14:27'),
(3, 'PO/WRH/20250813/8BD51B', 5, NULL, 2, '2025-08-13', 3910000.00, 'Unpaid', 0.00, NULL, 'Approved', 1, '2025-08-13 06:15:20'),
(4, 'PO/WRH/20250814/EC8C56', 6, 8, 2, '2025-08-14', 82500000.00, 'Invoiced', 0.00, NULL, 'Approved', 3, '2025-08-14 01:29:27');

-- --------------------------------------------------------

--
-- Table structure for table `site_diaries`
--

CREATE TABLE `site_diaries` (
  `id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `log_date` date NOT NULL,
  `log_type` enum('Info','Issue','Weather') NOT NULL DEFAULT 'Info',
  `description` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id_supplier` int(11) NOT NULL,
  `nama_supplier` varchar(255) NOT NULL,
  `kontak_person` varchar(100) DEFAULT NULL,
  `telepon` varchar(25) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `npwp` varchar(25) DEFAULT NULL,
  `rekening` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id_supplier`, `nama_supplier`, `kontak_person`, `telepon`, `alamat`, `email`, `npwp`, `rekening`, `created_at`) VALUES
(1, 'Lemkra', 'PUPUT', '081916477494', 'sadasdadasdasdasd', 'Ridwan@gurtexwaterproofing.com', '-', '-', '2025-08-12 02:45:03'),
(2, 'CV Harum Jaya', 'CV harum Jaya', '08128142699', 'dsdsasdadasd', 'gurtexwarehouse@gmail.com', '75.96.714.1-041.000', 'BCA 0403604825 I Gede endra Wiguna', '2025-08-13 06:13:47');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Architect','QS','Owner') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Irfan', 'irfan@gurtexwaterproofing.com', '$2y$10$uICtEA67/CzLpxR9AEs0G.1Dj/noMixoq6/9pd1Zt84UA0N1kZTeS', 'Architect', '2025-08-11 07:33:01'),
(2, 'Putri', 'putri@gurtexwaterproofing.com', '$2y$10$Kl4Jh6Ycvch1SjoF2tHPeO2pLDTqgvYtSDFDobyvnLppeABVfgsoK', 'QS', '2025-08-11 07:33:55'),
(3, 'Ridwan', 'ridwan@gurtexwaterproofing.com', '$2y$10$B0ZjHhVxl3zZb0jjyYcrc.tn.aJfwT29lzvjfkiAfqYVK0QwZS8mq', '', '2025-08-13 03:31:19');

-- --------------------------------------------------------

--
-- Table structure for table `work_items`
--

CREATE TABLE `work_items` (
  `id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `budget_allocated` decimal(15,2) NOT NULL DEFAULT 0.00,
  `progress_percentage` int(3) NOT NULL DEFAULT 0,
  `status` enum('Pending','In Progress','Completed') NOT NULL DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `work_items`
--

INSERT INTO `work_items` (`id`, `project_id`, `name`, `description`, `budget_allocated`, `progress_percentage`, `status`) VALUES
(4, 4, 'Pekerjaan Awal Paving', 'detail oke gas', 52500000.00, 100, 'Pending'),
(5, 4, 'Paving blok UJi Rekayas', 'Pengecekan uji rekayasa', 281500000.00, 100, 'Pending'),
(6, 5, 'pengerjaan paving', 'oke', 3316500.00, 23, 'Pending'),
(7, 6, 'Peratan tanah', 'Pondasi Awal', 65595000.00, 31, 'Pending'),
(8, 6, 'Pengecoran Awal', 'Tahap Awal', 14875000.00, 0, 'Pending'),
(9, 5, 'Pekerjaan Kandang ayam', 'ok', 7250000.00, 0, 'Pending');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `budget_items`
--
ALTER TABLE `budget_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `work_item_id` (`work_item_id`);

--
-- Indexes for table `change_orders`
--
ALTER TABLE `change_orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `project_id` (`project_id`),
  ADD KEY `change_orders_ibfk_2` (`user_id`),
  ADD KEY `change_orders_ibfk_3` (`approved_by`);

--
-- Indexes for table `daily_equipment`
--
ALTER TABLE `daily_equipment`
  ADD PRIMARY KEY (`id`),
  ADD KEY `daily_report_id` (`daily_report_id`);

--
-- Indexes for table `daily_manpower`
--
ALTER TABLE `daily_manpower`
  ADD PRIMARY KEY (`id`),
  ADD KEY `daily_report_id` (`daily_report_id`),
  ADD KEY `work_item_id` (`work_item_id`);

--
-- Indexes for table `daily_reports`
--
ALTER TABLE `daily_reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `project_id` (`project_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `daily_work_progress`
--
ALTER TABLE `daily_work_progress`
  ADD PRIMARY KEY (`id`),
  ADD KEY `daily_report_id` (`daily_report_id`),
  ADD KEY `work_item_id` (`work_item_id`);

--
-- Indexes for table `goods_receipts`
--
ALTER TABLE `goods_receipts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `po_id` (`po_id`),
  ADD KEY `project_id` (`project_id`),
  ADD KEY `received_by_user_id` (`received_by_user_id`);

--
-- Indexes for table `goods_receipt_items`
--
ALTER TABLE `goods_receipt_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `goods_receipt_id` (`goods_receipt_id`),
  ADD KEY `po_item_id` (`po_item_id`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_number_supplier` (`invoice_number`,`supplier_id`),
  ADD KEY `po_id` (`po_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `invoice_payments`
--
ALTER TABLE `invoice_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `invoice_id` (`invoice_id`);

--
-- Indexes for table `master_equipment`
--
ALTER TABLE `master_equipment`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name_unique` (`name`);

--
-- Indexes for table `master_labor`
--
ALTER TABLE `master_labor`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role_unique` (`role`);

--
-- Indexes for table `master_materials`
--
ALTER TABLE `master_materials`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name_unit_unique` (`name`,`unit`);

--
-- Indexes for table `po_items`
--
ALTER TABLE `po_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `po_id` (`po_id`);

--
-- Indexes for table `progress_updates`
--
ALTER TABLE `progress_updates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `work_item_id` (`work_item_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `project_schedules`
--
ALTER TABLE `project_schedules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `project_week` (`project_id`,`week_number`);

--
-- Indexes for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `po_number` (`po_number`),
  ADD KEY `project_id` (`project_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `work_item_id` (`work_item_id`);

--
-- Indexes for table `site_diaries`
--
ALTER TABLE `site_diaries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `project_id` (`project_id`),
  ADD KEY `site_diaries_ibfk_2` (`user_id`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id_supplier`),
  ADD UNIQUE KEY `nama_supplier_unik` (`nama_supplier`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `work_items`
--
ALTER TABLE `work_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `project_id` (`project_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `budget_items`
--
ALTER TABLE `budget_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `change_orders`
--
ALTER TABLE `change_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `daily_equipment`
--
ALTER TABLE `daily_equipment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `daily_manpower`
--
ALTER TABLE `daily_manpower`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `daily_reports`
--
ALTER TABLE `daily_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `daily_work_progress`
--
ALTER TABLE `daily_work_progress`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `goods_receipts`
--
ALTER TABLE `goods_receipts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `goods_receipt_items`
--
ALTER TABLE `goods_receipt_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `invoice_payments`
--
ALTER TABLE `invoice_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `master_equipment`
--
ALTER TABLE `master_equipment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `master_labor`
--
ALTER TABLE `master_labor`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `master_materials`
--
ALTER TABLE `master_materials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `po_items`
--
ALTER TABLE `po_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `progress_updates`
--
ALTER TABLE `progress_updates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `project_schedules`
--
ALTER TABLE `project_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `site_diaries`
--
ALTER TABLE `site_diaries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id_supplier` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `work_items`
--
ALTER TABLE `work_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `budget_items`
--
ALTER TABLE `budget_items`
  ADD CONSTRAINT `budget_items_ibfk_1` FOREIGN KEY (`work_item_id`) REFERENCES `work_items` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `change_orders`
--
ALTER TABLE `change_orders`
  ADD CONSTRAINT `change_orders_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `change_orders_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `change_orders_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `daily_equipment`
--
ALTER TABLE `daily_equipment`
  ADD CONSTRAINT `daily_equipment_ibfk_1` FOREIGN KEY (`daily_report_id`) REFERENCES `daily_reports` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `daily_manpower`
--
ALTER TABLE `daily_manpower`
  ADD CONSTRAINT `daily_manpower_ibfk_1` FOREIGN KEY (`daily_report_id`) REFERENCES `daily_reports` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `daily_manpower_ibfk_2` FOREIGN KEY (`work_item_id`) REFERENCES `work_items` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `daily_reports`
--
ALTER TABLE `daily_reports`
  ADD CONSTRAINT `daily_reports_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `daily_reports_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `daily_work_progress`
--
ALTER TABLE `daily_work_progress`
  ADD CONSTRAINT `daily_work_progress_ibfk_1` FOREIGN KEY (`daily_report_id`) REFERENCES `daily_reports` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `daily_work_progress_ibfk_2` FOREIGN KEY (`work_item_id`) REFERENCES `work_items` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `po_items`
--
ALTER TABLE `po_items`
  ADD CONSTRAINT `po_items_ibfk_1` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `progress_updates`
--
ALTER TABLE `progress_updates`
  ADD CONSTRAINT `progress_updates_ibfk_1` FOREIGN KEY (`work_item_id`) REFERENCES `work_items` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `progress_updates_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `project_schedules`
--
ALTER TABLE `project_schedules`
  ADD CONSTRAINT `project_schedules_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD CONSTRAINT `purchase_orders_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `purchase_orders_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `purchase_orders_ibfk_3` FOREIGN KEY (`work_item_id`) REFERENCES `work_items` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `site_diaries`
--
ALTER TABLE `site_diaries`
  ADD CONSTRAINT `site_diaries_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `site_diaries_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `work_items`
--
ALTER TABLE `work_items`
  ADD CONSTRAINT `work_items_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
