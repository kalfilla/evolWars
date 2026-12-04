# MySQL-Front 3.2  (Build 14.8)

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES latin1 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='SYSTEM' */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE */;
/*!40101 SET SQL_MODE='' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES */;
/*!40103 SET SQL_NOTES='ON' */;


# Host: 82.194.71.228    Database: natural
# ------------------------------------------------------
# Server version 4.1.15-Debian_0.dotdeb.1-log

#
# Table structure for table ew_avisos
#

CREATE TABLE `ew_avisos` (
  `id` int(11) NOT NULL auto_increment,
  `user` varchar(10) NOT NULL default '',
  `aviso` text NOT NULL,
  `fecha` datetime NOT NULL default '0000-00-00 00:00:00',
  `prioridad` int(1) NOT NULL default '0',
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

#
# Dumping data for table ew_avisos
#

INSERT INTO `ew_avisos` VALUES (8,'kal_fa','Proxima revision prevista para finales de mayo','2007-05-10 09:17:20',2);

#
# Table structure for table ew_convocados
#

CREATE TABLE `ew_convocados` (
  `user` varchar(10) NOT NULL default '',
  `war` int(11) NOT NULL default '0',
  `joined` datetime NOT NULL default '0000-00-00 00:00:00',
  `status` varchar(20) NOT NULL default '',
  PRIMARY KEY  (`user`,`war`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

#
# Dumping data for table ew_convocados
#

INSERT INTO `ew_convocados` VALUES ('baliant',8,'2006-10-29 04:47:32','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',10,'2006-10-31 04:13:53','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',11,'2006-11-02 03:04:12','nodisponible');
INSERT INTO `ew_convocados` VALUES ('baliant',14,'2006-11-03 02:47:13','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',15,'2006-11-05 02:36:32','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',16,'2006-11-06 06:00:19','nodisponible');
INSERT INTO `ew_convocados` VALUES ('baliant',17,'2006-11-06 06:00:30','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',18,'2006-11-06 06:00:40','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',20,'2006-11-06 09:22:03','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',21,'2006-11-07 09:54:12','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',22,'2006-11-08 05:30:11','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',23,'2006-11-12 02:56:49','nodisponible');
INSERT INTO `ew_convocados` VALUES ('baliant',24,'2006-11-16 03:07:48','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',27,'2006-11-20 07:17:59','nodisponible');
INSERT INTO `ew_convocados` VALUES ('baliant',28,'2006-11-20 07:18:18','nodisponible');
INSERT INTO `ew_convocados` VALUES ('baliant',29,'2006-11-20 07:18:25','nodisponible');
INSERT INTO `ew_convocados` VALUES ('baliant',30,'2006-11-20 07:18:30','nodisponible');
INSERT INTO `ew_convocados` VALUES ('baliant',32,'2006-11-28 08:24:47','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',33,'2006-11-28 08:24:57','nodisponible');
INSERT INTO `ew_convocados` VALUES ('baliant',34,'2006-11-28 08:25:11','nodisponible');
INSERT INTO `ew_convocados` VALUES ('baliant',36,'2006-12-04 09:03:52','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',37,'2006-12-04 09:03:56','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',38,'2006-12-04 09:03:59','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',39,'2006-12-04 09:04:02','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',41,'2006-12-12 02:24:50','nodisponible');
INSERT INTO `ew_convocados` VALUES ('baliant',42,'2006-12-12 02:24:21','nodisponible');
INSERT INTO `ew_convocados` VALUES ('baliant',43,'2006-12-12 02:24:14','nodisponible');
INSERT INTO `ew_convocados` VALUES ('baliant',44,'2007-01-01 04:23:21','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',48,'2007-01-22 09:23:34','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',53,'2007-01-26 02:59:39','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',60,'2007-02-05 09:32:39','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',65,'2007-02-11 02:40:11','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',71,'2007-02-18 02:38:16','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',73,'2007-02-18 02:37:44','disponible');
INSERT INTO `ew_convocados` VALUES ('baliant',123,'2007-03-20 06:29:20','nodisponible');
INSERT INTO `ew_convocados` VALUES ('bet4',117,'2007-03-18 04:20:52','disponible');
INSERT INTO `ew_convocados` VALUES ('bet4',123,'2007-03-20 01:35:42','disponible');
INSERT INTO `ew_convocados` VALUES ('bet4',130,'2007-03-30 04:05:36','disponible');
INSERT INTO `ew_convocados` VALUES ('bet4',131,'2007-03-30 04:05:32','disponible');
INSERT INTO `ew_convocados` VALUES ('bet4',141,'2007-04-17 11:55:40','disponible');
INSERT INTO `ew_convocados` VALUES ('bet4',143,'2007-04-19 02:27:22','nodisponible');
INSERT INTO `ew_convocados` VALUES ('bet4',146,'2007-04-23 12:22:58','disponible');
INSERT INTO `ew_convocados` VALUES ('bet4',147,'2007-04-23 12:37:06','disponible');
INSERT INTO `ew_convocados` VALUES ('bet4',148,'2007-04-23 12:37:18','disponible');
INSERT INTO `ew_convocados` VALUES ('broket',123,'2007-03-20 04:45:24','disponible');
INSERT INTO `ew_convocados` VALUES ('broket',130,'2007-03-30 04:41:48','disponible');
INSERT INTO `ew_convocados` VALUES ('broket',131,'2007-03-30 04:41:37','disponible');
INSERT INTO `ew_convocados` VALUES ('charlie',14,'2006-11-03 09:12:29','disponible');
INSERT INTO `ew_convocados` VALUES ('charlie',24,'2006-11-18 01:38:19','nodisponible');
INSERT INTO `ew_convocados` VALUES ('duende',66,'2007-02-12 09:19:44','disponible');
INSERT INTO `ew_convocados` VALUES ('duende',67,'2007-02-12 09:19:55','disponible');
INSERT INTO `ew_convocados` VALUES ('duende',68,'2007-02-12 09:19:59','disponible');
INSERT INTO `ew_convocados` VALUES ('duende',69,'2007-02-12 09:20:07','disponible');
INSERT INTO `ew_convocados` VALUES ('duende',75,'2007-02-22 08:28:43','disponible');
INSERT INTO `ew_convocados` VALUES ('duende',76,'2007-02-22 08:27:28','disponible');
INSERT INTO `ew_convocados` VALUES ('duende',78,'2007-02-22 08:29:24','disponible');
INSERT INTO `ew_convocados` VALUES ('duende',81,'2007-02-26 06:05:33','disponible');
INSERT INTO `ew_convocados` VALUES ('duende',83,'2007-02-26 06:05:43','disponible');
INSERT INTO `ew_convocados` VALUES ('elmo',7,'2006-10-29 08:34:51','disponible');
INSERT INTO `ew_convocados` VALUES ('elmo',8,'2006-10-29 08:32:28','disponible');
INSERT INTO `ew_convocados` VALUES ('elmo',11,'2006-11-02 04:52:53','nodisponible');
INSERT INTO `ew_convocados` VALUES ('elmo',14,'2006-11-03 05:25:08','disponible');
INSERT INTO `ew_convocados` VALUES ('elmo',15,'2006-11-05 02:35:12','disponible');
INSERT INTO `ew_convocados` VALUES ('elmo',24,'2006-11-17 04:56:24','disponible');
INSERT INTO `ew_convocados` VALUES ('elmo',27,'2006-11-20 09:25:22','nodisponible');
INSERT INTO `ew_convocados` VALUES ('elmo',28,'2006-11-20 09:25:34','disponible');
INSERT INTO `ew_convocados` VALUES ('elmo',29,'2006-11-20 09:25:45','disponible');
INSERT INTO `ew_convocados` VALUES ('elmo',30,'2006-11-20 09:25:57','disponible');
INSERT INTO `ew_convocados` VALUES ('elmo',44,'2006-12-31 05:35:58','disponible');
INSERT INTO `ew_convocados` VALUES ('elmo',45,'2006-12-31 05:36:10','disponible');
INSERT INTO `ew_convocados` VALUES ('elmo',49,'2007-01-23 04:50:50','disponible');
INSERT INTO `ew_convocados` VALUES ('elmo',50,'2007-01-23 04:51:00','disponible');
INSERT INTO `ew_convocados` VALUES ('elmo',51,'2007-01-23 04:51:04','disponible');
INSERT INTO `ew_convocados` VALUES ('elmo',53,'2007-01-24 05:54:39','disponible');
INSERT INTO `ew_convocados` VALUES ('harakiri',33,'2006-11-29 03:57:15','disponible');
INSERT INTO `ew_convocados` VALUES ('harakiri',34,'2006-11-29 03:57:20','disponible');
INSERT INTO `ew_convocados` VALUES ('harakiri',35,'2006-12-03 06:12:15','disponible');
INSERT INTO `ew_convocados` VALUES ('harakiri',39,'2006-12-07 02:05:06','disponible');
INSERT INTO `ew_convocados` VALUES ('harakiri',54,'2007-01-28 06:31:57','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',22,'2006-11-14 11:24:07','nodisponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',24,'2006-11-16 07:15:36','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',25,'2006-11-16 07:15:27','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',26,'2006-11-16 07:14:49','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',30,'2006-11-22 11:13:16','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',31,'2006-11-27 08:57:11','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',33,'2006-11-27 08:57:24','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',34,'2006-11-27 08:57:28','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',35,'2006-12-03 05:29:23','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',36,'2006-12-04 08:33:56','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',39,'2006-12-07 03:23:21','nodisponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',43,'2006-12-14 10:32:00','nodisponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',44,'2007-01-01 03:35:17','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',48,'2007-01-22 09:54:20','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',49,'2007-01-22 09:54:32','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',50,'2007-01-22 09:54:35','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',51,'2007-01-22 09:54:37','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',54,'2007-01-28 08:27:20','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',55,'2007-01-29 09:12:18','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',56,'2007-01-29 09:12:25','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',57,'2007-01-29 09:12:27','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',58,'2007-01-29 09:12:30','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',59,'2007-02-03 10:47:36','nodisponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',61,'2007-02-05 11:41:04','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',62,'2007-02-05 11:41:11','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',63,'2007-02-05 11:41:14','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',65,'2007-02-11 04:02:05','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',66,'2007-02-12 09:32:03','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',67,'2007-02-12 09:32:06','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',68,'2007-02-12 09:32:09','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',69,'2007-02-12 09:32:11','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',71,'2007-02-16 06:19:09','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',73,'2007-02-16 06:19:04','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',75,'2007-02-21 11:56:32','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',76,'2007-02-24 03:49:54','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',78,'2007-02-24 03:49:47','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',80,'2007-02-24 03:49:57','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',86,'2007-03-01 11:15:07','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',87,'2007-03-01 11:15:25','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',107,'2007-03-12 12:36:36','nodisponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',108,'2007-03-12 12:36:41','nodisponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',109,'2007-03-12 12:36:49','nodisponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',110,'2007-03-12 12:36:53','nodisponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',121,'2007-03-20 11:42:39','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',122,'2007-03-20 11:42:41','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',133,'2007-04-10 02:44:40','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',134,'2007-04-10 02:44:43','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',135,'2007-04-10 02:44:49','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',136,'2007-04-10 02:45:07','disponible');
INSERT INTO `ew_convocados` VALUES ('hr0d1c',139,'2007-04-17 12:11:23','disponible');
INSERT INTO `ew_convocados` VALUES ('hrodic',8,'2006-10-29 03:23:17','disponible');
INSERT INTO `ew_convocados` VALUES ('hrodic',9,'2006-10-30 02:59:45','disponible');
INSERT INTO `ew_convocados` VALUES ('hrodic',11,'2006-11-02 11:52:16','disponible');
INSERT INTO `ew_convocados` VALUES ('hrodic',14,'2006-11-03 01:53:57','disponible');
INSERT INTO `ew_convocados` VALUES ('hrodic',15,'2006-11-05 05:08:56','disponible');
INSERT INTO `ew_convocados` VALUES ('hrodic',17,'2006-11-06 11:25:01','disponible');
INSERT INTO `ew_convocados` VALUES ('hrodic',18,'2006-11-06 11:25:15','disponible');
INSERT INTO `ew_convocados` VALUES ('hrodic',19,'2006-11-08 08:11:55','nodisponible');
INSERT INTO `ew_convocados` VALUES ('hrodic',20,'2006-11-08 08:13:02','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',8,'2006-10-29 02:38:47','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',9,'2006-10-30 02:58:31','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',10,'2006-10-31 04:12:24','nodisponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',11,'2006-11-02 10:00:22','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',14,'2006-11-03 09:19:31','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',15,'2006-11-05 06:52:59','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',16,'2006-11-06 05:22:25','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',17,'2006-11-06 05:22:19','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',18,'2006-11-06 05:22:12','nodisponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',19,'2006-11-06 05:22:07','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',20,'2006-11-06 09:02:14','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',21,'2006-11-07 10:40:21','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',22,'2006-11-07 10:40:10','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',23,'2006-11-07 10:40:16','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',24,'2006-11-15 12:17:50','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',25,'2006-11-16 05:54:24','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',26,'2006-11-16 06:02:11','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',27,'2006-11-20 07:13:16','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',28,'2006-11-20 07:13:19','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',29,'2006-11-20 07:13:22','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',30,'2006-11-20 07:13:24','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',31,'2006-11-27 08:56:24','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',32,'2006-11-27 08:56:27','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',33,'2006-11-27 08:56:32','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',34,'2006-11-27 08:56:35','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',35,'2006-12-03 05:22:19','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',37,'2006-12-05 05:51:31','nodisponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',39,'2006-12-07 06:57:37','nodisponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',40,'2006-12-11 10:00:01','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',41,'2006-12-11 10:00:04','nodisponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',42,'2006-12-11 10:00:07','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',43,'2006-12-11 10:00:11','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',44,'2006-12-31 04:12:12','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',45,'2006-12-31 04:12:14','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',46,'2006-12-31 04:12:17','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',47,'2006-12-31 04:12:22','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',48,'2007-01-22 09:04:58','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',49,'2007-01-22 09:05:01','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',50,'2007-01-22 09:05:05','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',51,'2007-01-22 09:05:10','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',53,'2007-01-28 08:26:53','nodisponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',54,'2007-01-26 07:50:36','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',55,'2007-01-29 07:37:47','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',56,'2007-01-29 07:37:50','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',57,'2007-01-29 07:37:53','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',58,'2007-01-29 07:37:56','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',60,'2007-02-05 10:05:35','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',61,'2007-02-05 10:05:50','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',62,'2007-02-05 10:05:53','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',63,'2007-02-05 10:05:58','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',65,'2007-02-11 02:14:55','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',66,'2007-02-12 06:32:15','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',67,'2007-02-13 01:28:09','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',71,'2007-02-16 03:09:20','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',74,'2007-02-21 03:14:02','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',75,'2007-02-21 03:14:05','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',76,'2007-02-21 11:57:54','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',78,'2007-02-22 07:36:42','nodisponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',86,'2007-03-04 03:25:23','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',87,'2007-03-02 11:04:13','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',88,'2007-03-04 03:28:46','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',90,'2007-03-04 10:29:29','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',99,'2007-03-09 10:15:22','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',100,'2007-03-09 10:15:19','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',107,'2007-03-12 12:28:35','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',108,'2007-03-12 12:28:39','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',109,'2007-03-12 12:28:45','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',110,'2007-03-12 12:28:31','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',118,'2007-03-19 08:28:04','nodisponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',126,'2007-03-27 07:34:54','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',127,'2007-03-27 07:34:59','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',128,'2007-03-27 07:35:03','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',129,'2007-03-29 05:58:44','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',130,'2007-03-30 09:37:50','nodisponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',131,'2007-03-30 09:37:28','nodisponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',132,'2007-03-31 12:48:41','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',133,'2007-04-10 09:30:31','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',134,'2007-04-10 09:30:34','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',135,'2007-04-10 09:30:37','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',136,'2007-04-10 09:30:26','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',137,'2007-04-10 09:30:43','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',138,'2007-04-15 01:30:21','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',142,'2007-04-19 11:29:58','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',144,'2007-04-21 08:27:02','disponible');
INSERT INTO `ew_convocados` VALUES ('kal_fa',145,'2007-04-21 08:27:05','disponible');
INSERT INTO `ew_convocados` VALUES ('kedilex',146,'2007-04-23 12:29:31','nodisponible');
INSERT INTO `ew_convocados` VALUES ('kedilex',149,'2007-05-02 07:23:59','disponible');
INSERT INTO `ew_convocados` VALUES ('kedilex',151,'2007-05-07 06:31:22','disponible');
INSERT INTO `ew_convocados` VALUES ('knight',75,'2007-02-22 09:04:24','disponible');
INSERT INTO `ew_convocados` VALUES ('knight',76,'2007-02-22 09:02:35','disponible');
INSERT INTO `ew_convocados` VALUES ('knight',78,'2007-02-22 09:04:28','disponible');
INSERT INTO `ew_convocados` VALUES ('koho',53,'2007-01-28 08:29:48','disponible');
INSERT INTO `ew_convocados` VALUES ('koho',54,'2007-01-28 08:29:38','disponible');
INSERT INTO `ew_convocados` VALUES ('koho',55,'2007-01-29 10:38:42','disponible');
INSERT INTO `ew_convocados` VALUES ('koho',56,'2007-01-29 10:38:50','disponible');
INSERT INTO `ew_convocados` VALUES ('koho',57,'2007-01-29 10:38:55','disponible');
INSERT INTO `ew_convocados` VALUES ('koho',58,'2007-01-29 10:39:01','disponible');
INSERT INTO `ew_convocados` VALUES ('koho',61,'2007-02-06 09:51:28','disponible');
INSERT INTO `ew_convocados` VALUES ('kohoo',39,'2006-12-07 09:00:40','disponible');
INSERT INTO `ew_convocados` VALUES ('kohoo',41,'2006-12-12 12:08:59','disponible');
INSERT INTO `ew_convocados` VALUES ('kohoo',42,'2006-12-13 06:14:02','disponible');
INSERT INTO `ew_convocados` VALUES ('kohoo',43,'2006-12-13 06:14:16','disponible');
INSERT INTO `ew_convocados` VALUES ('kronnos',10,'2006-10-31 08:05:29','disponible');
INSERT INTO `ew_convocados` VALUES ('kronnos',14,'2006-11-03 07:17:32','disponible');
INSERT INTO `ew_convocados` VALUES ('kronnos',15,'2006-11-05 04:26:46','disponible');
INSERT INTO `ew_convocados` VALUES ('mile',7,'2006-10-29 08:32:38','disponible');
INSERT INTO `ew_convocados` VALUES ('mile',8,'2006-10-29 08:31:48','disponible');
INSERT INTO `ew_convocados` VALUES ('mile',9,'2006-10-30 07:48:03','disponible');
INSERT INTO `ew_convocados` VALUES ('mile',14,'2006-11-03 09:21:37','nodisponible');
INSERT INTO `ew_convocados` VALUES ('mile',16,'2006-11-06 08:39:35','disponible');
INSERT INTO `ew_convocados` VALUES ('mile',17,'2006-11-06 08:39:45','disponible');
INSERT INTO `ew_convocados` VALUES ('mile',18,'2006-11-08 05:28:06','disponible');
INSERT INTO `ew_convocados` VALUES ('mile',19,'2006-11-08 05:28:12','nodisponible');
INSERT INTO `ew_convocados` VALUES ('mile',20,'2006-11-08 05:28:42','disponible');
INSERT INTO `ew_convocados` VALUES ('mile',21,'2006-11-13 03:21:39','disponible');
INSERT INTO `ew_convocados` VALUES ('mile',22,'2006-11-13 03:21:54','disponible');
INSERT INTO `ew_convocados` VALUES ('mile',23,'2006-11-13 03:21:59','disponible');
INSERT INTO `ew_convocados` VALUES ('mile',27,'2006-11-20 08:21:07','disponible');
INSERT INTO `ew_convocados` VALUES ('mile',28,'2006-11-20 08:21:18','disponible');
INSERT INTO `ew_convocados` VALUES ('mile',29,'2006-11-20 08:21:26','nodisponible');
INSERT INTO `ew_convocados` VALUES ('mile',30,'2006-11-20 08:21:39','nodisponible');
INSERT INTO `ew_convocados` VALUES ('mile',31,'2006-11-27 09:15:40','disponible');
INSERT INTO `ew_convocados` VALUES ('mile',32,'2006-11-27 09:15:47','nodisponible');
INSERT INTO `ew_convocados` VALUES ('mile',33,'2006-11-27 09:16:00','disponible');
INSERT INTO `ew_convocados` VALUES ('milkan',127,'2007-03-23 09:28:58','disponible');
INSERT INTO `ew_convocados` VALUES ('milkan',128,'2007-03-23 09:29:06','disponible');
INSERT INTO `ew_convocados` VALUES ('nehorz',123,'2007-03-19 08:01:08','disponible');
INSERT INTO `ew_convocados` VALUES ('nistelblan',65,'2007-02-11 08:39:21','disponible');
INSERT INTO `ew_convocados` VALUES ('nistelblan',66,'2007-02-12 08:25:28','disponible');
INSERT INTO `ew_convocados` VALUES ('nistelblan',67,'2007-02-12 08:26:28','disponible');
INSERT INTO `ew_convocados` VALUES ('nistelblan',68,'2007-02-12 08:26:31','disponible');
INSERT INTO `ew_convocados` VALUES ('nistelblan',69,'2007-02-12 08:26:34','disponible');
INSERT INTO `ew_convocados` VALUES ('nistelblan',86,'2007-03-03 06:46:01','disponible');
INSERT INTO `ew_convocados` VALUES ('nistelblan',87,'2007-03-03 06:45:48','disponible');
INSERT INTO `ew_convocados` VALUES ('nistelblan',100,'2007-03-09 04:28:30','disponible');
INSERT INTO `ew_convocados` VALUES ('nork1',55,'2007-01-29 08:06:09','disponible');
INSERT INTO `ew_convocados` VALUES ('nork1',56,'2007-01-29 08:06:15','disponible');
INSERT INTO `ew_convocados` VALUES ('nork1',57,'2007-01-29 08:06:19','disponible');
INSERT INTO `ew_convocados` VALUES ('nork1',58,'2007-01-29 08:06:22','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',16,'2006-11-06 06:49:44','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',19,'2006-11-06 06:50:13','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',20,'2006-11-08 08:37:41','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',21,'2006-11-08 08:38:01','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',22,'2006-11-08 08:37:56','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',23,'2006-11-08 08:37:51','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',24,'2006-11-15 03:43:28','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',25,'2006-11-16 09:29:29','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',26,'2006-11-16 09:29:25','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',27,'2006-11-20 07:28:37','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',28,'2006-11-20 07:28:40','nodisponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',29,'2006-11-20 07:28:43','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',30,'2006-11-20 07:28:33','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',31,'2006-11-27 09:08:44','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',32,'2006-11-27 09:08:48','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',33,'2006-11-27 09:08:51','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',34,'2006-11-27 09:09:01','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',35,'2006-12-03 06:15:05','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',36,'2006-12-04 08:15:20','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',37,'2006-12-04 08:15:16','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',38,'2006-12-04 08:15:12','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',39,'2006-12-04 08:15:08','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',40,'2006-12-11 10:00:04','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',41,'2006-12-11 10:00:08','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',42,'2006-12-11 10:00:11','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',43,'2006-12-11 10:00:14','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',45,'2007-01-03 11:59:03','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',46,'2007-01-03 11:59:06','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',47,'2007-01-03 11:59:12','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',48,'2007-01-22 09:27:23','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',49,'2007-01-22 09:27:20','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',50,'2007-01-22 09:27:16','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',51,'2007-01-22 09:27:13','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',54,'2007-01-27 09:37:56','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',55,'2007-01-29 03:20:39','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',56,'2007-01-29 03:20:43','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',57,'2007-01-29 03:20:46','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',58,'2007-01-29 03:20:51','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',59,'2007-02-04 12:10:12','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',60,'2007-02-05 09:32:18','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',61,'2007-02-05 09:32:22','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',62,'2007-02-05 09:32:25','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',63,'2007-02-05 09:32:28','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',65,'2007-02-11 02:59:01','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',66,'2007-02-12 09:18:57','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',67,'2007-02-12 09:18:53','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',68,'2007-02-12 09:18:50','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',69,'2007-02-12 09:18:47','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',71,'2007-02-16 03:08:56','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',73,'2007-02-16 05:40:35','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',74,'2007-02-21 03:07:42','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',75,'2007-02-21 03:07:39','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',76,'2007-02-22 06:58:07','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',78,'2007-02-22 06:58:04','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',80,'2007-02-24 11:32:41','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',81,'2007-02-26 06:06:14','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',82,'2007-02-26 06:06:10','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',83,'2007-02-26 06:06:07','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',85,'2007-03-01 03:41:15','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',86,'2007-03-01 03:43:33','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',87,'2007-03-01 03:49:03','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',90,'2007-03-04 11:17:43','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',92,'2007-03-05 11:06:59','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',93,'2007-03-05 11:06:53','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',99,'2007-03-09 10:14:57','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',100,'2007-03-09 10:16:30','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',107,'2007-03-12 11:40:56','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',108,'2007-03-12 11:40:59','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',109,'2007-03-12 11:41:06','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',110,'2007-03-12 09:56:06','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',118,'2007-03-19 01:36:02','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',120,'2007-03-19 01:35:59','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',121,'2007-03-19 01:35:54','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',122,'2007-03-19 01:35:51','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',125,'2007-03-23 09:27:42','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',126,'2007-03-23 09:27:40','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',127,'2007-03-23 09:27:37','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',128,'2007-03-23 09:27:34','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',129,'2007-03-29 09:19:40','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',135,'2007-04-11 10:16:58','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',136,'2007-04-11 10:16:48','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',137,'2007-04-11 10:16:54','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',138,'2007-04-13 09:14:36','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',139,'2007-04-17 01:45:19','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',142,'2007-04-19 05:19:43','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',144,'2007-04-21 11:04:10','disponible');
INSERT INTO `ew_convocados` VALUES ('pollin46',145,'2007-04-21 11:04:13','disponible');
INSERT INTO `ew_convocados` VALUES ('prl0',66,'2007-02-12 09:19:58','disponible');
INSERT INTO `ew_convocados` VALUES ('prl0',67,'2007-02-13 08:10:25','disponible');
INSERT INTO `ew_convocados` VALUES ('qete',14,'2006-11-03 08:21:34','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',15,'2006-11-05 02:39:12','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',16,'2006-11-06 08:02:24','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',18,'2006-11-06 08:02:15','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',19,'2006-11-06 08:02:06','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',20,'2006-11-06 08:01:56','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',21,'2006-11-08 08:12:10','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',22,'2006-11-08 08:12:02','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',23,'2006-11-08 08:11:43','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',27,'2006-11-20 07:15:39','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',28,'2006-11-20 07:15:32','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',29,'2006-11-20 07:15:23','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',30,'2006-11-20 07:15:17','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',31,'2006-11-27 09:14:42','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',32,'2006-11-27 09:14:37','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',33,'2006-11-27 09:14:31','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',34,'2006-11-27 09:14:21','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',35,'2006-12-03 07:44:14','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',36,'2006-12-04 09:12:28','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',37,'2006-12-04 09:12:18','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',38,'2006-12-04 09:12:11','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',39,'2006-12-04 09:12:00','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',40,'2006-12-11 10:01:16','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',41,'2006-12-11 10:01:11','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',42,'2006-12-11 10:01:06','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',43,'2006-12-11 10:01:00','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',44,'2006-12-31 04:14:13','disponible');
INSERT INTO `ew_convocados` VALUES ('qete',45,'2006-12-31 04:14:08','disponible');
INSERT INTO `ew_convocados` VALUES ('qete',46,'2006-12-31 04:13:45','disponible');
INSERT INTO `ew_convocados` VALUES ('qete',47,'2006-12-31 04:13:34','nodisponible');
INSERT INTO `ew_convocados` VALUES ('qete',49,'2007-01-23 10:16:42','disponible');
INSERT INTO `ew_convocados` VALUES ('qete',50,'2007-01-23 10:16:36','disponible');
INSERT INTO `ew_convocados` VALUES ('qete',51,'2007-01-23 10:16:09','disponible');
INSERT INTO `ew_convocados` VALUES ('qete',53,'2007-01-26 09:38:12','disponible');
INSERT INTO `ew_convocados` VALUES ('qete',101,'2007-03-11 03:24:01','disponible');
INSERT INTO `ew_convocados` VALUES ('qete',103,'2007-03-11 03:23:57','disponible');
INSERT INTO `ew_convocados` VALUES ('qete',104,'2007-03-11 03:23:52','disponible');
INSERT INTO `ew_convocados` VALUES ('qete',105,'2007-03-11 03:23:48','disponible');
INSERT INTO `ew_convocados` VALUES ('qete',106,'2007-03-11 03:23:44','disponible');
INSERT INTO `ew_convocados` VALUES ('qete',113,'2007-03-19 12:30:05','disponible');
INSERT INTO `ew_convocados` VALUES ('qete',115,'2007-03-19 12:30:08','disponible');
INSERT INTO `ew_convocados` VALUES ('qete',116,'2007-03-19 12:30:01','disponible');
INSERT INTO `ew_convocados` VALUES ('qete',124,'2007-03-21 09:31:50','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',10,'2006-10-31 04:04:36','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',11,'2006-11-02 06:40:29','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',14,'2006-11-02 11:28:17','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',15,'2006-11-05 02:34:29','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',16,'2006-11-06 07:26:56','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',17,'2006-11-06 07:26:49','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',18,'2006-11-06 07:26:43','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',19,'2006-11-06 07:26:36','nodisponible');
INSERT INTO `ew_convocados` VALUES ('raptor',20,'2006-11-06 07:51:07','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',21,'2006-11-12 11:36:11','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',23,'2006-11-14 10:38:31','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',24,'2006-11-14 10:42:09','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',34,'2006-11-30 07:36:52','nodisponible');
INSERT INTO `ew_convocados` VALUES ('raptor',35,'2006-12-03 05:22:27','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',62,'2007-02-07 06:32:25','nodisponible');
INSERT INTO `ew_convocados` VALUES ('raptor',65,'2007-02-11 04:55:14','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',71,'2007-02-16 05:32:38','nodisponible');
INSERT INTO `ew_convocados` VALUES ('raptor',73,'2007-02-16 05:32:46','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',75,'2007-02-22 02:42:28','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',76,'2007-02-22 02:42:18','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',77,'2007-02-21 11:52:54','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',78,'2007-02-22 06:14:57','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',80,'2007-02-24 03:23:52','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',129,'2007-04-01 06:44:34','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',132,'2007-04-01 06:44:28','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',136,'2007-04-15 01:33:06','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',137,'2007-04-15 01:33:17','disponible');
INSERT INTO `ew_convocados` VALUES ('raptor',138,'2007-04-15 01:33:11','disponible');
INSERT INTO `ew_convocados` VALUES ('TRoDi',66,'2007-02-12 06:43:52','disponible');
INSERT INTO `ew_convocados` VALUES ('TRoDi',67,'2007-02-12 06:43:49','disponible');
INSERT INTO `ew_convocados` VALUES ('TRoDi',68,'2007-02-12 06:43:46','disponible');
INSERT INTO `ew_convocados` VALUES ('TRoDi',69,'2007-02-12 06:43:44','disponible');
INSERT INTO `ew_convocados` VALUES ('Uchiha',80,'2007-02-25 12:31:45','nodisponible');
INSERT INTO `ew_convocados` VALUES ('Uchiha',81,'2007-02-26 05:58:31','disponible');
INSERT INTO `ew_convocados` VALUES ('Uchiha',84,'2007-02-28 10:02:09','disponible');
INSERT INTO `ew_convocados` VALUES ('wolf',22,'2006-11-13 11:22:54','disponible');
INSERT INTO `ew_convocados` VALUES ('wolf',23,'2006-11-13 11:22:34','nodisponible');
INSERT INTO `ew_convocados` VALUES ('wolf',28,'2006-11-21 09:29:16','disponible');
INSERT INTO `ew_convocados` VALUES ('wolf',29,'2006-11-21 09:29:25','nodisponible');
INSERT INTO `ew_convocados` VALUES ('wolf',30,'2006-11-21 09:29:34','disponible');
INSERT INTO `ew_convocados` VALUES ('xigui',71,'2007-02-17 01:13:10','disponible');
INSERT INTO `ew_convocados` VALUES ('xigui',73,'2007-02-17 01:13:06','disponible');
INSERT INTO `ew_convocados` VALUES ('xigui',75,'2007-02-22 05:41:36','disponible');
INSERT INTO `ew_convocados` VALUES ('xigui',76,'2007-02-22 05:41:42','disponible');
INSERT INTO `ew_convocados` VALUES ('yomismo',14,'2006-11-05 03:46:05','disponible');
INSERT INTO `ew_convocados` VALUES ('yomismo',15,'2006-11-05 03:28:21','disponible');
INSERT INTO `ew_convocados` VALUES ('YoMisMo',34,'2006-11-30 08:35:02','disponible');
INSERT INTO `ew_convocados` VALUES ('YoMisMo',35,'2006-12-03 06:11:01','disponible');
INSERT INTO `ew_convocados` VALUES ('yomismo',56,'2007-01-30 05:59:04','disponible');
INSERT INTO `ew_convocados` VALUES ('yomismo',61,'2007-02-06 08:23:46','disponible');

#
# Table structure for table ew_results
#

CREATE TABLE `ew_results` (
  `id` int(11) NOT NULL default '0',
  `fecha` datetime NOT NULL default '0000-00-00 00:00:00',
  `rival` varchar(20) NOT NULL default '',
  `mapa` varchar(20) NOT NULL default '',
  `resultado` int(1) NOT NULL default '0',
  `ganadas` int(2) NOT NULL default '0',
  `perdidas` int(2) NOT NULL default '0',
  `arranger` varchar(20) default NULL,
  `uploader` varchar(20) default NULL,
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

#
# Dumping data for table ew_results
#

INSERT INTO `ew_results` VALUES (25,'2007-01-28 22:00:00','Cstyle','de_cpl_mill',1,19,11,'','');
INSERT INTO `ew_results` VALUES (26,'2007-02-04 22:10:00','SurvivaL','de_cbble',1,18,12,'','');
INSERT INTO `ew_results` VALUES (27,'2007-02-18 22:00:00','Cstyle^','de_dust2',2,8,12,'','');
INSERT INTO `ew_results` VALUES (29,'2007-02-18 19:00:00','BV','de_dust2',1,24,6,'','');
INSERT INTO `ew_results` VALUES (30,'2007-02-25 20:00:00','CoolSpirit','de_nuke',2,9,21,'','');
INSERT INTO `ew_results` VALUES (31,'2007-02-25 21:00:00','Supreme Killers','de_inferno_pro',1,22,8,'','');
INSERT INTO `ew_results` VALUES (90,'2007-03-04 22:00:00','Xplicit','de_inferno_pro',2,10,20,'kal_fa','hr0d1c');
INSERT INTO `ew_results` VALUES (100,'2007-03-09 23:00:00','survivaL^','de_nuke',2,3,27,'kal_fa','kal_fa');
INSERT INTO `ew_results` VALUES (102,'2007-03-11 22:00:00','N2Ku','de_dust2',1,20,10,'kal_fa','kal_fa');
INSERT INTO `ew_results` VALUES (129,'2007-04-01 21:00:00','Eresunenfermo','de_cpl_fire',1,27,3,'pollin46','pollin46');
INSERT INTO `ew_results` VALUES (132,'2007-04-01 22:00:00','Survival','de_train',1,24,6,'pollin46','pollin46');
INSERT INTO `ew_results` VALUES (136,'2007-04-15 22:00:00','N2Ku','de_train',1,18,12,'kal_fa','kal_fa');
INSERT INTO `ew_results` VALUES (138,'2007-04-15 20:00:00','Rop','de_cpl_mill',1,27,3,'pollin46','kal_fa');
INSERT INTO `ew_results` VALUES (145,'2007-04-22 22:00:00','nTi','de_inferno_pro',2,7,16,'pollin46','hr0d1c');

#
# Table structure for table ew_stats
#

CREATE TABLE `ew_stats` (
  `warid` int(11) NOT NULL default '0',
  `player` varchar(10) NOT NULL default '',
  `frags` int(4) NOT NULL default '0',
  `deaths` int(4) NOT NULL default '0',
  `dif` int(4) NOT NULL default '0',
  PRIMARY KEY  (`warid`,`player`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

#
# Dumping data for table ew_stats
#

INSERT INTO `ew_stats` VALUES (25,'hr0d1c',23,18,5);
INSERT INTO `ew_stats` VALUES (25,'kal_fa',30,17,13);
INSERT INTO `ew_stats` VALUES (25,'pollin46',26,20,6);
INSERT INTO `ew_stats` VALUES (25,'raptor',25,19,6);
INSERT INTO `ew_stats` VALUES (26,'kal_fa',32,17,15);
INSERT INTO `ew_stats` VALUES (26,'pollin46',11,9,2);
INSERT INTO `ew_stats` VALUES (26,'raptor',27,18,9);
INSERT INTO `ew_stats` VALUES (27,'duende',12,25,-13);
INSERT INTO `ew_stats` VALUES (27,'hr0d1c',21,26,-5);
INSERT INTO `ew_stats` VALUES (27,'kal_fa',20,26,-6);
INSERT INTO `ew_stats` VALUES (27,'nistelblan',22,28,-6);
INSERT INTO `ew_stats` VALUES (27,'pollin46',10,20,-10);
INSERT INTO `ew_stats` VALUES (29,'duende',27,19,8);
INSERT INTO `ew_stats` VALUES (29,'hr0d1c',26,17,9);
INSERT INTO `ew_stats` VALUES (29,'nistelblan',27,10,17);
INSERT INTO `ew_stats` VALUES (29,'pollin46',27,19,8);
INSERT INTO `ew_stats` VALUES (29,'raptor',35,16,19);
INSERT INTO `ew_stats` VALUES (30,'hr0d1c',24,22,2);
INSERT INTO `ew_stats` VALUES (30,'knight',14,20,-6);
INSERT INTO `ew_stats` VALUES (30,'nistelblan',8,26,-18);
INSERT INTO `ew_stats` VALUES (30,'pollin46',3,14,-11);
INSERT INTO `ew_stats` VALUES (30,'raptor',10,26,-16);
INSERT INTO `ew_stats` VALUES (31,'duende',16,14,2);
INSERT INTO `ew_stats` VALUES (31,'hr0d1c',25,14,11);
INSERT INTO `ew_stats` VALUES (31,'nistelblan',20,16,4);
INSERT INTO `ew_stats` VALUES (31,'pollin46',23,16,7);
INSERT INTO `ew_stats` VALUES (31,'raptor',36,12,24);
INSERT INTO `ew_stats` VALUES (90,'hr0d1c',16,21,-5);
INSERT INTO `ew_stats` VALUES (90,'kal_fa',20,24,-4);
INSERT INTO `ew_stats` VALUES (90,'nistelblan',14,23,-9);
INSERT INTO `ew_stats` VALUES (90,'pollin46',21,27,-6);
INSERT INTO `ew_stats` VALUES (90,'raptor',20,26,-6);
INSERT INTO `ew_stats` VALUES (100,'baliant',4,12,-8);
INSERT INTO `ew_stats` VALUES (100,'hr0d1c',10,13,-3);
INSERT INTO `ew_stats` VALUES (100,'kal_fa',10,12,-2);
INSERT INTO `ew_stats` VALUES (100,'nistelblan',12,14,-2);
INSERT INTO `ew_stats` VALUES (100,'raptor',4,12,-8);
INSERT INTO `ew_stats` VALUES (102,'hr0d1c',17,24,-7);
INSERT INTO `ew_stats` VALUES (102,'kal_fa',36,22,14);
INSERT INTO `ew_stats` VALUES (102,'nistelblan',22,25,-3);
INSERT INTO `ew_stats` VALUES (102,'pollin46',23,25,-2);
INSERT INTO `ew_stats` VALUES (102,'raptor',21,21,0);
INSERT INTO `ew_stats` VALUES (129,'hr0d1c',19,9,10);
INSERT INTO `ew_stats` VALUES (129,'kal_fa',20,13,7);
INSERT INTO `ew_stats` VALUES (129,'milkan',24,11,13);
INSERT INTO `ew_stats` VALUES (129,'pollin46',25,12,13);
INSERT INTO `ew_stats` VALUES (132,'hr0d1c',28,15,13);
INSERT INTO `ew_stats` VALUES (132,'kal_fa',13,19,-6);
INSERT INTO `ew_stats` VALUES (132,'milkan',19,11,8);
INSERT INTO `ew_stats` VALUES (132,'pollin46',26,15,11);
INSERT INTO `ew_stats` VALUES (132,'raptor',25,18,7);
INSERT INTO `ew_stats` VALUES (136,'hr0d1c',24,17,7);
INSERT INTO `ew_stats` VALUES (136,'kal_fa',21,31,-10);
INSERT INTO `ew_stats` VALUES (136,'nistelblan',23,20,3);
INSERT INTO `ew_stats` VALUES (136,'pollin46',27,19,8);
INSERT INTO `ew_stats` VALUES (136,'raptor',20,26,-6);
INSERT INTO `ew_stats` VALUES (138,'hr0d1c',10,3,7);
INSERT INTO `ew_stats` VALUES (138,'kal_fa',31,5,26);
INSERT INTO `ew_stats` VALUES (138,'nistelblan',19,6,13);
INSERT INTO `ew_stats` VALUES (138,'pollin46',18,5,13);
INSERT INTO `ew_stats` VALUES (138,'raptor',20,7,13);
INSERT INTO `ew_stats` VALUES (145,'hr0d1c',26,21,5);
INSERT INTO `ew_stats` VALUES (145,'kal_fa',25,13,12);
INSERT INTO `ew_stats` VALUES (145,'nistelblan',21,0,21);
INSERT INTO `ew_stats` VALUES (145,'pollin46',24,13,11);
INSERT INTO `ew_stats` VALUES (145,'raptor',21,12,9);

#
# Table structure for table ew_users
#

CREATE TABLE `ew_users` (
  `user` varchar(10) NOT NULL default '',
  `pass` varchar(32) NOT NULL default '',
  `level` int(1) NOT NULL default '0',
  `apodo` varchar(20) NOT NULL default '',
  `nombre` varchar(20) NOT NULL default '',
  `apellidos` varchar(30) NOT NULL default '',
  `nacimiento` varchar(20) NOT NULL default '',
  `localidad` varchar(20) NOT NULL default '',
  `email` varchar(30) NOT NULL default '',
  `web` varchar(50) NOT NULL default '',
  `steamid` varchar(20) NOT NULL default '',
  `rango` varchar(20) NOT NULL default '',
  `descripcion` varchar(255) NOT NULL default '',
  `equipo` varchar(20) NOT NULL default '',
  PRIMARY KEY  (`user`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

#
# Dumping data for table ew_users
#

INSERT INTO `ew_users` VALUES (' SiisTEM','ab6161aa2116e818a896d6ee25af9fcb',3,'','','','','','','','','','','B');
INSERT INTO `ew_users` VALUES ('baliant','c7b5c7cb8c63a28136ccac0921417b17',1,'Baliant','Rafa','','','','rafa_diablo88@hotmail.com','','STEAM_0:1:8163744','member','','B');
INSERT INTO `ew_users` VALUES ('bet4','e10adc3949ba59abbe56e057f20f883e',1,'bet4','danny','mercado','10/04/1984','hospitalet (bcn)','potepote8888@hotmail.com','http://www.natural-evolution.com','STEAM_0:0:9417578','War Arranger','','B');
INSERT INTO `ew_users` VALUES ('broket','fe2dd2c580e00b959e813557d55e422f',3,'','Pablo','Cazalilla Carrión','09-10-1988','Valencia','kzu88@hotmail.com','www.natural-evolution.com','STEAM_0:1:9409902','member','Toda una fallera mayor XD','B');
INSERT INTO `ew_users` VALUES ('charlie','845dcec399c203eedbeaa7f4e6751c3e',3,'CharliE','Carlos','Jimenez Arcas','','Sabadell','carlosbd@gmail.com','http://www.inmodigital.net','STEAM_0:1:46701','member','Co-Sponsor','A');
INSERT INTO `ew_users` VALUES ('duende','abfbaac4dad2301479f1baf6b9bc8f08',3,'dUe[N]De^','David','Martín Perez','60/10/1990','Valencia','deivid_vlc@hotmail.com','','STEAM_0:0:4526010','member','','A');
INSERT INTO `ew_users` VALUES ('ener','285fcc913427ea20b15cb92a0c6b7096',3,'','Aitor','Bustinza Murguialday','14/05/1990','Vitoria','ener_hack@hotmail.com','','STEAM_0:1:12437870','member','','A');
INSERT INTO `ew_users` VALUES ('fred','570a90bfbf8c7eab5dc5d4e26832d5b1',3,'fred','','','','','fred_mwc@hotmail.com','','STEAM_0:0:1953365','member','','DOD');
INSERT INTO `ew_users` VALUES ('harakiri','ee7cfd87547f24405a168f8e58e50075',3,'HaRaKiRi','Horacio','Fernandez Colome','','Las palmas','horicoki@hotmail.com','','STEAM_0:0:6792562','member','','B');
INSERT INTO `ew_users` VALUES ('hr0d1c','2e247e2eb505c42b362e80ed4d05b078',0,'Hr0d1C','Rodrigo','García','04/07/1984','Barcelona','pr0xnt4@hotmail.com','http://hrodic.dalnet.es','STEAM_0:0:1994794','Sub-Cápitan','Webmaster','A');
INSERT INTO `ew_users` VALUES ('kal_fa','ce4022d98bf2275466a7b905c54553de',0,'KaL_Fa','Enric','Calafell Orós','18/04/1984','Barcelona','kalfilla@gmail.com','http://www.natural-evolution.com','STEAM_0:1:40181','Capitán','Fundador','A');
INSERT INTO `ew_users` VALUES ('kedilex','5538d7343af5608cb25f7b6045a56ad0',3,'','ismael','Ortiz Osuna','18/08/1986','sevilla','kedilex@kedilex.es','www.kedilex.es','STEAM_0:1:7668640','member','','B');
INSERT INTO `ew_users` VALUES ('kronnos','b0a68907c5f6a39bc11df681c28312bd',3,'Kronnos H-L','Abraham','Vaz Cazorla','12-9-77','Mallorca','hispanoluso@hotmail.com','http://www.natura-evolution.com','STEAM_0:1:243320','member & admin WoW','','B');
INSERT INTO `ew_users` VALUES ('mile','5583413443164b56500def9a533c7c70',3,'MiLe','Ignasi','Pla Quirante','15/06/1983','Barcelona','evol_mile@hotmail.com','','STEAM_0:1:7021748','member','','B');
INSERT INTO `ew_users` VALUES ('milkan','83d53db77bff97220353e490bf373403',3,'','Jordi','Labarta','09/04/1986','Barcelona','evolving_dreams@hotmail.com','','STEAM_0:0:14459880','member','','A');
INSERT INTO `ew_users` VALUES ('nena','4aef6eddec78e8ba7f022ec929a2ca81',3,'NenaLinDa','Maria Isabel','Gonzalez Martinez','05/09/1979','Burriana','misg02@hotmail.com','','STEAM_0:1:7182948','member','','B');
INSERT INTO `ew_users` VALUES ('pollin46','9813c8208893b34a4eab353d2de45c15',1,'PoLLiN46','Manuel','Meroño Baños','04/04/1990','Espinardo ( Murcia )','pollin46@hotmail.com','','STEAM_0:1:6304485','Member-Manager','','A');
INSERT INTO `ew_users` VALUES ('prl0','a85bc6f46b10357ad597888f97c1b7b8',3,'pirul0','Sergio','Martinez','11/06/1987','Galicia','kenny666_@hotmail.com','','STEAM_0:1:10356948','member','','B');
INSERT INTO `ew_users` VALUES ('qete','9869bb942c6055898af76a711b5e6174',0,'QeTe','Igancio','Pla Toro','28/07/1964','Barcelona','QeTe_@hotmail.com','','STEAM_0:0:200890','Capitán','','DOD');
INSERT INTO `ew_users` VALUES ('raptor','aa4ddf444dab9f1089b04ff599ecd443',1,'RaPt0r','Carlos','Domenech Pereira','15/09/1987','Algeciras','kstiyo_1@hotmail.com','','STEAM_0:0:7381534','Sub-Capitán','War Arranger','A');
INSERT INTO `ew_users` VALUES ('Renton','ef444f686a04c1b9cadc95a3b379f3c8',3,'Renton','Oscar','','','Zaragoza','chacal022@hotmail.com','','STEAM_0:1:9714499','member','','DOD');
INSERT INTO `ew_users` VALUES ('rulo','1368ba1ab6ed38bb1f26f36673739d54',3,'','david','Onaindi',' 22-10-82','Onaindi','onaindi80@hotmail.com','http://www.natural-evolution.com','0:0:9948793','trial','','B');
INSERT INTO `ew_users` VALUES ('siistem','ab6161aa2116e818a896d6ee25af9fcb',3,'','Albert','Ruiz Piqué','14/02/1988','tarragona','SiisTEM_@hotmail.com','http://www.natural-evolution.com/','STEAM_0:0:9843754','trial','','B');
INSERT INTO `ew_users` VALUES ('tedgun','9a19dfb5bc3373140a2ba872375784bf',3,'tedgun','Gerardo','','','Malaga','tedgun_dod@hotmail.com','','STEAM_0:1:11648278','miembro','','DOD');
INSERT INTO `ew_users` VALUES ('test','098f6bcd4621d373cade4e832627b4f6',3,'','','','','','','','','','','A');
INSERT INTO `ew_users` VALUES ('test6','4cfad7076129962ee70c36839a1e3e15',2,'','','','','','','','','','','DOD');
INSERT INTO `ew_users` VALUES ('toretto','a95c22a7fa502536fdcccb3d12129107',3,'toretto','Roberto','','','Alcorcon Madrid','toretorc@hotmail.com','','STEAM_','miembro','','DOD');
INSERT INTO `ew_users` VALUES ('TRoDi','d8578edf8458ce06fbc5bb76a58c5ca4',0,'TRoDi','Oscar','Pedrero Feliciano','27/06/1982','Madrid','trodi@bewatermyfriend.es','http://www.lemonade.es','STEAM_0:0:5068982','member','Sponsor - Fundador','B');
INSERT INTO `ew_users` VALUES ('Uchiha','62583f81a46e4833e571327f7e00a348',1,'Uchiha','Francisco','Alvarez Fernandez','22/03/1988','Madrid','zaec22@hotmail.com','','STEAM_0:0:13744364','member','','B');
INSERT INTO `ew_users` VALUES ('wertyuyull','db9d3845571ef68017e5e7d9e7803b42',3,'wertyuyull','','','','','','','','','','DOD');
INSERT INTO `ew_users` VALUES ('wILd','5bb6d7c7aa63f93459f952a7306e80f3',3,'wILd','Javier','','','Madrid','xa_bi-@hotmail.com','','STEAM_0:1:9974510','member','','DOD');
INSERT INTO `ew_users` VALUES ('Win','d41d8cd98f00b204e9800998ecf8427e',3,'Win','','','','','iradeangel@hotmail.com','','','','','DOD');
INSERT INTO `ew_users` VALUES ('ZzZ','1c4639b2276f668dca36858d748e594a',1,'ZzZ','Adrian','','','','adrim123@hotmail.com','','STEAM_0:1:6846530','admin','','DOD');

#
# Table structure for table ew_war
#

CREATE TABLE `ew_war` (
  `id` int(11) NOT NULL auto_increment,
  `war_arranger` varchar(10) NOT NULL default '',
  `tipo` varchar(20) NOT NULL default '',
  `dificultad` varchar(20) NOT NULL default '',
  `fecha` datetime NOT NULL default '0000-00-00 00:00:00',
  `rival` varchar(20) NOT NULL default '',
  `server` varchar(20) NOT NULL default '',
  `mapa` varchar(255) NOT NULL default '',
  `comentarios` text NOT NULL,
  `aceptado` int(1) NOT NULL default '0',
  `equipo` varchar(20) NOT NULL default '',
  `stats` int(1) NOT NULL default '0',
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

#
# Dumping data for table ew_war
#

INSERT INTO `ew_war` VALUES (7,'hrodic','Liga Spirit Killers','Medio','2006-10-29 21:30:00','enJoY','ALDEA','de_dust2','LA IP ES DE NUESTRO SERVER ALDEA',1,'A',0);
INSERT INTO `ew_war` VALUES (8,'hrodic','Liga Spirit Killers','Medio','2006-10-29 22:15:00','enJoY','ALDEA','de_cpl_mill','EN EL MISMO SERVER ALDEA\r\nES EL SEGUNDO PARTIDO DE LA NOCHE SEÑORES',1,'A',0);
INSERT INTO `ew_war` VALUES (9,'kal_fa','Entreno','Medio','2006-10-30 22:00:00','entreno','a decidir','aztec & prodigy','Entreno para preparar el mapa de aztec y prodigy respectivamente.',1,'A',0);
INSERT INTO `ew_war` VALUES (10,'kal_fa','PRUEBA','PRUEBA','2006-10-31 22:00:00','PRUEBA','ALDEA','PRUEBA','UNA PRUEBA',1,'A',0);
INSERT INTO `ew_war` VALUES (11,'kal_fa','Entreno','entreno','2006-11-02 21:45:00','entreno','ALDEA','aztec & prodigy','Quedan 4 dias para el domingo, supongo que todos quereis ganar no? Miraros la web principal tambien.',1,'A',0);
INSERT INTO `ew_war` VALUES (14,'raptor','Cseros','Medio','2006-11-05 22:00:00','eD!','TECHNIC','de_actec','Quien no asista a los entrenamientos se va comer un mojon pa jugar en cseros =) Atentamente vuestro amigo Rapt0r',1,'A',0);
INSERT INTO `ew_war` VALUES (15,'raptor','Spirit KillerS','Bajo/Medio','2006-11-05 23:00:00','aTp','TECHNIC','de_prodigy','Trabajar duro y nada de tocarse los pezones',1,'A',0);
INSERT INTO `ew_war` VALUES (16,'kal_fa','Entreno','Medio','2006-11-06 22:00:00','evol.Team','TECHNIC','cpl_mill & cbble','Partidos de cseros (cpl_mill) y spk (cbble)',1,'A',0);
INSERT INTO `ew_war` VALUES (17,'kal_fa','Entreno','Medio','2006-11-07 22:00:00','evol.Team','TECHNIC','cpl_mill & cbble','Partidos de cseros (cpl_mill) y spk (cbble)',1,'A',0);
INSERT INTO `ew_war` VALUES (18,'kal_fa','Entreno','Medio','2006-11-08 22:00:00','evol.Team','TECHNIC','cpl_mill & cbble','Partidos de cseros (cpl_mill) y spk (cbble)',1,'A',0);
INSERT INTO `ew_war` VALUES (19,'kal_fa','Entreno','Med','2006-11-09 22:00:00','evol.Team','TECHNIC','cpl_mill & cbble','Partidos de cseros (cpl_mill) y spk (cbble)',1,'A',0);
INSERT INTO `ew_war` VALUES (20,'raptor','Cseros','Bajo-Medio','2006-11-12 22:00:00','Killer Team','ALDEA','cpl_mill','Este es nuestro mapa ya sabeis de que va el tema\r\nAtentamente vuestra putita desechable(Rapt0r)\r\n',1,'A',0);
INSERT INTO `ew_war` VALUES (21,'kal_fa','Entreno','Medio','2006-11-13 22:00:00','evol.Team','ALDEA','dust2','Como siempre este entreno es para el partido de cseros',1,'A',0);
INSERT INTO `ew_war` VALUES (22,'kal_fa','Entreno','Medio','2006-11-14 22:00:00','evol.Team','ALDEA','dust2','Entreno para preparar el partido en cseros.',1,'A',0);
INSERT INTO `ew_war` VALUES (23,'kal_fa','Entreno','Medio','2006-11-15 22:00:00','evol.Team','ALDEA','dust2','Partido para preparar CSEROS',1,'A',0);
INSERT INTO `ew_war` VALUES (24,'raptor','Cseros','Medio-Alto','2006-11-19 22:00:00','Durex!','ALDEA','de_dust2','Bueno hemos ganado 2/2 partidos de cseros 100% de efectividad pero no os confieis aunque se hallan retirado dos clanes de nuestro grupo =)\r\nAtentamente vuestro Proxeneta',1,'A',0);
INSERT INTO `ew_war` VALUES (25,'kal_fa','Entreno','Medio','2006-11-16 22:00:00','evol.Team','TECHNIC','de_dust2','Disculpar el retraso\r\nme e liado con el evolWARS.\r\nUltimo entreno oficial de \r\nla semana HOY HAREMOS POSIS \r\nDEFINITIVAS.',1,'A',0);
INSERT INTO `ew_war` VALUES (26,'kal_fa','Entreno','Medio','2006-11-16 22:00:00','evol.Team','TECHNIC','de_cbble','Mapa que se jugara en SPK.\r\nNos hemos enterado a ultima Hora.\r\nHoy se convocara el line-up tmb.',1,'A',0);
INSERT INTO `ew_war` VALUES (27,'kal_fa','Entreno','Medio','2006-11-20 22:00:00','evol.Team','ALDEA','de_train','Partido preparatoria en de_train',1,'A',0);
INSERT INTO `ew_war` VALUES (28,'kal_fa','Entreno','Medio','2006-11-21 22:00:00','evol.Team','ALDEA','de_train','Partido preparatoria en de_train',1,'A',0);
INSERT INTO `ew_war` VALUES (29,'kal_fa','Entreno','Medio','2006-11-22 22:00:00','evol.Team','ALDEA','de_train','Partido preparatoria en de_train',1,'A',0);
INSERT INTO `ew_war` VALUES (30,'kal_fa','Entreno','Medio','2006-11-23 22:00:00','evol.Team','ALDEA','de_train','Partido preparatoria en de_train',1,'A',0);
INSERT INTO `ew_war` VALUES (31,'kal_fa','Entreno','Medio','2006-11-27 22:15:00','evol.Team','ALDEA','de_train','Partido preparatoria en de_train',1,'A',0);
INSERT INTO `ew_war` VALUES (32,'kal_fa','Entreno','Medio','2006-11-28 22:15:00','evol.Team','ALDEA','de_train','Partido preparatoria en de_train',1,'A',0);
INSERT INTO `ew_war` VALUES (33,'kal_fa','Entreno','Medio','2006-11-29 22:15:00','evol.Team','ALDEA','de_train','Partido preparatoria en de_train',1,'A',0);
INSERT INTO `ew_war` VALUES (34,'kal_fa','Entreno','Medio','2006-11-30 22:15:00','evol.Team','ALDEA','de_train','Partido preparatoria en de_train',1,'A',0);
INSERT INTO `ew_war` VALUES (35,'kal_fa','Cseros','Medio-Alto','2006-12-03 22:00:00','|DS| - Dark Soldiers','ALDEA','de_train','Partido oficial de cseros.\r\nNos jugamos la primera plaza.',1,'A',0);
INSERT INTO `ew_war` VALUES (36,'kal_fa','Entreno','Medio','2006-12-04 22:15:00','evol.Team','TECHNIC','de_cpl_fire & de_cbble','Partido de preparacion\r\npara CSEROS',1,'A',0);
INSERT INTO `ew_war` VALUES (37,'kal_fa','Entreno','Medio','2006-12-05 22:15:00','evol.Team','TECHNIC','de_cpl_fire & de_cbble','Partido de preparacion\r\npara CSEROS',1,'A',0);
INSERT INTO `ew_war` VALUES (38,'kal_fa','Entreno','Medio','2006-12-06 22:15:00','evol.Team','TECHNIC','de_cpl_fire & de_cbble','Partido de preparacion\r\npara CSEROS',1,'A',0);
INSERT INTO `ew_war` VALUES (39,'kal_fa','Entreno','Medio','2006-12-07 22:15:00','evol.Team','TECHNIC','de_cpl_fire & de_cbble','Partido de preparacion\r\npara CSEROS',1,'A',0);
INSERT INTO `ew_war` VALUES (40,'kal_fa','Entreno','Medio','2006-12-11 22:15:00','evol.Team','TECHNIC','de_cpl_fire','Partido de preparacion\r\npara CSEROS',1,'A',0);
INSERT INTO `ew_war` VALUES (41,'kal_fa','Entreno','Medio','2006-12-12 22:15:00','evol.Team','TECHNIC','de_cpl_fire','Partido de preparacion\r\npara CSEROS',1,'A',0);
INSERT INTO `ew_war` VALUES (42,'kal_fa','Entreno','Medio','2006-12-13 22:15:00','evol.Team','TECHNIC','de_cpl_fire','Partido de preparacion\r\npara CSEROS',1,'A',0);
INSERT INTO `ew_war` VALUES (43,'kal_fa','Entreno','Medio','2006-12-14 22:15:00','evol.Team','TECHNIC','de_cpl_fire','Partido de preparacion\r\npara CSEROS',1,'A',0);
INSERT INTO `ew_war` VALUES (44,'kal_fa','Entreno','Medio','2007-01-02 22:15:00','evol.Team','TECHNIC','de_cpl_fire','Partido de preparacion\r\npara CSEROS',1,'A',0);
INSERT INTO `ew_war` VALUES (45,'kal_fa','Entreno','Medio','2007-01-03 22:15:00','evol.Team','TECHNIC','de_cpl_fire','Partido de preparacion\r\npara CSEROS',1,'A',0);
INSERT INTO `ew_war` VALUES (46,'kal_fa','Entreno','Medio','2007-01-04 22:15:00','evol.Team','TECHNIC','de_cpl_fire','Partido de preparacion\r\npara CSEROS',1,'A',0);
INSERT INTO `ew_war` VALUES (47,'kal_fa','Entreno','Medio','2007-01-05 22:15:00','evol.Team','TECHNIC','de_cpl_fire','Partido de preparacion\r\npara CSEROS',1,'A',0);
INSERT INTO `ew_war` VALUES (48,'kal_fa','Entreno','Medio','2007-01-22 22:10:00','evol.Team','TECHNIC','de_cpl_mill','Partido de preparacion\r\npara SPK',1,'A',0);
INSERT INTO `ew_war` VALUES (49,'kal_fa','Entreno','Medio','2007-01-23 22:10:00','evol.Team','TECHNIC','de_cpl_mill','Partido de preparacion\r\npara SPK',1,'A',0);
INSERT INTO `ew_war` VALUES (50,'kal_Fa','Entreno','Medio','2007-01-24 22:10:00','evol.Team','TECHNIC','de_cpl_mill','Partido de preparacion\r\npara SPK',1,'A',0);
INSERT INTO `ew_war` VALUES (51,'kal_fa','Entreno','Medio','2007-01-25 22:10:00','evol.Team','TECHNIC','de_cpl_mill','Partido de preparacion\r\npara SPK',1,'A',0);
INSERT INTO `ew_war` VALUES (53,'elmo','Liga','Medio','2007-01-28 22:00:00','Armor Kings','82.194.70.202:27015','de_cpl_mill','Primera War del squad B los de momento llamados Natural-evolUTION Team B.BoyZ',1,'A',0);
INSERT INTO `ew_war` VALUES (54,'kal_fa','Liga','Alto','2007-01-28 22:00:00','^CsTyLe','TECHNIC','de_cpl_mill','A-teAm Primer partido de SPK',1,'A',0);
INSERT INTO `ew_war` VALUES (55,'kal_fa','Entreno','Alto','2007-01-29 22:10:00','evol.Team','TECHNIC','de_cbble','Partido de preparacion\r\npara CSEROS',1,'A',0);
INSERT INTO `ew_war` VALUES (56,'kal_fa','Entreno','Alto','2007-01-30 22:10:00','evol.Team','TECHNIC','de_cbble','Partido de preparacion\r\npara CSEROS',1,'A',0);
INSERT INTO `ew_war` VALUES (57,'kal_fa','Entreno','Alto','2007-01-31 22:10:00','evol.Team','TECHNIC','de_cbble','Partido de preparacion\r\npara CSEROS',1,'A',0);
INSERT INTO `ew_war` VALUES (58,'kal_fa','Entreno','Alto','2007-02-01 22:10:00','evol.Team','TECHNIC','de_cbble','Partido de preparacion\r\npara CSEROS',1,'A',0);
INSERT INTO `ew_war` VALUES (59,'hr0d1c','Torneo SPK','Alto','2007-02-04 22:10:00','SurvivaL eSports','Technic','de_cbble','Segundo partido de primera division',1,'A',0);
INSERT INTO `ew_war` VALUES (60,'pollin46','Entreno','Alto','2007-02-05 22:00:00','evol.Team','TECHNIC','de_aztec','Sin comentarios',1,'A',0);
INSERT INTO `ew_war` VALUES (61,'pollin46','Entreno','Alto','2007-02-06 22:00:00','evol.Team','TECHNIC','de_aztec','Sin comentarios',1,'A',0);
INSERT INTO `ew_war` VALUES (62,'pollin46','Entreno','Alto','2007-02-07 22:00:00','evol.Team','TECHNIC','de_aztec','Sin comentarios',1,'A',0);
INSERT INTO `ew_war` VALUES (63,'pollin46','Entreno','Alto','2007-02-08 22:00:00','evol.Team','TECHNIC','de_aztec','Sin comentarios',1,'A',0);
INSERT INTO `ew_war` VALUES (65,'kal_fa','Liga','Alta','2007-02-11 22:00:00','Xplicit','TECHNIC','de_aztec','Partido de tramite en SPK',1,'A',0);
INSERT INTO `ew_war` VALUES (66,'kal_fa','Entreno','Alto','2007-02-12 22:00:00','evol.Team','TECHNIC','de_dust2','Partido de preparacion para GHOST SOURCE',1,'A',0);
INSERT INTO `ew_war` VALUES (67,'kal_fa','Entreno','Alto','2007-02-13 22:00:00','evol.Team','TECHNIC','de_dust2','Partido de preparacion para GHOST SOURCE',1,'A',0);
INSERT INTO `ew_war` VALUES (68,'kal_fa','Entreno','Alto','2007-02-14 22:00:00','evol.Team','TECHNIC','de_dust2','Partido de preparacion para GHOST SOURCE',1,'A',0);
INSERT INTO `ew_war` VALUES (69,'kal_fa','Entreno','Alto','2007-02-15 22:00:00','evol.Team','TECHNIC','de_dust2','Partido de preparacion para GHOST SOURCE',1,'A',0);
INSERT INTO `ew_war` VALUES (70,'raptor','Spirit KillerS','Medio','2006-02-18 22:00:00','Canary-Style','Technic','de_dust2','Ya sabeis estos los haceis isi, a si k gL&Hf',1,'A',0);
INSERT INTO `ew_war` VALUES (71,'pollin46','Spk','Medio','2007-02-18 22:00:00','Cstyle','TECHNIC BASE','de_dust2','Venga que estos nos Pakitos',1,'A',0);
INSERT INTO `ew_war` VALUES (73,'pollin46','Source Ghost','Bajo','2007-02-18 19:00:00','BV','TECHNIC BASE','de_dust2','Sin comentarios',1,'A',0);
INSERT INTO `ew_war` VALUES (74,'pollin46','Entreno','Medio','2007-02-21 22:00:00','evolUTION TEAM','TECHNIC BASE','de_inferno_pro','Sin comentarios',1,'A',0);
INSERT INTO `ew_war` VALUES (75,'pollin46','Entreno','Medio','2007-02-22 22:00:00','evolUTION TEAM','TECHNIC BASE','de_inferno_pro','Sin comentarios',1,'A',0);
INSERT INTO `ew_war` VALUES (76,'raptor','Cseros','Medio','2007-02-25 21:00:00','Supreme-Killers','Technic','de_inferno_pro','gL warrillas',1,'A',0);
INSERT INTO `ew_war` VALUES (78,'raptor','Ghost Source','Medio','2007-02-25 20:00:00','Co0lSpiritS','Consultar Ts2','de_nuke','l3l',1,'A',0);
INSERT INTO `ew_war` VALUES (80,'raptor','Spirit-KillerS','Medio-Alto','2007-02-25 22:45:00','SurviVaL','El de ellos','de_nuke','buuuuuuu',1,'A',0);
INSERT INTO `ew_war` VALUES (81,'Uchiha','Entreno','Medio','2007-02-26 22:00:00','evol.Team','SPARTA','de_prodigy','Sin comentarios',1,'B',0);
INSERT INTO `ew_war` VALUES (82,'Uchiha','Entreno','Medio','2007-02-27 22:00:00','evol.Team','SPARTA','de_prodigy','Sin comentarios',1,'B',0);
INSERT INTO `ew_war` VALUES (83,'Uchiha','Entreno','Medio','2007-02-28 22:00:00','evol.Team','SPARTA','de_prodigy','Sin comentarios',1,'B',0);
INSERT INTO `ew_war` VALUES (84,'Uchiha','Entreno','Medio','2007-03-01 22:00:00','evol.Team','SPARTA','de_prodigy','Sin comentarios',1,'B',0);
INSERT INTO `ew_war` VALUES (85,'kal_fa','Entreno','Alto','2007-03-01 22:00:00','evol.Team','TECHNIC','de_dust2','Preparacion del partido de semis',1,'A',0);
INSERT INTO `ew_war` VALUES (86,'kal_fa','Entreno','Alto','2007-03-05 22:00:00','evol.Team','TECHNIC','de_dust2','Preparacion del partido de semis',1,'A',0);
INSERT INTO `ew_war` VALUES (87,'kal_fa','Entreno','Alto','2007-03-06 22:00:00','evol.Team','TECHNIC','de_dust2','Preparacion del partido de semis',1,'A',0);
INSERT INTO `ew_war` VALUES (88,'kal_fa','Oficial','Medio','2007-03-04 22:30:00','PDB b','SPARTA','de_inferno_pro','Partido oficial de la liga SPK',1,'B',0);
INSERT INTO `ew_war` VALUES (90,'kal_fa','Oficial','Alto','2007-03-04 22:00:00','Xplicit','TECHNIC','de_inferno_pro','Partido decisivo en Spirit-killers',1,'A',1);
INSERT INTO `ew_war` VALUES (92,'pollin46','Entreno','Medio','2007-03-07 22:00:00','evol.Team','TECHNIC BASE','de_dust2','Sin comentarios',1,'A',0);
INSERT INTO `ew_war` VALUES (93,'pollin46','Entreno','Medio','2007-03-08 22:00:00','evol.Team','TECHNIC BASE','de_dust2','Sin comentarios',1,'A',0);
INSERT INTO `ew_war` VALUES (96,'qete','Entreno','Medio','2007-03-07 22:00:00','evol.Team','82.194.70.202:27030','dod_thunder_b1.bsp','Sin comentarios',1,'DOD',0);
INSERT INTO `ew_war` VALUES (97,'qete','Entreno','Medio','2007-03-08 22:00:00','evol.Team','82.194.70.202:27030','dod_thunder_b1.bsp','Sin comentarios',1,'DOD',0);
INSERT INTO `ew_war` VALUES (99,'kal_fa','Entreno','Medio','2007-03-09 22:00:00','evol.Team','TECHNIC','de_dust2','Penultimo entrenamiento de la semana',1,'A',0);
INSERT INTO `ew_war` VALUES (100,'kal_fa','Oficial','Medio','2007-03-09 22:00:00','survivaL^','TECHNIC','de_nuke','Partido de recuperacion de SPK, aun no esta confirmado 100%',1,'A',1);
INSERT INTO `ew_war` VALUES (101,'qete','Entreno','Medio','2007-03-12 22:00:00','evol.Team','THREAT BASE','dod_thunder_b1.bsp','Game-Zero Announce DoD: Source Cup (19 de Marzo)',1,'DOD',0);
INSERT INTO `ew_war` VALUES (102,'kal_fa','Oficial','Alto','2007-03-11 22:00:00','N2Ku','TECHNIC','de_dust2','Partido de semifinales de CSEROS',1,'A',1);
INSERT INTO `ew_war` VALUES (103,'qete','Entreno','Medio','2007-03-13 22:00:00','evol.Team','THREAT BASE','dod_thunder_b1.bsp',' Game-Zero Announce DoD: Source Cup (19 de Marzo)',1,'DOD',0);
INSERT INTO `ew_war` VALUES (104,'qete','Entreno','Medio','2007-03-14 22:00:00','evol.Team','THREAT BASE','dod_argentan','Game-Zero Announce DoD: Source Cup  (19 de Marzo)',1,'DOD',0);
INSERT INTO `ew_war` VALUES (105,'qete','Entreno','Medio','2007-03-15 22:00:00','evol.Team','THREAT BASE','dod_argentan',' Game-Zero Announce DoD: Source Cup  (19 de Marzo)',1,'DOD',0);
INSERT INTO `ew_war` VALUES (106,'qete','Entreno','Medio','2007-03-16 22:00:00','evol.Team','THREAT BASE','dod_flash',' Game-Zero Announce DoD: Source Cup  (10 de Marzo)\r\n',1,'DOD',0);
INSERT INTO `ew_war` VALUES (107,'kalfa','Entreno','Medio','2007-03-12 22:00:00','evol.Team','TECHNIC','de_aztec','Preparacion de la final en Cseros (18-03)',1,'A',0);
INSERT INTO `ew_war` VALUES (108,'kalfa','Entreno','Medio','2007-03-13 22:00:00','evol.Team','TECHNIC','de_aztec','Preparacion de la final en Cseros (18-03)',1,'A',0);
INSERT INTO `ew_war` VALUES (109,'kalfa','Entreno','Medio','2007-03-14 22:00:00','evol.Team','TECHNIC','de_aztec','Preparacion de la final en Cseros (18-03)',1,'A',0);
INSERT INTO `ew_war` VALUES (110,'kalfa','Entreno','Medio','2007-03-15 22:00:00','evol.Team','TECHNIC','de_aztec','Preparacion de la final en Cseros (18-03)',1,'A',0);
INSERT INTO `ew_war` VALUES (113,'','Oficial','Alto','2007-03-19 19:45:00','Shake','193.192.58.51:27200','dod_argentan','TIWAZ on | todos en el TS2 a las 19:30:00',1,'DOD',0);
INSERT INTO `ew_war` VALUES (115,'qete','Oficial','Alto','2007-03-19 19:00:00','The Last Resort','82.194.70.202:27030','dod_thunder_b1.bsp','TIWAZ on | Todos en el  TS2  a las 18:30',1,'DOD',0);
INSERT INTO `ew_war` VALUES (116,'qete','Oficial','Alto','2007-03-19 20:30:00','The Firebirds','91.151.98.70:27065','dod_coire_rc3','TIWAZ on | Todos en TS2 a las 20:15:00',1,'DOD',0);
INSERT INTO `ew_war` VALUES (117,'uchiha','Oficial','source ghost 3º','2007-03-19 21:00:00','Los olas B','Sparta','CPL_MIL','Partido contra los olas en el Sparta a las 21:00 de la liga source ghost. Primer partido oficial, suerte a todos e intentar estar 15 minutos antes para aclarar posis de gente q no acudio a entrenamientos. Un saludo, Uchiha.',1,'B',0);
INSERT INTO `ew_war` VALUES (118,'pollin46','Entreno','Media','2007-03-19 22:00:00','evolUTION TEAM','TECHNIC BASE','de_train','Sin comentarios',1,'A',0);
INSERT INTO `ew_war` VALUES (120,'pollin46','Entreno','Medio','2007-03-20 22:00:00','evolUTION TEAM','TECHNIC BASE','de_train','Sin comentarios',1,'A',0);
INSERT INTO `ew_war` VALUES (121,'pollin46','Entreno','Medio','2007-03-21 22:00:00','evolUTION TEAM','TECHNIC BASE','de_train','Sin comentarios',1,'A',0);
INSERT INTO `ew_war` VALUES (122,'pollin46','Entreno','Medio','2007-03-22 22:00:00','evolUTION TEAM','TECHNIC BASE','de_train','Sin comentarios',1,'A',0);
INSERT INTO `ew_war` VALUES (123,'uchiha','Entreno','Alto','2007-03-20 23:00:00','REUNION SQUAD B','TS2','REUNION SQUAD B','iMPORTANTE: Visto que todos estamos en desacuerdo sobre el ritmo que ha cojido el team b en las 2 ultimas semanas mañana hay reunión. Ruego por favor confirmen asistencia. Un saludo, Uchiha',1,'B',0);
INSERT INTO `ew_war` VALUES (124,'qete','Oficial','Alto','2007-03-22 21:00:00','Comunidad Bruquetas','a determinar','coire_rc3  y  Anzio','Liga Española de DOD:S media hora  antes del partido    \r\nen TS2',1,'DOD',0);
INSERT INTO `ew_war` VALUES (125,'pollin46','Entreno','Medio','2007-03-26 22:00:00','evolUTION TEAM','TECHNIC BASE','de_train','Sin comentarios',1,'A',0);
INSERT INTO `ew_war` VALUES (126,'pollin46','Entreno','Medio','2007-03-27 22:00:00','evolUTION TEAM','TECHNIC BASE','de_train','Sin comentarios',1,'A',0);
INSERT INTO `ew_war` VALUES (127,'pollin46','Entreno','Medio','2007-03-28 22:00:00','evolUTION TEAM','TECHNIC BASE','de_train','Sin comentarios',1,'A',0);
INSERT INTO `ew_war` VALUES (128,'pollin46','Entreno','Medio','2007-03-29 22:00:00','evolUTION TEAM','TECHNIC BASE','de_train','Sin comentarios',1,'A',0);
INSERT INTO `ew_war` VALUES (129,'pollin46','Oficial','Bajo','2007-04-01 21:00:00','Eresunenfermo','@91.151.98.133:27035','de_cpl_fire','Sin comentarios',1,'A',1);
INSERT INTO `ew_war` VALUES (130,'uchiha','Oficial','Alto','2007-04-01 21:00:00','cholas de colores','por especificar aun','cpl_fire','Nos enfrentamos en cuartos de final de spk contra cholas de colores. El problema es que aun no se cual sera el servidor, el nuestro va mal y el suyo tb asi q solicitare uno a la organizacion haber si hay suerte. Un SALUDO, uCHIHA',1,'B',0);
INSERT INTO `ew_war` VALUES (131,'uchiha','Oficial','Alto','2007-04-01 22:00:00','Sombras del terror','Rival','cpl_fire','Partido de source ghost de liguilla, recordar que ascendimos a 2º division asi que a darlo todo. Un saludo UCHIHA',1,'B',0);
INSERT INTO `ew_war` VALUES (132,'pollin46','Oficial','Medio','2007-04-01 22:00:00','Survival','Por confirmar','de_train','Sin comentarios',1,'A',1);
INSERT INTO `ew_war` VALUES (133,'kal_fa','Entreno','Medio','2007-04-10 22:00:00','evol.Team','TECHNIC BASE','de_train','Partido para la final de loosers',1,'A',0);
INSERT INTO `ew_war` VALUES (134,'kal_fa','Entreno','Medio','2007-04-11 22:00:00','evol.Team','TECHNIC BASE','de_train','Partido para la final de loosers',1,'A',0);
INSERT INTO `ew_war` VALUES (135,'kal_fa','Entreno','Medio','2007-04-12 22:00:00','evol.Team','TECHNIC BASE','de_train','Partido para la final de loosers',1,'A',0);
INSERT INTO `ew_war` VALUES (136,'kal_fa','Oficial','Medio','2007-04-15 22:00:00','N2Ku','\r\n84.20.5.248:27042','de_train','Final de loosers Cseros \'07 2nda',1,'A',1);
INSERT INTO `ew_war` VALUES (137,'kal_fa','Entreno','Medio','2007-04-15 16:00:00','evol.Team','TECHNIC BASE','de_train','Ultimo entreno en train',1,'A',0);
INSERT INTO `ew_war` VALUES (138,'pollin46','Oficial','Bajo','2007-04-15 20:00:00','Rop','TECHNIC BASE','de_cpl_mill','Sin comentarios',1,'A',1);
INSERT INTO `ew_war` VALUES (139,'hr0d1c','Entreno','-','2007-04-17 22:00:00','-','-','de_contra','Preparacion final vs XIII',1,'A',0);
INSERT INTO `ew_war` VALUES (141,'bet4','Entreno','medio','2007-04-18 22:00:00','Desconocido','91.151.98.11:27065','Sin definir','esta es la correcta me ekivoke en la primera',1,'B',0);
INSERT INTO `ew_war` VALUES (142,'kal_fa','Entreno','Medio','2007-04-19 22:00:00','evol.Team','TECHNIC','de_contra','preparacion en de_contra',1,'A',0);
INSERT INTO `ew_war` VALUES (143,'bet4','Entreno','medio','2007-04-19 22:00:00','Desconocido','91.151.98.11:27065','Sin definir','hoy yo no estare intentare dejar un responsable o entrenar team play dnd kerais',1,'B',0);
INSERT INTO `ew_war` VALUES (144,'pollin46','Oficial','Alto','2007-04-22 20:00:00','XIII','Servidor Cseros','de_contra; de_cpl_mi','Sin comentarios',1,'A',0);
INSERT INTO `ew_war` VALUES (145,'pollin46','Oficial','MEdio','2007-04-22 22:00:00','nTi','Technic','de_inferno_pro','Sin comentarios',1,'A',1);
INSERT INTO `ew_war` VALUES (146,'bet4','Entreno','medio','2007-04-23 22:00:00','Desconocido','91.151.98.11:27065','Sin definir','empezaremos a formar el ekipo b arriva team b!',1,'B',0);
INSERT INTO `ew_war` VALUES (147,'bet4','Entreno','medio','2007-04-24 22:00:00','Desconocido','91.151.98.11:27065','Sin definir','Sin comentarios',1,'B',0);
INSERT INTO `ew_war` VALUES (148,'bet4','Entreno','medio','2007-04-25 22:00:00','Desconocido','91.151.98.11:27065','Sin definir','Sin comentarios',1,'B',0);
INSERT INTO `ew_war` VALUES (149,'bet4','Entreno','medio','2007-05-02 22:00:00','Desconocido','91.151.98.11:27065','Sin definir','Sin comentarios',1,'B',0);
INSERT INTO `ew_war` VALUES (150,'bet4','Entreno','medio','2007-05-03 22:00:00','Desconocido','91.151.98.11:27065','Sin definir','Sin comentarios',0,'B',0);
INSERT INTO `ew_war` VALUES (151,'bet4','Entreno','medio','2007-05-07 22:00:00','Desconocido','91.151.106.167:27035','Sin definir','Sin comentarios',1,'B',0);
INSERT INTO `ew_war` VALUES (152,'bet4','Oficial','alto','2007-05-08 22:00:00','Desconocido','@IP:Puerto','Sin definir','reunion importate para el clan team b intentar no faltar gracias',1,'B',0);
INSERT INTO `ew_war` VALUES (153,'bet4','Oficial','alto','2007-05-09 22:00:00','Desconocido','@IP:Puerto','Sin definir','reunion importante sobre el squad b ',1,'B',0);

#
#  Foreign keys for table ew_stats
#

ALTER TABLE `ew_stats`
  ADD FOREIGN KEY (`warid`) REFERENCES `ew_results` (`id`) ON DELETE CASCADE;


/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
