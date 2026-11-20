<?php
// PLANIFY — task controller (Phase 2: task persistence + write path for offline sync).
// All task reads/writes resolve the caller from the session token; tenant scoping
// always happens server-side via the resolved user context.
declare(strict_types=1);

function task_list(array $input): array
{
    $token = (string) ($input['token'] ?? '');
    $userId = planify_auth_validate_session($token);
    if ($userId === null) {
        return ['status' => 'error', 'error' => 'Unauthorized.'];
    }
    $tenantId = planify_auth_tenant_id_for_user($userId);
    if ($tenantId === null) {
        return ['status' => 'error', 'error' => 'Account context not found.'];
    }
    $tasks = planify_task_find_open($tenantId, $userId);
    $ranked = planify_core_rank_tasks($tasks, planify_core_today_iso());
    $out = [];
    foreach ($ranked as $entry) {
        $t = $entry['task'];
        $out[] = [
            'id' => (int) $t['id'],
            'title' => (string) $t['title'],
            'notes' => $t['notes'],
            'status' => (string) ($t['status'] ?? 'To do'),
            'priority' => (string) ($t['priority'] ?? 'Medium'),
            'due_at' => $t['due_at'],
            'estimate_min' => (int) ($t['estimate_min'] ?? 0),
            'category' => (string) ($t['category'] ?? ''),
            'repeat' => (bool) ($t['repeat'] ?? false),
            'reason' => (string) $entry['reason'],
            'chip' => planify_core_priority_chip((string) ($t['priority'] ?? '')),
        ];
    }
    return ['status' => 'ok', 'tasks' => $out];
}

function task_create(array $input): array
{
    $token = (string) ($input['token'] ?? '');
    $userId = planify_auth_validate_session($token);
    if ($userId === null) {
        return ['status' => 'error', 'error' => 'Unauthorized.'];
    }
    $tenantId = planify_auth_tenant_id_for_user($userId);
    if ($tenantId === null) {
        return ['status' => 'error', 'error' => 'Account context not found.'];
    }
    $title = trim((string) ($input['title'] ?? ''));
    if ($title === '') {
        return ['status' => 'error', 'error' => 'title is required.'];
    }
    $taskId = planify_task_create([
        'tenant_id' => $tenantId,
        'user_id' => $userId,
        'title' => $title,
        'notes' => $input['notes'] ?? null,
        'status' => (string) ($input['status'] ?? 'To do'),
        'priority' => (string) ($input['priority'] ?? 'Medium'),
        'due_at' => $input['due_at'] ?? null,
        'estimate_min' => (int) ($input['estimate_min'] ?? 0),
        'course_id' => $input['course_id'] ?? null,
        'project_id' => $input['project_id'] ?? null,
    ]);
    return ['status' => 'ok', 'taskId' => $taskId];
}

function task_update(array $input): array
{
    $token = (string) ($input['token'] ?? '');
    $userId = planify_auth_validate_session($token);
    if ($userId === null) {
        return ['status' => 'error', 'error' => 'Unauthorized.'];
    }
    $tenantId = planify_auth_tenant_id_for_user($userId);
    if ($tenantId === null) {
        return ['status' => 'error', 'error' => 'Account context not found.'];
    }
    $taskId = (int) ($input['task_id'] ?? 0);
    if ($taskId <= 0) {
        return ['status' => 'error', 'error' => 'task_id is required.'];
    }
    $fields = [];
    foreach (['status', 'title', 'notes', 'priority', 'due_at', 'estimate_min'] as $k) {
        if (array_key_exists($k, $input)) {
            $fields[$k] = $input[$k];
        }
    }
    $task = planify_task_update($taskId, $tenantId, $userId, $fields);
    if ($task === null) {
        return ['status' => 'error', 'error' => 'Task not found.'];
    }
    return ['status' => 'ok', 'task' => [
        'id' => (int) $task['id'],
        'title' => (string) $task['title'],
        'status' => (string) ($task['status'] ?? 'To do'),
        'priority' => (string) ($task['priority'] ?? 'Medium'),
        'due_at' => $task['due_at'],
    ]];
}

function task_delete(array $input): array
{
    $token = (string) ($input['token'] ?? '');
    $userId = planify_auth_validate_session($token);
    if ($userId === null) {
        return ['status' => 'error', 'error' => 'Unauthorized.'];
    }
    $tenantId = planify_auth_tenant_id_for_user($userId);
    if ($tenantId === null) {
        return ['status' => 'error', 'error' => 'Account context not found.'];
    }
    $taskId = (int) ($input['task_id'] ?? 0);
    if ($taskId <= 0) {
        return ['status' => 'error', 'error' => 'task_id is required.'];
    }
    if (!planify_task_delete($taskId, $tenantId, $userId)) {
        return ['status' => 'error', 'error' => 'Task not found.'];
    }
    return ['status' => 'ok', 'deleted' => true];
}

function task_import(array $input): array
{
    $token = (string) ($input['token'] ?? '');
    $userId = planify_auth_validate_session($token);
    if ($userId === null) {
        return ['status' => 'error', 'error' => 'Unauthorized.'];
    }
    $tenantId = planify_auth_tenant_id_for_user($userId);
    if ($tenantId === null) {
        return ['status' => 'error', 'error' => 'Account context not found.'];
    }
    $rows = $input['rows'] ?? [];
    if (!is_array($rows)) {
        return ['status' => 'error', 'error' => 'rows must be an array.'];
    }
    $result = planify_task_bulk_create($tenantId, $userId, $rows);
    return ['status' => 'ok', 'created' => (int) $result['created'], 'failed' => $result['failed']];
}

function task_ics(array $input): array
{
    $token = (string) ($input['token'] ?? '');
    $userId = planify_auth_validate_session($token);
    if ($userId === null) {
        return ['status' => 'error', 'error' => 'Unauthorized.'];
    }
    $tenantId = planify_auth_tenant_id_for_user($userId);
    if ($tenantId === null) {
        return ['status' => 'error', 'error' => 'Account context not found.'];
    }
    $tasks = planify_task_find_open($tenantId, $userId);
    $icsTasks = [];
    foreach ($tasks as $t) {
        if ($t['due_at'] === null || $t['due_at'] === '') {
            continue;
        }
        $icsTasks[] = [
            'id' => (int) $t['id'],
            'title' => (string) $t['title'],
            'priority' => (string) ($t['priority'] ?? 'Medium'),
            'category' => (string) ($t['category'] ?? ''),
            'deadline' => (string) $t['due_at'],
        ];
    }
    return ['status' => 'ok', 'ics' => planify_core_build_ics([], $icsTasks)];
}
