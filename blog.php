<?php
/* Liste publique des articles (optimisée SEO) */
require_once __DIR__ . '/lib.php';

$page = max(1, (int)($_GET['p'] ?? 1));
$per  = 9;
$off  = ($page - 1) * $per;

try {
    $total = (int) db()->query("SELECT COUNT(*) c FROM articles WHERE status='published'")->fetch()['c'];
    $st = db()->prepare("SELECT slug,title,excerpt,cover_image,cover_alt,category,author,published_at
                         FROM articles WHERE status='published'
                         ORDER BY published_at DESC LIMIT :lim OFFSET :off");
    $st->bindValue(':lim', $per, PDO::PARAM_INT);
    $st->bindValue(':off', $off, PDO::PARAM_INT);
    $st->execute();
    $arts = $st->fetchAll();
} catch (Throwable $ex) { $total = 0; $arts = []; }
$pages = max(1, (int) ceil($total / $per));

render_head([
    'title'       => "Actualités & conseils immobiliers · " . SITE_NAME,
    'description' => "Conseils, guides et actualités immobilières par " . SITE_NAME . " : investissement neuf et ancien, vente, gestion locative, fiscalité, viager.",
    'canonical'   => SITE_URL . '/blog' . ($page > 1 ? '?p=' . $page : ''),
    'jsonld'      => ['@context'=>'https://schema.org','@type'=>'Blog','name'=>'Actualités '.SITE_NAME,'url'=>SITE_URL.'/blog'],
]);
?>
<body>
<?php site_header('blog'); ?>

<section class="page-hero">
  <div class="wrap">
    <div class="crumb"><a href="/">Accueil</a> / <span>Actualités</span></div>
    <div>
      <span class="eyebrow">Le blog GEST'IMMO</span>
      <h1 style="margin-top:18px">Actualités &amp; <em>conseils</em> immobiliers</h1>
      <p class="lead">Guides pratiques, analyses de marché et conseils d'experts pour investir, vendre et gérer sereinement votre patrimoine immobilier.</p>
    </div>
  </div>
</section>

<section class="blog-list">
  <div class="wrap">
    <?php if (!$arts): ?>
      <div class="blog-empty">
        <h2>Les premiers articles arrivent bientôt</h2>
        <p>Notre équipe prépare des contenus pour vous accompagner dans tous vos projets immobiliers.</p>
        <a href="/pages/contact.html" class="btn btn-primary btn-lg">Être recontacté</a>
      </div>
    <?php else: ?>
      <div class="blog-grid">
        <?php foreach ($arts as $art): ?>
          <article class="blog-card">
            <a class="blog-card__media" href="/blog/<?= e($art['slug']) ?>">
              <?php if ($art['cover_image']): ?>
                <img src="<?= e($art['cover_image']) ?>" alt="<?= e($art['cover_alt'] ?: $art['title']) ?>" loading="lazy">
              <?php else: ?>
                <span class="blog-card__ph" aria-hidden="true">GEST'IMMO</span>
              <?php endif; ?>
            </a>
            <div class="blog-card__body">
              <?php if ($art['category']): ?><span class="blog-card__cat"><?= e($art['category']) ?></span><?php endif; ?>
              <h2 class="blog-card__title"><a href="/blog/<?= e($art['slug']) ?>"><?= e($art['title']) ?></a></h2>
              <p class="blog-card__excerpt"><?= e($art['excerpt']) ?></p>
              <div class="blog-card__meta">
                <span><?= e($art['author'] ?: SITE_NAME) ?></span>
                <span><?= e(fr_date($art['published_at'])) ?></span>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <?php if ($pages > 1): ?>
        <nav class="blog-pager" aria-label="Pagination">
          <?php if ($page > 1): ?><a href="/blog?p=<?= $page-1 ?>">← Précédent</a><?php endif; ?>
          <span>Page <?= $page ?> / <?= $pages ?></span>
          <?php if ($page < $pages): ?><a href="/blog?p=<?= $page+1 ?>">Suivant →</a><?php endif; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<?php site_footer(); ?>
</body></html>
