-- MySQL dump 10.13  Distrib 8.0.44, for macos15 (arm64)
--
-- Host: localhost    Database: reg
-- ------------------------------------------------------
-- Server version	8.0.40


--
-- Table structure for table `gl`
--

DROP TABLE IF EXISTS `gl`;
CREATE TABLE `gl` (
  `glNum` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT 'General Ledger Number in Accounting System',
  `glLabel` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT 'Label for the GL Number',
  `description` varchar(4096) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL COMMENT 'Useful instructions/details for this GL Number',
  `sortOrder` int DEFAULT '0' COMMENT 'Sort order for select pulldown where GL is used, and optionally the GL Edit screen',
  `createDate` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Auto field to mark when the record was inserted',
  `updateDate` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Auto tracking field for last update',
  `updateBy` int DEFAULT NULL COMMENT 'Tracking field of perid of who modifed the record last',
  `active` enum('Y','N') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Y' COMMENT 'Is this gl line active for this years convention',
  PRIMARY KEY (`glNum`),
  KEY `gl_updatedby` (`updateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


