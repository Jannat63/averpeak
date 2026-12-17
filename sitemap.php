<?php
require __DIR__ . '/blog/lib.php';
header('Content-Type: application/xml; charset=utf-8');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
echo '  <url><loc>' . SITE . '/</loc></url>' . "\n";
echo '  <url><loc>' . SITE . '/case-studies/</loc></url>' . "\n";
foreach (live_case_studies() as $cs) {
    if (!empty($cs['noindex']) || !empty($cs['canonical_url'])) continue;
    $lastmod = $cs['updated_at'] ? date('c', strtotime($cs['updated_at'])) : date('c', strtotime($cs['published_at']));
    echo '  <url><loc>' . SITE . '/case-studies/' . h($cs['slug']) . '</loc><lastmod>' . $lastmod . '</lastmod></url>' . "\n";
}
echo '  <url><loc>' . SITE . '/blog/</loc></url>' . "\n";
echo '  <url><loc>' . SITE . '/blog/author</loc></url>' . "\n";
echo '  <url><loc>' . SITE . '/blog/author?who=ahsan</loc></url>' . "\n";
foreach (live() as $p) {
    if (!empty($p['noindex']) || !empty($p['canonical'])) continue;
    $lastmod = $p['updated_at'] ? date('c', strtotime($p['updated_at'])) : date('c', strtotime($p['published_at']));
    echo '  <url><loc>' . SITE . '/blog/' . h($p['slug']) . '</loc><lastmod>' . $lastmod . '</lastmod></url>' . "\n";
}
foreach (q("SELECT slug FROM pages WHERE status='published'") as $pg) echo '  <url><loc>' . SITE . '/' . h($pg['slug']) . '</loc></url>' . "\n";
echo '</urlset>';
