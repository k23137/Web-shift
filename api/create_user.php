<?php
include 'db_connect.php'; // DB接続

// ★★★ ここのロジックを修正 ★★★
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../admin_users.php?msg_error=" . urlencode("管理者権限がありません。"));
    exit;
}
// ★★★ 修正ここまで ★★★

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $full_name = $_POST['full_name'] ?? null;
    $is_admin = isset($_POST['is_admin']) ? 1 : 0; 

    if (empty($username) || empty($password)) {
        header("Location: ../admin_users.php?msg_error=" . urlencode("ユーザーIDとパスワードは必須です。"));
        exit;
    }

    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare(
            "INSERT INTO users (username, password_hash, full_name, is_admin) 
            VALUES (:username, :password_hash, :full_name, :is_admin)"
        );
        $stmt->execute([':username' => $username, ':password_hash' => $password_hash, ':full_name' => $full_name, ':is_admin' => $is_admin]);

        header("Location: ../admin_users.php?msg_success=" . urlencode("ユーザー「".$username."」を登録しました。"));
        exit;

    } catch (PDOException $e) {
        $error_message = $e->getMessage();
        if ($e->errorInfo[1] == 1062) {
            $error_message = "そのユーザーID「" . $username . "」は既に使用されています。";
        }
        header("Location: ../admin_users.php?msg_error=" . urlencode($error_message));
        exit;
    }
} else {
    header("Location: ../admin_users.php");
    exit;
}
?>