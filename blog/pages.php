<?php
// Editable site pages and contact messages.
const RESERVED_SLUGS = ['admin', 'blog', 'case-studies', 'assets', 'sitemap', 'index'];
function seed_pages(PDO $db) {
    $id = config() ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY';
    $cs = config() ? ' DEFAULT CHARSET=utf8mb4' : '';
    $db->exec("CREATE TABLE IF NOT EXISTS pages (id $id, slug VARCHAR(191) UNIQUE, title VARCHAR(255), intro TEXT, body MEDIUMTEXT, seo_title VARCHAR(255), meta_description TEXT, status VARCHAR(20), in_menu INT, in_footer INT, sort_order INT, updated_at VARCHAR(16))$cs");
    $db->exec("CREATE TABLE IF NOT EXISTS messages (id $id, name VARCHAR(120), email VARCHAR(190), subject VARCHAR(190), message TEXT, ip VARCHAR(64), created_at VARCHAR(19))$cs");
    $db->exec("CREATE TABLE IF NOT EXISTS contact_guard (id $id, kind VARCHAR(16) NOT NULL, k_hash VARCHAR(64) NOT NULL, created_at INT NOT NULL)$cs");
    $db->exec("CREATE TABLE IF NOT EXISTS chat_sessions (id $id, session_key VARCHAR(64) UNIQUE NOT NULL, visitor_name VARCHAR(120), need VARCHAR(160), website VARCHAR(220), contact VARCHAR(180), page_url VARCHAR(255), ip_hash VARCHAR(64), turns INT DEFAULT 0, status VARCHAR(20) DEFAULT 'active', created_at VARCHAR(19), updated_at VARCHAR(19))$cs");
    $db->exec("CREATE TABLE IF NOT EXISTS chat_messages (id $id, session_id INT NOT NULL, role VARCHAR(16) NOT NULL, message TEXT NOT NULL, source VARCHAR(24) DEFAULT 'script', created_at VARCHAR(19))$cs");
    try { $db->exec("CREATE INDEX idx_cg_lookup ON contact_guard (kind, k_hash, created_at)"); } catch (Throwable $e) { /* index exists */ }
    try { $db->exec("CREATE INDEX idx_cm_session ON chat_messages (session_id, id)"); } catch (Throwable $e) { /* index exists */ }
    if ((int)$db->query('SELECT COUNT(*) FROM pages')->fetchColumn()) return;
    $todo = function (...$heads) { return implode('', array_map(function ($h) { return "<h2>$h</h2><p>[Add your text here]</p>"; }, $heads)); };
    $privacy = '<h2>What we collect</h2><p>If you use the contact form, we store your name, email address, subject and message, with a scrambled form of your IP address to limit spam. We use these only to reply to you.</p><h2>Cookies and third parties</h2><p>Visitors get no advertising or analytics cookies. The private admin area uses one essential cookie. Fonts load from Google Fonts, and the hosting provider may keep standard server logs.</p><h2>Your choices</h2><p>Contact us to see or delete the information you sent. [Add your contact email and how long you keep messages]</p>';
    $rows = [
        ['about', 'About', 'Who we are and how we work.', $todo('Our story', 'How we work together'), 1, 1],
        ['services', 'Services', 'SEO, AEO, GEO and Meta Ads.', $todo('SEO', 'AEO', 'GEO', 'Meta Ads', 'How to start'), 1, 1],
        ['contact', 'Contact', 'Tell us about your project.', '', 1, 1],
        ['privacy-policy', 'Privacy Policy', 'How this website handles information.', $privacy, 0, 1],
        ['terms', 'Terms and Disclaimer', '', $todo('Using this website', 'Results disclaimer'), 0, 1],
        ['editorial-policy', 'Editorial Policy', '', $todo('How we write', 'Fact checking', 'Updates and corrections'), 0, 1],
        ['faq', 'FAQ', 'Common questions.', $todo('First question', 'Second question'), 0, 1],
        ['testimonials', 'Testimonials', '', $todo('Client name'), 0, 0],
    ];
    $s = $db->prepare("INSERT INTO pages (slug, title, intro, body, in_menu, in_footer, sort_order, status, seo_title, meta_description) VALUES (?,?,?,?,?,?,?,'draft','','')");
    foreach ($rows as $i => $r) $s->execute(array_merge($r, [$i + 1]));
}
function nav_pages($flag) {
    $flag = $flag === 'in_menu' ? 'in_menu' : 'in_footer';
    return q("SELECT slug, title FROM pages WHERE status='published' AND $flag=1 ORDER BY sort_order, id")->fetchAll();
}
function privacy_url() { return q("SELECT 1 FROM pages WHERE slug='privacy-policy' AND status='published'")->fetch() ? '/privacy-policy' : '/#privacy'; }

// ---- Contact page: expandable text sections (edited in Admin > Pages > Contact) ----
function contact_acc_defaults() {
    return [
        ['q' => 'What should I include in my message?', 'a' => "Your website address, the main goal (more leads, local visibility, AI search visibility or Meta Ads results), the country or city you want to reach, and your timeline. Budget is helpful but optional."],
        ['q' => 'Which services can I ask about?', 'a' => "SEO (technical, content and local), Answer Engine Optimization (AEO), Generative Engine Optimization (GEO) and Meta Ads. See the [Services page](/services) for details."],
        ['q' => 'Do you work with clients outside Bangladesh?', 'a' => "Our team is based in Bangladesh and our case studies include work for international brands. Tell us your market and time zone in your message."],
        ['q' => 'How is my information used?', 'a' => "Only to reply to your enquiry. Read the [privacy information](/privacy-policy) for details."],
    ];
}
function contact_acc_items() {
    $raw = cfg('contact_accordion');
    $items = $raw !== '' ? json_decode($raw, true) : null;
    return is_array($items) ? $items : contact_acc_defaults();
}
function contact_acc_html() {
    $items = array_filter(contact_acc_items(), function ($i) { return trim((string)($i['q'] ?? '')) !== '' && trim((string)($i['a'] ?? '')) !== ''; });
    if (!$items) return '';
    $out = '<section class="contact-acc" aria-labelledby="acc-h"><h2 id="acc-h">' . h(cfg('contact_acc_heading') ?: 'Before you get in touch') . '</h2>';
    foreach (array_values($items) as $i => $it) $out .= '<details class="acc-item"' . ($i === 0 && cfg('contact_acc_open') === '1' ? ' open' : '') . '><summary>' . h($it['q']) . '</summary><div class="acc-body">' . render($it['a']) . '</div></details>';
    return $out . '</section>';
}
function str_cut($s, $n) { return function_exists('mb_substr') ? mb_substr($s, 0, $n) : substr($s, 0, $n); }
function contact_acc_save() {
    $q = (array)($_POST['acc_q'] ?? []); $a = (array)($_POST['acc_a'] ?? []); $items = [];
    foreach ($q as $i => $title) {
        $title = is_string($title) ? trim($title) : ''; $body = is_string($a[$i] ?? null) ? trim($a[$i]) : '';
        if ($title === '' && $body === '') continue;
        $items[] = ['q' => str_cut($title, 200), 'a' => str_cut($body, 4000)];
        if (count($items) >= 20) break;
    }
    q('REPLACE INTO settings VALUES (?,?)', ['contact_accordion', json_encode($items, JSON_UNESCAPED_UNICODE)]);
    q('REPLACE INTO settings VALUES (?,?)', ['contact_acc_heading', str_cut(trim((string)($_POST['acc_heading'] ?? '')), 120)]);
    q('REPLACE INTO settings VALUES (?,?)', ['contact_acc_open', isset($_POST['acc_open']) ? '1' : '0']);
}

// ---- One-time data fixes, safe to run on every request ----
function public_email() {
    $e = trim((string)cfg('contact_email'));
    return filter_var($e, FILTER_VALIDATE_EMAIL) ? $e : 'hello@averpeak.com';
}
function run_migrations(PDO $db) {
    static $ran = false; if ($ran) return; $ran = true;
    if (!(int)$db->query("SELECT COUNT(*) FROM settings WHERE k='mig_contact_email_v2'")->fetchColumn()) {
        // the public contact email must be one address: hello@averpeak.com
        $cur = $db->query("SELECT v FROM settings WHERE k='contact_email'")->fetchColumn();
        if ($cur === false || !filter_var(trim((string)$cur), FILTER_VALIDATE_EMAIL) || stripos((string)$cur, 'ajbmix63') !== false) {
            $db->prepare('REPLACE INTO settings (k, v) VALUES (?, ?)')->execute(['contact_email', 'hello@averpeak.com']);
        }
        $db->prepare('REPLACE INTO settings (k, v) VALUES (?, ?)')->execute(['mig_contact_email_v2', '1']);
    }
    if (!(int)$db->query("SELECT COUNT(*) FROM settings WHERE k='mig_public_email_v3'")->fetchColumn()) {
        // visitors should only ever see hello@averpeak.com: replace personal addresses saved in content
        $cols = ['pages' => ['title', 'intro', 'body', 'seo_title', 'meta_description'], 'settings' => ['v'], 'posts' => ['excerpt', 'body', 'meta_description'],
            'case_studies' => ['summary', 'challenge', 'objectives', 'strategy', 'implementation', 'results', 'takeaways', 'content_blocks_json', 'meta_description']];
        foreach (['ajbmix63@gmail.com', 'siam@averpeak.com', 'siam@siamsamin.com'] as $old) foreach ($cols as $table => $list) foreach ($list as $c) {
            try {
                $guard = $table === 'settings' ? " AND k NOT IN ('admin_email', 'admin_hash')" : '';
                $st = $db->prepare("UPDATE $table SET $c = REPLACE($c, ?, ?) WHERE $c LIKE ?$guard"); $st->execute([$old, 'hello@averpeak.com', "%$old%"]);
            } catch (Throwable $e) { /* column not present */ }
        }
        $db->prepare('REPLACE INTO settings (k, v) VALUES (?, ?)')->execute(['mig_public_email_v3', '1']);
    }
    if (!(int)$db->query("SELECT COUNT(*) FROM settings WHERE k='mig_schema_v1'")->fetchColumn()) {
        schema_ensure_columns($db);
        try {
            foreach ($db->query('SELECT id, body FROM posts WHERE schema_types IS NULL OR schema_types = \'\'')->fetchAll(PDO::FETCH_ASSOC) as $r)
                if (schema_extract_qa(render((string)$r['body']))) $db->prepare('UPDATE posts SET schema_types=? WHERE id=?')->execute(['faq', $r['id']]);
            foreach ($db->query('SELECT * FROM case_studies WHERE schema_types IS NULL OR schema_types = \'\'')->fetchAll(PDO::FETCH_ASSOC) as $r)
                if (schema_extract_qa(cs_schema_html($r))) $db->prepare('UPDATE case_studies SET schema_types=? WHERE id=?')->execute(['faq', $r['id']]);
        } catch (Throwable $e) { /* nothing to pre-tick */ }
        $db->prepare('REPLACE INTO settings (k, v) VALUES (?, ?)')->execute(['mig_schema_v1', '1']);
    }
    if (!(int)$db->query("SELECT COUNT(*) FROM settings WHERE k='mig_content_ext_v1'")->fetchColumn()) {
        require_once __DIR__ . '/content_ext_v1.php';
        apply_content_ext_v1($db); // adds longer sections once; never removes or edits existing text
        $db->prepare('REPLACE INTO settings (k, v) VALUES (?, ?)')->execute(['mig_content_ext_v1', '1']);
    }
    if (!(int)$db->query("SELECT COUNT(*) FROM settings WHERE k='mig_meta_v1'")->fetchColumn()) {
        require_once __DIR__ . '/meta_v1.php';
        apply_meta_v1($db); // only replaces titles/descriptions that were never edited in the admin
        $db->prepare('REPLACE INTO settings (k, v) VALUES (?, ?)')->execute(['mig_meta_v1', '1']);
    }
    if (!(int)$db->query("SELECT COUNT(*) FROM settings WHERE k='mig_profile_urls_v1'")->fetchColumn()) {
        foreach (['ahsan_slug' => 'ahsan-jannat', 'author_slug' => 'siam-samin'] as $k => $v) $db->prepare('INSERT INTO settings (k, v) SELECT ?, ? WHERE NOT EXISTS (SELECT 1 FROM settings WHERE k = ?)')->execute([$k, $v, $k]);
        $map = ['~(?<![\w.-])/blog/author\?who=ahsan~' => '/about/ahsan-jannat', '~(?<![\w.-])/blog/author\?who=siam~' => '/about/siam-samin', '~(?<![\w.-])/blog/author(?![\w/?-])~' => '/about/siam-samin',
            '~averpeak\.com/blog/author\?who=ahsan~' => 'averpeak.com/about/ahsan-jannat', '~averpeak\.com/blog/author(?![\w/?-])~' => 'averpeak.com/about/siam-samin'];
        $cols = ['pages' => ['id', ['intro', 'body']], 'posts' => ['id', ['excerpt', 'body']], 'case_studies' => ['id', ['summary', 'challenge', 'objectives', 'strategy', 'implementation', 'results', 'takeaways', 'content_blocks_json']]];
        foreach ($cols as $table => [$idCol, $fields]) foreach ($fields as $c) {
            try {
                foreach ($db->query("SELECT $idCol, $c FROM $table WHERE $c LIKE '%/blog/author%'")->fetchAll(PDO::FETCH_NUM) as [$rid, $val]) {
                    $new = preg_replace(array_keys($map), array_values($map), (string)$val);
                    if ($new !== $val) $db->prepare("UPDATE $table SET $c = ? WHERE $idCol = ?")->execute([$new, $rid]);
                }
            } catch (Throwable $e) { /* column not present */ }
        }
        $db->prepare('REPLACE INTO settings (k, v) VALUES (?, ?)')->execute(['mig_profile_urls_v1', '1']);
    }
    if (!(int)$db->query("SELECT COUNT(*) FROM settings WHERE k='mig_siam_email_v1'")->fetchColumn()) {
        $old = 'siam@siamsamin.com'; $new = 'siam@averpeak.com';
        $cols = ['pages' => ['title', 'intro', 'body', 'seo_title', 'meta_description'], 'settings' => ['v'], 'posts' => ['excerpt', 'body', 'meta_description'],
            'case_studies' => ['summary', 'challenge', 'objectives', 'strategy', 'implementation', 'results', 'takeaways', 'content_blocks_json', 'meta_description']];
        foreach ($cols as $table => $list) foreach ($list as $c) {
            try { $s = $db->prepare("UPDATE $table SET $c = REPLACE($c, ?, ?) WHERE $c LIKE ?"); $s->execute([$old, $new, "%$old%"]); } catch (Throwable $e) { /* column not present */ }
        }
        // the Contact page should hold the form, not a contact list
        $s = $db->prepare("UPDATE pages SET body=? WHERE slug='contact' AND body LIKE ?");
        $s->execute(['<p>Use the form below to share your website address, current challenges and target timeline.</p>', '%reach either specialist directly%']);
        $db->prepare('REPLACE INTO settings (k, v) VALUES (?, ?)')->execute(['mig_siam_email_v1', '1']);
    }
    if (!(int)$db->query("SELECT COUNT(*) FROM settings WHERE k='mig_siam_featured_cs_v1'")->fetchColumn()) {
        $metrics = json_encode([
            ['label' => 'Organic Search Clicks', 'value' => '5.08K', 'context' => 'Google Search Console (Sep–Nov 2025)', 'period' => '3-Month Checkpoint', 'source' => 'Google Search Console', 'show_on_card' => true],
            ['label' => 'Search Impressions', 'value' => '205K', 'context' => '2.5% Avg CTR · 9.6 Avg Position', 'period' => 'Sep–Nov 2025', 'source' => 'Google Search Console', 'show_on_card' => false],
            ['label' => 'Organic Search Positions', 'value' => '343', 'context' => 'Non-brand Sydney & Parramatta service queries', 'period' => 'Semrush Snapshot', 'source' => 'Semrush Organic Research', 'show_on_card' => false],
            ['label' => 'Site Health Score', 'value' => '94%', 'context' => '0 Errors · 97% AI Search Health (66 pages crawled)', 'period' => '13 Jan 2026 Audit', 'source' => 'Semrush Site Audit', 'show_on_card' => false],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $blocks = json_encode([
            ['id' => 'blk_tbl_siam_mig_kw', 'type' => 'table', 'payload' => [
                'caption' => 'Page-1 Non-Brand Service Queries (Semrush Organic Research)',
                'headers' => ['Search Query', 'Position'],
                'rows' => [
                    ['education consultant sydney', '#4'],
                    ['education consultancy', '#5'],
                    ['migration agent in parramatta', '#5'],
                    ['education consultants', '#5'],
                    ['education consultant in sydney', '#6'],
                    ['free migration consultation', '#8'],
                    ['migration agent sydney free consultation', '#9'],
                    ['migration agent parramatta', '#9'],
                ],
            ]],
            ['id' => 'blk_img_siam_audit', 'type' => 'image', 'payload' => [
                'src' => '/assets/img/case-studies/siam-migration-semrush-audit.jpg',
                'alt' => 'Semrush Site Audit showing 94% Site Health, 0 Errors, 97% AI Search Health, and 66 crawled pages',
                'caption' => 'Semrush mobile crawl (13 Jan 2026): 94% Site Health, 0 Errors, and 97% AI Search Health (ChatGPT-User, OAI-SearchBot, Googlebot all green).',
                'credit' => 'Semrush Site Audit',
            ]],
            ['id' => 'blk_gal_siam_tech', 'type' => 'gallery', 'payload' => [
                'items' => [
                    ['src' => '/assets/img/case-studies/siam-migration-thematic.jpg', 'alt' => 'Semrush Thematic Reports: Crawlability 98%, HTTPS 100%, Site Performance 100%, Internal Linking 90%, Markup 100%', 'caption' => 'Semrush Thematic Reports: Crawlability 98%, HTTPS 100%, Performance 100%, Internal Linking 90%, Markup 100%.'],
                    ['src' => '/assets/img/case-studies/siam-migration-cwv.jpg', 'alt' => 'Google PageSpeed Insights Chrome UX Report showing Core Web Vitals Passed: LCP 1.9 s, INP 63 ms, CLS 0.05', 'caption' => 'Desktop Core Web Vitals Passed (28-day CrUX): LCP 1.9 s, INP 63 ms, CLS 0.05 (TTFB 1.2 s flagged amber).'],
                ],
            ]],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $db->exec("UPDATE case_studies SET is_featured = 0 WHERE slug NOT IN ('furniture-ecommerce-in-house-seo', 'migration-education-agency-organic-seo')");
        $db->exec("UPDATE case_studies SET is_featured = 1 WHERE slug = 'furniture-ecommerce-in-house-seo'");
        $upd = $db->prepare("UPDATE case_studies SET title=?, summary=?, lead_specialist='siam', industry=?, duration=?, project_date=?, services=?, hero_image=?, hero_image_alt=?, card_image=?, card_image_alt=?, metrics_json=?, challenge=?, objectives=?, strategy=?, implementation=?, results=?, takeaways=?, content_blocks_json=?, is_featured=1, is_homepage_featured=1, display_order=2, seo_title=?, meta_description=?, status='published' WHERE slug='migration-education-agency-organic-seo'");
        $upd->execute([
            'Migration & Education: 5.08K Clicks & 205K Impressions',
            'A 9-month integrated SEO engagement (May 2025 – Feb 2026) for an Australian migration and education consultancy: 5.08K organic clicks, 205K impressions, 343 organic positions, 94% Semrush site health, and passed desktop Core Web Vitals.',
            'Migration & Education Consulting (Sydney / Parramatta)',
            '9 Months (May 2025 – Feb 2026)',
            'May 2025 – February 2026',
            'Demand & Strategy, Technical SEO, On-Page SEO, Content Development, Website Design & Build, Local SEO',
            '/assets/img/case-studies/siam-migration-gsc.jpg',
            'Google Search Console 3-month performance showing 5.08K clicks, 205K impressions, 2.5% CTR, and 9.6 average position',
            '/assets/img/case-studies/siam-migration-gsc.jpg',
            'Google Search Console performance screenshot for Siam Samin Migration & Education SEO case study',
            $metrics,
            "The migration and education consultancy needed stronger organic visibility across high-intent Sydney and Parramatta service queries without relying solely on paid acquisition. Key gaps included thin service pages, limited internal linking, and unaddressed technical crawl warnings.",
            "- Build page-1 Google Search visibility for core Australian education consultant and migration agent queries.\n- Strengthen technical crawlability, HTTPS, structured markup, and desktop Core Web Vitals.\n- Align service pages and local authority signals with prospective student and visa applicant intent.",
            "A nine-month integrated SEO engagement (May 2025 – February 2026) combining demand & keyword-intent mapping, technical audit remediation, service-page redesign, content development, and Google Business Profile / local authority signals.",
            "- **Demand & Strategy:** Mapped high-intent commercial keywords across Sydney and Parramatta education and migration services.\n- **Technical & On-Page SEO:** Audited 66 pages in Semrush (reaching 94% Site Health with 0 errors and 97% AI Search Health), fixed titles, headings, and internal links.\n- **Content & UX Build:** Rebuilt service-page layouts and content architecture for clarity and conversion.\n- **Authority & Local SEO:** Strengthened off-page citations and Google Business Profile discovery.",
            "At the Sep–Nov 2025 Google Search Console checkpoint, the site recorded **5.08K organic clicks** and **205K search impressions** (2.5% CTR, 9.6 average position). Semrush tracked **343 organic search positions** including page-1 ranks for `education consultant sydney` (#4), `education consultancy` (#5), `migration agent in parramatta` (#5), and `free migration consultation` (#8). Semrush Site Audit scored **94% Site Health** (0 errors, 100% HTTPS, 100% Markup, 98% Crawlability) and desktop Core Web Vitals **Passed** (LCP 1.9 s, INP 63 ms, CLS 0.05).",
            "- Pair technical health (0 crawl errors, 100% markup & HTTPS) with city-specific commercial service pages to win page-1 positions.\n- Watch field metrics alongside tool scores: desktop Core Web Vitals passed while TTFB (1.2 s) flagged an amber server-response optimization opportunity.\n- Use a 90-day Diagnose -> Build -> Evaluate cadence to compound rankings and qualified enquiries.",
            $blocks,
            'Migration & Education SEO Case Study: 5.08K Clicks & 205K Impressions | Averpeak',
            'How Siam Samin grew organic visibility for a Sydney/Parramatta migration & education consultancy: 5.08K clicks, 205K impressions, 343 keywords, and 94% site health.',
        ]);
        $db->prepare('REPLACE INTO settings (k, v) VALUES (?, ?)')->execute(['mig_siam_featured_cs_v1', '1']);
    }
}

// ---- Homepage videos (YouTube Shorts), managed in Admin > Videos ----
function ensure_videos(PDO $db) {
    static $done = false; if ($done) return; $done = true;
    $id = config() ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY'; $cs = config() ? ' DEFAULT CHARSET=utf8mb4' : '';
    $db->exec("CREATE TABLE IF NOT EXISTS videos (id $id, youtube_id VARCHAR(20), tag VARCHAR(120), title VARCHAR(200), sort_order INT, is_active TINYINT DEFAULT 1, created_at VARCHAR(19))$cs");
    if ((int)$db->query("SELECT COUNT(*) FROM settings WHERE k='seed_videos_v1'")->fetchColumn()) return;
    if (!(int)$db->query('SELECT COUNT(*) FROM videos')->fetchColumn()) {
        $ins = $db->prepare('INSERT INTO videos (youtube_id, tag, title, sort_order, is_active, created_at) VALUES (?,?,?,?,1,?)');
        foreach ([['nTcu8Lt_CzA', 'SEO & Growth Strategy', 'Search Visibility Reel'], ['SLy7f77W6Fc', 'AEO & AI Discovery', 'Answer Engine Reel'], ['61t2fzGXd4U', 'Technical & Local SEO', 'Organic Growth Reel'], ['_oNt4w8W_oI', 'Paid Social & Attribution', 'Performance Marketing Reel']] as $i => $v)
            $ins->execute([$v[0], $v[1], $v[2], $i + 1, date('Y-m-d H:i:s')]);
    }
    $db->prepare('REPLACE INTO settings (k, v) VALUES (?, ?)')->execute(['seed_videos_v1', '1']);
}
// Accepts a YouTube Shorts / watch / youtu.be / embed link, or a bare 11-character video ID.
function youtube_id($input) {
    $in = trim((string)$input); if ($in === '') return '';
    if (preg_match('~^[A-Za-z0-9_-]{11}$~', $in)) return $in;
    if (!preg_match('~^https?://~i', $in)) $in = 'https://' . $in;
    $p = parse_url($in); if (!$p || empty($p['host'])) return '';
    $host = preg_replace('~^(www|m|music)\.~', '', strtolower($p['host'])); $path = $p['path'] ?? ''; $id = '';
    if ($host === 'youtu.be') { if (preg_match('~^/([A-Za-z0-9_-]{11})~', $path, $m)) $id = $m[1]; }
    elseif ($host === 'youtube.com' || $host === 'youtube-nocookie.com') {
        if (preg_match('~^/(shorts|embed|live|v)/([A-Za-z0-9_-]{11})~', $path, $m)) $id = $m[2];
        elseif (rtrim($path, '/') === '/watch') { parse_str($p['query'] ?? '', $qs); $id = (string)($qs['v'] ?? ''); }
    }
    return preg_match('~^[A-Za-z0-9_-]{11}$~', $id) ? $id : '';
}
function active_videos() { return q('SELECT * FROM videos WHERE is_active=1 ORDER BY sort_order, id LIMIT 8')->fetchAll(); }
