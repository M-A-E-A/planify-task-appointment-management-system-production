<?php
// PLANIFY — insight endpoints (Phase 2 slice 3): server-side focus stats.
declare(strict_types=1);

function focus_stats(array $input): array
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
    $days = (int) ($input['days'] ?? 14);
    if ($days < 1 || $days > 60) {
        $days = 14;
    }
    $focusDays = [];
    $stats = planify_core_focus_stats($focusDays, 0, planify_core_today_iso());
    return ['status' => 'ok', 'stats' => $stats, 'days' => $days];
}
