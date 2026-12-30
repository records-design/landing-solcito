<?php
require_once __DIR__ . '/auth.php';
require_login();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Solcito · Estadísticas</title>
<style>
:root{--bg:#050f33;--card:#0a1d5c;--line:#27418f;--text:#fbfaff;--muted:#c3d9f7;--gold:#efe837;--accent:#6addff;--ok:#6ff0a4;--mal:#ffb0bd}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:14px/1.45 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
header{display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center;justify-content:space-between;padding:16px 24px;border-bottom:1px solid var(--line)}
h1{font-size:18px;margin:0}h2{font-size:15px;margin:0 0 4px}a{color:var(--muted)}
.dot{display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--ok);margin-right:6px}
.derecha{display:flex;gap:16px;align-items:center;font-size:13px;color:var(--muted)}
main{max-width:1200px;margin:0 auto;padding:20px 24px 60px}
.controles{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:14px}
input,select,button,.boton{font:inherit;font-size:13px;background:var(--card);color:var(--text);border:1px solid var(--line);border-radius:8px;padding:8px 12px;text-decoration:none;max-width:100%}
input{color-scheme:dark}button{cursor:pointer}button[aria-pressed=true]{border-color:var(--gold);color:var(--gold)}
.boton--oro{background:var(--gold);color:#0a1d5c;border:0;font-weight:600}
:focus-visible{outline:2px solid var(--gold);outline-offset:2px}
.nota{color:var(--muted);font-size:12.5px;margin:0 0 12px}
.tarjetas{display:grid;grid-template-columns:repeat(auto-fit,minmax(165px,1fr));gap:12px;margin-bottom:16px}
.panel{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:16px 18px;min-width:0}
.tarjetas .panel span{display:block;font-size:12.5px;color:var(--muted)}.tarjetas b{font-size:28px;line-height:1.3;font-variant-numeric:tabular-nums}
.dif.sube{color:var(--ok)!important}.dif.baja{color:var(--mal)!important}
.grilla{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.ancho{grid-column:1/-1}
@media(max-width:820px){.grilla{grid-template-columns:minmax(0,1fr)}main,header{padding-left:16px;padding-right:16px}}
.scroll{overflow-x:auto}table{width:100%;border-collapse:collapse;font-size:13px}
th,td{text-align:right;padding:7px 8px;border-bottom:1px solid var(--line);font-variant-numeric:tabular-nums;white-space:nowrap}
th{color:var(--muted);font-weight:500}th:first-child,td:first-child{text-align:left;white-space:normal;min-width:130px;overflow-wrap:anywhere}
td small{color:var(--muted);margin-left:5px}tr.pocas{opacity:.62}
.paso{margin:12px 0}.paso div:first-child{display:flex;justify-content:space-between;gap:12px}.riel{height:9px;border-radius:9px;background:#ffffff14;margin-top:5px;overflow:hidden}.riel i{display:block;height:100%;border-radius:9px;background:linear-gradient(90deg,var(--accent),var(--gold))}
.estado{list-style:none;margin:0 0 14px;padding:0}.estado li{padding:7px 0;border-bottom:1px solid var(--line)}.estado .si::before{content:'✓ ';color:var(--ok);font-weight:700}.estado .no::before{content:'• ';color:var(--gold);font-weight:700}.estado .mal::before{content:'✕ ';color:var(--mal);font-weight:700}
.copiar{display:flex;gap:8px;align-items:flex-start}.copiar code{flex:1;min-width:0;background:var(--bg);border:1px solid var(--line);border-radius:8px;padding:10px;font-size:12px;overflow-wrap:anywhere}
.columnas{display:flex;align-items:flex-end;gap:3px;height:180px;margin-top:14px}.columnas div{flex:1;min-width:2px;background:var(--accent);border-radius:3px 3px 0 0}.columnas div:hover{background:var(--gold)}
.ejes{display:flex;justify-content:space-between;color:var(--muted);font-size:12px;margin-top:6px}
::placeholder{color:var(--muted);opacity:1}
.lista{max-height:460px;overflow:auto}
#aviso{display:none;margin-bottom:14px;border-color:var(--mal)}
</style>
</head>
<body>
<header><h1>☀️ Solcito · Estadísticas</h1>
<div class="derecha"><span><i class="dot"></i><b id="ahora">–</b> en la página ahora</span><a href="logout.php">Salir</a></div></header>
<main>
<div class="controles" id="rapidos">
<button data-d="0">Hoy</button><button data-d="1">Ayer</button><button data-d="6">7 días</button><button data-d="29">30 días</button>
<input type="date" id="from" aria-label="Desde"><input type="date" id="to" aria-label="Hasta">
<select id="fuente" aria-label="Fuente"><option value="">Todas las fuentes</option></select>
<select id="anuncio" aria-label="Anuncio"><option value="">Todos los anuncios</option></select>
<?php if (puede_mails()): ?><a class="boton boton--oro" href="#mails">Ver mails</a><?php endif; ?><a class="boton" id="csvEventos" href="#">Descargar eventos</a>
</div>
<div class="panel" id="aviso" role="alert"></div>
<p class="nota" id="comparado"></p>
<section class="tarjetas" id="tarjetas"></section>
<section class="grilla">
<div class="panel ancho"><h2>Visitas por día</h2><div class="columnas" id="dias"></div><div class="ejes" id="diasEje"></div></div>
<div class="panel"><h2>Embudo</h2><p class="nota">De todas las visitas, cuántas llegaron a cada paso.</p><div id="embudo"></div></div>
<div class="panel"><h2>Qué hicieron</h2><p class="nota">Visitas que tocaron cada cosa al menos una vez.</p><div id="acciones"></div></div>
<?php if (puede_mails()): ?><div class="panel ancho" id="mails"><h2>Mails</h2><p class="nota">Las personas que dejaron su mail. Tiene sus propios filtros: sin fechas, muestra todos. La descarga trae lo mismo que está filtrado y se abre con Excel.</p>
<form class="controles" id="mFiltros">
<input type="search" name="buscar" placeholder="Buscar mail" aria-label="Buscar mail">
<label>Desde <input type="date" name="from"></label><label>Hasta <input type="date" name="to"></label>
<select name="utm_source" id="mFuente" aria-label="Fuente"><option value="">Todas las fuentes</option></select>
<select name="ad_id" id="mAnuncio" aria-label="Anuncio"><option value="">Todos los anuncios</option></select>
<select name="hizo" aria-label="Qué hizo"><option value="">Todo lo que hicieron</option><option value="cuaderno">Descargó el cuaderno</option><option value="letra">Descargó la letra</option><option value="carta">Descargó la carta</option><option value="nada">No descargó nada</option><option value="escucho">Fue a escuchar</option></select>
<button type="reset">Limpiar</button><a class="boton boton--oro" id="csvMails" href="export.php?que=mails">Descargar mails</a>
</form><p class="nota" id="mTotal" role="status"></p><div class="scroll lista" id="mLista"></div></div><?php endif; ?>
<div class="panel ancho"><h2>Resultados por anuncio</h2><p class="nota">Aparecen los anuncios cuyo link lleva los parámetros de campaña.</p><div class="scroll" id="anuncios"></div></div>
<div class="panel"><h2>Resultados por campaña</h2><p class="nota">Solo las visitas que llegaron por pauta.</p><div class="scroll" id="campanias"></div></div>
<div class="panel"><h2>Resultados por conjunto de anuncios</h2><p class="nota">Se muestra el número de ID que usa Meta.</p><div class="scroll" id="conjuntos"></div></div>
<div class="panel"><h2>Conexión con Meta</h2><p class="nota">Para que Meta sepa qué anuncios funcionan.</p><ul class="estado" id="metaEstado"></ul></div>
<div class="panel"><h2>Eventos para Meta</h2><p class="nota">Registrados en la página y, de esos, cuántos confirmó Meta desde el servidor.</p><div class="scroll" id="metaEventos"></div></div>
<div class="panel ancho"><h2>Parámetros de URL para los anuncios</h2><p class="nota">Pegar esta línea en cada anuncio de Meta, en “Parámetros de URL”. Sin esto, el panel no sabe qué anuncio trajo cada visita.</p><div class="copiar"><code id="params">utm_source={{site_source_name}}&amp;utm_medium=paid_social&amp;utm_campaign={{campaign.name}}&amp;utm_content={{ad.name}}&amp;campaign_id={{campaign.id}}&amp;adset_id={{adset.id}}&amp;ad_id={{ad.id}}&amp;placement={{placement}}</code><button id="copiar">Copiar</button></div></div>
<div class="panel ancho"><h2>De dónde vienen</h2><p class="nota">En gris, las que tienen menos de 30 visitas: su porcentaje todavía no es confiable.</p><div class="scroll" id="fuentes"></div></div>
<div class="panel"><h2>Pauta y orgánico</h2><div class="scroll" id="tipo"></div></div>
<div class="panel"><h2>Nuevos y recurrentes</h2><div class="scroll" id="nuevos"></div></div>
<div class="panel"><h2>Días de la semana</h2><div class="scroll" id="semana"></div></div>
<div class="panel"><h2>Dispositivos</h2><div class="scroll" id="dispositivos"></div></div>
<div class="panel"><h2>Ubicación del anuncio</h2><div class="scroll" id="ubicaciones"></div></div>
<div class="panel"><h2>Clics por botón</h2><div class="scroll" id="botones"></div></div>
<div class="panel"><h2>Países</h2><div class="scroll" id="paises"></div></div>
<div class="panel"><h2>Ciudades</h2><div class="scroll" id="ciudades"></div></div>
<div class="panel ancho"><h2>A qué hora entran</h2><p class="nota">Hora de Argentina.</p><div class="columnas" id="horas"></div><div class="ejes"><span>0 h</span><span>6 h</span><span>12 h</span><span>18 h</span><span>23 h</span></div></div>
</section>
</main>
<script>
const $ = id => document.getElementById(id), num = n => (+n || 0).toLocaleString('es-AR');
const pct = (a, b) => +b ? (a / b * 100).toLocaleString('es-AR', { maximumFractionDigits: 1 }) + '%' : '–';
// Los nombres de fuentes y anuncios llegan por la URL: siempre como texto, nunca como HTML.
const el = (t, txt, c) => { const e = document.createElement(t); if (txt != null) e.textContent = txt; if (c) e.className = c; return e; };
const NOMBRES = { directo: 'Directo / sin etiqueta', ig: 'Instagram', instagram: 'Instagram', fb: 'Facebook', facebook: 'Facebook', an: 'Audience Network', msg: 'Messenger', google: 'Google', tiktok: 'TikTok', mobile: 'Celular', desktop: 'Computadora', tablet: 'Tablet', '?': 'Sin dato',
  spotify_portada: 'Spotify (portada)', spotify_canciones: 'Spotify (canciones)', spotify_pie: 'Spotify (pie)', spotify_reproductor: 'Spotify (reproductor)', youtube_portada: 'YouTube (portada)', youtube_canciones: 'YouTube (canciones)', youtube_pie: 'YouTube (pie)',
  apple_canciones: 'Apple Music', amazon_canciones: 'Amazon Music', instagram_pie: 'Instagram', tiktok_pie: 'TikTok', descarga_cuaderno: 'Descargó el cuaderno', descarga_letra: 'Descargó la letra', descarga_carta: 'Descargó la carta',
  PageView: 'Entró a la página (PageView)', EscucharCancion: 'Fue a escuchar (EscucharCancion)', Lead: 'Dejó el mail (Lead)', Descarga: 'Descargó (Descarga)', ClicBoton: 'Otros clics (ClicBoton)',
  menu_escuchala: 'Menú: ¡Escuchala!', menu_descargable: 'Menú: Descargable', web_soysolcito: 'www.soysolcito.com', contrataciones: 'Contrataciones', prensa: 'Prensa' };
const lindo = n => Object.hasOwn(NOMBRES, n) ? NOMBRES[n] : n;
const dia = s => s.split('-').reverse().slice(0, 2).join('/');
const local = d => new Date(Date.now() - 3 * 3600e3 - d * 864e5).toISOString().slice(0, 10);

function tabla(id, filas, cab, celdas) {
  const c = $(id); c.replaceChildren();
  if (!filas.length) return c.append(el('p', 'Todavía no hay datos en estas fechas.', 'nota'));
  const t = el('table'), h = el('tr'); cab.forEach(x => h.append(el('th', x)));
  const th = el('thead'), tb = el('tbody'); th.append(h);
  filas.forEach(f => { const r = el('tr'); celdas(f).forEach(v => { const td = el('td'); Array.isArray(v) ? td.append(v[0], el('small', v[1])) : td.append(v); r.append(td); });
    if (id === 'fuentes' && f.visitas < 30) r.className = 'pocas'; tb.append(r); });
  t.append(th, tb); c.append(t);
}
const CAB = ['', 'Visitas', 'Escucharon', 'Mails', 'Descargaron'];
const fila = f => [lindo(f.nombre), num(f.visitas), ...['escucho', 'mail', 'descargo'].map(k => [num(f[k]), pct(f[k], f.visitas)])];
function barras(id, pasos, total) {
  $(id).replaceChildren(...pasos.map(([n, v]) => { const p = el('div', null, 'paso'), a = el('div'), r = el('div', null, 'riel'), i = el('i');
    a.append(el('span', n), el('span', num(v) + ' · ' + pct(v, total))); i.style.width = (total ? v / total * 100 : 0) + '%'; r.append(i); p.append(a, r); return p; }));
}
function columnas(id, datos) {
  const max = Math.max(1, ...datos.map(d => d[1]));
  $(id).replaceChildren(...datos.map(([n, v]) => { const e = el('div'); e.style.height = Math.max(v ? 2 : 0, v / max * 100) + '%'; e.title = n + ': ' + num(v) + ' visitas'; return e; }));
}
function opciones(id, lista) {
  const s = $(id); if (s.options.length > 1) return;
  lista.forEach(([v, t]) => { const o = el('option', t); o.value = v; s.append(o); });
}
let turno = 0;
async function cargar() {
  const mio = ++turno, q = new URLSearchParams({ from: $('from').value, to: $('to').value });
  if ($('fuente').value) q.set('utm_source', $('fuente').value);
  if ($('anuncio').value) q.set('ad_id', $('anuncio').value);
  $('csvEventos').href = 'export.php?que=eventos&' + q;
  document.querySelectorAll('[data-d]').forEach(b => { const n = +b.dataset.d; b.setAttribute('aria-pressed', $('from').value === local(n) && $('to').value === local(n === 1 ? 1 : 0)); });
  let d;
  try { const r = await fetch('data.php?' + q); if (r.status === 401) return location.href = 'login.php'; if (!r.ok) throw 0; d = await r.json(); $('aviso').style.display = 'none'; }
  catch (e) { $('aviso').textContent = 'No se pudieron cargar los datos. Probá recargar la página.'; $('aviso').style.display = 'block'; return; }
  if (mio !== turno) return; // llegó una respuesta vieja
  const t = d.totales, a = d.antes;
  $('ahora').textContent = num(d.ahora);
  $('comparado').textContent = `Comparado con el período anterior (${dia(d.rango.antes_from)} al ${dia(d.rango.antes_to)}).`;
  opciones('fuente', d.lista_fuentes.map(f => [f, lindo(f)])); opciones('anuncio', d.lista_anuncios.map(x => [x.ad_id, x.nombre]));
  if ($('mails')) { opciones('mFuente', d.lista_fuentes.map(f => [f, lindo(f)])); opciones('mAnuncio', d.lista_anuncios.map(x => [x.ad_id, x.nombre])); }
  const seg = s => s == null ? '–' : s >= 60 ? Math.floor(s / 60) + ' min ' + s % 60 + ' s' : s + ' s';
  $('tarjetas').replaceChildren(...[['Visitas', 'visitas'], ['Personas', 'personas'], ['Fueron a escuchar', 'escucho'], ['Dejaron el mail', 'mail'], ['Descargaron', 'descargo'], ['Tiempo promedio', 'segundos', seg]].map(([n, k, f]) => {
    const c = el('div', null, 'panel'), x = +t[k] || 0, y = +a[k] || 0, p = y ? Math.round((x - y) / y * 100) : null;
    c.append(el('span', n), el('b', (f || num)(t[k])), el('span', y ? (p > 0 ? '+' : '') + p + '% vs. antes' : x ? 'antes: 0' : 'sin datos antes', 'dif' + (p > 0 ? ' sube' : p < 0 ? ' baja' : ''))); return c; }));
  const mapa = Object.fromEntries(d.dias.map(x => [x.nombre, +x.visitas])), dias = [];
  for (let f = new Date(d.rango.from + 'T00:00Z'), n = 0; f <= new Date(d.rango.to + 'T00:00Z') && n < 400; f.setUTCDate(f.getUTCDate() + 1), n++) { const k = f.toISOString().slice(0, 10); dias.push([dia(k), mapa[k] || 0]); }
  columnas('dias', dias); $('diasEje').replaceChildren(el('span', dia(d.rango.from)), el('span', 'máximo: ' + num(Math.max(...dias.map(x => x[1])))), el('span', dia(d.rango.to)));
  const hs = Object.fromEntries(d.horas.map(x => [x.nombre, +x.visitas])); columnas('horas', [...Array(24).keys()].map(h => [h + ' h', hs[h] || 0]));
  barras('embudo', [['Entraron', t.visitas], ['Tocaron algo', t.clic], ['Dejaron el mail', t.mail], ['Descargaron', t.descargo]], t.visitas);
  barras('acciones', [['Spotify', t.spotify], ['YouTube', t.youtube], ['Cuaderno de juegos', t.cuaderno], ['Letra de la canción', t.letra], ['Carta a los Reyes', t.carta]], t.visitas);
  for (const [id, n] of [['campanias', 'Campaña'], ['conjuntos', 'Conjunto'], ['nuevos', 'Visitante'], ['fuentes', 'Fuente'], ['tipo', 'Tipo'], ['dispositivos', 'Dispositivo'], ['ubicaciones', 'Ubicación'], ['paises', 'País'], ['ciudades', 'Ciudad']]) tabla(id, d[id], [n, ...CAB.slice(1)], fila);
  const DIAS = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
  tabla('anuncios', d.anuncios, ['Anuncio', 'Campaña', 'Red', ...CAB.slice(1)], f => { const x = fila(f);
    return [x[0], f.campania || '–', f.redes ? f.redes.split('|').map(lindo).join(' + ') : '–', ...x.slice(1)]; });
  tabla('semana', d.semana, ['Día', ...CAB.slice(1)], f => fila({ ...f, nombre: DIAS[f.nombre] }));
  const m = d.meta, distintos = m.pixel_web && m.pixel_servidor && m.pixel_web !== m.pixel_servidor;
  $('metaEstado').replaceChildren(...[
    m.pixel_web ? ['si', 'Píxel cargado en la página: ' + m.pixel_web] : ['no', 'Falta el ID del píxel en config.js'],
    m.servidor_activo ? ['si', 'Envío desde el servidor activado (Conversions API)'] : ['no', 'Falta activar el envío desde el servidor en config.php'],
    distintos && ['mal', 'El píxel de la página y el del servidor son distintos: tienen que ser el mismo'],
    m.modo_prueba && ['mal', 'Está en modo prueba: vaciar test_event_code antes de la pauta'],
    m.ultimo ? ['si', 'Último evento confirmado por Meta: ' + m.ultimo] : ['no', 'Meta todavía no confirmó ningún evento del servidor'],
  ].filter(Boolean).map(([c, t]) => el('li', t, c)));
  tabla('metaEventos', m.eventos, ['Evento', 'Registrados', 'Confirmados'], f => [lindo(f.nombre), num(f.total), m.servidor_activo || +f.enviados ? [num(f.enviados), pct(f.enviados, f.total)] : '–']);
  tabla('botones', d.botones, ['Botón', 'Clics', 'Visitas'], f => [lindo(f.nombre), num(f.clics), num(f.visitas)]);
}
document.querySelectorAll('[data-d]').forEach(b => b.onclick = () => { const n = +b.dataset.d; $('from').value = local(n); $('to').value = local(n === 1 ? 1 : 0); cargar(); });
$('copiar').onclick = async () => {
  try { await navigator.clipboard.writeText($('params').textContent); $('copiar').textContent = '¡Copiado!'; }
  catch (e) { getSelection().selectAllChildren($('params')); $('copiar').textContent = 'Seleccionado: Cmd+C'; }
  setTimeout(() => $('copiar').textContent = 'Copiar', 2500);
};
// Lista de mails (solo para usuarios con permiso).
let turnoMails = 0, espera;
async function mails() {
  const mio = ++turnoMails, q = new URLSearchParams([...new FormData($('mFiltros'))].filter(x => x[1].trim()));
  $('csvMails').href = 'export.php?que=mails&' + q;
  let d;
  try { const r = await fetch('mails.php?' + q); if (r.status === 401) return location.href = 'login.php'; if (!r.ok) throw 0; d = await r.json(); }
  catch (e) { if (mio === turnoMails) { $('mLista').replaceChildren(); $('mTotal').textContent = 'No se pudieron cargar los mails.'; } return; }
  if (mio !== turnoMails) return;
  $('mTotal').textContent = num(d.total) + (d.total === 1 ? ' mail' : ' mails') + (d.total > d.filas.length ? '. Se ven los últimos ' + d.filas.length + '; la descarga los trae todos.' : '');
  if (!d.total) return $('mLista').replaceChildren(el('p', 'No hay mails con esos filtros.', 'nota'));
  tabla('mLista', d.filas, ['Mail', 'Fecha', 'Fuente', 'Anuncio', 'Qué hizo'], f => [f.email, f.fecha, lindo(f.fuente), f.anuncio || '–', f.hizo || '–']);
}
if ($('mails')) {
  $('mFiltros').onsubmit = e => { e.preventDefault(); mails(); };
  $('mFiltros').oninput = () => { clearTimeout(espera); espera = setTimeout(mails, 350); };
  $('mFiltros').onreset = () => setTimeout(mails);
  mails();
}
['from', 'to', 'fuente', 'anuncio'].forEach(i => $(i).onchange = cargar);
$('from').value = local(6); $('to').value = local(0); cargar(); setInterval(() => document.hidden || cargar(), 60000);
</script>
</body>
</html>
