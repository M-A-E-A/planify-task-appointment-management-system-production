const fs = require('fs');
const src = fs.readFileSync('public/assets/js/i18n.js', 'utf8');
const enBlock = src.split('const en = {')[1].split('};')[0];
const frBlock = src.split('const fr = {')[1].split('};')[0];
function keys(block) {
  const out = new Set();
  for (const line of block.split('\n')) {
    const t = line.trim();
    const m = t.match(/^'([^']+)'/);
    if (m) out.add(m[1]);
  }
  return out;
}
const en = keys(enBlock);
const fr = keys(frBlock);
const missing = [...en].filter((k) => !fr.has(k));
const extra = [...fr].filter((k) => !en.has(k));
console.log('EN-only (missing FR):', missing);
console.log('FR-only (extra):', extra);
