<?php
include 'db_connect.php'; // DB接続
include_once 'submission_period.php';

// (1) 認証ガード
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => '認証されていません。']);
    exit;
}

// (2) JavaScriptから指定された日付を取得
$start_date = $_GET['start_date'] ?? null;
if (!$start_date) {
    header('Content-Type: application/json');
    echo json_encode(['error' => '開始日を指定してください。']);
    exit;
}

$submission_weeks = getSubmissionWeeks($pdo, $start_date);
$add_days = ($submission_weeks * 7) - 1;
$end_date = date('Y-m-d', strtotime($start_date . " +$add_days days"));

$user_id = $_SESSION['user_id']; // ★セッションから自分のIDを取得

try {
    // (3) データベースから自分のシフトデータのみを取得
    $stmt = $pdo->prepare(
        "SELECT shift_date, day_shift, night_shift, comment
         FROM public.shift_submissions
         WHERE user_id = :user_id AND shift_date BETWEEN :start_date AND :end_date
         ORDER BY shift_date"
    );
    $stmt->execute([
        ':user_id' => $user_id,
        ':start_date' => $start_date,
        ':end_date' => $end_date
    ]);
    $results = $stmt->fetchAll();

    // (4) JavaScriptが使いやすいように { "YYYY-MM-DD": { ... } } の形式に変換
    $shiftsByDate = [];
    foreach ($results as $row) {
        $shiftsByDate[$row['shift_date']] = [
            'day' => (bool)$row['day_shift'],
            'night' => (bool)$row['night_shift'],
            'comment' => $row['comment']
        ];
    }
    
    header('Content-Type: application/json');
    echo json_encode($shiftsByDate);

} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'データ取得エラー: ' . $e->getMessage()]);
}
?>