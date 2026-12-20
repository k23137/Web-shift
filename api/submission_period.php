<?php

/**
 * 3週間提出を設定したシフト開始日を保存するテーブルを用意します。
 * 設定がない開始日は、従来どおり2週間として扱います。
 */
function ensureSubmissionPeriodTable(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS public.submission_period_settings (
            start_date DATE PRIMARY KEY,
            weeks SMALLINT NOT NULL DEFAULT 3 CHECK (weeks IN (2, 3)),
            updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
        )"
    );
}

function getSubmissionWeeks(PDO $pdo, string $startDate): int
{
    ensureSubmissionPeriodTable($pdo);

    $stmt = $pdo->prepare(
        "SELECT weeks
         FROM public.submission_period_settings
         WHERE start_date = :start_date"
    );
    $stmt->execute([':start_date' => $startDate]);
    $weeks = $stmt->fetchColumn();

    return $weeks === false ? 2 : (int)$weeks;
}

function getSubmissionPeriodMap(PDO $pdo): array
{
    ensureSubmissionPeriodTable($pdo);

    $stmt = $pdo->query(
        "SELECT start_date, weeks
         FROM public.submission_period_settings
         ORDER BY start_date"
    );

    $periods = [];
    foreach ($stmt->fetchAll() as $row) {
        $periods[$row['start_date']] = (int)$row['weeks'];
    }

    return $periods;
}

