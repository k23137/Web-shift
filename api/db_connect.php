<?php
// Renderの環境変数 'DATABASE_URL' から接続文字列（URL）を読み込む
$database_url = getenv('DATABASE_URL');

if (empty($database_url)) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'DATABASE_URLが設定されていません。']);
    error_log('Environment variable DATABASE_URL is not set.');
    exit;
}

try {
    $dsn = $database_url;
    $pdo = new PDO(
        $dsn,
        null, 
        null, 
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    // ★★★ デバッグのため、本当のエラーメッセージを画面に表示する ★★★
    header('Content-Type: application/json');

    // $e->getMessage() には "SQLSTATE[...]" から始まる詳細なエラーが含まれます
    $error_detail = $e->getMessage(); 

    echo json_encode(['error' => 'デバッグ情報: ' . $error_detail]);
    error_log('Database Connection Error: ' . $error_detail);
    exit;
}

// セッションを開始
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>