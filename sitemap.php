<?php
/* Sitemap XML dynamique (pages statiques + articles publiés) */
require_once __DIR__ . '/lib.php';
header('Content-Type: application/xml; charset=utf-8');

$static = [
    '/', '/pages/investir-neuf.html', '/pages/investir-ancien.html', '/pages/viager.html',
    '/pages/vendre.html', '/pages/estimation.html', '/pages/gestion-locative.html',
    '/pages/gestion-technique.html', '/pages/services-a-la-carte.html', '/pages/syndic.html',
    '/pages/assurances.html', '/pages/etat-des-lieux.html', '/pages/pro-nourrice.html',
    '/pages/edl-externalise.html', '/pages/a-propos.html', '/pages/contact.html',
    '/pages/rejoindre.html', '/pages/bareme-honoraires.html', '/pages/mentions-legales.html',
    '/blog',
];

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach ($static as $u) {
    echo '  <url><loc>' . e(SITE_URL . $u) . '</loc></url>' . "\n";
}

try {
    $rows = db()->query("SELECT slug, updated_at FROM articles WHERE status='published' ORDER BY published_at DESC")->fetchAll();
    foreach ($rows as $r) {
        echo '  <url><loc>' . e(article_url($r['slug'])) . '</loc>'
           . '<lastmod>' . date('Y-m-d', strtotime($r['updated_at'])) . '</lastmod>'
           . '<changefreq>monthly</changefreq></url>' . "\n";
    }
} catch (Throwable $ex) { /* base non prête : on sert au moins les pages statiques */ }

echo '</urlset>';
