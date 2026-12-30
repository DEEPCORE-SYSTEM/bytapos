// Business data and authenticated pages are never cached.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));
self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET' || event.request.mode !== 'navigate') return;
  event.respondWith(fetch(event.request).catch(() => new Response(
    '<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>BytaPOS sin conexión</title><body style="font:16px system-ui;max-width:32rem;margin:15vh auto;padding:1.5rem;color:#25143d"><h1>Sin conexión</h1><p>Conéctate a internet para continuar usando BytaPOS.</p><button onclick="location.reload()">Reintentar</button></body></html>',
    {status: 503, headers: {'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store'}}
  )));
});
