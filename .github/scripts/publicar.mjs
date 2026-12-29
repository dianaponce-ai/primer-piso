// Publica en Hostinger los archivos que cambiaron desde la última publicación.
// Sube archivo por archivo a public_html y nunca borra nada: config.php y storage/ (la base del CRM) no se tocan.
// La última versión publicada queda anotada en version.txt, que se sube al final.
import { execFileSync } from 'node:child_process';
import fs from 'node:fs/promises';

const API = process.env.HOSTINGER_API || 'https://developers.hostinger.com';
const TOKEN = process.env.HOSTINGER_API_TOKEN;
const DOMAIN = process.env.HOSTINGER_DOMAIN;
const SITE = process.env.SITE_URL || `https://${DOMAIN}`;
const PAUSE = Number(process.env.PAUSA_MS || 3000);
const CHUNK = 10 * 1024 * 1024;
const PUBLISHED = /^(app|assets)\/|^(index\.php|\.htaccess)$/;

const wait = (ms) => new Promise((r) => setTimeout(r, ms));
const git = (...args) => execFileSync('git', ['-c', 'core.quotepath=off', ...args], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] });
const lines = (s) => s.split('\n').filter(Boolean);

async function retry(what, fn) {
  for (let i = 0; ; i++) {
    try { return await fn(); } catch (e) {
      if (i >= 3 || e.fatal) throw new Error(`${what}: ${e.message}`);
      await wait(PAUSE * (i + 1));
    }
  }
}

function check(res, expected, detail = '') {
  if (res.status === expected) return;
  const e = new Error(`Hostinger respondió ${res.status}. ${detail}`.trim());
  e.fatal = res.status >= 400 && res.status < 500 && ![408, 409, 429].includes(res.status);
  throw e;
}

async function api(method, route, body) {
  return retry(`${method} ${route}`, async () => {
    const res = await fetch(`${API}/api/hosting/v1${route}`, {
      method,
      headers: { Authorization: `Bearer ${TOKEN}`, Accept: 'application/json', 'Content-Type': 'application/json' },
      body: body && JSON.stringify(body),
      signal: AbortSignal.timeout(60_000),
    });
    if (res.status !== 200) check(res, 200, (await res.text()).slice(0, 300));
    return res.json();
  });
}

async function upload(cred, file, data) {
  if (!PUBLISHED.test(file) && file !== 'version.txt') throw new Error(`${file} no se publica.`);
  const url = `${cred.url.replace(/\/$/, '')}/${file.split('/').map(encodeURIComponent).join('/')}?override=true`;
  const auth = { 'X-Auth': cred.auth_key, 'X-Auth-Rest': cred.rest_auth_key, 'Tus-Resumable': '1.0.0' };
  await retry(`Al subir ${file}`, async () => {
    const signal = AbortSignal.timeout(120_000);
    check(await fetch(url, { method: 'POST', signal, headers: { ...auth, 'Upload-Length': String(data.length), 'Upload-Offset': '0' } }), 201);
    for (let offset = 0; offset < data.length; offset += CHUNK) {
      check(await fetch(url, {
        method: 'PATCH',
        signal,
        headers: { ...auth, 'Content-Type': 'application/offset+octet-stream', 'Upload-Offset': String(offset) },
        body: data.subarray(offset, offset + CHUNK),
      }), 204);
    }
  });
}

const get = (path) => fetch(`${SITE}${path}${path.includes('?') ? '&' : '?'}t=${Date.now()}`, { signal: AbortSignal.timeout(20_000) });

/** Archivos a subir: los que cambiaron desde lo publicado o, si no se sabe qué hay publicado, todos. */
async function pending() {
  const all = lines(git('ls-files')).filter((f) => PUBLISHED.test(f));
  const last = await get('/version.txt').then(async (r) => (r.ok ? (await r.text()).trim() : '')).catch(() => '');
  if (!/^[0-9a-f]{40}$/.test(last)) return all;
  try {
    const gone = lines(git('diff', '--name-only', '--no-renames', '--diff-filter=D', last, 'HEAD')).filter((f) => PUBLISHED.test(f));
    if (gone.length) console.log(`Quedan en el hosting, aunque ya no están en el repositorio: ${gone.join(', ')}`);
    const changed = new Set(lines(git('diff', '--name-only', '--no-renames', '--diff-filter=d', last, 'HEAD')));
    return all.filter((f) => changed.has(f));
  } catch {
    return all;
  }
}

async function main() {
  if (!TOKEN) {
    console.log('::warning::Falta el secreto HOSTINGER_API_TOKEN en GitHub: el cambio se probó, pero no se publicó.');
    return;
  }
  const sha = git('rev-parse', 'HEAD').trim();
  const list = await api('GET', `/websites?domain=${encodeURIComponent(DOMAIN)}&per_page=100`);
  const site = (list.data || []).find((w) => w.domain === DOMAIN);
  if (!site?.username) throw new Error(`No encontré ${DOMAIN} en la cuenta de Hostinger.`);

  const files = await pending();
  console.log(`Archivos a publicar: ${files.length}`);
  const cred = await api('POST', '/files/upload-urls', { username: site.username, domain: DOMAIN });
  // De a uno y con index.php al final, para que el código nuevo entre en uso cuando ya está todo
  files.sort((a, b) => (a === 'index.php') - (b === 'index.php'));
  for (const f of files) { await upload(cred, f, await fs.readFile(f)); console.log(`  ${f}`); }

  const ok = async () => {
    for (const p of ['/', '/crm/ingresar']) if ((await get(p)).status !== 200) return false;
    return true;
  };
  for (let i = 0; !(await ok().catch(() => false)); i++) {
    if (i >= 10) throw new Error(`Se subieron los archivos, pero ${SITE} no responde bien.`);
    await wait(PAUSE);
  }
  await upload(cred, 'version.txt', Buffer.from(sha + '\n'));
  console.log(`Publicado: ${SITE} responde con la versión ${sha.slice(0, 7)}.`);
}

main().catch((e) => { console.error(`::error::${e.message}`); process.exit(1); });
