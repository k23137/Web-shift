<?php
include 'db_connect.php'; // DB接続
include_once 'special_day_settings.php';

// 管理者チェック
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../admin_special_days.php?msg_error=" . urlencode("管理者権限がありません。"));
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $special_date = $_POST['special_date'] ?? null;
    $status = $_POST['status'] ?? null;

    $allowed_statuses = ['open_all', 'open_day', 'open_night', 'closed'];
    if (empty($special_date) || !in_array($status, $allowed_statuses, true)) {
        header("Location: ../admin_special_days.php?msg_error=" . urlencode("日付と営業状態を正しく選択してください。"));
        exit;
    }

    $is_open = $status !== 'closed';
    $opening_period = [
        'open_all' => 'all',
        'open_day' => 'day',
        'open_night' => 'night',
        'closed' => 'all'
    ][$status];

    $description = $_POST['description'] ?? '';

    try {
        ensureSpecialDayOpeningPeriod($pdo);
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "INSERT INTO special_days (special_date, is_open, opening_period, description)
             VALUES (:s_date, :is_open, :opening_period, :desc)
             ON CONFLICT (special_date) DO UPDATE SET
                is_open = EXCLUDED.is_open,
                opening_period = EXCLUDED.opening_period,
                description = EXCLUDED.description"
        );
        $stmt->bindValue(':s_date', $special_date, PDO::PARAM_STR);
        $stmt->bindValue(':is_open', $is_open, PDO::PARAM_BOOL);
        $stmt->bindValue(':opening_period', $opening_period, PDO::PARAM_STR);
        $stmt->bindValue(':desc', $description, PDO::PARAM_STR);
        $stmt->execute();

        // 設定変更前に提出済みの対象外シフトも解除する
        if ($status === 'open_day') {
            $clear = $pdo->prepare("UPDATE public.shift_submissions SET night_shift = false WHERE shift_date = :s_date");
            $clear->execute([':s_date' => $special_date]);
        } elseif ($status === 'open_night') {
            $clear = $pdo->prepare("UPDATE public.shift_submissions SET day_shift = false WHERE shift_date = :s_date");
            $clear->execute([':s_date' => $special_date]);
        } elseif ($status === 'closed') {
            $clear = $pdo->prepare("UPDATE public.shift_submissions SET day_shift = false, night_shift = false WHERE shift_date = :s_date");
            $clear->execute([':s_date' => $special_date]);
        }

        $pdo->commit();

        header("Location: ../admin_special_days.php?msg_success=" . urlencode($special_date . " の設定を保存しました。"));
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        header("Location: ../admin_special_days.php?msg_error=" . urlencode("DBエラー: " . $e->getMessage()));
        exit;
    }
}
?>
