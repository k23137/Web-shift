<?php
include 'db_connect.php'; // DB接続
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin'] != 1) { exit('権限がありません'); }

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['user_id'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM public.users WHERE user_id = :user_id AND is_approved = false");
        $stmt->execute([':user_id' => $_POST['user_id']]);
        header("Location: ../admin_approvals.php?msg_success=" . urlencode("申請を却下しました。"));
    } catch (Exception $e) {
        header("Location: ../admin_approvals.php?msg_error=" . urlencode("却下処理中にエラーが発生しました。"));
    }
}
?>