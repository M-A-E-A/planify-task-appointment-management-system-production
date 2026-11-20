const fs = require('fs');
const p = 'docs/CHANGELOG.md';
let s = fs.readFileSync(p, 'utf8');
const from = 'dispatcher gained `GET /api/v1/admin/analytics`.';
const to = 'dispatcher gained `GET /api/v1/admin/analytics`.\n- Delivered: Phase 4 slice 12 - export/deletion (GDPR): migrations `20261119_0305_governance.sql` + `_down.sql` (`data_exports`, `deletion_requests`); `controllers/AdminController.php` gained `admin_exports`, `admin_export_create`, `admin_deletion_create` (admin-gated, tenant-scoped); `api/v1/index.php` dispatcher gained `GET/POST /api/v1/admin/exports`, `POST /api/v1/admin/deletion`.';
if (!s.includes(from)) {
  console.log('OLD NOT FOUND');
} else {
  s = s.replace(from, to);
  fs.writeFileSync(p, s);
  console.log('REPLACED_OK');
}
