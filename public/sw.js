"use strict";

const STATIC_CACHE = "kkpos-static-v1";
const OFFLINE_CACHE = "kkpos-offline-v1";
const OFFLINE_URL = "/offline.html";
const MAX_STATIC_ASSETS = 150;

const APP_IMAGES = new Set([
    "/icon-192x192.png",
    "/icon-512x512.png",
    "/logo.png",
    "/favicon.ico"
]);

self.addEventListener("install", (event) => {
    event.waitUntil(
        caches.open(OFFLINE_CACHE)
            .then((cache) => cache.add(OFFLINE_URL))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener("activate", (event) => {
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys
                    .filter((key) =>
                        key.startsWith("kkpos-") &&
                        key !== STATIC_CACHE &&
                        key !== OFFLINE_CACHE
                    )
                    .map((key) => caches.delete(key))
            );
        }).then(() => self.clients.claim())
    );
});

function isApprovedAsset(request, url) {
    if (url.origin !== self.location.origin) return false;

    if (
        url.pathname.startsWith("/css/") ||
        url.pathname.startsWith("/js/") ||
        url.pathname.startsWith("/fonts/")
    ) {
        return /\.(css|js|woff2?|ttf|otf|eot)$/i.test(url.pathname);
    }

    return APP_IMAGES.has(url.pathname);
}

async function trimCache(cache) {
    const keys = await cache.keys();

    if (keys.length > MAX_STATIC_ASSETS) {
        await Promise.all(
            keys.slice(0, keys.length - MAX_STATIC_ASSETS)
                .map((key) => cache.delete(key))
        );
    }
}

async function fetchAndCache(request) {
    const response = await fetch(request);

    if (response.ok && response.type === "basic") {
        const cache = await caches.open(STATIC_CACHE);

        try {
            await cache.put(request, response.clone());
            await trimCache(cache);
        } catch (error) {
            console.warn("KK POS: Could not cache asset.", error);
        }
    }

    return response;
}

self.addEventListener("fetch", (event) => {
    const request = event.request;

    // Never intercept POST, PUT, PATCH, DELETE or other non-GET requests.
    if (request.method !== "GET") return;

    const url = new URL(request.url);

    // Pages always come from the server.
    // The offline page is shown only when navigation fails.
    if (request.mode === "navigate") {
        event.respondWith(
            fetch(request).catch(async () => {
                return await caches.match(OFFLINE_URL);
            })
        );
        return;
    }

    // Never cache authenticated or cross-origin requests.
    if (
        url.origin !== self.location.origin ||
        request.headers.has("Authorization") ||
        request.cache === "no-store"
    ) {
        return;
    }

    // Only approved static assets are eligible for caching.
    if (!isApprovedAsset(request, url)) return;

    event.respondWith(
        caches.open(STATIC_CACHE).then(async (cache) => {
            const cachedResponse = await cache.match(request);

            if (cachedResponse) {
                // Return the cached asset immediately and refresh it quietly.
                event.waitUntil(
                    fetchAndCache(request).catch(() => {})
                );

                return cachedResponse;
            }

            // First visit: fetch from server and save a successful response.
            return fetchAndCache(request);
        })
    );
});

// Pop-up alerts (layouts/partials/kk_alerts): a click opens the alert's page. With the app
// already open, that window is focused and asked to open it (kk_alerts keeps a sale in progress).
self.addEventListener("notificationclick", (event) => {
    event.notification.close();
    const target = (event.notification.data && event.notification.data.url) || "/";

    event.waitUntil(
        self.clients.matchAll({ type: "window", includeUncontrolled: true }).then((windows) => {
            const own = windows.find((w) => new URL(w.url).origin === self.location.origin);
            if (own) {
                // The page decides: it opens the link, unless a sale is in progress there
                own.postMessage({ type: "kk-alert-open", url: target });
                return own.focus();
            }
            return self.clients.openWindow(target);
        })
    );
});
