<?php
include 'db_connect.php'; // DB接続

// ★★★ ここのロジックを修正 ★★★
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../admin_users.php?msg_error=" . urlencode("管理者権限がありません。"));
    exit;
}
// ★★★ 修正ここまで ★★★

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id_to_delete = $_POST['user_id'] ?? null;

    if (!$user_id_to_delete) {
        header("Location: ../admin_users.php?msg_error=" . urlencode("削除対象のIDがありません。"));
        exit;
    }

    if ($user_id_to_delete == $_SESSION['user_id']) {
        header("Location: ../admin_users.php?msg_error=" . urlencode("自分自身を削除することはできません。"));
        exit;
    }

    try {
        $pdo->beginTransaction();
        $stmt_shifts = $pdo->prepare("DELETE FROM shift_submissions WHERE user_id = :user_id");
        $stmt_shifts->execute([':user_id' => $user_id_to_delete]);
        $stmt_user = $pdo->prepare("DELETE FROM users WHERE user_id = :user_id");
        $stmt_user->execute([':user_id' => $user_id_to_delete]);
        $pdo->commit();
        
        header("Location: ../admin_users.php?msg_success=" . urlencode("ユーザー (ID: $user_id_to_delete) を削除しました。"));
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        header("Location: ../admin_users.php?msg_error=" . urlencode("削除エラー: " . $e->getMessage()));
        exit;
    }
}
?>