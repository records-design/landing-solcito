<?php
require_once __DIR__ . '/auth.php';

// Ya logueado → al panel.
if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (is_locked_out($PANEL_CFG)) {
        $error = 'Demasiados intentos. Probá de nuevo en unos minutos.';
    } else {
        $user = $_POST['user'] ?? '';
        $pass = $_POST['pass'] ?? '';

        if (check_credentials($user, $pass, $PANEL_CFG)) {
            record_attempt(true);
            session_regenerate_id(true);
            $_SESSION['panel_auth'] = true;
            $_SESSION['panel_user'] = $user;
            header('Location: index.php');
            exit;
        } else {
            record_attempt(false);
            $error = 'Usuario o contraseña incorrectos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Solcito · Panel</title>
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0; min-height: 100vh;
      display: flex; align-items: center; justify-content: center;
      background: #050f33; color: #fbfaff;
      font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
    }
    .card {
      width: 100%; max-width: 340px; padding: 32px;
      background: #0a1d5c; border: 1px solid #27418f; border-radius: 14px;
    }
    h1 { margin: 0 0 4px; font-size: 20px; }
    p.sub { margin: 0 0 22px; font-size: 13px; color: #c3d9f7; }
    label { display: block; font-size: 12px; margin: 14px 0 6px; color: #c3d9f7; }
    input {
      width: 100%; padding: 11px 12px; border-radius: 8px;
      border: 1px solid #4a6bc4; background: #050f33; color: #fbfaff; font-size: 15px;
    }
    button {
      width: 100%; margin-top: 22px; padding: 12px;
      border: 0; border-radius: 999px; cursor: pointer;
      background: #efe837; color: #0a1d5c;
      font-weight: 600; font-size: 15px;
    }
    .err { margin-top: 16px; padding: 10px 12px; border-radius: 8px;
           background: #7a1230; color: #ffe3e8; font-size: 13px; }
  </style>
</head>
<body>
  <form class="card" method="POST" autocomplete="off">
    <h1>Panel de estadísticas</h1>
    <p class="sub">Soy Solcito</p>

    <label for="user">Usuario</label>
    <input id="user" name="user" type="text" required autofocus />

    <label for="pass">Contraseña</label>
    <input id="pass" name="pass" type="password" required />

    <button type="submit">Entrar</button>

    <?php if ($error): ?>
      <div class="err"><?= htmlspecialchars($error, ENT_QUOTES) ?></div>
    <?php endif; ?>
  </form>
</body>
</html>
