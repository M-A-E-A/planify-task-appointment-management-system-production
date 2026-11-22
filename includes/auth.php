<?php
// TEMPO — authentication service (Phase 1 foundation).
declare(strict_types=1);

const TEMPO_AUTH_LOCK_AFTER = 5;
const TEMPO_AUTH_LOCK_MINUTES = 15;
const TEMPO_AUTH_SESSION_TTL_DAYS = 30;

function tempo_password_hash(string $plain): string
{
    $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    return password_hash($plain, $algo);
}

function tempo_password_verify(string $hash, string $plain): bool
{
    return password_verify($plain, $hash);
}

function tempo_hash_token(string $raw): string
{
    return hash('sha256', $raw);
}

function tempo_auth_issue_session(int $userId, string $ip, string $userAgent): string
{
    $token = bin2hex(random_bytes(32));
    $stmt = tempo_db()->prepare(
        'INSERT INTO sessions (id, user_id, ip, user_agent, issued_at, expires_at, last_seen_at)
         VALUES (?, ?, ?, ?, datetime(\'now\'), datetime(\'now\', \'+30 days\'), datetime(\'now\'))'
    );
    $stmt->execute([$token, $userId, $ip, $userAgent]);
    return $token;
}

function tempo_auth_validate_session(string $token): ?int
{
    $stmt = tempo_db()->prepare(
        'SELECT user_id FROM sessions WHERE id = ? AND expires_at > datetime(\'now\') LIMIT 1'
    );
    $stmt->execute([$token]);
    $row = $stmt->fetch();
    if ($row === false) {
        return null;
    }
    tempo_db()->prepare('UPDATE sessions SET last_seen_at = datetime(\'now\') WHERE id = ?')->execute([$token]);
    return (int) $row['user_id'];
}

function tempo_auth_revoke_session(string $token): void
{
    tempo_db()->prepare('DELETE FROM sessions WHERE id = ?')->execute([$token]);
}

function tempo_auth_create_password_reset(int $userId, string $tokenHash, string $expiresAtIso): int
{
    $stmt = tempo_db()->prepare(
        'INSERT INTO password_resets (user_id, token_hash, expires_at, consumed_at, created_at)
         VALUES (?, ?, ?, NULL, datetime(\'now\'))'
    );
    $stmt->execute([$userId, $tokenHash, $expiresAtIso]);
    return (int) tempo_db()->lastInsertId();
}

function tempo_auth_consume_password_reset(int $resetId): void
{
    tempo_db()->prepare('UPDATE password_resets SET consumed_at = datetime(\'now\') WHERE id = ?')->execute([$resetId]);
}

function tempo_auth_create_email_verification(int $userId, string $tokenHash, string $expiresAtIso): int
{
    $stmt = tempo_db()->prepare(
        'INSERT INTO email_verifications (user_id, token_hash, expires_at, consumed_at, created_at)
         VALUES (?, ?, ?, NULL, datetime(\'now\'))'
    );
    $stmt->execute([$userId, $tokenHash, $expiresAtIso]);
    return (int) tempo_db()->lastInsertId();
}

function tempo_auth_consume_email_verification(int $verId): void
{
    tempo_db()->prepare('UPDATE email_verifications SET consumed_at = datetime(\'now\') WHERE id = ?')->execute([$verId]);
}

function tempo_auth_latest_login_attempt(string $identity): ?array
{
    $stmt = tempo_db()->prepare('SELECT * FROM login_attempts WHERE identity = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$identity]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function tempo_auth_record_login_failure(string $identity): void
{
    $latest = tempo_auth_latest_login_attempt($identity);
    $attempts = ((int) ($latest['attempts'] ?? 0)) + 1;
    $lockedUntil = null;
    if ($attempts >= TEMPO_AUTH_LOCK_AFTER) {
        $lockedUntil = date('Y-m-d H:i:s', time() + TEMPO_AUTH_LOCK_MINUTES * 60);
    }
    if ($latest) {
        tempo_db()->prepare('UPDATE login_attempts SET attempts = ?, locked_until = ?, last_at = datetime(\'now\') WHERE id = ?')
            ->execute([$attempts, $lockedUntil, (int) $latest['id']]);
    } else {
        tempo_db()->prepare('INSERT INTO login_attempts (identity, attempts, locked_until, first_at, last_at) VALUES (?, ?, ?, datetime(\'now\'), datetime(\'now\'))')
            ->execute([$identity, $attempts, $lockedUntil]);
    }
}

function tempo_auth_record_login_success(string $identity, ?int $userId): void
{
    if ($userId === null) {
        return;
    }
    $latest = tempo_auth_latest_login_attempt($identity);
    if ($latest) {
        tempo_db()->prepare('UPDATE login_attempts SET attempts = 0, locked_until = NULL, last_at = datetime(\'now\') WHERE id = ?')
            ->execute([(int) $latest['id']]);
    }
}

function tempo_auth_tenant_id_for_user(int $userId): ?int
{
    $stmt = tempo_db()->prepare('SELECT tenant_id FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if ($user === false) {
        return null;
    }
    $stmt2 = tempo_db()->prepare('SELECT id FROM tenants WHERE id = ? LIMIT 1');
    $stmt2->execute([(int) $user['tenant_id']]);
    $tenant = $stmt2->fetch();
    return $tenant === false ? null : (int) $tenant['id'];
}

function tempo_auth_attempt_login(string $identity, int $tenantId, string $password): array
{
    $identity = trim($identity);
    $user = tempo_user_find_by_tenant_email($tenantId, $identity);
    if ($user === null) {
        $user = tempo_user_find_by_tenant_username($tenantId, $identity);
    }
    $latest = tempo_auth_latest_login_attempt($identity);
    $lockedUntil = $latest ? $latest['locked_until'] : null;
    if ($lockedUntil && strtotime((string) $lockedUntil) > time()) {
        return ['status' => 'locked', 'error' => 'Too many attempts. Try again later.'];
    }
    $invalid = ['status' => 'invalid', 'error' => 'Invalid credentials. Check your details and try again.'];
    if ($user === null || !tempo_password_verify((string) $user['password_hash'], $password)) {
        tempo_auth_record_login_failure($identity);
        return $invalid;
    }
    tempo_auth_record_login_success($identity, (int) $user['id']);
    $token = tempo_auth_issue_session((int) $user['id'], '127.0.0.1', 'tempo-frontend');
    return ['status' => 'ok', 'userId' => (int) $user['id'], 'token' => $token];
}
