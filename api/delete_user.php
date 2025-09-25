<?php
include 'db_connect.php'; // DB接続

// (1) 認証ガード (管理者チェック)
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../admin_users.php?msg_error=" . urlencode("管理者権限がありません。"));
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id_to_delete = $_POST['user_id'] ?? null;

    if (!$user_id_to_delete) {
        header("Location: ../admin_users.php?msg_error=" . urlencode("削除対象のIDがありません。"));
        exit;
    }
    
    // ★★★ ここからが追加箇所 ★★★
    // user_id = 2 のユーザーは削除できないようにする
    if ($user_id_to_delete == 2) {
        header("Location: ../admin_users.php?msg_error=" . urlencode("このユーザー (ID: 2) は保護されているため削除できません。"));
        exit;
    }
    // ★★★ 追加ここまで ★★★

    // 自分自身は削除できないようにする
    if ($user_id_to_delete == $_SESSION['user_id']) {
        header("Location: ../admin_users.php?msg_error=" . urlencode("自分自身を削除することはできません。"));
        exit;
    }

    try {
        $pdo->beginTransaction();
        
        // 関連するシフトデータを先に削除
        $stmt_shifts = $pdo->prepare("DELETE FROM public.shift_submissions WHERE user_id = :user_id");
        $stmt_shifts->execute([':user_id' => $user_id_to_delete]);
        
        // ユーザーを削除
        $stmt_user = $pdo->prepare("DELETE FROM public.users WHERE user_id = :user_id");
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