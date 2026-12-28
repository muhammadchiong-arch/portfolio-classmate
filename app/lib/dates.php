<?php
declare(strict_types=1);

const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

/** "2023-01-01" becomes "Jan 2023". */
function month_text(?string $date): string
{
    return $date === null ? '' : date('M Y', (int) strtotime($date));
}

/** "Jan 2023 to Present". Leaves out what is not known. */
function period_text(int|string|null $start, int|string|null $end, bool $current = false): string
{
    [$start, $end] = [(string) $start, $current ? 'Present' : (string) $end];
    return match (true) {
        $start === $end => $start,
        $start === '' => $current ? 'Current' : "Until $end",
        $end === '' => "From $start",
        default => "$start to $end",
    };
}

/** How long ago something happened, from a UTC time in the database. */
function time_ago(string $utc, ?int $now = null): string
{
    $time = (int) strtotime("$utc UTC");
    $minutes = max(0, intdiv(($now ?? time()) - $time, 60));
    $say = static fn (int $count, string $unit): string => "$count $unit" . ($count === 1 ? '' : 's') . ' ago';
    return match (true) {
        $minutes < 1 => 'Just now',
        $minutes < 60 => $say($minutes, 'minute'),
        $minutes < 1440 => $say(intdiv($minutes, 60), 'hour'),
        $minutes < 10080 => $say(intdiv($minutes, 1440), 'day'),
        default => date('j M Y', $time),
    };
}
