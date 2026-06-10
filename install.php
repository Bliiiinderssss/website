<?php
/* ============================================================
   Installation : crée les tables + le 1er compte admin.
   ⚠️  SUPPRIME ce fichier après l'avoir exécuté une fois.
   ============================================================ */
require_once __DIR__ . '/lib.php';

$messages = []; $ok = true;
try {
    $raw = file_get_contents(__DIR__ . '/schema.sql');
    $raw = preg_replace('/^\s*--.*$/m', '', (string)$raw); // retire les commentaires
    foreach (array_filter(array_map('trim', explode(';', $raw))) as $stmt) {
        if ($stmt !== '') db()->exec($stmt);
    }
    $messages[] = "Tables vérifiées / créées.";

    $st = db()->prepare('SELECT id FROM admins WHERE username = ?');
    $st->execute([ADMIN_USER]);
    if (!$st->fetch()) {
        $hash = password_hash(ADMIN_PASS, PASSWORD_DEFAULT);
        db()->prepare('INSERT INTO admins (username,password_hash,created_at) VALUES (?,?,?)')
            ->execute([ADMIN_USER, $hash, date('Y-m-d H:i:s')]);
        $messages[] = "Compte administrateur « " . ADMIN_USER . " » créé.";
    } else {
        $messages[] = "Le compte administrateur « " . ADMIN_USER . " » existe déjà.";
    }

    // Article d'exemple (seulement si aucun article n'existe encore)
    $cnt = (int) db()->query("SELECT COUNT(*) c FROM articles")->fetch()['c'];
    if ($cnt === 0) {
        $now  = date('Y-m-d H:i:s');
        $body = "Bienvenue sur le blog de " . SITE_NAME . " ! Cet espace vous accompagne dans tous vos projets immobiliers.\n\n"
              . "## Pourquoi un blog ?\n\n"
              . "Parce que l'immobilier se gère mieux quand on est **bien informé**. Vous trouverez ici :\n\n"
              . "- des **guides pratiques** pour investir, vendre et gérer ;\n"
              . "- des **analyses de marché** et de fiscalité ;\n"
              . "- les **actualités** de notre réseau de conseillers.\n\n"
              . "## Un projet en tête ?\n\n"
              . "Nos conseillers vous accompagnent partout en France, dans les DOM-TOM et au Portugal. "
              . "[Contactez-nous](/pages/contact.html) : un expert vous rappelle gratuitement sous 2h ouvrées.\n\n"
              . "> Vous lisez cet article d'exemple ? Connectez-vous à l'administration pour le modifier ou le supprimer.";
        db()->prepare("INSERT INTO articles (slug,title,excerpt,body,author,category,meta_description,status,created_at,updated_at,published_at)
                       VALUES (?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([
                'bienvenue-sur-le-blog-gestimmo',
                "Bienvenue sur le blog " . SITE_NAME,
                "Conseils, guides et actualités pour réussir tous vos projets immobiliers avec " . SITE_NAME . ".",
                $body, SITE_NAME, 'Actualités',
                "Le blog de " . SITE_NAME . " : conseils en investissement, vente et gestion locative immobilière.",
                'published', $now, $now, $now,
            ]);
        $messages[] = "Article d'exemple publié (tu pourras le modifier ou le supprimer dans l'admin).";
    }
} catch (Throwable $ex) {
    $ok = false; $messages[] = "Erreur : " . $ex->getMessage();
}
render_head(['title' => 'Installation · ' . SITE_NAME, 'noindex' => true]);
?>
<body class="admin-body">
<main class="admin-auth" style="max-width:620px">
  <h1 style="margin:0 0 6px">Installation du blog</h1>
  <p style="color:var(--muted); margin:0 0 20px">Résultat de l'initialisation de la base d'articles.</p>
  <ul class="install-log">
    <?php foreach ($messages as $m): ?>
      <li class="<?= $ok ? 'ok' : 'ko' ?>"><?= e($m) ?></li>
    <?php endforeach; ?>
  </ul>
  <?php if ($ok): ?>
    <div class="install-next">
      <strong>Étapes suivantes :</strong>
      <ol>
        <li><a href="/admin/login.php">Connecte-toi à l'administration</a> (identifiants définis dans <code>config.php</code>).</li>
        <li><strong>Supprime ce fichier <code>install.php</code></strong> de ton hébergement (sécurité).</li>
      </ol>
    </div>
  <?php endif; ?>
</main>
</body></html>
