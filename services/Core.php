<?php
// PLANIFY — server-side logic core (Phase 2 port of public/assets/js/planify-core.js).
// Pure functions: no DB, no HTTP, no sessions. Ported 1:1 from the JS UMD core
// so client and server never diverge. PHP signatures mirror the JS semantics.

declare(strict_types=1);

function planify_core_iso_date(DateTimeImmutable $d): string
{
    return $d->format('Y-m-d');
}

function planify_core_add_days(string $iso, int $n): string
{
    $d = new DateTimeImmutable($iso);
    return $d->modify(sprintf('+%d days', $n))->format('Y-m-d');
}

function planify_core_days_between(string $from, string $to): int
{
    $interval = (new DateTimeImmutable($to))->sub(new DateTimeImmutable($from));
    return (int) $interval->format('%a');
}

function planify_core_format_short(string $iso): string
{
    $d = new DateTimeImmutable($iso);
    return $d->format('j') . ' ' . date('M', $d->getTimestamp());
}

function planify_core_today_iso(): string
{
    return (new DateTimeImmutable('now'))->format('Y-m-d');
}

function planify_core_week_bounds(string $iso): array
{
    $d = new DateTimeImmutable($iso);
    $offset = (int) floor(((int) $d->format('N') - 1)); // N: 1=Mon .. 7=Sun
    $start = (new DateTimeImmutable($iso))->modify(sprintf('-%d days', $offset));
    return ['start' => $start->format('Y-m-d'), 'end' => $start->modify('+6 days')->format('Y-m-d')];
}

function planify_core_in_range(string $iso, string $start, string $end): bool
{
    return $iso >= $start && $iso <= $end;
}

function planify_core_priority_rank(?string $p): int
{
    if ($p === 'High') return 1;
    if ($p === 'Medium') return 2;
    if ($p === 'Low') return 3;
    return 4;
}

function planify_core_priority_chip(?string $p): string
{
    $r = planify_core_priority_rank($p);
    return $r === 4 ? 'P?' : 'P' . $r;
}

function planify_core_sort_tasks(array $list, string $mode): array
{
    $arr = $list;
    if ($mode === 'manual') {
        return $arr;
    }
    if ($mode === 'priority') {
        usort($arr, function (array $a, array $b) {
            return planify_core_priority_rank($a['priority']) <=> planify_core_priority_rank($b['priority'])
                ?: strcmp((string) $a['deadline'], (string) $b['deadline']);
        });
        return $arr;
    }
    if ($mode === 'due') {
        usort($arr, function (array $a, array $b) {
            return strcmp((string) $a['deadline'], (string) $b['deadline']);
        });
        return $arr;
    }
    usort($arr, function (array $a, array $b) {
        return strcmp((string) $a['deadline'], (string) $b['deadline'])
            ?: planify_core_priority_rank($a['priority']) <=> planify_core_priority_rank($b['priority']);
    });
    return $arr;
}

function planify_core_reason_for(string $taskDeadline, string $today): string
{
    $n = planify_core_days_between($today, $taskDeadline);
    if ($n < 0) {
        $d = abs($n);
        return 'Overdue by ' . $d . ' day' . ($d === 1 ? '' : 's');
    }
    if ($n === 0) return 'Due today';
    if ($n === 1) return 'Due tomorrow';
    return 'Due ' . planify_core_format_short($taskDeadline);
}

function planify_core_rank_tasks(array $tasks, string $today): array
{
    $open = array_values(array_filter($tasks, static function (array $t) {
        return ($t['status'] ?? '') !== 'Completed';
    }));
    $sorted = planify_core_sort_tasks($open, 'smart');
    $out = [];
    foreach ($sorted as $t) {
        $out[] = ['task' => $t, 'reason' => planify_core_reason_for((string) $t['deadline'], $today)];
    }
    return $out;
}

function planify_core_focus_stats(array $days, int $sessions, string $today): array
{
    $todayTs = new DateTimeImmutable($today);
    $chart = [];
    for ($i = 13; $i >= 0; $i--) {
        $iso = planify_core_add_days($today, -$i);
        $chart[] = ['iso' => $iso, 'mins' => (int) ($days[$iso] ?? 0)];
    }
    $total = 0;
    $activeDays = 0;
    $weekMins = 0;
    $bounds = planify_core_week_bounds($today);
    foreach ($days as $iso => $mins) {
        if ((int) $mins > 0) { $total += (int) $mins; $activeDays++; }
        if (planify_core_in_range((string) $iso, (string) $bounds['start'], (string) $bounds['end'])) { $weekMins += (int) $mins; }
    }
    // current streak: consecutive days with focus counting back from today
    $streak = 0;
    $cursor = $today;
    if ((int) ($days[$cursor] ?? 0) <= 0) { $cursor = planify_core_add_days($cursor, -1); }
    while ((int) ($days[$cursor] ?? 0) > 0) { $streak++; $cursor = planify_core_add_days($cursor, -1); }
    // best streak in stored history
    $active = array_keys(array_filter($days, static function (int $m) { return $m > 0; }));
    usort($active, static fn (string $a, string $b) => strcmp($a, $b));
    $best = 0;
    $run = 0;
    $prev = null;
    foreach ($active as $iso) {
        $run = ($prev !== null && planify_core_days_between((string) $prev, (string) $iso) === 1) ? $run + 1 : 1;
        if ($run > $best) { $best = $run; }
        $prev = $iso;
    }
    $last14 = 0;
    foreach ($chart as $c) { $last14 += (int) $c['mins']; }
    return [
        'chart' => $chart,
        'total' => $total,
        'sessions' => $sessions,
        'streak' => $streak,
        'best' => $best,
        'weekMins' => $weekMins,
        'last14' => $last14,
        'avg14' => (int) round($last14 / 14),
        'activeDays' => $activeDays,
    ];
}

function planify_core_week_review(array $tasks, array $meetings, array $focusDays, string $today): array
{
    $bounds = planify_core_week_bounds($today);
    $planned = array_values(array_filter($tasks, static function (array $t) use ($bounds) {
        return planify_core_in_range((string) $t['deadline'], (string) $bounds['start'], (string) $bounds['end']);
    }));
    $completed = array_values(array_filter($planned, static function (array $t) {
        return ($t['status'] ?? '') === 'Completed';
    }));
    $slipped = array_values(array_filter($tasks, static function (array $t) use ($today) {
        return ($t['status'] ?? '') !== 'Completed' && strcmp((string) $t['deadline'], $today) < 0;
    }));
    usort($slipped, static fn (array $a, array $b) => strcmp((string) $a['deadline'], (string) $b['deadline']));
    $focusMins = 0;
    foreach ($focusDays as $iso => $mins) {
        if (planify_core_in_range((string) $iso, (string) $bounds['start'], (string) $bounds['end'])) {
            $focusMins += (int) $mins;
        }
    }
    $weekMeetings = 0;
    foreach ($meetings as $m) {
        if (planify_core_in_range((string) $m['date'], (string) $bounds['start'], (string) $bounds['end'])) { $weekMeetings++; }
    }
    $plannedCount = count($planned);
    $completedCount = count($completed);
    return [
        'start' => (string) $bounds['start'],
        'end' => (string) $bounds['end'],
        'planned' => $plannedCount,
        'completed' => $completedCount,
        'pct' => $plannedCount > 0 ? (int) round($completedCount / $plannedCount * 100) : 0,
        'slipped' => $slipped,
        'focusMins' => $focusMins,
        'meetings' => $weekMeetings,
        'open' => $plannedCount - $completedCount,
    ];
}

function planify_core_ics_escape(string $s): string
{
    return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $s);
}

function planify_core_build_ics(array $meetings, array $tasks): string
{
    $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Planify//Front-end prototype//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'X-WR-CALNAME:Planify'];
    foreach ($meetings as $m) {
        $start = new DateTimeImmutable($m['date'] . 'T' . $m['time'] . ':00');
        $end = $start->modify('+1 hour');
        $lines[] = 'BEGIN:VEVENT';
        $lines[] = 'UID:planify-meeting-' . $m['id'] . '@planify';
        $lines[] = 'DTSTART:' . $start->format('Y-m-d\TH:i:s');
        $lines[] = 'DTEND:' . $end->format('Y-m-d\TH:i:s');
        $lines[] = 'SUMMARY:' . planify_core_ics_escape($m['title']);
        $lines[] = 'DESCRIPTION:' . planify_core_ics_escape('with ' . $m['with']);
        $lines[] = 'END:VEVENT';
    }
    foreach ($tasks as $t) {
        $start = new DateTimeImmutable($t['deadline'] . 'T12:00:00');
        $end = $start->modify('+1 day');
        $lines[] = 'BEGIN:VEVENT';
        $lines[] = 'UID:planify-task-' . $t['id'] . '@planify';
        $lines[] = 'DTSTART;VALUE=DATE:' . $start->format('Y-m-d');
        $lines[] = 'DTEND;VALUE=DATE:' . $end->format('Y-m-d');
        $lines[] = 'SUMMARY:' . planify_core_ics_escape('Task due: ' . $t['title']);
        $lines[] = 'DESCRIPTION:' . planify_core_ics_escape($t['priority'] . ' priority · ' . $t['category']);
        $lines[] = 'CATEGORIES:' . planify_core_ics_escape($t['category']);
        $lines[] = 'END:VEVENT';
    }
    $lines[] = 'END:VCALENDAR';
    return implode("\r\n", $lines) . "\r\n";
}

function planify_core_plan_reminders(array $tasks, array $meetings, int $nowTs): array
{
    $out = [];
    $today = date('Y-m-d', $nowTs);
    foreach ($tasks as $t) {
        if (($t['status'] ?? '') === 'Completed') { continue; }
        $dueTs = strtotime($t['deadline'] . 'T09:00:00');
        $fromTs = $dueTs - 24 * 3600;
        if ($nowTs < $fromTs || $nowTs >= $dueTs) { continue; }
        $out[] = [
            'key' => 'task:' . $t['id'] . ':' . $t['deadline'],
            'title' => 'Task due tomorrow: ' . $t['title'],
            'body' => $t['priority'] . ' priority · ' . $t['category'] . ' — due ' . planify_core_format_short($t['deadline']),
        ];
    }
    foreach ($meetings as $m) {
        $startTs = strtotime($m['date'] . 'T' . $m['time'] . ':00');
        $fromTs = $startTs - 30 * 60;
        if ($nowTs < $fromTs || $nowTs >= $startTs) { continue; }
        $out[] = [
            'key' => 'meeting:' . $m['id'] . ':' . $m['date'] . 'T' . $m['time'],
            'title' => 'Starting in 30 min: ' . $m['title'],
            'body' => 'with ' . $m['with'] . ' · ' . $m['time'],
        ];
    }
    return $out;
}
