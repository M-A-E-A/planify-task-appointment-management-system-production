-- 20261119_0301_bookings_down.sql
-- Phase 3 slice 1: reverse of the bookings schema.

START TRANSACTION;

ALTER TABLE bookings DROP FOREIGN KEY fk_bookings_student;
ALTER TABLE bookings DROP FOREIGN KEY fk_bookings_teacher;
ALTER TABLE bookings DROP FOREIGN KEY fk_bookings_slot;
ALTER TABLE bookings DROP FOREIGN KEY fk_bookings_tenant;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS slots;

COMMIT;
