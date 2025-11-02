-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: oevs_db
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `candidate`
--

DROP TABLE IF EXISTS `candidate`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `candidate` (
  `CandidateID` int(11) NOT NULL AUTO_INCREMENT,
  `abc` varchar(1) NOT NULL,
  `Position` varchar(200) NOT NULL,
  `Party` varchar(100) NOT NULL,
  `FirstName` varchar(200) NOT NULL,
  `LastName` varchar(200) NOT NULL,
  `MiddleName` varchar(100) NOT NULL,
  `Gender` varchar(6) NOT NULL,
  `Year` varchar(100) NOT NULL,
  `Department` varchar(10) DEFAULT NULL,
  `Course` varchar(255) DEFAULT NULL,
  `Photo` varchar(200) NOT NULL,
  `Qualification` text NOT NULL,
  `Campus` varchar(128) DEFAULT NULL,
  `VoteCount` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`CandidateID`)
) ENGINE=MyISAM AUTO_INCREMENT=334 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `candidate`
--

LOCK TABLES `candidate` WRITE;
/*!40000 ALTER TABLE `candidate` DISABLE KEYS */;
INSERT INTO `candidate` VALUES (313,'','Representative','TEAM 1','CIANNE','DOMINGUEZ','','Female','4th year','CIT','Bachelor of Science in Information Technology','upload/1760301037_girl-candidate-icon-cartoon-employee-talent-vector.jpg','','AU SOUTH',1),(315,'','Social-Media Officer','TEAM 2','TEDDY','CORPUZ','','Male','4th year','CIT','Bachelor of Science in Information Technology','upload/1760306818_boy-candidate-icon-cartoon-employee-job-vector.jpg','','AU SOUTH',0),(332,'','Governor','TEAM 1','KIM','CHUI','','Female','3rd year','CIT','Bachelor of Science in Information Technology','images/candidates/nadine-lustre-20251020072302-e7a248ec.png','','Au San Jose',0),(285,'','Vice-President','TEAM 2','ANNE','CURTIS','','Female','4th year','CIT','Bachelor of Science in Information Technology','upload/1760299988_girl-candidate-icon-cartoon-employee-talent-vector.jpg','','AU SOUTH',1),(329,'','Representative','TEAM 2','JACKIE','GONZAGA','','Female','4th year','CIT','Bachelor of Science in Information Technology','images/candidates/sean-dela-cruz-20251019152916-6b42c9e4.png','','AU SOUTH',0),(294,'','Vice-Governor','TEAM 2','VICE','GANDA','','Female','4th year','CIT','Bachelor of Science in Information Technology','upload/1760300323_girl-candidate-icon-cartoon-employee-talent-vector.jpg','','AU SOUTH',1),(296,'','Vice-Governor','TEAM 1','JAMES','REID','','Female','4th year','CIT','Bachelor of Science in Information Technology','upload/1760300400_girl-candidate-icon-cartoon-employee-talent-vector.jpg','','AU SOUTH',0),(298,'','Secretary','TEAM 1','ANGEL','LOCSIN','','Female','4th year','CIT','Bachelor of Science in Information Technology','upload/1760300462_girl-candidate-icon-cartoon-employee-talent-vector.jpg','','AU SOUTH',1),(299,'','Secretary','TEAM 2','VHONG','NAVARRO','','Male','4th year','CIT','Bachelor of Science in Information Technology','upload/1760300492_boy-candidate-icon-cartoon-employee-job-vector.jpg','','AU SOUTH',0),(301,'','Treasurer','TEAM 1','JUGS','JUGUETA','','Male','4th year','CIT','Bachelor of Science in Information Technology','upload/1760300557_girl-candidate-icon-cartoon-employee-talent-vector.jpg','','AU SOUTH',1),(304,'','Treasurer','TEAM 2','ION','PEREZ','','Male','4th year','CIT','Bachelor of Science in Information Technology','upload/1760300660_girl-candidate-icon-cartoon-employee-talent-vector.jpg','','AU SOUTH',0),(306,'','Social-Media Officer','TEAM 1','RYAN','BANG','','Male','4th year','CIT','Bachelor of Science in Information Technology','upload/1760300735_boy-candidate-icon-cartoon-employee-job-vector.jpg','','AU SOUTH',1),(333,'','President','qwe','qwe','qwe','qwe','Male','1st year','CELA','Bachelor of Science in Civil Engineering','images/candidates/qwe-qwe-20251020174355-294ba40b.png','qweqwe','Au Main',0),(323,'','Governor','TEAM 2','DENMARK','MORALES','','Male','3rd year','CIT','Bachelor of Science in Information Technology','images/candidates/theo-ocampo-20251019020246-82dc8a2a.png','','AU SOUTH',1),(324,'','President','TEAM 2','SOFIA','MANABAT','','Female','4th year','CIT','Bachelor of Science in Information Technology','images/candidates/theo-ocampo-20251019020407-7702312a.png','','AU SOUTH',0),(326,'1','President','TEAM 1','LADY','ERANISTA','','Female','4th year','CIT','Bachelor of Science in Information Technology','images/candidates/cv-cvc-20251019020938-f4a81c7a.png','1','AU SOUTH',1),(331,'','Vice-President','TEAM 1','DARREN','ESPANTO','','Male','4th year','CIT','Bachelor of Science in Information Technology','images/candidates/zxc-zxczxc-20251019231924-ba369fd8.png','','AU SOUTH',0);
/*!40000 ALTER TABLE `candidate` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `complaint`
--

DROP TABLE IF EXISTS `complaint`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `complaint` (
  `complaint_id` int(11) NOT NULL AUTO_INCREMENT,
  `voterID` int(11) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `status` enum('pending','in_progress','resolved') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `Username` varchar(100) NOT NULL,
  `SchoolID` varchar(50) NOT NULL,
  `Year` varchar(100) NOT NULL,
  PRIMARY KEY (`complaint_id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `complaint`
--

LOCK TABLES `complaint` WRITE;
/*!40000 ALTER TABLE `complaint` DISABLE KEYS */;
INSERT INTO `complaint` VALUES (10,100,'1','Voting machines malfunctioned, causing long delays and confusion at polls.','pending','2025-06-03 11:03:55','2025-06-03 11:03:55','joan.mariano.au@phinmaed.com','01-1234-12345','4th year'),(11,96,'2','Some voters were turned away due to missing names on lists.','pending','2025-06-03 11:05:27','2025-06-03 11:05:27','jimz.aluquin.au@phinmaed.com','01-1234-12345','4th year'),(12,97,'3','Ballots were not properly secured, risking tampering during the counting.','pending','2025-06-03 11:06:10','2025-06-03 11:06:10','elgo.miranda.au@phinmaed.com','01-1234-12345','4th year'),(13,98,'4','Campaign materials were removed unfairly, limiting candidates’ chances to communicate.','resolved','2025-06-03 11:07:03','2025-06-03 11:25:32','don.aluquin.au@phinmaed.com','01-1234-12345','4th year'),(14,101,'5','Polling stations opened late, resulting in voters missing their chance.','in_progress','2025-06-03 11:09:13','2025-06-03 11:25:31','aeron.salipsip.au@phinmaed.com	','01-1234-12345','4th year');
/*!40000 ALTER TABLE `complaint` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `history`
--

DROP TABLE IF EXISTS `history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `history` (
  `history_id` int(11) NOT NULL AUTO_INCREMENT,
  `data` varchar(30) NOT NULL,
  `action` varchar(50) NOT NULL,
  `date` varchar(20) NOT NULL,
  `user` varchar(20) NOT NULL,
  PRIMARY KEY (`history_id`)
) ENGINE=MyISAM AUTO_INCREMENT=1250 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `history`
--

LOCK TABLES `history` WRITE;
/*!40000 ALTER TABLE `history` DISABLE KEYS */;
INSERT INTO `history` VALUES (793,'Laydee Champagne','Login','2025-05-26 16:41:40','admin'),(792,'Vincent Unarce','Added Voter','5/26/2025 16:39:31','admin'),(791,'Jeff Ladignon','Added Voter','5/26/2025 16:38:43','admin'),(790,'Aeron Paul Salipsip','Added Voter','5/26/2025 16:38:6','admin'),(789,'Laydee Champagne','Login','2025-05-26 16:38:03','admin'),(788,'Kat CSDL','Logout','2025-05-26 16:37:48','admin'),(787,'Kat CSDL','Login','2025-05-26 16:36:55','admin'),(786,'Kat CSDL','Logout','2025-05-26 16:35:07','admin'),(785,'Kat CSDL','Login','2025-05-26 16:34:51','admin'),(784,'Laydee Champagne','Logout','2025-05-26 16:34:37','admin'),(783,'Amiel Villanueva','Added Voter','5/26/2025 16:32:55','admin'),(782,'Jimmuel Aluquin','Added Voter','5/26/2025 16:32:16','admin'),(781,'Don Aluquin','Added Voter','5/26/2025 16:31:28','admin'),(780,'Eljohn Miranda','Added Voter','5/26/2025 16:31:3','admin'),(779,'Jay Mariano','Added Voter','5/26/2025 16:30:37','admin'),(778,'Joseph Santos','Added Voter','5/26/2025 16:29:46','admin'),(777,'Laydee Champagne','Login','2025-05-26 16:28:51','admin'),(776,'Kat CSDL','Logout','2025-05-26 16:25:14','admin'),(775,'Kat CSDL','Login','2025-05-26 16:24:59','admin'),(794,'Laydee Champagne','Added Voter','5/27/2025 8:37:16','admin'),(795,'Laydee Champagne','Added Voter','5/27/2025 8:37:56','admin'),(796,'Laydee Champagne','Login','2025-06-01 18:10:44','admin'),(797,'Laydee Champagne','Logout','2025-06-01 19:13:40','admin'),(798,'Laydee Champagne','Login','2025-06-01 19:13:56','admin'),(799,'Laydee Champagne','Login','2025-06-01 19:15:34','admin'),(800,'Laydee Champagne','Logout','2025-06-01 19:20:35','admin'),(801,'Laydee Champagne','Login','2025-06-03 17:09:31','admin'),(802,'Joseph FAFA','Added Candidate','2025-06-03 17:15:27','admin'),(803,'ASDFA FAFA','Added Candidate','2025-06-03 17:17:54','admin'),(804,'Joseph FAFA','Added Candidate','2025-06-03 17:23:07','admin'),(805,'Joseph FAFA','Deleted Candidate','6/3/2025 17:23:37','Admin'),(806,'','Deleted Candidate','6/3/2025 17:23:46','Admin'),(807,'Joseph FAFA','Edit Candidate','2025-06-03 17:26:47','admin'),(808,'Joseph FAFA','Edit Candidate','2025-06-03 17:27:22','admin'),(809,'Joseph FAFA','Edit Candidate','2025-06-03 17:29:23','admin'),(810,'Joseph FAFA','Edit Candidate','2025-06-03 17:29:26','admin'),(811,'Joseph FAFA','Edit Candidate','2025-06-03 17:30:34','admin'),(812,'Joseph FAFA','Edit Candidate','2025-06-03 17:30:44','admin'),(813,'Laydee Champagne','Login','2025-06-03 17:36:51','admin'),(814,'Joseph FAFA','Deleted Candidate','6/3/2025 18:8:50','Admin'),(815,'test test','Added Voter','6/3/2025 18:9:6','admin'),(816,'test1 test1','Added Voter','6/3/2025 18:9:24','admin'),(817,'test2 test2','Added Voter','6/3/2025 18:9:42','admin'),(818,' ','Logout','2025-06-03 18:20:05',''),(819,'Laydee Champagne','Login','2025-06-03 18:20:10','admin'),(820,'Laydee Champagne','Login','2025-06-03 18:20:59','admin'),(821,'Laydee Champagne','Login','2025-06-03 18:22:07','admin'),(822,'Laydee Champagne','Login','2025-06-03 18:23:42','admin'),(823,'Jimmuel Aluquin','Added Voter','6/3/2025 18:40:40','admin'),(824,'Eljohn Miranda','Added Voter','6/3/2025 18:41:15','admin'),(825,'Don Aluquin','Added Voter','6/3/2025 18:41:38','admin'),(826,'Joseph Santos','Added Voter','6/3/2025 18:41:54','admin'),(827,'John Arnie Mariano','Added Voter','6/3/2025 18:42:15','admin'),(828,'Aeron Paul Salipsip','Added Voter','6/3/2025 18:42:42','admin'),(829,'Amiel Villanueva','Added Voter','6/3/2025 18:42:57','admin'),(830,'Jeff Ladignon','Added Voter','6/3/2025 18:43:17','admin'),(831,'Vincent Unarce','Added Voter','6/3/2025 18:43:37','admin'),(832,'Laydee Champagne','Added Voter','6/3/2025 18:43:56','admin'),(833,'Laydee Champagne','Added Voter','6/3/2025 18:44:17','admin'),(834,'Joseph Santos','Edit Candidate','2025-06-03 18:47:23','admin'),(835,'Don Emmanuel Aluquin','Edit Candidate','2025-06-03 18:48:02','admin'),(836,'Margarette Roque','Edit Candidate','2025-06-03 18:48:06','admin'),(837,'Kurt Angelo Aragon','Edit Candidate','2025-06-03 18:48:11','admin'),(838,'Sharmaine Blanca','Edit Candidate','2025-06-03 18:48:18','admin'),(839,'Ma.Alyssa Sevilla','Edit Candidate','2025-06-03 18:48:22','admin'),(840,'Cristian Fernandez','Edit Candidate','2025-06-03 18:48:34','admin'),(841,'Cristian Fernandez','Edit Candidate','2025-06-03 18:48:38','admin'),(842,'Kristopher Glenn Martinez','Edit Candidate','2025-06-03 18:48:42','admin'),(843,'Aleacel Postor','Edit Candidate','2025-06-03 18:48:48','admin'),(844,'John Cedrick Melegrito','Edit Candidate','2025-06-03 18:48:54','admin'),(845,'Adrianne Aebes Maligaya','Edit Candidate','2025-06-03 18:48:58','admin'),(846,'Franz Andrei  Villasquez','Edit Candidate','2025-06-03 18:49:02','admin'),(847,'Amiel Angelo Villanueva','Edit Candidate','2025-06-03 18:49:06','admin'),(848,'John Michael Parungao','Edit Candidate','2025-06-03 18:49:10','admin'),(849,'Aeron Paul Salipsip','Edit Candidate','2025-06-03 18:49:17','admin'),(850,'Justine Retiro','Edit Candidate','2025-06-03 18:49:22','admin'),(851,'Cyrell Domingo','Edit Candidate','2025-06-03 18:49:28','admin'),(852,'Vincent Unarce','Edit Candidate','2025-06-03 18:49:44','admin'),(853,'David Tristan Bernal','Edit Candidate','2025-06-03 18:49:54','admin'),(854,'Jessica Villabriga','Edit Candidate','2025-06-03 18:50:00','admin'),(855,'Vincent Francisco','Edit Candidate','2025-06-03 18:50:06','admin'),(856,' ','Logout','2025-06-03 18:50:08',''),(857,'Laydee Champagne','Login','2025-06-03 18:50:13','admin'),(858,'Jeff Ladignon','Edit Candidate','2025-06-03 18:50:26','admin'),(859,'Lanz Andrei Molina','Edit Candidate','2025-06-03 18:50:31','admin'),(860,'Eljohn Miranda','Edit Candidate','2025-06-03 18:50:40','admin'),(861,'John Arnie  Mariano','Edit Candidate','2025-06-03 18:50:48','admin'),(862,'John Riel Parcasio','Edit Candidate','2025-06-03 18:50:55','admin'),(863,'Jerald Torrs','Edit Candidate','2025-06-03 18:51:21','admin'),(864,'Laydee Champagne','Logout','2025-06-03 18:51:44','admin'),(865,'Laydee Champagne','Login','2025-06-03 18:51:48','admin'),(866,'Laydee Champagne','Logout','2025-06-03 18:58:57','admin'),(867,'Laydee Champagne','Login','2025-06-03 18:59:26','admin'),(868,'Laydee Champagne','Login','2025-06-03 19:00:11','admin'),(869,'Laydee Champagne','Login','2025-06-03 19:01:15','admin'),(870,'Laydee Champagne','Login','2025-06-03 19:07:32','admin'),(871,'Laydee Champagne','Login','2025-06-03 19:12:01','admin'),(872,'Laydee Champagne','Logout','2025-06-03 19:26:01','admin'),(873,'Laydee Champagne','Login','2025-06-05 19:17:47','admin'),(874,'Laydee Champagne','Logout','2025-06-05 19:17:59','admin'),(875,'Laydee Champagne','Login','2025-06-05 19:22:24','admin'),(876,'Laydee Champagne','Login','2025-07-06 16:19:06','admin'),(877,'Laydee Champagne','Login','2025-07-31 21:10:36','admin'),(878,'Laydee Champagne','Login','2025-08-01 12:16:38','admin'),(879,'Laydee Champagne','Logout','2025-08-01 12:29:58','admin'),(880,'Laydee Champagne','Login','2025-08-01 12:30:03','admin'),(881,'Laydee Champagne','Logout','2025-08-01 15:07:08','admin'),(882,'Laydee Champagne','Login','2025-08-01 15:10:16','admin'),(883,'Laydee Champagne','Logout','2025-08-01 15:12:12','admin'),(884,'Laydee Champagne','Login','2025-08-01 15:12:17','admin'),(885,'Laydee Champagne','Login','2025-08-02 10:35:08','admin'),(886,'Laydee Champagne','Logout','2025-08-02 11:06:17','admin'),(887,'Laydee Champagne','Login','2025-08-02 11:06:33','admin'),(888,'Laydee Champagne','Logout','2025-08-02 11:35:04','admin'),(889,'Laydee Champagne','Login','2025-08-02 11:35:14','admin'),(890,'Jay Mariano','Deleted Voter','8/2/2025 11:38:29','admin'),(891,'Laydee Champagne','Logout','2025-08-02 11:39:19','admin'),(892,'Laydee Champagne','Login','2025-08-02 11:39:34','admin'),(893,'Laydee Champagne','Logout','2025-08-02 11:39:48','admin'),(894,'Laydee Champagne','Login','2025-08-02 11:40:31','admin'),(895,'Laydee Champagne','Logout','2025-08-02 11:50:18','admin'),(896,'Laydee Champagne','Login','2025-08-02 13:49:50','admin'),(897,'a a','Added Voter','8/2/2025 15:15:15','admin'),(898,' ','Logout','2025-08-02 15:20:40',''),(899,'Laydee Champagne','Login','2025-08-02 15:25:59','admin'),(900,'Laydee Champagne','Login','2025-08-02 15:30:48','admin'),(901,'a a','Added Voter','8/2/2025 15:31:17','admin'),(902,'a a','Added Voter','8/2/2025 15:31:34','admin'),(903,'Laydee Champagne','Login','2025-08-02 15:35:44','admin'),(904,'Laydee Champagne','Login','2025-08-02 20:14:47','admin'),(905,'Laydee Champagne','Logout','2025-08-02 20:15:10','admin'),(906,'Laydee Champagne','Login','2025-08-02 20:25:31','admin'),(907,'Laydee Champagne','Login','2025-08-02 20:26:01','admin'),(908,'Laydee Champagne','Logout','2025-08-02 20:26:05','admin'),(909,'Laydee Champagne','Login','2025-08-02 20:28:00','admin'),(910,'Laydee Champagne','Login','2025-08-02 20:28:55','admin'),(911,'Laydee Champagne','Logout','2025-08-02 20:28:59','admin'),(912,'Laydee Champagne','Login','2025-08-02 20:33:40','admin'),(913,'Laydee Champagne','Logout','2025-08-02 20:33:44','admin'),(914,'Laydee Champagne','Login','2025-08-02 20:35:58','admin'),(915,'Laydee Champagne','Login','2025-08-02 20:36:20','admin'),(916,'Laydee Champagne','Logout','2025-08-02 20:36:26','admin'),(917,'Laydee Champagne','Login','2025-08-02 20:37:50','admin'),(918,'Laydee Champagne','Logout','2025-08-02 20:38:10','admin'),(919,'Laydee Champagne','Login','2025-08-02 20:46:55','admin'),(920,'Jay Marinao','Added Voter','8/2/2025 20:47:18','admin'),(921,'Laydee Champagne','Login','2025-08-02 21:03:59','admin'),(922,'Laydee Champagne','Login','2025-08-02 21:36:50','admin'),(923,'Laydee Champagne','Login','2025-08-03 10:56:06','admin'),(924,'Laydee Champagne','Login','2025-08-03 11:26:23','admin'),(925,'Laydee Champagne','Login','2025-08-03 12:01:53','admin'),(926,' ','Logout','2025-08-03 12:11:34',''),(927,'Laydee Champagne','Login','2025-08-03 12:11:41','admin'),(928,'Laydee Champagne','Login','2025-08-03 17:39:22','admin'),(929,'Laydee Champagne','Login','2025-08-03 21:40:17','admin'),(930,'Laydee Champagne','Login','2025-08-03 21:40:58','admin'),(931,'Laydee Champagne','Login','2025-08-03 21:50:27','admin'),(932,'Laydee Champagne','Login','2025-08-03 22:11:29','admin'),(933,'Laydee Champagne','Logout','2025-08-03 22:12:58','admin'),(934,'Laydee Champagne','Login','2025-08-03 22:13:23','admin'),(935,'Laydee Champagne','Login','2025-08-04 11:20:57','admin'),(936,'Laydee Champagne','Login','2025-08-04 11:24:57','admin'),(937,'Laydee Champagne','Login','2025-08-14 13:21:58','admin'),(938,'Laydee Champagne','Login','2025-08-14 13:31:16','admin'),(939,'Laydee Champagne','Login','2025-09-26 15:04:42','admin'),(940,'Laydee Champagne','Login','2025-09-26 15:08:08','admin'),(941,'Laydee Champagne','Logout','2025-09-26 16:27:14','admin'),(942,'Laydee Champagne','Login','2025-09-26 16:48:48','admin'),(943,'Laydee Champagne','Logout','2025-09-26 16:51:03','admin'),(944,'Laydee Champagne','Login','2025-09-26 16:51:22','admin'),(945,'Laydee Champagne','Logout','2025-09-26 16:57:33','admin'),(946,'Laydee Champagne','Login','2025-09-30 15:16:38','admin'),(947,'Laydee Champagne','Login','2025-09-30 15:27:18','admin'),(948,'Laydee Champagne','Logout','2025-09-30 15:32:45','admin'),(949,'Laydee Champagne','Login','2025-09-30 15:34:36','admin'),(950,'Laydee Champagne','Logout','2025-09-30 15:41:03','admin'),(951,'Laydee Champagne','Login','2025-10-01 16:29:36','admin'),(952,'Laydee Champagne','Logout','2025-10-01 16:30:46','admin'),(953,'Laydee Champagne','Login','2025-10-01 16:31:26','admin'),(954,'Laydee Champagne','Logout','2025-10-01 16:31:58','admin'),(955,'Laydee Champagne','Login','2025-10-07 17:30:06','admin'),(956,'Laydee Champagne','Logout','2025-10-07 17:38:47','admin'),(957,'Laydee Champagne','Login','2025-10-07 17:40:54','admin'),(958,'Laydee Champagne','Logout','2025-10-07 17:41:41','admin'),(959,'Laydee Champagne','Login','2025-10-07 17:41:48','admin'),(960,'Laydee Champagne','Logout','2025-10-07 17:44:09','admin'),(961,'Laydee Champagne','Login','2025-10-07 17:45:01','admin'),(962,'Laydee Champagne','Logout','2025-10-07 17:45:22','admin'),(963,'Laydee Champagne','Login','2025-10-07 17:45:35','admin'),(964,'Laydee Champagne','Logout','2025-10-07 17:47:20','admin'),(965,'Laydee Champagne','Login','2025-10-08 17:24:49','admin'),(966,'Laydee Champagne','Login','2025-10-09 14:38:04','admin'),(967,'MARIANO JOHN ARNIE','Added Voter','10/9/2025 14:50:7','admin'),(968,'MARIANO JOHN ARNIE1','Added Voter','10/9/2025 14:50:7','admin'),(969,'MARIANO JOHN ARNIE1','Deleted Voter','10/9/2025 14:50:29','admin'),(970,'MARIANO JOHN ARNIE','Deleted Voter','10/9/2025 14:50:29','admin'),(971,'MARIANO JOHN ARNIE','Added Voter','10/9/2025 14:51:15','admin'),(972,'MARIANO1 JOHN ARNIE1','Added Voter','10/9/2025 14:51:15','admin'),(973,'MARIANO2 JOHN ARNIE2','Added Voter','10/9/2025 14:51:15','admin'),(974,'MARIANO2 JOHN ARNIE2','Deleted Voter','10/9/2025 14:51:40','admin'),(975,'MARIANO1 JOHN ARNIE1','Deleted Voter','10/9/2025 14:51:40','admin'),(976,'MARIANO JOHN ARNIE','Deleted Voter','10/9/2025 14:51:40','admin'),(977,'Laydee Champagne','Login','2025-10-09 14:56:10','admin'),(978,'Laydee Champagne','Logout','2025-10-09 14:56:22','admin'),(979,'Laydee Champagne','Login','2025-10-09 14:56:36','admin'),(980,'Laydee Champagne','Logout','2025-10-09 14:58:21','admin'),(981,'Laydee Champagne','Login','2025-10-13 00:54:45','admin'),(982,'Laydee Champagne','Login','2025-10-13 01:18:01','admin'),(983,'Carl Justine','Added Voter','10/13/2025 1:49:52','admin'),(984,'Carl Justine','Added Voter','10/13/2025 1:50:53','admin'),(985,'Carl Justine','Added Voter','10/13/2025 1:50:53','admin'),(986,'Carl Justine','Added Voter','10/13/2025 1:50:53','admin'),(987,'justine Justine','Added Voter','10/13/2025 1:50:53','admin'),(988,'Carl Justine','Deleted Voter','10/13/2025 1:51:42','admin'),(989,'justine Justine','Deleted Voter','10/13/2025 1:51:42','admin'),(990,'Carl Justine','Deleted Voter','10/13/2025 1:51:42','admin'),(991,'Carl Justine','Deleted Voter','10/13/2025 1:51:42','admin'),(992,'Carl Justine','Deleted Voter','10/13/2025 1:51:42','admin'),(993,'Denmark delacruz','Deleted Candidate','10/13/2025 1:52:31','Admin'),(994,'Kevin Morales','Deleted Candidate','10/13/2025 1:52:31','Admin'),(995,'Skylar Andrews','Deleted Candidate','10/13/2025 1:52:31','Admin'),(996,'Theodoraemon Boyer','Deleted Candidate','10/13/2025 1:52:31','Admin'),(997,'Theodora Smith','Deleted Candidate','10/13/2025 1:52:31','Admin'),(998,'Theodora McKee','Deleted Candidate','10/13/2025 1:52:31','Admin'),(999,'Alaric Burton','Deleted Candidate','10/13/2025 1:52:31','Admin'),(1000,'Theo Smith','Deleted Candidate','10/13/2025 1:52:31','Admin'),(1001,'Kevin Boyer','Deleted Candidate','10/13/2025 1:52:31','Admin'),(1002,'Smith Andrews','Deleted Candidate','10/13/2025 1:52:31','Admin'),(1003,'Theodora Boyer','Deleted Candidate','10/13/2025 1:52:31','Admin'),(1004,'Frankie Bonilla','Deleted Candidate','10/13/2025 1:52:31','Admin'),(1005,'Nancy Knapp','Deleted Candidate','10/13/2025 1:52:31','Admin'),(1006,'Leandra Valencia','Deleted Candidate','10/13/2025 1:52:31','Admin'),(1007,'Rebecca Parsons','Deleted Candidate','10/13/2025 1:52:31','Admin'),(1008,'Curtis Smith','Deleted Candidate','10/13/2025 1:53:1','Admin'),(1009,'Aaron Norris','Deleted Candidate','10/13/2025 1:53:1','Admin'),(1010,'Arielle Kennedy','Deleted Candidate','10/13/2025 1:53:1','Admin'),(1011,'Wally Bayola','Deleted Candidate','10/13/2025 1:53:1','Admin'),(1012,'Alaric Boyer','Deleted Candidate','10/13/2025 1:53:1','Admin'),(1013,'Curtis Rice','Deleted Candidate','10/13/2025 1:53:1','Admin'),(1014,'ca ca','Added Candidate','2025-10-13 01:59:58','admin'),(1015,'ca ca','Edit Candidate','2025-10-13 02:02:40','admin'),(1016,'ca ca','Edit Candidate','2025-10-13 02:03:30','admin'),(1017,'ca ca','Edit Candidate','2025-10-13 02:03:33','admin'),(1018,'ca ca','Edit Candidate','2025-10-13 02:03:42','admin'),(1019,'ca ca','Deleted Candidate','10/13/2025 2:3:42','Admin'),(1020,'312 123','Added Voter','10/13/2025 3:17:2','admin'),(1021,'Carl Justine','Added Voter','10/13/2025 3:19:21','admin'),(1022,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1023,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1024,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1025,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1026,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1027,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1028,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1029,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1030,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1031,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1032,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1033,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1034,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1035,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1036,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1037,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1038,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1039,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1040,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1041,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1042,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1043,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1044,'Carl Justine','Added Voter','10/13/2025 3:23:26','admin'),(1045,'Lady Eranista','Login','2025-10-13 03:58:04','admin'),(1046,'ca ca','Added Candidate','2025-10-13 03:58:15','admin'),(1047,'ca ca','Added Candidate','2025-10-13 03:58:26','admin'),(1048,'ca ca','Deleted Candidate','10/13/2025 3:58:26','Admin'),(1049,'ca ca','Deleted Candidate','10/13/2025 3:58:26','Admin'),(1050,'Emory Henson','Added Candidate','2025-10-13 04:07:31','admin'),(1051,'Demi Conley','Added Candidate','2025-10-13 04:09:24','admin'),(1052,'Oakleigh Berger','Added Candidate','2025-10-13 04:10:18','admin'),(1053,'Katie Olson','Added Candidate','2025-10-13 04:11:28','admin'),(1054,'Mallory Morales','Added Candidate','2025-10-13 04:12:18','admin'),(1055,'Mara Bartlett','Added Candidate','2025-10-13 04:13:08','admin'),(1056,'Heaven Ibarra','Added Candidate','2025-10-13 04:13:44','admin'),(1057,'Amayah Harding','Added Candidate','2025-10-13 04:14:17','admin'),(1058,'Lorelai Booth','Added Candidate','2025-10-13 04:15:23','admin'),(1059,'Brynn Alexander','Added Candidate','2025-10-13 04:16:03','admin'),(1060,'Kyleigh Bonilla','Added Candidate','2025-10-13 04:16:41','admin'),(1061,'Myra Krueger','Added Candidate','2025-10-13 04:17:13','admin'),(1062,'Janelle Palacios','Added Candidate','2025-10-13 04:17:43','admin'),(1063,'Lea Fox','Added Candidate','2025-10-13 04:18:16','admin'),(1064,'Mackenzie Fischer','Added Candidate','2025-10-13 04:18:43','admin'),(1065,'Keily Lozano','Added Candidate','2025-10-13 04:19:14','admin'),(1066,'Justice Long','Added Candidate','2025-10-13 04:20:00','admin'),(1067,'Rebekah Rodgers','Added Candidate','2025-10-13 04:20:34','admin'),(1068,'Myla Figueroa','Added Candidate','2025-10-13 04:21:02','admin'),(1069,'Winter Heath','Added Candidate','2025-10-13 04:21:32','admin'),(1070,'Kenzie Chase','Added Candidate','2025-10-13 04:22:06','admin'),(1071,'Angie Lara','Added Candidate','2025-10-13 04:22:37','admin'),(1072,'Giselle Chang','Added Candidate','2025-10-13 04:23:15','admin'),(1073,'Payton Dickerson','Added Candidate','2025-10-13 04:23:46','admin'),(1074,'Aubrey Morse','Added Candidate','2025-10-13 04:24:20','admin'),(1075,'Elina McBride','Added Candidate','2025-10-13 04:25:08','admin'),(1076,'Zhuri Bond','Added Candidate','2025-10-13 04:25:35','admin'),(1077,'Ariyah Buchanan','Added Candidate','2025-10-13 04:26:09','admin'),(1078,'Enrique Merritt','Added Candidate','2025-10-13 04:27:06','admin'),(1079,'Emory Henson','Deleted Candidate','10/13/2025 4:27:6','Admin'),(1080,'Oakleigh Berger','Deleted Candidate','10/13/2025 4:27:6','Admin'),(1081,'Demi Conley','Deleted Candidate','10/13/2025 4:27:6','Admin'),(1082,'Kenzie Chase','Edit Candidate','2025-10-13 04:27:51','admin'),(1083,'Cory Nicholson','Added Candidate','2025-10-13 04:28:16','admin'),(1084,'Van Heath','Added Candidate','2025-10-13 04:28:41','admin'),(1085,'Aiden Zamora','Added Candidate','2025-10-13 04:29:19','admin'),(1086,'Brock Church','Added Candidate','2025-10-13 04:29:43','admin'),(1087,'Myles Weeks','Added Candidate','2025-10-13 04:30:37','admin'),(1088,'Carl Justine','Deleted Voter','10/13/2025 4:31:15','admin'),(1089,'Carl Justine','Deleted Voter','10/13/2025 4:31:15','admin'),(1090,'Carl Justine','Deleted Voter','10/13/2025 4:31:15','admin'),(1091,'Carl Justine','Deleted Voter','10/13/2025 4:31:15','admin'),(1092,'Carl Justine','Deleted Voter','10/13/2025 4:31:15','admin'),(1093,'Carl Justine','Deleted Voter','10/13/2025 4:31:15','admin'),(1094,'Carl Justine','Deleted Voter','10/13/2025 4:31:15','admin'),(1095,'Carl Justine','Deleted Voter','10/13/2025 4:31:15','admin'),(1096,'Carl Justine','Deleted Voter','10/13/2025 4:31:15','admin'),(1097,'Carl Justine','Deleted Voter','10/13/2025 4:31:15','admin'),(1098,'Laydee Champagne','Login','2025-10-13 04:34:52','admin'),(1099,'Carl Justine','Deleted Voter','10/13/2025 4:35:9','admin'),(1100,'Carl Justine','Deleted Voter','10/13/2025 4:35:9','admin'),(1101,'Carl Justine','Deleted Voter','10/13/2025 4:35:9','admin'),(1102,'Carl Justine','Deleted Voter','10/13/2025 4:35:9','admin'),(1103,'Carl Justine','Deleted Voter','10/13/2025 4:35:9','admin'),(1104,'Carl Justine','Deleted Voter','10/13/2025 4:35:9','admin'),(1105,'Carl Justine','Deleted Voter','10/13/2025 4:35:9','admin'),(1106,'Carl Justine','Deleted Voter','10/13/2025 4:35:9','admin'),(1107,'Carl Justine','Deleted Voter','10/13/2025 4:35:9','admin'),(1108,'Carl Justine','Deleted Voter','10/13/2025 4:35:9','admin'),(1109,'Carl Justine','Deleted Voter','10/13/2025 4:38:16','admin'),(1110,'Carl Justine','Deleted Voter','10/13/2025 4:38:16','admin'),(1111,'Carl Justine','Deleted Voter','10/13/2025 4:38:16','admin'),(1112,'Carl Justine','Deleted Voter','10/13/2025 4:38:16','admin'),(1113,'Jeff Ladignon','Deleted Voter','10/13/2025 4:38:16','admin'),(1114,'Amiel Villanueva','Deleted Voter','10/13/2025 4:38:16','admin'),(1115,'Aeron Paul Salipsip','Deleted Voter','10/13/2025 4:38:16','admin'),(1116,'Don Aluquin','Deleted Voter','10/13/2025 4:38:16','admin'),(1117,'Joseph Santos','Deleted Voter','10/13/2025 4:38:16','admin'),(1118,'John Arnie Mariano','Deleted Voter','10/13/2025 4:38:16','admin'),(1119,'312 123','Deleted Voter','10/13/2025 4:38:16','admin'),(1120,'Jay Marinao','Deleted Voter','10/13/2025 4:38:16','admin'),(1121,'Vincent Unarce','Deleted Voter','10/13/2025 4:38:16','admin'),(1122,'Laydee Champagne','Deleted Voter','10/13/2025 4:38:16','admin'),(1123,'Laydee Champagne','Deleted Voter','10/13/2025 4:38:16','admin'),(1124,'Eljohn Miranda','Deleted Voter','10/13/2025 4:38:16','admin'),(1125,'Jimmuel Aluquin','Deleted Voter','10/13/2025 4:38:16','admin'),(1126,'Carl Justine','Added Voter','10/13/2025 4:39:20','admin'),(1127,'Laydee Champagne','Login','2025-10-13 05:08:51','admin'),(1128,'Denmark Morales','Added Voter','10/13/2025 5:9:3','admin'),(1129,'Laydee Champagne','Login','2025-10-13 05:13:05','admin'),(1130,'Laydee Champagne','Logout','2025-10-13 05:14:15','admin'),(1131,'Kat CSDL','Login','2025-10-13 05:39:07','admin'),(1132,'Laydee Champagne','Login','2025-10-13 05:49:01','admin'),(1133,'Denmark Morales','Added Candidate','2025-10-13 05:49:24','admin'),(1134,'Laydee Champagne','Logout','2025-10-13 05:49:33','admin'),(1135,'Kat CSDL','Login','2025-10-13 05:49:43','admin'),(1136,'Kat CSDL','Logout','2025-10-13 05:51:02','admin'),(1137,'Kat CSDL','Login','2025-10-13 05:51:06','admin'),(1138,'Laydee Champagne','Login','2025-10-13 05:51:36','admin'),(1139,'Denmark Heath','Added Candidate','2025-10-13 06:06:58','admin'),(1140,'Laydee Champagne','Logout','2025-10-13 06:07:19','admin'),(1141,'Kat CSDL','Login','2025-10-13 06:07:29','admin'),(1142,'Kat CSDL','Logout','2025-10-13 06:07:57','admin'),(1143,'Laydee Champagne','Login','2025-10-17 03:34:52','admin'),(1144,'Laydee Champagne','Logout','2025-10-17 03:35:01','admin'),(1145,'Laydee Champagne','Login','2025-10-17 03:35:08','admin'),(1146,'Cory Nicholson','Deleted Candidate','10/16/2025 21:35:21','Admin'),(1147,'Van Heath','Deleted Candidate','10/16/2025 21:35:31','Admin'),(1148,'Laydee Champagne','Logout','2025-10-17 03:39:12','admin'),(1149,'Laydee Champagne','Login','2025-10-17 03:39:29','admin'),(1150,'Laydee Champagne','Login','2025-10-17 13:15:24','admin'),(1151,'k k','Deleted Voter','10/17/2025 13:51:14','admin'),(1152,'df dfd','Deleted Candidate','10/17/2025 7:55:29','Admin'),(1153,'d d','Deleted Candidate','10/17/2025 7:55:32','Admin'),(1154,'Shaira Fernando','Deleted Candidate','10/17/2025 8:55:03','Admin'),(1155,'Aiden Zamora','Deleted Candidate','10/17/2025 9:18:05','admin'),(1156,'Laydee Champagne','Logout','2025-10-17 17:07:18','admin'),(1157,'Laydee Champagne','Login','2025-10-17 17:07:28','admin'),(1158,'Laydee Champagne','Logout','2025-10-17 17:07:51','admin'),(1159,'Kat CSDL','Login','2025-10-17 17:08:41','admin'),(1160,'Laydee Champagne','Login','2025-10-17 17:35:47','admin'),(1161,'Kat CSDL','Logout','2025-10-17 17:38:14','admin'),(1162,'Kat CSDL','Login','2025-10-17 17:38:21','admin'),(1163,'Kat CSDL','Logout','2025-10-17 18:04:25','admin'),(1164,'Kat CSDL','Login','2025-10-17 18:04:32','admin'),(1165,'Theo Ocapo','Deleted Voter','10/17/2025 18:6:1','admin'),(1166,'Kat CSDL','Logout','2025-10-17 23:59:46','admin'),(1167,'Kat CSDL','Login','2025-10-17 23:59:54','admin'),(1168,'Kat CSDL','Logout','2025-10-18 00:21:03','admin'),(1169,'Kat CSDL','Login','2025-10-18 00:21:16','admin'),(1170,'Kat CSDL','Login','2025-10-18 00:33:04','admin'),(1171,'Kat CSDL','Logout','2025-10-18 02:14:30','admin'),(1172,'Laydee Champagne','Login','2025-10-18 02:17:59','admin'),(1173,'Kat CSDL','Logout','2025-10-18 04:48:26','admin'),(1174,'Kat CSDL','Login','2025-10-18 04:48:33','admin'),(1175,'Theo ocampo','Deleted Voter','10/18/2025 7:4:48','admin'),(1176,'Laydee Champagne','Logout','2025-10-18 13:53:47','admin'),(1177,'Laydee Champagne','Login','2025-10-18 13:54:00','admin'),(1178,'Brock Church','Deleted Candidate','10/18/2025 7:54:15','Admin'),(1179,'Laydee Champagne','Logout','2025-10-18 13:55:48','admin'),(1180,'Kat CSDL','Login','2025-10-18 14:01:55','admin'),(1181,'Laydee Champagne','Login','2025-10-18 14:05:08','admin'),(1182,'Laydee Champagne','Login','2025-10-18 16:05:45','admin'),(1183,'Kat CSDL','Login','2025-10-18 16:10:05','admin'),(1184,'Theo ','Deleted Voter','10/18/2025 16:22:22','admin'),(1185,'Laydee Champagne','Login','2025-10-18 21:57:35','admin'),(1186,'theo ','Deleted Voter','10/18/2025 21:57:38','admin'),(1187,'Laydee Champagne','Login','2025-10-18 22:12:14','admin'),(1188,'theo ','Deleted Voter','10/18/2025 22:12:16','admin'),(1189,'theo ','Deleted Voter','10/18/2025 22:30:28','admin'),(1190,'theo ','Deleted Voter','10/18/2025 23:11:26','admin'),(1191,'Laydee Champagne','Login','2025-10-19 00:50:04','admin'),(1192,'Kat CSDL','Login','2025-10-19 00:59:01','admin'),(1193,'theo ocampo','Deleted Candidate','10/18/2025 21:38:23','Admin'),(1194,'kkkkk hbnn','Deleted Candidate','10/18/2025 21:43:57','Admin'),(1195,'Laydee Champagne','Login','2025-10-19 14:56:07','admin'),(1196,'Laydee Champagne','Logout','2025-10-19 21:30:06','admin'),(1197,'Laydee Champagne','Login','2025-10-19 21:30:28','admin'),(1198,'Laydee Champagne','Logout','2025-10-19 21:30:29','admin'),(1199,'Kat CSDL','Login','2025-10-19 21:30:55','admin'),(1200,'Laydee Champagne','Login','2025-10-19 21:32:29','admin'),(1201,'lady ','Deleted Voter','10/19/2025 21:31:36','admin'),(1202,'Carla ','Deleted Voter','10/19/2025 21:31:36','admin'),(1203,'Laydee Champagne','Login','2025-10-19 22:20:56','admin'),(1204,'Laydee Champagne','Login','2025-10-19 23:05:41','admin'),(1205,'Laydee Champagne','Logout','2025-10-20 01:26:12','admin'),(1206,'Laydee Champagne','Login','2025-10-20 02:17:32','admin'),(1207,'Kat CSDL','Login','2025-10-20 12:06:15','admin'),(1208,'Laydee Champagne','Login','2025-10-20 12:07:44','admin'),(1209,'Denmark ocampo','Edit Candidate','2025-10-20 12:08:27','admin'),(1210,'Denmark Morales','Edit Candidate','2025-10-20 12:08:40','admin'),(1211,'Sofia manabat','Edit Candidate','2025-10-20 12:08:59','admin'),(1212,'Carl Palma','Edit Candidate','2025-10-20 12:09:41','admin'),(1213,'LADY ERANISTA','Edit Candidate','2025-10-20 12:10:33','admin'),(1214,'SOFIA MANABAT','Edit Candidate','2025-10-20 12:25:44','admin'),(1215,'DENMARK MORALES','Edit Candidate','2025-10-20 12:26:10','admin'),(1216,'juan dela cruz','Edit Candidate','2025-10-20 12:26:40','admin'),(1217,'Lady Eranista','Logout','2025-10-20 12:35:57','admin'),(1218,'Lady Eranista','Login','2025-10-20 12:42:00','admin'),(1219,'Kat CSDL','Login','2025-10-20 12:58:22','admin'),(1220,'DENMARK MORALES','Edit Candidate','2025-10-20 13:16:28','admin'),(1221,'JOHN LIPIT','Edit Candidate','2025-10-20 13:17:47','admin'),(1222,'MARY MABALE','Edit Candidate','2025-10-20 13:18:52','admin'),(1223,'MARA HERNANDEZ','Edit Candidate','2025-10-20 13:20:02','admin'),(1224,'KYLIE  JENNER','Edit Candidate','2025-10-20 13:21:44','admin'),(1225,'NADINE LUSTRE','Edit Candidate','2025-10-20 13:23:29','admin'),(1226,'LADY ERANISTA','Edit Candidate','2025-10-20 13:24:48','admin'),(1227,'LADY ERANISTA','Edit Candidate','2025-10-20 13:25:15','admin'),(1228,'JAMES REID','Edit Candidate','2025-10-20 13:31:26','admin'),(1229,'DARREN ESPANTO','Edit Candidate','2025-10-20 14:07:38','admin'),(1230,'YENG CONSTANTINO','Edit Candidate','2025-10-20 14:08:06','admin'),(1231,'KIM CHUI','Edit Candidate','2025-10-20 14:08:23','admin'),(1232,'VICE GANDA','Edit Candidate','2025-10-20 14:09:08','admin'),(1233,'ANGEL LOCSIN','Edit Candidate','2025-10-20 14:10:04','admin'),(1234,'VHONG NAVARRO','Edit Candidate','2025-10-20 14:12:00','admin'),(1235,'ANNE CURTIS','Edit Candidate','2025-10-20 14:12:27','admin'),(1236,'JUGS JUGUETA','Edit Candidate','2025-10-20 14:13:27','admin'),(1237,'ION PEREZ','Edit Candidate','2025-10-20 14:14:19','admin'),(1238,'CIANNE DOMINGUEZ','Edit Candidate','2025-10-20 14:15:20','admin'),(1239,'JACKIE GONZAGA','Edit Candidate','2025-10-20 14:16:34','admin'),(1240,'RYAN BANG','Edit Candidate','2025-10-20 14:17:16','admin'),(1241,'TEDDY CORPUZ','Edit Candidate','2025-10-20 14:18:14','admin'),(1242,'Lady Eranista','Login','2025-10-20 14:57:01','admin'),(1243,'Kat CSDL','Login','2025-10-20 15:04:57','admin'),(1244,'Lady Eranista','Login','2025-10-20 23:26:46','admin'),(1245,'qwe qwe','Edit Candidate','2025-10-20 23:46:21','admin'),(1246,'qwe qwe','Edit Candidate','2025-10-20 23:49:05','admin'),(1247,'Lady Eranista','Login','2025-10-21 07:09:54','admin'),(1248,'Lady ','Deleted Voter','10/21/2025 9:57:46','admin'),(1249,'Kat CSDL','Logout','2025-10-21 10:21:11','admin');
/*!40000 ALTER TABLE `history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_settings`
--

DROP TABLE IF EXISTS `system_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_settings`
--

LOCK TABLES `system_settings` WRITE;
/*!40000 ALTER TABLE `system_settings` DISABLE KEYS */;
INSERT INTO `system_settings` VALUES (1,'voting_enabled','1','2025-10-21 00:22:04','2025-10-21 00:32:46'),(2,'maintenance_mode','0','2025-10-21 00:22:04','2025-10-21 00:57:38'),(3,'maintenance_message','System is under maintenance. Please try again later.','2025-10-21 00:22:04','2025-10-21 00:22:04');
/*!40000 ALTER TABLE `system_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `User_id` int(11) NOT NULL,
  `FirstName` varchar(100) NOT NULL,
  `LastName` varchar(100) NOT NULL,
  `UserName` varchar(100) NOT NULL,
  `Password` varchar(100) NOT NULL,
  `User_Type` varchar(50) NOT NULL,
  `Position` varchar(100) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (6,'Lady','Eranista','admin','12345678','admin','Admin'),(13,'John','Leabres','John','12345','admin','Secretary Officer'),(12,'Evelyn ','Juliano','evelyn','12345','admin','Faculty Officer'),(14,'Isaiah','Mizona','Isaiah','12345','admin','Election Officer 1'),(15,'Kat','CSDL','Kat','12345','admin','CSDL Officer'),(16,'Laydee','Champagne','Laydee','12345','admin','CSDL Officer');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `voter_ballots`
--

DROP TABLE IF EXISTS `voter_ballots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `voter_ballots` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `voter_id` int(11) NOT NULL,
  `school_id` varchar(50) DEFAULT NULL,
  `candidate_id` int(11) NOT NULL,
  `position` varchar(100) DEFAULT NULL,
  `vote_date` date DEFAULT NULL,
  `vote_time` time DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_voter` (`voter_id`),
  KEY `idx_school` (`school_id`),
  KEY `idx_candidate` (`candidate_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `voter_ballots`
--

LOCK TABLES `voter_ballots` WRITE;
/*!40000 ALTER TABLE `voter_ballots` DISABLE KEYS */;
INSERT INTO `voter_ballots` VALUES (1,178,'01-1920-056090',323,'Governor','2025-10-21','09:18:17','2025-10-21 01:18:17'),(2,178,'01-1920-056090',326,'President','2025-10-21','09:18:17','2025-10-21 01:18:17'),(3,178,'01-1920-056090',313,'Representative','2025-10-21','09:18:17','2025-10-21 01:18:17'),(4,178,'01-1920-056090',298,'Secretary','2025-10-21','09:18:17','2025-10-21 01:18:17'),(5,178,'01-1920-056090',306,'Social-Media Officer','2025-10-21','09:18:17','2025-10-21 01:18:17'),(6,178,'01-1920-056090',301,'Treasurer','2025-10-21','09:18:17','2025-10-21 01:18:17'),(7,178,'01-1920-056090',294,'Vice-Governor','2025-10-21','09:18:17','2025-10-21 01:18:17'),(8,178,'01-1920-056090',285,'Vice-President','2025-10-21','09:18:17','2025-10-21 01:18:17');
/*!40000 ALTER TABLE `voter_ballots` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `voters`
--

DROP TABLE IF EXISTS `voters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `voters` (
  `VoterID` int(11) NOT NULL AUTO_INCREMENT,
  `FirstName` varchar(150) NOT NULL,
  `LastName` varchar(150) NOT NULL,
  `MiddleName` varchar(100) NOT NULL,
  `Username` varchar(100) NOT NULL,
  `Password` varchar(100) NOT NULL,
  `Email` varchar(150) NOT NULL,
  `Year` varchar(100) NOT NULL,
  `Course` varchar(255) DEFAULT NULL,
  `Department` varchar(16) DEFAULT NULL,
  `Campus` varchar(32) DEFAULT NULL,
  `Status` varchar(20) NOT NULL,
  `SchoolID` varchar(100) NOT NULL,
  `Verified` enum('Verified','Unverified') NOT NULL DEFAULT 'Unverified',
  `OTP` varchar(8) DEFAULT NULL,
  `OTPExpiry` datetime DEFAULT NULL,
  `DateVoted` varchar(50) NOT NULL,
  `TimeVoted` varchar(50) NOT NULL,
  `Room` varchar(100) NOT NULL,
  PRIMARY KEY (`VoterID`),
  KEY `idx_voters_email` (`Email`),
  KEY `idx_voters_schoolid` (`SchoolID`)
) ENGINE=MyISAM AUTO_INCREMENT=179 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `voters`
--

LOCK TABLES `voters` WRITE;
/*!40000 ALTER TABLE `voters` DISABLE KEYS */;
INSERT INTO `voters` VALUES (148,'Carl','Justine','Palma','calu.palma.au@phinmaed.com','01-1920-05053','','4th year',NULL,NULL,NULL,'Unvoted','01-1920-05053','Verified',NULL,NULL,'','',''),(149,'Denmark','Morales','G','southphinmaau@gmail.com','12-1234-12345','','1st year',NULL,NULL,NULL,'Unvoted','12-1234-12345','Verified',NULL,NULL,'','',''),(177,'Justine','Tabunan','','jues.tabunan.au@phinmaed.com','123123123','jues.tabunan.au@phinmaed.com','4th year','Bachelor of Science in Information Technology','CIT','Au South','Unvoted','01-2122-037474','Verified',NULL,NULL,'','',''),(178,'Theo','Ocampo','','jeso.ocampo.au@phinmaed.com','12345678','jeso.ocampo.au@phinmaed.com','3rd Year','Bachelor of Science in Information Technology','CIT','AU South','Voted','01-1920-056090','Verified',NULL,NULL,'2025-10-21','09:18:17','');
/*!40000 ALTER TABLE `voters` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `votes`
--

DROP TABLE IF EXISTS `votes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `votes` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `CandidateID` int(11) NOT NULL,
  `votes` int(11) NOT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=MyISAM AUTO_INCREMENT=582 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `votes`
--

LOCK TABLES `votes` WRITE;
/*!40000 ALTER TABLE `votes` DISABLE KEYS */;
INSERT INTO `votes` VALUES (574,323,1),(575,326,1),(576,313,1),(577,298,1),(578,306,1),(579,301,1),(580,294,1),(581,285,1);
/*!40000 ALTER TABLE `votes` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-10-26  0:17:13
