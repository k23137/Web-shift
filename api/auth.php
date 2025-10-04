<?php
include 'db_connect.php'; // DB接続

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        header("Location: ../login.php?login_error=" . urlencode("IDとパスワードを入力してください。"));
        exit;
    }

    try {
        // ★★★ is_approved = true の条件を追加 ★★★
        $stmt = $pdo->prepare("SELECT * FROM public.users WHERE username = :username AND is_approved = true");
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['is_admin'] = $user['is_admin'];

            header("Location: ../index.php");
            exit;

        } else {
            // ログイン失敗メッセージは具体的すぎない方が安全
            header("Location: ../login.php?login_error=" . urlencode("ユーザーIDまたはパスワードが間違っているか、アカウントが承認されていません。"));
            exit;
        }

    } catch (PDOException $e) {
        header("Location: ../login.php?login_error=" . urlencode("データベースエラーが発生しました。"));
        exit;
    }
}
?>