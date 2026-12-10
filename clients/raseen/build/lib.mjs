// Runs Breakdance/Glowply abilities on the RASEEN library subsite over SSH (tools/ssh-ability.sh), and keeps
// the ids the build makes in made.json, so a step that already ran is not run twice.
import { spawnSync } from 'node:child_process';
import { readFileSync, writeFileSync, mkdtempSync, existsSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

export const here = dirname(fileURLToPath(import.meta.url));
const fwd = (p) => p.split('\\').join('/');
const tool = fwd(join(here, '../../../tools/ssh-ability.sh'));
// The library server (user@host) comes from LIBRARY_SSH, so it stays out of this public repo.
export const TARGET = process.env.LIBRARY_SSH;
if (!TARGET) { console.error('Set LIBRARY_SSH=<user@host> (the library server)'); process.exit(2); }
export const WP_URL = 'https://glowplylibrary.com/raseen/';
const tmp = mkdtempSync(join(tmpdir(), 'raseen-'));
let n = 0;
export const run = (ability, params = null) => {
  const args = [tool, TARGET, ability];
  if (params) { const f = join(tmp, `p${++n}.json`); writeFileSync(f, JSON.stringify(params)); args.push(fwd(f)); }
  const r = spawnSync('sh', args, { env: { ...process.env, WP_URL }, encoding: 'utf8', maxBuffer: 256 << 20 });
  if (r.status !== 0) throw new Error(`${ability}: ${r.stderr || r.stdout}`);
  let out;
  try { out = JSON.parse(r.stdout); } catch { throw new Error(`${ability}: not JSON: ${r.stdout.slice(0, 500)}`); }
  if (out && out.error) throw new Error(`${ability}: ${JSON.stringify(out).slice(0, 2000)}`);
  return out;
};
export const read = (f) => readFileSync(join(here, f), 'utf8');
const madeFile = join(here, 'made.json');
export const made = existsSync(madeFile) ? JSON.parse(readFileSync(madeFile, 'utf8')) : {};
export const save = () => writeFileSync(madeFile, JSON.stringify(made, null, 1) + '\n');
