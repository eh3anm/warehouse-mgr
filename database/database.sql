CREATE DATABASE IF NOT EXISTS `warehouse_mgr`
  /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */;
USE `warehouse_mgr`;

SET NAMES utf8mb4;
SET @OLD_FOREIGN_KEY_CHECKS = @@FOREIGN_KEY_CHECKS;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------
-- Table: category
-- ------------------------------------------------------
DROP TABLE IF EXISTS `include`;
DROP TABLE IF EXISTS `order`;
DROP TABLE IF EXISTS `product`;
DROP TABLE IF EXISTS `employe`;
DROP TABLE IF EXISTS `customer`;
DROP TABLE IF EXISTS `warehouse`;
DROP TABLE IF EXISTS `category`;
DROP TABLE IF EXISTS `person`;

CREATE TABLE `category` (
  `CAT_ID` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(45) NOT NULL,
  `comment` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`CAT_ID`),
  UNIQUE KEY `CAT_ID_UNIQUE` (`CAT_ID`),
  UNIQUE KEY `name_UNIQUE` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='دسته‌بندی محصولات';

INSERT INTO `category` (`CAT_ID`, `name`, `comment`) VALUES
  (28, 'لوازم الکترونیکی', 'تجهیزات برقی، روشنایی و بردهای الکترونیکی'),
  (29, 'مواد غذایی', 'اقلام خوراکی، میوه و محصولات مصرفی'),
  (30, 'لوازم اداری', 'ملزومات اداری، کاغذ و تجهیزات بایگانی');

-- ------------------------------------------------------
-- Table: person
-- ------------------------------------------------------
CREATE TABLE `person` (
  `person_id` varchar(10) NOT NULL,
  `first_name` varchar(45) NOT NULL,
  `last_name` varchar(45) NOT NULL,
  `name_father` varchar(45) NOT NULL,
  `gender` varchar(45) NOT NULL,
  `phone` varchar(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  PRIMARY KEY (`person_id`),
  UNIQUE KEY `person_id_UNIQUE` (`person_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='اطلاعات اشخاص';

INSERT INTO `person` (`person_id`, `first_name`, `last_name`, `name_father`, `gender`, `phone`, `email`) VALUES
  ('0012345678', 'احسان', 'خدایاری', 'رضا', 'مرد', '09151234567', 'ehsan.example@gmail.com'),
  ('0643333334', 'محمد', 'افشار', 'محمد', 'مرد', '09156683489', 'm.afshar@example.com'),
  ('3611890278', 'جواد', 'رضایی', 'محمد', 'مرد', '09156689890', 'j.rezaei@example.com'),
  ('0921456789', 'سارا', 'کریمی', 'حسین', 'زن', '09123456789', 'sara.karimi@example.com');

-- ------------------------------------------------------
-- Table: warehouse
-- ------------------------------------------------------
CREATE TABLE `warehouse` (
  `WARE_ID` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(45) NOT NULL,
  `capacity` int unsigned NOT NULL,
  `location` varchar(45) NOT NULL,
  PRIMARY KEY (`WARE_ID`),
  UNIQUE KEY `WARE_ID_UNIQUE` (`WARE_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='اطلاعات انبارها';

INSERT INTO `warehouse` (`WARE_ID`, `name`, `capacity`, `location`) VALUES
  (8, 'انبار مرکزی رجایی', 1200, 'منطقه صنعتی شمال غربی'),
  (9, 'انبار سردخانه غدیر', 2500, 'بلوار لجستیک جنوب شرقی'),
  (10, 'انبار توزیع بهار', 850, 'شهرک صنعتی شرق');

-- ------------------------------------------------------
-- Table: customer
-- ------------------------------------------------------
CREATE TABLE `customer` (
  `cu_ID` varchar(10) NOT NULL,
  `address` varchar(255) NOT NULL,
  `type` varchar(20) NOT NULL,
  PRIMARY KEY (`cu_ID`),
  UNIQUE KEY `cu_ID_UNIQUE` (`cu_ID`),
  CONSTRAINT `person_cus` FOREIGN KEY (`cu_ID`) REFERENCES `person` (`person_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='مشتریان';

INSERT INTO `customer` (`cu_ID`, `address`, `type`) VALUES
  ('0643333334', 'تهران، خیابان ولیعصر، پلاک ۴۲', 'سطح برنز'),
  ('0921456789', 'مشهد، بلوار سجاد، پلاک ۱۸', 'سطح طلایی');

-- ------------------------------------------------------
-- Table: employe
-- ------------------------------------------------------
CREATE TABLE `employe` (
  `EMP_ID` varchar(10) NOT NULL,
  `position` varchar(45) NOT NULL,
  `salary` bigint unsigned NOT NULL,
  `warehouse_foren` int unsigned NOT NULL,
  PRIMARY KEY (`EMP_ID`),
  UNIQUE KEY `EMP_ID_UNIQUE` (`EMP_ID`),
  KEY `emp_warehouse_foren_idx` (`warehouse_foren`),
  CONSTRAINT `EMP_PERSON` FOREIGN KEY (`EMP_ID`) REFERENCES `person` (`person_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `emp_warehouse_foren` FOREIGN KEY (`warehouse_foren`) REFERENCES `warehouse` (`WARE_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='کارمندان انبار';

INSERT INTO `employe` (`EMP_ID`, `position`, `salary`, `warehouse_foren`) VALUES
  ('3611890278', 'مدیر انبار', 28000000, 9),
  ('0012345678', 'مسئول کنترل موجودی', 19500000, 8);

-- ------------------------------------------------------
-- Table: product
-- ------------------------------------------------------
CREATE TABLE `product` (
  `PRO_ID` int unsigned NOT NULL AUTO_INCREMENT,
  `product_name` varchar(45) NOT NULL,
  `price` int unsigned NOT NULL,
  `category_id` int unsigned NOT NULL,
  `warehouse_id` int unsigned NOT NULL,
  PRIMARY KEY (`PRO_ID`),
  UNIQUE KEY `PRO_ID_UNIQUE` (`PRO_ID`),
  KEY `warehouseproduct_foren_idx` (`warehouse_id`),
  KEY `catproduct_foren_idx` (`category_id`),
  CONSTRAINT `catproduct_foren` FOREIGN KEY (`category_id`) REFERENCES `category` (`CAT_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `warehouseproduct_foren` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouse` (`WARE_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='محصولات';

INSERT INTO `product` (`PRO_ID`, `product_name`, `price`, `category_id`, `warehouse_id`) VALUES
  (7, 'موز صادراتی', 230000, 29, 9),
  (9, 'لامپ LED کم‌مصرف', 200000, 28, 8),
  (10, 'فیله مرغ بسته‌بندی', 185000, 29, 9),
  (11, 'پاور ماژول صنعتی', 950000, 28, 8),
  (12, 'کاغذ A4 بسته ۵۰۰ برگ', 310000, 30, 10);

-- ------------------------------------------------------
-- Table: order
-- ------------------------------------------------------
CREATE TABLE `order` (
  `OR_ID` int unsigned NOT NULL AUTO_INCREMENT,
  `Date` date NOT NULL,
  `Status` varchar(10) NOT NULL,
  `custmerid_foren` varchar(10) NOT NULL,
  PRIMARY KEY (`OR_ID`),
  UNIQUE KEY `OR_ID_UNIQUE` (`OR_ID`),
  KEY `order_cus_idx` (`custmerid_foren`),
  CONSTRAINT `order_cus` FOREIGN KEY (`custmerid_foren`) REFERENCES `customer` (`cu_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=110 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='سفارشات';

INSERT INTO `order` (`OR_ID`, `Date`, `Status`, `custmerid_foren`) VALUES
  (108, '2026-12-10', 'موفق', '0643333334'),
  (109, '2026-12-15', 'نامعلوم', '0921456789');

-- ------------------------------------------------------
-- Table: include (many-to-many order <-> product)
-- ------------------------------------------------------
CREATE TABLE `include` (
  `orid` int unsigned NOT NULL,
  `proid` int unsigned NOT NULL,
  PRIMARY KEY (`orid`, `proid`),
  KEY `prooid_idx` (`proid`),
  CONSTRAINT `oorid` FOREIGN KEY (`orid`) REFERENCES `order` (`OR_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `prooid` FOREIGN KEY (`proid`) REFERENCES `product` (`PRO_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='اقلام سفارش';

INSERT INTO `include` (`orid`, `proid`) VALUES
  (108, 7),
  (108, 9),
  (109, 11),
  (109, 12);

SET FOREIGN_KEY_CHECKS = @OLD_FOREIGN_KEY_CHECKS;

-- ------------------------------------------------------
-- Stored Procedures
-- ------------------------------------------------------

DROP PROCEDURE IF EXISTS `AddCategory`;
DROP PROCEDURE IF EXISTS `EditCategory`;
DROP PROCEDURE IF EXISTS `DeleteCategory`;
DROP PROCEDURE IF EXISTS `GetCategories`;

DROP PROCEDURE IF EXISTS `AddCustomer`;
DROP PROCEDURE IF EXISTS `EditCustomer`;
DROP PROCEDURE IF EXISTS `DeleteCustomerp`;
DROP PROCEDURE IF EXISTS `GetCustomers`;

DROP PROCEDURE IF EXISTS `AddEmployee`;
DROP PROCEDURE IF EXISTS `EditEmployee`;
DROP PROCEDURE IF EXISTS `DeleteEmploye`;
DROP PROCEDURE IF EXISTS `GetEmployees`;

DROP PROCEDURE IF EXISTS `AddPerson`;
DROP PROCEDURE IF EXISTS `EditPerson`;
DROP PROCEDURE IF EXISTS `DeletePerson`;
DROP PROCEDURE IF EXISTS `GetPerson`;

DROP PROCEDURE IF EXISTS `AddProduct`;
DROP PROCEDURE IF EXISTS `EditProduct`;
DROP PROCEDURE IF EXISTS `DeleteProduct`;
DROP PROCEDURE IF EXISTS `GetProduct`;

DROP PROCEDURE IF EXISTS `AddWarehouse`;
DROP PROCEDURE IF EXISTS `EditWarehouse`;
DROP PROCEDURE IF EXISTS `DeleteWarehouse`;
DROP PROCEDURE IF EXISTS `GetWarehouses`;

DROP PROCEDURE IF EXISTS `AddProductToInclude`;
DROP PROCEDURE IF EXISTS `AddProductToOrder`;
DROP PROCEDURE IF EXISTS `DeleteIncludeByOrderId`;
DROP PROCEDURE IF EXISTS `DeleteOrderById`;
DROP PROCEDURE IF EXISTS `EditOrder`;
DROP PROCEDURE IF EXISTS `GetOrdersWithDetails`;

DELIMITER ;;

CREATE PROCEDURE `AddCategory`(IN p_name VARCHAR(255), IN p_comment TEXT)
BEGIN
    INSERT INTO `category` (`name`, `comment`) VALUES (p_name, p_comment);
END ;;

CREATE PROCEDURE `EditCategory`(IN p_id INT, IN p_name VARCHAR(255), IN p_comment TEXT)
BEGIN
    UPDATE `category` SET `name` = p_name, `comment` = p_comment WHERE `CAT_ID` = p_id;
END ;;

CREATE PROCEDURE `DeleteCategory`(IN p_id INT)
BEGIN
    DELETE FROM `category` WHERE `CAT_ID` = p_id;
END ;;

CREATE PROCEDURE `GetCategories`()
BEGIN
    SELECT `CAT_ID`, `name`, `comment` FROM `category` ORDER BY `CAT_ID` DESC;
END ;;

CREATE PROCEDURE `AddCustomer`(
    IN customer_id VARCHAR(10),
    IN customer_address VARCHAR(255),
    IN customer_type VARCHAR(50)
)
BEGIN
    INSERT INTO `customer` (`cu_ID`, `address`, `type`)
    VALUES (customer_id, customer_address, customer_type);
END ;;

CREATE PROCEDURE `EditCustomer`(
    IN customer_id VARCHAR(10),
    IN customer_address VARCHAR(255),
    IN customer_type VARCHAR(50)
)
BEGIN
    UPDATE `customer`
    SET `address` = customer_address, `type` = customer_type
    WHERE `cu_ID` = customer_id;
END ;;

CREATE PROCEDURE `DeleteCustomerp`(IN customer_id VARCHAR(10))
BEGIN
    DELETE FROM `customer` WHERE `cu_ID` = customer_id;
END ;;

CREATE PROCEDURE `GetCustomers`()
BEGIN
    SELECT c.cu_ID, c.address, c.type, p.first_name, p.last_name, p.gender
    FROM `customer` c
    INNER JOIN `person` p ON c.cu_ID = p.person_id
    ORDER BY p.last_name, p.first_name;
END ;;

CREATE PROCEDURE `AddEmployee`(
    IN emp_id VARCHAR(10),
    IN emp_position VARCHAR(45),
    IN emp_salary BIGINT,
    IN emp_warehouse_id INT UNSIGNED
)
BEGIN
    INSERT INTO `employe` (`EMP_ID`, `position`, `salary`, `warehouse_foren`)
    VALUES (emp_id, emp_position, emp_salary, emp_warehouse_id);
END ;;

CREATE PROCEDURE `EditEmployee`(
    IN emp_ide VARCHAR(10),
    IN emp_position VARCHAR(45),
    IN emp_salary BIGINT,
    IN emp_warehouse_id INT
)
BEGIN
    UPDATE `employe`
    SET `position` = emp_position, `salary` = emp_salary, `warehouse_foren` = emp_warehouse_id
    WHERE `EMP_ID` = emp_ide;
END ;;

CREATE PROCEDURE `DeleteEmploye`(IN emp_ide VARCHAR(10))
BEGIN
    DELETE FROM `employe` WHERE `EMP_ID` = emp_ide;
END ;;

CREATE PROCEDURE `GetEmployees`()
BEGIN
    SELECT
        e.EMP_ID,
        e.position,
        e.salary,
        e.warehouse_foren,
        w.name AS warehouse_name,
        w.capacity,
        w.location,
        p.first_name,
        p.last_name,
        p.gender
    FROM `employe` e
    JOIN `person` p ON e.EMP_ID = p.person_id
    JOIN `warehouse` w ON e.warehouse_foren = w.WARE_ID
    ORDER BY p.last_name, p.first_name;
END ;;

CREATE PROCEDURE `AddPerson`(
    IN p_person_id VARCHAR(10),
    IN p_first_name VARCHAR(50),
    IN p_last_name VARCHAR(50),
    IN p_name_father VARCHAR(50),
    IN p_gender VARCHAR(10),
    IN p_phone VARCHAR(11),
    IN p_email VARCHAR(100)
)
BEGIN
    INSERT INTO `person` (`person_id`, `first_name`, `last_name`, `name_father`, `gender`, `phone`, `email`)
    VALUES (p_person_id, p_first_name, p_last_name, p_name_father, p_gender, p_phone, p_email);
END ;;

CREATE PROCEDURE `EditPerson`(
    IN p_person_id VARCHAR(10),
    IN p_first_name VARCHAR(50),
    IN p_last_name VARCHAR(50),
    IN p_name_father VARCHAR(50),
    IN p_gender VARCHAR(10),
    IN p_phone VARCHAR(11),
    IN p_email VARCHAR(100)
)
BEGIN
    UPDATE `person`
    SET `first_name` = p_first_name,
        `last_name` = p_last_name,
        `name_father` = p_name_father,
        `gender` = p_gender,
        `phone` = p_phone,
        `email` = p_email
    WHERE `person_id` = p_person_id;
END ;;

CREATE PROCEDURE `DeletePerson`(IN p_person_id VARCHAR(10))
BEGIN
    DELETE FROM `person` WHERE `person_id` = p_person_id;
END ;;

CREATE PROCEDURE `GetPerson`()
BEGIN
    SELECT `person_id`, `first_name`, `last_name`, `name_father`, `gender`, `phone`, `email`
    FROM `person`
    ORDER BY `last_name`, `first_name`;
END ;;

CREATE PROCEDURE `AddProduct`(
    IN p_name VARCHAR(45),
    IN p_price DECIMAL(10, 2),
    IN p_category_id INT,
    IN p_warehouse_id INT
)
BEGIN
    INSERT INTO `product` (`product_name`, `price`, `category_id`, `warehouse_id`)
    VALUES (p_name, p_price, p_category_id, p_warehouse_id);
END ;;

CREATE PROCEDURE `EditProduct`(
    IN p_id INT,
    IN p_name VARCHAR(45),
    IN p_price DECIMAL(10, 2),
    IN p_category_id INT,
    IN p_warehouse_id INT
)
BEGIN
    UPDATE `product`
    SET `product_name` = p_name,
        `price` = p_price,
        `category_id` = p_category_id,
        `warehouse_id` = p_warehouse_id
    WHERE `PRO_ID` = p_id;
END ;;

CREATE PROCEDURE `DeleteProduct`(IN p_id INT)
BEGIN
    DELETE FROM `product` WHERE `PRO_ID` = p_id;
END ;;

CREATE PROCEDURE `GetProduct`()
BEGIN
    SELECT
        p.PRO_ID,
        p.product_name AS product_name,
        p.price,
        p.category_id,
        p.warehouse_id,
        c.name AS category_name,
        c.comment AS category_comment,
        w.name AS warehouse_name,
        w.capacity AS warehouse_capacity,
        w.location AS warehouse_location
    FROM `product` p
    JOIN `category` c ON p.category_id = c.CAT_ID
    JOIN `warehouse` w ON p.warehouse_id = w.WARE_ID
    ORDER BY p.PRO_ID DESC;
END ;;

CREATE PROCEDURE `AddWarehouse`(
    IN p_name VARCHAR(45),
    IN p_capacity INT,
    IN p_location VARCHAR(45)
)
BEGIN
    INSERT INTO `warehouse` (`name`, `capacity`, `location`)
    VALUES (p_name, p_capacity, p_location);
END ;;

CREATE PROCEDURE `EditWarehouse`(
    IN p_id INT,
    IN p_name VARCHAR(45),
    IN p_capacity INT,
    IN p_location VARCHAR(45)
)
BEGIN
    UPDATE `warehouse`
    SET `name` = p_name, `capacity` = p_capacity, `location` = p_location
    WHERE `WARE_ID` = p_id;
END ;;

CREATE PROCEDURE `DeleteWarehouse`(IN p_id INT)
BEGIN
    DELETE FROM `warehouse` WHERE `WARE_ID` = p_id;
END ;;

CREATE PROCEDURE `GetWarehouses`()
BEGIN
    SELECT `WARE_ID`, `name`, `capacity`, `location`
    FROM `warehouse`
    ORDER BY `WARE_ID` DESC;
END ;;

CREATE PROCEDURE `AddProductToInclude`(IN order_id INT UNSIGNED, IN product_id INT UNSIGNED)
BEGIN
    INSERT INTO `include` (`orid`, `proid`) VALUES (order_id, product_id);
END ;;

CREATE PROCEDURE `AddProductToOrder`(IN order_id INT, IN product_id INT)
BEGIN
    INSERT INTO `include` (`orid`, `proid`) VALUES (order_id, product_id);
END ;;

CREATE PROCEDURE `DeleteIncludeByOrderId`(IN order_id INT)
BEGIN
    DELETE FROM `include` WHERE `orid` = order_id;
END ;;

CREATE PROCEDURE `DeleteOrderById`(IN order_id INT)
BEGIN
    DELETE FROM `order` WHERE `OR_ID` = order_id;
END ;;

CREATE PROCEDURE `EditOrder`(
    IN order_id INT UNSIGNED,
    IN new_date VARCHAR(255),
    IN new_status VARCHAR(255),
    IN new_customer_id VARCHAR(10)
)
BEGIN
    UPDATE `order`
    SET `Date` = new_date, `Status` = new_status, `custmerid_foren` = new_customer_id
    WHERE `OR_ID` = order_id;
END ;;

CREATE PROCEDURE `GetOrdersWithDetails`()
BEGIN
    SELECT
        o.OR_ID,
        o.Date,
        o.Status,
        o.custmerid_foren,
        c.cu_ID,
        c.address,
        c.type,
        CONCAT(per.first_name, ' ', per.last_name) AS customer_name,
        GROUP_CONCAT(p.PRO_ID ORDER BY p.PRO_ID SEPARATOR ',') AS product_ids,
        GROUP_CONCAT(p.product_name ORDER BY p.PRO_ID SEPARATOR ', ') AS product_names,
        GROUP_CONCAT(p.price ORDER BY p.PRO_ID SEPARATOR ', ') AS product_prices,
        COALESCE(SUM(p.price), 0) AS total_price
    FROM `order` o
    JOIN `customer` c ON o.custmerid_foren = c.cu_ID
    JOIN `person` per ON c.cu_ID = per.person_id
    LEFT JOIN `include` i ON o.OR_ID = i.orid
    LEFT JOIN `product` p ON i.proid = p.PRO_ID
    GROUP BY o.OR_ID, o.Date, o.Status, o.custmerid_foren, c.cu_ID, c.address, c.type, per.first_name, per.last_name
    ORDER BY o.OR_ID DESC;
END ;;

DELIMITER ;
