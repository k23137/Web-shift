<?php
// セッションを開始
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// セッション変数をすべて解除
$_SESSION = [];

// セッションクッキーを削除 (オプションですが推奨)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// セッションを破棄
session_destroy();

// ログアウト完了メッセージを付けて、ログインページにリダイレクト
header("Location: login.php?logout_success=1");
exit;
?>