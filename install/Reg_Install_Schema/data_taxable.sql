-- MySQL dump 10.13  Distrib 8.0.44, for macos15 (arm64)
--
-- Host: localhost    Database: reg
-- ------------------------------------------------------
-- Server version	8.0.40


--
-- Dumping data for table `taxable`
--

LOCK TABLES `taxable` WRITE;
ALTER TABLE `taxable` DISABLE KEYS;
INSERT INTO `taxable` VALUES
('artSales','Art Sales', '','Y',30),
('artShipping','Art Shipping Fees', '', 'N',50),
('artSpace','Art Space', 'Any Artist (exhibitor portal type 'artist'', 'N',40),
('exhibitSpace','Exhibits Space', 'Any Exhibit Hall Table (exhibitor portal type ''exhibits''', 'N',70),
('fanSpace','Fan Table Space','Any Fan Table (exhibitor portal type ''fan''', 'N',80),
('nontaxMem','Non Taxable Memberships', 'Memberships with the Taxable Field set to NO in their Membership Category', 'N',20),
('otherFees','Other Fees', '''Reserved for future use, currently not used''', 'N',10000),
('taxableMem','Taxable Memberships', 'Memberships with the Taxable Field set to YES in their Membership Category', 'Y',10),
('vendorSpace','Vendor Space', 'Any Vendor/Dealer Table (exhibitor portal type ''vendor''', 'N',60);
ALTER TABLE `taxable` ENABLE KEYS;
UNLOCK TABLES;

UPDATE taxable SET hint =  WHERE item = 'otherFees';


-- Dump completed on 2026-12-04 12:04:21
