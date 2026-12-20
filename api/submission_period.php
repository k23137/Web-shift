<?php

/**
 * 臨時の提出終了日をシフト開始日ごとに保存します。
 * 設定がない開始日は、従来どおり14日間として扱います。
 */
function ensureSubmissionPeriodTable(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS public.submission_period_settings (
            start_date DATE PRIMARY KEY,
            weeks SMALLINT NOT NULL DEFAULT 3 CHECK (weeks IN (2, 3)),
            end_date DATE,
            updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
        )"
    );

    // 旧テーブルにはend_dateがないため、既存環境でも自動的に追加する
    $pdo->exec(
        "ALTER TABLE public.submission_period_settings
         ADD COLUMN IF NOT EXISTS end_date DATE"
    );
}

function calculateSubmissionEndDate(string $startDate, int $weeks): string
{
    $start = new DateTimeImmutable($startDate);
    return $start->modify('+' . (($weeks * 7) - 1) . ' days')->format('Y-m-d');
}

function getSubmissionEndDate(PDO $pdo, string $startDate): string
{
    ensureSubmissionPeriodTable($pdo);

    $stmt = $pdo->prepare(
        "SELECT end_date, weeks
         FROM public.submission_period_settings
         WHERE start_date = :start_date"
    );
    $stmt->execute([':start_date' => $startDate]);
    $setting = $stmt->fetch();

    if ($setting === false) {
        return calculateSubmissionEndDate($startDate, 2);
    }

    if (!empty($setting['end_date'])) {
        return $setting['end_date'];
    }

    return calculateSubmissionEndDate($startDate, (int)$setting['weeks']);
}

function getSubmissionPeriodMap(PDO $pdo): array
{
    ensureSubmissionPeriodTable($pdo);

    $stmt = $pdo->query(
        "SELECT start_date, end_date, weeks
         FROM public.submission_period_settings
         ORDER BY start_date"
    );

    $periods = [];
    foreach ($stmt->fetchAll() as $row) {
        $periods[$row['start_date']] = !empty($row['end_date'])
            ? $row['end_date']
            : calculateSubmissionEndDate($row['start_date'], (int)$row['weeks']);
    }

    return $periods;
}
