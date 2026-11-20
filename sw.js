// Service worker de l'application « Résultats ».
// - Il ne gère QUE la page resultats.php et les fichiers de l'appli (icônes, manifeste).
//   Le questionnaire public (index.php) et les exports passent directement par le réseau.
// - Résultats : toujours le réseau d'abord ; la dernière version vue est gardée pour
//   pouvoir la consulter hors connexion.
// Le numéro de version (version.php) est passé à l'enregistrement : sw.js?v=1.3.0
// → chaque nouvelle version installe un nouveau service worker et vide l'ancien cache.
const VERSION = new URL(self.location.href).searchParams.get('v') || '0';
const CACHE = 'bc-resultats-' + VERSION;
const STATIQUES = ['manifest.webmanifest', 'icones/icone-192.png', 'icones/icone-512.png'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(STATIQUES)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.keys()
      .then((cles) => Promise.all(cles.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== location.origin) return;
  const fichier = url.pathname.split('/').pop();

  // Page des résultats (hors appels JSON de suivi et déconnexion)
  if (fichier === 'resultats.php' && req.mode === 'navigate' && !url.searchParams.has('deconnexion')) {
    e.respondWith(
      fetch(req)
        .then((rep) => {
          if (rep.ok) {
            const copie = rep.clone();
            caches.open(CACHE).then((c) => c.put('resultats.php', copie));
          }
          return rep;
        })
        .catch(() => caches.match('resultats.php').then((r) => r || new Response(
          '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">' +
          '<body style="font-family:system-ui;padding:2rem;background:#f6f1ea;color:#2a2320">' +
          '<h2>Pas de connexion</h2><p>Les résultats s\'afficheront dès le retour du réseau.</p></body>',
          { headers: { 'Content-Type': 'text/html; charset=utf-8' } }
        )))
    );
    return;
  }

  if (STATIQUES.some((s) => url.pathname.endsWith('/' + s))) {
    e.respondWith(caches.match(req).then((r) => r || fetch(req)));
  }
});

// Déconnexion : on efface la copie hors ligne des résultats.
self.addEventListener('message', (e) => {
  if (e.data === 'deconnexion') caches.delete(CACHE);
});
