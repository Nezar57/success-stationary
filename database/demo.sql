-- Local demo only. Import into a fresh database.
CREATE DATABASE success_stationary_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE success_stationary_demo;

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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bundles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(160) NOT NULL,
  `description` text NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `items` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`items`)),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `item_name` varchar(200) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `points_used` int(11) NOT NULL DEFAULT 0,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `points_earned` int(11) NOT NULL DEFAULT 0,
  `status` enum('paid','processing','shipped','out_for_delivery','completed','cancelled') NOT NULL DEFAULT 'paid',
  `shipping_name` varchar(160) NOT NULL,
  `shipping_addr` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `education_level` enum('Foundation','Diploma','Degree','Postgraduate','All Levels') NOT NULL DEFAULT 'All Levels',
  `subject` varchar(80) NOT NULL DEFAULT 'General',
  `brand` varchar(80) NOT NULL DEFAULT 'Generic',
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `category` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ratings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `title` varchar(160) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `verified` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `ratings_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ratings_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `email` varchar(160) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','customer') NOT NULL DEFAULT 'customer',
  `phone` varchar(30) DEFAULT NULL,
  `university` varchar(160) DEFAULT NULL,
  `loyalty_points` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;



/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (1,'Object-Oriented Programming','Comprehensive single & multivariable calculus textbook with worked examples and practice problems.',40.00,'Degree','Programming','Generic',40,'assets/uploads/products/product_1781007743_18b3e034.jpg','2026-06-01 06:17:09','Textbooks');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (2,'Fundamentals of Electric Circuits','Core circuit analysis textbook covering DC/AC, op-amps and Laplace transforms.',175.00,'Degree','Engineering','McGraw-Hill',32,'assets/uploads/products/product_1781007781_b642561c.jpg','2026-06-01 06:17:09','Textbooks');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (3,'Introduction to Algorithms','The definitive CLRS reference on algorithms and data structures.',220.00,'Degree','Computer Science','MIT Press',25,'assets/uploads/products/product_1781007821_ee94e76b.jpg','2026-06-01 06:17:09','Textbooks');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (4,'Principles of Economics','Micro and macroeconomics fundamentals with real-world case studies.',160.00,'Degree','Business','Cengage',38,'assets/uploads/products/product_1781007857_56fa1d99.jpg','2026-06-01 06:17:09','Textbooks');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (5,'Gray\'s Anatomy for Students','Student-focused human anatomy atlas with clinical correlations.',245.50,'Degree','Medicine','Elsevier',18,'assets/uploads/products/product_1781007909_f741aedb.jpg','2026-06-01 06:17:09','Textbooks');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (6,'Organic Chemistry','Mechanistic approach to organic chemistry with reaction maps.',210.00,'Degree','Medicine','Wiley',22,'assets/uploads/products/product_1781007976_53933b16.jpg','2026-06-01 06:17:09','Textbooks');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (7,'Business Law Today','Legal environment of business with contemporary Malaysian and global cases.',155.00,'Degree','Law','Cengage',30,'assets/uploads/products/product_1781008018_b83eec83.jpg','2026-06-01 06:17:09','Textbooks');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (8,'Engineering Mechanics: Statics','Foundational statics text with free-body diagram methodology.',168.00,'Diploma','Engineering','Pearson',44,'assets/uploads/products/product_1781008085_660190cc.jpg','2026-06-01 06:17:09','Textbooks');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (9,'Database System Concepts','Relational models, SQL, transactions and storage architecture.',198.00,'Degree','Computer Science','McGraw-Hill',27,'assets/uploads/products/product_1781008132_ee23b9a2.jpg','2026-06-01 06:17:09','Textbooks');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (10,'Financial Accounting','Introductory accounting cycle, statements and reporting standards.',142.00,'Diploma','Business','Wiley',36,'assets/uploads/products/product_1781008174_7c1e8c8a.jpg','2026-06-01 06:17:09','Textbooks');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (11,'Pen Pack (Pack of 5)','Blue pen pack',8.90,'All Levels','General','Campap',199,'assets/uploads/products/product_1781008274_1d6c61dd.png','2026-06-01 06:17:09','Stationery');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (12,'Scientific Calculator FX-570','570-function programmable scientific calculator, exam-approved.',79.90,'All Levels','General','Casio',119,'assets/uploads/products/product_1781008334_95073e12.jpg','2026-06-01 06:17:09','Stationery');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (13,'Gel Pen Set (12 Colours)','Smooth-flow 0.5mm gel pens in vibrant assorted colours.',18.50,'All Levels','General','Pilot',179,'assets/uploads/products/product_1781008714_c102a475.jpg','2026-06-01 06:17:09','Stationery');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (14,'Highlighter Pack (6 Colours)','Quick-dry pastel highlighters with chisel tips.',14.00,'All Levels','General','Stabilo',160,'assets/uploads/products/product_1781008800_3d0b49b7.jpg','2026-06-01 06:17:09','Stationery');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (15,'Mechanical Pencil 0.5mm','Ergonomic grip mechanical pencil with cushioned lead.',9.90,'All Levels','General','Pentel',220,'assets/uploads/products/product_1781009018_c695e30d.jpg','2026-06-01 06:17:09','Stationery');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (16,'Engineering Drawing Set','Precision compass, dividers, set squares and protractor kit.',45.00,'Diploma','Engineering','Staedtler',59,'assets/uploads/products/product_1781008976_94785a36.jpg','2026-06-01 06:17:09','Stationery');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (17,'Sticky Notes Multipack','Assorted sizes of repositionable sticky notes, 500 sheets.',16.90,'All Levels','General','3M',139,'assets/uploads/products/product_1781008930_4db4ba0e.jpg','2026-06-01 06:17:09','Stationery');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (18,'Document File Organizer','13-pocket expanding file folder with elastic closure.',22.00,'All Levels','General','CBE',95,'assets/uploads/products/product_1781008751_53f981c8.jpg','2026-06-01 06:17:09','Stationery');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (19,'Whiteboard Marker Set','Low-odour dry-erase markers, pack of green color',13.50,'All Levels','General','Faber-Castell',130,'assets/uploads/products/product_1781008876_ab999128.jpg','2026-06-01 06:17:09','Stationery');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (20,'Paper Pad','A4 engineering graph pad, 1mm grid, 100 sheets.',11.90,'All Levels','General','Generic',169,'assets/uploads/products/product_1781008634_7acfbf36.jpg','2026-06-01 06:17:09','Stationery');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (21,'USB Flash Drive 64GB','High-speed USB 3.2 flash drive for assignments and backups.',39.90,'All Levels','Computer Science','SanDisk',150,'assets/uploads/products/product_1781008545_3d76fece.jpg','2026-06-01 06:17:09','Electronics');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (22,'Wireless Mouse','Silent-click 2.4GHz wireless mouse with 18-month battery.',49.90,'All Levels','Computer Science','Logitech',110,'assets/uploads/products/product_1781008510_e9a47b71.png','2026-06-01 06:17:09','Electronics');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (23,'Laptop Stand Adjustable','Aluminium ergonomic laptop riser, foldable and portable.',69.00,'All Levels','General','Space',70,'assets/uploads/products/product_1781008470_295721c8.jpg','2026-06-01 06:17:09','Electronics');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (24,'Noise-Cancelling Headphones','Over-ear ANC headphones, 30-hour battery, study-focused.',299.00,'All Levels','General','Sony',39,'assets/uploads/products/product_1781008396_f9abe8a8.jpg','2026-06-01 06:17:09','Electronics');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (25,'UNGREEN Power Bank 20000mAh','Fast-charge USB-C power bank with dual output.',89.90,'All Levels','General','Xiaomi',83,'assets/uploads/products/product_1781007552_7518a1dd.jpg','2026-06-01 06:17:09','Electronics');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (26,'Lab Coat (White, Medium)','100% cotton long-sleeve laboratory coat with chest pocket.',55.00,'Degree','Medicine','Generic',90,'assets/uploads/products/product_1781007508_11658045.jpg','2026-06-01 06:17:09','Lab & Safety');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (27,'Safety Goggles','Anti-fog impact-resistant lab safety goggles, ANSI rated.',18.00,'Diploma','Engineering','3M',139,'assets/uploads/products/product_1781007466_c18e83e6.jpg','2026-06-01 06:17:09','Lab & Safety');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (28,'Sketchbook A4','Acid-free heavyweight sketch paper, hardcover, 120 sheets.',32.00,'All Levels','Arts','Strathmore',75,'assets/uploads/products/product_1781007421_83c126d3.jpg','2026-06-01 06:17:09','Art Supplies');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (29,'Watercolor Paint Set','24-shade artist-grade watercolour pan set with brush.',58.00,'All Levels','Arts','Faber-Castell',53,'assets/uploads/products/product_1781007367_5b235eb3.jpg','2026-06-01 06:17:09','Art Supplies');
INSERT INTO `products` (`id`, `name`, `description`, `price`, `education_level`, `subject`, `brand`, `stock_quantity`, `image`, `created_at`, `category`) VALUES (30,'Backpack with Laptop Compartment','Water-resistant 25L backpack fitting up to 15.6\" laptops, USB port.',129.00,'All Levels','General','Targus',54,'assets/uploads/products/product_1781007284_27f05733.jpg','2026-06-01 06:17:09','Bags & Accessories');

INSERT INTO `bundles` (`id`, `name`, `description`, `price`, `image`, `created_at`, `items`) VALUES (1,'Engineering Student Bundle','Everything a first-year engineering student needs: Statics textbook, drawing set, scientific calculator, safety goggles and a graph paper pad — at a bundled discount.',289.00,'','2026-06-01 06:17:09','[{\"product_id\":8,\"qty\":1},{\"product_id\":16,\"qty\":1},{\"product_id\":12,\"qty\":1},{\"product_id\":27,\"qty\":1},{\"product_id\":20,\"qty\":1}]');
INSERT INTO `bundles` (`id`, `name`, `description`, `price`, `image`, `created_at`, `items`) VALUES (2,'Computer Science Starter Pack','Kick-start your CS degree with the CLRS algorithms text, a 64GB flash drive, a wireless mouse and a spiral notebook pack.',319.00,'','2026-06-01 06:17:09','[{\"product_id\":3,\"qty\":1},{\"product_id\":21,\"qty\":1},{\"product_id\":22,\"qty\":1},{\"product_id\":11,\"qty\":1}]');
INSERT INTO `bundles` (`id`, `name`, `description`, `price`, `image`, `created_at`, `items`) VALUES (3,'Medical Student Essentials','Gray\'s Anatomy, Organic Chemistry, a cotton lab coat and a highlighter pack for the demanding medical curriculum.',529.00,'','2026-06-01 06:17:09','[{\"product_id\":5,\"qty\":1},{\"product_id\":6,\"qty\":1},{\"product_id\":26,\"qty\":1},{\"product_id\":14,\"qty\":1}]');
INSERT INTO `bundles` (`id`, `name`, `description`, `price`, `image`, `created_at`, `items`) VALUES (4,'Business Scholar Kit','Principles of Economics, Financial Accounting, an expanding document organizer and a gel pen set for business undergraduates.',329.00,'','2026-06-01 06:17:09','[{\"product_id\":4,\"qty\":1},{\"product_id\":10,\"qty\":1},{\"product_id\":18,\"qty\":1},{\"product_id\":13,\"qty\":1}]');
INSERT INTO `bundles` (`id`, `name`, `description`, `price`, `image`, `created_at`, `items`) VALUES (5,'Freshman Survival Kit','Start campus life right: laptop backpack, notebook pack, gel pens, sticky notes and a 20000mAh power bank.',239.00,'','2026-06-01 06:17:09','[{\"product_id\":30,\"qty\":1},{\"product_id\":11,\"qty\":1},{\"product_id\":13,\"qty\":1},{\"product_id\":17,\"qty\":1},{\"product_id\":25,\"qty\":1}]');
INSERT INTO `bundles` (`id`, `name`, `description`, `price`, `image`, `created_at`, `items`) VALUES (6,'New year','New year bundle',214.99,'','2026-06-03 03:47:02','[{\"product_id\":20,\"qty\":1},{\"product_id\":24,\"qty\":1},{\"product_id\":16,\"qty\":1},{\"product_id\":6,\"qty\":1}]');
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


INSERT INTO users (name,email,password,role,loyalty_points) VALUES
('Demo Admin','admin@example.test','$2y$12$zQlNe6b/S7Odo7ayCManKuDxaAKGdAlAYvTCh59IAR0CjMKzqzp1a','admin',0),
('Demo Student','student@example.test','$2y$12$zQlNe6b/S7Odo7ayCManKuDxaAKGdAlAYvTCh59IAR0CjMKzqzp1a','customer',100);
