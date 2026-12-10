// Print every scheme's derived tokens for a palette and any failing checks, to compare with the owner's file.
import fs from 'node:fs'; import { createRequire } from 'node:module'; import path from 'node:path';
const [tgColors, file, pal = 'original'] = process.argv.slice(2);
const req = createRequire(path.join(tgColors, 'x.js'));
const CORE = JSON.parse(fs.readFileSync(path.join(tgColors, 'glowply-colors.json'), 'utf8'));
const engine = req('./colors-engine.js').create(CORE);
const tpl = JSON.parse(fs.readFileSync(file, 'utf8'));
const p = tpl.palettes.find((x) => x.id === pal);
const out = engine.derive(p.inputs, tpl.extras, tpl.pins, {});
const keys = ['bg','text','surface','text-muted','border','border-strong','on-brand','button','button-hover','accent','on-accent', ...Object.keys(tpl.extras)];
for (const [name, toks] of Object.entries(out.schemes)) console.log(name.padEnd(9), keys.map(k => `${k}=${toks[k]}`).join(' '));
console.log('fails', JSON.stringify(engine.check(out.schemes, tpl.extras).filter(r => r.status === 'fail').map(r => `${r.scheme}:${r.fg}/${r.bg}=${r.ratio.toFixed(2)}`)));
