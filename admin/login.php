<?php
require_once __DIR__ . '/../lib.php';
boot_session();
if (current_admin()) { header('Location: /admin/'); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (login_blocked()) {
        $err = "Trop de tentatives. Patiente quelques minutes avant de réessayer.";
    } elseif (login_attempt(trim($_POST['username'] ?? ''), $_POST['password'] ?? '')) {
        login_reset_throttle();
        header('Location: /admin/'); exit;
    } else {
        login_register_fail();
        $err = "Identifiant ou mot de passe incorrect.";
    }
}
render_head(['title' => 'Connexion · Admin ' . SITE_NAME, 'noindex' => true]);
?>
<body class="admin-body">
<main class="admin-auth">
  <a class="admin-auth__brand" href="/"><img src="/assets/logo-gestimmo.png" alt="GEST'IMMO"></a>
  <h1>Espace rédaction</h1>
  <p class="admin-auth__sub">Connecte-toi pour publier et gérer les articles.</p>
  <?php if ($err): ?><div class="admin-alert ko"><?= e($err) ?></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <label>Identifiant
      <input type="text" name="username" required autofocus>
    </label>
    <label>Mot de passe
      <input type="password" name="password" required>
    </label>
    <button type="submit" class="btn btn-primary btn-lg" style="width:100%">Se connecter</button>
  </form>
  <p class="admin-auth__foot"><a href="/">← Retour au site</a></p>
</main>
</body></html>
