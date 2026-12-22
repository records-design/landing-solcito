<?php
/**
 * Autenticación del panel: sesión, login, límite de fuerza bruta.
 * Incluir al principio de cada página del panel.
 */

require_once __DIR__ . '/../backend/config_loader.php';
require_once __DIR__ . '/../backend/helpers.php';
require_once __DIR__ . '/../backend/db.php';

$PANEL_CFG = load_config()['panel'];

// Cookie de sesión endurecida.
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'samesite' => 'Lax',
]);
session_name('solcito_panel');
session_start();

/** ¿La sesión actual está autenticada? */
function is_logged_in()
{
    global $PANEL_CFG;
    // Si se lo borra de config.php, deja de entrar en el momento.
    return !empty($_SESSION['panel_auth']) && usuario_cfg($_SESSION['panel_user'] ?? '', $PANEL_CFG) !== null;
}

/** Redirige al login si no hay sesión válida. */
function require_login()
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

/** ¿La IP está bloqueada por demasiados intentos fallidos recientes? */
function is_locked_out($cfg)
{
    $pdo = db();
    $ipHint = anonymize_ip($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $since = gmdate('Y-m-d H:i:s', time() - ((int) $cfg['lockout_minutes'] * 60));

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS n FROM login_attempts
         WHERE ip_hint = ? AND success = 0 AND attempted_at > ?'
    );
    $stmt->execute([$ipHint, $since]);
    $row = $stmt->fetch();

    return ((int) $row['n']) >= (int) $cfg['max_login_attempts'];
}

/** Registra un intento de login (exitoso o no). */
function record_attempt($success)
{
    $pdo = db();
    $ipHint = anonymize_ip($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $pdo->prepare('INSERT INTO login_attempts (ip_hint, attempted_at, success) VALUES (?, ?, ?)')
        ->execute([$ipHint, gmdate('Y-m-d H:i:s'), $success ? 1 : 0]);
}

/** Un usuario sirve solo si ya tiene cargado el código de su clave. */
function usuario_cfg($user, $cfg)
{
    $u = is_string($user) ? ($cfg['usuarios'][$user] ?? null) : null;
    return is_array($u) && strpos((string) ($u['clave'] ?? ''), '$') === 0 ? $u : null;
}

/** Valida usuario + contraseña contra la config. */
function check_credentials($user, $pass, $cfg)
{
    $u = usuario_cfg($user, $cfg);
    // Si el usuario no existe se verifica igual contra un código fijo, para que
    // el tiempo de respuesta no delate qué usuarios existen.
    $ok = password_verify(is_string($pass) ? $pass : '', $u['clave'] ?? '$2y$12$nUozFvWSO8iXpjgCZtrEJeEe2M08mfBbRdt3YRpY.l6wmOkOLdrx.');
    return $u !== null && $ok;
}

/** ¿El usuario conectado puede descargar los mails? */
function puede_mails()
{
    global $PANEL_CFG;
    return is_logged_in() && !empty(usuario_cfg($_SESSION['panel_user'] ?? '', $PANEL_CFG)['mails']);
}

/** Celda segura para Excel: evita que un texto que empieza con = + - @ se ejecute como fórmula. */
function csv_safe($v)
{
    $v = (string) $v;
    return $v !== '' && strpos("=+-@\t\r", $v[0]) !== false ? "'" . $v : $v;
}
