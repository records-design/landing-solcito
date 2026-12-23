<?php
/** Lista de mails para el panel (los últimos 200 que cumplen los filtros). Solo usuarios con permiso. */
require_once __DIR__ . '/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!is_logged_in()) { http_response_code(401); exit('{"error":"no auth"}'); }
if (!puede_mails()) { http_response_code(403); exit('{"error":"sin permiso"}'); }

$total = (int) mails_filtrados('COUNT(*)')->fetchColumn();
$filas = mails_filtrados("t.email, DATE_FORMAT(t.created_at - INTERVAL " . HORAS_AR . " HOUR, '%d/%m/%Y %H:%i') fecha,
    COALESCE(NULLIF(t.utm_source,''),'directo') fuente, COALESCE(r.ad_name, t.ad_id) anuncio, {HIZO} hizo", 'ORDER BY t.created_at DESC, t.id DESC LIMIT 200')->fetchAll();
foreach ($filas as &$f) $f['hizo'] = hizo_texto($f['hizo']);
unset($f);
echo json_encode(['total' => $total, 'filas' => $filas], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
