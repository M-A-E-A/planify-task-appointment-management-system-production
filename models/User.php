<?php
// PLANIFY — user data access (Phase 1 foundation).
declare(strict_types=1);

function planify_user_find_by_tenant_email(int $tenantId, string $email): ?array
{
    $stmt = planify_db()->prepare('SELECT * FROM users WHERE tenant_id = ? AND email = ? LIMIT 1');
    $stmt->execute([$tenantId, $email]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function planify_user_find_by_tenant_username(int $tenantId, string $username): ?array
{
    $stmt = planify_db()->prepare('SELECT * FROM users WHERE tenant_id = ? AND username = ? LIMIT 1');
    $stmt->execute([$tenantId, $username]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function planify_user_create(array $data): int
{
    $stmt = planify_db()->prepare(
        'INSERT INTO users (tenant_id, first_name, last_name, username, email, phone, password_hash, status, locale, timezone, email_verified_at, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, datetime(\'now\'), datetime(\'now\'))'
    );
    $stmt->execute([
        $data['tenant_id'],
        $data['first_name'],
        $data['last_name'],
        $data['username'],
        $data['email'],
        $data['phone'] ?? null,
        $data['password_hash'],
        $data['status'] ?? 'pending',
        $data['locale'] ?? 'en',
        $data['timezone'] ?? 'Africa/Casablanca',
        $data['email_verified_at'] ?? null,
    ]);
    return (int) planify_db()->lastInsertId();
}

function planify_user_find(int $id, int $tenantId): ?array
{
    $stmt = planify_db()->prepare('SELECT * FROM users WHERE id = ? AND tenant_id = ? LIMIT 1');
    $stmt->execute([$id, $tenantId]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function planify_user_set_password(int $id, string $passwordHash): void
{
    $stmt = planify_db()->prepare('UPDATE users SET password_hash = ?, updated_at = datetime(\'now\') WHERE id = ?');
    $stmt->execute([$passwordHash, $id]);
}

function planify_user_set_email_verified(int $id, ?string $at): void
{
    $stmt = planify_db()->prepare('UPDATE users SET email_verified_at = ?, status = \'verified\', updated_at = datetime(\'now\') WHERE id = ?');
    $stmt->execute([$at, $id]);
}

function planify_user_has_role(int $userId, string $role): bool
{
    $stmt = planify_db()->prepare(
        'SELECT id FROM user_roles WHERE user_id = ? AND role = ? AND scope IN (\'tenant\', \'platform\') LIMIT 1'
    );
    $stmt->execute([$userId, $role]);
    return $stmt->fetch() !== false;
}
