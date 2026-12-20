<?php
// (1) セッションを開始
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// (2) 認証ガード
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?login_error=" . urlencode("このページにアクセスするにはログインが必要です。"));
    exit;
}
// (3) ログイン済みユーザーの情報
$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'] ?? $_SESSION['username'];
$is_admin = $_SESSION['is_admin'] ?? 0;
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>シフト提出</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="submission-page">
    <div class="container">
        
        <a href="logout.php" class="header-link">ログアウト</a>
        
        <a href="my_shifts.php" class="header-link">自分のシフトを確認</a>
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
        if (!isset($pdo)) { include 'api/db_connect.php'; }
        $stmt_days = $pdo->query("SELECT special_date, is_open FROM public.special_days");
        $special_days_raw = $stmt_days->fetchAll();
        $special_days_map = [];
        foreach ($special_days_raw as $day) {
            $special_days_map[$day['special_date']] = (bool)$day['is_open'];
        }

        include_once 'api/submission_period.php';
        $submission_periods_map = getSubmissionPeriodMap($pdo);
    ?>
    <script>
        const SPECIAL_DAYS_MAP = <?php echo json_encode($special_days_map); ?>;
        const SUBMISSION_PERIODS_MAP = <?php echo json_encode($submission_periods_map); ?>;
    </script>
    <script src="js/main.js?v=<?php echo filemtime(__DIR__ . '/js/main.js'); ?>"></script>
</body>
</html>