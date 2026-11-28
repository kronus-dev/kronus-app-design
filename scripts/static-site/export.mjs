// Kronos Obra — export a static, clickable copy of the app (for GitHub Pages).
//
// Needs the app running locally (php artisan serve, demo data loaded) and
// Microsoft Edge or Chrome. Signs in with a fresh headless browser, builds an
// order in progress with two materials, saves every screen's server HTML and
// rewrites the Livewire calls to the browser-only stand-ins in static.js.
//
// Usage: node scripts/static-site/export.mjs <outDir> [baseUrl]
// Leaves one draft order in the local database (pruned after 7 days).
import { spawn } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { createHash } from 'node:crypto';

const here = path.dirname(fileURLToPath(import.meta.url));
const STATIC_VERSION = createHash('sha1').update(fs.readFileSync(path.join(here, 'static.js'))).digest('hex').slice(0, 8);
const outDir = path.resolve(process.argv[2] ?? 'static-site');
const BASE = (process.argv[3] ?? 'http://localhost:8000').replace(/\/$/, '');
const BROWSERS = [
    'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
    'C:/Program Files/Google/Chrome/Application/chrome.exe',
    '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
    '/usr/bin/google-chrome',
];
const PORT = 9334;
const sleep = ms => new Promise(r => setTimeout(r, ms));

/* Headless browser over the DevTools protocol ------------------------------ */

const browserPath = BROWSERS.find(p => fs.existsSync(p));
if (!browserPath) throw new Error('Edge or Chrome not found');
const profile = fs.mkdtempSync(path.join(os.tmpdir(), 'kronos-export-'));
const browser = spawn(browserPath, [
    '--headless=new', `--remote-debugging-port=${PORT}`, `--user-data-dir=${profile}`,
    '--no-first-run', '--no-default-browser-check', 'about:blank',
], { stdio: 'ignore' });

let target;
for (let i = 0; i < 80 && !target; i++) {
    try { target = (await (await fetch(`http://127.0.0.1:${PORT}/json/list`)).json()).find(t => t.type === 'page'); } catch { /* starting */ }
    if (!target) await sleep(250);
}
if (!target) throw new Error('Browser did not start');

const ws = new WebSocket(target.webSocketDebuggerUrl);
await new Promise((res, rej) => { ws.onopen = res; ws.onerror = rej; });
let nextId = 1;
const pending = new Map();
ws.onmessage = ({ data }) => {
    const msg = JSON.parse(data);
    const p = msg.id && pending.get(msg.id);
    if (p) { pending.delete(msg.id); msg.error ? p.reject(new Error(msg.error.message)) : p.resolve(msg.result); }
};
const send = (method, params = {}) => new Promise((resolve, reject) => {
    const id = nextId++;
    pending.set(id, { resolve, reject });
    ws.send(JSON.stringify({ id, method, params }));
});
const js = async expression => {
    const r = await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
    if (r.exceptionDetails) throw new Error(r.exceptionDetails.exception?.description ?? r.exceptionDetails.text);
    return r.result.value;
};
const waitFor = async (expression, timeout = 10000) => {
    for (const end = Date.now() + timeout; Date.now() < end; await sleep(100)) {
        try { if (await js(expression)) return; } catch { /* page swapping */ }
    }
    throw new Error(`Timed out waiting for: ${expression}`);
};
const go = async url => {
    await send('Page.navigate', { url: BASE + url });
    await waitFor(`location.pathname === ${JSON.stringify(new URL(BASE + url).pathname)} && document.readyState === 'complete' && !!window.Livewire`);
    await sleep(500);
};
const fill = values => js(`(async () => {
    for (const [id, v] of Object.entries(${JSON.stringify(values)})) {
        const el = document.getElementById(id);
        el.value = v;
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    }
    await new Promise(r => setTimeout(r, 300));
})()`);
const click = selector => js(`document.querySelector(${JSON.stringify(selector)}).click()`);
// The server's HTML for a page, with this browser's session (before Alpine touches it).
const raw = url => js(`fetch(${JSON.stringify(BASE + url)}, { headers: { Accept: 'text/html' } }).then(r => r.text())`);

/* Collect the screens ------------------------------------------------------- */

const html = {};
try {
    await send('Page.enable');
    await send('Runtime.enable');

    await go('/entrar');
    html['/entrar'] = await raw('/entrar');

    await fill({ phone: '912 345 678' });
    await js(`document.getElementById('signin-form').requestSubmit()`);
    await waitFor(`location.pathname === '/'`, 15000);

    // An order in progress with two materials.
    await go('/pedidos/novo');
    await click('button[form="site-step"]');
    await waitFor(`location.pathname === '/pedidos/novo/materiais'`);
    for (const item of [
        { quantity: '25', unit: 'bags', description: 'Cimento Portland CEM II 32,5', notes: 'Igual ao da última entrega' },
        { quantity: '3,5', unit: 'm3', description: 'Areia lavada 0/4' },
    ]) {
        await go('/pedidos/novo/materiais/adicionar');
        await fill(item);
        await click('button[form="item-form"]');
        await waitFor(`location.pathname === '/pedidos/novo/materiais'`);
    }

    for (const url of ['/', '/pedidos', '/pedidos?ordem=antigos', '/pedidos?ordem=estado', '/pedidos?ordem=obra',
        '/pedidos/novo', '/pedidos/novo/materiais', '/pedidos/novo/materiais/adicionar', '/assiduidade', '/perfil']) {
        html[url] = await raw(url);
    }
    for (const id of new Set([...html['/pedidos'].matchAll(/\/pedidos\/(\d+)"/g)].map(m => m[1]))) {
        html[`/pedidos/${id}`] = await raw(`/pedidos/${id}`);
    }
    for (const id of new Set([...html['/pedidos/novo/materiais'].matchAll(/\/pedidos\/novo\/materiais\/(\d+)\/editar/g)].map(m => m[1]))) {
        html[`/pedidos/novo/materiais/${id}/editar`] = await raw(`/pedidos/novo/materiais/${id}/editar`);
    }
} finally {
    ws.close();
    browser.kill();
}

/* Rewrite ------------------------------------------------------------------- */

const SORT_PAGES = { recentes: 'pedidos.html', antigos: 'pedidos-antigos.html', estado: 'pedidos-estado.html', obra: 'pedidos-obra.html' };

function pageFor(url) {
    const u = new URL(url, BASE);
    const p = u.pathname.replace(/\/$/, '') || '/';
    let m;
    if (p === '/entrar' || p === '/sair') return 'index.html';
    if (p === '/') return 'inicio.html';
    if (p === '/pedidos') return SORT_PAGES[u.searchParams.get('ordem') ?? 'recentes'] ?? 'pedidos.html';
    if (p === '/pedidos/novo') return 'novo-pedido.html';
    if (p === '/pedidos/novo/materiais') return 'materiais.html';
    if (p === '/pedidos/novo/materiais/adicionar') return 'adicionar-material.html';
    if ((m = p.match(/^\/pedidos\/novo\/materiais\/(\d+)\/editar$/))) return `editar-material-${m[1]}.html`;
    if ((m = p.match(/^\/pedidos\/(\d+)$/))) return `pedido-${m[1]}.html`;
    if (p === '/assiduidade') return 'assiduidade.html';
    if (p === '/perfil') return 'perfil.html';
    return null;
}

const assets = new Map(); // served path → local file name

function rewrite(source, url) {
    let s = source;
    const editing = /\/editar$/.test(url);

    // Livewire actions → static stand-ins (static.js).
    const actions = [
        [/wire:click="openFilters"/g, `x-on:click="Flux.modal('filters').show()"`],
        [/wire:click="applyFilters"/g, 'x-on:click="kStatic.applyFilters()"'],
        [/wire:click="clearSheet"/g, 'x-on:click="kStatic.clearFilters()"'],
        [/wire:click="setSheetPeriod\('[^']*'\)"/g, 'x-on:click="kStatic.setPeriod($el)"'],
        [/wire:click="setSort\('(\w+)'\)"/g, (_, key) => `x-on:click="location.href = '${SORT_PAGES[key]}'"`],
        [/wire:click="confirmRemove\(\d+\)"/g, 'x-on:click="kStatic.confirmRemove($el)"'],
        [/wire:click="remove"/g, 'x-on:click="kStatic.remove()"'],
        [/wire:click="send"/g, 'x-on:click="kStatic.send()"'],
        [/wire:click="(advanceStatus|removePhoto)"/g, 'x-on:click="kStatic.unavailable()"'],
        [/wire:submit="save"/g, `x-on:submit.prevent="kStatic.saveItem($el, ${editing})"`],
        [/wire:submit="next"/g, 'x-on:submit.prevent="kStatic.saveSite($el)"'],
        [/wire:model\.live="siteId"/g, 'x-on:change="kStatic.pickSite($el)"'],
        [/wire:model\.live\.debounce\.300ms="search"/g, 'x-on:input="kStatic.search($el.value)"'],
        [/wire:model="photo"/g, `x-on:change="kStatic.photo(); $el.value = ''"`],
        [/this\.\$wire\.signIn\(\)/g, `kStatic.signIn(document.getElementById('phone').value)`],
        [/Livewire\.navigate\(result\.url\)/g, 'location.href = result.url'],
        [/x-init="add\([^"]*\)"/g, 'x-init="add(null)"'],
    ];
    for (const [pattern, replacement] of actions) s = s.replace(pattern, replacement);

    // Sign out: no server to post to.
    s = s.replace(/<form method="POST" action="[^"]*\/sair"([^>]*)>/g, '<form action="index.html" x-on:submit.prevent="kStatic.signOut()"$1>');
    s = s.replace(/<input type="hidden" name="_token"[^>]*>/g, '');

    // Every other Livewire attribute (snapshots, wire:model, wire:navigate…).
    s = s.replace(/\s+wire:[\w.:-]+(?:="[^"]*")?/g, '');

    // Links between screens and asset URLs.
    s = s.replace(/(href|action|src)="([^"]*)"/g, (whole, attr, value) => {
        const v = value.replaceAll('&amp;', '&');
        const local = v.startsWith(BASE) ? v.slice(BASE.length) || '/' : v.startsWith('/') && !v.startsWith('//') ? v : null;
        if (local === null) return whole;
        const assetPath = local.split('?')[0];
        if (/^\/(build\/|flux\/|livewire-[^/]+\/)/.test(assetPath) || assetPath === '/favicon.ico') {
            const name = path.basename(assetPath);
            assets.set(local, name);
            return `${attr}="assets/${name}"`;
        }
        return `${attr}="${pageFor(local) ?? '#'}"`;
    });

    // The "Olá" fade-out on the first screen after signing in.
    if (url === '/') {
        const name = html['/entrar'].match(/Olá, <span class="text-k-mint">([^<]+)<\/span>/)?.[1] ?? '';
        s = s.replace('<!--static-greeting-slot-->', `<div aria-hidden="true" class="k-intro pointer-events-none absolute inset-0 z-[80] flex items-center justify-center bg-k-bg px-6"><p class="k-hello text-center text-[44px] leading-[1.1] font-bold tracking-[-0.03em] break-words">Olá, <span class="text-k-mint">${name}</span></p></div>
            <script>(() => { const el = document.currentScript.previousElementSibling; if (kStatic.consumeIntro()) setTimeout(() => el.remove(), 1800); else el.remove(); })()</script>`);
    }
    s = s.replace('<!--static-greeting-slot-->', '');

    // Livewire components were the Alpine scopes for x-on handlers; without them
    // the body is the scope.
    s = s.replace(/<body(\s|>)/, '<body x-data$1');

    // ?v= changes with the file, so browsers don't keep an old copy (Pages caches for 10 min).
    return s.replace('<head>', `<head>\n        <meta name="robots" content="noindex" />\n        <script src="assets/static.js?v=${STATIC_VERSION}"></script>`);
}

// Empty the folder but keep .git, so it can stay a clone of the Pages repo.
fs.mkdirSync(outDir, { recursive: true });
for (const entry of fs.readdirSync(outDir)) {
    if (entry !== '.git') fs.rmSync(path.join(outDir, entry), { recursive: true, force: true });
}
fs.mkdirSync(path.join(outDir, 'assets'), { recursive: true });

const pages = [];
for (const [url, source] of Object.entries(html)) {
    const file = pageFor(url);
    fs.writeFileSync(path.join(outDir, file), rewrite(source, url));
    pages.push(file);
}
for (const [served, name] of assets) {
    const res = await fetch(BASE + served);
    if (!res.ok) throw new Error(`${served}: ${res.status}`);
    fs.writeFileSync(path.join(outDir, 'assets', name), Buffer.from(await res.arrayBuffer()));
}
fs.copyFileSync(path.join(here, 'static.js'), path.join(outDir, 'assets', 'static.js'));
fs.writeFileSync(path.join(outDir, '.nojekyll'), '');
fs.writeFileSync(path.join(outDir, 'robots.txt'), 'User-agent: *\nDisallow: /\n');
fs.writeFileSync(path.join(outDir, 'README.md'), `# Kronos Obra — pré-visualização

Static, clickable copy of the Kronos Obra app (material requests for construction-site foremen), for sharing.
Generated by \`scripts/static-site/export.mjs\` in the app repository; do not edit by hand.

Nothing is saved: sign-in accepts any mobile number, and added or removed materials only last for the browser tab.
`);

console.log(`${pages.length} pages, ${assets.size} assets → ${outDir}`);
console.log(pages.sort().join('\n'));
fs.rmSync(profile, { recursive: true, force: true });
