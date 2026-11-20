-- 20261119_0302_availability_down.sql
-- Phase 3 slice 2: reverse of the availability schema.

START TRANSACTION;

ALTER TABLE availability_exceptions DROP FOREIGN KEY fk_availability_exception_user;
ALTER TABLE availability_exceptions DROP FOREIGN KEY fk_availability_exception_tenant;
DROP TABLE IF EXISTS availability_exceptions;
ALTER TABLE availability_rules DROP FOREIGN KEY fk_availability_user;
ALTER TABLE availability_rules DROP FOREIGN KEY fk_availability_tenant;
DROP TABLE IF EXISTS availability_rules;

COMMIT;
