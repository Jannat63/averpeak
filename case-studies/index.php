<?php
require __DIR__ . '/../blog/lib.php';
require __DIR__ . '/render.php';

$all = live_case_studies();
$slug = trim((string)($_GET['slug'] ?? ''));

if ($slug === '') {
    $catSlug = trim((string)($_GET['category'] ?? ''));
    $cats = cs_categories(true);
    $activeCat = null;
    foreach ($cats as $c) {
        if (strcasecmp($c['slug'], $catSlug) === 0 || strcasecmp($c['name'], $catSlug) === 0) {
            $activeCat = $c;
            break;
        }
    }
    $filtered = $catSlug !== '';
    $items = array_values(array_filter($all, function ($cs) use ($catSlug, $activeCat) {
        if ($catSlug === '') return true;
        if ($activeCat) return (int)$cs['category_id'] === (int)$activeCat['id'];
        return false;
    }));

    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = 9;
    $featured = null;
    $gridItems = $items;
    if (!$filtered && $page === 1 && $items) {
        foreach ($items as $idx => $it) {
            if (!empty($it['is_featured'])) {
                $featured = $it;
                unset($gridItems[$idx]);
                $gridItems = array_values($gridItems);
                break;
            }
        }
        if (!$featured) {
            $featured = array_shift($gridItems);
        }
    }
    $shown = array_slice($gridItems, ($page - 1) * $perPage, $perPage);

    $title = ($activeCat ? $activeCat['name'] . ' Case Studies' : 'Case Studies: SEO, AEO, GEO & Meta Ads')
        . ($page > 1 ? " (page $page)" : '') . ' | Averpeak';
    $desc = $activeCat && $activeCat['description']
        ? $activeCat['description']
        : 'Selected client projects and measurable growth work across SEO, Technical SEO, AEO, GEO, and Meta Ads by Ahsan Jannat and Siam.';
    $canonical = SITE . '/case-studies/' . ($page > 1 && !$filtered ? "?page=$page" : '');

    $ldList = [];
    foreach ($items as $i => $cs) {
        $ldList[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => SITE . '/case-studies/' . $cs['slug'], 'name' => $cs['title']];
    }
    $ld = [
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'CollectionPage', 'name' => $title, 'description' => $desc, 'url' => $canonical, 'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => $ldList]],
            ['@type' => 'BreadcrumbList', 'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => SITE . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Case Studies', 'item' => SITE . '/case-studies/'],
            ]],
        ],
    ];
    $head = ($filtered ? '<meta name="robots" content="noindex,follow">' : '')
        . '<meta property="og:type" content="website">'
        . '<meta property="og:image" content="' . h(SITE . '/assets/img/og-image.png') . '">'
        . '<script type="application/ld+json">' . json_encode($ld, JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';

    page_top($title, $desc, $canonical, $head, 'case-studies');
    echo '<div class="wrap" id="cs-hub-root">';
    echo '<nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a> / <span aria-current="page">Case Studies</span></nav>';
    echo '<h1>Case Studies</h1>';
    echo '<p class="deck" style="color:var(--muted);margin:0 0 1.75rem">Measurable search and growth work across SEO, Technical SEO, AEO, GEO, and Meta Ads.</p>';

    echo '<div class="filters" role="navigation" aria-label="Case study categories">';
    echo '<a class="pill" data-cs-filter href="/case-studies/"' . (!$filtered ? ' aria-current="page"' : '') . '>All</a>';
    foreach ($cats as $c) {
        $isCur = $activeCat && (int)$activeCat['id'] === (int)$c['id'];
        echo '<a class="pill" data-cs-filter href="/case-studies/?category=' . h(urlencode($c['slug'])) . '"' . ($isCur ? ' aria-current="page"' : '') . '>' . h($c['name']) . '</a>';
    }
    echo '</div>';

    echo '<div id="cs-hub-results">';
    if ($featured) {
        $fMetrics = array_slice(cs_metrics($featured), 0, 2);
        $fImg = $featured['hero_image'] ?: $featured['card_image'];
        $fAlt = $featured['hero_image'] ? $featured['hero_image_alt'] : $featured['card_image_alt'];
        echo '<article class="cs-featured"><div>';
        if (!empty($featured['category_name'])) echo '<span class="pill">' . h($featured['category_name']) . '</span>';
        echo '<h2><a href="/case-studies/' . h($featured['slug']) . '">' . h($featured['title']) . '</a></h2>';
        if (!empty($featured['summary'])) echo '<p>' . h($featured['summary']) . '</p>';
        if ($fMetrics) {
            echo '<div class="cs-featured-metrics">';
            foreach ($fMetrics as $fm) {
                echo '<div><strong>' . h($fm['value']) . '</strong><span>' . h($fm['label']) . '</span></div>';
            }
            echo '</div>';
        }
        echo '</div>';
        if ($fImg) echo '<figure>' . img($fImg, (string)$fAlt, 'fetchpriority="high"') . '</figure>';
        echo '</article>';
    }

    if ($shown) {
        echo '<div class="grid">';
        foreach ($shown as $cs) echo render_cs_card($cs, 'hub');
        echo '</div>';
    } elseif (!$featured) {
        echo '<div class="empty-panel"><h2>' . ($filtered ? 'No case studies in this category yet' : 'Case studies are being documented') . '</h2>'
            . '<p>' . ($filtered ? 'Try resetting the filter to explore all published projects.' : 'Verified project stories and outcomes will appear here once published.') . '</p>'
            . ($filtered ? '<a class="btn btn-secondary" data-cs-filter href="/case-studies/">All Projects</a>' : '<a class="btn btn-secondary" href="/blog/">Explore the Blog</a>')
            . '</div>';
    }

    $link = function ($n) use ($catSlug) {
        return '/case-studies/?' . h(http_build_query(array_filter(['category' => $catSlug, 'page' => $n])));
    };
    if ($page > 1 || $page * $perPage < count($gridItems)) {
        echo '<div class="pager">'
            . ($page > 1 ? '<a class="pill" data-cs-filter href="' . $link($page - 1) . '">Previous</a>' : '')
            . ($page * $perPage < count($gridItems) ? '<a class="pill" data-cs-filter href="' . $link($page + 1) . '">Next</a>' : '')
            . '</div>';
    }
    echo '</div></div>';

    echo <<<'JS'
<script>
(function(){
  const root = document.getElementById('cs-hub-root');
  if (!root || !window.fetch || !window.history || !history.pushState) return;
  async function loadUrl(url, push) {
    try {
      const res = await fetch(url, { headers: { 'X-Requested-With': 'fetch' } });
      if (!res.ok) { location.href = url; return; }
      const html = await res.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const next = doc.getElementById('cs-hub-root');
      if (!next) { location.href = url; return; }
      root.innerHTML = next.innerHTML;
      document.title = doc.title;
      if (push) history.pushState({ url }, '', url);
    } catch (e) {
      location.href = url;
    }
  }
  root.addEventListener('click', e => {
    const a = e.target.closest('a[data-cs-filter]');
    if (!a || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    loadUrl(a.getAttribute('href'), true);
  });
  window.addEventListener('popstate', () => loadUrl(location.href, false));
})();
</script>
JS;
    page_end();
    exit;
}

/* Single Case Study Route */
$cs = q("SELECT s.*, c.name AS category_name, c.slug AS category_slug FROM case_studies s LEFT JOIN case_study_categories c ON c.id=s.category_id WHERE s.slug=? AND s.status='published' AND s.published_at<=?", [$slug, date('Y-m-d H:i')])->fetch();
if (!$cs) {
    foreach ($all as $r) {
        if (in_array($slug, explode(' ', (string)$r['old_slugs']), true)) {
            header('Location: /case-studies/' . $r['slug'], true, 301);
            exit;
        }
    }
    http_response_code(404);
    page_top('Case study not found | Averpeak', 'The requested case study could not be found.', SITE . '/case-studies/', '<meta name="robots" content="noindex">', 'case-studies');
    echo '<div class="wrap"><div class="empty-panel" style="margin-top:2rem"><h1>Case study not found</h1><p>This project may have moved or is not publicly available.</p><a class="btn btn-secondary" href="/case-studies/">All Projects</a></div></div>';
    page_end();
    exit;
}

$lead = author($cs['lead_specialist'] ?? 'ahsan');
$url = $cs['canonical_url'] ?: SITE . '/case-studies/' . $cs['slug'];
$img = absolute($cs['og_image'] ?: $cs['hero_image'] ?: '/assets/img/og-image.png');
$desc = $cs['meta_description'] ?: $cs['summary'];
$person = array_filter([
    '@type' => 'Person',
    'name' => $lead['name'],
    'url' => SITE . $lead['page'],
    'jobTitle' => $lead['expertise_line'],
    'sameAs' => array_values(array_filter([$lead['url'], $lead['linkedin']])),
]);
$crumbItems = [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => SITE . '/'],
    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Case Studies', 'item' => SITE . '/case-studies/'],
];
if (!empty($cs['category_name'])) {
    $crumbItems[] = ['@type' => 'ListItem', 'position' => 3, 'name' => $cs['category_name'], 'item' => SITE . '/case-studies/?category=' . $cs['category_slug']];
    $crumbItems[] = ['@type' => 'ListItem', 'position' => 4, 'name' => $cs['title']];
} else {
    $crumbItems[] = ['@type' => 'ListItem', 'position' => 3, 'name' => $cs['title']];
}
$ld = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'CreativeWork',
            'headline' => $cs['title'],
            'name' => $cs['title'],
            'description' => $desc,
            'image' => [$img],
            'mainEntityOfPage' => $url,
            'datePublished' => date('c', strtotime($cs['published_at'])),
            'dateModified' => date('c', max(strtotime($cs['updated_at']), strtotime($cs['published_at']))),
            'author' => $person,
            'publisher' => ['@type' => 'Organization', 'name' => 'Averpeak', 'url' => SITE . '/'],
        ],
        ['@type' => 'BreadcrumbList', 'itemListElement' => $crumbItems],
    ],
];
$head = '<meta property="og:type" content="article">'
    . '<meta property="og:image" content="' . h($img) . '">'
    . '<meta name="twitter:card" content="summary_large_image">'
    . '<meta name="robots" content="' . (!empty($cs['noindex']) ? 'noindex' : 'max-image-preview:large') . '">'
    . '<script type="application/ld+json">' . json_encode($ld, JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';

page_top($cs['seo_title'] ?: $cs['title'] . ' | Case Study | Averpeak', $desc, $url, $head, 'case-studies');
render_case_study_detail($cs, $all, live(), false);
page_end();
