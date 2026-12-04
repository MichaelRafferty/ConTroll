-- MySQL dump 10.13  Distrib 8.0.44, for macos15 (arm64)
--
-- Host: localhost    Database: reg
-- ------------------------------------------------------
-- Server version	8.0.40


--
-- Table structure for table `dateRanges`
--

DROP TABLE IF EXISTS `dateRanges`;
CREATE TABLE `dateRanges` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'Primary key for access, update, and deletes',
  `conid` int NOT NULL COMMENT 'applicable convention year for this date range',
  `nickName` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT 'identifier for the time period, should be unique to the conid, used for select list for applying dates from the list',
  `startdate` datetime NOT NULL COMMENT 'range starts on this datetime inclusive of the datetime).',
  `enddate` datetime NOT NULL COMMENT 'range ends before this datetime (exclusive of the datetime).',
  `sortorder` int NOT NULL COMMENT 'Display order for select lists using this table.',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


