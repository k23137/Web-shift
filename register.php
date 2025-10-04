<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
// CSRFトークンを生成
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>新規ユーザー登録申請</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container" style="max-width: 500px;">
        <h2>新規ユーザー登録申請</h2>
        
        <?php if (isset($_GET['msg_success'])): ?>
            <p style="color: green; font-weight: bold; background: #d4edda; padding: 10px; border-radius: 5px;">
                <?php echo htmlspecialchars($_GET['msg_success']); ?>
            </p>
            <a href="login.php">ログイン画面に戻る</a>
        <?php else: ?>
            <?php if (isset($_GET['msg_error'])): ?>
            <p style="color: red; font-weight: bold; background: #f8d7da; padding: 10px; border-radius: 5px;">
                エラー: <?php echo htmlspecialchars($_GET['msg_error']); ?>
            </p>
            <?php endif; ?>

            <form action="api/request_registration.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                
                <div style="margin-bottom: 10px;">
                    <label for="username">ユーザーID (ログイン用):</label>
                    <input type="text" id="username" name="username" required style="width: 100%; padding: 8px; box-sizing: border-box;">
                </div>
                <div style="margin-bottom: 10px;">
                    <label for="password">パスワード:</label>
                    <input type="password" id="password" name="password" required style="width: 100%; padding: 8px; box-sizing: border-box;">
                </div>
                <div style="margin-bottom: 10px;">
                    <label for="full_name">氏名 (シフト表に表示されます):</label>
                    <input type="text" id="full_name" name="full_name" required style="width: 100%; padding: 8px; box-sizing: border-box;">
                </div>
                <div style="margin-bottom: 15px;">
                    <label for="job_role">主な役割:</label>
                    <select id="job_role" name="job_role" required style="width: 100%; padding: 8px; box-sizing: border-box;">
                        <option value="hall">ホール</option>
                        <option value="washer">洗い場</option>
                    </select>
                </div>
                <button type="submit" class="submit-btn">登録（申請）する</button>
            </form>
            <p style="margin-top: 20px; text-align: center;"><a href="login.php">ログイン画面に戻る</a></p>
        <?php endif; ?>
    </div>
</body>
</html>