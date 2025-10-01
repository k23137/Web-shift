<?php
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
    // ★ job_role も取得する
    $stmt_users = $pdo->query("SELECT user_id, username, full_name, is_admin, job_role FROM public.users ORDER BY user_id");
    $users = $stmt_users->fetchAll();
} catch (Exception $e) {
    die("データベースの読み込みに失敗しました: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ユーザー管理</title>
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
<body class="admin-page">
    <div class="container">
        <a href="logout.php" class="header-link">ログアウト</a>
        <a href="admin_menu.php" class="header-link">管理者メニューに戻る</a>
        
        <h2 style="clear: both; padding-top: 10px;">ユーザー管理</h2>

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
            <h4>新規ユーザー登録</h4>
            <form action="api/create_user.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

                <div style="margin-bottom: 10px;">
                    <label for="username" style="display:inline-block; width:100px;">ユーザーID:</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div style="margin-bottom: 10px;">
                    <label for="password" style="display:inline-block; width:100px;">パスワード:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div style="margin-bottom: 10px;">
                    <label for="full_name" style="display:inline-block; width:100px;">氏名:</label>
                    <input type="text" id="full_name" name="full_name">
                </div>
                
                <div style="margin-bottom: 10px;">
                    <label for="job_role" style="display:inline-block; width:100px;">役割:</label>
                    <select id="job_role" name="job_role" required>
                        <option value="hall">ホール</option>
                        <option value="washer">洗い場</option>
                    </select>
                </div>
                <div style="margin-bottom: 15px; padding-left: 105px;">
                    <input type="checkbox" id="is_admin" name="is_admin" value="1">
                    <label for="is_admin">管理者として登録する</label>
                </div>
                <button type="submit" class="submit-btn" style="margin-left: 105px;">ユーザーを登録</button>
            </form>
            <hr>
            <h5>登録済みユーザー</h5>
            <ul class="list-group">
                <?php foreach ($users as $user): ?>
                    <li class="list-group-item">
                        <div>
                            <strong><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></strong>
                            (ID: <?php echo htmlspecialchars($user['username']); ?>)
                            
                            <?php if ($user['job_role'] == 'hall'): ?>
                                <span style="color: #007bff; font-weight: bold;">[ホール]</span>
                            <?php elseif ($user['job_role'] == 'washer'): ?>
                                <span style="color: #28a745; font-weight: bold;">[洗い場]</span>
                            <?php endif; ?>
                            <?php if ($user['is_admin']): ?>
                                <span style="color: #dc3545; font-weight: bold;">[管理者]</span>
                            <?php endif; ?>
                        </div>
                        
                        <?php 
                        // 自分自身 と user_id = 2 ではない場合のみ、削除ボタンを表示
                        if ($user['user_id'] != $_SESSION['user_id'] && $user['user_id'] != 2): 
                        ?>
                            <form action="api/delete_user.php" method="POST" onsubmit="return confirm('本当にこのユーザーを削除しますか？関連するシフトデータも消えます。');">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                <button type="submit" class="delete-btn">削除</button>
                            </form>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</body>
</html>