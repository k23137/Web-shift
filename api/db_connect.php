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
    // ★★★ 接続形式を元に戻す ★★★
    // parse_url() を使わずに、DATABASE_URLをそのままDSNとして使用
    // （Dockerfileでドライバがインストールされた今、これが動くはずです）
    $dsn = $database_url;
    
    // PDO (PHP Data Objects) を使った接続
    // DSN(URL)にユーザー名とパスワードが含まれているため、第2・第3引数は null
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
    // デバッグのため、本当のエラーメッセージを画面に表示する
    header('Content-Type: application/json');
    $error_detail = $e->getMessage(); 
    echo json_encode(['error' => 'デバッグ情報: ' . $error_detail]);
    error_log('Database Connection Error: ' . $e->getMessage());
    exit;
}

// セッションを開始
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>