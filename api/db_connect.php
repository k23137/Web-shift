<?php
// Renderの環境変数 'DATABASE_URL' から接続文字列（URL）を読み込む
$database_url = getenv('DATABASE_URL');

if (empty($database_url)) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'DATABASE_URLが設定されていません。']);
    error_log('Environment variable DATABASE_URL is not set.');
    exit;
}

// ★★★ ここからが修正点（`gethostbyname` を削除） ★★★

// DATABASE_URL (postgresql://user:pass@host:port/db?sslmode=require) をPHPのPDOが理解できる形式に変換
try {
    // 1. URLをパース（分解）する
    $db_parts = parse_url($database_url);

    if ($db_parts === false) {
        throw new Exception("DATABASE_URL の形式が正しくありません。");
    }

    // 2. 必要な情報を取り出す
    $db_host = $db_parts['host'];
    $db_port = $db_parts['port'];
    $db_name = ltrim($db_parts['path'], '/'); // 先頭の '/' を削除
    $db_user = $db_parts['user'];
    $db_pass = $db_parts['pass'];

    // 3. SSL設定もURLから取得する
    parse_str($db_parts['query'] ?? '', $query_parts);
    $sslmode = $query_parts['sslmode'] ?? 'disable';

    // 4. PHPのPDOが要求する 'pgsql:' 形式のDSNを組み立てる
    // （host= にホスト名をそのまま使う。DockerfileがIPv4を優先してくれます）
    $dsn = "pgsql:host=$db_host;port=$db_port;dbname=$db_name;sslmode=$sslmode";

} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'DATABASE_URLの解析に失敗しました: ' . $e->getMessage()]);
    exit;
}

// ★★★ 修正ここまで ★★★


try {
    // 組み立てた DSN と、ユーザー名・パスワードを個別に渡す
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
    // デバッグのため、本当のエラーメッセージを画面に表示する
    header('Content-Type: application/json');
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
