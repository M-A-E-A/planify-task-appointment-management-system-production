-- 20261119_0304_notifications_down.sql
-- Phase 3 slice 4: reverse of the notifications schema.

START TRANSACTION;

ALTER TABLE notification_prefs DROP FOREIGN KEY fk_notification_prefs_user;
ALTER TABLE notification_prefs DROP FOREIGN KEY fk_notification_prefs_tenant;
DROP TABLE IF EXISTS notification_prefs;
ALTER TABLE notifications DROP FOREIGN KEY fk_notifications_user;
ALTER TABLE notifications DROP FOREIGN KEY fk_notifications_tenant;
DROP TABLE IF EXISTS notifications;

COMMIT;
