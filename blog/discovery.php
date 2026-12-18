<?php
/**
 * Dynamic XML Sitemap and llms.txt builder + static sync helper.
 * Keeps /sitemap.xml, /blog/sitemap.xml, and /llms.txt automatically updated
 * whenever case studies, blog posts, pages, or specialist profiles change.
 */

function discovery_fmt_lastmod($primary, $fallback = ''): string {
    $raw = trim((string)($primary ?: $fallback));
    if ($raw === '') return '';
    $ts = strtotime($raw);
    return $ts ? '<lastmod>' . date('c', $ts) . '</lastmod>' : '';
}

function discovery_clean_line($text): string {
    return trim((string)preg_replace('~\s+~', ' ', strip_tags((string)$text)));
}

function discovery_sitemap_xml(bool $blogOnly = false): string {
    $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    if (!$blogOnly) {
        $out .= '  <url><loc>' . SITE . '/</loc></url>' . "\n";
        $out .= '  <url><loc>' . SITE . '/case-studies/</loc></url>' . "\n";
        foreach (live_case_studies() as $cs) {
            if (!empty($cs['noindex']) || !empty($cs['canonical_url'])) continue;
            $out .= '  <url><loc>' . SITE . '/case-studies/' . h($cs['slug']) . '</loc>'
                . discovery_fmt_lastmod($cs['updated_at'] ?? '', $cs['published_at'] ?? '')
                . '</url>' . "\n";
        }
    }
    $out .= '  <url><loc>' . SITE . '/blog/</loc></url>' . "\n";
    $out .= '  <url><loc>' . SITE . '/blog/author</loc></url>' . "\n";
    $out .= '  <url><loc>' . SITE . '/blog/author?who=ahsan</loc></url>' . "\n";
    foreach (live() as $p) {
        if (!empty($p['noindex']) || !empty($p['canonical'])) continue;
        $out .= '  <url><loc>' . SITE . '/blog/' . h($p['slug']) . '</loc>'
            . discovery_fmt_lastmod($p['updated_at'] ?? '', $p['published_at'] ?? '')
            . '</url>' . "\n";
    }
    if (!$blogOnly) {
        foreach (q("SELECT slug, updated_at FROM pages WHERE status='published' ORDER BY sort_order, id") as $pg) {
            $out .= '  <url><loc>' . SITE . '/' . h($pg['slug']) . '</loc>'
                . discovery_fmt_lastmod($pg['updated_at'] ?? '')
                . '</url>' . "\n";
        }
    }
    $out .= '</urlset>';
    return $out;
}

function discovery_llms_txt(): string {
    $ahsan = author('ahsan');
    $siam = author('siam');
    $email = cfg('contact_email') ?: 'hello@averpeak.com';
    $phone = cfg('contact_phone') ?: '+880 1643-644550 / +880 1751-946662';
    $loc = cfg('contact_location') ?: 'Dhaka & Satkhira, Bangladesh (Working Globally)';

    $lines = [
        '# Averpeak',
        '',
        '> Shared SEO, Answer Engine Optimization (AEO), Generative Engine Optimization (GEO), Local SEO, and Meta Ads portfolio, verified case-study library, and editorial blog by ' . $ahsan['name'] . ' and ' . $siam['name'] . ' (`' . SITE . '/`).',
        '',
        'Location: ' . discovery_clean_line($loc),
        'Contact: `' . discovery_clean_line($email) . '` (' . discovery_clean_line($phone) . ') | Personal: `ajbmix63@gmail.com` (Ahsan) & `siam@siamsamin.com` (Siam) | [Contact Form](' . SITE . '/contact)',
        'Pricing: Full SEO/AEO/GEO packages start from `$299` (Starter), `$599` (Growth), and `$999` (Authority) for 3- or 6-month scopes; Meta Ads management starts from `$299`/`$599`/`$999` + ad spend; one-time Technical SEO audits start from `$299`; IT Support & Systems is custom quoted.',
        '',
        '## Specialists',
        '',
        '- [' . $ahsan['name'] . '](' . SITE . '/blog/author?who=ahsan): ' . discovery_clean_line($ahsan['job'] . '. ' . $ahsan['bio']) . ($ahsan['url'] ? ' Personal portfolio: ' . $ahsan['url'] : ''),
        '- [' . $siam['name'] . '](' . SITE . '/blog/author): ' . discovery_clean_line($siam['job'] . '. ' . $siam['bio']) . ($siam['url'] ? ' Personal portfolio: ' . $siam['url'] : ''),
        '',
        '## Core Pages & Feeds',
        '',
        '- [Home](' . SITE . '/): Practice focus, specialist profiles, selected case studies grouped by owner, and direct inquiry form',
        '- [Case Studies Hub](' . SITE . '/case-studies/): Filterable by specialist (`?specialist=ahsan`, `?specialist=siam`) and discipline (`?category=...`)',
        '- [Blog](' . SITE . '/blog/): Guides on SEO, AEO, GEO, Technical SEO, Meta Ads, and Website Security',
    ];

    foreach (q("SELECT slug, title, intro FROM pages WHERE status='published' ORDER BY sort_order, id") as $pg) {
        $intro = discovery_clean_line($pg['intro'] ?? '');
        $lines[] = '- [' . discovery_clean_line($pg['title']) . '](' . SITE . '/' . $pg['slug'] . ')' . ($intro !== '' ? ': ' . $intro : '');
    }
    $lines[] = '- [XML Sitemap](' . SITE . '/sitemap.xml) | [Blog Sitemap](' . SITE . '/blog/sitemap.xml) | [RSS Feed](' . SITE . '/blog/feed.xml)';

    $lines[] = '';
    $lines[] = '## Services Offered';
    $lines[] = '';
    $catalog = schema_services_catalog_node();
    foreach ((array)($catalog['itemListElement'] ?? []) as $el) {
        $svc = $el['item'] ?? [];
        if (!$svc) continue;
        $priceNote = !empty($svc['offers']['price']) ? ' (`from $' . $svc['offers']['price'] . '`)' : '';
        $lines[] = '- **' . discovery_clean_line($svc['name'] ?? '') . '**' . $priceNote . ': ' . discovery_clean_line($svc['description'] ?? '');
    }

    $ahsanCs = [];
    $siamCs = [];
    foreach (live_case_studies() as $cs) {
        if (!empty($cs['noindex']) || !empty($cs['canonical_url'])) continue;
        $metrics = array_slice(cs_metrics($cs), 0, 4);
        if ($metrics) {
            $parts = [];
            foreach ($metrics as $m) {
                $parts[] = discovery_clean_line($m['value'] . ' ' . $m['label']);
            }
            $note = implode(', ', $parts);
        } else {
            $note = discovery_clean_line($cs['summary'] ?? '');
        }
        $entry = '- [' . discovery_clean_line($cs['title']) . '](' . SITE . '/case-studies/' . $cs['slug'] . ')' . ($note !== '' ? ': ' . $note : '');
        if (($cs['lead_specialist'] ?? 'ahsan') === 'siam') $siamCs[] = $entry;
        else $ahsanCs[] = $entry;
    }

    if ($ahsanCs) {
        $lines[] = '';
        $lines[] = '## Case Studies by ' . $ahsan['name'];
        $lines[] = '';
        foreach ($ahsanCs as $entry) $lines[] = $entry;
    }
    if ($siamCs) {
        $lines[] = '';
        $lines[] = '## Case Studies by ' . $siam['name'];
        $lines[] = '';
        foreach ($siamCs as $entry) $lines[] = $entry;
    }

    $blogLines = [];
    foreach (live() as $p) {
        if (!empty($p['noindex']) || !empty($p['canonical'])) continue;
        $au = author($p['author'] ?? 'ahsan');
        $excerpt = discovery_clean_line($p['excerpt'] ?? '');
        $blogLines[] = '- [' . discovery_clean_line($p['title']) . '](' . SITE . '/blog/' . $p['slug'] . ') (by ' . discovery_clean_line($au['name']) . ')' . ($excerpt !== '' ? ': ' . $excerpt : '');
    }
    if ($blogLines) {
        $lines[] = '';
        $lines[] = '## Blog Articles';
        $lines[] = '';
        foreach ($blogLines as $entry) $lines[] = $entry;
    }

    return implode("\n", $lines) . "\n";
}

function discovery_sync_static(): void {
    try {
        $root = dirname(__DIR__);
        @file_put_contents($root . '/llms.txt', discovery_llms_txt(), LOCK_EX);
    } catch (Throwable $e) {
        // Non-fatal: dynamic /llms.txt endpoint (llms.php) remains live and authoritative.
    }
}
