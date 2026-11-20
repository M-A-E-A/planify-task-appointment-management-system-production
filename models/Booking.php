<?php
// PLANIFY — booking data access (Phase 3 slice 1).
declare(strict_types=1);

function planify_slot_find(int $slotId, int $tenantId): ?array
{
    $stmt = planify_db()->prepare(
        'SELECT * FROM slots WHERE id = ? AND tenant_id = ? LIMIT 1'
    );
    $stmt->execute([$slotId, $tenantId]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function planify_booking_create(array $data): array
{
    $pdo = planify_db();
    $pdo->beginTransaction();
    try {
        // Row locking for capacity check (MySQL/MariaDB); SQLite ignores the syntax path differences via driver flag.
        $slotSql = 'SELECT * FROM slots WHERE id = ?';
        if (strtolower((string) getenv('PLANIFY_DB_DRIVER')) === 'mysql') {
            $slotSql .= ' FOR UPDATE';
        }
        $stmt = $pdo->prepare($slotSql);
        $stmt->execute([$data['slot_id']]);
        $slot = $stmt->fetch();
        if ($slot === null) {
            $pdo->rollBack();
            return ['status' => 'error', 'error' => 'Slot not found.'];
        }
        if ((int) $slot['teacher_user_id'] !== (int) $data['teacher_user_id']) {
            $pdo->rollBack();
            return ['status' => 'error', 'error' => 'Slot does not match the teacher.'];
        }
        $countStmt = $pdo->prepare(
            'SELECT COUNT(*) AS c FROM bookings WHERE slot_id = ? AND status IN (\'pending\', \'confirmed\') AND deleted_at IS NULL'
        );
        $countStmt->execute([$data['slot_id']]);
        $count = (int) $countStmt->fetch()['c'];
        if ($count >= (int) $slot['capacity']) {
            $pdo->rollBack();
            return ['status' => 'error', 'error' => 'Slot is fully booked.'];
        }
        $stmt = $pdo->prepare(
            'INSERT INTO bookings (tenant_id, teacher_user_id, student_user_id, slot_id, topic, notes, status, created_at, updated_at, deleted_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, datetime(\'now\'), datetime(\'now\'), NULL)'
        );
        $stmt->execute([
            $data['tenant_id'],
            $data['teacher_user_id'],
            $data['student_user_id'],
            $data['slot_id'],
            $data['topic'] ?? null,
            $data['notes'] ?? null,
            'pending',
        ]);
        $bookingId = (int) $pdo->lastInsertId();
        $pdo->commit();
        return ['status' => 'ok', 'bookingId' => $bookingId];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function planify_booking_cancel(int $bookingId, int $tenantId, int $userId): bool
{
    $stmt = planify_db()->prepare(
        'SELECT * FROM bookings WHERE id = ? AND tenant_id = ? AND student_user_id = ? LIMIT 1'
    );
    $stmt->execute([$bookingId, $tenantId, $userId]);
    $row = $stmt->fetch();
    if ($row === false) {
        return false;
    }
    $upd = planify_db()->prepare('UPDATE bookings SET status = \'cancelled\', updated_at = datetime(\'now\') WHERE id = ?');
    $upd->execute([$bookingId]);
    return true;
}

function planify_slots_generate(int $tenantId, int $teacherUserId, string $from, string $to): array
{
    $rules = planify_availability_rules($tenantId, $teacherUserId);
    $exceptions = planify_availability_exceptions($tenantId, $teacherUserId);
    $created = 0;
    $cursor = new DateTimeImmutable($from);
    $end = new DateTimeImmutable($to);
    for ($d = $cursor; $d <= $end; $d = $d->modify('+1 day')) {
        $iso = $d->format('Y-m-d');
        $dow = (int) $d->format('N');
        foreach ($rules as $r) {
            if ((int) $r['weekday'] !== $dow) {
                continue;
            }
            $startMin = (int) $r['start_min'];
            $endMin = (int) $r['end_min'];
            $skipped = false;
            foreach ($exceptions as $e) {
                if ($e['date'] === $iso && (int) $e['start_min'] < $endMin && (int) $e['end_min'] > $startMin) {
                    $skipped = true;
                    break;
                }
            }
            if ($skipped) {
                continue;
            }
            $fmt = static fn (int $mins): string => sprintf('%02d:%02d', intdiv($mins, 60), $mins % 60);
            $slotStart = $iso . 'T' . $fmt($startMin);
            $slotEnd = $iso . 'T' . $fmt($endMin);
            $exists = planify_db()->prepare('SELECT id FROM slots WHERE tenant_id = ? AND teacher_user_id = ? AND date = ? AND start_min = ? LIMIT 1');
            $exists->execute([$tenantId, $teacherUserId, $iso, $startMin]);
            if ($exists->fetch() !== false) {
                continue;
            }
            $ins = planify_db()->prepare(
                'INSERT INTO slots (tenant_id, teacher_user_id, date, start_min, end_min, capacity, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, 1, \'open\', datetime(\'now\'), datetime(\'now\'))'
            );
            $ins->execute([$tenantId, $teacherUserId, $iso, $startMin, $endMin]);
            $created++;
        }
    }
    return ['status' => 'ok', 'created' => $created];
}
