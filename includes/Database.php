<?php
// TEMPO — database access layer (foundation, Phase 1)
// PDO singleton + migration runner. SQLite for local dev, MySQL/MariaDB in
// production (same code path; only the DSN differs). No ORM, prepared statements
// only — see docs/DATABASE.md.

declare(strict_types=1);

const TEMPO_MIGRATIONS_TABLE = 'schema_migrations';

function tempo_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $driver = strtolower((string) getenv('TEMPO_DB_DRIVER'));
    if ($driver === 'mysql') {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            (string) getenv('TEMPO_DB_HOST'),
            (int) getenv('TEMPO_DB_PORT'),
            (string) getenv('TEMPO_DB_NAME')
        );
        $pdo = new PDO(
            $dsn,
            (string) getenv('TEMPO_DB_USER'),
            (string) getenv('TEMPO_DB_PASS'),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        return $pdo;
    }
    $path = (string) getenv('TEMPO_DB_SQLITE') ?: __DIR__ . '/../storage/tempo.db';
    $pdo = new PDO('sqlite:' . $path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
}

function tempo_migration_versions(): array
{
    $stmt = tempo_db()->prepare(
        'SELECT version FROM ' . TEMPO_MIGRATIONS_TABLE . ' ORDER BY version'
    );
    $stmt->execute();
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $out[] = (string) $row['version'];
    }
    return $out;
}

function tempo_migrate(string $direction = 'up'): array
{
    $pdo = tempo_db();
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS ' . TEMPO_MIGRATIONS_TABLE . ' ('
        . 'version VARCHAR(32) NOT NULL PRIMARY KEY, '
        . 'applied_at DATETIME NOT NULL)'
    );
    $applied = tempo_migration_versions();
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
                'INSERT INTO ' . TEMPO_MIGRATIONS_TABLE . ' (version, applied_at) VALUES (?, datetime(\'now\'))'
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
        $pdo->prepare('DELETE FROM ' . TEMPO_MIGRATIONS_TABLE . ' WHERE version = ?')->execute([$version]);
        $ran[] = $version;
    }
    return $ran;
}
