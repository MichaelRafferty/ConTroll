-- MySQL dump 10.13  Distrib 8.0.44, for macos15 (arm64)
--
-- Host: localhost    Database: reg
-- ------------------------------------------------------
-- Server version	8.0.40


--
-- Dumping data for table `controllAppSections`
--

LOCK TABLES `controllAppSections` WRITE;
SET FOREIGN_KEY_CHECKS = 0;
ALTER TABLE `controllAppSections` DISABLE KEYS;
INSERT INTO `controllAppSections` VALUES
('controll','emails','comeback','Comeback Email - Not bought a membership for a few years'),
('controll','emails','expire','Expiring Unpaid Registration Email'),
('controll','emails','marketing','Marketing Email - Not bought this year, bought last year'),
('controll','emails','noMembership','No Membership Email - Created Account - but put no memberships in cart'),
('controll','emails','reminder','Reminder Email - Reminder to attend - has membership'),
('controll','emails','survey','Post Convention Survey Request Email'),
('exhibitor','emails','artistAttReminder','In exhibitor, attendance reminder emails'),
('exhibitor','emails','exhibitorAttReminder','In exhibitor, attendance reminder emails'),
('exhibitor','emails','fanAttReminder','In exhibitor, attendance reminder emails'),
('exhibitor','emails','invReminder','Artist Item Registration Reminder Email'),
('exhibitor','emails','vendorAttReminder','In exhibitor, attendance reminder emails'),
('exhibitor','index','email','exhibitor emails'),
('exhibitor','index','invoice','space invoice modal popup of the exhibitor portal'),
('exhibitor','index','items','art inventory modal popup of the exhibitor portal'),
('exhibitor','index','login','main body of the exhibitor portal'),
('exhibitor','index','main','main body of the exhibitor portal'),
('exhibitor','index','profile','profile modal popup of the exhibitor portal'),
('exhibitor','index','receipt','space payment receipt modal popup of the exhibitor portal'),
('exhibitor','index','request','space request modal popup of the exhibitor portal'),
('exhibitor','index','signup','signup modal popup of the exhibitor portal'),
('portal','accountSettings','main','main body of the account settings page'),
('portal','add','email','Profile section of add new account email'),
('portal','add','profile','Profile section of add new account on login'),
('portal','all','footer','All portal pages, the footer text'),
('portal','cart','interests','data entry forms related to interests'),
('portal','cart','main','main body of the addUpgrade page'),
('portal','cart','portalForms','data entry forms shared with the portal page'),
('portal','email','donation','Donation Thank you Email'),
('portal','index','loginItems','data entry for the login page'),
('portal','index','main','main body of the login page'),
('portal','index','portalForms','data entry forms shared with the portal page'),
('portal','index','profile','Profile section of add new account on login'),
('portal','membershipHistory','main','main body of the membership history page'),
('portal','paymentHistory','main','Only Page Section'),
('portal','portal','interests','data entry forms related to interests'),
('portal','portal','main','main body of the portal home page'),
('portal','portal','paymentDue','Payment Due Modal'),
('portal','portal','paymentPlamns','data entry forms related to payment plans'),
('portal','portal','portalForm','data entry forms used by the portal page'),
('profile','all','conroles','In profiles, convention roles section'),
('profile','all','interests','In profiles, interests section'),
('profile','all','policies','In profiles, policies section'),
('profile','profile','profile','Information Block for Profile Fields');
SET FOREIGN_KEY_CHECKS = 1;
ALTER TABLE `controllAppSections` ENABLE KEYS;
UNLOCK TABLES;


-- Dump completed on 2026-12-04 12:04:21
