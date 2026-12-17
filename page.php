<?php
require __DIR__ . '/blog/lib.php';
$slug = (string)($_GET['slug'] ?? '');
$p = q("SELECT * FROM pages WHERE slug=? AND status='published'", [$slug])->fetch();
if (!$p) { http_response_code(404); readfile(__DIR__ . '/404.html'); exit; }
$contactState = ($slug === 'contact') ? contact_process('/contact?sent=1') : null;
$url = SITE . '/' . $slug;
$type = ['about' => 'AboutPage', 'contact' => 'ContactPage'][$slug] ?? 'WebPage';
$desc = $p['meta_description'] ?: ($p['intro'] ?: substr(trim(strip_tags((string)$p['body'])), 0, 155));
$ld = ['@context' => 'https://schema.org', '@type' => $type, 'name' => $p['title'], 'url' => $url, 'description' => $desc];
page_top($p['seo_title'] ?: $p['title'] . ' | Averpeak', $desc, $url, '<script type="application/ld+json">' . json_encode($ld, JSON_HEX_TAG | JSON_HEX_AMP) . '</script>', $slug);
if ($slug === 'services') {
    require __DIR__ . '/blog/services_page.php';
    render_services_page($p);
    page_end();
    exit;
}
echo '<div class="wrap page"><header class="head"><h1>' . h($p['title']) . '</h1>' . ($p['intro'] ? '<p class="deck">' . h($p['intro']) . '</p>' : '') . '</header><div class="post">' . render($p['body']) . '</div>';
if ($slug === 'about') {
    echo '<div class="specialists-grid">';
    foreach ([author('ahsan'), author('siam')] as $a) echo '<article class="person-card">' . ($a['photo'] ? img($a['photo'], $a['name'], 'class="person-avatar"') : '') . '<div><h3><a href="' . h($a['page']) . '">' . h($a['name']) . '</a></h3><p class="expertise">' . h($a['job']) . '</p><p>' . h($a['bio']) . '</p></div></article>';
    echo '</div>';
}
if ($slug === 'contact') {
    echo '<div class="contact"><div>' . contact_form_html($contactState, '/contact') . '</div><aside>';
    if ($e = cfg('contact_email')) echo '<h2>Email</h2><p><a href="mailto:' . h($e) . '">' . h($e) . '</a></p>';
    foreach (['contact_phone' => 'Phone', 'contact_location' => 'Location'] as $k => $l) if (cfg($k)) echo "<h2>$l</h2><p>" . h(cfg($k)) . '</p>';
    echo '</aside></div>';
}
echo '</div>';
page_end();
