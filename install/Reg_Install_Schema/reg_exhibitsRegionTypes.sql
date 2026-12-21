-- MySQL dump 10.13  Distrib 8.0.44, for macos15 (arm64)
--
-- Host: localhost    Database: reg
-- ------------------------------------------------------
-- Server version	8.0.40


--
-- Table structure for table `exhibitsRegionTypes`
--

DROP TABLE IF EXISTS `exhibitsRegionTypes`;
CREATE TABLE `exhibitsRegionTypes` (
  `regionType` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `portalType` enum('vendor','artist') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'vendor',
  `requestApprovalRequired` enum('None','Once','Annual') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Once',
  `purchaseApprovalRequired` enum('Y','N') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Y',
  `purchaseAreaTotals` enum('unique','combined') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'combined',
  `inPersonMaxUnits` int NOT NULL DEFAULT '0',
  `mailinAllowed` enum('Y','N') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Y',
  `mailinMaxUnits` int NOT NULL DEFAULT '0',
  `sortorder` int NOT NULL DEFAULT '0',
  `active` enum('N','Y') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Y',
  `needW9` enum('N','Y') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'N',
  `usesInventory` enum('N','Y') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'N',
  `maxInventory` int DEFAULT NULL,
  `allowQuickSale` enum('Y','N') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Y',
  PRIMARY KEY (`regionType`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


