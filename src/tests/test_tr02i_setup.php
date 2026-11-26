<?php
declare(strict_types=1);

$pdo = new PDO('mysql:host=smart_mysql;port=3306;charset=utf8mb4', 'root', '');
$pdo->exec("DROP DATABASE IF EXISTS st_cert_tr02i_h1");
$pdo->exec("CREATE DATABASE st_cert_tr02i_h1");
$pdo->exec("USE st_cert_tr02i_h1");
$pdo->exec("
CREATE TABLE `tsa_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `registration_id` int(11) NOT NULL,
  `file_hash` char(64) NOT NULL,
  `timestamp_token` text NOT NULL,
  `proof_signature` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `registration_id` (`registration_id`)
) ENGINE=InnoDB;
");
echo "DB Initialized\n";
