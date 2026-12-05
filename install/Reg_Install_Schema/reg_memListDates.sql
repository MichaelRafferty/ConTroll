-- MySQL dump 10.13  Distrib 8.0.44, for macos15 (arm64)
--
-- Host: localhost    Database: reg
-- ------------------------------------------------------
-- Server version	8.0.40


--
-- Table structure for table `memListDates`
--

DROP TABLE IF EXISTS `memListDates`;
CREATE TABLE `memListDates` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'Internal id, unique key for this date item',
  `memId` int NOT NULL COMMENT 'Which memList id does this date belong to',
  `glNum` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL COMMENT 'For accounting, which General Ledger account gets registations of this type and time',
  `price` decimal(8,2) NOT NULL COMMENT 'Price for this registration item',
  `startdate` datetime DEFAULT NULL COMMENT 'Valid starting on or after startdate',
  `enddate` datetime DEFAULT NULL COMMENT 'Valid before enddate',
  `nickName` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `mldate_memList` (`memId`),
  KEY `mldate_glt` (`glNum`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


