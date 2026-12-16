<?php
require __DIR__ . '/lib.php';
$slug = $_GET['slug'] ?? '';
if ($slug === '') {
    page_top('Blog | Averpeak', 'SEO and digital marketing articles by Siam Samin.', SITE . '/blog/');
    echo '<h1>Blog</h1>';
    $posts = live();
    if (!$posts) echo '<p>No posts yet.</p>';
    foreach ($posts as $p) echo '<article><h2><a href="/blog/' . h($p['slug']) . '">' . h($p['title']) . '</a></h2><small>' . date('j F Y', strtotime($p['published_at'])) . '</small><p>' . h($p['excerpt']) . '</p></article>';
    page_end(); exit;
}
$p = q("SELECT * FROM posts WHERE slug=? AND status='published' AND published_at<=?", [$slug, date('Y-m-d H:i')])->fetch();
if (!$p) { http_response_code(404); page_top('Page not found | Averpeak', '', SITE . '/blog/', '<meta name="robots" content="noindex">'); echo '<h1>Post not found</h1>'; page_end(); exit; }
$url = $p['canonical'] ?: SITE . '/blog/' . $p['slug'];
$img = $p['image'] ? (strpos($p['image'], '/') === 0 ? SITE . $p['image'] : $p['image']) : SITE . '/assets/img/og-image.png';
$desc = $p['meta_description'] ?: $p['excerpt'];
$ld = ['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $p['title'], 'description' => $desc, 'image' => $img, 'mainEntityOfPage' => $url,
    'datePublished' => date('c', strtotime($p['published_at'])), 'dateModified' => date('c', strtotime($p['updated_at'])), 'author' => ['@type' => 'Person', 'name' => $p['author']]];
$head = '<meta property="og:type" content="article"><meta property="og:image" content="' . h($img) . '"><meta name="twitter:card" content="summary_large_image">'
    . ($p['noindex'] ? '<meta name="robots" content="noindex">' : '') . '<script type="application/ld+json">' . json_encode($ld, JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
page_top($p['seo_title'] ?: $p['title'] . ' | Averpeak', $desc, $url, $head);
echo '<article><h1>' . h($p['title']) . '</h1><small>' . h($p['author']) . ' · ' . date('j F Y', strtotime($p['published_at'])) . '</small>';
if ($p['image']) echo '<img src="' . h($p['image']) . '" alt="' . h($p['image_alt']) . '">';
echo render($p['body']) . '</article>';
page_end();
