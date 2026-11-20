-- 20261119_0001_core_schema_down.sql
-- Phase 1 greenfield foundation: reverse of the core schema.

START TRANSACTION;

ALTER TABLE sessions DROP FOREIGN KEY fk_sessions_user;
ALTER TABLE email_verifications DROP FOREIGN KEY fk_email_verifications_user;
ALTER TABLE password_resets DROP FOREIGN KEY fk_password_resets_user;
ALTER TABLE user_roles DROP FOREIGN KEY fk_user_roles_user;
ALTER TABLE users DROP FOREIGN KEY fk_users_tenant;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS sessions;
DROP TABLE IF EXISTS email_verifications;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS user_roles;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS tenants;

COMMIT;
