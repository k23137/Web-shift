<?php
include 'db_connect.php'; // DB接続

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // CSRFトークンの検証
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        header("Location: ../register.php?msg_error=" . urlencode("不正なリクエストです。"));
        exit;
    }
    
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $full_name = $_POST['full_name'] ?? '';
    $job_role = $_POST['job_role'] ?? 'hall';

    if (empty($username) || empty($password) || empty($full_name)) {
        header("Location: ../register.php?msg_error=" . urlencode("すべての項目を入力してください。"));
        exit;
    }

    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    try {
        // ★ is_approved はデフォルトで false (未承認) として挿入される
        $stmt = $pdo->prepare(
            "INSERT INTO public.users (username, password_hash, full_name, is_admin, job_role, is_approved) 
             VALUES (:username, :password_hash, :full_name, false, :job_role, false)"
        );
        
        $stmt->execute([
            ':username' => $username,
            ':password_hash' => $password_hash,
            ':full_name' => $full_name,
            ':job_role' => $job_role
        ]);

        header("Location: ../register.php?msg_success=" . urlencode("登録申請が完了しました。管理者の承認をお待ちください。"));
        exit;

    } catch (PDOException $e) {
        if ($e->errorInfo[1] == 1062 || (strpos($e->getMessage(), 'duplicate key value') !== false)) {
            $error_message = "そのユーザーID「" . $username . "」は既に使用されています。";
        } else {
            $error_message = "データベースエラーが発生しました。";
        }
        header("Location: ../register.php?msg_error=" . urlencode($error_message));
        exit;
    }
}
?>