-- MySQL dump 10.13  Distrib 8.0.44, for macos15 (arm64)
--
-- Host: localhost    Database: reg
-- ------------------------------------------------------
-- Server version	8.0.40


--
-- Table structure for table `transaction`
--

DROP TABLE IF EXISTS `transaction`;
CREATE TABLE `transaction` (
  `id` int NOT NULL AUTO_INCREMENT,
  `conid` int DEFAULT NULL,
  `perid` int DEFAULT NULL,
  `newperid` int DEFAULT NULL,
  `userid` int DEFAULT NULL,
  `create_date` datetime DEFAULT CURRENT_TIMESTAMP,
  `complete_date` datetime DEFAULT NULL,
  `price` decimal(8,2) DEFAULT NULL,
  `netPrice` decimal(8,2) DEFAULT NULL COMMENT 'price net of inclusive and exclusive taxes',
  `couponDiscountCart` decimal(8,2) DEFAULT '0.00',
  `couponDiscountReg` decimal(8,2) DEFAULT '0.00',
  `paid` decimal(8,2) DEFAULT NULL,
  `withtax` decimal(8,2) DEFAULT NULL,
  `rounding` decimal(8,2) DEFAULT NULL,
  `tax` decimal(8,2) DEFAULT '0.00' COMMENT 'Sum of the tax fields, or the total tax if they are all null',
  `tax1` decimal(8,2) DEFAULT NULL COMMENT 'Additional Tax field, defined config file or taxList table',
  `tax2` decimal(8,2) DEFAULT NULL COMMENT 'Additional Tax field, defined  in taxList table',
  `tax3` decimal(8,2) DEFAULT NULL COMMENT 'Additional Tax field, defined in taxList table',
  `tax4` decimal(8,2) DEFAULT NULL COMMENT 'Additional Tax field, defined in taxList table',
  `tax5` decimal(8,2) DEFAULT NULL COMMENT 'Additional Tax field, defined in taxList table',
  `type` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `change_due` decimal(8,2) DEFAULT NULL,
  `coupon` int DEFAULT NULL,
  `orderId` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `orderDate` datetime DEFAULT NULL,
  `ccPaymentId` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `paymentStatus` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `checkoutId` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `lastUpdate` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `paymentInfo` varchar(4096) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `transaction_conid_fk` (`conid`),
  KEY `transaction_newperid_fk` (`newperid`),
  KEY `transaction_perid_fk` (`perid`),
  KEY `transaction_userid_fk` (`userid`),
  KEY `trans_orderId` (`orderId`),
  KEY `trans_paymentId` (`ccPaymentId`),
  KEY `trans_checkoutId` (`checkoutId`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


