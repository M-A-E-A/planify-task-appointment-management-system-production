<?php
// PLANIFY — availability data access (Phase 3 slice 2).
declare(strict_types=1);

function planify_availability_rules(int $tenantId, int $teacherUserId): array
{
    $stmt = planify_db()->prepare(
        'SELECT * FROM availability_rules WHERE tenant_id = ? AND user_id = ? ORDER BY weekday'
    );
    $stmt->execute([$tenantId, $teacherUserId]);
    return $stmt->fetchAll();
}

function planify_availability_rule_upsert(int $tenantId, int $teacherUserId, int $weekday, int $startMin, int $endMin, string $name): ?array
{
    $find = planify_db()->prepare('SELECT * FROM availability_rules WHERE tenant_id = ? AND user_id = ? AND weekday = ? LIMIT 1');
    $find->execute([$tenantId, $teacherUserId, $weekday]);
    $existing = $find->fetch();
    if ($existing !== false) {
        $upd = planify_db()->prepare('UPDATE availability_rules SET name = ?, start_min = ?, end_min = ?, updated_at = datetime(\'now\') WHERE id = ?');
        $upd->execute([$name, $startMin, $endMin, (int) $existing['id']]);
        $stmt = planify_db()->prepare('SELECT * FROM availability_rules WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $existing['id']]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }
    $ins = planify_db()->prepare(
        'INSERT INTO availability_rules (tenant_id, user_id, name, kind, weekday, start_min, end_min, created_at, updated_at)
         VALUES (?, ?, ?, \'weekly\', ?, ?, ?, datetime(\'now\'), datetime(\'now\'))'
    );
    $ins->execute([$tenantId, $teacherUserId, $name, $weekday, $startMin, $endMin]);
    $id = (int) planify_db()->lastInsertId();
    $stmt = planify_db()->prepare('SELECT * FROM availability_rules WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function planify_availability_exceptions(int $tenantId, int $teacherUserId): array
{
    $stmt = planify_db()->prepare(
        'SELECT * FROM availability_exceptions WHERE tenant_id = ? AND user_id = ? ORDER BY date, start_min'
    );
    $stmt->execute([$tenantId, $teacherUserId]);
    return $stmt->fetchAll();
}

function planify_availability_exception_create(int $tenantId, int $teacherUserId, string $date, int $startMin, int $endMin, ?string $reason): ?array
{
    $stmt = planify_db()->prepare(
        'INSERT INTO availability_exceptions (tenant_id, user_id, date, start_min, end_min, reason, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, datetime(\'now\'), datetime(\'now\'))'
    );
    $stmt->execute([$tenantId, $teacherUserId, $date, $startMin, $endMin, $reason]);
    $id = (int) planify_db()->lastInsertId();
    $sel = planify_db()->prepare('SELECT * FROM availability_exceptions WHERE id = ? LIMIT 1');
    $sel->execute([$id]);
    $row = $sel->fetch();
    return $row === false ? null : $row;
}
