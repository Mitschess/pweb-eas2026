// Merekam intro.html menjadi video MP4 + poster JPG.
// Pemakaian (dari folder repo):  node tools/video-intro/record.mjs assets/video
// Butuh Google Chrome dan ffmpeg. Chrome dibuka tanpa jendela (headless),
// lalu setiap frame diambil lewat Chrome DevTools Protocol.
import { spawn, execFileSync } from 'node:child_process';
import { mkdirSync, rmSync, writeFileSync, mkdtempSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve, dirname } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const out = resolve(process.argv[2] || join(here, '../../assets/video'));
const FPS = 30;
const POSTER_AT = 6.6; // detik: "Kemang Pratama" sudah tampil penuh
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const PORT = 9333;

const work = mkdtempSync(join(tmpdir(), 'gki-intro-'));
const frames = join(work, 'frames');
mkdirSync(frames, { recursive: true });
mkdirSync(out, { recursive: true });

const chrome = spawn(CHROME, [
  '--headless=new', `--remote-debugging-port=${PORT}`, `--user-data-dir=${join(work, 'profile')}`,
  '--window-size=1920,1080', '--hide-scrollbars', '--force-device-scale-factor=1',
  '--allow-file-access-from-files', '--no-first-run', '--mute-audio', 'about:blank',
], { stdio: 'ignore' });

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
async function pageSocket() {
  for (let i = 0; i < 50; i++) {
    try {
      const list = await (await fetch(`http://127.0.0.1:${PORT}/json/list`)).json();
      const page = list.find((t) => t.type === 'page');
      if (page) return page.webSocketDebuggerUrl;
    } catch { /* Chrome belum siap */ }
    await sleep(200);
  }
  throw new Error('Chrome tidak bisa dihubungi');
}

const ws = new WebSocket(await pageSocket());
await new Promise((r, j) => { ws.onopen = r; ws.onerror = j; });
let id = 0;
const waiting = new Map();
const events = [];
ws.onmessage = (m) => {
  const msg = JSON.parse(m.data);
  if (msg.id && waiting.has(msg.id)) {
    const { r, j } = waiting.get(msg.id);
    waiting.delete(msg.id);
    msg.error ? j(new Error(msg.error.message)) : r(msg.result);
  } else if (msg.method) events.push(msg);
};
const send = (method, params = {}) => new Promise((r, j) => { const n = ++id; waiting.set(n, { r, j }); ws.send(JSON.stringify({ id: n, method, params })); });
const evaluate = async (expression) => {
  const res = await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
  if (res.exceptionDetails) throw new Error(res.exceptionDetails.exception?.description || 'galat di halaman');
  return res.result.value;
};

try {
  await send('Page.enable');
  await send('Emulation.setDeviceMetricsOverride', { width: 1920, height: 1080, deviceScaleFactor: 1, mobile: false });
  await send('Page.navigate', { url: pathToFileURL(join(here, 'intro.html')).href + '#record' });
  for (let i = 0; i < 100 && !events.some((e) => e.method === 'Page.loadEventFired'); i++) await sleep(100);
  await evaluate('window.ready');
  const duration = await evaluate('window.DURATION');
  const total = Math.round(duration * FPS);

  const shot = async (t, file, format = 'png') => {
    await evaluate(`window.seek(${t})`);
    const { data } = await send('Page.captureScreenshot', { format, quality: format === 'jpeg' ? 86 : undefined, fromSurface: true });
    writeFileSync(file, Buffer.from(data, 'base64'));
  };

  // Cek cepat tanpa merender video:  node record.mjs <out> --stills 1,3.5,6.6
  const stills = process.argv.indexOf('--stills');
  if (stills > 0) {
    for (const t of process.argv[stills + 1].split(',').map(Number)) await shot(t, join(out, `still-${t}.jpg`), 'jpeg');
    console.log('stills selesai');
  } else {
    for (let f = 0; f < total; f++) {
      await shot(f / FPS, join(frames, `f${String(f).padStart(4, '0')}.png`));
      if (f % 30 === 0) process.stdout.write(`frame ${f}/${total}\n`);
    }
    await shot(POSTER_AT, join(out, 'intro-poster.jpg'), 'jpeg');

    execFileSync('ffmpeg', [
      '-y', '-loglevel', 'error', '-framerate', String(FPS), '-i', join(frames, 'f%04d.png'),
      '-c:v', 'libx264', '-preset', 'slow', '-crf', '24', '-pix_fmt', 'yuv420p',
      '-movflags', '+faststart', '-an', join(out, 'intro.mp4'),
    ], { stdio: 'inherit' });
    console.log(`selesai: ${total} frame → ${join(out, 'intro.mp4')}`);
  }
} finally {
  ws.close();
  chrome.kill();
  await sleep(500);
  rmSync(work, { recursive: true, force: true, maxRetries: 5, retryDelay: 300 });
}
