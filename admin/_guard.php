<?php
/* À inclure en tête de chaque page d'admin : exige une session valide. */
require_once __DIR__ . '/../lib.php';
require_login();

/* Petite barre d'administration commune */
function admin_topbar($active = '') {
    $u = current_admin();
    ?>
    <div class="admin-bar">
      <div class="admin-bar__in">
        <a class="admin-bar__brand" href="/admin/">GEST'IMMO · Admin</a>
        <nav class="admin-bar__nav">
          <a href="/admin/" class="<?= $active==='list'?'is-active':'' ?>">Articles</a>
          <a href="/admin/edit.php" class="<?= $active==='new'?'is-active':'' ?>">+ Nouvel article</a>
          <a href="/blog" target="_blank" rel="noopener">Voir le blog ↗</a>
        </nav>
        <span class="admin-bar__user"><?= e($u['username']) ?> · <a href="/admin/logout.php">Déconnexion</a></span>
      </div>
    </div>
    <?php
}
