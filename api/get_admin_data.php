<?php
include 'db_connect.php'; // DB接続
include_once 'submission_period.php';

// 認証ガード... (省略)
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Content-Type: application/json');
    echo json_encode(['error' => '権限がありません']);
    exit;
}

$start_date = $_GET['start_date'] ?? null;
if (!$start_date) {
    echo json_encode(['error' => '開始日がありません']);
    exit;
}

$submission_weeks = getSubmissionWeeks($pdo, $start_date);
$add_days = ($submission_weeks * 7) - 1;
$end_date = date('Y-m-d', strtotime($start_date . " +$add_days days"));

try {
    // ★★★ job_role も取得するようSQLを変更 ★★★
    $stmt = $pdo->prepare(
        "SELECT 
            s.shift_date, 
            s.day_shift, 
            s.night_shift, 
            s.comment,
            COALESCE(u.full_name, u.username, 'Admin') AS display_name,
            u.job_role -- この行を追加
         FROM public.shift_submissions s
         JOIN public.users u ON s.user_id = u.user_id
         WHERE s.shift_date BETWEEN :start_date AND :end_date
           AND (s.day_shift = true OR s.night_shift = true OR (s.comment IS NOT NULL AND s.comment != ''))
         ORDER BY s.shift_date, u.full_name"
    );
    $stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
    $results = $stmt->fetchAll();

    // JavaScriptが使いやすいようにデータを日付ごとに整理
    $shiftsByDate = [];
    foreach ($results as $row) {
        $date = $row['shift_date'];
        if (!isset($shiftsByDate[$date])) {
            $shiftsByDate[$date] = [
                'day' => [],
                'night' => [],
                'comment_only' => []
            ];
        }
        
        $entry = [
            'name' => $row['display_name'],
            'comment' => $row['comment'],
            'role' => $row['job_role'] // ★ 役割情報を追加 ★
        ];

        // ... 以下、day/night/comment_only への振り分け処理 (変更なし)
        $addedToShift = false;
        if ($row['day_shift']) {
            $shiftsByDate[$date]['day'][] = $entry;
            $addedToShift = true;
        }
        if ($row['night_shift']) {
            $shiftsByDate[$date]['night'][] = $entry;
            $addedToShift = true;
        }
        if (!$addedToShift && !empty($row['comment'])) {
             $entry['name'] = $row['display_name'] . " (コメント)";
             $shiftsByDate[$date]['day'][] = $entry; 
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode($shiftsByDate);

} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'データ取得エラー: ' . $e->getMessage()]);
}
?>