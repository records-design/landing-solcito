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
