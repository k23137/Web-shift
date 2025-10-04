<?php
// (1) セッションと認証ガード (管理者専用)
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: login.php");
    exit;
}

// (2) データベースから未承認ユーザーのリストを取得
include 'api/db_connect.php';
try {
    $stmt = $pdo->query("SELECT user_id, username, full_name, job_role FROM public.users WHERE is_approved = false ORDER BY user_id");
    $pending_users = $stmt->fetchAll();
} catch (Exception $e) {
    die("データベースの読み込みに失敗しました: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>登録申請の承認</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .header-link { float: right; margin: 0 0 15px 10px; /* ... */ }
        .list-group { list-style: none; padding: 0; }
        .list-group-item { padding: 15px; border: 1px solid #ddd; border-radius: 5px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }
        .approve-btn { background-color: #28a745; color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer; }
        .reject-btn { background-color: #dc3545; color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer; margin-left: 5px;}
    </style>
</head>
<body class="admin-page">
    <div class="container">
        <a href="logout.php" class="header-link">ログアウト</a>
        <a href="admin_menu.php" class="header-link">管理者メニューに戻る</a>
        
        <h2 style="clear: both; padding-top: 10px;">登録申請の承認</h2>

        <?php if (isset($_GET['msg_success'])): ?>
            <p style="color: green; font-weight: bold; background: #d4edda; padding: 10px; border-radius: 5px;">
                <?php echo htmlspecialchars($_GET['msg_success']); ?>
            </p>
        <?php elseif (isset($_GET['msg_error'])): ?>
            <p style="color: red; font-weight: bold; background: #f8d7da; padding: 10px; border-radius: 5px;">
                エラー: <?php echo htmlspecialchars($_GET['msg_error']); ?>
            </p>
        <?php endif; ?>

        <ul class="list-group">
            <?php if (empty($pending_users)): ?>
                <li class="list-group-item">現在、承認待ちの申請はありません。</li>
            <?php else: ?>
                <?php foreach ($pending_users as $user): ?>
                    <li class="list-group-item">
                        <div>
                            <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>
                            (ID: <?php echo htmlspecialchars($user['username']); ?>)
                            - 役割: <?php echo htmlspecialchars($user['job_role'] == 'hall' ? 'ホール' : '洗い場'); ?>
                        </div>
                        <div>
                            <form action="api/approve_user.php" method="POST" style="display: inline;">
                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                <button type="submit" class="approve-btn">承認</button>
                            </form>
                            <form action="api/reject_user.php" method="POST" style="display: inline;" onsubmit="return confirm('本当にこの申請を却下しますか？');">
                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                <button type="submit" class="reject-btn">却下</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            <?php endif; ?>
        </ul>
    </div>
</body>
</html>