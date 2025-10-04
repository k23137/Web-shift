<?php
include 'db_connect.php'; // DB接続

// ★★★ ここの「if」文を修正 ★★★
// (!$_SESSION['is_admin'] != 1) という間違いを修正
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../admin_approvals.php?msg_error=" . urlencode("管理者権限がありません。"));
    exit;
}
// ★★★ 修正ここまで ★★★

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['user_id'])) {
    try {
        $stmt = $pdo->prepare("UPDATE public.users SET is_approved = true WHERE user_id = :user_id");
        $stmt->execute([':user_id' => $_POST['user_id']]);
        header("Location: ../admin_approvals.php?msg_success=" . urlencode("ユーザーを承認しました。"));
    } catch (Exception $e) {
        header("Location: ../admin_approvals.php?msg_error=" . urlencode("承認処理中にエラーが発生しました。"));
    }
}
?>