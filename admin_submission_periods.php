<?php

include 'maintenance_check.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: login.php");
    exit;
}

include 'api/db_connect.php';
include_once 'api/submission_period.php';

try {
    $submission_periods = getSubmissionPeriodMap($pdo);
} catch (Exception $e) {
    die("データベースの読み込みに失敗しました: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>シフト提出期間設定</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .header-link {
            float: right; margin: 0 0 15px 10px; border: 1px solid #ccc;
            padding: 5px 10px; text-decoration: none; border-radius: 5px;
            font-size: 0.9rem; color: #333;
        }
        .settings-card {
            background: #fdfdfd; border: 1px solid #ddd; border-radius: 8px; padding: 20px;
        }
        .period-list { list-style: none; padding: 0; border: 1px solid #eee; border-radius: 5px; }
        .period-item {
            padding: 10px 15px; border-bottom: 1px solid #eee;
            display: flex; justify-content: space-between; align-items: center;
        }
        .period-item:last-child { border-bottom: none; }
        .delete-btn {
            background: #dc3545; color: white; border: none; border-radius: 4px;
            font-size: 0.8rem; padding: 5px 10px; cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="logout.php" class="header-link">ログアウト</a>
        <a href="admin_menu.php" class="header-link">管理者メニューに戻る</a>

        <h2 style="clear: both; padding-top: 10px;">シフト提出期間設定</h2>

        <?php if (isset($_GET['msg_success'])): ?>
            <p style="color: green; font-weight: bold; background: #d4edda; padding: 10px; border-radius: 5px;">
                <?php echo htmlspecialchars($_GET['msg_success']); ?>
            </p>
        <?php elseif (isset($_GET['msg_error'])): ?>
            <p style="color: red; font-weight: bold; background: #f8d7da; padding: 10px; border-radius: 5px;">
                エラー: <?php echo htmlspecialchars($_GET['msg_error']); ?>
            </p>
        <?php endif; ?>

        <div class="settings-card">
            <p style="font-size: 0.9rem; color: #555;">
                通常の提出期間は14日間です。臨時に延長する回だけ、シフトの開始日と終了日を登録してください。
            </p>
            <form action="api/set_submission_period.php" method="POST">
                <div style="margin-bottom: 12px;">
                    <label for="start_date">シフト開始日:</label>
                    <input type="date" id="start_date" name="start_date" required>
                </div>
                <div style="margin-bottom: 12px;">
                    <label for="end_date">シフト終了日:</label>
                    <input type="date" id="end_date" name="end_date" required>
                </div>
                <button type="submit" class="submit-btn">提出期間を設定する</button>
            </form>

            <hr>
            <h3>臨時設定済みの提出期間</h3>
            <ul class="period-list">
                <?php foreach ($submission_periods as $start_date => $end_date): ?>
                    <li class="period-item">
                        <div>
                            <strong><?php echo htmlspecialchars($start_date); ?></strong>
                            <span>～ <?php echo htmlspecialchars($end_date); ?></span>
                        </div>
                        <form action="api/delete_submission_period.php" method="POST" onsubmit="return confirm('通常の2週間に戻しますか？');">
                            <input type="hidden" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>">
                            <button type="submit" class="delete-btn">2週間に戻す</button>
                        </form>
                    </li>
                <?php endforeach; ?>
                <?php if (empty($submission_periods)): ?>
                    <li class="period-item">臨時設定された提出期間はありません。</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</body>
</html>

