-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: localhost    Database: latihan3a
-- ------------------------------------------------------
-- Server version	8.4.3

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `latihan3a`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `latihan3a` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `latihan3a`;

--
-- Table structure for table `buku`
--

DROP TABLE IF EXISTS `buku`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `buku` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `judul` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Judul buku',
  `jenis` varchar(100) DEFAULT NULL COMMENT 'Jenis Buku',
  `pengarang` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama Buku',
  `penerbit` varchar(100) DEFAULT NULL COMMENT 'Nama Penerbit',
  `tahun terbit` year DEFAULT NULL COMMENT 'Tahun Terbit',
  `harga` int unsigned DEFAULT NULL COMMENT 'Harga Buku',
  `stok` int unsigned DEFAULT NULL COMMENT 'Jumlah Stock Buku',
  `id_petugas` int unsigned NOT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `FK_buku_users` (`id_petugas`),
  CONSTRAINT `FK_buku_users` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `buku`
--

LOCK TABLES `buku` WRITE;
/*!40000 ALTER TABLE `buku` DISABLE KEYS */;
INSERT INTO `buku` VALUES (2,'Habis Gelap Terbitlah Terang','Kumpulan Surat','R.A Kartini','J.H Abendanon',1911,99900,2,1),(3,'Laskar Pelangi','Novel','Andre Hirata','Bentang Pustaka',2005,110000,17,1),(4,'Bumi Manusia','Novel Sejarah','Pramoedya Ananta Toer	H','Hasta Mitra',1980,123000,8,1),(5,'Negeri 5 Menara','Novel','A. Fuadi','Gramedia Pustaka Utama',2009,85000,5,1),(6,'Perahu Kertas','Novel','Dee Lestari','Bentang Pustaka',2009,100000,7,1),(7,'Filosofi Kopi','Cerpen','Dee Lestari','Truedee Books',2006,155000,8,1);
/*!40000 ALTER TABLE `buku` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `peminjaman`
--

DROP TABLE IF EXISTS `peminjaman`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `peminjaman` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_buku` int unsigned NOT NULL,
  `id_peminjam` int unsigned NOT NULL,
  `tanggal_pinjam` date NOT NULL,
  `tanggal_kembali` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_buku_kembali` (`id_buku`,`tanggal_kembali`),
  KEY `FK_peminjaman_users` (`id_peminjam`),
  CONSTRAINT `FK_peminjaman_buku` FOREIGN KEY (`id_buku`) REFERENCES `buku` (`id`),
  CONSTRAINT `FK_peminjaman_users` FOREIGN KEY (`id_peminjam`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `peminjaman`
--

LOCK TABLES `peminjaman` WRITE;
/*!40000 ALTER TABLE `peminjaman` DISABLE KEYS */;
INSERT INTO `peminjaman` VALUES (1,2,1,'2026-12-03','2026-12-03'),(2,2,1,'2026-12-03','2026-12-03'),(3,2,4,'2026-12-03','2026-12-03'),(4,2,4,'2026-12-03','2026-12-03'),(5,3,4,'2026-12-04','2026-12-04'),(6,3,5,'2026-12-04','2026-12-04'),(7,2,6,'2026-12-04','2026-12-04'),(8,2,7,'2026-12-04','2026-12-04'),(9,3,7,'2026-12-04','2026-12-04'),(10,2,7,'2026-12-09','2026-12-09'),(11,4,4,'2026-12-10','2026-12-10'),(12,4,5,'2026-12-10','2026-12-10'),(13,5,6,'2026-12-10','2026-12-10'),(14,7,7,'2026-12-10','2026-12-10'),(15,7,6,'2026-12-10',NULL);
/*!40000 ALTER TABLE `peminjaman` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `nama` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `kode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT (now()),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'17250421','Petugas','17250421','petugas@contoh.com','$2y$10$B8GLrj4BbSNi8SLsZx/SQe0SOHJDcc8foaOOYttVM8wS8L.6BfX.q','2026-12-03 15:39:50'),(4,'Dela','Dela','D01','Dela@gmail.com','$2y$10$hHkxXS3sBqHY.4tFa/3wFOoBpKTlERh1gEy63KH0Ph5JOeBgl3x9W','2026-12-03 16:46:26'),(5,'Laurensya','Lauren','L098','lauren@gmail.com','$2y$10$ZK5LMuek1zLkeZckZrdvkeNKvUXJezJPA/YXAo8WhUI7TCoi3ctCi','2026-12-04 01:53:00'),(6,'amel','amelia','AL209','amelia@gmail.com','$2y$10$dTLFdmqS991V2alTLqOFCO7wVvzju02wKl7cq39YkEyyw808iDWwS','2026-12-04 01:54:30'),(7,'lia','lia','L999','lia@gmail.com','$2y$10$0XwmAiLTXDlGmKcvuhO51.b34CfJKcyHgcDf0hHYzzXm6/tenjt4O','2026-12-04 02:03:56');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'latihan3a'
--

--
-- Dumping routines for database 'latihan3a'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-18 14:59:32
