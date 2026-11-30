-- VisionDesk Development Sample Data (Tamil Nadu / Chennai)
-- Branch: Main Branch ONLY (No extra branches added)

USE `visiondesk_db`;

-- Update Main Branch to Chennai Showroom details
UPDATE `branches`
SET `branch_name` = 'Main Branch',
    `branch_code` = 'MAIN',
    `address` = '124, Anna Salai, T. Nagar, Chennai, Tamil Nadu 600017',
    `contact_number` = '044-28154422',
    `manager_name` = 'Muruganandam S',
    `monthly_target` = 350000.00
WHERE `id` = 1;

UPDATE `settings` SET `setting_value` = '124, Anna Salai, T. Nagar, Chennai, Tamil Nadu 600017' WHERE `setting_key` = 'shop_address';
UPDATE `settings` SET `setting_value` = '044-28154422' WHERE `setting_key` = 'shop_phone';

-- Salespersons (Main Branch only)
INSERT IGNORE INTO `salespersons` (`id`, `employee_name`, `employee_code`, `phone`, `branch_id`, `joining_date`, `commission_percent`, `status`) VALUES
(1, 'Karthik Subramanian', 'SP-001', '9840112233', 1, '2024-06-01', 2.50, 'active'),
(2, 'Priya Natarajan', 'SP-002', '9840223344', 1, '2024-09-15', 2.50, 'active'),
(3, 'Senthil Kumar', 'SP-003', '9840334455', 1, '2025-01-10', 2.00, 'active');

-- Optical Brands
INSERT IGNORE INTO `brands` (`id`, `brand_name`, `brand_type`, `description`, `status`) VALUES
(1, 'Titan Eye+', 'frame', 'Titan optical frames', 'active'),
(2, 'Ray-Ban', 'sunglass', 'Premium sunglasses and frames', 'active'),
(3, 'Essilor Crizal', 'lens', 'Anti-glare and blue-cut lenses', 'active'),
(4, 'Bausch & Lomb', 'contact_lens', 'Soft daily & monthly contact lenses', 'active'),
(5, 'Fastrack', 'frame', 'Youth optical frames', 'active'),
(6, 'Vogue', 'frame', 'Designer eyewear frames', 'active');

-- Suppliers (Chennai)
INSERT IGNORE INTO `suppliers` (`id`, `supplier_name`, `contact_person`, `phone`, `whatsapp_number`, `email`, `address`, `status`) VALUES
(1, 'Chennai Optical Distributors', 'Sundararajan V', '9841055667', '9841055667', 'sales@chennaioptical.in', 'Parrys Corner, George Town, Chennai, TN 600001', 'active'),
(2, 'Madras Lens House', 'Arunachalam P', '9840977889', '9840977889', 'orders@madraslens.in', 'Usman Road, T. Nagar, Chennai, TN 600017', 'active');

-- Products
INSERT IGNORE INTO `products` (`id`, `product_name`, `sku`, `product_code`, `category_id`, `brand_id`, `model_number`, `purchase_price`, `selling_price`, `stock_quantity`, `minimum_stock`, `status`) VALUES
(1, 'Titan Full Rim Titanium Frame', 'TIT-FR-101', 'FR101', 2, 1, 'TE-4021', 1800.00, 3200.00, 18, 5, 'active'),
(2, 'Fastrack Wayfarer Frame', 'FAS-FR-204', 'FR204', 2, 5, 'FT-8812', 950.00, 1850.00, 24, 6, 'active'),
(3, 'Ray-Ban Aviator Polarized', 'RAY-SG-301', 'SG301', 3, 2, 'RB-3025', 4200.00, 7490.00, 8, 3, 'active'),
(4, 'Essilor Crizal Prevencia Blue Cut', 'ESS-LN-401', 'LN401', 5, 3, 'CRZ-PRV', 1600.00, 3400.00, 30, 8, 'active'),
(5, 'Bausch & Lomb SofLens 59 (6 Pack)', 'BAL-CL-501', 'CL501', 4, 4, 'SL-59', 750.00, 1350.00, 14, 5, 'active'),
(6, 'Vogue Cat-Eye Optical Frame', 'VOG-FR-602', 'FR602', 2, 6, 'VO-5310', 2200.00, 4100.00, 4, 5, 'active');

-- Customers (Tamil Nadu / Chennai)
INSERT IGNORE INTO `customers` (`id`, `customer_code`, `customer_name`, `mobile_number`, `alternate_phone`, `email`, `address`, `date_of_birth`, `gender`, `branch_id`, `notes`, `status`) VALUES
(1, 'CUST-2611-0001', 'Aravind Krishnan', '9840123456', '', 'aravind.k@example.in', '22, 2nd Main Road, Anna Nagar, Chennai, TN', '1991-11-18', 'male', 1, 'Prefers lightweight rimless frames', 'active'),
(2, 'CUST-2611-0002', 'Divya Balasubramanian', '9840654321', '', 'divya.b@example.in', '14, Gandhi Nagar, Adyar, Chennai, TN', '1995-11-29', 'female', 1, 'Blue-cut lens user', 'active'),
(3, 'CUST-2611-0003', 'Muthukumar Sundaram', '9444112233', '', '', '8, 100 Feet Road, Velachery, Chennai, TN', '1984-05-12', 'male', 1, 'Progressive lens customer', 'active'),
(4, 'CUST-2611-0004', 'Lakshmi Narayanan', '9841223344', '9841223345', 'lakshmi.n@example.in', '45, Luz Church Road, Mylapore, Chennai, TN', '1978-08-22', 'female', 1, '', 'active'),
(5, 'CUST-2611-0005', 'Vigneshwaran Raj', '9790445566', '', '', '19, GST Road, Tambaram, Chennai, TN', '1998-03-14', 'male', 1, '', 'active'),
(6, 'CUST-2611-0006', 'Meenakshi Sundari', '9884556677', '', '', '7, Mount Poonamallee Rd, Porur, Chennai, TN', '1989-11-24', 'female', 1, 'Contact lens monthly buyer', 'active'),
(7, 'CUST-2611-0007', 'Prakashraj Venkatesh', '9840778899', '', '', '31, Habibullah Road, T. Nagar, Chennai, TN', '1986-07-09', 'male', 1, '', 'active'),
(8, 'CUST-2611-0008', 'Anitha Ramasamy', '9940889900', '', '', '12, Kalakshetra Road, Besant Nagar, Chennai, TN', '1993-09-03', 'female', 1, '', 'active');

-- Orders (spanning recent days & today for live Dashboard + Reports)
INSERT IGNORE INTO `orders` (`id`, `order_number`, `order_date`, `customer_id`, `branch_id`, `salesperson_id`, `order_type_id`, `subtotal`, `discount_amount`, `total_amount`, `expected_delivery_date`, `delivered_date`, `order_status`, `delivery_status`, `notes`) VALUES
(1, 'VP-ORD-2611-0001', DATE_SUB(CURDATE(), INTERVAL 6 DAY), 1, 1, 1, 1, 6600.00, 200.00, 6400.00, DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'delivered', 'delivered', 'Titan frame + Crizal Prevencia'),
(2, 'VP-ORD-2611-0002', DATE_SUB(CURDATE(), INTERVAL 4 DAY), 2, 1, 2, 1, 5250.00, 0.00, 5250.00, DATE_ADD(CURDATE(), INTERVAL 1 DAY), NULL, 'ready_for_delivery', 'ready', 'Ready for pickup'),
(3, 'VP-ORD-2611-0003', DATE_SUB(CURDATE(), INTERVAL 3 DAY), 3, 1, 1, 1, 7500.00, 300.00, 7200.00, DATE_SUB(CURDATE(), INTERVAL 1 DAY), NULL, 'processing', 'pending', 'Progressive lens fitting in progress'),
(4, 'VP-ORD-2611-0004', DATE_SUB(CURDATE(), INTERVAL 2 DAY), 4, 1, 3, 2, 7490.00, 490.00, 7000.00, DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'delivered', 'delivered', 'Ray-Ban Aviator'),
(5, 'VP-ORD-2611-0005', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 5, 1, 2, 4, 1850.00, 0.00, 1850.00, CURDATE(), NULL, 'ready_for_delivery', 'ready', 'Fastrack frame only'),
(6, 'VP-ORD-2611-0006', CURDATE(), 6, 1, 2, 3, 2700.00, 100.00, 2600.00, CURDATE(), CURDATE(), 'delivered', 'delivered', '2 boxes SofLens 59'),
(7, 'VP-ORD-2611-0007', CURDATE(), 7, 1, 1, 1, 5800.00, 0.00, 5800.00, DATE_ADD(CURDATE(), INTERVAL 3 DAY), NULL, 'confirmed', 'pending', 'New specs order today'),
(8, 'VP-ORD-2611-0008', CURDATE(), 8, 1, 3, 5, 3400.00, 0.00, 3400.00, DATE_ADD(CURDATE(), INTERVAL 2 DAY), NULL, 'confirmed', 'pending', 'Essilor lens fitting in own frame');

-- Order Items
INSERT IGNORE INTO `order_items` (`id`, `order_id`, `product_id`, `item_name`, `frame_details`, `lens_details`, `quantity`, `unit_price`, `line_total`) VALUES
(1, 1, 1, 'Titan Full Rim Titanium Frame', 'TE-4021 Gunmetal', '', 1, 3200.00, 3200.00),
(2, 1, 4, 'Essilor Crizal Prevencia Blue Cut', '', 'Blue Cut SV', 1, 3400.00, 3400.00),
(3, 2, 2, 'Fastrack Wayfarer Frame', 'FT-8812 Matte Black', '', 1, 1850.00, 1850.00),
(4, 2, 4, 'Essilor Crizal Prevencia Blue Cut', '', 'Blue Cut SV', 1, 3400.00, 3400.00),
(5, 3, 6, 'Vogue Cat-Eye Optical Frame', 'VO-5310 Tortoise', 'Progressive Varilux', 1, 7500.00, 7500.00),
(6, 4, 3, 'Ray-Ban Aviator Polarized', 'RB-3025 Gold/Green', 'Polarized', 1, 7490.00, 7490.00),
(7, 5, 2, 'Fastrack Wayfarer Frame', 'FT-8812 Blue', '', 1, 1850.00, 1850.00),
(8, 6, 5, 'Bausch & Lomb SofLens 59 (6 Pack)', '', '-2.00 Power', 2, 1350.00, 2700.00),
(9, 7, 1, 'Titan Full Rim Titanium Frame', 'TE-4021 Black', 'Anti-Glare 1.6', 1, 5800.00, 5800.00),
(10, 8, 4, 'Essilor Crizal Prevencia Blue Cut', 'Customer Own Frame', 'Crizal Prevencia', 1, 3400.00, 3400.00);

-- Optical Prescriptions
INSERT IGNORE INTO `prescriptions` (`id`, `order_id`, `customer_id`, `re_sph`, `re_cyl`, `re_axis`, `re_add`, `le_sph`, `le_cyl`, `le_axis`, `le_add`, `pd`, `lens_type`, `lens_brand`, `frame_brand`) VALUES
(1, 1, 1, '-1.50', '-0.50', '90', '', '-1.75', '-0.25', '85', '', '63', 'Single Vision', 'Essilor', 'Titan Eye+'),
(2, 2, 2, '-2.25', '', '', '', '-2.00', '-0.50', '180', '', '61', 'Blue Cut', 'Essilor', 'Fastrack'),
(3, 3, 3, '+1.00', '-0.50', '90', '+2.00', '+1.25', '-0.50', '90', '+2.00', '64', 'Progressive', 'Essilor', 'Vogue'),
(4, 7, 7, '-0.75', '-0.25', '175', '', '-1.00', '', '', '', '62', 'Single Vision', 'Essilor', 'Titan Eye+');

-- Payments (First Advance, Secondary Advance, Balance Payment across Cash=1, Card=2, GPay=3)
INSERT IGNORE INTO `payments` (`id`, `payment_number`, `order_id`, `customer_id`, `branch_id`, `payment_date`, `payment_stage`, `payment_method_id`, `amount`, `received_by`, `status`, `notes`) VALUES
(1, 'PAY-2611-0001', 1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'first_advance', 3, 3000.00, 1, 'completed', 'First advance via GPay'),
(2, 'PAY-2611-0002', 1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'balance_payment', 1, 3400.00, 1, 'completed', 'Balance paid on delivery'),
(3, 'PAY-2611-0003', 2, 2, 1, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'first_advance', 2, 2000.00, 1, 'completed', 'First advance via Card'),
(4, 'PAY-2611-0004', 2, 2, 1, CURDATE(), 'secondary_advance', 3, 1500.00, 1, 'completed', 'Second advance via GPay'),
(5, 'PAY-2611-0005', 3, 3, 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'first_advance', 1, 2500.00, 1, 'completed', 'First advance Cash'),
(6, 'PAY-2611-0006', 3, 3, 1, CURDATE(), 'secondary_advance', 2, 2000.00, 1, 'completed', 'Second advance Card'),
(7, 'PAY-2611-0007', 4, 4, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'first_advance', 2, 3500.00, 1, 'completed', 'First advance Card'),
(8, 'PAY-2611-0008', 4, 4, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'balance_payment', 3, 3500.00, 1, 'completed', 'Balance GPay on delivery'),
(9, 'PAY-2611-0009', 5, 5, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'first_advance', 1, 1000.00, 1, 'completed', 'First advance Cash'),
(10, 'PAY-2611-0010', 6, 6, 1, CURDATE(), 'first_advance', 3, 1000.00, 1, 'completed', 'First advance GPay'),
(11, 'PAY-2611-0011', 6, 6, 1, CURDATE(), 'balance_payment', 1, 1600.00, 1, 'completed', 'Balance Cash on delivery'),
(12, 'PAY-2611-0012', 7, 7, 1, CURDATE(), 'first_advance', 3, 2500.00, 1, 'completed', 'First advance GPay'),
(13, 'PAY-2611-0013', 8, 8, 1, CURDATE(), 'first_advance', 1, 1500.00, 1, 'completed', 'First advance Cash');

-- Deliveries
INSERT IGNORE INTO `deliveries` (`id`, `delivery_number`, `order_id`, `branch_id`, `delivery_date`, `delivery_type`, `balance_paid_now`, `payment_id`, `delivered_by`, `notes`) VALUES
(1, 'DEL-2611-0001', 1, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'full', 3400.00, 2, 1, 'Collected in person at T. Nagar'),
(2, 'DEL-2611-0002', 4, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'full', 3500.00, 8, 1, 'Delivered with Ray-Ban case'),
(3, 'DEL-2611-0003', 6, 1, CURDATE(), 'full', 1600.00, 11, 1, 'Delivered SofLens boxes');

-- Expenses (Chennai Main Branch)
INSERT IGNORE INTO `expenses` (`id`, `expense_number`, `expense_date`, `category_id`, `description`, `amount`, `payment_method_id`, `branch_id`, `paid_by`, `notes`) VALUES
(1, 'EXP-2611-0001', DATE_SUB(CURDATE(), INTERVAL 5 DAY), 1, 'T. Nagar Showroom Monthly Rent', 28000.00, 5, 1, 'Muruganandam S', 'Bank transfer'),
(2, 'EXP-2611-0002', DATE_SUB(CURDATE(), INTERVAL 3 DAY), 2, 'TANGEDCO Electricity Bill', 4250.00, 3, 1, 'Karthik S', 'Paid via GPay'),
(3, 'EXP-2611-0003', CURDATE(), 5, 'Lens Fitting Courier Charges (Parrys)', 320.00, 1, 1, 'Senthil K', 'Cash');
