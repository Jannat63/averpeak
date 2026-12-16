<?php
require __DIR__ . '/lib.php';
$slug = $_GET['slug'] ?? '';
if ($slug === '') {
    $find = trim((string)($_GET['q'] ?? '')); $cat = (string)($_GET['category'] ?? ''); $tag = (string)($_GET['tag'] ?? '');
    $posts = array_values(array_filter(live(), function ($p) use ($find, $cat, $tag) {
        return ($cat === '' || strcasecmp($p['category'], $cat) === 0)
            && ($tag === '' || in_array(strtolower($tag), array_map('trim', explode(',', strtolower($p['tags']))), true))
            && ($find === '' || stripos($p['title'] . ' ' . $p['excerpt'] . ' ' . $p['body'], $find) !== false);
    }));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $filtered = $find . $cat . $tag !== '';
    page_top('Blog | Averpeak', 'SEO and digital marketing articles by Siam Samin.', SITE . '/blog/' . ($page > 1 && !$filtered ? "?page=$page" : ''), $filtered ? '<meta name="robots" content="noindex">' : '');
    echo '<h1>Blog</h1><form><label>Search<input name="q" value="' . h($find) . '"></label></form>';
    $shown = array_slice($posts, ($page - 1) * 10, 10);
    if (!$shown) echo '<p>No posts found.</p>';
    foreach ($shown as $p) echo '<article><h2><a href="/blog/' . h($p['slug']) . '">' . h($p['title']) . '</a></h2><small>' . date('j F Y', strtotime($p['published_at'])) . ($p['category'] ? ' · <a href="/blog/?category=' . h(urlencode($p['category'])) . '">' . h($p['category']) . '</a>' : '') . '</small><p>' . h($p['excerpt']) . '</p></article>';
    $link = function ($n) use ($find, $cat, $tag) { return '/blog/?' . h(http_build_query(array_filter(['q' => $find, 'category' => $cat, 'tag' => $tag, 'page' => $n]))); };
    if ($page > 1) echo '<a href="' . $link($page - 1) . '">Newer</a> ';
    if ($page * 10 < count($posts)) echo '<a href="' . $link($page + 1) . '">Older</a>';
    page_end(); exit;
}
$p = q("SELECT * FROM posts WHERE slug=? AND status='published' AND published_at<=?", [$slug, date('Y-m-d H:i')])->fetch();
if (!$p) foreach (live() as $r) if (in_array($slug, explode(' ', (string)$r['old_slugs']), true)) { header('Location: /blog/' . $r['slug'], true, 301); exit; }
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
echo render($p['body']);
foreach (array_filter(array_map('trim', explode(',', (string)$p['tags']))) as $t) echo '<a href="/blog/?tag=' . h(urlencode($t)) . '">#' . h($t) . '</a> ';
echo '</article>';
page_end();
