// ============================================================
// MEDICIÓN DE LA LANDING — acá se pegan los ID de los píxeles
// ============================================================
// Mientras un ID esté vacío (''), ese píxel no se carga.
// Las claves secretas NO van acá: van en backend/config.php.
const ANALYTICS_CONFIG = {
  enabled: true,
  endpoint: 'backend/track.php',
  subscribe: 'backend/subscribe.php',

  metaPixelId: '1831842111230062',  // Instagram / Facebook (Solcito Landing Page Reyes)
  googleId: '',       // Google Analytics, ej. 'G-XXXXXXXXXX'
  tiktokPixelId: '',  // TikTok, ej. 'CXXXXXXXXXXXXXXXXXXX'
};
