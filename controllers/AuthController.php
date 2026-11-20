<?php
// PLANIFY — auth controller (Phase 1 backend slice).
// Dependency-free handlers over the Phase 1 foundation (Database, Auth, models).
declare(strict_types=1);

function auth_register(array $input): array
{
    $tenant = planify_tenant_by_slug((string) ($input['slug'] ?? 'emsi'));
    if ($tenant === null) {
        return ['status' => 'error', 'error' => 'Unknown tenant.'];
    }
    $tenantId = (int) $tenant['id'];
    if (planify_user_find_by_tenant_email($tenantId, (string) ($input['email'] ?? '')) !== null) {
        return ['status' => 'error', 'error' => 'An account with that e-mail already exists in this institution.'];
    }
    $userId = planify_user_create([
        'tenant_id' => $tenantId,
        'first_name' => (string) ($input['first_name'] ?? ''),
        'last_name' => (string) ($input['last_name'] ?? ''),
        'username' => (string) ($input['username'] ?? ''),
        'email' => (string) ($input['email'] ?? ''),
        'phone' => $input['phone'] ?? null,
        'password_hash' => planify_password_hash((string) ($input['password'] ?? '')),
        'status' => 'verified',
    ]);
    $token = planify_auth_issue_session($userId, '127.0.0.1', 'planify-frontend');
    return ['status' => 'ok', 'token' => $token, 'userId' => $userId];
}

function auth_login(array $input): array
{
    $result = planify_auth_attempt_login(
        (string) ($input['identity'] ?? ''),
        (int) ($input['tenant_id'] ?? 1),
        (string) ($input['password'] ?? '')
    );
    if ($result['status'] !== 'ok') {
        return ['status' => 'error', 'error' => $result['error']];
    }
    return ['status' => 'ok', 'token' => $result['token'], 'userId' => $result['userId']];
}

function auth_logout(array $input): array
{
    $token = (string) ($input['token'] ?? '');
    if ($token !== '') {
        planify_auth_revoke_session($token);
    }
    return ['status' => 'ok', 'revoked' => true];
}

function auth_me(array $input): array
{
    $token = (string) ($input['token'] ?? '');
    $userId = planify_auth_validate_session($token);
    if ($userId === null) {
        return ['status' => 'error', 'error' => 'Session expired. Sign in again.'];
    }
    $tenantId = planify_auth_tenant_id_for_user($userId);
    $user = $tenantId !== null ? planify_user_find($userId, $tenantId) : null;
    if ($user === null) {
        return ['status' => 'error', 'error' => 'Account not found.'];
    }
    return ['status' => 'ok', 'userId' => $userId, 'tenantId' => $tenantId, 'email' => (string) $user['email']];
}
