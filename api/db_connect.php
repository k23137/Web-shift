<?php
// Renderの「Environment Variables」（環境変数）から接続情報を読み込む
$db_host = getenv('DB_HOST');
$db_port = getenv('DB_PORT');
$db_name = getenv('DB_NAME');
$db_user = getenv('DB_USER');
$db_pass = getenv('DB_PASS');

// ★ ドライバを 'mysql:' から 'pgsql:' に変更 ★
$dsn = "pgsql:host=$db_host;port=$db_port;dbname=$db_name";

try {
    // PDO (PHP Data Objects) を使った接続
    $pdo = new PDO(
        $dsn,
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    // 接続エラー
    header('Content-Type: application/json');
    // Render上でエラーの詳細を表示するとセキュリティリスクがあるため、メッセージを一般化
    echo json_encode(['error' => 'データベース接続に失敗しました。管理者に連絡してください。']);
    // Log the detailed error (Render can show logs)
    error_log('Database Connection Error: ' . $e->getMessage());
    exit;
}

// セッションを開始
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>