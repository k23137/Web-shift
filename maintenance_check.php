<?php
// Renderの環境変数 'MAINTENANCE_MODE' をチェック
if (getenv('MAINTENANCE_MODE') === 'true') {
    // 503 Service Unavailable ヘッダーを送信（検索エンジンにメンテナンス中だと伝えるため）
    header('HTTP/1.1 503 Service Unavailable');
    header('Retry-After: 3600'); // 1時間後に再試行するよう伝える

    // メンテナンスページを読み込んで、スクリプトを終了
    include __DIR__ . '/maintenance.php';
    exit();
}
?>