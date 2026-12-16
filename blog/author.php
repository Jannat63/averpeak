<?php
require __DIR__ . '/lib.php';
$name = cfg('author_name');
$url = SITE . '/blog/author';
$same = array_values(array_filter([cfg('author_url'), cfg('author_linkedin'), cfg('author_facebook'), cfg('author_x')]));
$photo = cfg('author_photo');
$ld = ['@context' => 'https://schema.org', '@type' => 'ProfilePage', 'url' => $url, 'mainEntity' => array_filter(['@type' => 'Person', 'name' => $name, 'url' => $url, 'jobTitle' => cfg('author_job'), 'description' => cfg('author_bio'), 'image' => $photo ? absolute($photo) : '', 'sameAs' => $same])];
page_top(cfg('author_seo_title') ?: "$name | Author at Averpeak", cfg('author_meta') ?: cfg('author_bio'), $url,
    '<meta property="og:type" content="profile">' . ($photo ? '<meta property="og:image" content="' . h(absolute($photo)) . '">' : '') . '<script type="application/ld+json">' . json_encode($ld, JSON_HEX_TAG | JSON_HEX_AMP) . '</script>');
echo '<article class="post"><div class="author">' . ($photo ? img($photo, $name) : '') . '<div><h1>' . h($name) . '</h1><p>' . h(cfg('author_job')) . '</p><p>' . h(cfg('author_bio')) . '</p>';
foreach (['author_url' => 'Website', 'author_linkedin' => 'LinkedIn', 'author_facebook' => 'Facebook', 'author_x' => 'X'] as $k => $label)
    if (preg_match('~^https?://~', cfg($k))) echo '<a href="' . h(cfg($k)) . '" rel="me">' . $label . '</a> ';
echo '</div></div>' . render(cfg('author_about'));
$skills = array_filter(array_map('trim', explode(',', cfg('author_expertise'))));
if ($skills) { echo '<h2>Expertise</h2><ul>'; foreach ($skills as $s) echo '<li>' . h($s) . '</li>'; echo '</ul>'; }
$posts = live();
if ($posts) { echo '<h2>Articles by ' . h($name) . '</h2><ul>'; foreach ($posts as $p) echo '<li><a href="/blog/' . h($p['slug']) . '">' . h($p['title']) . '</a> · ' . minutes($p['body']) . ' min read</li>'; echo '</ul>'; }
echo '</article>';
page_end();
