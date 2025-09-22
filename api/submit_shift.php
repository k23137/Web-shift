<?php
include 'db_connect.php'; // DB接続 (セッションも開始されます)

// (1) 認証ガード (API)
// ログインしていないユーザーからのリクエストは拒否
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => '認証されていません。再度ログインしてください。']);
    exit;
}

// (2) セッションからユーザーIDを取得
$user_id = $_SESSION['user_id'];

// (3) JavaScriptから送信されたJSONデータを取得
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    header('Content-Type: application/json');
    echo json_encode(['error' => '無効なデータです。']);
    exit;
}

// (4) データベース処理 (トランザクション開始)
$pdo->beginTransaction();
try {
    // データを1行ずつ処理 (14日分ループ)
    
    // ★★★ ここからが修正点（PostgreSQLの構文に変更） ★★★
    // MySQL: ON DUPLICATE KEY UPDATE ...
    // PostgreSQL: ON CONFLICT (unique_key_columns) DO UPDATE SET ...
    $stmt = $pdo->prepare(
        "INSERT INTO public.shift_submissions (user_id, shift_date, day_shift, night_shift, comment) 
         VALUES (:user_id, :shift_date, :day_shift, :night_shift, :comment)
         ON CONFLICT (user_id, shift_date) DO UPDATE SET 
            day_shift = EXCLUDED.day_shift, 
            night_shift = EXCLUDED.night_shift, 
            comment = EXCLUDED.comment"
    );
    // ★★★ 修正ここまで ★★★

    foreach ($data as $submission) {
        $stmt->execute([
            ':user_id' => $user_id,
            ':shift_date' => $submission['date'],
            ':day_shift' => $submission['day_shift'] ? 1 : 0,
            ':night_shift' => $submission['night_shift'] ? 1 : 0,
            ':comment' => $submission['comment'] ?: null
        ]);
    }

    // (5) 全て成功したらコミット（変更を確定）
    $pdo->commit();
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    // (6) エラーが発生したらロールバック（変更を取消）
    $pdo->rollBack();
    header('Content-Type: application/json');
    
    // ★デバッグ用に詳細なエラーを返すようにしておきます
    echo json_encode(['error' => 'データベース保存エラー: ' . $e->getMessage()]);
}
?>
