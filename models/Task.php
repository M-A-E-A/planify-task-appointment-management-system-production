<?php
// PLANIFY — task data access (Phase 2 slice 2 + slice 3).
declare(strict_types=1);

function planify_task_find_open(int $tenantId, int $userId): array
{
    $stmt = planify_db()->prepare(
        'SELECT * FROM tasks
         WHERE tenant_id = ? AND user_id = ? AND deleted_at IS NULL AND status != \'Completed\'
         ORDER BY updated_at DESC'
    );
    $stmt->execute([$tenantId, $userId]);
    return $stmt->fetchAll();
}

function planify_task_find(int $taskId, int $tenantId, int $userId): ?array
{
    $stmt = planify_db()->prepare(
        'SELECT * FROM tasks WHERE id = ? AND tenant_id = ? AND user_id = ? LIMIT 1'
    );
    $stmt->execute([$taskId, $tenantId, $userId]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function planify_task_create(array $data): int
{
    $stmt = planify_db()->prepare(
        'INSERT INTO tasks (tenant_id, user_id, title, notes, status, priority, due_at, estimate_min, course_id, project_id, position, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, datetime(\'now\'), datetime(\'now\'))'
    );
    $stmt->execute([
        $data['tenant_id'],
        $data['user_id'],
        $data['title'],
        $data['notes'] ?? null,
        $data['status'] ?? 'To do',
        $data['priority'] ?? 'Medium',
        $data['due_at'] ?? null,
        (int) ($data['estimate_min'] ?? 0),
        $data['course_id'] ?? null,
        $data['project_id'] ?? null,
    ]);
    return (int) planify_db()->lastInsertId();
}

function planify_task_update(int $taskId, int $tenantId, int $userId, array $fields): ?array
{
    $task = planify_task_find($taskId, $tenantId, $userId);
    if ($task === null) {
        return null;
    }
    $sets = ['updated_at = datetime(\'now\')'];
    $vals = [];
    if (array_key_exists('status', $fields)) {
        $status = (string) ($fields['status'] ?? 'To do');
        $sets[] = 'status = ?';
        $vals[] = $status;
        $sets[] = 'completed_at = ?';
        $vals[] = $status === 'Completed' ? date('Y-m-d H:i:s') : null;
    }
    if (array_key_exists('title', $fields)) {
        $sets[] = 'title = ?';
        $vals[] = trim((string) $fields['title']);
    }
    if (array_key_exists('notes', $fields)) {
        $sets[] = 'notes = ?';
        $vals[] = $fields['notes'];
    }
    if (array_key_exists('priority', $fields)) {
        $sets[] = 'priority = ?';
        $vals[] = (string) $fields['priority'];
    }
    if (array_key_exists('due_at', $fields)) {
        $sets[] = 'due_at = ?';
        $vals[] = $fields['due_at'];
    }
    if (array_key_exists('estimate_min', $fields)) {
        $sets[] = 'estimate_min = ?';
        $vals[] = (int) $fields['estimate_min'];
    }
    $vals[] = $taskId;
    $stmt = planify_db()->prepare('UPDATE tasks SET ' . implode(', ', $sets) . ' WHERE id = ?');
    $stmt->execute($vals);
    return planify_task_find($taskId, $tenantId, $userId);
}

function planify_task_delete(int $taskId, int $tenantId, int $userId): bool
{
    if (planify_task_find($taskId, $tenantId, $userId) === null) {
        return false;
    }
    $stmt = planify_db()->prepare(
        'UPDATE tasks SET deleted_at = datetime(\'now\'), updated_at = datetime(\'now\') WHERE id = ?'
    );
    $stmt->execute([$taskId]);
    return true;
}

function planify_task_bulk_create(int $tenantId, int $userId, array $rows): array
{
    $created = 0;
    $failed = [];
    foreach ($rows as $row) {
        $title = trim((string) ($row['title'] ?? ''));
        if ($title === '') {
            $failed[] = ['error' => 'title is required'];
            continue;
        }
        $taskId = planify_task_create([
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'title' => $title,
            'notes' => $row['notes'] ?? null,
            'status' => (string) ($row['status'] ?? 'To do'),
            'priority' => (string) ($row['priority'] ?? 'Medium'),
            'due_at' => $row['due_at'] ?? null,
            'estimate_min' => (int) ($row['estimate_min'] ?? 0),
        ]);
        if ($taskId > 0) {
            $created++;
        } else {
            $failed[] = ['error' => 'create failed'];
        }
    }
    return ['created' => $created, 'failed' => $failed];
}
