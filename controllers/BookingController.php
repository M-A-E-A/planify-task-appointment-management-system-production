<?php
// PLANIFY — booking controller (Phase 3 slice 1).
declare(strict_types=1);

function booking_create(array $input): array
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
    $slotId = (int) ($input['slot_id'] ?? 0);
    if ($teacherId <= 0 || $slotId <= 0) {
        return ['status' => 'error', 'error' => 'teacher_user_id and slot_id are required.'];
    }
    $result = planify_booking_create([
        'tenant_id' => $tenantId,
        'teacher_user_id' => $teacherId,
        'student_user_id' => $userId,
        'slot_id' => $slotId,
        'topic' => $input['topic'] ?? null,
        'notes' => $input['notes'] ?? null,
    ]);
    if (($result['status'] ?? 'error') !== 'ok') {
        return ['status' => 'error', 'error' => (string) ($result['error'] ?? 'Booking failed.')];
    }
    return ['status' => 'ok', 'bookingId' => (int) $result['bookingId']];
}

function booking_cancel(array $input): array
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
    $bookingId = (int) ($input['booking_id'] ?? 0);
    if ($bookingId <= 0) {
        return ['status' => 'error', 'error' => 'booking_id is required.'];
    }
    if (!planify_booking_cancel($bookingId, $tenantId, $userId)) {
        return ['status' => 'error', 'error' => 'Booking not found.'];
    }
    return ['status' => 'ok', 'cancelled' => true];
}

function booking_slots(array $input): array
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
    $from = (string) ($input['from'] ?? '');
    $to = (string) ($input['to'] ?? '');
    if ($teacherId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $to < $from) {
        return ['status' => 'error', 'error' => 'teacher_user_id, from, to (YYYY-MM-DD, to >= from) are required.'];
    }
    $result = planify_slots_generate($tenantId, $teacherId, $from, $to);
    if (($result['status'] ?? 'error') !== 'ok') {
        return ['status' => 'error', 'error' => 'Slot generation failed.'];
    }
    return ['status' => 'ok', 'created' => (int) $result['created']];
}
