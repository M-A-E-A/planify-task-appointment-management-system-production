const fs = require('fs');
const css = fs.readFileSync('public/assets/css/planify.css', 'utf8');
let depth = 0;
let line = 1;
const problems = [];
for (let i = 0; i < css.length; i++) {
  const c = css[i];
  if (c === '\n') line++;
  if (c === '{') depth++;
  if (c === '}') {
    depth--;
    if (depth < 0) problems.push(`Unbalanced } at line ${line}`);
  }
}
console.log('Final depth:', depth);
console.log('Problems:', problems.length ? problems : 'none');
