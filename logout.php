<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
// 既にログインしている場合は、index.phpにリダイレクト
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ログイン - Webシフト管理</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .login-container {
            width: 100%; max-width: 400px; margin: 50px auto; padding: 30px;
            background-color: #ffffff; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2 style="text-align: center; margin-bottom: 20px;">ログイン</h2>

        <?php if (isset($_GET['login_error'])): ?>
            <p style="color: red; font-weight: bold; text-align: center;">
                <?php echo htmlspecialchars($_GET['login_error']); ?>
            </p>
        <?php endif; ?>
        <?php if (isset($_GET['logout_success'])): ?>
            <p style="color: green; font-weight: bold; text-align: center;">
                ログアウトしました。
            </p>
        <?php endif; ?>

        <form action="api/auth.php" method="POST">
            <div style="margin-bottom: 15px;">
                <label for="username">ユーザーID:</label>
                <input type="text" id="username" name="username" required style="width: 100%; padding: 8px; box-sizing: border-box;">
            </div>
            <div style="margin-bottom: 20px;">
                <label for="password">パスワード:</label>
                <input type="password" id="password" name="password" required style="width: 100%; padding: 8px; box-sizing: border-box;">
            </div>
            <button type="submit" class="submit-btn" style="width: 100%;">ログイン</button>
        </form>
        
        <div style="text-align: center; margin-top: 20px; border-top: 1px solid #eee; padding-top: 20px;">
            <a href="register.php" style="text-decoration: none; color: #007bff;">新規登録はこちら</a>
        </div>
        </div>
</body>
</html>