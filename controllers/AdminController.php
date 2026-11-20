<?php
// PLANIFY — admin controller (Phase 3 slice 5): platform admin console backend.
// Admin-gated cross-tenant stats. Full admin console surface (user management,
// feature flags, audit export) arrives in later slices.
declare(strict_types=1);

function admin_stats(array $input): array
{
    $token = (string) ($input['token'] ?? '');
    $userId = planify_auth_validate_session($token);
    if ($userId === null) {
        return ['status' => 'error', 'error' => 'Unauthorized.'];
    }
    if (!planify_user_has_role($userId, 'admin')) {
        return ['status' => 'error', 'error' => 'Admin role required.'];
    }
    $tenants = planify_db()->prepare('SELECT * FROM tenants ORDER BY id');
    $tenants->execute();
    $tenantsList = $tenants->fetchAll();
    $out = [];
    foreach ($tenantsList as $t) {
        $tid = (int) $t['id'];
        $usersStmt = planify_db()->prepare('SELECT COUNT(*) AS c FROM users WHERE tenant_id = ?');
        $usersStmt->execute([$tid]);
        $userCount = (int) $usersStmt->fetch()['c'];
        $tasksStmt = planify_db()->prepare('SELECT COUNT(*) AS c FROM tasks WHERE tenant_id = ? AND deleted_at IS NULL');
        $tasksStmt->execute([$tid]);
        $taskCount = (int) $tasksStmt->fetch()['c'];
        $out[] = [
            'id' => $tid,
            'tenant_id' => (string) $t['tenant_id'],
            'name' => (string) $t['name'],
            'slug' => (string) $t['slug'],
            'status' => (string) $t['status'],
            'plan' => (string) $t['plan'],
            'users' => $userCount,
            'tasks' => $taskCount,
        ];
    }
    return ['status' => 'ok', 'stats' => ['tenants' => $out]];
}

function admin_tenant(array $input): array
{
    $token = (string) ($input['token'] ?? '');
    $userId = planify_auth_validate_session($token);
    if ($userId === null) {
        return ['status' => 'error', 'error' => 'Unauthorized.'];
    }
    if (!planify_user_has_role($userId, 'admin')) {
        return ['status' => 'error', 'error' => 'Admin role required.'];
    }
    $tenantId = (int) ($input['tenant_id'] ?? 0);
    if ($tenantId <= 0) {
        return ['status' => 'error', 'error' => 'tenant_id is required.'];
    }
    $tenant = planify_tenant_by_id($tenantId);
    if ($tenant === null) {
        return ['status' => 'error', 'error' => 'Tenant not found.'];
    }
    $usersStmt = planify_db()->prepare('SELECT COUNT(*) AS c FROM users WHERE tenant_id = ?');
    $usersStmt->execute([$tenantId]);
    $userCount = (int) $usersStmt->fetch()['c'];
    $tasksStmt = planify_db()->prepare('SELECT COUNT(*) AS c FROM tasks WHERE tenant_id = ? AND deleted_at IS NULL');
    $tasksStmt->execute([$tenantId]);
    $taskCount = (int) $tasksStmt->fetch()['c'];
    $brandingRaw = $tenant['branding'] ?? null;
    $brandingVal = is_array($brandingRaw) ? $brandingRaw : (is_string($brandingRaw) && $brandingRaw !== '' ? json_decode($brandingRaw, true) : null);
    $limitsRaw = $tenant['limits'] ?? null;
    $limitsVal = is_array($limitsRaw) ? $limitsRaw : (is_string($limitsRaw) && $limitsRaw !== '' ? json_decode($limitsRaw, true) : null);
    return [
        'status' => 'ok',
        'tenant' => [
            'id' => (int) $tenant['id'],
            'tenant_id' => (string) $tenant['tenant_id'],
            'name' => (string) $tenant['name'],
            'slug' => (string) $tenant['slug'],
            'status' => (string) $tenant['status'],
            'plan' => (string) $tenant['plan'],
            'region' => (string) $tenant['region'],
            'locale_default' => (string) $tenant['locale_default'],
            'branding' => $brandingVal,
            'custom_domain' => (string) ($tenant['custom_domain'] ?? ''),
            'limits' => $limitsVal,
            'users' => $userCount,
            'tasks' => $taskCount,
        ],
    ];
}

function admin_tenant_update(array $input): array
{
    $token = (string) ($input['token'] ?? '');
    $userId = planify_auth_validate_session($token);
    if ($userId === null) {
        return ['status' => 'error', 'error' => 'Unauthorized.'];
    }
    if (!planify_user_has_role($userId, 'admin')) {
        return ['status' => 'error', 'error' => 'Admin role required.'];
    }
    $tenantId = (int) ($input['tenant_id'] ?? 0);
    if ($tenantId <= 0) {
        return ['status' => 'error', 'error' => 'tenant_id is required.'];
    }
    $tenant = planify_tenant_by_id($tenantId);
    if ($tenant === null) {
        return ['status' => 'error', 'error' => 'Tenant not found.'];
    }
    $brandingRaw = $tenant['branding'] ?? null;
    $brandingVal = is_array($brandingRaw) ? $brandingRaw : (is_string($brandingRaw) && $brandingRaw !== '' ? json_decode($brandingRaw, true) : null);
    $limitsRaw = $tenant['limits'] ?? null;
    $limitsVal = is_array($limitsRaw) ? $limitsRaw : (is_string($limitsRaw) && $limitsRaw !== '' ? json_decode($limitsRaw, true) : null);
    $brandingJson = $brandingVal === null ? null : (string) json_encode($brandingVal);
    $limitsJson = $limitsVal === null ? null : (string) json_encode($limitsVal);
    if (array_key_exists('branding', $input)) {
        if ($input['branding'] === null) {
            $brandingJson = null;
        } elseif (is_array($input['branding'])) {
            $brandingJson = (string) json_encode($input['branding']);
        } else {
            return ['status' => 'error', 'error' => 'branding must be a JSON object.'];
        }
    }
    if (array_key_exists('limits', $input)) {
        if ($input['limits'] === null) {
            $limitsJson = null;
        } elseif (is_array($input['limits'])) {
            $limitsJson = (string) json_encode($input['limits']);
        } else {
            return ['status' => 'error', 'error' => 'limits must be a JSON object.'];
        }
    }
    $customDomain = array_key_exists('custom_domain', $input) ? trim((string) $input['custom_domain']) : (string) ($tenant['custom_domain'] ?? '');
    $customDomain = $customDomain === '' ? null : $customDomain;
    $stmt = planify_db()->prepare('UPDATE tenants SET branding = ?, custom_domain = ?, limits = ?, updated_at = datetime(\'now\') WHERE id = ?');
    $stmt->execute([
        $brandingJson,
        $customDomain,
        $limitsJson,
        $tenantId,
    ]);
    $updated = planify_tenant_by_id($tenantId);
    if ($updated === null) {
        return ['status' => 'error', 'error' => 'Tenant not found.'];
    }
    $updatedBrandingRaw = $updated['branding'] ?? null;
    $updatedBranding = is_array($updatedBrandingRaw) ? $updatedBrandingRaw : (is_string($updatedBrandingRaw) && $updatedBrandingRaw !== '' ? json_decode($updatedBrandingRaw, true) : null);
    $updatedLimitsRaw = $updated['limits'] ?? null;
    $updatedLimits = is_array($updatedLimitsRaw) ? $updatedLimitsRaw : (is_string($updatedLimitsRaw) && $updatedLimitsRaw !== '' ? json_decode($updatedLimitsRaw, true) : null);
    return ['status' => 'ok', 'tenant' => [
        'id' => (int) $updated['id'],
        'tenant_id' => (string) $updated['tenant_id'],
        'name' => (string) $updated['name'],
        'slug' => (string) $updated['slug'],
        'status' => (string) $updated['status'],
        'plan' => (string) $updated['plan'],
        'region' => (string) $updated['region'],
        'locale_default' => (string) $updated['locale_default'],
        'branding' => $updatedBranding,
        'custom_domain' => (string) ($updated['custom_domain'] ?? ''),
        'limits' => $updatedLimits,
    ]];
}

function admin_analytics(array $input): array
{
    $token = (string) ($input['token'] ?? '');
    $userId = planify_auth_validate_session($token);
    if ($userId === null) {
        return ['status' => 'error', 'error' => 'Unauthorized.'];
    }
    if (!planify_user_has_role($userId, 'admin')) {
        return ['status' => 'error', 'error' => 'Admin role required.'];
    }
    $tenants = planify_db()->prepare('SELECT * FROM tenants ORDER BY id');
    $tenants->execute();
    $tenantsList = $tenants->fetchAll();
    $out = [];
    foreach ($tenantsList as $t) {
        $tid = (int) $t['id'];
        $usersStmt = planify_db()->prepare('SELECT COUNT(*) AS c FROM users WHERE tenant_id = ?');
        $usersStmt->execute([$tid]);
        $userCount = (int) $usersStmt->fetch()['c'];
        $tasksStmt = planify_db()->prepare('SELECT COUNT(*) AS c FROM tasks WHERE tenant_id = ? AND deleted_at IS NULL');
        $tasksStmt->execute([$tid]);
        $taskCount = (int) $tasksStmt->fetch()['c'];
        $tasksDoneStmt = planify_db()->prepare('SELECT COUNT(*) AS c FROM tasks WHERE tenant_id = ? AND deleted_at IS NULL AND status = \'completed\'');
        $tasksDoneStmt->execute([$tid]);
        $taskDoneCount = (int) $tasksDoneStmt->fetch()['c'];
        $bookingsStmt = planify_db()->prepare('SELECT COUNT(*) AS c FROM bookings WHERE tenant_id = ? AND deleted_at IS NULL');
        $bookingsStmt->execute([$tid]);
        $bookingCount = (int) $bookingsStmt->fetch()['c'];
        $cancelledStmt = planify_db()->prepare('SELECT COUNT(*) AS c FROM bookings WHERE tenant_id = ? AND deleted_at IS NULL AND status = \'cancelled\'');
        $cancelledStmt->execute([$tid]);
        $cancelledCount = (int) $cancelledStmt->fetch()['c'];
        $out[] = [
            'id' => (int) $t['id'],
            'tenant_id' => (string) $t['tenant_id'],
            'name' => (string) $t['name'],
            'slug' => (string) $t['slug'],
            'status' => (string) $t['status'],
            'plan' => (string) $t['plan'],
            'users' => $userCount,
            'tasks' => $taskCount,
            'tasks_completed' => $taskDoneCount,
            'task_completion_rate' => $taskCount > 0 ? round($taskDoneCount / $taskCount, 4) : 0.0,
            'bookings' => $bookingCount,
            'bookings_cancelled' => $cancelledCount,
        ];
    }
    return ['status' => 'ok', 'stats' => ['tenants' => $out]];
}

function admin_exports(array $input): array
{
    $token = (string) ($input['token'] ?? '');
    $userId = planify_auth_validate_session($token);
    if ($userId === null) {
        return ['status' => 'error', 'error' => 'Unauthorized.'];
    }
    if (!planify_user_has_role($userId, 'admin')) {
        return ['status' => 'error', 'error' => 'Admin role required.'];
    }
    $tenantId = (int) ($input['tenant_id'] ?? 0);
    if ($tenantId <= 0) {
        return ['status' => 'error', 'error' => 'tenant_id is required.'];
    }
    $stmt = planify_db()->prepare('SELECT * FROM data_exports WHERE tenant_id = ? ORDER BY id DESC');
    $stmt->execute([$tenantId]);
    $rows = $stmt->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            'id' => (int) $r['id'],
            'tenant_id' => (string) $r['tenant_id'],
            'requested_by' => (int) $r['requested_by'],
            'format' => (string) $r['format'],
            'status' => (string) $r['status'],
            'file_path' => $r['file_path'] === null ? null : (string) $r['file_path'],
            'created_at' => (string) $r['created_at'],
            'updated_at' => (string) $r['updated_at'],
        ];
    }
    return ['status' => 'ok', 'exports' => $out];
}

function admin_export_create(array $input): array
{
    $token = (string) ($input['token'] ?? '');
    $userId = planify_auth_validate_session($token);
    if ($userId === null) {
        return ['status' => 'error', 'error' => 'Unauthorized.'];
    }
    if (!planify_user_has_role($userId, 'admin')) {
        return ['status' => 'error', 'error' => 'Admin role required.'];
    }
    $tenantId = (int) ($input['tenant_id'] ?? 0);
    if ($tenantId <= 0) {
        return ['status' => 'error', 'error' => 'tenant_id is required.'];
    }
    $format = strtoupper((string) ($input['format'] ?? 'json'));
    if ($format !== 'JSON' && $format !== 'CSV') {
        return ['status' => 'error', 'error' => 'format must be json or csv.'];
    }
    $reqUserId = (int) ($input['requested_by'] ?? $userId);
    $stmt = planify_db()->prepare('INSERT INTO data_exports (tenant_id, requested_by, format, status, created_at, updated_at) VALUES (?, ?, ?, \'queued\', datetime(\'now\'), datetime(\'now\'))');
    $stmt->execute([$tenantId, $reqUserId, $format]);
    return ['status' => 'ok', 'export' => [
        'id' => (int) planify_db()->lastInsertId(),
        'tenant_id' => (string) $tenantId,
        'requested_by' => $reqUserId,
        'format' => $format,
        'status' => 'queued',
    ]];
}

function admin_deletion_create(array $input): array
{
    $token = (string) ($input['token'] ?? '');
    $userId = planify_auth_validate_session($token);
    if ($userId === null) {
        return ['status' => 'error', 'error' => 'Unauthorized.'];
    }
    if (!planify_user_has_role($userId, 'admin')) {
        return ['status' => 'error', 'error' => 'Admin role required.'];
    }
    $tenantId = (int) ($input['tenant_id'] ?? 0);
    if ($tenantId <= 0) {
        return ['status' => 'error', 'error' => 'tenant_id is required.'];
    }
    $reason = isset($input['reason']) ? (string) $input['reason'] : null;
    $stmt = planify_db()->prepare('INSERT INTO deletion_requests (tenant_id, requested_by, reason, status, created_at, updated_at) VALUES (?, ?, ?, \'pending\', datetime(\'now\'), datetime(\'now\'))');
    $stmt->execute([$tenantId, $userId, $reason]);
    return ['status' => 'ok', 'deletion_request' => [
        'tenant_id' => (string) $tenantId,
        'requested_by' => (int) $userId,
        'reason' => $reason,
        'status' => 'pending',
    ]];
}
