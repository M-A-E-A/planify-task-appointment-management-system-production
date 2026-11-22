<?php
// TEMPO — tenant data access (Phase 1 foundation).
declare(strict_types=1);

function tempo_tenant_by_slug(string $slug): ?array
{
    $stmt = tempo_db()->prepare('SELECT * FROM tenants WHERE slug = ? LIMIT 1');
    $stmt->execute([$slug]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function tempo_tenant_by_id(int $id): ?array
{
    $stmt = tempo_db()->prepare('SELECT * FROM tenants WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function tempo_tenant_create(array $data): int
{
    $stmt = tempo_db()->prepare(
        'INSERT INTO tenants (tenant_id, name, slug, status, plan, region, locale_default, branding, custom_domain, limits, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, datetime(\'now\'), datetime(\'now\'))'
    );
    $stmt->execute([
        $data['tenant_id'],
        $data['name'],
        $data['slug'],
        $data['status'] ?? 'active',
        $data['plan'] ?? 'pilot',
        $data['region'] ?? 'ma-west',
        $data['locale_default'] ?? 'en',
        $data['branding'] ?? null,
        $data['custom_domain'] ?? null,
        $data['limits'] ?? null,
    ]);
    return (int) tempo_db()->lastInsertId();
}
