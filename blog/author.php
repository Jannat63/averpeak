<?php
require __DIR__ . '/lib.php';
$who = ($_GET['who'] ?? '') === 'ahsan' ? 'ahsan' : 'siam';
$a = author($who); $pre = $who === 'ahsan' ? 'ahsan_' : 'author_';
$name = $a['name'];
$url = SITE . $a['page'];
$same = array_values(array_filter([$a['url'], $a['linkedin'], cfg($pre . 'facebook'), cfg($pre . 'x')]));
$photo = $a['photo'];
$head = '<meta property="og:type" content="profile">'
    . ($photo ? '<meta property="og:image" content="' . h(absolute($photo)) . '">' : '')
    . '<meta name="twitter:card" content="summary_large_image">'
    . schema_script([
        schema_website_node(),
        schema_org_node(),
        schema_person_node($who, true),
        [
            '@type' => 'ProfilePage',
            '@id' => $url . '#webpage',
            'url' => $url,
            'name' => cfg($pre . 'seo_title') ?: "$name | Author at Averpeak",
            'isPartOf' => ['@id' => SITE . '/#website'],
            'mainEntity' => ['@id' => schema_person_id($who)],
        ],
        schema_breadcrumbs([
            ['name' => 'Home', 'item' => SITE . '/'],
            ['name' => 'Blog', 'item' => SITE . '/blog/'],
            ['name' => $name],
        ], $url),
    ]);
page_top(cfg($pre . 'seo_title') ?: "$name | Author at Averpeak", cfg($pre . 'meta') ?: $a['bio'], $url, $head, 'author');
echo '<article class="wrap post"><div class="author">' . ($photo ? img($photo, $name) : '') . '<div><h1>' . h($name) . '</h1><p>' . h($a['job']) . '</p><p>' . h($a['bio']) . '</p>';
foreach (['Website' => $a['url'], 'LinkedIn' => $a['linkedin'], 'Facebook' => cfg($pre . 'facebook'), 'X' => cfg($pre . 'x')] as $label => $link)
    if (preg_match('~^https?://~', $link)) echo '<a href="' . h($link) . '" rel="me">' . $label . '</a> ';
echo '</div></div>' . render(cfg($pre . 'about'));
$skills = array_filter(array_map('trim', explode(',', cfg($pre . 'expertise'))));
if ($skills) { echo '<h2>Expertise</h2><ul>'; foreach ($skills as $s) echo '<li>' . h($s) . '</li>'; echo '</ul>'; }
$cases = array_values(array_filter(live_case_studies(), function ($c) use ($who) { return (($c['lead_specialist'] ?? 'ahsan') === 'siam' ? 'siam' : 'ahsan') === $who; }));
if ($cases) {
    echo '<h2>Case Studies by ' . h($name) . '</h2><ul>';
    foreach ($cases as $c) {
        $m = cs_metrics($c);
        $highlight = $m ? ' — ' . h($m[0]['value'] . ' ' . $m[0]['label']) : '';
        echo '<li><a href="/case-studies/' . h($c['slug']) . '">' . h($c['title']) . '</a>' . $highlight . '</li>';
    }
    echo '</ul><p><a class="text-link" href="/case-studies/?specialist=' . h($who) . '">View all ' . h($name) . ' case studies ↗</a></p>';
}
$posts = array_filter(live(), function ($p) use ($who) { return (($p['author'] ?? '') === 'ahsan' ? 'ahsan' : 'siam') === $who; });
if ($posts) { echo '<h2>Articles by ' . h($name) . '</h2><ul>'; foreach ($posts as $p) echo '<li><a href="/blog/' . h($p['slug']) . '">' . h($p['title']) . '</a> · ' . minutes($p['body']) . ' min read</li>'; echo '</ul>'; }
echo '</article>';
page_end();
