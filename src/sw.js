const CACHE_VERSION = 'v2.2.0b3';
const SHELL_CACHE   = `shell-${CACHE_VERSION}`;

const NETWORK_ONLY_PATHS = ['/api.php', '/cache_manager.php'];

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(SHELL_CACHE).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys()
      .then(keys => Promise.all(
        keys
          .filter(k => k !== SHELL_CACHE)
          .map(k => caches.delete(k))
      ))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', event => {
  const { request } = event;
  const url = new URL(request.url);

  if (request.method !== 'GET') return;

  if (url.origin !== self.location.origin) return;

  if (NETWORK_ONLY_PATHS.some(p => url.pathname.startsWith(p))) {
    event.respondWith(networkOnly(request));
    return;
  }

  event.respondWith(staleWhileRevalidate(request, SHELL_CACHE));
});

async function networkOnly(request) {
  try {
    return await fetch(request, { credentials: 'same-origin' });
  } catch {
    return new Response(JSON.stringify({ error: 'offline' }), {
      status: 503,
      headers: { 'Content-Type': 'application/json' },
    });
  }
}

async function staleWhileRevalidate(request, cacheName) {
  const cache = await caches.open(cacheName);
  const cached = await cache.match(request);
  
  const networkFetch = fetch(request, { credentials: 'same-origin' })
    .then(res => {
      if (res.ok) cache.put(request, res.clone());
      return res;
    })
    .catch(() => null);

  if (!cached && request.headers.get('accept')?.includes('text/html')) {
    const fallback = await networkFetch;
    return fallback || offlineFallback();
  }

  return cached || await networkFetch || new Response('', { status: 503 });
}

function offlineFallback() {
  return new Response(
    `<!DOCTYPE html><html lang="ja"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>オフライン</title>
<style>body{font-family:sans-serif;display:flex;flex-direction:column;align-items:center;
justify-content:center;min-height:100dvh;margin:0;background:#f9fafb;color:#374151;
gap:12px;text-align:center;padding:24px}.icon{font-size:48px}
h1{font-size:18px;font-weight:bold;margin:0}p{font-size:13px;color:#6b7280;margin:0}
button{margin-top:8px;padding:10px 24px;background:#2563eb;color:white;
border:none;border-radius:12px;font-size:14px;font-weight:bold;cursor:pointer}</style>
</head><body>
<div class="icon">📡</div><h1>オフラインです</h1>
<p>ネットワークに接続してから<br>もう一度お試しください</p>
<button onclick="location.reload()">再読み込み</button>
</body></html>`,
    { status: 200, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
  );
}

self.addEventListener('message', event => {
  if (event.data?.type === 'SKIP_WAITING') self.skipWaiting();
  if (event.data?.type === 'PING') {
    event.source.postMessage({ type: 'PONG', active: true });
  }
});