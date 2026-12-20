<?php

include 'db_connect.php';
include_once 'submission_period.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../login.php");
    exit;
}

$start_date = $_POST['start_date'] ?? '';
$end_date = $_POST['end_date'] ?? '';
$parsed_start_date = DateTime::createFromFormat('!Y-m-d', $start_date);
$parsed_end_date = DateTime::createFromFormat('!Y-m-d', $end_date);

if (!$parsed_start_date || $parsed_start_date->format('Y-m-d') !== $start_date
    || !$parsed_end_date || $parsed_end_date->format('Y-m-d') !== $end_date) {
    header("Location: ../admin_submission_periods.php?msg_error=" . urlencode("開始日と終了日を正しく指定してください。"));
    exit;
}

if ($parsed_end_date < $parsed_start_date) {
    header("Location: ../admin_submission_periods.php?msg_error=" . urlencode("終了日は開始日以降を指定してください。"));
    exit;
}

try {
    ensureSubmissionPeriodTable($pdo);
    $stmt = $pdo->prepare(
        "INSERT INTO public.submission_period_settings (start_date, weeks, end_date, updated_at)
         VALUES (:start_date, 3, :end_date, CURRENT_TIMESTAMP)
         ON CONFLICT (start_date) DO UPDATE SET
            weeks = 3,
            end_date = EXCLUDED.end_date,
            updated_at = CURRENT_TIMESTAMP"
    );
    $stmt->execute([
        ':start_date' => $start_date,
        ':end_date' => $end_date
    ]);

    header("Location: ../admin_submission_periods.php?msg_success=" . urlencode($start_date . " から " . $end_date . " までを提出期間に設定しました。"));
    exit;
} catch (Exception $e) {
    header("Location: ../admin_submission_periods.php?msg_error=" . urlencode("設定の保存に失敗しました: " . $e->getMessage()));
    exit;
}
