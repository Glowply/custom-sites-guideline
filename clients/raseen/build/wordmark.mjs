// Renders the header wordmark of the owner's file (.logo: "RASEEN", Alexandria 700, 30px, letter-spacing .14em,
// direction ltr, #111) as a transparent PNG at 3x, for the SiteLogo element (OWNER-RULES: the logo is SiteLogo,
// never typed). The PNG's box is the logo's own line box in the file (trailing letter-spacing included), so the
// SiteLogo at the printed CSS width sits exactly where the file's text sat.
//   node wordmark.mjs <out.png>     → prints the CSS width and height
import { spawn } from 'node:child_process';
import { mkdtempSync, writeFileSync, existsSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { pathToFileURL } from 'node:url';

const out = process.argv[2];
if (!out) { console.error('usage: node wordmark.mjs <out.png>'); process.exit(2); }
const CHROME = process.env.CHROME || ['C:/Program Files/Google/Chrome/Application/chrome.exe',
  'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe', '/usr/bin/google-chrome'].find(existsSync);
const dir = mkdtempSync(join(tmpdir(), 'wordmark-'));
const page = join(dir, 'w.html');
writeFileSync(page, `<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8">
<link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@700&display=block" rel="stylesheet">
<style>html,body{margin:0;background:transparent}body{font-family:'Alexandria',sans-serif;color:#111;-webkit-font-smoothing:antialiased}
.logo{display:inline-block;font-size:30px;font-weight:700;letter-spacing:.14em;direction:ltr}</style></head>
<body><span class="logo" id="l">RASEEN</span></body></html>`);

const port = 9800 + Math.floor(Math.random() * 100);
const chrome = spawn(CHROME, ['--headless=new', `--remote-debugging-port=${port}`, `--user-data-dir=${join(dir, 'p')}`,
  '--no-first-run', '--hide-scrollbars', 'about:blank'], { stdio: 'ignore' });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let wsUrl;
for (let i = 0; i < 50 && !wsUrl; i++) {
  try { wsUrl = (await (await fetch(`http://127.0.0.1:${port}/json/list`)).json()).find((t) => t.type === 'page')?.webSocketDebuggerUrl; } catch { }
  if (!wsUrl) await sleep(200);
}
const ws = new WebSocket(wsUrl);
await new Promise((r) => ws.addEventListener('open', r, { once: true }));
let id = 0; const pending = new Map(); let loaded = false;
ws.addEventListener('message', (m) => { const msg = JSON.parse(m.data);
  if (msg.id && pending.has(msg.id)) { const p = pending.get(msg.id); pending.delete(msg.id); msg.error ? p.rej(new Error(msg.error.message)) : p.res(msg.result); }
  else if (msg.method === 'Page.loadEventFired') loaded = true; });
const send = (method, params = {}) => new Promise((res, rej) => { const i = ++id; pending.set(i, { res, rej }); ws.send(JSON.stringify({ id: i, method, params })); });
await send('Page.enable');
await send('Emulation.setDeviceMetricsOverride', { width: 600, height: 200, deviceScaleFactor: 3, mobile: false });
await send('Emulation.setDefaultBackgroundColorOverride', { color: { r: 0, g: 0, b: 0, a: 0 } });
await send('Page.navigate', { url: pathToFileURL(page).href });
for (let i = 0; i < 100 && !loaded; i++) await sleep(100);
const r = (await send('Runtime.evaluate', { expression: `document.fonts.ready.then(() => { const b = document.getElementById('l').getBoundingClientRect();
  return { x: b.x, y: b.y, w: b.width, h: b.height, font: document.fonts.check('700 30px Alexandria') }; })`, awaitPromise: true, returnByValue: true })).result.value;
if (!r.font) { console.error('Alexandria did not load'); chrome.kill(); process.exit(1); }
const shot = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false, clip: { x: r.x, y: r.y, width: r.w, height: r.h, scale: 1 } });
writeFileSync(out, Buffer.from(shot.data, 'base64'));
console.log(JSON.stringify({ out, cssWidth: +r.w.toFixed(2), cssHeight: +r.h.toFixed(2) }));
ws.close(); chrome.kill();
process.exit(0);
