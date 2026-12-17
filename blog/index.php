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
    $title = $cat !== '' ? "$cat articles | Averpeak Blog" : 'Averpeak Blog | SEO & Digital Marketing Guides' . ($page > 1 ? " (page $page)" : '');
    $url = SITE . '/blog/' . ($page > 1 && !$filtered ? "?page=$page" : '');
    $shown = array_slice($posts, ($page - 1) * 9, 9);
    $items = [];
    foreach ($shown as $i => $p) $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => SITE . '/blog/' . $p['slug']];
    $ld = ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $title, 'url' => $url, 'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => $items]];
    $head = ($filtered ? '<meta name="robots" content="noindex,follow">' : '') . '<meta property="og:type" content="website"><meta property="og:image" content="' . h(absolute(cfg('banner_image') ?: '/assets/img/og-image.png')) . '"><script type="application/ld+json">' . json_encode($ld, JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
    page_top($title, cfg('banner_text'), $url, $head);
    echo '<section class="hub-hero"><div class="wrap"><h1>' . h($cat ?: cfg('banner_title')) . '</h1><p>' . h(cfg('banner_text')) . '</p><form class="search" role="search" action="/blog/"><input type="search" name="q" value="' . h($find) . '" placeholder="Search articles" aria-label="Search articles"><button class="btn">Search</button></form>';
    $cats = array_unique(array_filter(array_column(live(), 'category')));
    if ($cats) { echo '<nav class="chips" aria-label="Categories"><a class="pill" href="/blog/">All</a>'; foreach ($cats as $c) echo '<a class="pill" href="/blog/?category=' . h(urlencode($c)) . '">' . h($c) . '</a>'; echo '</nav>'; }
    echo '</div></section><div class="wrap">';
    if (cfg('banner_image') && !$filtered) echo '<div class="banner">' . img(cfg('banner_image'), '', 'fetchpriority="high"') . '</div>';
    $card = function ($p) {
        echo '<article class="card">' . ($p['image'] ? '<a href="/blog/' . h($p['slug']) . '">' . img($p['image'], $p['image_alt']) . '</a>' : '') . '<div>'
            . ($p['category'] ? '<a href="/blog/?category=' . h(urlencode($p['category'])) . '">' . h($p['category']) . '</a>' : '')
            . '<h3><a href="/blog/' . h($p['slug']) . '">' . h($p['title']) . '</a></h3><p>' . h($p['excerpt']) . '</p><small>' . date('j M Y', strtotime($p['published_at'])) . ' · ' . minutes($p['body']) . ' min read</small></div></article>';
    };
    $top = !$filtered && $page === 1 ? array_slice(array_values(array_filter($posts, function ($p) { return $p['featured']; })), 0, 3) : [];
    if ($top) { echo '<h2>Featured</h2><div class="grid featured">'; array_map($card, $top); echo '</div>'; }
    $ids = array_column($top, 'id');
    $rest = array_filter($shown, function ($p) use ($ids) { return !in_array($p['id'], $ids); });
    if ($rest) { echo '<h2>' . ($filtered ? 'Results' : 'Latest articles') . '</h2><div class="grid">'; array_map($card, $rest); echo '</div>'; }
    if (!$shown) echo '<div class="empty"><h2>' . ($filtered ? 'No matching articles' : 'First articles are on the way') . '</h2><p>' . ($filtered ? 'Try a different word, or see all articles.' : 'In the meantime, you can see my work and services on my portfolio.') . '</p><a class="btn" href="' . ($filtered ? '/blog/">All articles' : 'https://siamsamin.com/">Come to my portfolio') . '</a></div>';
    $link = function ($n) use ($find, $cat, $tag) { return '/blog/?' . h(http_build_query(array_filter(['q' => $find, 'category' => $cat, 'tag' => $tag, 'page' => $n]))); };
    if ($page > 1) echo '<a href="' . $link($page - 1) . '">Newer</a> ';
    if ($page * 9 < count($posts)) echo '<a href="' . $link($page + 1) . '">Older</a>';
    echo '</div>';
    page_end(); exit;
}
$p = q("SELECT * FROM posts WHERE slug=? AND status='published' AND published_at<=?", [$slug, date('Y-m-d H:i')])->fetch();
if (!$p) foreach (live() as $r) if (in_array($slug, explode(' ', (string)$r['old_slugs']), true)) { header('Location: /blog/' . $r['slug'], true, 301); exit; }
if (!$p) { http_response_code(404); page_top('Page not found | Averpeak', '', SITE . '/blog/', '<meta name="robots" content="noindex">'); echo '<h1>Post not found</h1>'; page_end(); exit; }
$url = $p['canonical'] ?: SITE . '/blog/' . $p['slug'];
$img = absolute($p['image'] ?: '/assets/img/og-image.png');
$desc = $p['meta_description'] ?: ($p['excerpt'] ?: substr(trim(preg_replace('~[#*\[\]!]|\(\S+\)|\s+~', ' ', strip_tags($p['body']))), 0, 155));
$name = cfg('author_name');
$person = array_filter(['@type' => 'Person', 'name' => $name, 'url' => SITE . '/blog/author', 'jobTitle' => cfg('author_job'), 'image' => cfg('author_photo') ? absolute(cfg('author_photo')) : '', 'sameAs' => array_values(array_filter([cfg('author_url'), cfg('author_linkedin'), cfg('author_facebook'), cfg('author_x')]))]);
$ld = ['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'BlogPosting', 'headline' => $p['title'], 'description' => $desc, 'image' => [$img], 'mainEntityOfPage' => $url, 'datePublished' => date('c', strtotime($p['published_at'])), 'dateModified' => date('c', max(strtotime($p['updated_at']), strtotime($p['published_at']))),
     'author' => $person, 'publisher' => ['@type' => 'Organization', 'name' => 'Averpeak', 'url' => SITE . '/', 'logo' => SITE . '/assets/img/apple-touch-icon.png'], 'timeRequired' => 'PT' . minutes($p['body']) . 'M'],
    ['@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => SITE . '/'], ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => SITE . '/blog/'], ['@type' => 'ListItem', 'position' => 3, 'name' => $p['title']]]]]];
$head = '<meta property="og:type" content="article"><meta property="og:image" content="' . h($img) . '"><meta name="twitter:card" content="summary_large_image">'
    . '<meta name="robots" content="' . ($p['noindex'] ? 'noindex' : 'max-image-preview:large') . '"><script type="application/ld+json">' . json_encode($ld, JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
page_top($p['seo_title'] ?: $p['title'] . ' | Averpeak', $desc, $url, $head);
$date = function ($r) { return date('j F Y', strtotime($r['published_at'])); };
$body = render($p['body']);
$toc = []; $body = preg_replace_callback('~<h([23])[^>]*>(.*?)</h\1>~s', function ($m) use (&$toc) { $id = 's' . (count($toc) + 1); $toc[] = [$id, $m[1], strip_tags($m[2])]; return "<h{$m[1]} id=\"$id\">{$m[2]}</h{$m[1]}>"; }, $body);
echo '<div class="progress" aria-hidden="true"></div><article><header class="post-hero"><div class="wrap"><nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a> / <a href="/blog/">Blog</a></nav>' . ($p['category'] ? '<a class="pill" href="/blog/?category=' . h(urlencode($p['category'])) . '">' . h($p['category']) . '</a>' : '') . '<h1>' . h($p['title']) . '</h1>' . ($p['excerpt'] ? '<p>' . h($p['excerpt']) . '</p>' : '') . '<div class="byline">' . (cfg('author_photo') ? img(cfg('author_photo'), '') : '') . '<span><a href="/blog/author">' . h($name) . '</a><br>' . $date($p) . ' · ' . minutes($p['body']) . ' min read</span></div></div></header>';
if ($p['image']) echo '<div class="wrap cover">' . img($p['image'], $p['image_alt'], 'fetchpriority="high"') . '</div>';
echo '<div class="wrap layout' . (count($toc) > 1 ? '' : ' single') . '">';
if (count($toc) > 1) { echo '<aside class="toc"><details open><summary>In this article</summary><ol>'; foreach ($toc as $t) echo '<li class="l' . $t[1] . '"><a href="#' . $t[0] . '">' . h(html_entity_decode($t[2], ENT_QUOTES, 'UTF-8')) . '</a></li>'; echo '</ol></details></aside>'; }
echo '<div class="post">' . $body . '<div class="tags">';
foreach (array_filter(array_map('trim', explode(',', (string)$p['tags']))) as $t) echo '<a class="pill" href="/blog/?tag=' . h(urlencode($t)) . '">#' . h($t) . '</a>';
$enc = urlencode($url);
echo '</div><div class="share"><strong>Share</strong><a class="pill" href="https://www.linkedin.com/sharing/share-offsite/?url=' . $enc . '" target="_blank" rel="noopener">LinkedIn</a><a class="pill" href="https://www.facebook.com/sharer/sharer.php?u=' . $enc . '" target="_blank" rel="noopener">Facebook</a><a class="pill" href="https://twitter.com/intent/tweet?url=' . $enc . '" target="_blank" rel="noopener">X</a></div>';
echo '<aside class="author">' . (cfg('author_photo') ? img(cfg('author_photo'), $name) : '') . '<div><strong>' . h($name) . '</strong><br><small>' . h(cfg('author_job')) . '</small><p>' . h(cfg('author_bio')) . '</p><a href="/blog/author" rel="author">More about ' . h($name) . '</a></div></aside></div></div>';
$more = array_slice(array_filter(live(), function ($r) use ($p) { return $r['id'] !== $p['id']; }), 0, 3);
if ($more) { echo '<section class="wrap"><h2>Keep reading</h2><div class="grid">'; foreach ($more as $r) echo '<article class="card">' . ($r['image'] ? img($r['image'], $r['image_alt']) : '') . '<div><h3><a href="/blog/' . h($r['slug']) . '">' . h($r['title']) . '</a></h3><small>' . $date($r) . ' · ' . minutes($r['body']) . ' min read</small></div></article>'; echo '</div></section>'; }
echo '</article><script>addEventListener("scroll",function(){var d=document.documentElement;document.querySelector(".progress").style.transform="scaleX("+(d.scrollTop/(d.scrollHeight-d.clientHeight||1))+")"},{passive:true})</script>';
page_end();
