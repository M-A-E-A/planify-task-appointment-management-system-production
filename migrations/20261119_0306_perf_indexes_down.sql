-- 20261119_0306_perf_indexes_down.sql
-- Phase 4 slice 14: reverse of the performance index additions.

START TRANSACTION;

DROP INDEX IF EXISTS idx_bookings_tenant ON bookings;
DROP INDEX IF EXISTS idx_slots_tenant ON slots;

COMMIT;
