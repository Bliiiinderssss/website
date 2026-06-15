<?php
/* Page article — rendue côté serveur, optimisée SEO (meta, OG, JSON-LD) */
require_once __DIR__ . '/lib.php';

$slug = (string)($_GET['slug'] ?? '');
$art = null;
if ($slug !== '') {
    $st = db()->prepare("SELECT * FROM articles WHERE slug = ? AND status='published' LIMIT 1");
    $st->execute([$slug]);
    $art = $st->fetch();
}

if (!$art) {
    http_response_code(404);
    render_head(['title' => 'Article introuvable · ' . SITE_NAME, 'noindex' => true]);
    echo '<body>';
    site_header('blog');
    echo '<section class="page-hero"><div class="wrap"><div class="crumb"><a href="/">Accueil</a> / <a href="/blog">Actualités</a></div>'
       . '<h1>Article introuvable</h1><p class="lead">Cet article n\'existe pas ou n\'est plus disponible. <a href="/blog">Retour aux actualités</a>.</p></div></section>';
    site_footer();
    echo '</body></html>';
    exit;
}

$cover     = $art['cover_image'] ? SITE_URL . $art['cover_image'] : SITE_URL . '/assets/logo-gestimmo.png';
$canonical = article_url($art['slug']);
$published = $art['published_at'] ?: $art['created_at'];
$bodyHtml  = md_to_html($art['body']);
$mins      = reading_time($art['body']);

$jsonld = [
    '@context' => 'https://schema.org', '@type' => 'Article',
    'headline' => $art['title'],
    'description' => $art['excerpt'] ?: ($art['meta_description'] ?: ''),
    'image' => $cover,
    'datePublished' => date('c', strtotime($published)),
    'dateModified'  => date('c', strtotime($art['updated_at'])),
    'author'    => ['@type' => 'Organization', 'name' => $art['author'] ?: SITE_NAME],
    'publisher' => ['@type' => 'Organization', 'name' => SITE_NAME,
                    'logo' => ['@type' => 'ImageObject', 'url' => SITE_URL . '/assets/logo-gestimmo.png']],
    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical],
];
$breadcrumb = ['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[
    ['@type'=>'ListItem','position'=>1,'name'=>'Accueil','item'=>SITE_URL.'/'],
    ['@type'=>'ListItem','position'=>2,'name'=>'Actualités','item'=>SITE_URL.'/blog'],
    ['@type'=>'ListItem','position'=>3,'name'=>$art['title'],'item'=>$canonical],
]];

render_head([
    'title'       => ($art['meta_title'] ?: $art['title']) . ' · ' . SITE_NAME,
    'description' => $art['meta_description'] ?: $art['excerpt'],
    'canonical'   => $canonical,
    'image'       => $cover,
    'type'        => 'article',
    'published'   => $published,
    'modified'    => $art['updated_at'],
    'author'      => $art['author'] ?: SITE_NAME,
    'jsonld'      => $jsonld,
]);
?>
<body>
<?php site_header('blog'); ?>

<article class="article">
  <header class="article-hero">
    <div class="wrap-narrow">
      <div class="crumb"><a href="/">Accueil</a> / <a href="/blog">Actualités</a> / <span><?= e($art['title']) ?></span></div>
      <?php if ($art['category']): ?><span class="eyebrow"><?= e($art['category']) ?></span><?php endif; ?>
      <h1 class="article-title"><?= e($art['title']) ?></h1>
      <?php if ($art['excerpt']): ?><p class="article-lead"><?= e($art['excerpt']) ?></p><?php endif; ?>
      <div class="article-meta">
        <span><?= e($art['author'] ?: SITE_NAME) ?></span>
        <span><?= e(fr_date($published)) ?></span>
        <span><?= (int)$mins ?> min de lecture</span>
      </div>
    </div>
  </header>

  <?php if ($art['cover_image']): ?>
    <div class="wrap-narrow">
      <figure class="article-cover"><img src="<?= e($art['cover_image']) ?>" alt="<?= e($art['cover_alt'] ?: $art['title']) ?>"></figure>
    </div>
  <?php endif; ?>

  <div class="wrap-narrow">
    <div class="article-body"><?= $bodyHtml ?></div>

    <div class="article-cta">
      <h3>Un projet immobilier ? Parlons-en.</h3>
      <p>Un conseiller GEST'IMMO vous rappelle gratuitement sous 2h ouvrées.</p>
      <a href="/pages/contact.html" class="btn btn-primary btn-lg">Être recontacté</a>
    </div>

    <p class="article-back"><a href="/blog">← Toutes les actualités</a></p>
  </div>
</article>

<script type="application/ld+json"><?= json_encode($breadcrumb, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php site_footer(); ?>
</body></html>
