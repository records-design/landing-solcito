<?php
/** Descarga en CSV: export.php?que=mails | export.php?que=eventos (respeta fechas y filtros). */
require_once __DIR__ . '/lib.php';
require_login();

[$from, $to] = rango_pedido();
$mails = ($_GET['que'] ?? 'mails') !== 'eventos';
[$fSql, $fPar] = filtros('t');
if ($mails && !puede_mails()) { http_response_code(403); exit('Tu usuario no puede descargar los mails.'); }
$h = HORAS_AR;

if ($mails) {
    $cab = ['mail', 'fecha (hora Argentina)', 'fuente', 'campaña', 'anuncio'];
    $sql = "SELECT t.email, t.created_at - INTERVAL $h HOUR, t.utm_source, t.utm_campaign, t.ad_id FROM subscribers t";
} else {
    $cab = ['fecha (hora Argentina)', 'tipo', 'boton', 'visita', 'fuente', 'campaña', 'anuncio', 'ubicación', 'dispositivo', 'país', 'ciudad', 'enviado a Meta'];
    $sql = "SELECT t.created_at - INTERVAL $h HOUR, t.event_name, t.button, t.session_id, t.utm_source, t.utm_campaign, t.ad_id, t.placement,
            t.device_type, t.country_code, t.city, t.sent_to_meta FROM events t";
}
$st = db()->prepare("$sql WHERE t.created_at >= ? AND t.created_at < ? $fSql ORDER BY t.created_at");
$st->execute(array_merge(a_utc($from, $to), $fPar));

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="solcito_' . ($mails ? 'mails' : 'eventos') . "_{$from}_a_{$to}.csv\"");
header('Cache-Control: no-store');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // para que Excel lea bien los acentos
fputcsv($out, $cab, ';', '"', '');
while ($f = $st->fetch(PDO::FETCH_NUM)) { fputcsv($out, array_map('csv_safe', $f), ';', '"', ''); }
