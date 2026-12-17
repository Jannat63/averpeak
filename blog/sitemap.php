<?php
require __DIR__ . '/lib.php';
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>' . SITE . '/blog/</loc></url><url><loc>' . SITE . '/blog/author</loc></url><url><loc>' . SITE . '/blog/author?who=ahsan</loc></url>';
foreach (live() as $p) if (empty($p['noindex']) && empty($p['canonical'])) {
    $raw = trim((string)(!empty($p['updated_at']) ? $p['updated_at'] : ($p['published_at'] ?? '')));
    $ts = $raw !== '' ? strtotime($raw) : false;
    $lm = $ts ? '<lastmod>' . date('c', $ts) . '</lastmod>' : '';
    echo '<url><loc>' . SITE . '/blog/' . h($p['slug']) . '</loc>' . $lm . '</url>';
}
echo '</urlset>';
