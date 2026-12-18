/*
 * IQSkool — service worker (step 1.6). Keeps learning working on weak or no data:
 *  - static files (CSS, JS, icons): cache first, refreshed in the background
 *  - learner pages under /learn: network first; the last copy is shown when offline
 *  - offline content packs (/api/v1/content-packs): cached, revalidated with their ETag so unchanged packs cost no data
 *  - everything else (forms, handlers, other dashboards, payments) always goes to the network
 * Answers made offline are queued by offline-sync.js (IndexedDB), not here. Signing out clears cached pages
 * (message "iqs:signed-out"), so a shared family device never shows one child's pages to another.
 * Registered by public/assets/js/offline-sync.js. docs/a0_dev.md step 1.6 · docs/API.md §8
 */
'use strict';

const VERSION = 'iqs-v1';
const STATIC = VERSION + '-static';
const PAGES = VERSION + '-pages';
const PACKS = 'iqs-packs';
const MAX_PAGES = 40;
const SHELL = ['/assets/css/tokens.css', '/assets/css/base.css', '/assets/css/components.css', '/assets/css/dashboard.css', '/assets/css/bands.css',
  '/assets/js/dashboard.js', '/assets/js/forms.js', '/assets/js/offline-sync.js', '/assets/img/icons.svg', '/assets/img/favicon.svg', '/manifest.webmanifest'];

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(STATIC).then((c) => c.addAll(SHELL)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
  event.waitUntil(caches.keys().then((keys) => Promise.all(keys
    .filter((k) => k !== STATIC && k !== PAGES && k !== PACKS)
    .map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});

self.addEventListener('message', (event) => {
  if (event.data === 'iqs:signed-out') {
    event.waitUntil(Promise.all([caches.delete(PAGES), caches.delete(PACKS)]));
  }
});

function offlinePage() {
  const html = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">' +
    '<title>You are offline | IQSkool</title><link rel="stylesheet" href="/assets/css/tokens.css"><link rel="stylesheet" href="/assets/css/base.css">' +
    '<link rel="stylesheet" href="/assets/css/components.css"></head><body><main id="main" class="container section">' +
    '<h1>You are offline</h1><p>This page isn’t saved on this device yet. Lessons you opened before are still here — go back to your ' +
    '<a href="/learn">learning home</a>. Answers you give offline are kept and sent when you are connected again.</p></main></body></html>';
  return new Response(html, { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' } });
}

async function trim(cacheName, max) {
  const cache = await caches.open(cacheName);
  const keys = await cache.keys();
  for (let i = 0; i < keys.length - max; i++) { await cache.delete(keys[i]); }
}

async function staticFirst(request) {
  const cache = await caches.open(STATIC);
  const hit = await cache.match(request, { ignoreSearch: true });
  const refresh = fetch(request).then((res) => { if (res.ok) { cache.put(request, res.clone()); } return res; }).catch(() => null);
  return hit || (await refresh) || new Response('', { status: 504 });
}

async function pageNetworkFirst(request) {
  const cache = await caches.open(PAGES);
  try {
    const res = await fetch(request);
    if (res.ok && res.type === 'basic' && !res.redirected) {
      await cache.put(request, res.clone());
      trim(PAGES, MAX_PAGES);
    }
    return res;
  } catch (e) {
    return (await cache.match(request)) || offlinePage();
  }
}

async function packRevalidate(request) {
  const cache = await caches.open(PACKS);
  const hit = await cache.match(request);
  try {
    const headers = new Headers();
    const etag = hit && hit.headers.get('ETag');
    if (etag) { headers.set('If-None-Match', etag); }
    const res = await fetch(request, { headers: headers, credentials: 'same-origin' });
    if (res.status === 304 && hit) { return hit; }
    if (res.ok) { await cache.put(request, res.clone()); }
    return res;
  } catch (e) {
    return hit || new Response(JSON.stringify({ title: 'offline' }), { status: 503, headers: { 'Content-Type': 'application/problem+json' } });
  }
}

self.addEventListener('fetch', (event) => {
  const req = event.request;
  const url = new URL(req.url);
  if (req.method !== 'GET' || url.origin !== self.location.origin) { return; }
  if (url.pathname.startsWith('/assets/') || url.pathname === '/manifest.webmanifest') {
    event.respondWith(staticFirst(req));
  } else if (url.pathname === '/api/v1/content-packs') {
    event.respondWith(packRevalidate(req));
  } else if (req.mode === 'navigate' && url.pathname.startsWith('/learn')) {
    event.respondWith(pageNetworkFirst(req));
  } else if (req.mode === 'navigate') {
    event.respondWith(fetch(req).catch(() => offlinePage()));
  }
});
