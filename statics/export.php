<?php
/** Descarga en CSV: export.php?que=mails | export.php?que=eventos (respeta fechas y filtros). */
require_once __DIR__ . '/lib.php';
require_login();

$mails = ($_GET['que'] ?? 'mails') !== 'eventos';
if ($mails && !puede_mails()) { http_response_code(403); exit('Tu usuario no puede descargar los mails.'); }
$h = HORAS_AR;

if ($mails) {
    // Mismos filtros que la lista del panel. Sin fechas, baja todos.
    $cab = ['mail', 'fecha (hora Argentina)', 'fuente', 'campaña', 'anuncio', 'qué hizo'];
    $st = mails_filtrados("t.email, t.created_at - INTERVAL $h HOUR, t.utm_source, t.utm_campaign, COALESCE(r.ad_name, t.ad_id), {HIZO}", 'ORDER BY t.created_at, t.id');
    $nombre = 'mails_' . hoy_ar();
} else {
    [$from, $to] = rango_pedido();
    [$fSql, $fPar] = filtros('t');
    $cab = ['fecha (hora Argentina)', 'tipo', 'boton', 'visita', 'fuente', 'campaña', 'anuncio', 'ubicación', 'dispositivo', 'país', 'ciudad', 'enviado a Meta'];
    $st = db()->prepare("SELECT t.created_at - INTERVAL $h HOUR, t.event_name, t.button, t.session_id, t.utm_source, t.utm_campaign, t.ad_id, t.placement,
            t.device_type, t.country_code, t.city, t.sent_to_meta FROM events t WHERE t.created_at >= ? AND t.created_at < ? $fSql ORDER BY t.created_at");
    $st->execute(array_merge(a_utc($from, $to), $fPar));
    $nombre = "eventos_{$from}_a_{$to}";
}

header('Content-Type: text/csv; charset=utf-8');
header("Content-Disposition: attachment; filename=\"solcito_$nombre.csv\"");
header('Cache-Control: no-store');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // para que Excel lea bien los acentos
fputcsv($out, $cab, ';', '"', '');
while ($f = $st->fetch(PDO::FETCH_NUM)) {
    if ($mails) $f[5] = hizo_texto($f[5]);
    fputcsv($out, array_map('csv_safe', $f), ';', '"', '');
}
