<?php

declare(strict_types=1);

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function clean_string(?string $value): string
{
    return trim((string) $value);
}

function full_name(array $row): string
{
    $last = trim((string) ($row['last_name'] ?? ''));
    $first = trim((string) ($row['first_name'] ?? ''));
    $middle = trim((string) ($row['middle_name'] ?? ''));

    $namePart = trim($first . ' ' . $middle);
    if ($last !== '' && $namePart !== '') {
        return strtoupper($last . ', ' . $namePart);
    }
    if ($last !== '') {
        return strtoupper($last);
    }

    return strtoupper($namePart);
}

function valid_date(?string $date): bool
{
    if (!$date) {
        return false;
    }

    $parts = date_parse($date);
    return checkdate((int) $parts['month'], (int) $parts['day'], (int) $parts['year']);
}

function sections_by_year(string $yearLevel): array
{
    return YEAR_SECTION_MAP[$yearLevel] ?? [];
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function pull_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function csv_download(string $filename, array $header, array $rows): void
{
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');
    fputcsv($out, $header);

    foreach ($rows as $row) {
        fputcsv($out, $row);
    }

    fclose($out);
    exit;
}

function status_badge_class(string $status): string
{
    return match ($status) {
        'Present' => 'bg-success-subtle text-success border border-success-subtle',
        'Absent' => 'bg-danger-subtle text-danger border border-danger-subtle',
        'Late' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        'Excused' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
        default => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
    };
}

function format_time_range(string $startTime, string $endTime): string
{
    $start = date('g:i A', strtotime($startTime));
    $end = date('g:i A', strtotime($endTime));
    return $start . ' - ' . $end;
}
