<?php
require_once 'db.php'; // 引入資料庫連線

$stmt = $pdo->query("SELECT author, content, created_at FROM messages ORDER BY id DESC");
$messages = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
  <meta charset="UTF-8">
  <title>PHP 讀取 TiDB Cloud 留言板</title>
</head>
<body>
  <h1>PHP 連線 TiDB Cloud 成功！</h1>
  <?php foreach ($messages as $msg): ?>
    <div style="border:1px solid #ccc; padding:10px; margin-bottom:10px;">
      <strong><?= htmlspecialchars($msg['author']) ?></strong>
      <small>(<?= $msg['created_at'] ?>)</small>
      <p><?= nl2br(htmlspecialchars($msg['content'])) ?></p>
    </div>
  <?php endforeach; ?>
</body>
</html>
