<?php
require __DIR__ . '/../blog/lib.php';
require __DIR__ . '/render.php';

$all = live_case_studies();
$slug = trim((string)($_GET['slug'] ?? ''));

if ($slug === '') {
    $catSlug = trim((string)($_GET['category'] ?? ''));
    $specParam = strtolower(trim((string)($_GET['specialist'] ?? '')));
    $activeSpec = in_array($specParam, ['ahsan', 'siam'], true) ? $specParam : '';

    $cats = cs_categories(true);
    $activeCat = null;
    foreach ($cats as $c) {
        if (strcasecmp($c['slug'], $catSlug) === 0 || strcasecmp($c['name'], $catSlug) === 0) {
            $activeCat = $c;
            break;
        }
    }
    $filtered = ($catSlug !== '') || ($activeSpec !== '');
    $items = array_values(array_filter($all, function ($cs) use ($catSlug, $activeCat, $activeSpec) {
        if ($activeSpec !== '') {
            $leadKey = ($cs['lead_specialist'] ?? 'ahsan') === 'siam' ? 'siam' : 'ahsan';
            if ($leadKey !== $activeSpec) return false;
        }
        if ($catSlug === '') return true;
        if ($activeCat) return (int)$cs['category_id'] === (int)$activeCat['id'];
        return false;
    }));

    $ahsanAll = array_values(array_filter($items, function ($cs) { return ($cs['lead_specialist'] ?? 'ahsan') !== 'siam'; }));
    $siamAll = array_values(array_filter($items, function ($cs) { return ($cs['lead_specialist'] ?? 'ahsan') === 'siam'; }));
    $totalAhsan = count(array_filter($all, function ($cs) { return ($cs['lead_specialist'] ?? 'ahsan') !== 'siam'; }));
    $totalSiam = count(array_filter($all, function ($cs) { return ($cs['lead_specialist'] ?? 'ahsan') === 'siam'; }));

    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = 12;
    // Two featured cards: the ones ticked in admin, topped up with the next in order if fewer than two.
    $featured = [];
    $gridItems = $items;
    if (!$filtered && $page === 1 && $items) {
        $picked = array_filter($items, function ($it) { return !empty($it['is_featured']); });
        $featured = array_slice($picked + $items, 0, 2, true);
        $gridItems = array_values(array_diff_key($items, $featured));
    }
    $shown = array_slice($gridItems, ($page - 1) * $perPage, $perPage);

    $specAuthor = $activeSpec !== '' ? author($activeSpec) : null;
    $title = ($specAuthor ? $specAuthor['name'] . ' — ' : '')
        . ($activeCat ? $activeCat['name'] . ' Case Studies' : 'SEO, AEO, GEO & Meta Ads Case Studies')
        . ($page > 1 ? " (page $page)" : '') . ' | Averpeak';
    $desc = $activeCat && $activeCat['description']
        ? $activeCat['description']
        : ($specAuthor
            ? 'Verified case studies led by ' . $specAuthor['name'] . ' (' . $specAuthor['expertise_line'] . ') at Averpeak.'
            : 'Browse verified case studies with real results: local SEO, technical SEO, AEO, GEO and Meta Ads projects by Ahsan Jannat and Siam Samin.');
    $canonical = SITE . '/case-studies/' . ($page > 1 && !$filtered ? "?page=$page" : '');

    $ldList = [];
    foreach ($items as $i => $cs) {
        $ldList[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => SITE . '/case-studies/' . $cs['slug'], 'name' => $cs['title']];
    }
    $crumbs = [
        ['name' => 'Home', 'item' => SITE . '/'],
        ['name' => 'Case Studies', 'item' => $filtered ? SITE . '/case-studies/' : null],
    ];
    if ($specAuthor) {
        $crumbs[] = ['name' => $specAuthor['name']];
    } elseif ($activeCat) {
        $crumbs[] = ['name' => $activeCat['name']];
    }
    $head = ($filtered ? '<meta name="robots" content="noindex,follow">' : '')
        . '<meta property="og:type" content="website">'
        . '<meta property="og:image" content="' . h(SITE . '/assets/img/og-image.png') . '">'
        . '<meta name="twitter:card" content="summary_large_image">'
        . schema_script([
            schema_website_node(),
            schema_org_node(),
            [
                '@type' => 'CollectionPage',
                '@id' => $canonical . '#webpage',
                'name' => $title,
                'description' => $desc,
                'url' => $canonical,
                'isPartOf' => ['@id' => SITE . '/#website'],
                'about' => ['@id' => SITE . '/#org'],
                'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => $ldList],
            ],
            schema_breadcrumbs($crumbs, $canonical),
        ]);

    $buildFilterUrl = function ($spec, $cat) {
        $q = array_filter(['specialist' => $spec, 'category' => $cat]);
        return '/case-studies/' . ($q ? '?' . http_build_query($q) : '');
    };

    page_top($title, $desc, $canonical, $head, 'case-studies');
    echo '<div class="wrap" id="cs-hub-root">';
    echo '<nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a> / <span aria-current="page">Case Studies</span></nav>';
    echo '<h1>' . ($specAuthor ? 'Case Studies by ' . h($specAuthor['name']) : 'Case Studies') . '</h1>';
    echo '<p class="deck" style="color:var(--muted);margin:0 0 1.5rem">Measurable search and growth work clearly organized by specialist owner — Ahsan Jannat and Siam Samin.</p>';

    /* Specialist Switcher */
    echo '<div class="cs-specialist-tabs" role="navigation" aria-label="Filter by specialist">';
    echo '<a class="pill" data-cs-filter href="' . h($buildFilterUrl('', $catSlug)) . '"' . ($activeSpec === '' ? ' aria-current="page"' : '') . '>All Specialists (' . count($all) . ')</a>';
    echo '<a class="pill" data-cs-filter href="' . h($buildFilterUrl('ahsan', $catSlug)) . '"' . ($activeSpec === 'ahsan' ? ' aria-current="page"' : '') . '>Ahsan Jannat (' . $totalAhsan . ')</a>';
    echo '<a class="pill" data-cs-filter href="' . h($buildFilterUrl('siam', $catSlug)) . '"' . ($activeSpec === 'siam' ? ' aria-current="page"' : '') . '>Siam Samin (' . $totalSiam . ')</a>';
    echo '</div>';

    /* Category Filters */
    echo '<div class="filters" role="navigation" aria-label="Case study categories">';
    echo '<a class="pill" data-cs-filter href="' . h($buildFilterUrl($activeSpec, '')) . '"' . ($catSlug === '' ? ' aria-current="page"' : '') . '>All Topics</a>';
    foreach ($cats as $c) {
        $isCur = $activeCat && (int)$activeCat['id'] === (int)$c['id'];
        echo '<a class="pill" data-cs-filter href="' . h($buildFilterUrl($activeSpec, $c['slug'])) . '"' . ($isCur ? ' aria-current="page"' : '') . '>' . h($c['name']) . '</a>';
    }
    echo '</div>';

    echo '<div id="cs-hub-results">';
    if ($activeSpec !== '') {
        echo render_cs_owner_banner($activeSpec, count($items));
    }

    if ($featured) {
        echo '<div class="cs-featured-row">';
        foreach ($featured as $f) {
            $fMetrics = array_slice(cs_metrics($f), 0, 2);
            $fImg = $f['hero_image'] ?: $f['card_image'];
            $fAlt = $f['hero_image'] ? $f['hero_image_alt'] : $f['card_image_alt'];
            echo '<article class="cs-featured"><div>';
            echo '<div class="cs-featured-badges">';
            if (!empty($f['category_name'])) echo '<span class="pill">' . h($f['category_name']) . '</span>';
            echo render_cs_owner_chip($f, true);
            echo '</div>';
            echo '<h2><a href="/case-studies/' . h($f['slug']) . '">' . h($f['title']) . '</a></h2>';
            if (!empty($f['summary'])) echo '<p>' . h($f['summary']) . '</p>';
            if ($fMetrics) {
                echo '<div class="cs-featured-metrics">';
                foreach ($fMetrics as $fm) {
                    echo '<div><strong>' . h($fm['value']) . '</strong><span>' . h($fm['label']) . '</span></div>';
                }
                echo '</div>';
            }
            echo '</div>';
            if ($fImg) echo '<figure>' . img($fImg, (string)$fAlt, 'fetchpriority="high"') . '</figure>';
            else echo '<figure class="cs-noimg" aria-hidden="true">' . h($fMetrics[0]['value'] ?? '') . '</figure>';
            echo '</article>';
        }
        echo '</div>';
    }

    if ($activeSpec === '' && $page === 1) {
        /* Separate clearly labeled sections for each specialist owner */
        $groups = [
            ['key' => 'ahsan', 'items' => array_values(array_filter($gridItems, function ($cs) { return ($cs['lead_specialist'] ?? 'ahsan') !== 'siam'; }))],
            ['key' => 'siam', 'items' => array_values(array_filter($gridItems, function ($cs) { return ($cs['lead_specialist'] ?? 'ahsan') === 'siam'; }))],
        ];
        $hasAnyGroup = false;
        foreach ($groups as $grp) {
            if (!$grp['items']) continue;
            $hasAnyGroup = true;
            $totalOwnerCount = $grp['key'] === 'ahsan' ? count($ahsanAll) : count($siamAll);
            echo '<section class="cs-specialist-group" aria-labelledby="cs-owner-' . h($grp['key']) . '">';
            echo '<div class="section-head-row" style="margin-bottom:1rem"><h2 id="cs-owner-' . h($grp['key']) . '" class="eyebrow" style="margin:0">Case Studies by ' . h(author($grp['key'])['name']) . '</h2></div>';
            echo render_cs_owner_banner($grp['key'], $totalOwnerCount);
            echo '<div class="grid">';
            foreach ($grp['items'] as $cs) echo render_cs_card($cs, 'hub');
            echo '</div></section>';
        }
        if (!$hasAnyGroup && !$featured) {
            echo '<div class="empty-panel"><h2>No case studies in this filter yet</h2>'
                . '<p>Try resetting the filter to explore all published projects by Ahsan Jannat and Siam Samin.</p>'
                . '<a class="btn btn-secondary" data-cs-filter href="/case-studies/">All Projects</a>'
                . '</div>';
        }
    } else {
        if ($shown) {
            echo '<div class="grid">';
            foreach ($shown as $cs) echo render_cs_card($cs, 'hub');
            echo '</div>';
        } elseif (!$featured) {
            echo '<div class="empty-panel"><h2>' . ($filtered ? 'No case studies in this filter yet' : 'Case studies are being documented') . '</h2>'
                . '<p>' . ($filtered ? 'Try resetting the filter to explore all published projects.' : 'Verified project stories and outcomes will appear here once published.') . '</p>'
                . ($filtered ? '<a class="btn btn-secondary" data-cs-filter href="/case-studies/">All Projects</a>' : '<a class="btn btn-secondary" href="/blog/">Explore the Blog</a>')
                . '</div>';
        }

        $link = function ($n) use ($catSlug, $activeSpec) {
            return '/case-studies/?' . h(http_build_query(array_filter(['specialist' => $activeSpec, 'category' => $catSlug, 'page' => $n])));
        };
        if ($page > 1 || $page * $perPage < count($gridItems)) {
            echo '<div class="pager">'
                . ($page > 1 ? '<a class="pill" data-cs-filter href="' . $link($page - 1) . '">Previous</a>' : '')
                . ($page * $perPage < count($gridItems) ? '<a class="pill" data-cs-filter href="' . $link($page + 1) . '">Next</a>' : '')
                . '</div>';
        }
    }
    echo '</div></div>';

    echo <<<'JS'
<script>
(function(){
  const root = document.getElementById('cs-hub-root');
  if (!root || !window.fetch || !window.history || !history.pushState) return;
  async function loadUrl(url, push) {
    try {
      const target = new URL(url, location.origin);
      if (target.origin !== location.origin) return;
      const res = await fetch(target.href, { headers: { 'X-Requested-With': 'fetch' } });
      if (!res.ok) { location.href = url; return; }
      const html = await res.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const next = doc.getElementById('cs-hub-root');
      if (!next) { location.href = url; return; }
      root.innerHTML = next.innerHTML;
      document.title = doc.title;
      if (window.averpeakReveal) window.averpeakReveal(root);
      if (push) history.pushState({ url }, '', url);
      if (url.indexOf('page=') !== -1) root.scrollIntoView({ behavior: 'smooth', block: 'start' });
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

$leadKey = ($cs['lead_specialist'] ?? 'ahsan') === 'siam' ? 'siam' : 'ahsan';
$lead = author($leadKey);
$url = $cs['canonical_url'] ?: SITE . '/case-studies/' . $cs['slug'];
$img = absolute($cs['og_image'] ?: $cs['hero_image'] ?: '/assets/img/og-image.png');
$desc = $cs['meta_description'] ?: $cs['summary'];
$crumbs = [
    ['name' => 'Home', 'item' => SITE . '/'],
    ['name' => 'Case Studies', 'item' => SITE . '/case-studies/'],
];
if (!empty($cs['category_name'])) {
    $crumbs[] = ['name' => $cs['category_name'], 'item' => SITE . '/case-studies/?category=' . $cs['category_slug']];
}
$crumbs[] = ['name' => $cs['title']];

$csAbout = array_values(array_filter(array_map('trim', explode(',', (string)($cs['services'] ?? '')))));
$head = '<meta property="og:type" content="article">'
    . '<meta property="og:image" content="' . h($img) . '">'
    . '<meta name="twitter:card" content="summary_large_image">'
    . '<meta name="robots" content="' . (!empty($cs['noindex']) ? 'noindex' : 'max-image-preview:large') . '">'
    . schema_script(schema_apply('case_studies', $cs, cs_schema_html($cs), $url, $cs['title'], [
        schema_website_node(),
        schema_org_node(),
        schema_person_node($leadKey, true),
        array_filter([
            '@type' => 'Article',
            '@id' => $url . '#article',
            'headline' => $cs['title'],
            'name' => $cs['title'],
            'description' => $desc,
            'image' => [$img],
            'mainEntityOfPage' => $url,
            'isPartOf' => ['@id' => SITE . '/#website'],
            'datePublished' => date('c', strtotime($cs['published_at'])),
            'dateModified' => date('c', max(strtotime((string)($cs['updated_at'] ?: $cs['published_at'])), strtotime($cs['published_at']))),
            'articleSection' => $cs['category_name'] ?: 'Case Study',
            'keywords' => $cs['services'] ?: $cs['industry'],
            'about' => $csAbout ? array_map(function ($s) { return ['@type' => 'Thing', 'name' => $s]; }, $csAbout) : null,
            'inLanguage' => 'en',
            'author' => ['@id' => schema_person_id($leadKey)],
            'publisher' => ['@id' => SITE . '/#org'],
        ]),
        schema_breadcrumbs($crumbs, $url),
    ]));

page_top($cs['seo_title'] ?: $cs['title'] . ' | Case Study | Averpeak', $desc, $url, $head, 'case-studies');
render_case_study_detail($cs, $all, live(), false);
page_end();
