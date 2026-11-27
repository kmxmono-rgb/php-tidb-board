<?php
// 從 Render 後台的 Environment Variables 讀取連線資訊
$host  = getenv('DB_HOST') ?: 'gateway01.ap-southeast-1.prod.aws.tidbcloud.com';
$port  = getenv('DB_PORT') ?: 4000;
$db    = getenv('DB_NAME') ?: 'test';
$user  = getenv('DB_USER') ?: '4SDmGQDSRCGGAfT.root';
$pass  = getenv('DB_PASSWORD') ?: 'tU9q6AUkHAd9VUZ2';
$sslCa = '/etc/ssl/certs/ca-certificates.crt'; // Linux Docker 內建憑證路徑

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE                    => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE         => PDO::FETCH_ASSOC,
    PDO::MYSQL_ATTR_SSL_CA               => $sslCa,
    PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => true,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("資料庫連線失敗：" . $e->getMessage());
}
