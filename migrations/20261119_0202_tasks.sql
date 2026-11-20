-- 20261119_0202_tasks.sql
-- Phase 2 slice 2: task persistence (user-owned planning entity).

START TRANSACTION;

CREATE TABLE tasks (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(255) NOT NULL,
  category VARCHAR(80) NULL,
  notes TEXT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'To do',
  priority VARCHAR(8) NOT NULL DEFAULT 'Medium',
  due_at DATE NULL,
  estimate_min INT NOT NULL DEFAULT 0,
  course_id BIGINT NULL,
  project_id BIGINT NULL,
  position INT NOT NULL DEFAULT 0,
  completed_at DATETIME NULL,
  deleted_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_tasks_tenant_user (tenant_id, user_id, status, due_at),
  CONSTRAINT fk_tasks_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_tasks_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

COMMIT;
