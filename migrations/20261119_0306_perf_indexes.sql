-- 20261119_0306_perf_indexes.sql
-- Phase 4 slice 14: performance — tenant-scoped booking/slot lookup indexes.

START TRANSACTION;

CREATE INDEX idx_bookings_tenant ON bookings (tenant_id, deleted_at);
CREATE INDEX idx_slots_tenant ON slots (tenant_id, teacher_user_id, date);

COMMIT;
