<?php
include 'db_connect.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../admin_shift_list.php");
    exit;
}

$userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$shiftDate = $_POST['shift_date'] ?? '';
$shiftType = $_POST['shift_type'] ?? '';

if (!$userId || !preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $shiftDate) || !in_array($shiftType, ['day', 'night'], true)) {
    header("Location: ../admin_shift_list.php?msg_error=" . urlencode("スタッフ、日付、時間帯を正しく選択してください。"));
    exit;
}

$column = $shiftType === 'day' ? 'day_shift' : 'night_shift';
$typeLabel = $shiftType === 'day' ? '昼' : '夜';

try {
    $userStmt = $pdo->prepare("SELECT COALESCE(full_name, username) AS display_name FROM public.users WHERE user_id = :user_id");
    $userStmt->execute([':user_id' => $userId]);
    $user = $userStmt->fetch();

    if (!$user) {
        throw new Exception("指定されたスタッフが見つかりません。");
    }

    $stmt = $pdo->prepare(
        "INSERT INTO public.shift_submissions (user_id, shift_date, day_shift, night_shift, comment)
         VALUES (:user_id, :shift_date, " . ($shiftType === 'day' ? 'true, false' : 'false, true') . ", NULL)
         ON CONFLICT (user_id, shift_date) DO UPDATE SET
            {$column} = true"
    );
    $stmt->execute([
        ':user_id' => $userId,
        ':shift_date' => $shiftDate
    ]);

    $message = $user['display_name'] . "さんの " . $shiftDate . "（" . $typeLabel . "）を追加しました。";
    header("Location: ../admin_shift_list.php?start_date=" . urlencode($shiftDate) . "&msg_success=" . urlencode($message));
    exit;
} catch (Exception $e) {
    header("Location: ../admin_shift_list.php?start_date=" . urlencode($shiftDate) . "&msg_error=" . urlencode($e->getMessage()));
    exit;
}
