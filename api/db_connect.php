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
    // ★ ドライバを 'pgsql:' に、DSN（接続情報）を $database_url そのものに変更
    $dsn = $database_url;
    
    // PDO (PHP Data Objects) を使った接続
    // DSN(URL)にユーザー名とパスワードが含まれているため、第2・第3引数は null にします
    $pdo = new PDO(
        $dsn,
        null, // ユーザー名 (URLに含まれる)
        null, // パスワード (URLに含まれる)
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'データベース接続に失敗しました。管理者に連絡してください。']);
    error_log('Database Connection Error: ' . $e->getMessage());
    exit;
}

// セッションを開始
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>