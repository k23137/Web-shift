<?php
include 'db_connect.php'; // DB接続

// ★★★ ここのロジックを修正 ★★★
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../admin_special_days.php?msg_error=" . urlencode("管理者権限がありません。"));
    exit;
}
// ★★★ 修正ここまで ★★★

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $date_to_delete = $_POST['special_date'] ?? null;

    if (!$date_to_delete) {
        header("Location: ../admin_special_days.php?msg_error=" . urlencode("削除対象の日付がありません。"));
        exit;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM special_days WHERE special_date = :s_date");
        $stmt->execute([':s_date' => $date_to_delete]);

        header("Location: ../admin_special_days.php?msg_success=" . urlencode($date_to_delete . " の設定を削除しました。"));
        exit;

    } catch (Exception $e) {
        header("Location: ../admin_special_days.php?msg_error=" . urlencode("削除エラー: " . $e->getMessage()));
        exit;
    }
}
?>