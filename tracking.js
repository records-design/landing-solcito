// ============================================================
// TRACKING — Analíticas propias + Meta Conversions API
// ------------------------------------------------------------
// Registra page_view al cargar y click en cada botón trackeable.
// Lee los parámetros de campaña de la URL de entrada y los guarda
// en sessionStorage para asociarlos a los clics posteriores.
// Envía todo al endpoint PHP (ANALYTICS_CONFIG.endpoint) que se
// encarga de guardar en MySQL y reenviar a Meta CAPI server-side.
//
// NO contiene credenciales: el Access Token de Meta vive solo en el backend.
// ============================================================

(function () {
  'use strict';

  // Momento en que arrancó a cargar la página — sirve para calcular
  // cuánto tiempo pasó hasta cada clic (señal de interés real vs.
  // un clic accidental apenas entra alguien).
  var PAGE_LOAD_TS = (window.performance && performance.timeOrigin)
    ? performance.timeOrigin
    : Date.now();

  // ANALYTICS_CONFIG se declara en config.js. Como es `const`, no queda en
  // window (scripts clásicos), así que se accede por nombre con guarda typeof.
  var CFG =
    typeof ANALYTICS_CONFIG !== 'undefined'
      ? ANALYTICS_CONFIG
      : { enabled: false };
  // En GitHub (vista previa) o abriendo el archivo suelto no hay servidor: no se mide.
  if (!CFG.enabled || !/^https?:$/.test(location.protocol) || /\.github\.io$/.test(location.hostname)) return;

  // ----------------------------------------------------------
  // Píxeles de publicidad: cada uno se carga solo si su ID está en config.js
  // ----------------------------------------------------------
  function loadScript(src) {
    var el = document.createElement('script');
    el.async = true; el.src = src;
    document.head.appendChild(el);
  }
  if (CFG.metaPixelId) {
    var n = window.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); };
    window._fbq = n; n.push = n; n.loaded = true; n.version = '2.0'; n.queue = [];
    loadScript('https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', CFG.metaPixelId);
  }
  if (CFG.googleId) {
    window.dataLayer = window.dataLayer || [];
    window.gtag = function () { dataLayer.push(arguments); };
    loadScript('https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(CFG.googleId));
    gtag('js', new Date());
    gtag('config', CFG.googleId);
  }
  if (CFG.tiktokPixelId) {
    window.TiktokAnalyticsObject = 'ttq';
    var t = window.ttq = window.ttq || [];
    t._i = {}; t._t = {}; t._o = {};
    ['page', 'track', 'identify'].forEach(function (m) {
      t[m] = function () { t.push([m].concat([].slice.call(arguments))); };
    });
    t._i[CFG.tiktokPixelId] = []; t._i[CFG.tiktokPixelId]._u = 'https://analytics.tiktok.com/i18n/pixel/events.js'; t._t[CFG.tiktokPixelId] = +new Date(); t._o[CFG.tiktokPixelId] = {};
    loadScript('https://analytics.tiktok.com/i18n/pixel/events.js?sdkid=' + encodeURIComponent(CFG.tiktokPixelId) + '&lib=ttq');
    t.page();
  }

  // ----------------------------------------------------------
  // Utilidades
  // ----------------------------------------------------------

  // Genera un ID razonablemente único sin depender de crypto (compat. amplia).
  function uid() {
    if (window.crypto && crypto.randomUUID) {
      try { return crypto.randomUUID(); } catch (e) { /* sigue al fallback */ }
    }
    return (
      Date.now().toString(36) +
      '-' +
      Math.random().toString(36).slice(2, 10) +
      Math.random().toString(36).slice(2, 10)
    );
  }

  function getStore(key) {
    try { return window.sessionStorage.getItem(key); } catch (e) { return null; }
  }

  function setStore(key, value) {
    try { window.sessionStorage.setItem(key, value); } catch (e) { /* modo privado */ }
  }

  // localStorage persiste entre pestañas y visitas (a diferencia de
  // sessionStorage, que se borra al cerrar la pestaña) — es lo que
  // permite reconocer a un visitante que vuelve otro día.
  function getLocal(key) {
    try { return window.localStorage.getItem(key); } catch (e) { return null; }
  }

  function setLocal(key, value) {
    try { window.localStorage.setItem(key, value); } catch (e) { /* modo privado */ }
  }

  // ----------------------------------------------------------
  // Identificador de visitante (persiste entre visitas, en este navegador)
  // ----------------------------------------------------------
  var VISITOR_KEY = 'trk_visitor_id';
  var visitorId = getLocal(VISITOR_KEY);
  if (!visitorId) {
    visitorId = uid();
    setLocal(VISITOR_KEY, visitorId);
  }

  // ----------------------------------------------------------
  // Identificador de sesión (persiste durante la pestaña)
  // ----------------------------------------------------------
  var SESSION_KEY = 'trk_session_id';
  var sessionId = getStore(SESSION_KEY);
  if (!sessionId) {
    sessionId = uid();
    setStore(SESSION_KEY, sessionId);
  }

  // ----------------------------------------------------------
  // Parámetros de campaña de la URL de entrada
  // Se capturan una sola vez (primer ingreso de la sesión) y se
  // reusan para todos los eventos posteriores de la misma sesión.
  // ----------------------------------------------------------
  var CAMPAIGN_KEY = 'trk_campaign';
  var CAMPAIGN_FIELDS = [
    'utm_source',
    'utm_medium',
    'utm_campaign',
    'utm_content',
    'utm_term',
    'utm_id',
    'campaign_id',
    'adset_id',
    'ad_id',
    'placement',
    'fbclid',
    'gclid',
  ];

  function readCampaignFromUrl() {
    var params;
    try { params = new URLSearchParams(window.location.search); }
    catch (e) { return {}; }

    var out = {};
    for (var i = 0; i < CAMPAIGN_FIELDS.length; i++) {
      var f = CAMPAIGN_FIELDS[i];
      var v = params.get(f);
      if (v) out[f] = v;
    }
    return out;
  }

  function getCampaign() {
    var stored = getStore(CAMPAIGN_KEY);
    var fromUrl = readCampaignFromUrl();

    // Si la URL trae parámetros de campaña, tienen prioridad y se guardan.
    if (Object.keys(fromUrl).length > 0) {
      // Vuelve a entrar desde otro anuncio o link: es una visita nueva, así
      // el panel se la cuenta al anuncio que la trajo.
      if (stored !== JSON.stringify(fromUrl) && getStore('trk_started')) {
        sessionId = uid();
        setStore(SESSION_KEY, sessionId);
      }
      setStore(CAMPAIGN_KEY, JSON.stringify(fromUrl));
      return fromUrl;
    }

    if (stored) {
      try { return JSON.parse(stored); } catch (e) { return {}; }
    }
    return {};
  }

  var campaign = getCampaign();
  setStore('trk_started', '1');

  // ----------------------------------------------------------
  // Envío de eventos
  // ----------------------------------------------------------
  function buildPayload(eventName, eventId, extra) {
    var payload = {
      event_name: eventName,          // 'page_view' | 'click' | 'lead' | 'engagement'
      event_id: eventId,              // mismo id que recibe el Pixel del navegador (dedup)
      session_id: sessionId,
      visitor_id: visitorId,          // persiste entre visitas: distingue nuevo vs. recurrente
      url: window.location.href,
      referrer: document.referrer || '',
      screen_w: window.screen ? window.screen.width : null,
      screen_h: window.screen ? window.screen.height : null,
      ts: Date.now(),
      campaign: campaign,
    };
    if (extra) {
      for (var k in extra) {
        if (Object.prototype.hasOwnProperty.call(extra, k)) payload[k] = extra[k];
      }
    }
    return payload;
  }

  // Nombre del evento en Meta / TikTok / Google (igual que en backend/capi.php).
  function publicName(eventName, extra) {
    var b = (extra && extra.button) || '';
    if (eventName === 'page_view') return 'PageView';
    if (eventName === 'lead') return 'Lead';
    if (b.indexOf('descarga_') === 0) return 'Descarga';
    if (/^(spotify|youtube|apple|amazon|cancion)_/.test(b)) return 'EscucharCancion';
    return 'ClicBoton';
  }

  // Avisa a los píxeles que estén configurados en config.js. Meta recibe el
  // MISMO event_id que el servidor, para no contar dos veces.
  function trackPixel(eventName, eventId, extra) {
    if (eventName === 'engagement') return;
    var name = publicName(eventName, extra);
    var data = extra && extra.button ? { button: extra.button } : {};
    try {
      if (typeof fbq === 'function') {
        fbq(name === 'PageView' || name === 'Lead' ? 'track' : 'trackCustom', name, data, { eventID: eventId });
      }
    } catch (e) { /* los píxeles nunca deben romper la página */ }
    if (name === 'PageView') return; // Google y TikTok cuentan la visita solos
    try { if (typeof gtag === 'function') gtag('event', name === 'Lead' ? 'generate_lead' : name, data); } catch (e) {}
    try { if (window.ttq) ttq.track(name === 'Lead' ? 'SubmitForm' : name, data); } catch (e) {}
  }

  function send(eventName, extra) {
    var eventId = uid();
    var payload = buildPayload(eventName, eventId, extra);
    var body = JSON.stringify(payload);

    trackPixel(eventName, eventId, extra);

    // sendBeacon es el método más confiable cuando el clic navega a otra página.
    if (navigator.sendBeacon) {
      try {
        var blob = new Blob([body], { type: 'application/json' });
        if (navigator.sendBeacon(CFG.endpoint, blob)) return;
      } catch (e) { /* sigue al fallback */ }
    }

    // Fallback: fetch con keepalive para que sobreviva a la navegación.
    try {
      fetch(CFG.endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: body,
        keepalive: true,
        credentials: 'omit',
      }).catch(function () {});
    } catch (e) { /* el tracking nunca debe romper la navegación */ }
  }

  // ----------------------------------------------------------
  // page_view (una vez por carga)
  // ----------------------------------------------------------
  function trackPageView() {
    send('page_view', {});
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', trackPageView);
  } else {
    trackPageView();
  }

  // ----------------------------------------------------------
  // click en botones trackeables (data-track-button)
  // ----------------------------------------------------------
  document.addEventListener(
    'click',
    function (e) {
      var el = e.target && e.target.closest
        ? e.target.closest('[data-track-button]')
        : null;
      if (!el) return;

      send('click', {
        button: el.getAttribute('data-track-button'),
        destination: el.getAttribute('data-destination') || '',
        href: el.getAttribute('href') || '',
        dwell_ms: Math.max(0, Math.round(Date.now() - PAGE_LOAD_TS)),
      });
    },
    true // captura: se dispara aunque el <a> navegue enseguida
  );

  // ----------------------------------------------------------
  // Interés general en el contenido: cuánto tiempo pasan en la
  // página. Se manda una sola vez por visita, cuando la persona se
  // va (cambia de pestaña, cierra o navega a otro lado) — no al
  // cargar, porque todavía no hay nada que medir.
  // ----------------------------------------------------------
  var engagementSent = false;
  function sendEngagement() {
    if (engagementSent) return;
    engagementSent = true;
    send('engagement', {
      dwell_ms: Math.max(0, Math.round(Date.now() - PAGE_LOAD_TS)),
    });
  }

  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden') sendEngagement();
  });
  window.addEventListener('pagehide', sendEngagement);

  // La usa el formulario de los descargables (index.html).
  window.SolcitoTracking = {
    subscribeUrl: CFG.subscribe,
    context: function () { return { session_id: sessionId, campaign: campaign }; },
    lead: function () { send('lead', {}); },
    // para acciones que no son un clic en un botón marcado (ej.: empezó a sonar la canción)
    click: function (button) {
      send('click', { button: button, dwell_ms: Math.max(0, Math.round(Date.now() - PAGE_LOAD_TS)) });
    },
  };
})();
