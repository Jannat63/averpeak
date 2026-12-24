<?php
require_once __DIR__ . '/blog/lib.php';
$slug = (string)($_GET['slug'] ?? '');
$p = q("SELECT * FROM pages WHERE slug=? AND status='published'", [$slug])->fetch();
if (!$p) {
    http_response_code(404);
    $footer = function_exists('site_footer') ? site_footer() : '';
    $logo404 = brand_logo_inner('header');
    $html404 = (string)file_get_contents(__DIR__ . '/404.html');
    $navArgs = ['', author('ahsan'), author('siam'), array_filter(nav_pages('in_menu'), function ($n) { return !in_array($n['slug'], ['about', 'services', 'contact', 'faq'], true); })];
    $navHtml = site_main_nav(...$navArgs);
    $html404 = preg_replace_callback('~<nav class="main-nav".*?</nav>~s', function () use ($navHtml) { return $navHtml; }, $html404, 1);
    if ($logo404) $html404 = preg_replace_callback('~(<a class="logo" href="/">).*?(</a>)~s', function ($m) use ($logo404) { return $m[1] . $logo404 . $m[2]; }, $html404, 1);
    echo preg_replace_callback('~<!--footer:start-->.*?<!--footer:end-->~s', function () use ($footer) { return $footer; }, preg_replace(['~<link rel="icon"[^>]*>\s*<link rel="apple-touch-icon"[^>]*>~', '~</head>~', '~(<body[^>]*>)~', '~</body>~'], [favicon_links(), analytics_head() . '</head>', '$1' . analytics_body(), '<script src="/assets/js/consent.js?v=1"></script></body>'], $html404));
    exit;
}
$contactState = null;
if ($slug === 'contact') {
    $contactState = contact_process('/contact?sent=1');
} elseif ($slug === 'services') {
    $contactState = contact_process('/services?sent=1#contact');
} elseif ($slug === 'about') {
    $contactState = contact_process('/about?sent=1#contact');
}
$url = SITE . '/' . $slug;
$type = ['about' => 'AboutPage', 'contact' => 'ContactPage', 'services' => 'CollectionPage', 'faq' => 'FAQPage'][$slug] ?? 'WebPage';
$desc = $p['meta_description'] ?: ($p['intro'] ?: substr(trim(strip_tags((string)$p['body'])), 0, 155));

$graph = [
    schema_website_node(),
    schema_org_node(),
];
if ($slug === 'services') {
    $graph[] = [
        '@type' => 'CollectionPage',
        '@id' => $url . '#webpage',
        'url' => $url,
        'name' => $p['seo_title'] ?: $p['title'] . ' | Averpeak',
        'description' => $desc,
        'isPartOf' => ['@id' => SITE . '/#website'],
        'about' => ['@id' => SITE . '/#org'],
        'mainEntity' => ['@id' => SITE . '/services#catalog'],
    ];
    $graph[] = schema_services_catalog_node();
    $graph[] = schema_faq_node(schema_services_faqs(), $url . '#faq');
} elseif ($slug === 'faq') {
    require_once __DIR__ . '/blog/faq_page.php';
    $faqPairs = faq_library_pairs();
    $faqNode = schema_faq_node($faqPairs, $url . '#webpage');
    if ($faqNode) {
        $faqNode['url'] = $url;
        $faqNode['name'] = $p['seo_title'] ?: $p['title'] . ' | Averpeak';
        $faqNode['description'] = $desc;
        $faqNode['inLanguage'] = 'en';
        $faqNode['isPartOf'] = ['@id' => SITE . '/#website'];
        $faqNode['about'] = ['@id' => SITE . '/#org'];
        $faqNode['publisher'] = ['@id' => SITE . '/#org'];
        $graph[] = $faqNode;
    }
} elseif ($slug === 'contact') {
    require_once __DIR__ . '/blog/contact_page.php';
    $contactQaPairs = schema_contact_faq_pairs(contact_page_qa_items());
    $contactNode = [
        '@type' => 'ContactPage',
        '@id' => $url . '#webpage',
        'url' => $url,
        'name' => $p['seo_title'] ?: $p['title'] . ' | Averpeak',
        'description' => $desc,
        'inLanguage' => 'en',
        'isPartOf' => ['@id' => SITE . '/#website'],
        'about' => ['@id' => SITE . '/#org'],
        'mainEntity' => ['@id' => SITE . '/#org'],
        'significantLink' => [
            SITE . '/services',
            SITE . '/case-studies/',
            SITE . '/faq',
            SITE . '/privacy-policy',
        ],
    ];
    if ($contactQaPairs) {
        $contactNode['hasPart'] = ['@id' => $url . '#faq'];
    }
    $graph[] = $contactNode;
    $graph[] = schema_person_node('ahsan', true);
    $graph[] = schema_person_node('siam', true);
    if ($contactQaPairs) {
        $contactFaq = schema_faq_node($contactQaPairs, $url . '#faq');
        if ($contactFaq) {
            $contactFaq['isPartOf'] = ['@id' => $url . '#webpage'];
            $graph[] = $contactFaq;
        }
    }
} else {
    $pageNode = [
        '@type' => $type,
        '@id' => $url . '#webpage',
        'url' => $url,
        'name' => $p['seo_title'] ?: $p['title'] . ' | Averpeak',
        'description' => $desc,
        'isPartOf' => ['@id' => SITE . '/#website'],
        'about' => ['@id' => SITE . '/#org'],
    ];
    if ($slug === 'about' || $slug === 'contact') {
        $pageNode['mainEntity'] = ['@id' => SITE . '/#org'];
    }
    $graph[] = $pageNode;
    if ($slug === 'about') {
        $graph[] = schema_person_node('ahsan', true);
        $graph[] = schema_person_node('siam', true);
    }
}
$graph[] = schema_breadcrumbs([
    ['name' => 'Home', 'item' => SITE . '/'],
    ['name' => $p['title']],
], $url);

$head = '<meta property="og:type" content="website">'
    . '<meta property="og:image" content="' . h(SITE . '/assets/img/og-image.png') . '">'
    . '<meta name="twitter:card" content="summary_large_image">'
    . schema_script(schema_apply('pages', $p, render((string)$p['body']), $url, $p['title'], $graph));

page_top($p['seo_title'] ?: $p['title'] . ' | Averpeak', $desc, $url, $head, $slug);
if ($slug === 'services') {
    require __DIR__ . '/blog/services_page.php';
    render_services_page($p, $contactState);
    page_end();
    exit;
}
if ($slug === 'about') {
    require __DIR__ . '/blog/about_page.php';
    render_about_page($p, $contactState);
    page_end();
    exit;
}
if ($slug === 'faq') {
    require_once __DIR__ . '/blog/faq_page.php';
    render_faq_page($p);
    page_end();
    exit;
}
if ($slug === 'contact') {
    require_once __DIR__ . '/blog/contact_page.php';
    render_contact_page($p, $contactState);
    page_end();
    exit;
}
if (in_array($slug, ['privacy-policy', 'editorial-policy', 'terms'], true)) {
    require_once __DIR__ . '/blog/policy_page.php';
    render_policy_page($slug, $p);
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
    if ($e = public_email()) echo '<h2>Email</h2><p><a href="mailto:' . h($e) . '">' . h($e) . '</a></p>';
    foreach (['contact_phone' => 'Phone', 'contact_location' => 'Location'] as $k => $l) if (cfg($k)) echo "<h2>$l</h2><p>" . h(cfg($k)) . '</p>';
    echo '</aside></div>';
    echo contact_acc_html();
}
echo '</div>';
page_end();
