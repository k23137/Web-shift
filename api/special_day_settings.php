<?php

/**
 * 既存のspecial_daysテーブルに、営業する時間帯の列を追加します。
 * 既存データは従来どおり「終日営業」として扱います。
 */
function ensureSpecialDayOpeningPeriod(PDO $pdo): void
{
    $pdo->exec(
        "ALTER TABLE public.special_days
         ADD COLUMN IF NOT EXISTS opening_period VARCHAR(10) NOT NULL DEFAULT 'all'"
    );

    $pdo->exec(
        "UPDATE public.special_days
         SET opening_period = 'all'
         WHERE opening_period IS NULL
            OR opening_period NOT IN ('all', 'day', 'night')"
    );
}

function getSpecialDaysMap(PDO $pdo): array
{
    ensureSpecialDayOpeningPeriod($pdo);

    $stmt = $pdo->query(
        "SELECT special_date, is_open, opening_period
         FROM public.special_days"
    );

    $specialDays = [];
    foreach ($stmt->fetchAll() as $day) {
        $isOpen = filter_var($day['is_open'], FILTER_VALIDATE_BOOLEAN);
        $openingPeriod = in_array($day['opening_period'], ['all', 'day', 'night'], true)
            ? $day['opening_period']
            : 'all';

        $specialDays[$day['special_date']] = [
            'is_open' => $isOpen,
            'opening_period' => $isOpen ? $openingPeriod : 'closed'
        ];
    }

    return $specialDays;
}
