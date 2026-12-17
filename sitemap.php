<?php
require __DIR__ . '/blog/lib.php';
header('Content-Type: application/xml; charset=utf-8');

$fmtDate = function ($a, $b = '') {
    $raw = trim((string)($a ?: $b));
    if ($raw === '') return '';
    $ts = strtotime($raw);
    return $ts ? '<lastmod>' . date('c', $ts) . '</lastmod>' : '';
};

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
echo '  <url><loc>' . SITE . '/</loc></url>' . "\n";
echo '  <url><loc>' . SITE . '/case-studies/</loc></url>' . "\n";
foreach (live_case_studies() as $cs) {
    if (!empty($cs['noindex']) || !empty($cs['canonical_url'])) continue;
    echo '  <url><loc>' . SITE . '/case-studies/' . h($cs['slug']) . '</loc>' . $fmtDate($cs['updated_at'] ?? '', $cs['published_at'] ?? '') . '</url>' . "\n";
}
echo '  <url><loc>' . SITE . '/blog/</loc></url>' . "\n";
echo '  <url><loc>' . SITE . '/blog/author</loc></url>' . "\n";
echo '  <url><loc>' . SITE . '/blog/author?who=ahsan</loc></url>' . "\n";
foreach (live() as $p) {
    if (!empty($p['noindex']) || !empty($p['canonical'])) continue;
    echo '  <url><loc>' . SITE . '/blog/' . h($p['slug']) . '</loc>' . $fmtDate($p['updated_at'] ?? '', $p['published_at'] ?? '') . '</url>' . "\n";
}
foreach (q("SELECT slug, updated_at FROM pages WHERE status='published' ORDER BY sort_order, id") as $pg) {
    echo '  <url><loc>' . SITE . '/' . h($pg['slug']) . '</loc>' . $fmtDate($pg['updated_at'] ?? '') . '</url>' . "\n";
}
echo '</urlset>';
