-- 20261119_0202_tasks_down.sql
-- Phase 2 slice 2: reverse of the task table.

START TRANSACTION;

ALTER TABLE tasks DROP FOREIGN KEY fk_tasks_user;
ALTER TABLE tasks DROP FOREIGN KEY fk_tasks_tenant;
DROP TABLE IF EXISTS tasks;

COMMIT;
