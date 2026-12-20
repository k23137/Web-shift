<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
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
    <title>管理者メニュー</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .header-link { /* ... */ }
        .menu-container { display: flex; flex-direction: column; gap: 15px; max-width: 400px; margin: 20px auto; }
        .menu-btn { display: block; padding: 20px; font-size: 1.2rem; text-align: center; text-decoration: none; color: white; border-radius: 8px; }
        .menu-btn:hover { opacity: 0.9; }
        .btn-shift-list { background-color: #007bff; }
        .btn-settings { background-color: #ffc107; color: #333; }
        .btn-settings-days { background-color: #17a2b8; }
        .btn-submission-period { background-color: #6f42c1; }
        .btn-approvals { background-color: #6c757d; } /* ★新しいボタンスタイル */
    </style>
</head>
<body>
    <div class="container">
        <a href="logout.php" class="header-link">ログアウト</a>
        <a href="index.php" class="header-link">シフト表に戻る</a>
        
        <h2 style="clear: both; padding-top: 10px;">管理者メニュー</h2>
        <p>ようこそ、<?php echo htmlspecialchars($admin_name); ?>さん。</p>

        <div class="menu-container">
            <a href="admin_shift_list.php" class="menu-btn btn-shift-list">
                シフト一覧
            </a>
            
            <a href="admin_approvals.php" class="menu-btn btn-approvals">
                登録申請の承認
            </a>
            <a href="admin_users.php" class="menu-btn btn-settings">
                既存ユーザーの管理
            </a>
            
            <a href="admin_special_days.php" class="menu-btn btn-settings-days">
                営業日設定
            </a>

            <a href="admin_submission_periods.php" class="menu-btn btn-submission-period">
                シフト提出期間設定
            </a>
        </div>
    </div>
</body>
</html>