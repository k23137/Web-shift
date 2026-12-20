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

include 'api/db_connect.php';
$stmt_users = $pdo->query("SELECT user_id, username, COALESCE(full_name, username) AS display_name FROM public.users ORDER BY display_name");
$users = $stmt_users->fetchAll();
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
        .shift-add-form {
            display: flex; flex-wrap: wrap; gap: 10px; align-items: end;
            margin: 15px 0 25px; padding: 15px; border: 1px solid #ddd;
            border-radius: 8px; background: #fafafa;
        }
        .shift-add-form label { display: block; margin-bottom: 4px; font-size: 0.9rem; }
        .shift-add-form select, .shift-add-form input { padding: 8px; }
        .status-message { padding: 10px; margin: 10px 0; border-radius: 5px; }
        .status-success { color: #155724; background: #d4edda; }
        .status-error { color: #721c24; background: #f8d7da; }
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

        <?php if (isset($_GET['msg_success'])): ?>
            <div class="status-message status-success"><?php echo htmlspecialchars($_GET['msg_success']); ?></div>
        <?php elseif (isset($_GET['msg_error'])): ?>
            <div class="status-message status-error">エラー: <?php echo htmlspecialchars($_GET['msg_error']); ?></div>
        <?php endif; ?>

        <form class="shift-add-form" action="api/admin_add_shift.php" method="POST">
            <div>
                <label for="user_id">スタッフ</label>
                <select id="user_id" name="user_id" required>
                    <?php foreach ($users as $user): ?>
                        <option value="<?php echo (int)$user['user_id']; ?>">
                            <?php echo htmlspecialchars($user['display_name'] . ' (ID: ' . $user['username'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="shift_date">日付</label>
                <input type="date" id="shift_date" name="shift_date" required>
            </div>
            <div>
                <label for="shift_type">時間帯</label>
                <select id="shift_type" name="shift_type" required>
                    <option value="day">昼</option>
                    <option value="night">夜</option>
                </select>
            </div>
            <button type="submit" class="submit-btn">シフトを追加</button>
        </form>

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
        include_once 'api/special_day_settings.php';
        $special_days_map = getSpecialDaysMap($pdo);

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