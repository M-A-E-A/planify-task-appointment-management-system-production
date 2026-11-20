const fs = require('fs');
const p = 'docs/CHANGELOG.md';
let s = fs.readFileSync(p, 'utf8');

const dash = '\u2014';
const arrow = '\u2192';
const chainOld = '- **Phase 4 frontend/i18n/RTL slice chain delivered (slices 1\u201312):** i18n core ' + arrow + ' extraction ' + arrow + ' kanban/feedback copy ' + arrow + ' RTL foundation ' + arrow + ' key-completeness ' + arrow + ' nav labels ' + arrow + ' FR completion ' + arrow + ' branding/custom-domain admin API ' + arrow + ' full RTL polish ' + arrow + ' analytics backend ' + arrow + ' export/deletion. Remaining: hardening, performance, load test.';
const chainNew = '- **Phase 4 frontend/i18n/RTL slice chain delivered (slices 1\u201313):** i18n core ' + arrow + ' extraction ' + arrow + ' kanban/feedback copy ' + arrow + ' RTL foundation ' + arrow + ' key-completeness ' + arrow + ' nav labels ' + arrow + ' FR completion ' + arrow + ' branding/custom-domain admin API ' + arrow + ' full RTL polish ' + arrow + ' analytics backend ' + arrow + ' export/deletion ' + arrow + ' API security headers. Remaining: performance, load test.';

if (!s.includes(chainOld)) {
  console.log('CHAIN_OLD_NOT_FOUND');
} else {
  s = s.replace(chainOld, chainNew);
  const bulletOld = '- Delivered: Phase 4 slice 12 - export/deletion (GDPR): migrations `20261119_0305_governance.sql` + `_down.sql` (`data_exports`, `deletion_requests`); `controllers/AdminController.php` gained `admin_exports`, `admin_export_create`, `admin_deletion_create` (admin-gated, tenant-scoped); `api/v1/index.php` dispatcher gained `GET/POST /api/v1/admin/exports`, `POST /api/v1/admin/deletion`.';
  const bulletNew = bulletOld + '\n- Delivered: Phase 4 slice 13 - API hardening: security headers added to `planify_api_json` in `api/v1/index.php` (X-Content-Type-Options, X-Frame-Options: DENY, Referrer-Policy, Cache-Control: no-store, private).';
  if (!s.includes(bulletOld)) {
    console.log('BULLET_OLD_NOT_FOUND');
  } else {
    s = s.replace(bulletOld, bulletNew);
    fs.writeFileSync(p, s);
    console.log('ALL_OK');
  }
}
