<?php
include 'db_connect.php'; // DB接続 (セッションも開始されます)

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        header("Location: ../login.php?login_error=" . urlencode("IDとパスワードを入力してください。"));
        exit;
    }

    try {
        // (1) ユーザーをIDで検索
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        // (2) ユーザーが見つかり、かつパスワードが一致するか検証
        // password_verify() は、暗号化されたハッシュと平文のパスワードを比較します
        if ($user && password_verify($password, $user['password_hash'])) {
            
            // (3) ログイン成功：セッション情報を保存
            session_regenerate_id(true); // セキュリティ対策
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['is_admin'] = $user['is_admin'];

            // (4) シフト表ページ (index.php) にリダイレクト
            header("Location: ../index.php");
            exit;

        } else {
            // (5) ログイン失敗 (ID間違い、またはパスワード間違い)
            header("Location: ../login.php?login_error=" . urlencode("ユーザーIDまたはパスワードが間違っています。"));
            exit;
        }

    } catch (PDOException $e) {
        header("Location: ../login.php?login_error=" . urlencode("データベースエラーが発生しました。"));
        exit;
    }
} else {
    // POST以外のアクセスは拒否
    header("Location: ../login.php");
    exit;
}
?>