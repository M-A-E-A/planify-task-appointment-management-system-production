const fs = require('fs');
const p = fs.readFileSync('docs/PHASE-PLAN.md', 'utf8');
const from = 'Phase 4 delivered through slice 13 (i18n/RTL/nav-labels/FR/branding/RTL-polish/analytics/export-deletion/API-security-headers chain delivered; remaining: performance, load test); Phase 5 delivered through slice 6;';
const to = 'Phase 4 delivered through slice 14 (i18n/RTL/nav-labels/FR/branding/RTL-polish/analytics/export-deletion/API-security-headers/performance-indexes chain delivered; remaining: load test); Phase 5 delivered through slice 6;';
if (!p.includes(from)) { console.log('OLD_NOT_FOUND'); } else { fs.writeFileSync('docs/PHASE-PLAN.md', p.replace(from, to)); console.log('P_OK'); }
