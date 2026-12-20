<?php

include 'maintenance_check.php';

// (1) セッションと認証ガード (管理者専用)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: login.php");
    exit;
}
$admin_name = $_SESSION['full_name'] ?? $_SESSION['username'];
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>管理者 シフト一覧</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .header-link {
            float: right; margin: 0 0 15px 10px; border: 1px solid #ccc;
            padding: 5px 10px; text-decoration: none; border-radius: 5px;
            font-size: 0.9rem; color: #333;
        }
        .header-link:hover { opacity: 0.8; }
        .admin-link {
            background-color: #ffc107; border-color: #e6ac00;
        }
    </style>
</head>
<body>
    <div class="container">

        <a href="logout.php" class="header-link">ログアウト</a>
        <a href="admin_menu.php" class="header-link">管理者メニューに戻る</a>
        
        <h2 style="clear: both; padding-top: 10px;">管理者 シフト閲覧</h2>
        <p>管理者: <?php echo htmlspecialchars($admin_name); ?></p>
        <div class="controls">
            <label for="start-date-admin">シフト開始日:</label>
            <input type="date" id="start-date-admin">
        </div>

        <div id="admin-table-container">
            </div>
    </div>

    <div id="comment-modal" style="display:none; position:fixed; bottom:0; left:0; width:100%; background:white; border-top:2px solid #333; padding:20px; box-sizing: border-box; box-shadow: 0 -2px 10px rgba(0,0,0,0.2);">
        <h4 id="comment-modal-title"></h4>
        <p id="comment-modal-body"></p>
        <button id="comment-modal-close">閉じる</button>
    </div>

    <?php
        // このファイルの上部で既に $pdo は include されていますが、
        // もし `include 'api/db_connect.php';` がなければ追加してください。
        if (!isset($pdo)) { include 'api/db_connect.php'; }
        
        $stmt_days = $pdo->query("SELECT special_date, is_open FROM special_days");
        $special_days_raw = $stmt_days->fetchAll();
        
        $special_days_map = [];
        foreach ($special_days_raw as $day) {
            $special_days_map[$day['special_date']] = (bool)$day['is_open'];
        }

        include_once 'api/submission_period.php';
        $submission_periods_map = getSubmissionPeriodMap($pdo);
    ?>
    <script>
        // PHPで取得した特別日マップを、JavaScriptの変数として埋め込む
        const SPECIAL_DAYS_MAP = <?php echo json_encode($special_days_map); ?>;
        const SUBMISSION_PERIODS_MAP = <?php echo json_encode($submission_periods_map); ?>;
    </script>
    <script src="js/admin.js?v=<?php echo filemtime(__DIR__ . '/js/admin.js'); ?>"></script>
</body>
</html>