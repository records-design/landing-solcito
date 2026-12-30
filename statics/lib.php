<?php
/** Cosas compartidas por data.php y las descargas: fechas, filtros y consultas. */
require_once __DIR__ . '/auth.php';

const HORAS_AR = 3; // La base guarda en UTC; el panel muestra hora de Argentina (UTC-3).

// "Pauta" = link con utm_medium pago, con ID de anuncio o clic de Google Ads.
// El fbclid solo NO alcanza: Facebook e Instagram lo agregan también a links comunes.
const ES_PAUTA_SQL = "(s.utm_medium LIKE 'paid%' OR s.utm_medium IN ('cpc','ppc','ads') OR s.ad_id IS NOT NULL OR s.gclid IS NOT NULL)";
const FUENTE_SQL = "COALESCE(NULLIF(s.utm_source,''),'directo')";

function hoy_ar($dias = 0) { return gmdate('Y-m-d', time() - HORAS_AR * 3600 + $dias * 86400); }

/** Fecha válida YYYY-MM-DD o el valor por defecto. */
function fecha($v, $def)
{
    $d = is_string($v) ? DateTime::createFromFormat('!Y-m-d', $v) : false;
    return $d && $d->format('Y-m-d') === $v ? $v : $def;
}

function rango_pedido()
{
    $from = fecha($_GET['from'] ?? null, hoy_ar(-6));
    $to = fecha($_GET['to'] ?? null, hoy_ar());
    return $from <= $to ? [$from, $to] : [$to, $from];
}

/** Días de Argentina -> inicio y fin (exclusivo) en UTC. */
function a_utc($from, $to)
{
    return [
        gmdate('Y-m-d H:i:s', strtotime("$from 00:00:00 UTC") + HORAS_AR * 3600),
        gmdate('Y-m-d H:i:s', strtotime("$to 00:00:00 UTC") + 86400 + HORAS_AR * 3600),
    ];
}

/** Filtros opcionales por fuente y anuncio, para la tabla con el alias dado. */
function filtros($alias)
{
    $sql = ''; $p = [];
    $src = is_string($_GET['utm_source'] ?? null) ? $_GET['utm_source'] : '';
    $ad = is_string($_GET['ad_id'] ?? null) ? $_GET['ad_id'] : '';
    if ($src === 'directo') { $sql .= " AND ($alias.utm_source IS NULL OR $alias.utm_source IN ('','directo'))"; }
    elseif ($src !== '') { $sql .= " AND $alias.utm_source = ?"; $p[] = $src; }
    if ($ad !== '') { $sql .= " AND $alias.ad_id = ?"; $p[] = $ad; }
    return [$sql, $p];
}

function q($sql, $params = [])
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

/**
 * Mails con sus filtros. La usan la lista y la descarga, así siempre coinciden.
 * Sin fechas trae todos. "hizo" mira todas las visitas de esa misma persona.
 */
function mails_filtrados($columnas, $final = '')
{
    [$sql, $p] = filtros('t');
    $desde = fecha($_GET['from'] ?? null, ''); $hasta = fecha($_GET['to'] ?? null, '');
    if ($desde !== '') { $sql .= ' AND t.created_at >= ?'; $p[] = a_utc($desde, $desde)[0]; }
    if ($hasta !== '') { $sql .= ' AND t.created_at < ?'; $p[] = a_utc($hasta, $hasta)[1]; }
    $buscar = is_string($_GET['buscar'] ?? null) ? trim($_GET['buscar']) : '';
    if ($buscar !== '') { $sql .= ' AND t.email LIKE ?'; $p[] = '%' . addcslashes($buscar, '%_\\') . '%'; }
    $de = 'FROM sessions a JOIN sessions b ON b.visitor_id = a.visitor_id JOIN events e ON e.session_id = b.session_id WHERE a.session_id = t.session_id';
    $hizo = ['cuaderno' => "e.button = 'descarga_cuaderno'", 'letra' => "e.button = 'descarga_letra'", 'carta' => "e.button = 'descarga_carta'",
             'descargo' => "e.button LIKE 'descarga\\_%'", 'escucho' => "e.button REGEXP '^(spotify|youtube|apple|amazon|cancion)_'"];
    $h = is_string($_GET['hizo'] ?? null) ? $_GET['hizo'] : '';
    if ($h === 'nada') $sql .= " AND NOT EXISTS (SELECT 1 $de AND {$hizo['descargo']})";
    elseif (isset($hizo[$h])) $sql .= " AND EXISTS (SELECT 1 $de AND {$hizo[$h]})";
    $columnas = str_replace('{HIZO}', "(SELECT GROUP_CONCAT(DISTINCT e.button ORDER BY e.button SEPARATOR '|') $de AND ({$hizo['descargo']} OR {$hizo['escucho']}))", $columnas);
    $st = db()->prepare("SELECT $columnas FROM subscribers t LEFT JOIN ad_reference r ON r.ad_id = t.ad_id WHERE 1=1 $sql $final");
    $st->execute($p);
    return $st;
}

/** 'descarga_carta|spotify_pie' -> 'Carta, Escuchó' */
function hizo_texto($v)
{
    $n = ['descarga_cuaderno' => 'Cuaderno', 'descarga_letra' => 'Letra', 'descarga_carta' => 'Carta'];
    $o = [];
    foreach (array_filter(explode('|', (string) $v)) as $b) $o[$n[$b] ?? (strpos($b, 'descarga_') === 0 ? 'Otra descarga' : 'Escuchó')] = 1;
    return implode(', ', array_keys($o));
}
