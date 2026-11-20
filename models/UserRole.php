<?php
// PLANIFY — user role data access (Phase 1 foundation).
declare(strict_types=1);

function planify_user_roles(int $userId): array
{
    $stmt = planify_db()->prepare('SELECT * FROM user_roles WHERE user_id = ?');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function planify_user_assign_role(int $userId, string $role, string $scope = 'tenant'): void
{
    $stmt = planify_db()->prepare('INSERT INTO user_roles (user_id, role, scope, created_at) VALUES (?, ?, ?, datetime(\'now\'))');
    $stmt->execute([$userId, $role, $scope]);
}
