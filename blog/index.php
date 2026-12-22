<?php
require __DIR__ . '/lib.php';
$day = function ($r) { return date('M j, Y', strtotime($r['published_at'])); };
$card = function ($p, $num) use ($day) {
    echo '<article class="card"><div class="meta"><span>' . h(author($p['author'])['name']) . ' · ' . $day($p) . '</span><span>' . sprintf('%02d', $num) . '</span></div><h2><a href="/blog/' . h($p['slug']) . '">' . h($p['title']) . '</a></h2><p>' . h($p['excerpt']) . '</p>'
        . ($p['category'] ? '<span class="pill">' . h($p['category']) . '</span>' : '') . '<figure>' . ($p['image'] ? img($p['image'], $p['image_alt']) : '') . '</figure></article>';
};
$all = live();
$numbers = array_combine(array_column($all, 'id'), $all ? range(count($all), 1) : []);
$slug = $_GET['slug'] ?? '';
if ($slug === '') {
    $find = trim((string)($_GET['q'] ?? '')); $cat = (string)($_GET['category'] ?? ''); $tag = (string)($_GET['tag'] ?? '');
    $posts = array_values(array_filter($all, function ($p) use ($find, $cat, $tag) {
        return ($cat === '' || strcasecmp((string)$p['category'], $cat) === 0)
            && ($tag === '' || in_array(strtolower($tag), array_map('trim', explode(',', strtolower((string)$p['tags']))), true))
            && ($find === '' || stripos($p['title'] . ' ' . $p['excerpt'] . ' ' . strip_tags($p['body']), $find) !== false);
    }));
    usort($posts, function ($a, $b) { return [(int)$b['featured'], $b['published_at']] <=> [(int)$a['featured'], $a['published_at']]; });
    $page = max(1, (int)($_GET['page'] ?? 1)); $filtered = $find . $cat . $tag !== '';
    $shown = array_slice($posts, ($page - 1) * 9, 9);
    $title = ($cat !== '' ? "$cat articles" : 'SEO, AEO & GEO Blog: Practical Guides') . ($page > 1 ? " (page $page)" : '') . ' | Averpeak';
    $url = SITE . '/blog/' . ($page > 1 && !$filtered ? "?page=$page" : '');
    $items = []; foreach ($shown as $i => $p) $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => SITE . '/blog/' . $p['slug'], 'name' => $p['title']];
    $blogCrumbs = [['name' => 'Home', 'item' => SITE . '/'], ['name' => 'Blog', 'item' => $filtered ? SITE . '/blog/' : null]];
    if ($cat !== '') $blogCrumbs[] = ['name' => $cat];
    $blogHead = ($filtered ? '<meta name="robots" content="noindex,follow">' : '')
        . '<meta property="og:type" content="website">'
        . '<meta property="og:image" content="' . h(SITE . '/assets/img/og-image.png') . '">'
        . '<meta name="twitter:card" content="summary_large_image">'
        . schema_script([
            schema_website_node(),
            schema_org_node(),
            [
                '@type' => 'Blog',
                '@id' => $url . '#webpage',
                'name' => $title,
                'description' => 'Practical guides on SEO, AEO, GEO, Technical SEO and Meta Ads from Ahsan Jannat and Siam Samin, grounded in real client work and verified analytics.',
                'url' => $url,
                'isPartOf' => ['@id' => SITE . '/#website'],
                'publisher' => ['@id' => SITE . '/#org'],
                'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => $items],
            ],
            schema_breadcrumbs($blogCrumbs, $url),
        ]);
    page_top($title, 'Practical guides on SEO, AEO, GEO, Technical SEO and Meta Ads from Ahsan Jannat and Siam Samin, grounded in real client work and verified analytics.', $url, $blogHead, 'blog');
    echo '<div class="wrap"><h1>Blog</h1><div class="filters"><a class="pill" href="/blog/"' . ($filtered ? '' : ' aria-current="page"') . '>All</a>';
    foreach (array_unique(array_filter(array_column($all, 'category'))) as $c) echo '<a class="pill" href="/blog/?category=' . h(urlencode($c)) . '"' . (strcasecmp($c, $cat) === 0 ? ' aria-current="page"' : '') . '>' . h($c) . '</a>';
    echo '<form action="/blog/" role="search"><input type="search" name="q" value="' . h($find) . '" placeholder="Search articles" aria-label="Search articles"></form></div><div class="grid">';
    foreach ($shown as $p) $card($p, $numbers[$p['id']]);
    echo '</div>';
    if (!$shown) echo '<p>' . ($filtered ? 'No matching articles. <a href="/blog/">See all</a>' : 'The first articles are on the way.') . '</p>';
    $link = function ($n) use ($find, $cat, $tag) { return '/blog/?' . h(http_build_query(array_filter(['q' => $find, 'category' => $cat, 'tag' => $tag, 'page' => $n]))); };
    echo '<div class="pager">' . ($page > 1 ? '<a class="pill" href="' . $link($page - 1) . '">Previous</a>' : '') . ($page * 9 < count($posts) ? '<a class="pill" href="' . $link($page + 1) . '">Next</a>' : '') . '</div></div>';
    page_end(); exit;
}
$p = q("SELECT * FROM posts WHERE slug=? AND status='published' AND published_at<=?", [$slug, date('Y-m-d H:i')])->fetch();
if (!$p) foreach ($all as $r) if (in_array($slug, explode(' ', (string)$r['old_slugs']), true)) { header('Location: /blog/' . $r['slug'], true, 301); exit; }
if (!$p) { http_response_code(404); page_top('Page not found | Averpeak', '', SITE . '/blog/', '<meta name="robots" content="noindex">', 'blog'); echo '<div class="wrap"><h1>Post not found</h1></div>'; page_end(); exit; }
$authorKey = (($p['author'] ?? '') === 'siam') ? 'siam' : 'ahsan';
$a = author($authorKey);
$url = $p['canonical'] ?: SITE . '/blog/' . $p['slug'];
$img = absolute($p['image'] ?: '/assets/img/og-image.png');
$desc = $p['meta_description'] ?: ($p['excerpt'] ?: substr(trim(preg_replace('~\s+~', ' ', strip_tags($p['body']))), 0, 155));
$wordCount = count(preg_split('~\s+~u', trim(strip_tags((string)$p['body'])), -1, PREG_SPLIT_NO_EMPTY));
$readMins = max(1, (int)ceil($wordCount / 200));
$postCrumbs = [['name' => 'Home', 'item' => SITE . '/'], ['name' => 'Blog', 'item' => SITE . '/blog/']];
if (!empty($p['category'])) $postCrumbs[] = ['name' => $p['category'], 'item' => SITE . '/blog/?category=' . urlencode($p['category'])];
$postCrumbs[] = ['name' => $p['title']];
$postHead = '<meta property="og:type" content="article">'
    . '<meta property="og:image" content="' . h($img) . '">'
    . '<meta name="twitter:card" content="summary_large_image">'
    . '<meta name="robots" content="' . ($p['noindex'] ? 'noindex' : 'max-image-preview:large') . '">'
    . schema_script(schema_apply('posts', $p, render($p['body']), $url, $p['title'], [
        schema_website_node(),
        schema_org_node(),
        schema_person_node($authorKey, true),
        array_filter([
            '@type' => 'BlogPosting',
            '@id' => $url . '#article',
            'headline' => $p['title'],
            'description' => $desc,
            'image' => [$img],
            'mainEntityOfPage' => $url,
            'isPartOf' => ['@id' => SITE . '/#website'],
            'datePublished' => date('c', strtotime($p['published_at'])),
            'dateModified' => date('c', max(strtotime((string)($p['updated_at'] ?: $p['published_at'])), strtotime($p['published_at']))),
            'wordCount' => $wordCount,
            'timeRequired' => 'PT' . $readMins . 'M',
            'articleSection' => $p['category'] ?: null,
            'keywords' => $p['tags'] ?: $p['keyword'],
            'inLanguage' => 'en',
            'author' => ['@id' => schema_person_id($authorKey)],
            'publisher' => ['@id' => SITE . '/#org'],
        ]),
        schema_breadcrumbs($postCrumbs, $url),
    ]));
page_top($p['seo_title'] ?: $p['title'] . ' | Averpeak', $desc, $url, $postHead, 'blog');
$toc = [];
$body = preg_replace_callback('~<h([23])[^>]*>(.*?)</h\1>~s', function ($m) use (&$toc) { $id = 's' . (count($toc) + 1); $toc[] = [$id, $m[1], strip_tags($m[2])]; return "<h{$m[1]} id=\"$id\">{$m[2]}</h{$m[1]}>"; }, render($p['body']));
$cat = $p['category'] ? '/blog/?category=' . h(urlencode($p['category'])) : '';
echo '<article class="wrap"><header class="head"><nav class="crumbs" aria-label="Breadcrumb"><a href="/blog/">Blog</a>' . ($cat ? ' / <a href="' . $cat . '">' . h($p['category']) . '</a>' : '') . '</nav><h1>' . h($p['title']) . '</h1>' . ($p['excerpt'] ? '<p class="deck">' . h($p['excerpt']) . '</p>' : '')
    . '<div class="byline">' . ($a['photo'] ? img($a['photo'], '') : '') . '<span><a href="' . $a['page'] . '"><strong>' . h($a['name']) . '</strong></a> · ' . $day($p) . ' · ' . minutes($p['body']) . ' min read</span>' . ($cat ? '<a class="pill" href="' . $cat . '">' . h($p['category']) . '</a>' : '') . '</div></header>';
if ($p['image']) echo img($p['image'], $p['image_alt'], 'class="cover" fetchpriority="high"');
echo '<div class="layout"><div class="post">' . $body . '<div class="tags">';
foreach (array_filter(array_map('trim', explode(',', (string)$p['tags']))) as $t) echo '<a class="pill" href="/blog/?tag=' . h(urlencode($t)) . '">#' . h($t) . '</a>';
$enc = urlencode($url);
echo '</div><div class="share"><strong>Share</strong><a class="pill" href="https://www.linkedin.com/sharing/share-offsite/?url=' . $enc . '" target="_blank" rel="noopener">LinkedIn</a><a class="pill" href="https://www.facebook.com/sharer/sharer.php?u=' . $enc . '" target="_blank" rel="noopener">Facebook</a></div>'
    . '<aside class="author">' . ($a['photo'] ? img($a['photo'], $a['name']) : '') . '<div><strong>' . h($a['name']) . '</strong><br><small>' . h($a['job']) . '</small><p>' . h($a['bio']) . '</p><a href="' . $a['page'] . '" rel="author">More about ' . h($a['name']) . '</a></div></aside></div>';
if (count($toc) > 12) $toc = array_values(array_filter($toc, function ($t) { return $t[1] === '2'; })); // long articles: list main sections only
if (count($toc) > 1) { echo '<nav class="toc"><details open><summary>On this page</summary><ol>'; foreach ($toc as $t) echo '<li class="l' . $t[1] . '"><a href="#' . $t[0] . '">' . h(html_entity_decode($t[2], ENT_QUOTES, 'UTF-8')) . '</a></li>'; echo '</ol></details></nav>'; }
echo '</div></article>';
$more = array_slice(array_filter($all, function ($r) use ($p) { return $r['id'] !== $p['id']; }), 0, 3);
if ($more) { echo '<section class="wrap more"><h2>Related articles</h2><div class="grid">'; foreach ($more as $r) $card($r, $numbers[$r['id']]); echo '</div></section>'; }
page_end();
