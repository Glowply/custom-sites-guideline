// Full-page screenshots in headless Chrome over the DevTools protocol (no packages needed, Node 22+),
// with device emulation (not --window-size, which cuts RTL pages off: BUILD-NOTES.md, "Speed").
// For each width it reports sideways scroll, broken images and English letters in visible text.
//
//   node shot.mjs <url | file path> <out prefix> [widths, default 1440,390,320] [--rtl]
//   A fresh Chrome profile is used every run, so a site is always seen logged out.
//   --rtl sets <html dir="rtl" lang="ar"> before the shot: for an English-default build site
//   (the library) whose template is Arabic on the store.
//   CHROME=<path to chrome.exe> to override the browser.
import { spawn } from 'node:child_process';
import { mkdtempSync, writeFileSync, existsSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { pathToFileURL } from 'node:url';

const [target, prefix, widthsArg] = process.argv.slice(2);
if (!target || !prefix) { console.error('usage: node shot.mjs <url|file> <out prefix> [1440,390,320]'); process.exit(2); }
const widths = (widthsArg && !widthsArg.startsWith('--') ? widthsArg : '1440,390,320').split(',').map(Number);
const forceRtl = process.argv.includes('--rtl');
const url = /^https?:/.test(target) ? target : pathToFileURL(resolve(target)).href;

const CHROME = process.env.CHROME || [
  'C:/Program Files/Google/Chrome/Application/chrome.exe',
  'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe',
  '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  '/usr/bin/google-chrome',
].find(existsSync);
if (!CHROME) { console.error('Chrome not found; set CHROME'); process.exit(2); }

const profile = mkdtempSync(join(tmpdir(), 'shot-'));
const port = 9300 + Math.floor(Math.random() * 500);
const chrome = spawn(CHROME, [
  '--headless=new', `--remote-debugging-port=${port}`, `--user-data-dir=${profile}`,
  '--no-first-run', '--no-default-browser-check', '--hide-scrollbars', '--disable-extensions', 'about:blank',
], { stdio: 'ignore' });

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let wsUrl;
for (let i = 0; i < 50 && !wsUrl; i++) {
  try {
    const list = await (await fetch(`http://127.0.0.1:${port}/json/list`)).json();
    wsUrl = list.find((t) => t.type === 'page')?.webSocketDebuggerUrl;
  } catch { /* not up yet */ }
  if (!wsUrl) await sleep(200);
}
if (!wsUrl) { console.error('Chrome did not start'); chrome.kill(); process.exit(1); }

const ws = new WebSocket(wsUrl);
await new Promise((r) => ws.addEventListener('open', r, { once: true }));
let id = 0; const pending = new Map(); const events = [];
ws.addEventListener('message', (m) => {
  const msg = JSON.parse(m.data);
  if (msg.id && pending.has(msg.id)) { const { res, rej } = pending.get(msg.id); pending.delete(msg.id); msg.error ? rej(new Error(msg.error.message)) : res(msg.result); }
  else if (msg.method) events.push(msg.method);
});
const send = (method, params = {}) => new Promise((res, rej) => { const i = ++id; pending.set(i, { res, rej }); ws.send(JSON.stringify({ id: i, method, params })); });
const evaluate = async (expr) => (await send('Runtime.evaluate', { expression: expr, awaitPromise: true, returnByValue: true })).result.value;

await send('Page.enable');
await send('Runtime.enable');
await send('Network.enable');
await send('Network.setCacheDisabled', { cacheDisabled: true });

let failed = false;
for (const w of widths) {
  const mobile = w < 768;
  await send('Emulation.setDeviceMetricsOverride', { width: w, height: mobile ? 844 : 900, deviceScaleFactor: 1, mobile });
  await send('Emulation.setTouchEmulationEnabled', { enabled: mobile });
  events.length = 0;
  await send('Page.navigate', { url });
  for (let i = 0; i < 150 && !events.includes('Page.loadEventFired'); i++) await sleep(100);
  if (forceRtl) await evaluate(`document.documentElement.dir = 'rtl'; document.documentElement.lang = 'ar'`);
  // Bring lazy images in, then wait for fonts and images.
  await evaluate(`(async () => { document.querySelectorAll('img[loading="lazy"]').forEach(i => i.loading = 'eager');
    for (let y = 0; y < document.documentElement.scrollHeight; y += 600) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 60)); }
    window.scrollTo(0, 0); await document.fonts.ready;
    await Promise.all([...document.images].map(i => i.complete ? 0 : new Promise(r => { i.onload = i.onerror = r; })));
    await new Promise(r => setTimeout(r, 400)); })()`);
  const report = await evaluate(`(() => {
    const de = document.documentElement;
    const broken = [...document.images].filter(i => i.complete && i.naturalWidth === 0 && i.getBoundingClientRect().width > 0).map(i => i.currentSrc.slice(0, 120));
    const latin = []; const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    while (walker.nextNode()) { const n = walker.currentNode; const t = n.textContent.trim(); const el = n.parentElement;
      if (!t || !el || ['SCRIPT','STYLE','NOSCRIPT'].includes(el.tagName)) continue;
      const r = el.getBoundingClientRect(); const cs = getComputedStyle(el);
      if (r.width === 0 || cs.visibility === 'hidden' || cs.display === 'none') continue;
      if (/[A-Za-z]{3,}/.test(t)) latin.push(t.slice(0, 60)); }
    const wide = [...document.querySelectorAll('body *')].filter(e => { const r = e.getBoundingClientRect(); return r.width > 0 && (r.right > de.clientWidth + 1 || r.left < -1); })
      .slice(0, 5).map(e => e.tagName.toLowerCase() + (e.className && typeof e.className === 'string' ? '.' + e.className.trim().split(/\\s+/).join('.') : ''));
    return { scrollWidth: de.scrollWidth, clientWidth: de.clientWidth, height: de.scrollHeight, broken, latin: [...new Set(latin)].slice(0, 12), wide };
  })()`);
  const shot = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true, clip: { x: 0, y: 0, width: w, height: report.height, scale: 1 } });
  const file = `${prefix}-${w}.png`;
  writeFileSync(file, Buffer.from(shot.data, 'base64'));
  const sideways = report.scrollWidth > report.clientWidth;
  if (sideways || report.broken.length) failed = true;
  console.log(`${w}px  ${file}  height ${report.height}  sideways scroll: ${sideways ? `YES (${report.scrollWidth} > ${report.clientWidth})` : 'no'}  broken images: ${report.broken.length}`);
  if (report.wide.length) console.log(`  past the edge: ${report.wide.join(', ')}`);
  if (report.broken.length) console.log(`  broken: ${report.broken.join(' | ')}`);
  if (report.latin.length) console.log(`  latin text: ${report.latin.join(' | ')}`);
}
ws.close();
chrome.kill();
await sleep(300);
try { rmSync(profile, { recursive: true, force: true }); } catch { /* Chrome may still hold it */ }
process.exit(failed ? 1 : 0);
