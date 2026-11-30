-- VisionDesk — Complete Optical Shop Management & CRM Database Schema
-- Business: VISION Plus Optics
-- Compatible with MySQL 8.0+ and MariaDB 10.4+

SET NAMES utf8mb4;
SET time_zone = '+05:30';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `visiondesk_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `visiondesk_db`;

-- ---------------------------------------------------------------------------
-- 1. ROLES, PERMISSIONS & USERS
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(60) NOT NULL,
  `slug` VARCHAR(60) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `is_system` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `module` VARCHAR(60) NOT NULL,
  `code` VARCHAR(100) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_permissions_code` (`code`),
  KEY `idx_permissions_module` (`module`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id` INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rp_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `branches` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `branch_name` VARCHAR(120) NOT NULL,
  `branch_code` VARCHAR(30) NOT NULL,
  `address` TEXT DEFAULT NULL,
  `contact_number` VARCHAR(30) DEFAULT NULL,
  `manager_name` VARCHAR(120) DEFAULT NULL,
  `monthly_target` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_branches_code` (`branch_code`),
  KEY `idx_branches_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` INT UNSIGNED NOT NULL,
  `branch_id` INT UNSIGNED DEFAULT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `username` VARCHAR(60) NOT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `status` ENUM('active','inactive','locked') NOT NULL DEFAULT 'active',
  `last_login_at` DATETIME DEFAULT NULL,
  `password_reset_token` VARCHAR(128) DEFAULT NULL,
  `password_reset_expires` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role_id`),
  KEY `idx_users_branch` (`branch_id`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
  CONSTRAINT `fk_users_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_permissions` (
  `user_id` INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  `allowed` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`user_id`, `permission_id`),
  CONSTRAINT `fk_up_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_up_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(60) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `success` TINYINT(1) NOT NULL DEFAULT 0,
  `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_attempts_user_time` (`username`, `attempted_at`),
  KEY `idx_login_attempts_ip_time` (`ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `branch_id` INT UNSIGNED DEFAULT NULL,
  `module` VARCHAR(60) NOT NULL,
  `action` VARCHAR(60) NOT NULL,
  `entity_type` VARCHAR(60) DEFAULT NULL,
  `entity_id` BIGINT UNSIGNED DEFAULT NULL,
  `description` TEXT NOT NULL,
  `old_values` JSON DEFAULT NULL,
  `new_values` JSON DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_user` (`user_id`),
  KEY `idx_activity_module` (`module`, `created_at`),
  KEY `idx_activity_entity` (`entity_type`, `entity_id`),
  CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 2. SALESPERSONS & BRANCH TARGETS
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `salespersons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `employee_name` VARCHAR(120) NOT NULL,
  `employee_code` VARCHAR(30) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `branch_id` INT UNSIGNED DEFAULT NULL,
  `joining_date` DATE DEFAULT NULL,
  `commission_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_salesperson_code` (`employee_code`),
  KEY `idx_salesperson_branch` (`branch_id`),
  CONSTRAINT `fk_sp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sp_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `branch_targets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `branch_id` INT UNSIGNED NOT NULL,
  `target_year` SMALLINT UNSIGNED NOT NULL,
  `target_month` TINYINT UNSIGNED NOT NULL,
  `target_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_branch_target_period` (`branch_id`, `target_year`, `target_month`),
  CONSTRAINT `fk_bt_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bt_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 3. CUSTOMERS & NOTES
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `customers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_code` VARCHAR(30) NOT NULL,
  `customer_name` VARCHAR(150) NOT NULL,
  `mobile_number` VARCHAR(30) NOT NULL,
  `alternate_phone` VARCHAR(30) DEFAULT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `date_of_birth` DATE DEFAULT NULL,
  `gender` ENUM('male','female','other','') DEFAULT '',
  `branch_id` INT UNSIGNED DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `status` ENUM('active','archived') NOT NULL DEFAULT 'active',
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_customers_code` (`customer_code`),
  KEY `idx_customers_mobile` (`mobile_number`),
  KEY `idx_customers_name` (`customer_name`),
  KEY `idx_customers_dob` (`date_of_birth`),
  KEY `idx_customers_status` (`status`),
  CONSTRAINT `fk_cust_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cust_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_notes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `order_id` BIGINT UNSIGNED DEFAULT NULL,
  `note_type` ENUM('general','follow_up','payment_reminder','delivery','marketing') NOT NULL DEFAULT 'general',
  `channel` ENUM('internal','whatsapp','phone','email','in_person') NOT NULL DEFAULT 'internal',
  `note` TEXT NOT NULL,
  `follow_up_date` DATE DEFAULT NULL,
  `is_completed` TINYINT(1) NOT NULL DEFAULT 0,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cn_customer` (`customer_id`),
  KEY `idx_cn_followup` (`follow_up_date`, `is_completed`),
  CONSTRAINT `fk_cn_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cn_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 4. CATALOGUE, SUPPLIERS & INVENTORY
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `product_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pc_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `brands` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_name` VARCHAR(100) NOT NULL,
  `brand_type` ENUM('frame','lens','sunglass','contact_lens','other') NOT NULL DEFAULT 'frame',
  `description` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_brand_name_type` (`brand_name`, `brand_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `suppliers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `supplier_name` VARCHAR(150) NOT NULL,
  `contact_person` VARCHAR(120) DEFAULT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `whatsapp_number` VARCHAR(30) DEFAULT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `gst_number` VARCHAR(40) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_suppliers_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_name` VARCHAR(180) NOT NULL,
  `sku` VARCHAR(60) NOT NULL,
  `product_code` VARCHAR(60) DEFAULT NULL,
  `category_id` INT UNSIGNED DEFAULT NULL,
  `brand_id` INT UNSIGNED DEFAULT NULL,
  `model_number` VARCHAR(100) DEFAULT NULL,
  `purchase_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `selling_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `stock_quantity` INT NOT NULL DEFAULT 0,
  `minimum_stock` INT NOT NULL DEFAULT 5,
  `description` TEXT DEFAULT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_sku` (`sku`),
  KEY `idx_products_code` (`product_code`),
  KEY `idx_products_category` (`category_id`),
  KEY `idx_products_brand` (`brand_id`),
  CONSTRAINT `fk_prod_cat` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_prod_brand` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `branch_stock` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `branch_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `quantity` INT NOT NULL DEFAULT 0,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_branch_product` (`branch_id`, `product_id`),
  CONSTRAINT `fk_bs_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bs_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `purchases` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `purchase_number` VARCHAR(40) NOT NULL,
  `supplier_id` INT UNSIGNED NOT NULL,
  `branch_id` INT UNSIGNED NOT NULL,
  `purchase_date` DATE NOT NULL,
  `invoice_number` VARCHAR(60) DEFAULT NULL,
  `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `notes` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_purchase_number` (`purchase_number`),
  CONSTRAINT `fk_pur_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `fk_pur_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `fk_pur_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `purchase_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `purchase_id` BIGINT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `quantity` INT NOT NULL,
  `unit_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `line_total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_pi_purchase` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pi_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stock_movements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `branch_id` INT UNSIGNED DEFAULT NULL,
  `movement_type` ENUM('purchase','sale','sale_cancel','adjustment_in','adjustment_out','transfer_in','transfer_out') NOT NULL,
  `quantity_change` INT NOT NULL,
  `balance_after` INT NOT NULL DEFAULT 0,
  `reference_type` VARCHAR(50) DEFAULT NULL,
  `reference_id` BIGINT UNSIGNED DEFAULT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sm_product` (`product_id`, `created_at`),
  KEY `idx_sm_branch` (`branch_id`),
  CONSTRAINT `fk_sm_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `fk_sm_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sm_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 5. ORDERS, PRESCRIPTIONS, PAYMENTS & DELIVERIES
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `order_types` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type_name` VARCHAR(80) NOT NULL,
  `type_code` VARCHAR(40) NOT NULL,
  `requires_prescription` TINYINT(1) NOT NULL DEFAULT 0,
  `is_system` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ot_code` (`type_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payment_methods` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `method_name` VARCHAR(60) NOT NULL,
  `method_code` VARCHAR(40) NOT NULL,
  `report_bucket` ENUM('cash','card','gpay','other') NOT NULL DEFAULT 'other',
  `is_system` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pm_code` (`method_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(40) NOT NULL,
  `order_date` DATE NOT NULL,
  `customer_id` INT UNSIGNED NOT NULL,
  `branch_id` INT UNSIGNED NOT NULL,
  `salesperson_id` INT UNSIGNED DEFAULT NULL,
  `order_type_id` INT UNSIGNED NOT NULL,
  `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `adjustment_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `expected_delivery_date` DATE DEFAULT NULL,
  `delivered_date` DATE DEFAULT NULL,
  `order_status` ENUM('new','confirmed','processing','ready_for_delivery','partially_delivered','delivered','cancelled') NOT NULL DEFAULT 'new',
  `delivery_status` ENUM('pending','ready','partially_delivered','delivered','cancelled') NOT NULL DEFAULT 'pending',
  `notes` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `updated_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_number` (`order_number`),
  KEY `idx_orders_date` (`order_date`),
  KEY `idx_orders_customer` (`customer_id`),
  KEY `idx_orders_branch` (`branch_id`),
  KEY `idx_orders_salesperson` (`salesperson_id`),
  KEY `idx_orders_type` (`order_type_id`),
  KEY `idx_orders_status` (`order_status`, `delivery_status`),
  CONSTRAINT `fk_ord_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `fk_ord_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `fk_ord_sp` FOREIGN KEY (`salesperson_id`) REFERENCES `salespersons` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ord_type` FOREIGN KEY (`order_type_id`) REFERENCES `order_types` (`id`),
  CONSTRAINT `fk_ord_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED DEFAULT NULL,
  `item_name` VARCHAR(180) NOT NULL,
  `frame_details` VARCHAR(180) DEFAULT NULL,
  `lens_details` VARCHAR(180) DEFAULT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `unit_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `discount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `line_total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `delivered_qty` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_oi_order` (`order_id`),
  CONSTRAINT `fk_oi_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_oi_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `prescriptions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `customer_id` INT UNSIGNED NOT NULL,
  `re_sph` VARCHAR(20) DEFAULT NULL,
  `re_cyl` VARCHAR(20) DEFAULT NULL,
  `re_axis` VARCHAR(20) DEFAULT NULL,
  `re_add` VARCHAR(20) DEFAULT NULL,
  `le_sph` VARCHAR(20) DEFAULT NULL,
  `le_cyl` VARCHAR(20) DEFAULT NULL,
  `le_axis` VARCHAR(20) DEFAULT NULL,
  `le_add` VARCHAR(20) DEFAULT NULL,
  `pd` VARCHAR(20) DEFAULT NULL,
  `lens_type` VARCHAR(100) DEFAULT NULL,
  `lens_brand` VARCHAR(100) DEFAULT NULL,
  `frame_brand` VARCHAR(100) DEFAULT NULL,
  `frame_model` VARCHAR(100) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rx_order` (`order_id`),
  KEY `idx_rx_customer` (`customer_id`),
  CONSTRAINT `fk_rx_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rx_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payment_number` VARCHAR(40) NOT NULL,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `customer_id` INT UNSIGNED NOT NULL,
  `branch_id` INT UNSIGNED NOT NULL,
  `payment_date` DATE NOT NULL,
  `payment_stage` ENUM('first_advance','secondary_advance','additional_advance','balance_payment','reversal','adjustment') NOT NULL,
  `payment_method_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `transaction_ref` VARCHAR(100) DEFAULT NULL,
  `received_by` INT UNSIGNED DEFAULT NULL,
  `parent_payment_id` BIGINT UNSIGNED DEFAULT NULL,
  `is_reversed` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('completed','reversed','void') NOT NULL DEFAULT 'completed',
  `notes` VARCHAR(255) DEFAULT NULL,
  `idempotency_key` VARCHAR(64) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payments_number` (`payment_number`),
  UNIQUE KEY `uq_payments_idempotency` (`idempotency_key`),
  KEY `idx_pay_order` (`order_id`),
  KEY `idx_pay_date` (`payment_date`),
  KEY `idx_pay_stage` (`payment_stage`),
  KEY `idx_pay_branch` (`branch_id`),
  KEY `idx_pay_method` (`payment_method_id`),
  CONSTRAINT `fk_pay_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `fk_pay_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `fk_pay_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `fk_pay_method` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`id`),
  CONSTRAINT `fk_pay_user` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pay_parent` FOREIGN KEY (`parent_payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `deliveries` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `delivery_number` VARCHAR(40) NOT NULL,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `branch_id` INT UNSIGNED NOT NULL,
  `delivery_date` DATE NOT NULL,
  `delivery_type` ENUM('partial','full') NOT NULL DEFAULT 'full',
  `balance_paid_now` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `payment_id` BIGINT UNSIGNED DEFAULT NULL,
  `delivered_by` INT UNSIGNED DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_del_number` (`delivery_number`),
  KEY `idx_del_order` (`order_id`),
  KEY `idx_del_date` (`delivery_date`),
  CONSTRAINT `fk_del_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `fk_del_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `fk_del_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_del_user` FOREIGN KEY (`delivered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 6. EXPENSES
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `expense_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_name` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ec_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `expenses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `expense_number` VARCHAR(40) NOT NULL,
  `expense_date` DATE NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `payment_method_id` INT UNSIGNED NOT NULL,
  `branch_id` INT UNSIGNED NOT NULL,
  `paid_by` VARCHAR(120) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `attachment_path` VARCHAR(255) DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_exp_number` (`expense_number`),
  KEY `idx_exp_date` (`expense_date`),
  KEY `idx_exp_branch` (`branch_id`),
  CONSTRAINT `fk_exp_cat` FOREIGN KEY (`category_id`) REFERENCES `expense_categories` (`id`),
  CONSTRAINT `fk_exp_pm` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`id`),
  CONSTRAINT `fk_exp_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `fk_exp_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 7. MARKETING, WHATSAPP TEMPLATES & SETTINGS
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `whatsapp_templates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `template_key` VARCHAR(60) NOT NULL,
  `template_name` VARCHAR(120) NOT NULL,
  `message_body` TEXT NOT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wt_key` (`template_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `marketing_campaigns` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `campaign_name` VARCHAR(150) NOT NULL,
  `segment_type` VARCHAR(60) NOT NULL,
  `template_id` INT UNSIGNED DEFAULT NULL,
  `message_preview` TEXT DEFAULT NULL,
  `target_count` INT NOT NULL DEFAULT 0,
  `status` ENUM('draft','active','completed') NOT NULL DEFAULT 'draft',
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_mc_tpl` FOREIGN KEY (`template_id`) REFERENCES `whatsapp_templates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_mc_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` VARCHAR(80) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 8. ESSENTIAL SYSTEM SEED DATA (NO DUMMY TRANSACTIONS)
-- ---------------------------------------------------------------------------

INSERT INTO `roles` (`id`, `name`, `slug`, `description`, `is_system`) VALUES
(1, 'Super Admin', 'super_admin', 'Full unrestricted access to all modules and system settings', 1),
(2, 'Admin', 'admin', 'Manage operational modules, masters, orders, and reports', 1),
(3, 'Branch Manager', 'branch_manager', 'Manage branch operations, deliveries, targets, and branch reports', 1),
(4, 'Salesperson', 'salesperson', 'Create orders, manage customers, and record initial advances', 1),
(5, 'Accountant', 'accountant', 'Manage payments, financial reports, expenses, and ledgers', 1),
(6, 'Staff', 'staff', 'Basic operational access for deliveries and customer lookup', 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `permissions` (`module`, `code`, `name`) VALUES
('dashboard', 'dashboard.view', 'View CRM Dashboard'),
('customers', 'customers.view', 'View Customers'),
('customers', 'customers.create', 'Create Customers'),
('customers', 'customers.edit', 'Edit Customers'),
('customers', 'customers.archive', 'Archive Customers'),
('orders', 'orders.view', 'View Orders'),
('orders', 'orders.create', 'Create Orders'),
('orders', 'orders.edit', 'Edit Orders'),
('orders', 'orders.cancel', 'Cancel Orders'),
('payments', 'payments.view', 'View Payments'),
('payments', 'payments.create', 'Record Payments'),
('payments', 'payments.reverse', 'Reverse or Adjust Payments'),
('deliveries', 'deliveries.view', 'View Deliveries'),
('deliveries', 'deliveries.manage', 'Process Deliveries'),
('reports', 'reports.view', 'View Reports'),
('reports', 'reports.export', 'Export Reports'),
('branches', 'branches.tracker', 'View Branch Tracker'),
('branches', 'branches.targets', 'Manage Branch Targets'),
('inventory', 'inventory.view', 'View Inventory'),
('inventory', 'inventory.manage', 'Manage Stock & Purchases'),
('expenses', 'expenses.view', 'View Expenses'),
('expenses', 'expenses.create', 'Create Expenses'),
('expenses', 'expenses.edit', 'Edit Expenses'),
('marketing', 'marketing.view', 'View Marketing Module'),
('marketing', 'marketing.manage', 'Manage Campaigns & Follow-ups'),
('master', 'master.manage', 'Manage Master Data'),
('settings', 'settings.general', 'Manage General Settings'),
('settings', 'settings.users', 'Manage Users & Permissions'),
('settings', 'settings.audit', 'View Activity Logs')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Grant all permissions to Super Admin (role_id = 1)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 1, `id` FROM `permissions`;

-- Grant operational permissions to Admin (role_id = 2)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 2, `id` FROM `permissions` WHERE `code` NOT IN ('settings.users');

-- Branch Manager (role_id = 3)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 3, `id` FROM `permissions` WHERE `code` IN (
  'dashboard.view','customers.view','customers.create','customers.edit',
  'orders.view','orders.create','orders.edit','payments.view','payments.create',
  'deliveries.view','deliveries.manage','reports.view','reports.export',
  'branches.tracker','inventory.view','expenses.view','expenses.create','marketing.view'
);

-- Salesperson (role_id = 4)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 4, `id` FROM `permissions` WHERE `code` IN (
  'dashboard.view','customers.view','customers.create','customers.edit',
  'orders.view','orders.create','payments.view','payments.create',
  'deliveries.view','inventory.view','marketing.view'
);

-- Accountant (role_id = 5)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 5, `id` FROM `permissions` WHERE `code` IN (
  'dashboard.view','customers.view','orders.view','payments.view','payments.create',
  'payments.reverse','reports.view','reports.export','branches.tracker',
  'expenses.view','expenses.create','expenses.edit'
);

-- Staff (role_id = 6)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 6, `id` FROM `permissions` WHERE `code` IN (
  'dashboard.view','customers.view','orders.view','deliveries.view','deliveries.manage','inventory.view'
);

INSERT INTO `branches` (`id`, `branch_name`, `branch_code`, `address`, `contact_number`, `manager_name`, `monthly_target`, `status`) VALUES
(1, 'Main Branch', 'MAIN', 'VISION Plus Optics — Main Showroom', '', '', 0.00, 'active')
ON DUPLICATE KEY UPDATE `branch_name` = VALUES(`branch_name`);

-- Default Super Admin: username = admin, password = Admin@123
INSERT INTO `users` (`id`, `role_id`, `branch_id`, `full_name`, `username`, `email`, `password_hash`, `status`) VALUES
(1, 1, 1, 'System Administrator', 'admin', 'admin@visionplusoptics.local', '$2y$10$rahblxcT9QOQZj28KoZ3.uJ/yK0zfPeRRljJAkkb.CC1.I7nDtTUK', 'active')
ON DUPLICATE KEY UPDATE `username` = VALUES(`username`);

INSERT INTO `order_types` (`type_name`, `type_code`, `requires_prescription`, `is_system`, `status`) VALUES
('SPECS', 'SPECS', 1, 1, 'active'),
('SUNGLASS', 'SUNGLASS', 0, 1, 'active'),
('CONTACT LENS', 'CONTACT_LENS', 1, 1, 'active'),
('FRAME ONLY', 'FRAME_ONLY', 0, 1, 'active'),
('LENS ONLY', 'LENS_ONLY', 1, 1, 'active')
ON DUPLICATE KEY UPDATE `type_name` = VALUES(`type_name`);

INSERT INTO `payment_methods` (`method_name`, `method_code`, `report_bucket`, `is_system`, `status`, `sort_order`) VALUES
('Cash', 'CASH', 'cash', 1, 'active', 1),
('Card', 'CARD', 'card', 1, 'active', 2),
('GPay', 'GPAY', 'gpay', 1, 'active', 3),
('Other UPI', 'UPI', 'other', 0, 'active', 4),
('Bank Transfer', 'BANK_TRANSFER', 'other', 0, 'active', 5)
ON DUPLICATE KEY UPDATE `method_name` = VALUES(`method_name`);

INSERT INTO `product_categories` (`category_name`, `slug`) VALUES
('Spectacles', 'spectacles'),
('Frames', 'frames'),
('Sunglasses', 'sunglasses'),
('Contact Lenses', 'contact-lenses'),
('Optical Lenses', 'optical-lenses'),
('Accessories', 'accessories'),
('Other Products', 'other-products')
ON DUPLICATE KEY UPDATE `category_name` = VALUES(`category_name`);

INSERT INTO `expense_categories` (`category_name`) VALUES
('Rent'),
('Electricity'),
('Salary'),
('Purchase'),
('Transport'),
('Maintenance'),
('Other Expenses')
ON DUPLICATE KEY UPDATE `category_name` = VALUES(`category_name`);

INSERT INTO `whatsapp_templates` (`template_key`, `template_name`, `message_body`) VALUES
('order_update', 'Order Confirmation & Update', 'Hello {customer_name}, thank you for choosing VISION Plus Optics! Your order {order_number} (Total: {total_amount}, Balance: {balance}) is currently {status}.'),
('order_ready', 'Order Ready for Delivery', 'Hello {customer_name}, great news! Your order {order_number} at VISION Plus Optics is ready for pickup/delivery. Pending balance: {balance}.'),
('payment_reminder', 'Payment Reminder', 'Hello {customer_name}, gentle reminder from VISION Plus Optics regarding order {order_number}. Outstanding balance is {balance}. Please reach out if you need any assistance.'),
('thank_you', 'Thank You Message', 'Hello {customer_name}, thank you for visiting VISION Plus Optics and collecting your order {order_number}. We hope you enjoy your eyewear!')
ON DUPLICATE KEY UPDATE `template_name` = VALUES(`template_name`);

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('shop_name', 'VISION Plus Optics'),
('software_name', 'VisionDesk'),
('shop_logo', ''),
('shop_address', ''),
('shop_phone', ''),
('whatsapp_country_code', '91'),
('currency_symbol', '₹'),
('date_format', 'd-m-Y'),
('timezone', 'Asia/Kolkata'),
('financial_year', '2026-27'),
('order_prefix', 'VP-ORD-'),
('invoice_prefix', 'VP-INV-'),
('allow_partial_delivery', '1'),
('require_full_payment_on_delivery', '0')
ON DUPLICATE KEY UPDATE `setting_key` = VALUES(`setting_key`);

SET FOREIGN_KEY_CHECKS = 1;
