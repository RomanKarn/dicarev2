<?php

ini_set('display_errors', 1);

# cors
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$os          = $_POST['os']         ?? '';
$browser     = $_POST['browser']    ?? '';
$userAgent   = $_POST['user_agent'] ?? '';
$source      = $_POST['source']     ?? '';
$mskTime     = $_POST['time_msk']   ?? '';

# connection to database
$db = new PDO('mysql:host=localhost;dbname=dikarev_stat_records', 'dikarev_stat_records_user', 'vK0sQ4kY4m');

# check db table, if table does't exist, create it
// Проверяем, существует ли таблица, и если нет — создаём её
$tableCheck = $db->query("SHOW TABLES LIKE 'records'");
if ($tableCheck->rowCount() == 0) {
    $createTableSql = "
        CREATE TABLE `records` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `os` VARCHAR(100) NOT NULL,
            `browser` VARCHAR(100) NOT NULL,
            `user_agent` TEXT NOT NULL,
            `source` VARCHAR(255) NOT NULL,
            `time_msk` VARCHAR(50) NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    $db->exec($createTableSql);
}

# insert data into database
$stmt = $db->prepare('INSERT INTO records (os, browser, user_agent, source, time_msk) VALUES (?, ?, ?, ?, ?)');
$stmt->execute([$os, $browser, $userAgent, $source, $mskTime]);

# close connection
$db = null;
