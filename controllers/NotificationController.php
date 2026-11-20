<?php
// PLANIFY — notification controller (Phase 3 slice 4).
declare(strict_types=1);

function notification_list(array $input): array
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
    $notifications = planify_notification_find($tenantId, $userId);
    $unread = planify_notification_unread_count($tenantId, $userId);
    return ['status' => 'ok', 'notifications' => $notifications, 'unread' => $unread];
}

function notification_read(array $input): array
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
    $notificationId = (int) ($input['notification_id'] ?? 0);
    if ($notificationId <= 0) {
        return ['status' => 'error', 'error' => 'notification_id is required.'];
    }
    if (!planify_notification_mark_read($tenantId, $userId, $notificationId)) {
        return ['status' => 'error', 'error' => 'Notification not found.'];
    }
    return ['status' => 'ok', 'read' => true];
}

function notification_read_all(array $input): array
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
    $read = planify_notification_mark_all_read($tenantId, $userId);
    return ['status' => 'ok', 'read' => $read];
}

function notification_remind(array $input): array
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
    $result = planify_notification_remind($tenantId, $userId, (int) time());
    return ['status' => 'ok', 'created' => (int) $result['created']];
}
