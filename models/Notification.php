<?php
// PLANIFY — notification data access (Phase 3 slice 4).
declare(strict_types=1);

function planify_notification_find(int $tenantId, int $userId): array
{
    $stmt = planify_db()->prepare(
        'SELECT * FROM notifications WHERE tenant_id = ? AND user_id = ? ORDER BY created_at DESC'
    );
    $stmt->execute([$tenantId, $userId]);
    return $stmt->fetchAll();
}

function planify_notification_unread_count(int $tenantId, int $userId): int
{
    $stmt = planify_db()->prepare(
        'SELECT COUNT(*) AS c FROM notifications WHERE tenant_id = ? AND user_id = ? AND read_at IS NULL'
    );
    $stmt->execute([$tenantId, $userId]);
    return (int) $stmt->fetch()['c'];
}

function planify_notification_create(int $tenantId, int $userId, string $type, string $title, ?string $body, ?string $refType, ?string $refId): int
{
    $stmt = planify_db()->prepare(
        'INSERT INTO notifications (tenant_id, user_id, type, title, body, ref_type, ref_id, read_at, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, NULL, datetime(\'now\'), datetime(\'now\'))'
    );
    $stmt->execute([$tenantId, $userId, $type, $title, $body, $refType, $refId]);
    return (int) planify_db()->lastInsertId();
}

function planify_notification_mark_read(int $tenantId, int $userId, int $notificationId): bool
{
    $stmt = planify_db()->prepare(
        'UPDATE notifications SET read_at = datetime(\'now\'), updated_at = datetime(\'now\') WHERE id = ? AND tenant_id = ? AND user_id = ? AND read_at IS NULL'
    );
    $stmt->execute([$notificationId, $tenantId, $userId]);
    return $stmt->rowCount() > 0;
}

function planify_notification_mark_all_read(int $tenantId, int $userId): int
{
    $stmt = planify_db()->prepare(
        'UPDATE notifications SET read_at = datetime(\'now\'), updated_at = datetime(\'now\') WHERE tenant_id = ? AND user_id = ? AND read_at IS NULL'
    );
    $stmt->execute([$tenantId, $userId]);
    return (int) $stmt->rowCount();
}

function planify_notification_remind(int $tenantId, int $userId, int $nowTs): array
{
    $tasks = [];
    // reuse the task read model to gather open tasks for the user
    // (tenant-scoped by construction via tenant + user ids)
    $taskRows = planify_task_find_open($tenantId, $userId);
    foreach ($taskRows as $t) {
        if (($t['status'] ?? '') === 'Completed') {
            continue;
        }
        $tasks[] = $t;
    }
    $reminders = planify_core_plan_reminders($tasks, [], $nowTs);
    $created = 0;
    foreach ($reminders as $r) {
        if (strpos((string) $r['key'], 'task:') !== 0) {
            continue;
        }
        $parts = explode(':', (string) $r['key'], 3);
        if (count($parts) < 3) {
            continue;
        }
        $taskId = (int) $parts[1];
        $exists = planify_db()->prepare(
            'SELECT id FROM notifications WHERE tenant_id = ? AND user_id = ? AND type = \'task_reminder\' AND ref_type = \'task\' AND ref_id = ? LIMIT 1'
        );
        $exists->execute([$tenantId, $userId, (string) $taskId]);
        if ($exists->fetch() !== false) {
            continue;
        }
        $ins = planify_db()->prepare(
            'INSERT INTO notifications (tenant_id, user_id, type, title, body, ref_type, ref_id, read_at, created_at, updated_at)
             VALUES (?, ?, \'task_reminder\', ?, ?, \'task\', ?, NULL, datetime(\'now\'), datetime(\'now\'))'
        );
        $ins->execute([$tenantId, $userId, (string) $r['title'], (string) $r['body'], (string) $taskId]);
        $created++;
    }
    return ['created' => $created];
}
