-- MySQL dump 10.13  Distrib 8.0.44, for macos15 (arm64)
--
-- Host: localhost    Database: reg
-- ------------------------------------------------------
-- Server version	8.0.40


--
-- Dumping data for table `controllAppPages`
--

LOCK TABLES `controllAppPages` WRITE;
SET FOREIGN_KEY_CHECKS = 0;
ALTER TABLE `controllAppPages` DISABLE KEYS;
INSERT INTO `controllAppPages` VALUES
('controll','emails','customizable emails from the controll app'),
('exhibitor','emails','Emails sent by Controll Exhibitor Pages'),
('exhibitor','index','Exhibitor Portal Main Page - artist/vendor/fan/exhibits'),
('portal','accountSettings','Sets up management associations and identities for the Registation Portal'),
('portal','add','Add New Member to a Portal Account'),
('portal','addUpgrade','Adds / Updates members including profile, interests and memberships for the Registration Portal'),
('portal','all','Custom text related to the entire portal application'),
('portal','cart','Purchase Memberships/Items for a Portal Account'),
('portal','email','Custom Emails sent by Portal'),
('portal','index','Login page for the Registration Portal'),
('portal','membershipHistory','Displays past memberships for the Registation Portal'),
('portal','paymentHistory','Page showing payment history for the account'),
('portal','portal','Home page for the Registration Portal'),
('profile','all','Custom text related to the member profile'),
('profile','profile','Profile modal / section on any page');
SET FOREIGN_KEY_CHECKS = 1;
ALTER TABLE `controllAppPages` ENABLE KEYS;
UNLOCK TABLES;


-- Dump completed on 2026-12-04 12:04:22
