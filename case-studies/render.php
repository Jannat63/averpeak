<?php
function render_case_study_detail(array $cs, array $all_cs = [], array $all_posts = [], $is_preview = false) {
    $lead = author($cs['lead_specialist'] ?? 'ahsan');
    $catName = (string)($cs['category_name'] ?? '');
    $catSlug = (string)($cs['category_slug'] ?? '');
    $metrics = cs_metrics($cs);
    $blocks = cs_blocks($cs);

    if ($is_preview) {
        echo '<div class="wrap" style="padding-top:1rem"><div style="display:flex;flex-wrap:wrap;gap:.8rem;align-items:center;justify-content:space-between;padding:.85rem 1.1rem;background:var(--tint);border:1px solid var(--line);border-radius:var(--radius)">'
            . '<strong>Preview mode (' . h(ucfirst((string)$cs['status'])) . ')</strong>'
            . '<div style="display:flex;gap:.6rem;flex-wrap:wrap">'
            . '<button type="button" class="pill" onclick="document.querySelector(\'main\').style.maxWidth=\'100%\'">Desktop</button>'
            . '<button type="button" class="pill" onclick="document.querySelector(\'main\').style.maxWidth=\'410px\';document.querySelector(\'main\').style.marginInline=\'auto\'">Mobile</button>'
            . '<a class="btn btn-secondary" href="/admin?view=write-case-study&amp;id=' . (int)$cs['id'] . '">Back to editor</a>'
            . '</div></div></div>';
    }

    echo '<section class="cs-hero"><div class="wrap">';
    echo '<nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a> / <a href="/case-studies/">Case Studies</a>'
        . ($catName ? ' / <a href="/case-studies/?category=' . h(urlencode($catSlug)) . '">' . h($catName) . '</a>' : '')
        . ' / <span aria-current="page">' . h($cs['title']) . '</span></nav>';

    echo '<div class="cs-hero-grid"><div>';
    if ($catName) {
        echo '<a class="pill" href="/case-studies/?category=' . h(urlencode($catSlug)) . '">' . h($catName) . '</a>';
    }
    echo '<h1>' . h($cs['title']) . '</h1>';
    if (!empty($cs['summary'])) {
        echo '<p class="deck">' . h($cs['summary']) . '</p>';
    }

    $heroMetrics = array_slice($metrics, 0, 4);
    if ($heroMetrics) {
        echo '<div class="cs-metrics">';
        foreach ($heroMetrics as $m) {
            echo '<div class="metric-item"><strong>' . h($m['value']) . '</strong><span>' . h($m['label']) . '</span>'
                . ($m['context'] || $m['period'] ? '<small>' . h(trim($m['context'] . ($m['context'] && $m['period'] ? ' · ' : '') . $m['period'])) . '</small>' : '')
                . '</div>';
        }
        echo '</div>';
    }
    echo '</div>';

    if (!empty($cs['hero_image'])) {
        echo '<figure class="cs-hero-media">' . img($cs['hero_image'], (string)$cs['hero_image_alt'], 'fetchpriority="high"') . '</figure>';
    }
    echo '</div></div></section>';

    /* Metadata Bar */
    echo '<div class="wrap"><dl class="cs-meta-bar">';
    echo '<div class="cs-meta-item"><dt>Lead Specialist</dt><dd>';
    if ($lead['photo']) echo img($lead['photo'], $lead['name']);
    echo '<a class="text-link" href="' . h($lead['page']) . '">' . h($lead['name']) . '</a>';
    if (!empty($cs['collaborators'])) echo '<span>(' . h($cs['collaborators']) . ')</span>';
    echo '</dd></div>';

    if (!empty($cs['industry'])) echo '<div class="cs-meta-item"><dt>Industry</dt><dd>' . h($cs['industry']) . '</dd></div>';
    $timeMeta = trim((string)($cs['duration'] ?? '')) . ($cs['duration'] && $cs['project_date'] ? ' · ' : '') . trim((string)($cs['project_date'] ?? ''));
    if ($timeMeta !== '') echo '<div class="cs-meta-item"><dt>Timeline</dt><dd>' . h($timeMeta) . '</dd></div>';
    echo '<div class="cs-meta-item"><dt>Services</dt><dd>' . h($cs['services'] ?: ($catName ?: $lead['expertise_line'])) . '</dd></div>';
    echo '</dl>';

    /* Numbered Narrative Sections */
    $sections = [
        ['The Challenge', $cs['challenge'] ?? ''],
        ['Objectives', $cs['objectives'] ?? ''],
        ['The Strategy', $cs['strategy'] ?? ''],
        ['Implementation', $cs['implementation'] ?? ''],
        ['The Results', $cs['results'] ?? ''],
        ['Key Takeaways', $cs['takeaways'] ?? ''],
    ];
    $activeSections = array_values(array_filter($sections, function ($s) { return trim(strip_tags((string)$s[1])) !== ''; }));
    if ($activeSections) {
        echo '<div class="cs-sections">';
        foreach ($activeSections as $idx => $sec) {
            echo '<section class="cs-section">'
                . '<div class="cs-section-num">' . sprintf('%02d', $idx + 1) . '</div>'
                . '<h2 class="cs-section-title">' . h($sec[0]) . '</h2>'
                . '<div class="cs-section-body">' . render($sec[1]) . '</div>'
                . '</section>';
        }
        echo '</div>';
    }

    /* Flexible Content Blocks */
    if ($blocks) {
        echo '<div class="cs-blocks">' . render_cs_blocks($blocks) . '</div>';
    }

    /* Related Case Studies */
    $relIds = array_values(array_filter(array_map('intval', explode(',', (string)($cs['related_case_study_ids'] ?? '')))));
    $relatedCs = [];
    if ($relIds && $all_cs) {
        foreach ($all_cs as $cand) {
            if ((int)$cand['id'] !== (int)$cs['id'] && in_array((int)$cand['id'], $relIds, true)) $relatedCs[] = $cand;
        }
    }
    if (!$relatedCs && $all_cs) {
        $sameCat = array_values(array_filter($all_cs, function ($cand) use ($cs) {
            return (int)$cand['id'] !== (int)$cs['id'] && (int)$cand['category_id'] === (int)$cs['category_id'];
        }));
        $others = array_values(array_filter($all_cs, function ($cand) use ($cs) {
            return (int)$cand['id'] !== (int)$cs['id'] && (int)$cand['category_id'] !== (int)$cs['category_id'];
        }));
        $relatedCs = array_slice(array_merge($sameCat, $others), 0, 3);
    } else {
        $relatedCs = array_slice($relatedCs, 0, 3);
    }

    if ($relatedCs) {
        echo '<section class="more"><h2>Related Case Studies</h2><div class="grid">';
        foreach ($relatedCs as $rc) echo render_cs_card($rc, 'hub');
        echo '</div></section>';
    }

    /* Related Blog Posts */
    $relPostIds = array_values(array_filter(array_map('intval', explode(',', (string)($cs['related_post_ids'] ?? '')))));
    $relatedPosts = [];
    if ($relPostIds && $all_posts) {
        foreach ($all_posts as $rp) {
            if (in_array((int)$rp['id'], $relPostIds, true)) $relatedPosts[] = $rp;
        }
    }
    if ($relatedPosts) {
        echo '<section class="more"><h2>Related Insights</h2><div class="grid">';
        foreach (array_slice($relatedPosts, 0, 3) as $rp) {
            echo '<article class="card"><div class="meta"><span>' . h(author($rp['author'])['name']) . ' · ' . date('M j, Y', strtotime($rp['published_at'])) . '</span></div>'
                . '<h3><a href="/blog/' . h($rp['slug']) . '">' . h($rp['title']) . '</a></h3>'
                . '<p>' . h($rp['excerpt']) . '</p>'
                . ($rp['category'] ? '<span class="pill">' . h($rp['category']) . '</span>' : '')
                . '</article>';
        }
        echo '</div></section>';
    }

    /* Bottom Explore Banner */
    echo '<div class="cs-cta-banner"><h2>More case studies</h2>'
        . '<a class="btn btn-olive" href="/case-studies/">Explore All Case Studies ↗</a></div>';
    echo '</div>';
}
