<?php
require_once 'db.php';

// 1. 設定 PHP 預設時區為台北時間
date_default_timezone_set('Asia/Taipei');

$alertMsg = '';

// 2. 處理表單送出（新增、修改、刪除）
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action'] ?? '';
    $password = $_POST['password'] ?? '';
    // 與 Node.js 版本使用完全相同的 SHA-256 雜湊演算法，確保兩邊密碼互通
    $pwdHash  = hash('sha256', $password);

    if ($action === 'create') {
        $author  = trim($_POST['author'] ?? '');
        $content = trim($_POST['content'] ?? '');
        if ($author !== '' && $content !== '' && $password !== '') {
            $stmt = $pdo->prepare("INSERT INTO messages (author, content, password_hash) VALUES (?, ?, ?)");
            $stmt->execute([$author, $content, $pwdHash]);
            // 使用 PRG 模式重新導向，避免按 F5 重新整理時重複送出表單
            header("Location: index.php");
            exit;
        } else {
            $alertMsg = '名字、密碼與內容皆不能為空！';
        }
    } elseif ($action === 'update') {
        $id      = (int)($_POST['id'] ?? 0);
        $content = trim($_POST['content'] ?? '');
        if ($id > 0 && $content !== '' && $password !== '') {
            $stmt = $pdo->prepare("UPDATE messages SET content = ? WHERE id = ? AND password_hash = ?");
            $stmt->execute([$content, $id, $pwdHash]);
            if ($stmt->rowCount() > 0) {
                header("Location: index.php");
                exit;
            } else {
                $alertMsg = '密碼錯誤，無權修改此留言！';
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && $password !== '') {
            $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ? AND password_hash = ?");
            $stmt->execute([$id, $pwdHash]);
            if ($stmt->rowCount() > 0) {
                header("Location: index.php");
                exit;
            } else {
                $alertMsg = '密碼錯誤，無權刪除此留言！';
            }
        }
    }
}

// 3. 讀取所有留言（不撈取 password_hash 確保資安）
$stmt = $pdo->query("SELECT id, author, content, created_at FROM messages ORDER BY id DESC");
$messages = $stmt->fetchAll();

// 輔助函式：將資料庫儲存的 UTC 時間字串轉為台灣時間 (UTC+8)
function formatTaiwanTime($utcTimeStr) {
    $dt = new DateTime($utcTimeStr, new DateTimeZone('UTC'));
    $dt->setTimezone(new DateTimeZone('Asia/Taipei'));
    return $dt->format('Y-m-d H:i:s');
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
  <meta charset="UTF-8">
  <title>PHP + TiDB Cloud 完整版留言板</title>
  <style>
    body { font-family: sans-serif; max-width: 600px; margin: 40px auto; padding: 0 20px; }
    .row { display: flex; gap: 10px; margin-bottom: 10px; }
    input, textarea { width: 100%; padding: 8px; box-sizing: border-box; }
    textarea { margin-bottom: 10px; }
    button { padding: 6px 14px; cursor: pointer; }
    .msg-card { border: 1px solid #ddd; padding: 12px; margin-top: 12px; border-radius: 6px; }
    .msg-header { display: flex; justify-content: space-between; color: #555; font-size: 0.9em; }
    .msg-content { white-space: pre-wrap; margin-top: 8px; }
  </style>
</head>
<body>
  <h1>PHP 連線 TiDB Cloud（台灣時間版）</h1>

  <?php if ($alertMsg !== ''): ?>
    <script>alert(<?= json_encode($alertMsg) ?>);</script>
  <?php endif; ?>

  <!-- 新增留言表單 -->
  <form method="POST" action="index.php">
    <input type="hidden" name="action" value="create">
    <div class="row">
      <input type="text" name="author" placeholder="你的名字" required />
      <input type="password" name="password" placeholder="設定編輯/刪除密碼" required />
    </div>
    <textarea name="content" rows="3" placeholder="寫下留言內容..." required></textarea>
    <button type="submit">送出留言</button>
  </form>

  <hr>

  <!-- 留言列表 -->
  <?php if (empty($messages)): ?>
    <p>目前還沒有任何留言，快來搶頭香！</p>
  <?php else: ?>
    <?php foreach ($messages as $msg): ?>
      <div class="msg-card">
        <div class="msg-header">
          <strong><?= htmlspecialchars($msg['author']) ?></strong>
          <span>
            <?= formatTaiwanTime($msg['created_at']) ?> (台灣時間)
            <button type="button" data-id="<?= $msg['id'] ?>" data-content="<?= htmlspecialchars($msg['content']) ?>" onclick="submitEdit(this)" style="margin-left:8px; color:blue;">編輯</button>
            <button type="button" onclick="submitDelete(<?= $msg['id'] ?>)" style="margin-left:4px; color:red;">刪除</button>
          </span>
        </div>
        <div class="msg-content"><?= htmlspecialchars($msg['content']) ?></div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <!-- 隱藏表單：供編輯與刪除按鈕透過 JS 觸發 POST 提交 -->
  <form id="actionForm" method="POST" action="index.php" style="display:none;">
    <input type="hidden" name="action" id="formAction">
    <input type="hidden" name="id" id="formId">
    <input type="hidden" name="content" id="formContent">
    <input type="hidden" name="password" id="formPassword">
  </form>

  <script>
    function submitEdit(btn) {
      const id = btn.getAttribute('data-id');
      const oldContent = btn.getAttribute('data-content');
      const newContent = prompt('請輸入新的留言內容：', oldContent);
      if (newContent === null || newContent.trim() === '' || newContent === oldContent) return;

      const password = prompt('請輸入這則留言的設定密碼：');
      if (!password) return;

      document.getElementById('formAction').value = 'update';
      document.getElementById('formId').value = id;
      document.getElementById('formContent').value = newContent.trim();
      document.getElementById('formPassword').value = password;
      document.getElementById('actionForm').submit();
    }

    function submitDelete(id) {
      const password = prompt('請輸入這則留言的密碼以確認刪除：');
      if (!password) return;

      document.getElementById('formAction').value = 'delete';
      document.getElementById('formId').value = id;
      document.getElementById('formPassword').value = password;
      document.getElementById('actionForm').submit();
    }
  </script>
</body>
</html>
