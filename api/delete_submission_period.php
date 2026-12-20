<?php

include 'db_connect.php';
include_once 'submission_period.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../login.php");
    exit;
}

$start_date = $_POST['start_date'] ?? '';
$parsed_date = DateTime::createFromFormat('!Y-m-d', $start_date);

if (!$parsed_date || $parsed_date->format('Y-m-d') !== $start_date) {
    header("Location: ../admin_submission_periods.php?msg_error=" . urlencode("開始日を正しく指定してください。"));
    exit;
}

try {
    ensureSubmissionPeriodTable($pdo);
    $stmt = $pdo->prepare(
        "DELETE FROM public.submission_period_settings WHERE start_date = :start_date"
    );
    $stmt->execute([':start_date' => $start_date]);

    header("Location: ../admin_submission_periods.php?msg_success=" . urlencode($start_date . " からの提出期間を通常の2週間に戻しました。"));
    exit;
} catch (Exception $e) {
    header("Location: ../admin_submission_periods.php?msg_error=" . urlencode("設定の削除に失敗しました: " . $e->getMessage()));
    exit;
}

