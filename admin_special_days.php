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

// (2) データベースから既存データを読み込む
include 'api/db_connect.php';
try {
    // 既存の特別日設定を取得
    $stmt_days = $pdo->query("SELECT special_date, is_open, description FROM special_days ORDER BY special_date DESC");
    $special_days = $stmt_days->fetchAll();
} catch (Exception $e) {
    die("データベースの読み込みに失敗しました: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>営業日設定</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .header-link {
            float: right; margin: 0 0 15px 10px; border: 1px solid #ccc;
            padding: 5px 10px; text-decoration: none; border-radius: 5px;
            font-size: 0.9rem; color: #333;
        }
        .header-link:hover { opacity: 0.8; }
        .settings-card {
            background: #fdfdfd; border: 1px solid #ddd; border-radius: 8px; padding: 20px;
        }
        .list-group { list-style: none; padding: 0; max-height: 400px; overflow-y: auto; border: 1px solid #eee; border-radius: 5px; }
        .list-group-item { padding: 10px 15px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; }
        .list-group-item:last-child { border-bottom: none; }
        .delete-btn {
             background: #dc3545; color: white; border: none; border-radius: 4px;
             font-size: 0.8rem; padding: 3px 8px; cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="logout.php" class="header-link">ログアウト</a>
        <a href="admin_menu.php" class="header-link">管理者メニューに戻る</a>

        <h2 style="clear: both; padding-top: 10px;">営業日設定</h2>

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
                デフォルトの定休日（火・水）を上書きします。<br>
                例: 火曜日を「臨時営業」に、木曜日を「臨時休業」に設定できます。
            </p>
            <form action="api/add_special_day.php" method="POST">
                <div style="margin-bottom: 10px;">
                    <label for="special_date">日付:</label>
                    <input type="date" id="special_date" name="special_date" required>
                </div>
                <div style="margin-bottom: 10px;">
                    <label for="is_open">状態:</label>
                    <select id="is_open" name="is_open" required>
                        <option value="1">臨時営業日 (定休日だけど開ける)</option>
                        <option value="0">臨時休業日 (営業日だけど休む)</option>
                    </select>
                </div>
                <div style="margin-bottom: 10px;">
                    <label for="description">理由 (任意):</label>
                    <input type="text" id="description" name="description" placeholder="例: 棚卸し">
                </div>
                <button type="submit" class="submit-btn">設定を追加</button>
            </form>
            <hr>
            <h5>設定済みの日付</h5>
            <ul class="list-group">
                <?php foreach ($special_days as $day): ?>
                    <li class="list-group-item">
                        <div>
                            <strong><?php echo htmlspecialchars($day['special_date']); ?></strong>:
                            <?php if ($day['is_open']): ?>
                                <span style="color: green;">臨時営業</span>
                            <?php else: ?>
                                <span style="color: red;">臨時休業</span>
                            <?php endif; ?>
                            <small style="color: #666;">(<?php echo htmlspecialchars($day['description']); ?>)</small>
                        </div>
                        <form action="api/delete_special_day.php" method="POST" onsubmit="return confirm('この設定を削除しますか？');">
                            <input type="hidden" name="special_date" value="<?php echo htmlspecialchars($day['special_date']); ?>">
                            <button type="submit" class="delete-btn">削除</button>
                        </form>
                    </li>
                <?php endforeach; ?>
                <?php if (empty($special_days)): ?>
                    <li class="list-group-item">特別な設定はありません。</li>
                <?php endif; ?>
            </ul>
        </div>
    </div> </body>
</html>