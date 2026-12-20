<?php
// (1) セッションと認証ガード
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$full_name = $_SESSION['full_name'] ?? $_SESSION['username'];
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>提出済みシフトの確認</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="submission-page"> <div class="container">
        
        <a href="logout.php" class="header-link">ログアウト</a>
        <a href="index.php" class="header-link">シフト提出に戻る</a>

        <h2 style="clear: both; padding-top: 10px;"><?php echo htmlspecialchars($full_name); ?> さんの提出済みシフト</h2>
        
        <div class="controls">
            <label for="start-date-my-shifts">シフト開始日:</label>
            <input type="date" id="start-date-my-shifts">
        </div>

        <div id="my-shifts-table-container">
            </div>
    </div>
    
    <?php
        // JavaScriptで営業日判定に使うため、ここでも特別日データを渡す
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
    <script src="js/my_shifts.js?v=<?php echo filemtime(__DIR__ . '/js/my_shifts.js'); ?>"></script> 
</body>
</html>