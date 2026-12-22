<?php
/**
 * Ayuda para la instalación: convierte la contraseña elegida en el código que
 * va en backend/config.php ('password_hash'). No guarda ni envía nada.
 * Se desactiva sola cuando el panel ya tiene una clave cargada.
 */
require_once __DIR__ . '/../backend/config_loader.php';
if (strpos((string) (load_config()['panel']['password_hash'] ?? ''), '$') === 0) {
    http_response_code(404);
    exit('El panel ya tiene una clave cargada.');
}
$pass = (string) ($_POST['pass'] ?? '');
$hash = strlen($pass) >= 10 ? password_hash($pass, PASSWORD_DEFAULT) : '';
?>
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow"><title>Crear clave del panel</title>
<style>body{font-family:system-ui,sans-serif;max-width:560px;margin:60px auto;padding:0 20px;line-height:1.5}input,button{font:inherit;padding:10px;width:100%;box-sizing:border-box;margin-top:10px}code{display:block;background:#f2f2f2;padding:14px;word-break:break-all}</style></head><body>
<h1>Crear clave del panel</h1>
<form method="POST"><label for="p">Elegí una contraseña (mínimo 10 caracteres)</label>
<input id="p" type="password" name="pass" minlength="10" required autocomplete="new-password"><button>Generar código</button></form>
<?php if ($hash): ?><p>Copiá este código y pegalo en <b>backend/config.php</b>, en <b>password_hash</b>:</p><code><?= htmlspecialchars($hash, ENT_QUOTES) ?></code><?php endif; ?>
</body></html>
