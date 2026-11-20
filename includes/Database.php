<?php
// PLANIFY — database access layer (foundation, Phase 1)
// PDO singleton + migration runner. SQLite for local dev, MySQL/MariaDB in
// production (same code path; only the DSN differs). No ORM, prepared statements
// only — see docs/DATABASE.md.

declare(strict_types=1);

const PLANIFY_MIGRATIONS_TABLE = 'schema_migrations';

function planify_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $driver = strtolower((string) getenv('PLANIFY_DB_DRIVER'));
    if ($driver === 'mysql') {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            (string) getenv('PLANIFY_DB_HOST'),
            (int) getenv('PLANIFY_DB_PORT'),
            (string) getenv('PLANIFY_DB_NAME')
        );
        $pdo = new PDO(
            $dsn,
            (string) getenv('PLANIFY_DB_USER'),
            (string) getenv('PLANIFY_DB_PASS'),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        return $pdo;
    }
    $path = (string) getenv('PLANIFY_DB_SQLITE') ?: __DIR__ . '/../storage/planify.db';
    $pdo = new PDO('sqlite:' . $path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
}

function planify_migration_versions(): array
{
    $stmt = planify_db()->prepare(
        'SELECT version FROM ' . PLANIFY_MIGRATIONS_TABLE . ' ORDER BY version'
    );
    $stmt->execute();
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $out[] = (string) $row['version'];
    }
    return $out;
}

function planify_migrate(string $direction = 'up'): array
{
    $pdo = planify_db();
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS ' . PLANIFY_MIGRATIONS_TABLE . ' ('
        . 'version VARCHAR(32) NOT NULL PRIMARY KEY, '
        . 'applied_at DATETIME NOT NULL)'
    );
    $applied = planify_migration_versions();
    if ($direction === 'up') {
        $ran = [];
        foreach (glob(__DIR__ . '/../migrations/*.sql') ?: [] as $file) {
            $version = basename($file, '.sql');
            if (in_array($version, $applied, true)) {
                continue;
            }
            $pdo->exec('START TRANSACTION');
            $pdo->exec((string) file_get_contents($file));
            $pdo->exec('COMMIT');
            $pdo->prepare(
                'INSERT INTO ' . PLANIFY_MIGRATIONS_TABLE . ' (version, applied_at) VALUES (?, datetime(\'now\'))'
            )->execute([$version]);
            $ran[] = $version;
        }
        return $ran;
    }
    $ran = [];
    foreach (array_reverse($applied) as $version) {
        $downFile = __DIR__ . '/../migrations/' . $version . '_down.sql';
        if (!is_file($downFile)) {
            continue;
        }
        $pdo->exec('START TRANSACTION');
        $pdo->exec((string) file_get_contents($downFile));
        $pdo->exec('COMMIT');
        $pdo->prepare('DELETE FROM ' . PLANIFY_MIGRATIONS_TABLE . ' WHERE version = ?')->execute([$version]);
        $ran[] = $version;
    }
    return $ran;
}
