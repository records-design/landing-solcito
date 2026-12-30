<?php
/**
 * Datos del panel en JSON. Requiere sesión.
 * data.php?from=YYYY-MM-DD&to=YYYY-MM-DD[&utm_source=...][&ad_id=...]
 */
require_once __DIR__ . '/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!is_logged_in()) { http_response_code(401); exit('{"error":"no auth"}'); }

[$from, $to] = rango_pedido();
[$fSql, $fPar] = filtros('s');

/** Una fila por visita, con lo que hizo cada una. Todo el panel sale de acá. */
function visitas($nombre, $rango, $fSql, $fPar)
{
    q("CREATE TEMPORARY TABLE $nombre AS
       SELECT s.session_id, s.visitor_id, s.first_seen, s.ad_id, s.utm_campaign, s.adset_id,
              EXISTS(SELECT 1 FROM sessions p WHERE p.visitor_id = s.visitor_id AND p.first_seen < s.first_seen) volvio, s.placement, s.device_type, s.country, s.country_code, s.city,
              " . FUENTE_SQL . " fuente, " . ES_PAUTA_SQL . " pauta,
              COALESCE(MAX(e.event_name='click'),0) clic,
              COALESCE(MAX(e.button REGEXP '^(spotify|youtube|apple|amazon|cancion)_'),0) escucho,
              COALESCE(MAX(e.button LIKE 'spotify\\_%'),0) spotify,
              COALESCE(MAX(e.button LIKE 'youtube\\_%'),0) youtube,
              COALESCE(MAX(e.event_name='lead'),0) mail,
              COALESCE(MAX(e.button LIKE 'descarga\\_%'),0) descargo,
              COALESCE(MAX(e.button='descarga_cuaderno'),0) cuaderno,
              COALESCE(MAX(e.button='descarga_letra'),0) letra,
              COALESCE(MAX(e.button='descarga_carta'),0) carta,
              MAX(CASE WHEN e.event_name='engagement' THEN e.dwell_ms END) tiempo
       FROM sessions s LEFT JOIN events e ON e.session_id = s.session_id
       WHERE s.first_seen >= ? AND s.first_seen < ? $fSql
       GROUP BY s.session_id", array_merge($rango, $fPar));
}
const SUMAS = 'COUNT(*) visitas, COALESCE(SUM(escucho),0) escucho, COALESCE(SUM(mail),0) mail, COALESCE(SUM(descargo),0) descargo';

function totales($t)
{
    // Tope de 30 min por visita: una pestaña olvidada no infla el promedio.
    return q("SELECT " . SUMAS . ", COUNT(DISTINCT COALESCE(visitor_id, session_id)) personas,
              COALESCE(SUM(clic),0) clic, COALESCE(SUM(spotify),0) spotify, COALESCE(SUM(youtube),0) youtube,
              COALESCE(SUM(cuaderno),0) cuaderno, COALESCE(SUM(letra),0) letra, COALESCE(SUM(carta),0) carta,
              ROUND(AVG(LEAST(tiempo, 1800000))/1000) segundos FROM $t")[0];
}
function por($expr, $limite = 50)
{
    return q("SELECT $expr nombre, " . SUMAS . " FROM v GROUP BY nombre ORDER BY visitas DESC, nombre LIMIT $limite");
}

/**
 * Estado de la conexión con Meta. Nunca devuelve el token: solo si está cargado.
 * El píxel del navegador se lee de config.js y el del servidor de config.php.
 */
function estado_meta($rango, $fSql, $fPar)
{
    $js = (string) @file_get_contents(__DIR__ . '/../config.js');
    $web = preg_match("/^\\s*metaPixelId:\\s*['\"](\\d+)['\"]/m", $js, $m) ? $m[1] : '';
    $cfg = load_config()['meta'] ?? [];
    $srv = ctype_digit((string) ($cfg['pixel_id'] ?? '')) ? (string) $cfg['pixel_id'] : '';
    $token = (string) ($cfg['access_token'] ?? '');
    return [
        'pixel_web' => $web,
        'pixel_servidor' => $srv,
        'servidor_activo' => !empty($cfg['enabled']) && $srv !== '' && $token !== '' && strpos($token, 'PEGAR') !== 0,
        'modo_prueba' => !empty($cfg['test_event_code']),
        'ultimo' => q("SELECT DATE_FORMAT(MAX(created_at) - INTERVAL " . HORAS_AR . " HOUR, '%d/%m %H:%i') u FROM events WHERE sent_to_meta = 1")[0]['u'],
        'eventos' => q("SELECT CASE WHEN s.event_name='page_view' THEN 'PageView' WHEN s.event_name='lead' THEN 'Lead'
                WHEN s.button LIKE 'descarga\\_%' THEN 'Descarga'
                WHEN s.button REGEXP '^(spotify|youtube|apple|amazon|cancion)_' THEN 'EscucharCancion' ELSE 'ClicBoton' END nombre,
                COUNT(*) total, SUM(s.sent_to_meta) enviados
             FROM events s WHERE s.event_name <> 'engagement' AND s.created_at >= ? AND s.created_at < ? $fSql
             GROUP BY nombre ORDER BY total DESC", array_merge($rango, $fPar)),
    ];
}

$dias = (int) round((strtotime("$to UTC") - strtotime("$from UTC")) / 86400) + 1;
$antesHasta = gmdate('Y-m-d', strtotime("$from UTC") - 86400);
$antesDesde = gmdate('Y-m-d', strtotime("$from UTC") - $dias * 86400);

visitas('v', a_utc($from, $to), $fSql, $fPar);
visitas('v_antes', a_utc($antesDesde, $antesHasta), $fSql, $fPar);
$h = HORAS_AR;

$out = [
    'rango' => ['from' => $from, 'to' => $to, 'antes_from' => $antesDesde, 'antes_to' => $antesHasta],
    'ahora' => (int) q('SELECT COUNT(DISTINCT session_id) n FROM events WHERE created_at > ?', [gmdate('Y-m-d H:i:s', time() - 300)])[0]['n'],
    'totales' => totales('v'),
    'antes' => totales('v_antes'),
    'dias' => q("SELECT DATE_FORMAT(first_seen - INTERVAL $h HOUR, '%Y-%m-%d') nombre, " . SUMAS . ' FROM v GROUP BY nombre ORDER BY nombre'),
    'horas' => q("SELECT HOUR(first_seen - INTERVAL $h HOUR) nombre, COUNT(*) visitas FROM v GROUP BY nombre ORDER BY nombre"),
    'meta' => estado_meta(a_utc($from, $to), $fSql, $fPar),
    'campanias' => q("SELECT COALESCE(NULLIF(utm_campaign,''),'(sin campaña)') nombre, " . SUMAS . ' FROM v WHERE pauta GROUP BY nombre ORDER BY visitas DESC LIMIT 30'),
    'conjuntos' => q('SELECT adset_id nombre, ' . SUMAS . " FROM v WHERE adset_id IS NOT NULL AND adset_id <> '' GROUP BY adset_id ORDER BY visitas DESC LIMIT 30"),
    'nuevos' => por("IF(volvio,'Ya habían entrado','Primera vez')"),
    'semana' => q("SELECT WEEKDAY(first_seen - INTERVAL $h HOUR) nombre, " . SUMAS . ' FROM v GROUP BY nombre ORDER BY nombre'),
    'fuentes' => por('fuente'),
    'tipo' => por("IF(pauta,'Pauta','Orgánico')"),
    'dispositivos' => por("COALESCE(device_type,'?')"),
    'ubicaciones' => por("COALESCE(NULLIF(placement,''),'(sin dato)')", 15),
    // Por código: el servicio de geolocalización a veces cambia el nombre del país.
    'paises' => q("SELECT COALESCE(MIN(country),'(sin dato)') nombre, " . SUMAS . " FROM v GROUP BY COALESCE(country_code,'') ORDER BY visitas DESC LIMIT 15"),
    'ciudades' => por("COALESCE(NULLIF(city,''),'(sin dato)')", 15),
    'botones' => q('SELECT e.button nombre, COUNT(*) clics, COUNT(DISTINCT e.session_id) visitas FROM events e JOIN v ON v.session_id = e.session_id
                    WHERE e.event_name = \'click\' AND e.button IS NOT NULL GROUP BY e.button ORDER BY clics DESC LIMIT 30'),
    'anuncios' => q('SELECT v.ad_id, COALESCE(MAX(r.ad_name), v.ad_id) nombre, MAX(r.campaign_name) campania, GROUP_CONCAT(DISTINCT v.fuente ORDER BY v.fuente SEPARATOR \'|\') redes, ' . SUMAS . '
                     FROM v LEFT JOIN ad_reference r ON r.ad_id = v.ad_id WHERE v.ad_id IS NOT NULL
                     GROUP BY v.ad_id ORDER BY visitas DESC LIMIT 50'),
    // Opciones de los selectores: siempre completas, aunque haya un filtro puesto.
    'lista_fuentes' => array_column(q('SELECT ' . FUENTE_SQL . ' f, COUNT(*) n FROM sessions s GROUP BY f ORDER BY n DESC LIMIT 100'), 'f'),
    'lista_anuncios' => q('SELECT s.ad_id, COALESCE(MAX(r.ad_name), s.ad_id) nombre FROM sessions s LEFT JOIN ad_reference r ON r.ad_id = s.ad_id WHERE s.ad_id IS NOT NULL GROUP BY s.ad_id ORDER BY MAX(s.first_seen) DESC LIMIT 200'),
];
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
