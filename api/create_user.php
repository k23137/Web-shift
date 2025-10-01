<?php
include 'db_connect.php'; // DB接続

// (CSRF対策のコードはすでに入っていると仮定)

// (1) 認証ガード (管理者チェック)
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../admin_users.php?msg_error=" . urlencode("管理者権限がありません。"));
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // (2) データを取得
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $full_name = $_POST['full_name'] ?? null;
    $is_admin = isset($_POST['is_admin']) ? 1 : 0; 
    
    // ★★★ job_role を取得 ★★★
    $job_role = $_POST['job_role'] ?? 'hall'; // デフォルトは 'hall'
    if (!in_array($job_role, ['hall', 'washer'])) {
        $job_role = 'hall'; // 不正な値の場合は 'hall' にフォールバック
    }
    // ★★★ ここまで追加 ★★★

    // (3) バリデーション
    if (empty($username) || empty($password)) {
        header("Location: ../admin_users.php?msg_error=" . urlencode("ユーザーIDとパスワードは必須です。"));
        exit;
    }

    // (4) パスワードをハッシュ化
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // (5) データベースに挿入
    try {
        // ★★★ job_role を挿入するようSQLを変更 ★★★
        $stmt = $pdo->prepare(
            "INSERT INTO public.users (username, password_hash, full_name, is_admin, job_role) 
             VALUES (:username, :password_hash, :full_name, :is_admin, :job_role)"
        );
        
        $stmt->execute([
            ':username' => $username,
            ':password_hash' => $password_hash,
            ':full_name' => $full_name,
            ':is_admin' => $is_admin,
            ':job_role' => $job_role // ★ パラメータを追加 ★
        ]);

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
}
?>