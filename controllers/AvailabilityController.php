<?php
// PLANIFY — availability controller (Phase 3 slice 2).
declare(strict_types=1);

function availability_list(array $input): array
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
    $teacherId = (int) ($input['teacher_user_id'] ?? 0);
    if ($teacherId <= 0) {
        return ['status' => 'error', 'error' => 'teacher_user_id is required.'];
    }
    $rules = planify_availability_rules($tenantId, $teacherId);
    $exceptions = planify_availability_exceptions($tenantId, $teacherId);
    return ['status' => 'ok', 'teacherUserId' => $teacherId, 'rules' => $rules, 'exceptions' => $exceptions];
}

function availability_set(array $input): array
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
    $teacherId = (int) ($input['teacher_user_id'] ?? 0);
    $weekday = (int) ($input['weekday'] ?? 0);
    $startMin = (int) ($input['start_min'] ?? 0);
    $endMin = (int) ($input['end_min'] ?? 0);
    $name = (string) ($input['name'] ?? 'Weekly availability');
    if ($teacherId <= 0 || $weekday < 1 || $weekday > 7 || $startMin < 0 || $endMin <= $startMin) {
        return ['status' => 'error', 'error' => 'teacher_user_id, weekday (1-7), start_min, end_min (end > start) are required.'];
    }
    $rule = planify_availability_rule_upsert($tenantId, $teacherId, $weekday, $startMin, $endMin, $name);
    if ($rule === null) {
        return ['status' => 'error', 'error' => 'Availability rule failed.'];
    }
    return ['status' => 'ok', 'rule' => $rule];
}

function availability_exception_create(array $input): array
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
    $teacherId = (int) ($input['teacher_user_id'] ?? 0);
    $date = (string) ($input['date'] ?? '');
    $startMin = (int) ($input['start_min'] ?? 0);
    $endMin = (int) ($input['end_min'] ?? 0);
    $reason = $input['reason'] ?? null;
    if ($teacherId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $endMin <= $startMin) {
        return ['status' => 'error', 'error' => 'teacher_user_id, date (YYYY-MM-DD), start_min, end_min (end > start) are required.'];
    }
    $exception = planify_availability_exception_create($tenantId, $teacherId, $date, $startMin, $endMin, $reason);
    if ($exception === null) {
        return ['status' => 'error', 'error' => 'Availability exception failed.'];
    }
    return ['status' => 'ok', 'exception' => $exception];
}
