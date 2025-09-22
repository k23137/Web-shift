<?php
include 'db_connect.php'; // DB接続

// (1) 認証ガード (管理者チェック)
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Content-Type: application/json');
    echo json_encode(['error' => '管理者権限がありません。']);
    exit;
}

// (2) JavaScriptから指定された日付を取得
$start_date = $_GET['start_date'] ?? null;
if (!$start_date) {
    header('Content-Type: application/json');
    echo json_encode(['error' => '開始日を指定してください。']);
    exit;
}

$end_date = date('Y-m-d', strtotime($start_date . ' +13 days'));

try {
    // (3) データベースからデータを取得
    $stmt = $pdo->prepare(
        "SELECT 
            s.shift_date, 
            s.day_shift, 
            s.night_shift, 
            s.comment,
            COALESCE(u.full_name, u.username, 'Admin') AS display_name
         FROM public.shift_submissions s
         JOIN public.users u ON s.user_id = u.user_id
         WHERE s.shift_date BETWEEN :start_date AND :end_date
           
           -- ★★★ ここからが修正点（PostgreSQLの構文に変更） ★★★
           -- (s.day_shift = 1 OR s.night_shift = 1 ...) を
           -- (s.day_shift = true OR s.night_shift = true ...) に変更
           AND (s.day_shift = true OR s.night_shift = true OR s.comment IS NOT NULL)
           -- ★★★ 修正ここまで ★★★
           
         ORDER BY s.shift_date, u.full_name"
    );
    $stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
    $results = $stmt->fetchAll();

    // (4) JavaScriptが使いやすいようにデータを日付ごとに整理
    $shiftsByDate = [];
    foreach ($results as $row) {
        $date = $row['shift_date'];
        if (!isset($shiftsByDate[$date])) {
            $shiftsByDate[$date] = [
                'day' => [],
                'night' => []
            ];
        }
        
        $entry = [
            'name' => $row['display_name'],
            'comment' => $row['comment']
        ];

        if ($row['day_shift']) {
            $shiftsByDate[$date]['day'][] = $entry;
        }
        if ($row['night_shift']) {
            $shiftsByDate[$date]['night'][] = $entry;
        }
        
        if (!$row['day_shift'] && !$row['night_shift'] && $row['comment']) {
             $entry['name'] = $row['display_name'] . " (コメントのみ)";
             $shiftsByDate[$date]['day'][] = $entry; 
        }
    }
    
    // (5) 整理したデータをJSON形式でJavaScriptに返す
    header('Content-Type: application/json');
    echo json_encode($shiftsByDate);

} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'データ取得エラー: ' . $e->getMessage()]);
}
?>
