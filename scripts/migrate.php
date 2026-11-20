<?php
// PLANIFY — one-shot migration runner (Phase 5 slice 2).
// Usage: php scripts/migrate.php up|down
declare(strict_types=1);

require_once __DIR__ . '/../includes/Database.php';

$direction = $argv[1] ?? 'up';
$ran = planify_migrate($direction);
echo json_encode(['direction' => $direction, 'migrations' => $ran]);
