<?php
// Editable site pages and contact messages.
const RESERVED_SLUGS = ['admin', 'blog', 'case-studies', 'assets', 'sitemap', 'index'];
function seed_pages(PDO $db) {
    $id = config() ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY';
    $cs = config() ? ' DEFAULT CHARSET=utf8mb4' : '';
    $db->exec("CREATE TABLE IF NOT EXISTS pages (id $id, slug VARCHAR(191) UNIQUE, title VARCHAR(255), intro TEXT, body MEDIUMTEXT, seo_title VARCHAR(255), meta_description TEXT, status VARCHAR(20), in_menu INT, in_footer INT, sort_order INT, updated_at VARCHAR(16))$cs");
    $db->exec("CREATE TABLE IF NOT EXISTS messages (id $id, name VARCHAR(120), email VARCHAR(190), subject VARCHAR(190), message TEXT, ip VARCHAR(64), created_at VARCHAR(19))$cs");
    $db->exec("CREATE TABLE IF NOT EXISTS contact_guard (id $id, kind VARCHAR(16) NOT NULL, k_hash VARCHAR(64) NOT NULL, created_at INT NOT NULL)$cs");
    try { $db->exec("CREATE INDEX idx_cg_lookup ON contact_guard (kind, k_hash, created_at)"); } catch (Throwable $e) { /* index exists */ }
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
    if ((int)$db->query("SELECT COUNT(*) FROM settings WHERE k='mig_siam_email_v1'")->fetchColumn()) return;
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
