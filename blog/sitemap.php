<?php
require __DIR__ . '/lib.php';
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>' . SITE . '/blog/</loc></url><url><loc>' . SITE . '/blog/author</loc></url><url><loc>' . SITE . '/blog/author?who=ahsan</loc></url>';
foreach (live() as $p) if (!$p['noindex'] && !$p['canonical']) {
    $lastmod = !empty($p['updated_at']) ? date('c', strtotime($p['updated_at'])) : date('c', strtotime($p['published_at']));
    echo '<url><loc>' . SITE . '/blog/' . $p['slug'] . '</loc><lastmod>' . $lastmod . '</lastmod></url>';
}
echo '</urlset>';
