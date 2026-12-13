-- =====================================================================
-- GAMEZONE - ULTIMATE GAMING DOWNLOAD WEBSITE
-- Complete MySQL database (schema + seed content)
-- File: database/gamezone.sql
--
-- Import (XAMPP):
--   1. Open phpMyAdmin -> Import -> choose this file -> Go
--   or terminal:
--     mysql -u root -p < database/gamezone.sql
--
-- Default accounts after import (ONE-TIME LOCAL DEMO CREDENTIAL):
--   Admin:  admin   / Admin@GameZone123   (super_admin - full control)
--   Editor: editor / Admin@GameZone123   (editor - content only)
--   Change both immediately via Admin -> My Account.
--   These are demo credentials for local development only — never reuse
--   or expose them in a production deployment.
--
-- Starter content (all legally distributable free games):
--   40 games imported from the free-to-game API (official / authorized
--   store links) + local banners/logos + 1 giveaway + 12 categories +
--   settings + admins.
-- EMPTY by design: users, reviews, contact messages, wishlist, blog —
-- populate via the site and Admin panels.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;
DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `admins` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `role` enum('super_admin','editor') NOT NULL DEFAULT 'editor',
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `last_login_at` datetime DEFAULT NULL,
  `last_login_ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_username` (`username`),
  UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
INSERT INTO `admins` VALUES
(1,'admin','admin@gamezone.local','$2y$12$zmT7tQlql9ezth41nd1EveubAxYr.j7b7J.n3x10UZDDIqzjCDiTK','GameZone Administrator','super_admin',1,'2026-12-13 03:56:10','127.0.0.1','2026-12-11 05:54:12','2026-12-13 03:56:10'),
(2,'editor','editor@gamezone.example','$2y$12$cf14imtEHc5CR8GahQDs4.mGtLOuAuYnXG9Vsx3D.0JYaUgmStXy.',NULL,'editor',1,'2026-12-12 13:27:37','127.0.0.1','2026-12-11 05:54:12','2026-12-12 13:27:37');
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
DROP TABLE IF EXISTS `advertisements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `advertisements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `slot` varchar(30) NOT NULL COMMENT 'header, sidebar, footer, inline',
  `title` varchar(150) DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `target_url` varchar(500) DEFAULT NULL,
  `html_code` text DEFAULT NULL COMMENT 'Custom ad HTML (optional)',
  `impressions` int(10) unsigned NOT NULL DEFAULT 0,
  `clicks` int(10) unsigned NOT NULL DEFAULT 0,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ads_slot` (`slot`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `advertisements` DISABLE KEYS */;
/*!40000 ALTER TABLE `advertisements` ENABLE KEYS */;
DROP TABLE IF EXISTS `blog_posts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `blog_posts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `slug` varchar(220) NOT NULL,
  `excerpt` varchar(500) NOT NULL,
  `content` mediumtext NOT NULL,
  `cover_image` varchar(500) DEFAULT NULL,
  `author_name` varchar(100) DEFAULT NULL,
  `tags` varchar(255) DEFAULT NULL,
  `status` enum('published','draft') NOT NULL DEFAULT 'published',
  `views` int(10) unsigned NOT NULL DEFAULT 0,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` varchar(500) DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_sponsored` tinyint(1) NOT NULL DEFAULT 0,
  `sponsor_url` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_blog_slug` (`slug`),
  KEY `idx_blog_status_date` (`status`,`published_at`),
  FULLTEXT KEY `ft_blog` (`title`,`excerpt`,`content`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `blog_posts` DISABLE KEYS */;
/*!40000 ALTER TABLE `blog_posts` ENABLE KEYS */;
DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(60) DEFAULT NULL COMMENT 'Bootstrap Icons class',
  `color` varchar(20) DEFAULT NULL COMMENT 'Accent hex color',
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` varchar(500) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`),
  KEY `idx_categories_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES
(1,'Action Games','action-games','Adrenaline-pumping action games with fast combat, explosions and reflex-driven gameplay.','bi-lightning-charge-fill','#39ff14','Free Action Games - Download | GameZone','Explore free action games for PC, Android and browser. Fast combat, epic battles and instant play.',1,1,'2026-12-11 05:54:12'),
(2,'Adventure Games','adventure-games','Story-rich journeys, exploration and discovery across magical and dangerous worlds.','bi-compass-fill','#a855f7','Free Adventure Games - Download | GameZone','Discover free adventure games. Explore vast worlds, solve mysteries and live unforgettable stories.',2,1,'2026-12-11 05:54:12'),
(3,'Racing Games','racing-games','High-speed racing, drifting and vehicular competition for speed lovers.','bi-speedometer2','#00e5ff','Free Racing Games - Download | GameZone','Play free racing games on PC, Android and browser. Supercars, karts and crazy speed.',3,1,'2026-12-11 05:54:12'),
(4,'Shooting Games','shooting-games','Precision, aim and firepower - FPS, TPS and bullet-hell shooters.','bi-crosshair','#f472b6','Free Shooting Games - Download | GameZone','Free shooting games for every platform. FPS, battle royale and tactical shooters.',4,1,'2026-12-11 05:54:12'),
(5,'Simulation Games','simulation-games','Realistic simulators - build, fly, drive and manage virtual worlds.','bi-gear-wide-connected','#2dd4bf','Free Simulation Games - Download | GameZone','Free simulation games: management, flight and life simulators for PC and browser.',5,1,'2026-12-11 05:54:12'),
(6,'Sports Games','sports-games','Football, basketball, racing sports and competitive arcade sports titles.','bi-trophy-fill','#facc15','Free Sports Games - Download | GameZone','Free sports games - football, pool, racing and more. Play instantly on any device.',6,1,'2026-12-11 05:54:12'),
(7,'Strategy Games','strategy-games','Think ahead - RTS, tower defense, card strategy and tactical mind games.','bi-diagram-3-fill','#8b5cf6','Free Strategy Games - Download | GameZone','Free strategy games for PC and mobile. Outsmart opponents in RTS, cards and tactics.',7,1,'2026-12-11 05:54:12'),
(8,'Horror Games','horror-games','Survival horror, jump scares and psychological terror for brave souls.','bi-ghost','#e879f9','Free Horror Games - Download | GameZone','Free horror games - survival terror, jump scares and creepy atmospheres you can handle.',8,1,'2026-12-11 05:54:12'),
(9,'Open World Games','open-world-games','Massive sandbox worlds with endless exploration and total freedom.','bi-globe-americas','#4ade80','Free Open World Games - Download | GameZone','Free open world games. Huge maps, endless exploration and complete freedom to roam.',9,1,'2026-12-11 05:54:12'),
(10,'Puzzle Games','puzzle-games','Brain teasers, match-3 and logic puzzles that challenge your mind.','bi-puzzle-fill','#c026d3','Free Puzzle Games - Download | GameZone','Free puzzle games for all ages. Logic, match-3 and brain teasers online and offline.',10,1,'2026-12-11 05:54:12'),
(11,'Multiplayer Games','multiplayer-games','Team up or go head-to-head in online multiplayer games with friends.','bi-people-fill','#22d3ee','Free Multiplayer Games - Play Online | GameZone','Free multiplayer games - play online with friends across PC, Android and browser.',11,1,'2026-12-11 05:54:12'),
(12,'Offline Games','offline-games','No internet? No problem. Games that run fully without a connection.','bi-download','#b5ff39','Free Offline Games - Download | GameZone','Best free offline games for PC and Android. No WiFi needed, play anytime anywhere.',12,1,'2026-12-11 05:54:12');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
DROP TABLE IF EXISTS `contact_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `contact_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `status` enum('new','read','replied') NOT NULL DEFAULT 'new',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `read_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_messages_status` (`status`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `contact_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `contact_messages` ENABLE KEYS */;
DROP TABLE IF EXISTS `download_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `download_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `game_id` bigint(20) unsigned NOT NULL,
  `link_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_history_user` (`user_id`,`created_at`),
  KEY `idx_history_game` (`game_id`,`created_at`),
  KEY `fk_history_link` (`link_id`),
  CONSTRAINT `fk_history_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_history_link` FOREIGN KEY (`link_id`) REFERENCES `download_links` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `download_history` DISABLE KEYS */;
/*!40000 ALTER TABLE `download_history` ENABLE KEYS */;
DROP TABLE IF EXISTS `download_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `download_links` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `game_id` bigint(20) unsigned NOT NULL,
  `label` varchar(120) NOT NULL COMMENT 'e.g. Steam - Official',
  `url` varchar(500) NOT NULL,
  `source_type` enum('official_store','developer','platform','authorized') NOT NULL DEFAULT 'developer',
  `file_type` varchar(20) DEFAULT NULL COMMENT 'exe, apk, web, zip...',
  `file_size` varchar(40) DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_links_game` (`game_id`,`status`,`sort_order`),
  CONSTRAINT `fk_links_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=144 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `download_links` DISABLE KEYS */;
INSERT INTO `download_links` VALUES
(104,3,'Free to Play (FreeToGame)','https://www.freetogame.com/open/pubg','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:40'),
(105,4,'Free to Play (FreeToGame)','https://www.freetogame.com/open/enlisted','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:40'),
(106,5,'Free to Play (FreeToGame)','https://www.freetogame.com/open/nte','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:40'),
(107,6,'Free to Play (FreeToGame)','https://www.freetogame.com/open/fall-guys','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:41'),
(108,7,'Free to Play (FreeToGame)','https://www.freetogame.com/open/game-of-thrones-winter-is-coming','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:41'),
(109,8,'Free to Play (FreeToGame)','https://www.freetogame.com/open/elvenar','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:41'),
(110,9,'Free to Play (FreeToGame)','https://www.freetogame.com/open/neverwinter','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:42'),
(111,10,'Free to Play (FreeToGame)','https://www.freetogame.com/open/lost-ark','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:42'),
(112,11,'Free to Play (FreeToGame)','https://www.freetogame.com/open/genshin-impact','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:42'),
(113,12,'Free to Play (FreeToGame)','https://www.freetogame.com/open/hero-wars','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:44'),
(114,13,'Free to Play (FreeToGame)','https://www.freetogame.com/open/world-of-warships','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:44'),
(115,14,'Free to Play (FreeToGame)','https://www.freetogame.com/open/world-of-tanks','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:45'),
(116,15,'Free to Play (FreeToGame)','https://www.freetogame.com/open/crystal-saga-nova','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:45'),
(117,16,'Free to Play (FreeToGame)','https://www.freetogame.com/open/diablo-immortal','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:45'),
(118,17,'Free to Play (FreeToGame)','https://www.freetogame.com/open/pso2-new-genesis','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:46'),
(119,18,'Free to Play (FreeToGame)','https://www.freetogame.com/open/war-thunder','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:46'),
(120,19,'Free to Play (FreeToGame)','https://www.freetogame.com/open/aion-2','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:46'),
(121,20,'Free to Play (FreeToGame)','https://www.freetogame.com/open/battlefield-redsec','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:47'),
(122,21,'Free to Play (FreeToGame)','https://www.freetogame.com/open/marvel-rivals','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:47'),
(123,22,'Free to Play (FreeToGame)','https://www.freetogame.com/open/forge-of-empires','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:48'),
(124,23,'Free to Play (FreeToGame)','https://www.freetogame.com/open/star-trek-online','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:49'),
(125,24,'Free to Play (FreeToGame)','https://www.freetogame.com/open/where-winds-meet','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:49'),
(126,25,'Free to Play (FreeToGame)','https://www.freetogame.com/open/brighter-shores','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:49'),
(127,26,'Free to Play (FreeToGame)','https://www.freetogame.com/open/halo-infinite','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:49'),
(128,27,'Free to Play (FreeToGame)','https://www.freetogame.com/open/valorant','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:50'),
(129,28,'Free to Play (FreeToGame)','https://www.freetogame.com/open/pso2','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:50'),
(130,29,'Free to Play (FreeToGame)','https://www.freetogame.com/open/call-of-duty-warzone','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:51'),
(131,30,'Free to Play (FreeToGame)','https://www.freetogame.com/open/destiny-2','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:51'),
(132,31,'Free to Play (FreeToGame)','https://www.freetogame.com/open/apex-legends','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:52'),
(133,32,'Free to Play (FreeToGame)','https://www.freetogame.com/open/fortnite-battle-royale','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:53'),
(134,33,'Free to Play (FreeToGame)','https://www.freetogame.com/open/blade-and-soul','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:53'),
(135,34,'Free to Play (FreeToGame)','https://www.freetogame.com/open/brawlhalla','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:53'),
(136,35,'Free to Play (FreeToGame)','https://www.freetogame.com/open/trove','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:54'),
(137,36,'Free to Play (FreeToGame)','https://www.freetogame.com/open/guild-wars-2','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:54'),
(138,37,'Free to Play (FreeToGame)','https://www.freetogame.com/open/goodgame-empire','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:55'),
(139,38,'Free to Play (FreeToGame)','https://www.freetogame.com/open/tibia','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:55'),
(140,39,'Free to Play (FreeToGame)','https://www.freetogame.com/open/path-of-exile-2','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:56'),
(141,40,'Free to Play (FreeToGame)','https://www.freetogame.com/open/steel-aces','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:56'),
(142,41,'Free to Play (FreeToGame)','https://www.freetogame.com/open/tyr','platform',NULL,NULL,1,0,1,'2026-12-12 14:03:56'),
(143,2,'Free to Play (FreeToGame)','https://www.freetogame.com/open/overwatch','platform',NULL,NULL,1,0,1,'2026-12-13 03:56:40');
/*!40000 ALTER TABLE `download_links` ENABLE KEYS */;
DROP TABLE IF EXISTS `game_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `game_categories` (
  `game_id` bigint(20) unsigned NOT NULL,
  `category_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`game_id`,`category_id`),
  KEY `idx_gc_category` (`category_id`),
  CONSTRAINT `fk_gc_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_gc_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `game_categories` DISABLE KEYS */;
INSERT INTO `game_categories` VALUES
(2,1),
(34,1),
(2,2),
(5,2),
(10,2),
(24,2),
(2,3),
(2,4),
(3,4),
(4,4),
(13,4),
(14,4),
(18,4),
(20,4),
(21,4),
(26,4),
(27,4),
(29,4),
(30,4),
(31,4),
(32,4),
(40,4),
(41,4),
(2,5),
(2,6),
(2,7),
(7,7),
(8,7),
(22,7),
(37,7),
(2,8),
(2,9),
(2,10),
(2,11),
(9,11),
(12,11),
(15,11),
(16,11),
(17,11),
(19,11),
(23,11),
(25,11),
(28,11),
(33,11),
(35,11),
(36,11),
(38,11),
(39,11),
(2,12);
/*!40000 ALTER TABLE `game_categories` ENABLE KEYS */;
DROP TABLE IF EXISTS `game_screenshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `game_screenshots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `game_id` bigint(20) unsigned NOT NULL,
  `type` enum('image','video') NOT NULL DEFAULT 'image',
  `url` varchar(500) NOT NULL COMMENT 'Relative path or https URL',
  `embed_id` varchar(64) DEFAULT NULL COMMENT 'YouTube id when type=video',
  `alt_text` varchar(255) DEFAULT NULL COMMENT 'SEO alt attribute',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_screenshots_game` (`game_id`,`sort_order`),
  CONSTRAINT `fk_screenshots_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=98 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `game_screenshots` DISABLE KEYS */;
/*!40000 ALTER TABLE `game_screenshots` ENABLE KEYS */;
DROP TABLE IF EXISTS `games`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `games` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `summary` varchar(500) NOT NULL COMMENT 'Short card description',
  `description` mediumtext NOT NULL COMMENT 'Full game description',
  `logo` varchar(500) DEFAULT NULL,
  `banner` varchar(500) DEFAULT NULL,
  `video_embed` varchar(255) DEFAULT NULL COMMENT 'YouTube video id for trailer',
  `developer` varchar(120) DEFAULT NULL,
  `publisher` varchar(120) DEFAULT NULL,
  `release_date` date DEFAULT NULL,
  `platforms` varchar(60) NOT NULL DEFAULT 'pc' COMMENT 'Comma list: pc,android,browser',
  `version` varchar(40) DEFAULT NULL,
  `file_size` varchar(40) DEFAULT NULL,
  `languages` varchar(300) DEFAULT NULL COMMENT 'Comma list',
  `sys_req_min` text DEFAULT NULL,
  `sys_req_rec` text DEFAULT NULL,
  `install_instructions` text DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `is_trending` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('published','draft','archived') NOT NULL DEFAULT 'published',
  `views` int(10) unsigned NOT NULL DEFAULT 0,
  `downloads` int(10) unsigned NOT NULL DEFAULT 0,
  `avg_rating` decimal(3,2) NOT NULL DEFAULT 0.00,
  `rating_count` int(10) unsigned NOT NULL DEFAULT 0,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` varchar(500) DEFAULT NULL,
  `affiliate_url` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_games_slug` (`slug`),
  KEY `idx_games_status_created` (`status`,`created_at`),
  KEY `idx_games_featured` (`is_featured`,`status`),
  KEY `idx_games_trending` (`is_trending`,`status`),
  KEY `idx_games_downloads` (`downloads` DESC),
  KEY `idx_games_rating` (`avg_rating` DESC),
  KEY `idx_games_platforms` (`platforms`),
  KEY `idx_games_title` (`title`)
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `games` DISABLE KEYS */;
INSERT INTO `games` VALUES
(2,'Overwatch','overwatch','A hero-focused first-person team shooter from Blizzard Entertainment.','The tale of the hero organization Overwatch continues in Overwatch 2. This new take on the popular team shooter changes up things a little with five-man teams, redefined classes, and new playable characters. With the adjustment to 5v5, players now have more individual impact than in the previous game.\n\nChallenge yourself in all-new modes. Take control of a robot with your team in Push and take it to the enemy base before the enemy can take it from you. Explore all new areas, including iconic real-world cities such as New York, Rome, Monte Carlo, Toronto, and more.\n\nOverwatch 2 features an update schedule that drops new content every nine weeks. It also boasts a regular battle pass – both free and premium. This is where some of the game’s characters will be obtained.','assets/images/import/overwatch-logo-49db26.jpg','assets/images/import/overwatch-banner-b16170.jpg',NULL,'Blizzard Entertainment','Activision Blizzard','2022-10-04','pc',NULL,NULL,'English',NULL,NULL,NULL,0,1,'published',5,0,0.00,0,NULL,'A hero-focused first-person team shooter from Blizzard Entertainment. — download Overwatch free from the official source.',NULL,'2026-12-12 14:03:39','2026-12-13 03:56:55'),
(3,'PUBG: BATTLEGROUNDS','pubg-battlegrounds','Get into the action in one of the longest running battle royale games PUBG Battlegrounds.','Get into the action in one of the longest running battle royale games PUBG Battlegrounds. Originally titled PlayerUnknown’s Battlegrounds, the game has been offering players the full battle royale experience in a more realistic setting since 2017. Test yourself against 99 other players on seven different maps using whatever weapons you can find. Just be sure to be the last one standing, because that’s the only way to win.\r\n\r\nGo it alone or play with friends in groups of two or four. Start out with only the clothes on your back, loot buildings, towns, and other locations to obtain the equipment you need. This includes weapons, armor, vehicles, and more. If you want the really good gear – and it’s likely you do – you’ll have to take some risks and head to the more dangerous zones on the map.\r\n\r\nAs is generally the case with the battle royale formula, PUBG’s map shrinks over time, herding all players into a random location where they will eventually have no choice but to engage each other or risk taking damage outside the restricted area. At the same time, random areas of the map will be bombed. So, players must be aware of both events and do their best to avoid them.\r\n\r\nPUBG Battlegrounds is free-to-play and offers players purchasable items in the form of cosmetics. These do not impact game play.','assets/images/import/pubg-battlegrounds-logo-b9aa22.jpg','assets/images/import/pubg-battlegrounds-banner-669931.jpg',NULL,'KRAFTON, Inc.','KRAFTON, Inc.','2022-01-12','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'PUBG: BATTLEGROUNDS Free Download | GameZone','Get into the action in one of the longest running battle royale games PUBG Battlegrounds. — download PUBG: BATTLEGROUNDS free from the official source.',NULL,'2026-12-12 14:03:40','2026-12-12 14:03:40'),
(4,'Enlisted','enlisted','Get ready to command your own World War II military squad in Gaijin and Darkflow Software’s MMO squad-based shooter Enlisted.','Get ready to command your own World War II military squad in Gaijin and Darkflow Software’s squad-based shooter Enlisted. Play as an infantry squad leader, tank crew, or even an aircraft pilot in a game where everything from the uniforms and weapons to the vehicles are designed with historical accuracy in mind.\r\n\r\nIn Enlisted, players can train an equip their squad with weapons and other useful items before taking them into battle. Players control one soldier in their squad at a time, and have the ability to switch when a part of the squad has been defeated. When one solider is under player control, the rest are controlled by AI that obeys player orders.\r\n\r\nPlayers have access to four different campaigns, each associated with a specific real-world battle. In each instance the squads, weaponry, vehicles and more will appropriately correspond to each location and date. The game offers hundreds of realistic weapons as well as vehicles that World War II buffs will be familiar with. \r\n\r\nAs for the squads, players have access to 12 different kinds of specialists. In addition to the soldiers that spawn naturally, players can recruit additional ones.','assets/images/import/enlisted-logo-53d1c5.jpg','assets/images/import/enlisted-banner-ea2043.jpg',NULL,'Darkflow Software','Gaijin Entertainment','2021-04-08','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Enlisted Free Download | GameZone','Get ready to command your own World War II military squad in Gaijin and Darkflow Software’s MMO squad-based shooter Enlisted. — download Enlisted free from the official source.',NULL,'2026-12-12 14:03:40','2026-12-12 14:03:40'),
(5,'Neverness to Everness','neverness-to-everness','Neverness to Everness is a gacha game that blends some GTA-style play with team-based combat.','Welcome to Hethereau, a city where humans live side by side with the supernatural, and individuals with special abilities known as “Espers” are tasked with dealing with anomalous threats. In Hotta Studio’s urban open-world action RPG, players take on the role of a special Esper, designated “Esper Zero,” who, in their role as the Appraiser at Eibon Antique Shop, helps hunt anomalies and deal with other problems in the city.\r\n\r\nNeverness to Everness is a gacha game that blends some GTA/Saint Row-style play with team-based combat and supernatural mysteries. The game is set in a city filled with plenty to explore. Simply walking to the corner store could be filled with danger, with anomalous activity happening frequently and plenty of characters to interact with. As players explore, they’ll be able to interact with friends on a regular basis, developing bonds and earning rewards for doing so.</p>\r\n<p>In addition to their job as the Appraiser, players can engage in other activities, including working at various shops to earn money for cars, apartments, and more. As their friendships develop, they can invite characters to their home, take them on rides in their car, or simply hang out and go on dates. Other activities include fishing and racing. Just don’t get caught breaking the law, or you will spend time in jail.\r\n\r\nNTE also boasts multiplayer features. These include things like games of Mahjong at the local maid cafe. Or, if you’re looking for something more daring, how about a bank heist? It’s the kind of activity that demands friends.','assets/images/import/neverness-to-everness-logo-84e604.jpg','assets/images/import/neverness-to-everness-banner-5ec183.jpg',NULL,'Hotta Studio','Perfect World Entertainment','2026-04-29','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Neverness to Everness Free Download | GameZone','Neverness to Everness is a gacha game that blends some GTA-style play with team-based combat. — download Neverness to Everness free from the official source.',NULL,'2026-12-12 14:03:40','2026-12-12 14:03:40'),
(6,'Fall Guys','fall-guys','Play the most competitive massively multiplayer party royale game featuring beans ever for free on a variety of platforms.','Play the most competitive massively multiplayer party royale game featuring beans ever for free on a variety of platforms. Mediatonic’s obstacle course-style game Fall Guys offers players all the excitement of being in a Japanese-style game show – only as a bean and with less chance of severe injury.\r\n\r\nMake your way through the obstacle course as quickly as possible while avoiding all the dangers, and everyone else who’d like to take you out and take your spot at the top. Make the run by yourself or work together in teams… until you don’t need your friends any more, that is. Run across spinning tubes with holes in them. Dodge big blades and big balls. Break your way through doors.\r\n And do it all in style, with your choice of bean-shaped costumes.\r\n\r\nPlayers can join their friends across several platforms including PlayStation, Xbox, Nintendo Switch, and PC (via the Epic Games Store).','assets/images/import/fall-guys-logo-a25035.jpg','assets/images/import/fall-guys-banner-dbb122.jpg',NULL,'Mediatonic','Mediatonic','2020-08-04','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Fall Guys Free Download | GameZone','Play the most competitive massively multiplayer party royale game featuring beans ever for free on a variety of platforms. — download Fall Guys free from the official source.',NULL,'2026-12-12 14:03:41','2026-12-12 14:03:41'),
(7,'Game Of Thrones Winter Is Coming','game-of-thrones-winter-is-coming','A free-to-play browser-based RTS based on the George R.R. Martin novels and popular HBO series.','Game of Thrones Winter is Coming is a free-to-play browser-based RTS based on the George R.R. Martin novels and popular HBO series. In the game developed by YOOZOOGames, player take on the role of a Westeros lord set on putting a stop to the wars between the Seven Kingdoms.\r\n\r\nThe game is built in Unity and offers players a balanced mix of strategy and RP. Players build bases, grow their kingdom, train armies, and recruit characters from the show, all while living within the story set forth in the TV series.','assets/images/import/game-of-thrones-winter-is-coming-logo-b09e2a.jpg','assets/images/import/game-of-thrones-winter-is-coming-banner-93a1bc.jpg',NULL,'YOOZOO Games ','GTArcade','2019-11-14','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Game Of Thrones Winter Is Coming Free Download | GameZone','A free-to-play browser-based RTS based on the George R.R. Martin novels and popular HBO series. — download Game Of Thrones Winter Is Coming free from the official source.',NULL,'2026-12-12 14:03:41','2026-12-12 14:03:41'),
(8,'Elvenar','elvenar','A browser based city-building strategy MMO set in the fantasy world of Elvenar.','Elvenar is a free to play browser-based 2D Strategy MMO with traditional city building gameplay and RPG elements from InnoGames. This strategy game puts players in the realm of Elvenar in order to choose a civilization that they will then build into a thriving and mighty empire. Which civilization will you help raise to glory in Elvenar: the Humans or the Elves?\r\n\r\nElvenar features gameplay based on other traditional city building games, with focus honing in on adding buildings, exploring the in-game map, and tending to the needs of the population. Both the Humans and the Elves have their own unique city styles befitting their respective cultures.\r\n\r\nSpeaking of culture, Elvenar also boasts a Culture system that rewards players who take the time improve the happiness of the townspeople with innovative decorations around their city.\r\n\r\nBut there is more to Elvenar than simple city building and culture: combat is an integral part of the game as well. Players must raise an army to protect their fledgling town from attacks, and the turn-based combat system puts players in direct control of their forces instead of letting them auto-battle. You will decide whether or not your civilization succeeds or fails.\r\n\r\nInnoGames offers constant updates and new content for Elvenar, meaning that the gameplay and aesthetics are always changing. The crisp artsyle also ensures that the game can be successfully run on almost any computer system.\r\n\r\nWhich side you choose in Elvenar will decide how your growing city will look and how it develops, so choose wisely.','assets/images/import/elvenar-logo-fddff2.jpg','assets/images/import/elvenar-banner-2ce9ee.jpg',NULL,'InnoGames','InnoGames','2015-04-08','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Elvenar Free Download | GameZone','A browser based city-building strategy MMO set in the fantasy world of Elvenar. — download Elvenar free from the official source.',NULL,'2026-12-12 14:03:41','2026-12-12 14:03:41'),
(9,'Neverwinter','neverwinter','A free-to-play 3D action MMORPG based on the acclaimed Dungeons & Dragons fantasy roleplaying game.','If you’re a fan of Dungeons and Dragons, have I got a game for you! Neverwinter, developed by Cryptic Studios and published by Perfect World Entertainment, is based on the critically acclaimed fantasy role playing game and the best part is ­ it’s free to play. In the world of Neverwinter, you will explore and defend one of the most beloved cities from the Dungeons and Dragons Forgotten Realms Campaign Setting, as it rises from the ashes of total destruction. In this totally immersive MMORPG you will go from the besieged walls of the city, to the subterranean passageways and search for forgotten secrets and lost treasure along the way.\r\n\r\nNeverwinter is completely free to play, from the very first level, all the way up to the level cap, so anyone is able to experience the engaging action and combat it brings. You don’t have to worry about tab­targeting or auto­attacking to defeat your enemies, Neverwinter provides an amazing combat experience where every action will require planning and feel visceral and look spectacular.\r\n\r\nNeverwinter also comes with Foundry, which is a dynamic tool set that will provide you with the game assets and a sandbox environment that will allow you to create your own adventures ­ and when you are ready to unveil your creation to the world ­ you are able to hook it up directly to the existing work so everyone else in the community can experience it as well!\r\n\r\nWhether you are familiar with Dungeons and Dragons from the tabletop game or from the novels, Neverwinter has recreated many of the iconic classes, locations and encounters that you will know and love! You might choose to go on an adventure as a mighty Guardian Fighter, choose to deceive foes as a Trickster Rogue, or follow the righteous path as a Devoted Cleric, but whatever journey you decide to take in Neverwinter you will face Kobolds, Beholders, Mimics and many other creatures from the Dungeons and Dragons universe, and you will surely feel right at home!','assets/images/import/neverwinter-logo-bcf7fe.jpg','assets/images/import/neverwinter-banner-404dff.jpg',NULL,'Cryptic Studios','Perfect World Entertainment','2013-12-06','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Neverwinter Free Download | GameZone','A free-to-play 3D action MMORPG based on the acclaimed Dungeons & Dragons fantasy roleplaying game. — download Neverwinter free from the official source.',NULL,'2026-12-12 14:03:42','2026-12-12 14:03:42'),
(10,'Lost Ark','lost-ark','Smilegate’s free-to-play multiplayer ARPG is a massive adventure filled with lands waiting to be explored, people waiting to be met, and an ancient evil waiting to be destroyed.','Smilegate’s free-to-play multiplayer ARPG is a massive adventure filled with lands waiting to be explored, people waiting to be met, and an ancient evil waiting to be destroyed. In Lost Ark, players enter the world of Arkesia and embark on a journey across several lands in a quest to locate the Ark of Legends. Stop the demon Kazeros and his army before they seize control. And hurry, the demons are searching for the Ark too.\r\n\r\nChoose to play as one of several classes ranging from the sword-wielding warrior to a mage or even the gunner – each with several advanced class options. Play alone or with friends (or acquaintances) to explore seven vast continents filled with strange cultures and creatures. Fight in PvP, explore dungeons, and work together in raids. Decide what you like to do best and go for it – but don’t forget to save the world.\r\n\r\nLost Ark offers an easy-to-learn system with plenty of room to customize. Use the game’s ‘Tripod’ system to unlock up to three tiers of customization for each ability and create the combat style that works best for you.\r\n\r\nAs for other features, Lost Ark offers crafting, guilds, and other systems players expect from online games. Whatever you want to do, it’s up to you.','assets/images/import/lost-ark-logo-936f52.jpg','assets/images/import/lost-ark-banner-2fcf25.jpg',NULL,'Smilegate RPG','Amazon Games','2022-02-11','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Lost Ark Free Download | GameZone','Smilegate’s free-to-play multiplayer ARPG is a massive adventure filled with lands waiting to be explored, people waiting to be met, and an ancient evil waiting to be destroyed. — download Lost Ark free from the official source.',NULL,'2026-12-12 14:03:42','2026-12-12 14:03:42'),
(11,'Genshin Impact','genshin-impact','If you’ve been looking for a game to scratch that open-world action RPG itch, one with perhaps a bit of Asian flair, then you’re going to want to check out miHoYo’s Genshin Impact.','If you’ve been looking for a game to scratch that open-world ARPG itch, one with perhaps a bit of Asian flair, then you’re going to want to check out miHoYo’s Genshin Impact. The developer, known previously for Honkai Impact 3rd, take players to the world of Teyvat, a vast open-world designed for extended exploration. Players not only explore dungeons, but climb mountains, trees, and buildings to discover all kinds of secrets. \r\n\r\nOf course, the main character doesn’t travel alone. Instead, players build a four-player group out of over 20 characters that can be swapped out to create the best group for any particular mission. The characters, each with different skills filling out the classic RPG types as well as distinct elemental focuses, can be obtained via gameplay or the game’s gacha mechanics – as is gear. Both characters and gear are upgraded in the game via the in depth crafting system.\r\n\r\nIn addition, the game offers players an adventurer system that provides them with even more to do, be it daily quests, small favors for the locals, or big continent-traveling quests. The adventurer system also rewards players for their activities with a wide variety of items.\r\n\r\nGenshin Impact is available to players on PC, PlayStation 4, and mobile devices. It also features a multiplayer mode allowing up to four players to play together and cross-play across all four platforms, however, PlayStation 4 does not allow for cross-progression.','assets/images/import/genshin-impact-logo-ddfe81.jpg','assets/images/import/genshin-impact-banner-33bb74.jpg',NULL,'miHoYo','miHoYo','2020-09-28','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Genshin Impact Free Download | GameZone','If you’ve been looking for a game to scratch that open-world action RPG itch, one with perhaps a bit of Asian flair, then you’re going to want to check out miHoYo’s Genshin Impact. — download Genshin Impact free from the official source.',NULL,'2026-12-12 14:03:42','2026-12-12 14:03:42'),
(12,'Hero Wars: Dominion Era','hero-wars-dominion-era','A free-to-play fantasy MMORPG where players assemble teams of heroes to battle against powerful enemies.','Hero Wars: Dominion Era is a free-to-play 2d fantasy MMORPG set in the world of Dominion, where players assemble teams of heroes to battle against powerful enemies. The game combines tactical team-building with RPG progression, allowing players to collect heroes, upgrade their abilities, and develop unique battle strategies.\n\nGameplay revolves around forming and managing squads of heroes, each with distinct skills and roles. As players advance, they can recruit new characters, unlock pets that provide combat support, and summon Titans to fight alongside their guilds in large-scale events.\n\nHero Wars features a mix of PvE and PvP content, including campaign missions, Guild Wars, and the Arena, where players compete against others to test their team compositions.\n\nThe game is available on both web and mobile platforms. With regular events, character updates, and community-driven challenges, Hero Wars offers a long-term progression system for players who enjoy team-based strategy.','assets/images/import/hero-wars-dominion-era-logo-a9dcd6.jpg','assets/images/import/hero-wars-dominion-era-banner-eda8e6.jpg',NULL,'Nexters','Nexters','2016-10-01','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Hero Wars: Dominion Era Free Download | GameZone','A free-to-play fantasy MMORPG where players assemble teams of heroes to battle against powerful enemies. — download Hero Wars: Dominion Era free from the official source.',NULL,'2026-12-12 14:03:44','2026-12-12 14:03:44'),
(13,'World of Warships','world-of-warships','A 3D free to play naval action-themed MMO from the creators of World of Tanks!','World of Warships is a 3D free to play naval action-themed MMO (massively multiplayer online) from the creators of World of Tanks and World of Warplanes. The high seas cry out as the mightiest warships in history are brought back for a final round of all-out battle to the death in Wargaming’s free-to-play World of Warships! Take command of the world’s most famous classes of battleships, aircraft carriers, cruisers, and destroyers across dozens of detailed maps in pitched MMO battles against players the world over.\r\n\r\nWorld of Warships offers an unmatched experience in MMO combat. Hear the roar of the guns as the mighty Yamato catches sight of her prey. Guide your air squadrons in for precision torpedo and dive-bomb attacks from the deck of the carrier USS Independence. Get in up close & personal with your foes in a swift tin can destroyer and devastate them with a lethal broadside of explosive torpedoes. The battle is all around you so stay alert!\r\n\r\nAs you participate in battles, you can upgrade the ships in your fleet with more powerful armaments to give your enemies an even greater surprise. Your victory is dependent upon your ability to upgrade your vessel and prepare your crew to meet the enemy. The best captains ride the ocean waves atop their armored steeds. All others are sent to the bottom of the abyss.\r\n\r\nBut World of Warships isn’t limited to team matches. Wargaming hosts tons of special events that create a unique challenge for players where the rewards could mean better upgrades to your fleet.\r\n\r\nJoin the navy of World of Warships and see the world of heart racing, fast thinking MMO combat like you’ve never seen it before!','assets/images/import/world-of-warships-logo-205114.jpg','assets/images/import/world-of-warships-banner-06e211.jpg',NULL,'Wargaming','Wargaming','2015-07-02','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'World of Warships Free Download | GameZone','A 3D free to play naval action-themed MMO from the creators of World of Tanks! — download World of Warships free from the official source.',NULL,'2026-12-12 14:03:44','2026-12-12 14:03:44'),
(14,'World of Tanks','world-of-tanks','If you like blowing up tanks, with a quick and intense game style you will love this game!','World of Tanks is a popular free to play multiplayer role playing team-based shooter game developed by Wargaming.net. World of Tanks is based around the middle of the 20th century, and features huge epic battles with various different game modes such as Standard, Assault, Encounter Battles, and an added bonus of 15 tanks vs 15 enemy tanks gameplay.\r\n\r\nThe game starts off with quite easy gameplay but eventuates into a more difficult game as you progress, and because a typical game only takes between 5-10 minutes the game can get quite intense as well. Unlike other games in World of Tanks you cannot respawn; so when your tank gets destroyed you tank gets destroy and you have to start a new game before you can play again. You can still watch the battlefield from a spectator but who wants to be a spectator when you can join in with action with a simple click of a button?\r\n\r\nA different aspect of World of Tanks is that you wait in a queue called a “lobby” and then are launched into a random map, with random enemy players. In World of Tanks depending on your gaming style you start off with a fast lightly armored tank, a middle of the range type of tank, or a slower, more heavily armored tank. The tanks are based on real authentic tanks that were in World War 2. There are approximately 150 tanks from 3 different countries, these being Germany, Russia, and the United States of America.\r\n\r\nThe tank you choose can be customized by performing various different upgrades, which you can acquire through winning experience and credits you gain by winning battles against other enemy tanks. There are 10 different tiers, with tier 1 being a very weak tank going all the way up to tier 10 tanks which are the most powerful. Just like your tanks in the game your crew has a set of skills which progresses as you move through the different tiers in the game.\r\n\r\nYou can own multiple tanks but can only pilot 1 tank in any one game. Depending on what nation you choose will determine what research tree you will advance through to unlock new, more powerful tanks, weapons, and crew members to help your battles against the other enemy tanks. Since World of Tanks initial release there have been numerous updates to improve the difficulty, the visual aspects, new fresh maps, and new tanks and allow more exciting clan features of the game. If you like blowing up tanks, with a quick and intense game style you will simply love this game!','assets/images/import/world-of-tanks-logo-d32085.jpg','assets/images/import/world-of-tanks-banner-a1d678.jpg',NULL,'Wargaming','Wargaming','2011-04-12','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'World of Tanks Free Download | GameZone','If you like blowing up tanks, with a quick and intense game style you will love this game! — download World of Tanks free from the official source.',NULL,'2026-12-12 14:03:45','2026-12-12 14:03:45'),
(15,'Crystal Saga Nova','crystal-saga-nova','A free-to-play fantasy MMORPG playable on browsers.','Crystal Saga Nova is a free-to-play browser-based MMORPG from R2Games. Featuring five playable classes, a guild system, PvP, system and more, the game offers players plenty to do. Explore the world, complete quests, level and train pets, and engage in PvP.\r\n\r\nPlay as one of five classes: Priest, Ranger, Rogue, Mage, and Knight, with plenty of options to make your character stronger over time. Aside from standard leveling and gear, the pets and mounts provide buffs. Pets can even aid in combat. Crystal Saga Nova also includes wings that look cool while offering players additional stats. Pets, mounts, and wings are all upgradable, offering even higher stats.\r\n\r\nIn addition to questing and leveling characters, the game offers players plenty of things to do, including dungeons, boss battles, and PvP. Players can earn XP via guild quests and even AFK grinding as well.','assets/images/import/crystal-saga-nova-logo-a2eedc.jpg','assets/images/import/crystal-saga-nova-banner-88549b.jpg',NULL,'F5 Game Company','R2Games','2026-05-26','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Crystal Saga Nova Free Download | GameZone','A free-to-play fantasy MMORPG playable on browsers. — download Crystal Saga Nova free from the official source.',NULL,'2026-12-12 14:03:45','2026-12-12 14:03:45'),
(16,'Diablo Immortal','diablo-immortal','Built for mobile and also released on PC, Diablo Immortal fills in the gaps between Diablo II and III in an MMOARPG environment.','The demon fighting doesn’t have to stop when you walk away from the computer thanks to Blizzard Entertainment’s Diablo Immortal. Built for mobile and also released on PC, the game fills in the gaps between Diablo II and III in an MMOARPG environment.\r\n\r\nDiablo Immortal picks up following the presumed death of the Archangel Tyrael, during which time mankind must deal with the fallout. One of the many problems are the fragments of the shattered Worldstone spread across the land, waiting for Diablo’s underlings to collect them in an attempt to bring about his return.\r\n\r\nPlayers can choose from one of six classes in Diablo Immortal. These are the classic Barbarian, the Crusader, the Demon Hunter, the Monk, the Necromancer, and the Wizard. All six classes features their own unique skills and abilities.\r\n\r\nThe game also introduces six new bosses, ranging from The Skeleton King to the Glacial Colossus. Each offers players a unique challenge, and all are found in places filled with danger. So, players will want to be well prepared before taking them on.','assets/images/import/diablo-immortal-logo-5880f1.jpg','assets/images/import/diablo-immortal-banner-1a7c2e.jpg',NULL,'Blizzard Entertainment','Blizzard Entertainment','2022-06-02','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Diablo Immortal Free Download | GameZone','Built for mobile and also released on PC, Diablo Immortal fills in the gaps between Diablo II and III in an MMOARPG environment. — download Diablo Immortal free from the official source.',NULL,'2026-12-12 14:03:45','2026-12-12 14:03:45'),
(17,'Phantasy Star Online 2 New Genesis','phantasy-star-online-2-new-genesis','The legacy of Phantasy Star Online 2 continues a thousand years later!','The legacy of Phantasy Star Online 2 continues a thousand years later, as the next generation of ARKS operatives join forces with a race known as the Meteorn on the planet Halpha to defend against a new threat, The Dolls. Phantasy Star Online 2: New Genesis is an open world online RPG featuring a day-night cycles, weather effects, and a revamped battle system. It also introduces ways to travel no in the previous game, including gliding. All of this is built on a new graphics engine. \r\n\r\nDespite its differences from PSO2, the games are still connected, with players being able to move back and forth via the client. Players of the original can even bring characters already created in the original game, as well as certain items into New Genesis. For those who played the original game, New Genesis will be familiar in a lot of ways. The games have similar interfaces, quest types and other features. They both also share the same class types, and as with the original game, players will use Mags in combat. \r\n\r\nPlayers just entering the Phantasy Star Online 2 universe through New Genesis will also be able to take advantage of its relationship with the original game. The games share the same client and players can move between them and even collect gear from the original game to use in NGS.','assets/images/import/phantasy-star-online-2-new-genesis-logo-39a2f7.jpg','assets/images/import/phantasy-star-online-2-new-genesis-banner-b3057e.jpg',NULL,'Sega','Sega','2021-06-09','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Phantasy Star Online 2 New Genesis Free Download | GameZone','The legacy of Phantasy Star Online 2 continues a thousand years later! — download Phantasy Star Online 2 New Genesis free from the official source.',NULL,'2026-12-12 14:03:46','2026-12-12 14:03:46'),
(18,'War Thunder','war-thunder','A MMO shooter that puts you in command of hundreds of the finest combat vehicles of World War II.','War Thunder is a massively multiplayer shooter that puts you in command of hundreds of the finest combat vehicles of World War II. You’ll pilot warplanes in exciting PvP dogfights and rumble across the battlefield in tanks, battling against foes on across several vintage maps, featuring diverse terrain and offering several strategic options. There are many different ways to play War Thunder, ranging from quick arcade mode-style combat to competitive, realistic battles.\r\n\r\nThe vehicles in War Thunder represent WWII-era tanks and planes from several different nations, including the United States, Great Britain, Germany, Japan, and the USSR. Battles earn you currency you can use to upgrade your vehicles with better engines, weaponry, and other modifications, and you’ll also earn experience that you can use to unlock more vehicles and increase your crew’s performance. Planes include quick and agile fighters, giant flying fortresses, and precision bombers, while tanks run the gamut from light to heavy to self-propelled artillery. Each has its own strengths and weaknesses and learning how to properly use your vehicles is the key to victory.\r\n\r\nThe most common game modes are PvP battles that revolve around a series of control points or that task players with destroying enemy vehicles, whether AI-controlled or belonging to other players. Each player brings a squad of up to five vehicles and, when your current vehicle is destroyed, you’ll choose another one to ride back into combat. You can also adjust battle realism, opting for simpler controls with target reticles and other helpful guides, or complete realism, with very few artificial elements in the way of aid. In addition to PvP battles, there are also PvE campaigns and missions you can take on alone or with other players. No matter how you play War Thunder, the action will be easy to find and the battles will have you on the edge of your seat!','assets/images/import/war-thunder-logo-d8275f.jpg','assets/images/import/war-thunder-banner-d46f7c.jpg',NULL,'Gaijin Entertainment','Gaijin Entertainment','2013-08-15','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'War Thunder Free Download | GameZone','A MMO shooter that puts you in command of hundreds of the finest combat vehicles of World War II. — download War Thunder free from the official source.',NULL,'2026-12-12 14:03:46','2026-12-12 14:03:46'),
(19,'Aion 2','aion-2','The sequel to NC\'s original Aion featuring vertical exploration and combat.','NC’s Aion 2 is set 200 years after the events of the original Aion and expands on the lore of the original game with a world that’s 36 times larger and built around vertical travel, allowing players to explore and fight in air, on the land, and in the sea.\r\n\r\nAion 2 features an extensive character customization system, allowing players to create something unique and expands on that with cosmetics, a mount/pet system, and class options. The game boasts a large quantity of PvE content, such as large-scale raids, solo challenges, group content, and more. It also offers faction-based PvP.','assets/images/import/aion-2-logo-6a048d.jpg','assets/images/import/aion-2-banner-61c7d0.jpg',NULL,'NC','NC','2026-10-05','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Aion 2 Free Download | GameZone','The sequel to NC\'s original Aion featuring vertical exploration and combat. — download Aion 2 free from the official source.',NULL,'2026-12-12 14:03:46','2026-12-12 14:03:46'),
(20,'Battlefield REDSEC','battlefield-redsec','A free-to-play battle royale game built with Battlefield DNA.','Battlefield REDSEC is an independent, free-to-play battle royale mode for Battlefield 6. The game offers a new spin on the battle royale genre using Battlefield’s Dna, offering a massive and fast-paced experience featuring squad play. Players compete in teams with those that survive making their way into the knockout-style elimination mode, Gauntlet.\r\n\r\nBattle takes place in Fort Lyndon, a blacksite set in Southern California. The military facility is set up between beaches and a residential community, offering players a variety of terrain to compete on. The terrain is destructible, allowing players to open pathways when needed or destroy enemy cover. When in the Gauntlet, players will race to complete missions as well as eliminate their foes. In addition, REDSEC offers players access to a sandbox area where they can build their own maps for free.','assets/images/import/battlefield-redsec-logo-0194ce.jpg','assets/images/import/battlefield-redsec-banner-f59e83.jpg',NULL,'Battlefield Studios','Electronic Arts','2025-10-28','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Battlefield REDSEC Free Download | GameZone','A free-to-play battle royale game built with Battlefield DNA. — download Battlefield REDSEC free from the official source.',NULL,'2026-12-12 14:03:47','2026-12-12 14:03:47'),
(21,'Marvel Rivals','marvel-rivals','A free-to-play superhero team shooter from NetEase.','Play as your favorite Marvel characters in NetEase Games’ superhero team shooter Marvel Rivals. \r\n\r\nChoose from an impressive roster of superheroes and villains to build the ultimate team and engage in 6v6 battles. Each hero offers unique abilities that can be combined with others on the team. These combinations, known as “Team-Up Skills” can be used to create new tactics that may make the difference in a match.\r\n\r\nMarvel Rivals features destructible environments, including places like Asgard and Tokyo circa 2099. Strategic players can take advantage of this, changing paths, creating cover, or even cornering the enemy. More features are added as time goes on, as is the ever-growing roster of playable characters.','assets/images/import/marvel-rivals-logo-7a3d4e.jpg','assets/images/import/marvel-rivals-banner-265fc0.jpg',NULL,'NetEase','NetEase','2024-12-06','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Marvel Rivals Free Download | GameZone','A free-to-play superhero team shooter from NetEase. — download Marvel Rivals free from the official source.',NULL,'2026-12-12 14:03:47','2026-12-12 14:03:47'),
(22,'Forge of Empires','forge-of-empires','A free to play 2D browser-based online strategy game, become the leader and raise your city.','Forge of Empires is a free to play 2D browser-based online strategy game that gives players the chance to make their unique city-state into an imperial powerhouse. Everyone has dreamt of building their own empire at some point or another, and Forge of Empires can bring that dream to life.\r\n\r\nPlayers will watch as their civilizations in Forge of Empires begin in the Stone Age and advance all the way into the Industrial Age. The campaign mode is single player and brings players a unique in-depth experience that allows them to use military action, skilled diplomacy, and cunning strategy to achieve their goals.\r\n\r\nMoreover, players in Forge of Empires choose where everything goes, setting up their civilization according to their whims and desires. Any buildings they want and where they want them are ultimately up to them.\r\n\r\nThe greatest feature of Forge of Empires is its wide availability. Players can access Forge of Empires from their Browsers, Apple iOS, Android App, and even on Facebook. It’s only fitting that a game that can create an empire reaches across a multitude of platforms.','assets/images/import/forge-of-empires-logo-2e3c4e.jpg','assets/images/import/forge-of-empires-banner-c781ce.jpg',NULL,'InnoGames','InnoGames','2012-04-17','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Forge of Empires Free Download | GameZone','A free to play 2D browser-based online strategy game, become the leader and raise your city. — download Forge of Empires free from the official source.',NULL,'2026-12-12 14:03:48','2026-12-12 14:03:48'),
(23,'Star Trek Online','star-trek-online','A free-to-play, 3D, Sci-Fi MMORPG based on the popular Star Trek series.','Star Trek Online (STO) is a free-to-play, 3D, Sci-Fi MMORPG based on the popular Star Trek series. In this massively multiplayer online game brought to you by Cryptic Studios, players have many options to create their own destiny.\r\n\r\nDuring character creation players are afforded the ability to choose between three canonical races: Federation, Klingon and Romulan. Each of these races comes with their own inherent blend of racial traits and players have the opportunity to customize their own unique species.\r\n\r\nEnjoy a vast array of gameplay options as you explore iconic locations from the Star Trek series including Starfleet Academy, Deep Space Nine, The First City of Qo’nos, and many more.  Participate in many different mission types to advance your character such as Star Fleet missions (raids), Genesis System missions (exploration), and The Foundry, where you can create your own playable mission to share with your friends and the whole Star Trek Online Universe as well as participate in other user generated missions. With the Duty Officer System, there is opportunity for offline progression as well, though this is optional.\r\n\r\nStar Trek Online also has a skill-based crafting system which involves collecting various particles or data samples throughout the universe. With these particles and data samples, players are then able to craft items to assist them with their missions. As crafting skill increases, players are able to access a wider variety of more powerful items. Most items in the game can be upgraded for level and rarity and there is the opportunity to create Epic level items as well.\r\n\r\nThe MMORPG game can be downloaded for Windows from the Perfect World Entertainment platform, Arc Games, or from Steam. Perfect World Entertainment also offers a standalone Mac client download option.','assets/images/import/star-trek-online-logo-d091f4.jpg','assets/images/import/star-trek-online-banner-f6962a.jpg',NULL,' Cryptic Studios','Perfect World Entertainment','2010-02-02','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Star Trek Online Free Download | GameZone','A free-to-play, 3D, Sci-Fi MMORPG based on the popular Star Trek series. — download Star Trek Online free from the official source.',NULL,'2026-12-12 14:03:49','2026-12-12 14:03:49'),
(24,'Where Winds Meet','where-winds-meet','A free-to-play open-world ARPG set in tenth-century China.','Explore tenth-century China in Everstone Studio and NetEase Games’ open-world ARPG, Where Winds Meet. Featuring MMO elements, the game allows players to design their own character and take up the role of a young sword master (or mistress), exploring the nation following a personal disaster. Travel through the wilderness, villages, and cities. Meet a wide cast of characters. Uncover long-hidden secrets.\r\n\r\nThe game features Wuxia-style combat, allowing players to combine melee, ranged, and stealth depending on the weapons they are using. Those weapons include swords, spears, rope darts, fans, umbrellas, and more. Players can also join different in-game factions to learn even more skills during their travels.\r\n\r\nPlayers can choose their difficulty, playstyle, and whether or not to go solo or team up with friends. There are hours of content before the player even leaves the first zone. In addition to combat, players can explore, solve puzzles, take part in leisurely activities, and more.</p>\r\n<p>On the monetization front, Everstone went with a large collection of cosmetics – clothes, accessories, and other items that players can obtain through the shop or other means. Some of these items are available through gameplay.','assets/images/import/where-winds-meet-logo-f79206.jpg','assets/images/import/where-winds-meet-banner-2dcec0.jpg',NULL,'NetEase Games','Everstone Studio','2025-11-14','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Where Winds Meet Free Download | GameZone','A free-to-play open-world ARPG set in tenth-century China. — download Where Winds Meet free from the official source.',NULL,'2026-12-12 14:03:49','2026-12-12 14:03:49'),
(25,'Brighter Shores','brighter-shores','A point-and-click MMORPG from RuneScape\'s creator, Andrew Gower.','A point-and-click style MMORPG from Andrew Gower, the creator of RuneScape. Brighter Shores offers players hundreds of hours of gameplay in a fantasy universe. \r\n\r\nPlayers begin their story as a new recruits in the Hopeport town guard where they find themselves forced to deal with problems caused by a harbor storm and local goblins. Discovering magic sources, players will become one of three classes: Cryoknight, Guardian, or Hammermage. They’ll need these powers to stop the corrupting forces in the Hopeforest.\r\n\r\nIn addition to the three classes, Brighter Shores has a long list of professions players can take on. These include fisher, chef, miner, merchant, blacksmith, and more. The game features plenty of story content and places to explore. That said, only Hopeport and Hopeforest are available for free. Players will need to purchase the Premium pass to access additional places. The pass also offers players a unique character name, exclusive offer dyes, and player-to-player trading.','assets/images/import/brighter-shores-logo-88c1d8.jpg','assets/images/import/brighter-shores-banner-1f67d0.jpg',NULL,'Fen Research LTD','Fen Research LTD','2024-11-06','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Brighter Shores Free Download | GameZone','A point-and-click MMORPG from RuneScape\'s creator, Andrew Gower. — download Brighter Shores free from the official source.',NULL,'2026-12-12 14:03:49','2026-12-12 14:03:49'),
(26,'Halo Infinite','halo-infinite','For the first time ever, a free-to-play Halo experience is available in the form of Halo Infinite’s multiplayer.','For the first time ever, a free-to-play Halo experience is available in the form of Halo Infinite’s multiplayer. 343 Industries and Xbox Game Studios made the multiplayer version of the game available separately from the full story campaign, which is available to purchase for $60 to allow everyone to get in on the action. With the multiplayer, players can take part in two different modes: Arena and Big Team Battle. The first returns to Halo’s multiplayer roots with on-map equipment and 4-player squads. Big Team Battle allows players to mix and match weapons, vehicles and equipment to create a unique combat experience.\r\n\r\nThe game also offers players the ability to customize their Spartan with cosmetic items. Of course, those with the campaign will have access to extra options. Even more can be found in the game’s battle pass which also introduces new modes and maps, as well as community-focused content.','assets/images/import/halo-infinite-logo-b1dbe2.jpg','assets/images/import/halo-infinite-banner-4aad20.jpg',NULL,'343 Industries','Xbox Game Studios','2021-11-15','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Halo Infinite Free Download | GameZone','For the first time ever, a free-to-play Halo experience is available in the form of Halo Infinite’s multiplayer. — download Halo Infinite free from the official source.',NULL,'2026-12-12 14:03:49','2026-12-12 14:03:49'),
(27,'Valorant','valorant','Test your mettle in Riot Games’ character-based FPS shooter Valorant.','Test your mettle in Riot Games’ character-based FPS shooter Valorant. Boasting over 10 Agents (the game’s characters) and several map options, Valorant pits players against each other in 5v5 matchups. Players won’t just use guns but also special, sometimes paranormal, abilities. Agents come from all around t he world, each bringing something unique to one of the four classes. Each has four abilities – some gun-oriented, and others tied to their unique skills.\r\n\r\nThe game’s maps range from the desert-like split map, to a monastery, to a city, and finally an old European town. Some of the maps are focused on destruction, while others feature verticality or are dedicated to gameplay like site control.\r\n\r\nPlayers also have a rather large arsenal of weapons to work with ranging from a knife to pistols, shotguns, automatic weapons, and the like.','assets/images/import/valorant-logo-39dac9.jpg','assets/images/import/valorant-banner-22fdda.jpg',NULL,'Riot Games','Riot Games','2020-06-02','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Valorant Free Download | GameZone','Test your mettle in Riot Games’ character-based FPS shooter Valorant. — download Valorant free from the official source.',NULL,'2026-12-12 14:03:50','2026-12-12 14:03:50'),
(28,'Phantasy Star Online 2','phantasy-star-online-2','Welcome to ARKS, and elite task force searching dangerous planets for the corrupted Falspawn in Phantasy Star 2 Online, Sega’s popular, free-to-play sci-fi MMORPG.','Welcome to ARKS, and elite task force searching dangerous planets for the corrupted Falspawn in Phantasy Star 2 Online, Sega’s popular, free-to-play sci-fi MMORPG available on PC (and Xbox One). Featuring four races with different characteristics and status as well as nine classes, PSO2 offers players a great deal of character customization – particularly with the addition of eighteen different weapons that can be enhanced using cosmic energy known as Photons. \r\n\r\nThe game offers players a wide variety of settings ranging from the ARKS ship to different planets filled with different forms of life. The ARKS ship is home to the ARKS, and the place to go to not only get gear and pick up missions, but also simply hang out. Players can even take advantage of personal quarters, a cafe, and a casino. There’s even a bit of nightlife with things like concerts from characters from other Ips. Each of the planets boast their own region types and unique flora and fauna. Explore  ruins, underground tunnels, forests, and more. And uncover all kinds of mysteries.','assets/images/import/phantasy-star-online-2-logo-2ac4a3.jpg','assets/images/import/phantasy-star-online-2-banner-884ae6.jpg',NULL,'SEGA','SEGA','2020-05-27','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Phantasy Star Online 2 Free Download | GameZone','Welcome to ARKS, and elite task force searching dangerous planets for the corrupted Falspawn in Phantasy Star 2 Online, Sega’s popular, free-to-play sci-fi MMORPG. — download Phantasy Star Online 2 free from the official source.',NULL,'2026-12-12 14:03:50','2026-12-12 14:03:50'),
(29,'Call of Duty: Warzone','call-of-duty-warzone','A standalone free-to-play battle royale and modes accessible via Call of Duty: Modern Warfare.','Call of Duty: Warzone is both a standalone free-to-play battle royale and modes accessible via Call of Duty: Modern Warfare. Warzone features two modes — the general 150-player battle royle, and “Plunder”. The latter mode is described as a “race to deposit the most Cash”. In both modes players can both earn and loot cash to be used when purchasing in-match equipment, field upgrades, and more. Both cash and XP are earned in a variety of ways, including completing contracts.\r\n\r\nAn interesting feature of the game is one that allows players who have been killed in a match to rejoin it by winning a 1v1 match against other felled players in the Gulag.\r\n\r\nOf course, being a battle royale, the game does offer a battle pass. The pass offers players new weapons, playable characters, Call of Duty points, blueprints, and more. Players can also earn plenty of new items by completing objectives offered with the pass.','assets/images/import/call-of-duty-warzone-logo-e7d0ab.jpg','assets/images/import/call-of-duty-warzone-banner-062d03.jpg',NULL,'Infinity Ward','Activision','2020-03-10','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Call of Duty: Warzone Free Download | GameZone','A standalone free-to-play battle royale and modes accessible via Call of Duty: Modern Warfare. — download Call of Duty: Warzone free from the official source.',NULL,'2026-12-12 14:03:51','2026-12-12 14:03:51'),
(30,'Destiny 2','destiny-2','A free-to-play multiplayer Sci-Fi MMOFPS from Bungie.','Get ready to explore the solar system in Bungie’s Destiny 2. The game, available on PS4 and PC, has made the leap to free-to-play — and Steam.\r\n\r\nThis new free version is what player have come to expect from the buy-to-play game, including all of the game’s story, access to all the guardian classes, a selection of multiplayer activities and plenty of new gear.\r\n\r\nDestiny 2 is set in a sci-fi universe where players must take up the roles of Guardians and protect what’s left of Earth from alien attackers — specifically a race known as the Cabal. The story picks up following a successful attack by the Cabal, during which the Guardians have been stripped of their power and must find a way to regain it.\r\n\r\nTem up with friends,take on everything from basic story missions to 3-player strikes and 6-player raids. Enjoy in-game events and challenge other players in different PvP modes, including the traditional deathmatch.\r\n\r\nThe game does include a few purchase options — including the most current expansion and varying amounts of silver for purchasing in-game items.','assets/images/import/destiny-2-logo-4220b5.jpg','assets/images/import/destiny-2-banner-b93521.jpg',NULL,'Bungie','Bungie','2019-10-01','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Destiny 2 Free Download | GameZone','A free-to-play multiplayer Sci-Fi MMOFPS from Bungie. — download Destiny 2 free from the official source.',NULL,'2026-12-12 14:03:51','2026-12-12 14:03:51'),
(31,'Apex Legends','apex-legends','A free-to-play strategic battle royale game featuring 60-player matches and team-based play.','Apex Legends is a free-to-play strategic battle royale featuring 60-player matches and team-based play. Not only do players work together to survive and defeat the other teams, but teammates can also resurrect their fallen comrades provided they use Respawn Beacons.\r\n\r\nThe game makes other changes to the battle royale genre as well, such as the Intelligent Inventory that offers players a way to find exactly what they need, and a new deployment method.\r\n\r\nPlayers can choose between eight different “Legends”, this game’s version of heroes or champions. These range from a professional soldier to a holographic trickster. Of course, the requisite meat shield and medic are present in the lineup.\r\n\r\nPlayers unlock characters by collecting Legend Tokens. Twelve-thousand tokens are required to unlock one character. Since tokens are earned by playing matches, those who spend the most time in the game will unlock all the characters faster than those who spend less.\r\n\r\nAs with other battle royales, players can purchase packs filled with cosmetics and crafting materials. And, yes, there is a battle pass filled with seasonal cosmetics.','assets/images/import/apex-legends-logo-e0f512.jpg','assets/images/import/apex-legends-banner-e8be8d.jpg',NULL,'Electronic Arts','Electronic Arts','2019-02-04','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Apex Legends Free Download | GameZone','A free-to-play strategic battle royale game featuring 60-player matches and team-based play. — download Apex Legends free from the official source.',NULL,'2026-12-12 14:03:52','2026-12-12 14:03:52'),
(32,'Fortnite','fortnite','A free-to-play, standalone mode of Epic Game\'s Fortnite.','Fortnite Battle Royale is a free-to-play, standalone mode of Epic Game’s Fortnite. The game offers players one giant map that will accommodate 100-player is an all-out PvP battle. Like the game it is spun off from, it also features the ability to build structures and a destructable environment. There’s also a battle bus.\r\n\r\nAlso like the main Fortnite game, Battle Royale is available on several platforms, including PC, PlayStation 4 and Xbox One.\r\n\r\nPlayers of other battle royale style games will be able to jump into Fortnite Battle Royale easily. Similar to other games, players are dropped onto an island where they’re tasked with gathering weapons and supplies while eliminating the competition. To make things a bit more difficult, the map size will shrink over time — thanks to a storm — pushing players closer to each other and eliminating their ability to hide. Last man standing wins the battle.','assets/images/import/fortnite-logo-9f82bd.jpg','assets/images/import/fortnite-banner-25ee4f.jpg',NULL,'Epic Games','Epic Games','2017-09-26','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Fortnite Free Download | GameZone','A free-to-play, standalone mode of Epic Game\'s Fortnite. — download Fortnite free from the official source.',NULL,'2026-12-12 14:03:53','2026-12-12 14:03:53'),
(33,'Blade and Soul','blade-and-soul','A free-to-play martial arts MMORPG that tasks players with learning combination attacks.','Blade & Soul is a free-to-play, action combat MMORPG from NCSoft that initially released in 2012 in Korea but finally saw a Western release in January 2016. Blade & Soul is a martial arts inspired MMORPG that tasks players with learning action combat based combination attacks for each class. Currently, there are 7 classes available in the game; Assassin, Blade Master, Destroyer, Force Master, Kung-Fu Master, Summoner, and Blade Dancer. New players will want to research the classes prior to starting a new character since classes fall under various race restrictions when choosing from one of the game’s four currently available races.\r\n\r\nBlade & Soul’s most notable feature is perhaps the game’s combat. Skills are learned as you level up and are displayed on hotbars in the traditional MMORPG style, but the actual implementation of those skills differs from most other games in the genre. While you will work with “rotations” in combat, it is perhaps better to think of these rotations in the form of “combinations” as each class will have a plethora of skills that can be combined in succession to perform very well animated combination attacks. These combinations may only be two or three buttons or they could be MUCH longer. Unlike other action combat MMOs though, Blade & Soul isn’t going to spoon feed you the combinations by hitting one key to trigger the next strike in the combination. Instead, Blade & Soul requires you to actually learn not only the combination itself, but each ability’s timing, and the required position to execute certain parts of the combination (Your hot bar actually can change based on position. i.e. being knocked down may give you access to abilities that cannot be used while standing). Learning these combination, aiming them appropriately, and reacting to incoming attacks are the key to the game’s fast paced and sometimes complex combat. If you liked TERA’s combat, you’ll probably enjoy Blade & Soul’s quite a bit.\r\n\r\nLeveling brings the usual grind of story, side, and repeatable quests but the game’s environments change so often and are very well rendered that you won’t get bored by the scenery for quite some time. Transportaion is handled with sprint, glide, and even water walking abilities to speed up any backtracking you may have do. Instant teleports are available by spending in-game currency. Leveling requires completion of quests and along the way players will gain gear that can be upgraded along with your character. Feed equipment that you don’t need to your sword, for example, and you get a sword that levels up as your character does. This primary upgrading mechanic applies to many different gear pieces and keeps players going after loot simply to “feed” their primary equipment.\r\n\r\nThe addition of a “Soul Shield” allows for extra stat customization provided you can find the pieces of the shield you desire. Skills can be further customized at about level 18 (it’s actually a story completion point that triggers this mechanic) by spending points in your martial tome to increase ability effectiveness.\r\n\r\nIf you enjoy dungeons, Blade & Soul has quite a few options for you. Each dungeon (be it a full instance or just a cave on the world map) has numerous difficulty levels and varying party size requirements. This keeps the loot fest rolling as certain dungeons will drop the items needed to “Breakthrough” on your weapon and gear upgrading. The game’s matchmaking system makes finding a party for these runs very easy.\r\n\r\nBlade & Soul’s PvP is based on two main categories; World PvP and Arena PvP. Arena PvP is a 1v1 or 3v3/6v6 (currently only in Korea) affair. Versus matches are simply queued for while World PvP is based on what your character is wearing. You read that right. World PvP is based on what you are wearing. It’s a creative way to “flag” for PvP. Simply donning the costume of one of the game’s 2 factions makes you able to be attacked by a member of the opposing faction out in the world. Other costumes could turn normally friendly NPCs into enemy NPCs that will attack you on sight.\r\n\r\nBlade & Soul’s cash shop varies by geographic location but for the most part contains the normal consumables, costumes, and cosmetics. However, some materials are also available in the shop. The multiple shops actually utilize multiple currency types and a currency exchange system is in place to provide free players with a means to acquire cash shop items. A subscription service is also available and provides additional perks to players that opt for the payment.','assets/images/import/blade-and-soul-logo-cfaae7.jpg','assets/images/import/blade-and-soul-banner-4ec8b6.jpg',NULL,'NCSoft','NCSoft','2016-01-19','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Blade and Soul Free Download | GameZone','A free-to-play martial arts MMORPG that tasks players with learning combination attacks. — download Blade and Soul free from the official source.',NULL,'2026-12-12 14:03:53','2026-12-12 14:03:53'),
(34,'Brawlhalla','brawlhalla','A free-to-play 2D platform fighter inspired by the Smash Bros.','An epic battle awaits you in Brawlhalla, a free-to-play 2D platform fighter from Blue Mammoth Games. Inspired by the Smash Bros. family of Nintendo games, Brawlhalla is a fast-and-furious smash-em-up featuring a bunch of colorful characters and enough tactical depth to satisfy even the most strategic of players. Play offline or online with up to seven other people, and brawl for bragging rights or for dominance in the ranked arena!\r\n\r\nThe warriors of Brawlhalla are a diverse lot. There are Vikings, pirates, cowboys, ninjas, and just about everything in between. All characters have the same basic moves, but weapon drops during matches can shake things up. Each fighter has two weapons he or she can pick up, each with distinctive attacks. Some warriors specialize in close-quarters combat, while others prefer to attack at range. Characters have both heavy and light attacks at their disposal, as well as plenty of aerial acrobatics they can perform. Matches end after a time limit, or when a sufficient number of kills have been reached.\r\n\r\nEach match in Brawlhalla can be fully customized for length, arena, and number of players. Play online with friends or with random opponents. You can compete in casual matches or take your skills to ranked 1v1 arenas by yourself or in 2v2 with a friend to climb up the ranking ladder. Matches can support up to eight players, in 4v4 team battles, or you can practice alone or against bots to master your moves.\r\n\r\nBrawlhalla is fully free-to-play, with no hidden costs or microtransactions apart from cosmetic changes. Blue Mammoth Games even gives players the option to refund their purchase, a limited number of times, if they’re unhappy with their selection. Whether you’re a hardcore ladder-climber or a button-mashing brawler, it all adds up to one of the most enjoyable games you’ll find online!','assets/images/import/brawlhalla-logo-ff653e.jpg','assets/images/import/brawlhalla-banner-6d3318.jpg',NULL,'Blue Mammoth Games','Blue Mammoth Games','2015-11-03','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Brawlhalla Free Download | GameZone','A free-to-play 2D platform fighter inspired by the Smash Bros. — download Brawlhalla free from the official source.',NULL,'2026-12-12 14:03:53','2026-12-12 14:03:53'),
(35,'Trove','trove','A free to play Sandbox massively multiplayer online role-playing game!','If you’re thirsting for danger and lusting for loot, then I have just the game for you! Grab your friends, hone your blades and set off for adventure in the free to play Sandbox MMORPG Trove. Developed and published by Trion Worlds, Trove is the story of The Sun Goddess, who has shattered the world into infinite realms. You’re job is to explore build and protect those realms, all in the name of fun!\r\n\r\nIn Trove, you will play as a Knight, Gunslinger, Ice Sage, Dracolyte, Pirate with a Parrot, or any (or all) of the other Classes available to you, while mastering your abilities: from deadly ninja technologies, to deliciously deadly ice cream crushes. You will be able to upgrade your gear to tackle epic challenges and strut your stuff with killer looks, as well! In Trove, you will experience an infinite about of fully destructible realms, on the backs of fire breathing dragons and purrrrrrfectly whiskered Meownts! You’ll jump into action tailored to any skill level as you conquer untamed wilds from the Treasure Isles to Candoria ­ home of the sweet toothed Candy Barbarians.\r\n\r\nTrove allows you to assemble groups of hardy cube kind and crawl your way through huge dungeons that are unique to each of the realms. You’ll brave deadly minions, bosses and traps in an attempt to liberate powerful armor and weapons, or dip into smaller lairs for single servings of danger which are perfect for solo fun! You’ll also rake in the loot with shimmering hoards of treasure and collectible items, from the deepest and darkest places in Trove. You’ll load up on special gear, costumes, decorations, recipes, crafting ingredients, flying carpets, sea­faring ships, dragons of mighty renown, and more!\r\n\r\nBuild yourself a home, or an entire world ­ cornerstones are personal homes that you are able to build block by block, but they’re also mobile bases. You are able to drop your Cornerstones at specially­ marked plots in any world you’re visiting and viola! Your hand­crafted home ­away­ from­ home will appear, and give you a place to kick back and relax (and craft to your heart’s content). When you build a world, you build an entire new Club World with friends. If you feel like making enormous geodesic domes in the desert, go for it! Magnificent castles in the sky? You can do that as well! The sky’s the limit in the world of Trove! How will you play? Get started for free, today','assets/images/import/trove-logo-172917.jpg','assets/images/import/trove-banner-ff39be.jpg',NULL,'Trion Worlds','Trion Worlds','2015-07-09','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Trove Free Download | GameZone','A free to play Sandbox massively multiplayer online role-playing game! — download Trove free from the official source.',NULL,'2026-12-12 14:03:54','2026-12-12 14:03:54'),
(36,'Guild Wars 2','guild-wars-2','A free-to-play MMORPG, the follow-up to ArenaNet\'s popular Guild Wars.','Guild Wars 2 is a free-to-play open-world MMORPG, the follow-up to ArenaNet’s popular Guild Wars. Building on that first game’s guiding principles, it offers a huge world to explore, populated with dynamic events that can start at any time and provide excellent variety in gameplay. It also features PvP, both open-world and instanced, dungeons, raiding, storytelling, and everything else you’d expect in a full-featured massively multiplayer online RPG.\r\n\r\nYou’ll choose from among the five races of Tyria – human, norn, charr, sylvari, and asura – and one of several classes. Each class has remarkable versatility, allowing it to fill a number of roles in a party and reducing the need for a full MMO-style “trinity.” Characters have limited skill bars of 10 slots; the first five are determined by your weapon and the second five by skills that you choose: a healing skill, three utility skills, and an elite skill. Different classes have ways to access other skills, and most classes have the ability to swap out weapons, so you’ll still have some variety in exactly what tools you can bring to each fight.\r\n\r\nThe heart of Guild Wars 2 is its open-world content. While there is some static content, in the form of “hearts” that you can complete once for NPCs, most of the game revolves around dynamic events, which spring up in the world at various times and often require large groups of players to complete. There are no traditional quests that require you to speak to NPCs to accept or complete them; instead, you can simply go from event to event, helping the people of Tyria as you see fit. Some events are parts of larger chains that string together and culminate in a giant event against a great threat to Tyria and require a hundred or more players to complete.','assets/images/import/guild-wars-2-logo-3fb6d0.jpg','assets/images/import/guild-wars-2-banner-0d29f9.jpg',NULL,'ArenaNet','NCsoft','2012-08-28','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Guild Wars 2 Free Download | GameZone','A free-to-play MMORPG, the follow-up to ArenaNet\'s popular Guild Wars. — download Guild Wars 2 free from the official source.',NULL,'2026-12-12 14:03:54','2026-12-12 14:03:54'),
(37,'Goodgame Empire','goodgame-empire','A free to play medieval strategy browser game. Build you own castle and create a powerful army!','Raise your kingdom from nothing in Goodgame Empire, a free-to-play browser based strategy MMO from Goodgame! In Goodgame Empire, you will gather resources and build your thriving kingdom into a major power on the in-game world map.\r\n\r\nWith over 60 buildings to choose from within the game, Goodgame Empire allows you to make a kingdom based on your personal preferences. Even your mighty castle can be personalized to reflect your tastes and desires. And with weekly updates bringing brand new content, there’s no shortage of new styles to try.\r\n\r\nBut kingdom is complete without an army? In Goodgame Empire, players will have access to over 50 unique military units that they can recruit and customize to take part in battles across four kingdoms in a unique and engaging battle system.\r\n\r\nBut you are not the only king in Goodgame Empire. There are over 70 million players worldwide and it is up to you to decide whether to forge alliances with them or wage war upon to them. There is much to do in order to ensure your kingdom thrives in Goodgame Empire, but it all starts with you and where you build your kingdom.','assets/images/import/goodgame-empire-logo-98b5f8.jpg','assets/images/import/goodgame-empire-banner-a075e8.jpg',NULL,'Goodgame Studios','Goodgame Studios','2011-08-14','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Goodgame Empire Free Download | GameZone','A free to play medieval strategy browser game. Build you own castle and create a powerful army! — download Goodgame Empire free from the official source.',NULL,'2026-12-12 14:03:55','2026-12-12 14:03:55'),
(38,'Tibia','tibia','A old-school free-to-play massively multiplayer online \r\nrole-playing game.','Tibia is a old-school free-to-play massively multiplayer online role-playing game that was released in January 1997. Sporting 2D graphics, Tibia has low system requirements making it easy for anyone with a computer to play, regardless of how outdated their PC is.\r\n\r\nSet in a medieval world, players can choose one of four classes or “vocations”: Knight, Paladin, Sorcerer, or Druid. In addition, each vocation has access to two types of magic: Instant Magic, which takes mana to use, or Rune Magic, which consumes a rune.\r\n\r\nTypical of most MMOs, Tibia features a variety of servers that focus on either PVP or PVE, where players can avoid combat against other players by adjusting a setting. CipSoft, the company behind Tibia, created a feature to help new players acclimate to the game through the use of Tutors. Tutors are players within Tibia who have displayed a willingness to help and are given the responsibility of monitoring the help chat channels to assist other players. CipSoft also works hard to make sure every vocation is balanced and releases new content every six months to expand the world. This adds more features to its already expansive list of Raids, Events, Guids, Unlimited Character Development and quests.\r\n\r\nOn top of that, players are able to upgrade to a premium account which increases the features available. Premium members get access to premium-only zones, fully fleshed-out with their own quests. They also get access to a fast-travel system, an arena, new spells, extra stamina (to keep fighting longer), a loyalty system (which rewards you the longer you hold a premium account), reduced wait times to log-in on a full server, a market to sell loot, among other features. For a game that has been around for nearly twenty years, Tibia has it all and has stood the test of time.','assets/images/import/tibia-logo-9b5618.jpg','assets/images/import/tibia-banner-e64633.jpg',NULL,'CipSoft','CipSoft','1997-01-07','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Tibia Free Download | GameZone','A old-school free-to-play massively multiplayer online \r\nrole-playing game. — download Tibia free from the official source.',NULL,'2026-12-12 14:03:55','2026-12-12 14:03:55'),
(39,'Path of Exile 2','path-of-exile-2','A free-to-play, next generation sequel to Grinding Gear Games popular action RPG.','Set years after the original, Path of Exile 2 continues the story of Wraeclast. The next generation action RPG from Grinding Gear Games features co-op for up to six players as well as an all-new campaign with six acts. Once again, Wraeclast is under threat. Something long thought destroyed has returned and is corrupting both land and people, resulting in madness.\n\nPath of Exile 2 features ten character classes, with each having Ascendancy specializations for a total of 36 Ascendancy Classes. It also boasts a new skill system with 240 gems granting active skills and 200 support gems that will modify their behavior. In addition, the Passive Skill Tree offers players the opportunity to dual specialize, allocating some passive skill points to two different sets of skills.\n\nOf course, it wouldn’t be Path of Exile without a wide selection of weapons, creatures, and more. Every area of the Path of Exile 2 campaign includes a boss encounter, with more than 100 unique bosses available to fight. And yes, there is plenty to do in the Endgame as well. It includes a wide selection of areas in different biomes, crafting, bosses, world encounters, and more.\n\nAs with its predecessor, Path of Exile 2 is a free-to-play game with monetization based on the game’s shop featuring cosmetics and other useful items. Purchases are shared with the original PoE as well.','assets/images/import/path-of-exile-2-logo-db12a8.jpg','assets/images/import/path-of-exile-2-banner-9a878a.jpg',NULL,'Grinding Gear Games','Grinding Gear Games','2026-12-11','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Path of Exile 2 Free Download | GameZone','A free-to-play, next generation sequel to Grinding Gear Games popular action RPG. — download Path of Exile 2 free from the official source.',NULL,'2026-12-12 14:03:56','2026-12-12 14:03:56'),
(40,'Steel Aces','steel-aces','A free-to-play tank MMO from developer and publisher Armative Studios.','Developer and Publisher Armative Studios’ free-to-play tank MMO Steel Aces takes a different approach from other games. Rather than progress being dependent on spending, this game focuses on the players’ skill. Featuring tanks from various eras, ranging from World War I to modern-times, Steel Aces allows players to pilot hundred of vehicles based on real-world ones from all over the world.\r\n\r\nSteel Aces focuses solely on tanks. The game offers no player-controlled artillery or aerial gameplay. This means players will need to be very aware of their surroundings since they don’t know when they’ll run into another tank ready to take them out.\r\n\r\nRather than simply trying to deplete a health bar, players will have to learn how to take advantage of their opponents’ weak spots. This means taking the time to develop knowledge and skills in order to climb the ranks in the game.\r\n\r\nAs for monetization, Steel Aces features cosmetics and collections. Players can also purchase items to help accelerate progression.','assets/images/import/steel-aces-logo-dd7f95.jpg','assets/images/import/steel-aces-banner-c9d10e.jpg',NULL,'Armative Studios','Armative Studios','2026-10-30','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Steel Aces Free Download | GameZone','A free-to-play tank MMO from developer and publisher Armative Studios. — download Steel Aces free from the official source.',NULL,'2026-12-12 14:03:56','2026-12-12 14:03:56'),
(41,'Tyr','tyr','A free-to-play tank shooter with customizable skill trees.','Stoke Games’ free-to-play tank shooter Tyr features a full roster of customizable armored vehicles and pilots. Each vehicle has its own tech tree and unique abilities, allowing players to modify it to suit their style. This includes the possibility of changing the vehicle’s main tech.\r\n\r\nAn important gameplay mechanic in Tyr revolves around vision. Being able to spot other players depends on them either being in range or making enough noise to be detected. Players will need to be tactical about deciding when and how to move, since they could be the ones being spotted.\r\n\r\nThe game is completely free-to-play, with no gacha or pay-to-win. Better tanks and other game-affecting items re not available in the shop.','assets/images/import/tyr-logo-d6686b.jpg','assets/images/import/tyr-banner-d5dd12.jpg',NULL,'Stoke Games','Stoke Games','2026-09-02','pc',NULL,NULL,'English',NULL,NULL,NULL,0,0,'published',0,0,0.00,0,'Tyr Free Download | GameZone','A free-to-play tank shooter with customizable skill trees. — download Tyr free from the official source.',NULL,'2026-12-12 14:03:56','2026-12-12 14:03:56');
-- Honest per-game install instructions for the starter catalog (all are
-- free-to-play links via FreeToGame: no file is hosted here).
UPDATE `games` SET `install_instructions` =
  '1. Click the Free Download button to open the official page in a new tab.\n2. Complete the official page install (or play, for browser games) step - sign in, install the client, or play in the browser.\n3. GameZone never hosts or distributes files - the official source handles everything.'
WHERE `install_instructions` IS NULL OR `install_instructions` = '';
/*!40000 ALTER TABLE `games` ENABLE KEYS */;
DROP TABLE IF EXISTS `giveaway_claims`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `giveaway_claims` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `giveaway_id` int(10) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `claimed_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_claim` (`user_id`,`giveaway_id`),
  KEY `fk_claim_giveaway` (`giveaway_id`),
  CONSTRAINT `fk_claim_giveaway` FOREIGN KEY (`giveaway_id`) REFERENCES `giveaways` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_claim_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `giveaway_claims` DISABLE KEYS */;
/*!40000 ALTER TABLE `giveaway_claims` ENABLE KEYS */;
DROP TABLE IF EXISTS `giveaways`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `giveaways` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(191) NOT NULL,
  `slug` varchar(191) NOT NULL,
  `game_name` varchar(191) NOT NULL,
  `description` text DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `claim_url` varchar(500) NOT NULL,
  `store` varchar(64) NOT NULL DEFAULT 'Other',
  `regular_price` varchar(64) DEFAULT NULL,
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `game_slug` varchar(191) DEFAULT NULL,
  `source` varchar(32) NOT NULL DEFAULT 'manual',
  `external_id` varchar(191) DEFAULT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  UNIQUE KEY `uq_giveaway_ext` (`source`,`external_id`),
  KEY `idx_giveaway_status_end` (`status`,`end_date`),
  KEY `idx_giveaway_game` (`game_slug`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `giveaways` DISABLE KEYS */;
INSERT INTO `giveaways` VALUES
(9,'Skull and Bones Deluxe Edition — Free on Epic Games Store','skull-and-bones-deluxe-edition-free-on-epic-games-store','Skull and Bones Deluxe Edition','Skull and Bones Deluxe Edition','https://cdn1.epicgames.com/offer/0c05e0889c3e42a4be1d81077d6e653a/EGST_Edition_Thumbnail_1920X1080_1920x1080-2d37d0c820514baa97ee137291b9b4c9','https://store.epicgames.com/en-US/p/skull-and-bones--deluxe-edition','Epic Games Store',NULL,NULL,'2026-12-17 16:00:00',NULL,'epic','641526672f1141f68b0c0d2ae293e523',1,'2026-12-12 14:04:12');
/*!40000 ALTER TABLE `giveaways` ENABLE KEYS */;
DROP TABLE IF EXISTS `newsletter_subscribers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `newsletter_subscribers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(100) NOT NULL,
  `status` enum('active','unsubscribed') NOT NULL DEFAULT 'active',
  `token` varchar(64) DEFAULT NULL COMMENT 'Unsubscribe token',
  `subscribed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `unsubscribed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_newsletter_email` (`email`),
  KEY `idx_newsletter_status` (`status`),
  KEY `idx_newsletter_token` (`token`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `newsletter_subscribers` DISABLE KEYS */;
/*!40000 ALTER TABLE `newsletter_subscribers` ENABLE KEYS */;
DROP TABLE IF EXISTS `price_alerts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `price_alerts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `game_title` varchar(191) NOT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_alert_status` (`status`),
  KEY `fk_alert_user` (`user_id`),
  CONSTRAINT `fk_alert_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `price_alerts` DISABLE KEYS */;
/*!40000 ALTER TABLE `price_alerts` ENABLE KEYS */;
DROP TABLE IF EXISTS `reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `game_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `rating` tinyint(3) unsigned NOT NULL COMMENT '1..5',
  `title` varchar(150) DEFAULT NULL,
  `body` text NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'approved',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_review_game_user` (`game_id`,`user_id`),
  KEY `idx_reviews_status` (`status`,`created_at`),
  KEY `idx_reviews_user` (`user_id`),
  CONSTRAINT `fk_reviews_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `reviews` DISABLE KEYS */;
/*!40000 ALTER TABLE `reviews` ENABLE KEYS */;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `setting_key` varchar(64) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES
('adsterra_footer','','2026-12-12 11:59:58'),
('adsterra_header','','2026-12-12 13:14:26'),
('adsterra_inline','','2026-12-12 11:59:58'),
('adsterra_interstitial','','2026-12-12 11:59:17'),
('adsterra_push','','2026-12-12 11:59:17'),
('adsterra_sidebar','','2026-12-12 11:59:58'),
('adsterra_social_bar','','2026-12-12 13:14:26'),
('contact_email','support@gamezone.example','2026-12-11 05:54:12'),
('discord_url','https://discord.gg/gamezone','2026-12-11 05:54:12'),
('facebook_url','https://facebook.com/gamezone','2026-12-11 05:54:12'),
('footer_copyright','© 2026 GameZone','2026-12-11 06:48:09'),
('ga4_measurement_id','','2026-12-12 13:14:26'),
('tgdb_api_key','','2026-12-12 14:00:00'),
('games_per_page','12','2026-12-11 05:54:12'),
('github_client_id','','2026-12-12 13:59:09'),
('github_client_secret','','2026-12-12 13:59:09'),
('google_client_id','','2026-12-12 13:59:09'),
('google_client_secret','','2026-12-12 13:59:09'),
('gsc_verification_code','','2026-12-11 05:54:12'),
('instagram_url','https://instagram.com/gamezone','2026-12-11 05:54:12'),
('mail_from','','2026-12-12 13:12:49'),
('mail_from_name','','2026-12-12 13:12:49'),
('meta_default_description','Discover and download legally free PC, Android, browser and open source games. Verified official links, reviews, guides and gaming news.','2026-12-11 06:58:41'),
('meta_default_title','GameZone - Free PC, Android & Browser Game Downloads','2026-12-11 06:58:41'),
('newsletter_enabled','1','2026-12-12 13:12:08'),
('og_image','assets/images/og-default.jpg','2026-12-11 05:54:12'),
('open_source_slugs','0-ad,super-tux-kart,xonotic,openra,openttd,luanti,freeciv,hedgewars,assaultcube,flightgear','2026-12-11 06:42:06'),
('registration_enabled','1','2026-12-12 13:12:08'),
('related_games_count','4','2026-12-11 05:54:12'),
('reviews_per_page','10','2026-12-11 05:54:12'),
('site_name','GameZone','2026-12-11 05:54:12'),
('site_tagline','Ultimate Gaming Download Website','2026-12-11 05:54:12'),
('smtp_encryption','','2026-12-12 13:12:49'),
('smtp_host','','2026-12-12 13:12:49'),
('smtp_pass','','2026-12-12 13:12:49'),
('smtp_port','','2026-12-12 13:12:49'),
('smtp_user','','2026-12-12 13:12:49'),
('theme_default','dark','2026-12-11 05:54:12'),
('twitter_handle','@gamezone','2026-12-11 05:54:12'),
('youtube_url','https://youtube.com/@gamezone','2026-12-11 05:54:12');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `bio` varchar(255) DEFAULT NULL,
  `email_verified` tinyint(1) NOT NULL DEFAULT 0,
  `verify_token` varchar(64) DEFAULT NULL,
  `reset_token` varchar(64) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=active, 0=banned',
  `oauth_provider` varchar(20) DEFAULT NULL,
  `oauth_id` varchar(191) DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_oauth` (`oauth_provider`,`oauth_id`),
  KEY `idx_users_status` (`status`),
  KEY `idx_users_verify_token` (`verify_token`),
  KEY `idx_users_reset_token` (`reset_token`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `users` DISABLE KEYS */;
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
DROP TABLE IF EXISTS `wishlist`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `wishlist` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `game_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wishlist_user_game` (`user_id`,`game_id`),
  KEY `idx_wishlist_game` (`game_id`),
  CONSTRAINT `fk_wishlist_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_wishlist_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `wishlist` DISABLE KEYS */;
/*!40000 ALTER TABLE `wishlist` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

