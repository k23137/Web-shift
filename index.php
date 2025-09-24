<?php

include 'maintenance_check.php';

// (1) セッションを開始
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// (2) 認証ガード: ログインしていなければ、login.php に強制リダイレクト
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?login_error=" . urlencode("このページにアクセスするにはログインが必要です。"));
    exit;
}

// (3) ログイン済みユーザーの情報を変数に入れておく
$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'] ?? $_SESSION['username'];
$is_admin = $_SESSION['is_admin'] ?? 0; // ★ 管理者権限を取得
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>シフト提出</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .header-link {
            float: right; margin: 0 0 15px 10px; border: 1px solid #ccc;
            padding: 5px 10px; text-decoration: none; border-radius: 5px;
            font-size: 0.9rem; color: #333;
        }
        .admin-link {
            background-color: #ffc107; border-color: #e6ac00;
        }
        .header-link:hover { opacity: 0.8; }
    </style>
</head>
<body>
    <div class="container">
        
        <a href="logout.php" class="header-link">ログアウト</a>

        <?php if ($is_admin == 1): ?>
            <a href="admin_menu.php" class="header-link admin-link">管理者メニューへ</a>
        <?php endif; ?>
        
        <h2 style="clear: both; padding-top: 10px;"><?php echo htmlspecialchars($full_name); ?> さんのシフト</h2>

        <div class="controls">
            <label for="start-date">シフト開始日:</label>
            <input type="date" id="start-date">
        </div>

        <form id="shift-form">
            <div id="shift-table-container">
                </div>
            <button type="submit" class="submit-btn">シフトを提出する</button>
        </form>
        <div id="message-area"></div>
    </div>
    
    <?php
        include 'api/db_connect.php';
        // 全ての特別日設定を取得
        $stmt_days = $pdo->query("SELECT special_date, is_open FROM special_days");
        $special_days_raw = $stmt_days->fetchAll();
        
        // JavaScriptが読みやすいように { "YYYY-MM-DD": true/false } の形式に変換
        $special_days_map = [];
        foreach ($special_days_raw as $day) {
            // is_open が 1 なら true, 0 なら false
            $special_days_map[$day['special_date']] = (bool)$day['is_open'];
        }
    ?>
    <script>
        // PHPで取得した特別日マップを、JavaScriptの変数として埋め込む
        const SPECIAL_DAYS_MAP = <?php echo json_encode($special_days_map); ?>;
    </script>
    <script src="js/main.js"></script>
</body>
</html>