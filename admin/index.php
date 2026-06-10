<?php
require_once __DIR__ . '/_guard.php';

$arts = db()->query("SELECT id,title,slug,status,published_at,updated_at FROM articles ORDER BY updated_at DESC")->fetchAll();
$pub = 0; foreach ($arts as $a) if ($a['status'] === 'published') $pub++;

render_head(['title' => 'Tableau de bord · Admin ' . SITE_NAME, 'noindex' => true]);
?>
<body class="admin-body">
<?php admin_topbar('list'); ?>
<main class="admin-wrap">
  <div class="admin-head">
    <div>
      <h1>Articles</h1>
      <p class="admin-sub"><?= count($arts) ?> article(s) · <?= $pub ?> publié(s)</p>
    </div>
    <a href="/admin/edit.php" class="btn btn-primary">+ Nouvel article</a>
  </div>

  <?php if (!$arts): ?>
    <div class="admin-empty">
      <p>Aucun article pour l'instant.</p>
      <a href="/admin/edit.php" class="btn btn-primary btn-lg">Écrire le premier article</a>
    </div>
  <?php else: ?>
    <table class="admin-table">
      <thead><tr><th>Titre</th><th>Statut</th><th>Date</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($arts as $a): ?>
          <tr>
            <td>
              <strong><?= e($a['title']) ?></strong>
              <span class="admin-slug">/blog/<?= e($a['slug']) ?></span>
            </td>
            <td>
              <span class="badge <?= $a['status'] === 'published' ? 'badge-pub' : 'badge-draft' ?>">
                <?= $a['status'] === 'published' ? 'Publié' : 'Brouillon' ?>
              </span>
            </td>
            <td><?= e(fr_date($a['published_at'] ?: $a['updated_at'])) ?></td>
            <td class="admin-actions">
              <a href="/admin/edit.php?id=<?= (int)$a['id'] ?>">Modifier</a>
              <?php if ($a['status'] === 'published'): ?>
                <a href="/blog/<?= e($a['slug']) ?>" target="_blank" rel="noopener">Voir</a>
              <?php endif; ?>
              <form method="post" action="/admin/delete.php" onsubmit="return confirm('Supprimer définitivement cet article ?');">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                <button type="submit" class="link-danger">Supprimer</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</main>
</body></html>
