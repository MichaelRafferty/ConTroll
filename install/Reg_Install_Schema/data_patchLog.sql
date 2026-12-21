-- MySQL dump 10.13  Distrib 8.0.44, for macos15 (arm64)
--
-- Host: localhost    Database: reg
-- ------------------------------------------------------
-- Server version	8.0.40


--
-- Dumping data for table `patchLog`
--

LOCK TABLES `patchLog` WRITE;
ALTER TABLE `patchLog` DISABLE KEYS;
INSERT INTO `patchLog` VALUES
(1,'ATCON Auth Changes','2023-09-21 19:55:19'),
(2,'Local Print Servers','2023-09-21 19:58:10'),
(3,'Atcon History','2023-09-21 19:59:54'),
(4,'Rename BSFS to Club','2023-09-21 20:03:04'),
(5,'memList  to DateTime','2023-09-21 20:03:22'),
(6,'Foreign Keys','2023-09-21 20:06:43'),
(7,'volrollover auth','2023-09-21 20:07:56'),
(8,'new vendor','2023-12-22 21:16:01'),
(9,'coupons','2023-09-21 20:15:09'),
(10,'oldreg','2023-09-21 20:41:49'),
(11,'reg_history','2023-10-27 20:03:26'),
(12,'reg_complete_trans','2023-12-22 21:13:24'),
(13,'reg_history_actions','2023-12-22 21:14:32'),
(14,'mergePerid_proc','2023-12-09 16:53:25'),
(15,'badgeList_perid','2023-12-22 21:15:31'),
(16,'badgePrn','2023-12-28 16:01:10'),
(18,'legalname','2024-03-01 14:34:27'),
(19,'state','2024-03-02 23:50:13'),
(20,'artitems','2024-03-23 17:36:57'),
(21,'payment_types','2024-03-23 17:38:40'),
(22,'email_length','2024-03-25 00:22:49'),
(23,'artitems_validate','2024-03-31 21:07:50'),
(25,'exhibitor shipState','2024-04-10 20:39:43'),
(26,'userid fk to perid fk','2024-04-19 21:55:49'),
(27,'logging triggers','2024-04-26 18:38:03'),
(28,'artist name','2024-05-31 12:59:33'),
(30,'Portal Changes','2024-08-03 01:05:13'),
(32,'regHistory','2024-08-12 15:49:17'),
(33,'paymentplans','2024-09-27 15:24:42'),
(34,'couponTransactions','2024-10-28 23:10:01'),
(35,'auth order','2024-10-29 17:13:00'),
(36,'oauth2_server','2024-12-27 16:17:41'),
(37,'triggerdups','2024-12-27 16:20:46'),
(38,'rules conid','2024-12-27 16:20:52'),
(39,'add portal text item','2024-12-30 22:13:57'),
(40,'exhibitor_tax_id','2025-01-25 18:46:55'),
(41,'index and exhibitor website custom text','2025-01-25 18:47:19'),
(42,'Post 1.1 Release Cleanup','2025-03-14 02:04:01'),
(43,'General Reports','2025-03-14 02:04:20'),
(44,'Payment Cleanup','2025-07-16 20:19:38'),
(45,'Square Terminals','2025-07-16 20:19:38'),
(46,'Post Balticon Cleanup','2025-05-31 21:10:12'),
(47,'Marketing Customization','2025-06-10 02:52:12'),
(48,'artshow-siteselection','2025-07-16 20:21:35'),
(49,'artinventory','2025-06-25 01:23:09'),
(50,'passkeys','2025-07-16 19:52:30'),
(51,'artshowItems','2025-10-08 16:16:53'),
(52,'marketingEmails','2025-10-08 16:16:53'),
(53,'moreTerminal','2025-09-06 20:38:12'),
(54,'More Custom Text Fields','2025-10-08 16:14:19'),
(55,'taxes et al','2025-11-05 18:37:15'),
(56,'art, portal, et al','2026-02-24 17:26:37'),
(57,'Release 2.1 Portal and other changes','2026-04-18 18:08:37'),
(58,'Release 2.2 Artshow and other changes','2026-06-11 17:43:57'),
(59,'Release 2.3 Stripe, Finance, Exhibitor and other changes','2026-08-23 15:00:01'),
(60,'Release 2.4','2026-12-03 15:00:33');
ALTER TABLE `patchLog` ENABLE KEYS;
UNLOCK TABLES;


-- Dump completed on 2026-12-04 12:04:20
