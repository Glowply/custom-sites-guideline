// Renders an SVG to a transparent PNG in headless Chrome (DevTools protocol, no packages, Node 22+).
// The library build needs every picture as a media-library attachment; a PNG imports cleanly on any store.
//
//   node svg-to-png.mjs <in.svg> <out.png> <css width> <css height> [scale, default 3]
//   CHROME=<path to chrome.exe> to override the browser.
import { spawn } from 'node:child_process';
import { mkdtempSync, writeFileSync, readFileSync, existsSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';

const [inFile, outFile, w, h, s] = process.argv.slice(2);
if (!inFile || !outFile || !w || !h) { console.error('usage: node svg-to-png.mjs <in.svg> <out.png> <width> <height> [scale]'); process.exit(2); }
const width = Number(w); const height = Number(h); const scale = Number(s || 3);

const CHROME = process.env.CHROME || [
  'C:/Program Files/Google/Chrome/Application/chrome.exe',
  'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe',
  '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  '/usr/bin/google-chrome',
].find(existsSync);
if (!CHROME) { console.error('Chrome not found; set CHROME'); process.exit(2); }

const profile = mkdtempSync(join(tmpdir(), 'svgpng-'));
const port = 9800 + Math.floor(Math.random() * 150);
const chrome = spawn(CHROME, ['--headless=new', `--remote-debugging-port=${port}`, `--user-data-dir=${profile}`,
  '--no-first-run', '--no-default-browser-check', '--hide-scrollbars', '--disable-extensions', 'about:blank'], { stdio: 'ignore' });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let wsUrl;
for (let i = 0; i < 50 && !wsUrl; i++) {
  try { wsUrl = (await (await fetch(`http://127.0.0.1:${port}/json/list`)).json()).find((t) => t.type === 'page')?.webSocketDebuggerUrl; } catch { /* starting */ }
  if (!wsUrl) await sleep(200);
}
if (!wsUrl) { console.error('Chrome did not start'); chrome.kill(); process.exit(1); }
const ws = new WebSocket(wsUrl);
await new Promise((r) => ws.addEventListener('open', r, { once: true }));
let id = 0; const pending = new Map();
ws.addEventListener('message', (m) => { const msg = JSON.parse(m.data); if (msg.id && pending.has(msg.id)) { const { res, rej } = pending.get(msg.id); pending.delete(msg.id); msg.error ? rej(new Error(msg.error.message)) : res(msg.result); } });
const send = (method, params = {}) => new Promise((res, rej) => { const i = ++id; pending.set(i, { res, rej }); ws.send(JSON.stringify({ id: i, method, params })); });

const svg = readFileSync(resolve(inFile)).toString('base64');
const html = `<!DOCTYPE html><html><head><style>html,body{margin:0;background:transparent}img{display:block;width:${width}px;height:${height}px}</style></head><body><img src="data:image/svg+xml;base64,${svg}"></body></html>`;
const page = join(profile, 'page.html'); writeFileSync(page, html);

await send('Page.enable');
await send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: scale, mobile: false });
await send('Emulation.setDefaultBackgroundColorOverride', { color: { r: 0, g: 0, b: 0, a: 0 } });
await send('Page.navigate', { url: 'file:///' + page.replace(/\\/g, '/') });
await sleep(800);
const shot = await send('Page.captureScreenshot', { format: 'png', clip: { x: 0, y: 0, width, height, scale: 1 }, captureBeyondViewport: false });
writeFileSync(resolve(outFile), Buffer.from(shot.data, 'base64'));
console.log(`Wrote ${outFile} (${width * scale}x${height * scale})`);
ws.close(); chrome.kill(); await sleep(300);
try { rmSync(profile, { recursive: true, force: true }); } catch { /* Chrome may still hold it */ }
