-- 20261119_0305_governance_down.sql
-- Phase 4 slice 12: reverse of the governance schema.

START TRANSACTION;

DROP TABLE IF EXISTS deletion_requests;
DROP TABLE IF EXISTS data_exports;

COMMIT;
