<?php
include 'db_connect.php'; // DB接続

// 管理者チェック
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../admin_special_days.php?msg_error=" . urlencode("管理者権限がありません。"));
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $special_date = $_POST['special_date'] ?? null;
    $is_open = $_POST['is_open'] ?? null;

    // ★★★ ここのロジックを修正（より厳格化） ★★★
    // $is_open が "1" でも "0" でもない場合 (null, '', 'abc', etc.) はエラー
    if (empty($special_date) || ($is_open !== '1' && $is_open !== '0')) {
        header("Location: ../admin_special_days.php?msg_error=" . urlencode("日付と状態（営業または休業）を正しく選択してください。"));
        exit;
    }
    // ★★★ 修正ここまで ★★★

    $description = $_POST['description'] ?? '';

    try {
        $stmt = $pdo->prepare(
            "INSERT INTO special_days (special_date, is_open, description) 
             VALUES (:s_date, :is_open, :desc)
             ON CONFLICT (special_date) DO UPDATE SET
                is_open = EXCLUDED.is_open,
                description = EXCLUDED.description"
        );
        $stmt->bindValue(':s_date', $special_date, PDO::PARAM_STR);
        $stmt->bindValue(':is_open', $is_open === '1', PDO::PARAM_BOOL);
        $stmt->bindValue(':desc', $description, PDO::PARAM_STR);
        $stmt->execute();

        header("Location: ../admin_special_days.php?msg_success=" . urlencode($special_date . " の設定を保存しました。"));
        exit;

    } catch (Exception $e) {
        header("Location: ../admin_special_days.php?msg_error=" . urlencode("DBエラー: " . $e->getMessage()));
        exit;
    }
}
?>
