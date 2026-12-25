<?php
@ini_set('display_errors', '0');
if (function_exists('header_remove')) { @header_remove('X-Powered-By'); }
const SITE = 'https://averpeak.com';
date_default_timezone_set('Asia/Dhaka');

function config() { static $c; if ($c === null) $c = is_file(__DIR__ . '/data/config.php') ? require __DIR__ . '/data/config.php' : []; return $c; }

require_once __DIR__ . '/pages.php';
require_once __DIR__ . '/seed.php';
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/schema_templates.php';
require_once __DIR__ . '/admin-media.php';
require_once __DIR__ . '/discovery.php';
require_once __DIR__ . '/maintenance.php';

function db() {
    static $db;
    if ($db) return $db;
    $c = config();
    $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
    if ($c) {
        try { $db = new PDO('mysql:host=' . $c['db_host'] . ';dbname=' . $c['db_name'] . ';charset=utf8mb4', $c['db_user'], $c['db_pass'], $opts); }
        catch (PDOException $e) { http_response_code(503); exit('Database connection failed. Check blog/data/config.php.'); }
        $db->exec('CREATE TABLE IF NOT EXISTS posts (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(255), slug VARCHAR(191) UNIQUE, excerpt TEXT, body MEDIUMTEXT, seo_title VARCHAR(255), meta_description TEXT, keyword VARCHAR(255), category VARCHAR(191), tags TEXT, old_slugs TEXT, canonical TEXT, image TEXT, image_alt TEXT, author VARCHAR(191), noindex TINYINT, featured TINYINT DEFAULT 0, status VARCHAR(20), published_at VARCHAR(16), updated_at VARCHAR(16)) DEFAULT CHARSET=utf8mb4');
        $db->exec('CREATE TABLE IF NOT EXISTS settings (k VARCHAR(64) PRIMARY KEY, v MEDIUMTEXT) DEFAULT CHARSET=utf8mb4');
        $db->exec('CREATE TABLE IF NOT EXISTS case_study_categories (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, slug VARCHAR(120) UNIQUE NOT NULL, description TEXT, display_order INT DEFAULT 0, is_active TINYINT DEFAULT 1) DEFAULT CHARSET=utf8mb4');
        $db->exec('CREATE TABLE IF NOT EXISTS case_studies (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(255) NOT NULL, slug VARCHAR(191) UNIQUE NOT NULL, summary TEXT, category_id INT NULL, lead_specialist VARCHAR(32) NOT NULL DEFAULT "ahsan", collaborators VARCHAR(255), industry VARCHAR(120), duration VARCHAR(120), project_date VARCHAR(120), services VARCHAR(255), hero_image TEXT, hero_image_alt VARCHAR(255), card_image TEXT, card_image_alt VARCHAR(255), metrics_json MEDIUMTEXT, challenge MEDIUMTEXT, objectives MEDIUMTEXT, strategy MEDIUMTEXT, implementation MEDIUMTEXT, results MEDIUMTEXT, takeaways MEDIUMTEXT, content_blocks_json MEDIUMTEXT, related_case_study_ids VARCHAR(255), related_post_ids VARCHAR(255), seo_title VARCHAR(255), meta_description TEXT, og_image TEXT, canonical_url TEXT, noindex TINYINT DEFAULT 0, is_featured TINYINT DEFAULT 0, is_homepage_featured TINYINT DEFAULT 0, display_order INT DEFAULT 0, status VARCHAR(20) NOT NULL DEFAULT "draft", old_slugs TEXT, published_at VARCHAR(16), updated_at VARCHAR(16), created_by VARCHAR(120), updated_by VARCHAR(120)) DEFAULT CHARSET=utf8mb4');
        $db->exec('CREATE TABLE IF NOT EXISTS admin_audit_log (id INT AUTO_INCREMENT PRIMARY KEY, action VARCHAR(64) NOT NULL, entity_type VARCHAR(64) NOT NULL, entity_id INT NULL, detail TEXT, actor VARCHAR(120), created_at VARCHAR(19) NOT NULL) DEFAULT CHARSET=utf8mb4');
        $db->exec('CREATE TABLE IF NOT EXISTS admin_users (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL DEFAULT "", email VARCHAR(190) UNIQUE NOT NULL, password_hash VARCHAR(255) NOT NULL, role VARCHAR(32) NOT NULL DEFAULT "member", totp_secret VARCHAR(64) NOT NULL DEFAULT "", totp_enabled TINYINT DEFAULT 0, last_totp_step BIGINT DEFAULT 0, backup_codes_json TEXT, is_active TINYINT DEFAULT 1, created_at VARCHAR(19) NOT NULL DEFAULT "", last_login_at VARCHAR(19) NOT NULL DEFAULT "") DEFAULT CHARSET=utf8mb4');
        $db->exec('CREATE TABLE IF NOT EXISTS admin_invites (id INT AUTO_INCREMENT PRIMARY KEY, token_hash VARCHAR(64) UNIQUE NOT NULL, email VARCHAR(190) NOT NULL DEFAULT "", label VARCHAR(120) NOT NULL DEFAULT "", created_by INT NULL, expires_at VARCHAR(19) NOT NULL, used_at VARCHAR(19) NOT NULL DEFAULT "", used_by INT NULL, created_at VARCHAR(19) NOT NULL) DEFAULT CHARSET=utf8mb4');
    } else {
        $db = new PDO('sqlite:' . __DIR__ . '/data/blog.sqlite', null, null, $opts);
        $db->exec("CREATE TABLE IF NOT EXISTS posts (id INTEGER PRIMARY KEY, title TEXT, slug TEXT UNIQUE, excerpt TEXT, body TEXT, seo_title TEXT, meta_description TEXT, keyword TEXT, category TEXT, tags TEXT, old_slugs TEXT, canonical TEXT, image TEXT, image_alt TEXT, author TEXT, noindex INTEGER, status TEXT, published_at TEXT, updated_at TEXT)");
        $db->exec("CREATE TABLE IF NOT EXISTS settings (k TEXT PRIMARY KEY, v TEXT)");
        if (!in_array('featured', array_column($db->query('PRAGMA table_info(posts)')->fetchAll(), 'name'))) $db->exec('ALTER TABLE posts ADD COLUMN featured INTEGER DEFAULT 0');
        $db->exec("CREATE TABLE IF NOT EXISTS case_study_categories (id INTEGER PRIMARY KEY, name TEXT NOT NULL, slug TEXT UNIQUE NOT NULL, description TEXT, display_order INTEGER DEFAULT 0, is_active INTEGER DEFAULT 1)");
        $db->exec("CREATE TABLE IF NOT EXISTS case_studies (id INTEGER PRIMARY KEY, title TEXT NOT NULL, slug TEXT UNIQUE NOT NULL, summary TEXT, category_id INTEGER, lead_specialist TEXT NOT NULL DEFAULT 'ahsan', collaborators TEXT, industry TEXT, duration TEXT, project_date TEXT, services TEXT, hero_image TEXT, hero_image_alt TEXT, card_image TEXT, card_image_alt TEXT, metrics_json TEXT, challenge TEXT, objectives TEXT, strategy TEXT, implementation TEXT, results TEXT, takeaways TEXT, content_blocks_json TEXT, related_case_study_ids TEXT, related_post_ids TEXT, seo_title TEXT, meta_description TEXT, og_image TEXT, canonical_url TEXT, noindex INTEGER DEFAULT 0, is_featured INTEGER DEFAULT 0, is_homepage_featured INTEGER DEFAULT 0, display_order INTEGER DEFAULT 0, status TEXT NOT NULL DEFAULT 'draft', old_slugs TEXT, published_at TEXT, updated_at TEXT, created_by TEXT, updated_by TEXT)");
        $db->exec("CREATE TABLE IF NOT EXISTS admin_audit_log (id INTEGER PRIMARY KEY, action TEXT NOT NULL, entity_type TEXT NOT NULL, entity_id INTEGER, detail TEXT, actor TEXT, created_at TEXT NOT NULL)");
        $db->exec("CREATE TABLE IF NOT EXISTS admin_users (id INTEGER PRIMARY KEY, name TEXT NOT NULL DEFAULT '', email TEXT UNIQUE NOT NULL, password_hash TEXT NOT NULL, role TEXT NOT NULL DEFAULT 'member', totp_secret TEXT NOT NULL DEFAULT '', totp_enabled INTEGER DEFAULT 0, last_totp_step INTEGER DEFAULT 0, backup_codes_json TEXT, is_active INTEGER DEFAULT 1, created_at TEXT NOT NULL DEFAULT '', last_login_at TEXT NOT NULL DEFAULT '')");
        $db->exec("CREATE TABLE IF NOT EXISTS admin_invites (id INTEGER PRIMARY KEY, token_hash TEXT UNIQUE NOT NULL, email TEXT NOT NULL DEFAULT '', label TEXT NOT NULL DEFAULT '', created_by INTEGER, expires_at TEXT NOT NULL, used_at TEXT NOT NULL DEFAULT '', used_by INTEGER, created_at TEXT NOT NULL)");
    }
    seed_case_study_categories($db);
    seed_pages($db);
    seed_averpeak_content($db);
    run_migrations($db);
    ensure_videos($db);
    return $db;
}

function seed_case_study_categories(PDO $db) {
    if ((int)$db->query('SELECT COUNT(*) FROM case_study_categories')->fetchColumn() > 0) return;
    $defaults = [
        ['SEO', 'seo', 'Organic search strategy and full-funnel growth.', 1],
        ['Technical SEO', 'technical-seo', 'Crawlability, indexing, site architecture and Core Web Vitals.', 2],
        ['AEO', 'aeo', 'Answer Engine Optimization for featured snippets and AI answers.', 3],
        ['GEO', 'geo', 'Generative Engine Optimization for AI search visibility and citations.', 4],
        ['Meta Ads', 'meta-ads', 'Paid social acquisition, creative testing and conversion scaling.', 5],
        ['Local SEO', 'local-seo', 'Local pack rankings, Google Business Profile and multi-location growth.', 6],
        ['Content SEO', 'content-seo', 'Topical authority, editorial strategy and search-led content.', 7],
    ];
    $st = $db->prepare('INSERT INTO case_study_categories (name, slug, description, display_order, is_active) VALUES (?,?,?,?,1)');
    foreach ($defaults as $row) $st->execute($row);
}

function q($sql, $args = []) { $s = db()->prepare($sql); $s->execute($args); return $s; }
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function live() { return q("SELECT * FROM posts WHERE status='published' AND published_at<=? ORDER BY published_at DESC", [date('Y-m-d H:i')])->fetchAll(); }

function cfg($k) {
    $d = [
        'contact_email' => 'hello@averpeak.com',
        'contact_phone' => '+880 1643-644550 / +880 1701-336464',
        'contact_location' => 'Dhaka & Satkhira, Bangladesh (Working Globally)',
        'banner_title' => 'SEO & digital marketing insights',
        'banner_text' => 'Practical guides to help your business get found.',
        'author_name' => 'Siam',
        'author_job' => 'SEO · AEO · GEO',
        'author_url' => 'https://siamsamin.com/',
        'author_expertise' => 'SEO, AEO, GEO',
    ];
    $v = q('SELECT v FROM settings WHERE k=?', [$k])->fetchColumn();
    if ($v !== false && $v !== '' && $k === 'contact_phone' && strpos($v, '1751-946662') !== false) {
        $v = str_replace('+880 1751-946662', '+880 1701-336464', $v);
    }
    return $v === false || $v === '' ? ($d[$k] ?? '') : $v;
}

function absolute($u) { return strpos((string)$u, '/') === 0 ? SITE . $u : (string)$u; }
function safe_url($u) {
    $u = trim((string)preg_replace('~[\x00-\x1F\x7F]+~', '', (string)$u));
    if ($u === '' || strpos($u, '//') === 0) return '';
    if (preg_match('~^(https?://[^/\s]+|/(?!/)|#|mailto:|tel:)~i', $u)) return $u;
    return '';
}
function safe_media_url($u) {
    $u = trim((string)preg_replace('~[\x00-\x1F\x7F]+~', '', (string)$u));
    if ($u === '' || strpos($u, '//') === 0) return '';
    if (preg_match('~^(https?://[^/\s]+|/(?!/))~i', $u)) return $u;
    return '';
}
function minutes($text) { return max(1, (int)ceil(count(preg_split('~\s+~u', trim(strip_tags((string)$text)), -1, PREG_SPLIT_NO_EMPTY)) / 200)); }

function img($src, $alt, $extra = 'loading="lazy"') {
    $src = safe_media_url($src);
    if ($src === '') return '';
    $size = strpos($src, '..') === false && preg_match('~^/(blog/uploads|assets/img)/[\w./-]+$~', $src) && is_file(__DIR__ . '/..' . $src) ? @getimagesize(__DIR__ . '/..' . $src) : false;
    return '<img src="' . h($src) . '" alt="' . h($alt) . '" ' . ($size ? $size[3] . ' ' : '') . $extra . '>';
}

function make_slug($text) {
    $words = preg_split('~[^a-z0-9]+~', strtolower(str_replace(["'", "’"], '', (string)$text)), -1, PREG_SPLIT_NO_EMPTY);
    $words = array_diff($words, ['a', 'an', 'the', 'of', 'to', 'in', 'on', 'for', 'and', 'or', 'is', 'are', 'your', 'with']);
    return rtrim(substr(implode('-', $words), 0, 60), '-');
}

function clean($html) {
    $allow = array_flip(explode(' ', 'p br h2 h3 h4 h5 h6 strong b em i u s sub sup a ul ol li blockquote pre code hr img figure figcaption table thead tbody tfoot tr th td caption colgroup col span div iframe video source'));
    $attrs = array_flip(explode(' ', 'href src alt title width height class style target rel colspan rowspan id controls allowfullscreen'));
    $d = new DOMDocument();
    $prevUseErr = libxml_use_internal_errors(true);
    @$d->loadHTML('<?xml encoding="utf-8"?><div id="root">' . (string)$html . '</div>');
    libxml_clear_errors();
    libxml_use_internal_errors($prevUseErr);
    foreach (iterator_to_array($d->getElementsByTagName('*')) as $el) {
        $tag = $el->nodeName;
        if ($tag === 'html' || $tag === 'body' || $el->getAttribute('id') === 'root' || !$el->parentNode) continue;
        if (in_array($tag, ['script', 'style', 'object', 'embed', 'form'], true)) { $el->parentNode->removeChild($el); continue; }
        if (!isset($allow[$tag])) { while ($el->firstChild) $el->parentNode->insertBefore($el->firstChild, $el); $el->parentNode->removeChild($el); continue; }
        foreach (iterator_to_array($el->attributes) as $a) {
            if (!isset($attrs[$a->name])) {
                $el->removeAttribute($a->name);
            } elseif ($a->name === 'src' && safe_media_url($a->value) === '') {
                $el->removeAttribute($a->name);
            } elseif ($a->name === 'href' && safe_url($a->value) === '') {
                $el->removeAttribute($a->name);
            } elseif ($a->name === 'style' && preg_match('~(url\s*\(|expression\s*\(|behavior\s*:|-moz-binding|@import|javascript:|vbscript:)~i', $a->value)) {
                $el->removeAttribute($a->name);
            }
        }
        if ($tag === 'iframe' && !preg_match('~^https://(www\.)?(youtube(-nocookie)?\.com/embed/|player\.vimeo\.com/|loom\.com/embed/)~', $el->getAttribute('src'))) $el->parentNode->removeChild($el);
        elseif ($tag === 'img') $el->setAttribute('loading', 'lazy');
        elseif ($tag === 'a' && $el->getAttribute('target') === '_blank') $el->setAttribute('rel', 'noopener noreferrer');
    }
    $out = '';
    $root = $d->getElementsByTagName('div')->item(0);
    if ($root) foreach ($root->childNodes as $n) $out .= $d->saveHTML($n);
    return $out;
}

function render($text) {
    if (preg_match('~^\s*<~', (string)$text)) return clean($text);
    $inline = function ($s) {
        $s = h($s);
        $url = '((?:https?://|/)[^\s)]+)';
        $s = preg_replace_callback("~!\[([^\]]*)\]\($url\)~", function ($m) { return img(htmlspecialchars_decode($m[2], ENT_QUOTES), htmlspecialchars_decode($m[1], ENT_QUOTES)); }, $s);
        $s = preg_replace("~\[([^\]]+)\]\($url\)~", '<a href="$2">$1</a>', $s);
        return preg_replace('~\*\*(.+?)\*\*~', '<strong>$1</strong>', $s);
    };
    $out = '';
    foreach (preg_split('~\n\s*\n~', trim(str_replace("\r", '', (string)$text))) as $b) {
        if ($b === '') continue;
        if (preg_match('~^(##|###) (.+)$~', $b, $m)) { $n = strlen($m[1]); $out .= "<h$n>" . $inline($m[2]) . "</h$n>"; }
        elseif (strpos($b, '- ') === 0) { $out .= '<ul>'; foreach (explode("\n", $b) as $l) $out .= '<li>' . $inline(preg_replace('~^- ~', '', $l)) . '</li>'; $out .= '</ul>'; }
        else $out .= '<p>' . nl2br($inline($b)) . '</p>';
    }
    return $out;
}

const GTM_ID = 'GTM-KJDKQ2RW';
// Google Tag Manager with Consent Mode: analytics stays off until the visitor accepts.
function analytics_head() {
    if (defined('NO_ANALYTICS') || !GTM_ID) return '';
    return '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}'
        . "gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'denied',functionality_storage:'granted',security_storage:'granted',wait_for_update:500});"
        . "try{if(localStorage.getItem('cookie-consent')==='granted')gtag('consent','update',{analytics_storage:'granted'});}catch(e){}</script>"
        . "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','" . GTM_ID . "');</script>";
}
function analytics_body() {
    if (defined('NO_ANALYTICS') || !GTM_ID) return '';
    return '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . GTM_ID . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>';
}
// Main header navigation. Used by every page and by the "Page not found" page.
// Everything here is read from the database, so counts and results update when something is published.
function nav_mega_data() {
    static $d = null; if ($d !== null) return $d;
    try { $cs = q("SELECT s.id, s.title, s.slug, s.lead_specialist, s.card_image, s.card_image_alt, s.hero_image, s.hero_image_alt, s.metrics_json, c.slug AS cat, c.name AS cat_name, c.display_order FROM case_studies s LEFT JOIN case_study_categories c ON c.id=s.category_id AND c.is_active=1 WHERE s.status='published' AND s.published_at<=? ORDER BY s.published_at DESC", [date('Y-m-d H:i')])->fetchAll(); } catch (Throwable $e) { $cs = []; }
    $cats = []; $spec = ['ahsan' => 0, 'siam' => 0];
    foreach ($cs as $s) {
        $spec[$s['lead_specialist'] === 'siam' ? 'siam' : 'ahsan']++;
        if (!$s['cat']) continue;
        if (!isset($cats[$s['cat']])) $cats[$s['cat']] = ['slug' => $s['cat'], 'name' => $s['cat_name'], 'order' => (int)$s['display_order'], 'n' => 0];
        $cats[$s['cat']]['n']++;
    }
    uasort($cats, function ($a, $b) { return [$a['order'], $a['name']] <=> [$b['order'], $b['name']]; });
    $posts = live(); $topics = array_count_values(array_filter(array_column($posts, 'category'))); arsort($topics);
    return $d = ['cs' => $cs, 'cats' => $cats, 'spec' => $spec, 'posts' => $posts, 'topics' => array_slice($topics, 0, 5, true)];
}
// Newest published case study with a headline figure that matches, else the newest one of any kind.
function nav_proof($match = null) {
    $any = null;
    foreach (nav_mega_data()['cs'] as $s) {
        if (!($m = cs_metrics($s))) continue;
        $card = array_values(array_filter($m, function ($x) { return $x['show_on_card']; }));
        $p = ['metric' => $card[0] ?? $m[0], 'title' => $s['title'], 'slug' => $s['slug']];
        if (!$match || $match($s)) return $p;
        $any = $any ?: $p;
    }
    return $any;
}
// Admin > Mega menu. The values below only fill the form until it is saved for the first time.
function nav_config() {
    static $c = null; if ($c !== null) return $c;
    $def = [
        'menus' => ['services' => ['Services', 'Our Services', 'Digital Growth Services', 'Complete SEO, AEO and marketing solutions to grow your business sustainably.'],
            'cases' => ['Case Studies', 'Our Work', 'Results by Service', 'Published work, grouped by what we did.'],
            'blog' => ['Blog', 'From the Blog', 'Guides and Answers', 'Practical reading before you start.'],
            'about' => ['About', 'Who We Are', 'The People Behind the Work', 'Meet the specialists you will work with.']],
        'order' => ['services' => 1, 'cases' => 2, 'blog' => 3, 'about' => 4], 'hidden' => [], 'featured' => [],
        'steps' => [['Discovery call', 'Goals, current health and what success looks like'], ['Audit and research', 'Crawl, keyword gaps, AI visibility and tracking'], ['Strategy and roadmap', 'Priorities ordered by effort and impact'], ['Execution', 'Fixes, content and ad testing'], ['Report and scale', 'Monthly reporting, then adjust']],
        'services' => [
            ['title' => 'SEO, AEO & GEO', 'desc' => 'Search and AI visibility', 'url' => '/services#seo', 'icon' => 'search'],
            ['title' => 'Meta Ads', 'desc' => 'Paid growth and attribution', 'url' => '/services#meta', 'icon' => 'chart'],
            ['title' => 'Technical SEO', 'desc' => 'Crawlability and performance', 'url' => '/services#technical', 'icon' => 'code'],
            ['title' => 'Consulting', 'desc' => 'Strategy and growth roadmap', 'url' => '/services#pricing', 'icon' => 'people']],
        'links' => [['Pricing', '/services#pricing'], ['Ways to work', '/services']],
        'strip' => ['A full-stack growth partner for modern brands.', 'Learn about our approach', '/about'],
    ];
    $saved = json_decode((string)q('SELECT v FROM settings WHERE k=?', ['mega_menu'])->fetchColumn(), true);
    $c = array_replace($def, is_array($saved) ? $saved : []);
    // Only menus that exist now, even if an older save named others.
    $c['menus'] = array_intersect_key(array_replace($def['menus'], (array)$c['menus']), $def['menus']);
    $c['order'] = array_replace($def['order'], array_intersect_key((array)$c['order'], $def['order']));
    return $c;
}
function nav_icon($k) {
    $p = ['search' => 'M11 4a7 7 0 100 14 7 7 0 000-14zM20 20l-4-4', 'chart' => 'M5 20v-6M12 20V9M19 20V4', 'code' => 'M8 7l-5 5 5 5M16 7l5 5-5 5M14 5l-4 14', 'people' => 'M12 5a3 3 0 100 6 3 3 0 000-6zM6 20c0-4 2.5-6 6-6s6 2 6 6M4 9v3M20 9v3', 'page' => 'M7 4h7l4 4v12H7zM10 13h5M10 17h5', 'question' => 'M9 9a3 3 0 115 2c-1 1-2 1.500-2 3M12 18h0', 'spark' => 'M12 4l2 6 6 2-6 2-2 6-2-6-6-2 6-2z', 'pin' => 'M12 21s-6-6-6-11a6 6 0 0112 0c0 5-6 11-6 11zM12 8a2 2 0 100 4 2 2 0 000-4z', 'target' => 'M12 4a8 8 0 100 16 8 8 0 000-16zM12 9a3 3 0 100 6 3 3 0 000-6z'];
    return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . ($p[$k] ?? $p['page']) . '"/></svg>';
}
// A resized copy for menu images, made once and cached in uploads. Falls back to the original.
function nav_thumb($src, $width = 480) {
    $path = (string)parse_url((string)$src, PHP_URL_PATH);
    if (!function_exists('imagewebp') || !preg_match('~^/(assets/img|blog/uploads)/[^?#]+\.(jpe?g|png|webp)$~i', $path) || strpos($path, '..') !== false) return $src;
    $file = dirname(__DIR__) . $path;
    if (!is_file($file)) return $src;
    $name = 'thumbs/' . md5($path . filemtime($file) . $width) . '.webp';
    $out = __DIR__ . '/uploads/' . $name;
    if (!is_file($out)) {
        $size = @getimagesize($file);
        // Skip small images, and very large ones that could exhaust memory.
        if (!$size || $size[0] <= $width || $size[0] * $size[1] > 12000000) return $src;
        if (!is_dir(dirname($out)) && !@mkdir(dirname($out), 0755, true)) return $src;
        $im = @imagecreatefromstring((string)file_get_contents($file));
        $small = $im ? imagescale($im, $width) : false;
        if (!$small || !@imagewebp($small, $out, 80)) return $src;
    }
    return '/blog/uploads/' . $name;
}
// One dark result card. $attr lets the Case Studies menu swap cards by category.
function nav_case_card($s, $badge, $attr = '') {
    $m = cs_metrics($s); $card = array_values(array_filter($m, function ($x) { return $x['show_on_card']; })); $m = $card[0] ?? ($m[0] ?? null);
    $img = $s['card_image'] ?: $s['hero_image'];
    return '<a class="mega-feat" href="/case-studies/' . h($s['slug']) . '"' . $attr . '>' . ($img ? '<img src="' . h(nav_thumb($img, 720)) . '" alt="" loading="lazy">' : '')
        . '<span class="mega-badge">' . h($badge) . '</span>' . ($m ? '<strong>' . h($m['value']) . '</strong><em>' . h($m['label']) . '</em>' : '')
        . '<span>' . h($s['title']) . '</span><u>View case study</u></a>';
}
// The case study picked in admin for this menu, else the newest published one.
function nav_featured_row($key) {
    $list = nav_mega_data()['cs']; if (!$list) return null;
    $want = (int)(nav_config()['featured'][$key] ?? 0);
    foreach ($list as $x) if ((int)$x['id'] === $want) return $x;
    return $list[0];
}
// One card per category, the featured study's category showing first.
function nav_case_cards() {
    $feat = nav_featured_row('cases'); if (!$feat) return '';
    $d = nav_mega_data(); $o = '';
    if (!isset($d['cats'][$feat['cat']])) $o .= nav_case_card($feat, 'Featured case study', ' data-proof-panel="featured"');
    foreach ($d['cats'] as $slug => $c) {
        $on = (string)$feat['cat'] === (string)$slug;
        $pick = $on ? $feat : null;
        foreach ($d['cs'] as $x) { if ($pick) break; if ($x['cat'] === $slug) $pick = $x; }
        $o .= nav_case_card($pick, $on ? 'Featured case study' : $c['name'] . ' case study', ' data-proof-panel="' . h($slug) . '"' . ($on ? '' : ' hidden'));
    }
    return $o;
}
// The newest headline figure published in a category.
function nav_cat_metric($slug) {
    $feat = nav_featured_row('cases');
    foreach (array_merge($feat ? [$feat] : [], nav_mega_data()['cs']) as $s) {
        if ($s['cat'] !== $slug || !($m = cs_metrics($s))) continue;
        $card = array_values(array_filter($m, function ($x) { return $x['show_on_card']; }));
        return $card[0] ?? $m[0];
    }
    return null;
}
function nav_steps() {
    $o = '<div class="mega-how"><p>How we work</p><ol>';
    foreach (nav_config()['steps'] as $t) $o .= '<li><strong>' . h($t[0]) . '</strong><small>' . h($t[1]) . '</small></li>';
    return $o . '</ol><a href="/contact">Start with a discovery call</a></div>';
}
// The post picked in admin, else one marked featured, else the newest.
function nav_blog_feature() {
    $posts = nav_mega_data()['posts']; if (!$posts) return '';
    $want = (int)(nav_config()['featured']['blog'] ?? 0); $f = null;
    foreach ($posts as $p) if ((int)$p['id'] === $want) $f = $p;
    if (!$f) foreach ($posts as $p) if (!empty($p['featured'])) { $f = $p; break; }
    $f = $f ?: $posts[0];
    $o = '<a class="mega-post" href="/blog/' . h($f['slug']) . '">' . (!empty($f['image']) ? '<img src="' . h(nav_thumb($f['image'], 720)) . '" alt="" loading="lazy">' : '') . '<small>Featured post</small><strong>' . h($f['title']) . '</strong></a><p>Latest</p>';
    foreach (array_slice(array_values(array_filter($posts, function ($p) use ($f) { return $p['id'] !== $f['id']; })), 0, 3) as $p) $o .= '<a class="mega-latest" href="/blog/' . h($p['slug']) . '">' . h($p['title']) . '</a>';
    return $o;
}
function nav_profiles($people, $counts) {
    $o = '<div class="mega-people">';
    foreach ($people as $k => $a) {
        $o .= '<a class="mega-person" href="' . h($a['page']) . '">' . ($a['photo'] !== '' ? '<img src="' . h(nav_thumb($a['photo'], 240)) . '" alt="" loading="lazy">' : '<i aria-hidden="true">' . h(substr($a['name'], 0, 1)) . '</i>')
            . '<span><strong>' . h($a['name']) . '</strong><small>' . h($a['job']) . '</small>' . ($a['bio'] !== '' ? '<em>' . h($a['bio']) . '</em>' : '') . '<b>' . (int)$counts[$k] . ' case studies</b></span></a>';
    }
    return $o . '</div>';
}
// Blog topics as picture tiles: each takes the image of its newest post. The last tile is the FAQ.
function nav_topic_tiles() {
    $d = nav_mega_data(); $o = '<div class="mega-tiles">';
    foreach (array_slice($d['topics'], 0, 5, true) as $name => $n) {
        $img = '';
        foreach ($d['posts'] as $p) if ($p['category'] === (string)$name && !empty($p['image'])) { $img = $p['image']; break; }
        $o .= '<a class="mega-tile" href="/blog/?category=' . urlencode($name) . '">' . ($img !== '' ? '<img src="' . h(nav_thumb($img)) . '" alt="" loading="lazy">' : '') . '<strong>' . h($name) . '</strong><small>' . (int)$n . ($n == 1 ? ' post' : ' posts') . '</small></a>';
    }
    return $o . '<a class="mega-tile mega-tile--faq" href="/faq"><strong>Have a question?</strong><small>Read the FAQ</small></a></div>';
}
// One layout for every menu. A card is [href, title, note, count, icon].
function nav_menu($key, $current, $cards, $links, $all, $aside = '', $body = null) {
    $cfg = nav_config(); list($label, , $head, $intro) = $cfg['menus'][$key];
    $o = '<details class="nav-drop nav-mega"><summary' . ($current ? ' aria-current="page"' : '') . '><span>' . h($label) . '</span><svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.8" d="M4 6l4 4 4-4"/></svg></summary><div class="nav-mega-panel">'
        . '<div class="mega-main' . ($aside === '' ? ' mega-main--wide' : '') . '"><p class="mega-head">' . h($head) . '</p><p class="mega-intro">' . h($intro) . '</p>' . ($body ?? '') . '<div class="mega-cards">';
    foreach ($cards as $c) {
        $result = isset($c[5]);
        $on = $result && (string)(nav_featured_row('cases')['cat'] ?? '') === $c[5];
        $o .= '<a class="mega-card' . ($result ? ' mega-result' . ($on ? ' is-on' : '') : '') . '" href="' . h($c[0]) . '"' . ($result ? ' data-proof="' . h($c[5]) . '"' : '') . '><i>' . nav_icon($c[4]) . '</i><span><strong>' . h($c[1]) . '</strong>' . ($c[2] !== '' ? '<small>' . h($c[2]) . '</small>' : '') . '</span>'
            . ($c[3] === null ? '' : '<b>' . (int)$c[3] . '<span class="sr-only"> case studies</span></b>')
            . (!empty($c[6]) ? '<span class="mega-figure"><em>' . h($c[6]['value']) . '</em> ' . h($c[6]['label']) . '</span>' : '') . '</a>';
    }
    $o .= '</div><div class="mega-links">';
    foreach ($links as $l) if ($l[1] !== $all[1]) $o .= '<a' . (isset($l[2]) ? ' class="mega-by"' : '') . ' href="' . h($l[1]) . '">' . (!empty($l[2]) ? '<img src="' . h(nav_thumb($l[2], 96)) . '" alt="" loading="lazy">' : '') . h($l[0]) . '</a>';
    $o .= '<a class="mega-all" href="' . h($all[1]) . '">' . h($all[0]) . '</a></div></div>' . ($aside === '' ? '' : '<div class="mega-aside">' . $aside . '</div>');
    list($line, $cta, $url) = $cfg['strip'];
    $strip = $url === $all[1] ? '' : '<div class="mega-strip"><span>' . h($line) . '</span><a href="' . h($url) . '">' . h($cta) . '</a></div>';
    return $o . $strip . '</div></details>';
}
function site_main_nav($active, $ahsanNav, $siamNav, $extraNav) {
    $d = nav_mega_data(); $cfg = nav_config();
    $total = count($d['cs']); $postCount = count($d['posts']);
    $services = []; foreach ($cfg['services'] as $s) if (empty($s['hidden'])) $services[] = [$s['url'], $s['title'], $s['desc'], null, $s['icon']];
    $cases = []; foreach ($d['cats'] as $c) $cases[] = ['/case-studies/?category=' . urlencode($c['slug']), $c['name'], '', $c['n'], ['seo' => 'search', 'technical-seo' => 'code', 'aeo' => 'question', 'geo' => 'spark', 'meta-ads' => 'target', 'local-seo' => 'pin'][$c['slug']] ?? 'chart', $c['slug'], nav_cat_metric($c['slug'])];
    $specs = [[$ahsanNav['name'] . ' (' . $d['spec']['ahsan'] . ')', '/case-studies/?specialist=ahsan', $ahsanNav['photo']], [$siamNav['name'] . ' (' . $d['spec']['siam'] . ')', '/case-studies/?specialist=siam', $siamNav['photo']]];
    $more = []; $extraOn = false;
    foreach ($extraNav as $n) { $more[] = [$n['title'], '/' . $n['slug']]; if ($active === $n['slug']) $extraOn = true; }
    $people = ['ahsan' => $ahsanNav, 'siam' => $siamNav];
    $menus = [
        'services' => function () use ($active, $services, $cfg) { return nav_menu('services', $active === 'services', $services, $cfg['links'], ['All services', '/services'], nav_steps()); },
        'cases' => function () use ($active, $cases, $specs, $total) { return nav_menu('cases', $active === 'case-studies', $cases, $specs, ['All case studies (' . $total . ')', '/case-studies/'], nav_case_cards()); },
        'blog' => function () use ($active, $extraOn, $more, $postCount) { return nav_menu('blog', in_array($active, ['blog', 'faq'], true) || $extraOn, [], $more, ['All ' . $postCount . ' posts', '/blog/'], nav_blog_feature(), nav_topic_tiles()); },
        'about' => function () use ($active, $people, $d) { return nav_menu('about', $active === 'about' || $active === 'author', [], [['Contact', '/contact']], ['About Averpeak', '/about'], '', nav_profiles($people, $d['spec'])); },
    ];
    $order = $cfg['order']; asort($order);
    $o = '<nav class="main-nav" aria-label="Main">';
    foreach (array_keys($order) as $k) if (isset($menus[$k]) && !in_array($k, $cfg['hidden'], true)) $o .= $menus[$k]();
    return $o . '<a href="/contact"' . ($active === 'contact' ? ' aria-current="page"' : '') . '>Contact</a></nav>';
}
// Mobile: the same four groups as expandable sections.
function site_mobile_groups($ahsanNav, $siamNav, $extraNav) {
    $d = nav_mega_data();
    $cases = [['/case-studies/', 'All case studies', count($d['cs'])]];
    foreach ($d['cats'] as $c) $cases[] = ['/case-studies/?category=' . urlencode($c['slug']), $c['name'], $c['n']];
    foreach (['ahsan' => $ahsanNav, 'siam' => $siamNav] as $k => $a) $cases[] = ['/case-studies/?specialist=' . $k, 'By ' . $a['name'], $d['spec'][$k]];
    $res = [['/blog/', 'All posts', count($d['posts'])], ['/faq', 'FAQ']];
    foreach ($extraNav as $n) $res[] = ['/' . $n['slug'], $n['title']];
    $cfg = nav_config(); $svc = [['/services', 'All services']];
    foreach ($cfg['services'] as $s) if (empty($s['hidden'])) $svc[] = [$s['url'], $s['title']];
    $groups = ['services' => $svc, 'cases' => $cases, 'blog' => $res,
        'about' => [['/about', 'About Averpeak'], [$ahsanNav['page'], $ahsanNav['name']], [$siamNav['page'], $siamNav['name']]]];
    $order = $cfg['order']; asort($order); $o = '';
    foreach (array_keys($order) as $k) {
        if (!isset($groups[$k]) || in_array($k, $cfg['hidden'], true)) continue;
        $o .= '<details class="mobile-acc"><summary>' . h($cfg['menus'][$k][0]) . '</summary><div class="mobile-group">';
        foreach ($groups[$k] as $l) $o .= '<a href="' . h($l[0]) . '"' . (($_SERVER['REQUEST_URI'] ?? '') === $l[0] ? ' aria-current="page"' : '') . '>' . h($l[1]) . (isset($l[2]) ? ' (' . (int)$l[2] . ')' : '') . '</a>';
        $o .= '</div></details>';
    }
    return $o . '<div class="mobile-group"><a href="/">Home</a><a href="/contact">Contact</a></div>';
}

function page_top($title, $desc, $canonical, $head = '', $active = '') { ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <?= analytics_head() ?>
  <title><?= h($title) ?></title>
  <meta name="description" content="<?= h($desc) ?>">
  <meta name="theme-color" content="#F6F4EF">
  <?php if (strpos($head, 'noindex') === false) { ?><link rel="canonical" href="<?= h($canonical) ?>"><?php } ?>

  <meta property="og:site_name" content="Averpeak">
  <meta property="og:title" content="<?= h($title) ?>">
  <meta property="og:description" content="<?= h($desc) ?>">
  <meta property="og:url" content="<?= h($canonical) ?>">
  <?= favicon_links() ?>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Newsreader:ital,wght@0,500;0,600;1,400;1,500&display=swap">
  <link rel="stylesheet" href="/assets/css/ds.css?v=51">
  <script src="/assets/js/theme.js?v=3"></script>
  <link rel="alternate" type="application/rss+xml" title="Averpeak Blog" href="/blog/feed.xml">
  <?= $head ?>
</head>
<body>
  <?= analytics_body() ?>
  <a class="skip" href="#main">Skip to content</a>
  <?php
  $ahsanNav = author('ahsan');
  $siamNav = author('siam');
  $extraNav = array_filter(nav_pages('in_menu'), function ($n) {
      return !in_array($n['slug'], ['about', 'services', 'contact', 'faq'], true);
  });
  $ctaHref = $active === 'home' ? '#contact' : '/contact';
  ?>
  <header class="site-header">
    <div class="wrap top">
      <a class="logo" href="/" aria-label="Averpeak home"><?php if ($brandImg = brand_logo_inner('header')) { echo $brandImg; } else { ?>
        <svg class="logo-mark" viewBox="0 0 28 28" width="26" height="26" aria-hidden="true">
          <rect width="28" height="28" rx="6" fill="#202522"/>
          <path d="M6.5 20L14 7.5L21.5 20H17.8L14 13.5L10.2 20H6.5Z" fill="#f6f4ee"/>
          <circle cx="14" cy="18.5" r="2" fill="#286f64"/>
        </svg>
        <span>Averpeak</span><?php } ?>
      </a>

      <?= site_main_nav($active, $ahsanNav, $siamNav, $extraNav) ?>

      <div class="header-actions">
        <a class="btn btn-primary header-cta" href="<?= h($ctaHref) ?>">Start a Project ↗</a>
        <button type="button" class="nav-toggle" aria-expanded="false" aria-controls="mobile-nav" aria-label="Open navigation menu">
          <svg class="icon-open" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
          <svg class="icon-close" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
      </div>
    </div>

    <div class="mobile-drawer" id="mobile-nav" hidden>
      <div class="wrap mobile-drawer-inner">
        <?= site_mobile_groups($ahsanNav, $siamNav, $extraNav) ?>
        <a class="btn btn-primary" style="width:100%" href="<?= h($ctaHref) ?>">Start a Project ↗</a>
      </div>
    </div>
  </header>
  <main id="main">
<?php }

function site_footer($show_privacy = false) {
    $ahsan = author('ahsan'); $siam = author('siam');
    $email = public_email();
    $where = cfg('contact_location') ?: 'Dhaka & Satkhira, Bangladesh';
    $extra = array_filter(nav_pages('in_footer'), function ($n) { return !in_array($n['slug'], ['about', 'services', 'faq', 'contact', 'privacy-policy', 'terms', 'editorial-policy'], true); });
    $li = function ($href, $label) { return '<li><a href="' . h($href) . '">' . $label . '</a></li>'; };
    $o = '<footer class="ft"><div class="ft-watermark" aria-hidden="true"><span>AverPeak</span></div><div class="wrap">';
    $o .= '<section class="ft-cta" aria-labelledby="ft-cta-h"><div><h2 id="ft-cta-h">Ready to grow your visibility?</h2><p>Tell us about your website and goals. We reply to every enquiry.</p></div>'
        . '<div class="ft-cta-actions"><a class="ft-btn" href="/contact">Start a Project <span aria-hidden="true">↗</span></a><a class="ft-mail" href="mailto:' . h($email) . '">' . h($email) . '</a></div></section>';
    $o .= '<div class="ft-grid"><div class="ft-brand"><a class="ft-logo" href="/">' . (brand_logo_inner('footer') ?: '<svg viewBox="0 0 28 28" width="30" height="30" aria-hidden="true"><rect width="28" height="28" rx="7" fill="#f3f1e8"/><path d="M6.5 20L14 7.5L21.5 20H17.8L14 13.5L10.2 20H6.5Z" fill="#173f39"/><circle cx="14" cy="18.5" r="2" fill="#286f64"/></svg>Averpeak') . '</a>'
        . '<p>Digital growth consultancy specializing in SEO, AEO, GEO, Technical SEO and Meta Ads.</p><p class="ft-where">' . h($where) . '</p></div>';
    $o .= '<nav class="ft-col" aria-label="Explore"><h3>Explore</h3><ul>' . $li('/', 'Home') . $li('/case-studies/', 'Case Studies') . $li('/services', 'Services') . $li('/blog/', 'Blog') . $li('/about', 'About') . $li('/faq', 'FAQ') . $li('/contact', 'Contact');
    foreach ($extra as $n) $o .= $li('/' . $n['slug'], h($n['title']));
    $o .= '</ul></nav>';
    $o .= '<nav class="ft-col" aria-label="Work by service"><h3>Work by service</h3><ul>' . $li('/case-studies/?category=seo', 'SEO') . $li('/case-studies/?category=technical-seo', 'Technical SEO') . $li('/case-studies/?category=local-seo', 'Local SEO') . $li('/case-studies/?category=aeo', 'AEO') . $li('/case-studies/?category=geo', 'GEO') . $li('/case-studies/?category=meta-ads', 'Meta Ads') . '</ul></nav>';
    $o .= '<div class="ft-col ft-people"><h3>Specialists</h3>';
    foreach ([[$ahsan, 'ahsan'], [$siam, 'siam']] as [$sp, $key]) {
        $links = '<a href="' . h($sp['page']) . '">Profile</a><a href="/case-studies/?specialist=' . $key . '">Case studies</a>'
            . ($sp['url'] ? '<a href="' . h($sp['url']) . '" target="_blank" rel="noopener">Portfolio ↗</a>' : '')
            . ($sp['linkedin'] ? '<a href="' . h($sp['linkedin']) . '" target="_blank" rel="noopener">LinkedIn ↗</a>' : '');
        $o .= '<div class="ft-person">' . ($sp['photo'] ? img($sp['photo'], '', 'class="ft-avatar" width="44" height="44"') : '<span class="ft-avatar ft-initial" aria-hidden="true">' . h(str_cut($sp['name'], 1)) . '</span>')
            . '<div><strong>' . h($sp['name']) . '</strong><span>' . h($sp['expertise_line']) . '</span><div class="ft-links">' . $links . '</div></div></div>';
    }
    $o .= '</div></div>';
    if ($show_privacy) $o .= '<details class="ft-policy" id="privacy"><summary>Privacy information</summary><p>This website does not use advertising trackers. With your permission, Google Analytics (through Google Tag Manager) measures how the site is used; you can accept or decline in the cookie notice and change your choice under Cookie settings. Search and filters run locally against site content, and the private admin sign-in uses one essential session cookie. Hosting servers may keep standard technical logs. For details, read our <a href="' . privacy_url() . '">privacy information</a>.</p></details>';
    $ico = '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M4 9h4v12H4zM6 3a2.300 2.300 0 110 4.600A2.300 2.300 0 016 3zM10 9h3.800v1.700c.600-1 1.900-2 3.800-2 3 0 3.900 1.900 3.900 4.800V21h-4v-6.600c0-1.500-.300-2.600-1.800-2.600-1.600 0-1.900 1.200-1.900 2.700V21h-3.800z"/></svg>';
    $web = '<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/></svg>';
    $o .= '<div class="ft-bottom"><p>&copy; ' . date('Y') . ' Averpeak</p>'
        . '<nav class="ft-legal" aria-label="Legal and feeds"><a href="/terms">Terms</a><a href="' . privacy_url() . '">Privacy</a><a href="/editorial-policy">Editorial policy</a><a href="/sitemap.xml">Sitemap</a><a href="/blog/feed.xml">RSS</a><a href="#" data-cookie-settings>Cookie settings</a><a href="/llms.txt">llms.txt</a></nav>'
        . '<p class="ft-credit"><span>Designed and developed by <a href="https://ahsan-jannat.netlify.app/" target="_blank" rel="noopener">Ahsan Jannat</a></span><span class="ft-icons">'
        . '<a class="ft-ico" href="https://www.linkedin.com/in/ahsan-jannat/" target="_blank" rel="noopener" aria-label="Ahsan Jannat on LinkedIn">' . $ico . '</a>'
        . '<a class="ft-ico" href="https://ahsan-jannat.netlify.app/" target="_blank" rel="noopener" aria-label="Ahsan Jannat portfolio">' . $web . '</a>'
        . '<a class="ft-top" href="#" aria-label="Back to top">↑</a></span></p></div></div></footer>';
    return $o;
}

function page_end($show_privacy = false) {
    echo '</main>' . site_footer($show_privacy)
        . '<script src="/assets/js/consent.js?v=1"></script>'
        . '<script src="/assets/js/motion.js?v=12"></script>'
        . '<script src="/assets/js/chat.js?v=2" defer></script>'
        . '<script>if(location.hash==="#privacy"){var d=document.getElementById("privacy");if(d)d.open=true;}</script>'
        . '</body></html>';
}

function contact_spam_reason(string $name, string $email, string $subject, string $message): string {
    if (preg_match('~(?:https?://|www\.|<a\b|\[url\b|\[link\b)~i', $name)) {
        return 'Please enter your name without links or HTML.';
    }
    if (preg_match('~^\d+$~', $name) || preg_match('~(.)\1{7,}~u', $name . ' ' . $message)) {
        return 'Please enter a valid name and message.';
    }
    if (preg_match('~<(?:a|script|iframe|form|object)\b|\[(?:url|link)\b~i', $message . ' ' . $subject)) {
        return 'HTML and BBCode links are not allowed in messages.';
    }
    if (preg_match_all('~https?://|www\.[^\s]+~i', $message) >= 3) {
        return 'Please limit your message to at most two links.';
    }
    $len = function_exists('mb_strlen') ? mb_strlen($message) : strlen($message);
    if ($len < 12 || str_word_count($message) < 2 || strcasecmp($name, $message) === 0) {
        return 'Please write a brief message describing your website or enquiry.';
    }
    $domain = strtolower((string)substr(strrchr($email, '@') ?: '', 1));
    $disposable = ['mailinator.com', 'guerrillamail.com', 'tempmail.com', '10minutemail.com', 'yopmail.com', 'trashmail.com', 'sharklasers.com', 'getnada.com', 'dispostable.com', 'fakeinbox.com'];
    if (in_array($domain, $disposable, true)) {
        return 'Please use a real work or personal email address.';
    }
    if (preg_match('~\b(?:dear webmaster|dear site owner|buy backlinks|casino|viagra|cialis|porn|crypto recovery|telegram\s*@|whatsapp me at)\b~i', $subject . ' ' . $message)) {
        return 'Your message was flagged by our spam filter. Please email hello@averpeak.com directly if this was in error.';
    }
    return '';
}

function contact_guard_hit(string $kind, string $hash, bool $countSpam = false): void {
    $now = time();
    try {
        q('INSERT INTO contact_guard (kind, k_hash, created_at) VALUES (?,?,?)', [$kind, $hash, $now]);
        if ($countSpam) {
            $cur = (int)cfg('spam_blocked_count');
            q('REPLACE INTO settings VALUES (?,?)', ['spam_blocked_count', (string)($cur + 1)]);
        }
        if ($now % 20 === 0) {
            q('DELETE FROM contact_guard WHERE created_at < ?', [$now - 172800]);
        }
    } catch (Throwable $e) {
        // Non-fatal if guard table is unavailable.
    }
}

function contact_plan_options(): array {
    return [
        '' => 'General Enquiry / Not sure yet',
        'seo-starter' => 'SEO / AEO / GEO — Starter (from $299)',
        'seo-growth' => 'SEO / AEO / GEO — Growth (from $599)',
        'seo-authority' => 'SEO / AEO / GEO — Authority (from $999)',
        'meta-launch' => 'Meta Ads — Launch (from $299 + ad spend)',
        'meta-scale' => 'Meta Ads — Scale (from $599 + ad spend)',
        'meta-dominate' => 'Meta Ads — Dominate (from $999 + ad spend)',
        'aeo' => 'AEO Service (from $599)',
        'geo' => 'GEO Service (from $999)',
        'local-seo' => 'Local SEO & Google Business Profile',
        'technical-seo' => 'Technical SEO Audit (from $299)',
        'security-seo' => 'Security-Aware SEO',
        'it-support' => 'IT Support & Systems',
        'custom' => 'Custom Quote / Nonstandard Scope',
    ];
}

function contact_resolve_plan_key(string $service, string $plan): string {
    $s = strtolower(trim($service));
    $p = strtolower(trim($plan));
    if ($p === 'starter') return 'seo-starter';
    if ($p === 'growth') return 'seo-growth';
    if ($p === 'authority') return 'seo-authority';
    if ($p === 'launch') return 'meta-launch';
    if ($p === 'scale') return 'meta-scale';
    if ($p === 'dominate') return 'meta-dominate';
    if (strpos($s, 'custom') !== false) return 'custom';
    if (strpos($s, 'meta') !== false) return 'meta-launch';
    if (strpos($s, 'technical') !== false) return 'technical-seo';
    if (strpos($s, 'security') !== false) return 'security-seo';
    if (strpos($s, 'local') !== false) return 'local-seo';
    if ($s === 'aeo') return 'aeo';
    if ($s === 'geo') return 'geo';
    if (strpos($s, 'it') !== false) return 'it-support';
    if ($s === 'seo') return 'seo-starter';
    return '';
}

function contact_process(string $redirectTo): array {
    if (!cfg('form_secret')) {
        q('REPLACE INTO settings VALUES (?,?)', ['form_secret', bin2hex(random_bytes(16))]);
    }
    $sign = function ($t, $nonce = '') {
        return hash_hmac('sha256', (string)$t . '|' . (string)$nonce, cfg('form_secret'));
    };
    $note = '';
    $sent = isset($_GET['sent']);
    $prefillSvc = trim((string)($_GET['service'] ?? ''));
    $prefillPlan = trim((string)($_GET['plan'] ?? ''));
    $prefillPlanKey = contact_resolve_plan_key($prefillSvc, $prefillPlan);
    $prefillSubject = $prefillSvc ? trim($prefillSvc . ($prefillPlan ? ' — ' . $prefillPlan . ' Package' : '')) : '';
    $in = ['name' => '', 'email' => '', 'plan_choice' => $prefillPlanKey, 'subject' => $prefillSubject, 'message' => '', 'website' => '', 'company_fax' => ''];

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
        foreach ($in as $k => $v) {
            $in[$k] = is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
        }
        $t = (int)($_POST['t'] ?? 0);
        $nonce = is_string($_POST['nonce'] ?? null) ? trim($_POST['nonce']) : '';
        $sig = is_string($_POST['sig'] ?? null) ? $_POST['sig'] : '';
        $ip = hash('sha256', cfg('form_secret') . ($_SERVER['REMOTE_ADDR'] ?? ''));
        $now = time();

        if ($in['website'] !== '' || $in['company_fax'] !== '') {
            contact_guard_hit('spam', $ip, true);
            header('Location: ' . $redirectTo);
            exit;
        }
        if ((int)q('SELECT COUNT(*) FROM contact_guard WHERE kind=? AND k_hash=? AND created_at>?', ['spam', $ip, $now - 900])->fetchColumn() >= 5) {
            $note = 'Too many invalid attempts. Please try again later.';
        } elseif (!preg_match('~^[a-f0-9]{16}$~', $nonce) || !hash_equals($sign($t, $nonce), $sig) || $now - $t < 4 || $now - $t > 14400) {
            contact_guard_hit('spam', $ip, true);
            $note = 'Please wait a few seconds and send again.';
        } elseif ((int)q('SELECT COUNT(*) FROM contact_guard WHERE kind=? AND k_hash=?', ['nonce', hash('sha256', $nonce)])->fetchColumn() > 0) {
            contact_guard_hit('spam', $ip, true);
            $note = 'This form was already submitted. Please reload the page to send another message.';
        } elseif (!$in['name'] || !filter_var($in['email'], FILTER_VALIDATE_EMAIL) || !$in['message']) {
            $note = 'Add your name, a valid email and a message.';
        } elseif (strlen($in['name']) > 120 || strlen($in['subject']) > 180 || strlen($in['message']) > 5000) {
            $note = 'That text is too long.';
        } elseif (($spamErr = contact_spam_reason($in['name'], $in['email'], $in['subject'], $in['message'])) !== '') {
            contact_guard_hit('spam', $ip, true);
            $note = $spamErr;
        } else {
            $planMap = contact_plan_options();
            $validPlanKey = isset($planMap[$in['plan_choice']]) ? $in['plan_choice'] : '';
            $planLabel = $validPlanKey !== '' ? $planMap[$validPlanKey] : '';
            $cleanName = str_replace(["\r", "\n", "\0"], ' ', $in['name']);
            $cleanEmail = str_replace(["\r", "\n", "\0"], '', $in['email']);
            $rawSubj = $in['subject'];
            if ($planLabel !== '' && stripos($rawSubj, $planLabel) === false) {
                $rawSubj = $rawSubj !== '' ? ($planLabel . ' · ' . $rawSubj) : $planLabel;
            }
            $cleanSubj = str_replace(["\r", "\n", "\0"], ' ', substr($rawSubj, 0, 180));
            $emailHash = hash('sha256', strtolower($cleanEmail));
            $dupHash = hash('sha256', strtolower($cleanEmail) . '|' . preg_replace('~\s+~', ' ', strtolower($in['message'])));

            if ((int)q('SELECT COUNT(*) FROM messages WHERE ip=? AND created_at>?', [$ip, date('Y-m-d H:i:s', $now - 3600)])->fetchColumn() >= 3
                || (int)q('SELECT COUNT(*) FROM messages WHERE ip=? AND created_at>?', [$ip, date('Y-m-d H:i:s', $now - 86400)])->fetchColumn() >= 6
                || (int)q('SELECT COUNT(*) FROM contact_guard WHERE kind=? AND k_hash=? AND created_at>?', ['email', $emailHash, $now - 3600])->fetchColumn() >= 3) {
                contact_guard_hit('spam', $ip, true);
                $note = 'Too many messages. Try again in an hour.';
            } elseif ((int)q('SELECT COUNT(*) FROM contact_guard WHERE kind=? AND k_hash=? AND created_at>?', ['dup', $dupHash, $now - 86400])->fetchColumn() > 0) {
                contact_guard_hit('spam', $ip, true);
                $note = 'This message was already received. We will reply shortly.';
            } else {
                contact_guard_hit('nonce', hash('sha256', $nonce));
                contact_guard_hit('email', $emailHash);
                contact_guard_hit('dup', $dupHash);
                q('INSERT INTO messages (name, email, subject, message, ip, created_at) VALUES (?,?,?,?,?,?)', [$cleanName, $cleanEmail, $cleanSubj, $in['message'], $ip, date('Y-m-d H:i:s')]);
                if (($to = public_email()) && filter_var($to, FILTER_VALIDATE_EMAIL)) {
                    @mail($to, 'New website message', "From: {$cleanName} <{$cleanEmail}>\nSubject: {$cleanSubj}\n\n{$in['message']}", "From: no-reply@averpeak.com\r\nReply-To: {$cleanEmail}\r\nContent-Type: text/plain; charset=UTF-8");
                }
                header('Location: ' . $redirectTo);
                exit;
            }
        }
    }
    return ['sent' => $sent, 'note' => $note, 'in' => $in, 'sign' => $sign];
}

function contact_form_html(array $state, string $action, bool $withCardHeader = true): string {
    if ($state['sent']) {
        return '<div class="cf-sent" role="status"><span class="cf-sent-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><div><strong>Message sent</strong><p>Thank you. Your message has been received and we will respond shortly.</p></div></div>';
    }
    $t = time();
    $nonce = bin2hex(random_bytes(8));
    $in = $state['in'] ?? ['name' => '', 'email' => '', 'plan_choice' => '', 'subject' => '', 'message' => ''];
    $signFn = is_callable($state['sign'] ?? null) ? $state['sign'] : function () { return ''; };
    $out = '';
    if ($withCardHeader) {
        $out .= '<div class="cf-card-head"><span class="cf-card-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z" stroke-linejoin="round" stroke-linecap="round"/></svg></span><h3>Send a Message</h3><span class="cf-sparkle" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M12 2l2.2 6.8L21 11l-6.8 2.2L12 20l-2.2-6.8L3 11l6.8-2.2z"/></svg></span></div>';
    }
    if ($state['note']) {
        $out .= '<p class="notice" role="alert">' . h($state['note']) . '</p>';
    }
    $out .= '<form class="contact-form" method="post" action="' . h($action) . '">'
        . '<input type="hidden" name="contact_submit" value="1">'
        . '<input type="hidden" name="t" value="' . $t . '">'
        . '<input type="hidden" name="nonce" value="' . h($nonce) . '">'
        . '<input type="hidden" name="sig" value="' . h($signFn($t, $nonce)) . '">'
        . '<label class="trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="new-password"></label>'
        . '<label class="trap" aria-hidden="true">Company Fax<input name="company_fax" tabindex="-1" autocomplete="new-password"></label>';

    $userIco = '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.6 3.1-6 7-6s7 2.4 7 6" stroke-linecap="round"/></svg>';
    $mailIco = '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6" stroke-linecap="round"/></svg>';
    $linkIco = '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M10 13a5 5 0 007.5.5l2.5-2.5a5 5 0 00-7-7L11.5 5.5" stroke-linecap="round"/><path d="M14 11a5 5 0 00-7.5-.5L4 13a5 5 0 007 7l1.5-1.5" stroke-linecap="round"/></svg>';
    $msgIco = '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M4 6h16v10H8l-4 4V6z" stroke-linejoin="round"/></svg>';
    $lockIco = '<svg viewBox="0 0 16 16" width="13" height="13" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3.5" y="7" width="9" height="6.5" rx="1.5"/><path d="M5.5 7V5a2.5 2.5 0 015 0v2" stroke-linecap="round"/></svg>';

    $fields = [
        'name' => ['Name', 'text', 'required', 'Your name', $userIco],
        'email' => ['Email', 'email', 'required', 'you@company.com', $mailIco],
        'subject' => ['Subject / Website URL', 'text', '', 'e.g. Technical SEO audit for example.com', $linkIco],
    ];
    foreach ($fields as $k => $f) {
        $out .= '<label>' . h($f[0]) . '<span class="cf-field"><span class="cf-field-ico">' . $f[4] . '</span><input type="' . $f[1] . '" name="' . $k . '" value="' . h($in[$k]) . '" placeholder="' . h($f[3]) . '" ' . $f[2] . '></span></label>';
    }
    $planOpts = contact_plan_options();
    $curPlan = (string)($in['plan_choice'] ?? '');
    $planIco = '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="4" y="5" width="16" height="14" rx="2"/><path d="M8 10h8M8 14h5" stroke-linecap="round"/></svg>';
    $out .= '<label>Service / Plan<span class="cf-field cf-field--select"><span class="cf-field-ico">' . $planIco . '</span><select name="plan_choice" data-plan-select>';
    foreach ($planOpts as $pk => $pl) {
        $out .= '<option value="' . h($pk) . '"' . ($curPlan === $pk ? ' selected' : '') . '>' . h($pl) . '</option>';
    }
    $out .= '</select></span></label>';
    $out .= '<label>Message<span class="cf-field cf-field--area"><span class="cf-field-ico">' . $msgIco . '</span><textarea name="message" rows="5" maxlength="5000" placeholder="Tell us about your website, goals, or timeline..." required>' . h($in['message']) . '</textarea></span></label>'
        . '<button class="btn cf-submit" type="submit">Send Message <span aria-hidden="true">→</span></button>'
        . '<p class="contact-privacy"><small>' . $lockIco . '<span>We respect your <a href="' . privacy_url() . '">privacy information</a>. No spam, ever.</span></small></p>'
        . '</form>';
    return $out;
}

function render_enquiry_section(array $state, string $action, array $opts = []): string {
    $ahsan = author('ahsan');
    $siam = author('siam');
    $eyebrow = (string)($opts['eyebrow'] ?? 'Project Enquiry');
    $lead = (string)($opts['lead'] ?? 'Share your website URL, search or paid acquisition goals, and timeline. We review your setup personally and reply with clear next steps.');
    $headingId = (string)($opts['heading_id'] ?? 'home-contact-heading');
    $mailIco = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6" stroke-linecap="round"/></svg>';
    $phoneIco = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2C9.8 20.5 3.5 14.2 3 6a2 2 0 012-2z" stroke-linejoin="round"/></svg>';

    $cards = [
        [$ahsan, '', '+880 1643-644550 · Dhaka, BD'],
        [$siam, '', '+880 1701-336464 · Satkhira, BD'],
    ];
    $cardsHtml = '';
    foreach ($cards as [$sp, $email, $phone]) {
        $isCutout = ($sp['photo'] ?? '') === '/assets/img/ahsan-jannat.webp';
        $avatar = !empty($sp['photo'])
            ? '<span class="enquiry-avatar' . ($isCutout ? ' is-cutout' : '') . '">' . img($sp['photo'], $sp['name'], 'loading="lazy"') . '</span>'
            : '<span class="enquiry-avatar enquiry-avatar--init" aria-hidden="true">' . h($sp['key'] === 'ahsan' ? 'AJ' : 'SS') . '</span>';
        $cardsHtml .= '<div class="home-contact-card">'
            . '<div class="enquiry-card-top">' . $avatar . '<div><strong>' . h($sp['name']) . '</strong><span>' . h($sp['expertise_line']) . '</span></div></div>'
            . '<div class="enquiry-card-meta">'
            . '<small>' . $phoneIco . '<span>' . h($phone) . '</span></small>'
            . '</div></div>';
    }

    $officialEmail = public_email();

    return '<section class="home-contact-band" id="contact" aria-labelledby="' . h($headingId) . '">'
        . '<svg class="enquiry-deco" viewBox="0 0 1440 520" fill="none" preserveAspectRatio="xMidYMid slice" aria-hidden="true">'
        . '<circle cx="1180" cy="110" r="360" style="fill:var(--deep-teal)" fill-opacity=".06"/>'
        . '<circle cx="1120" cy="240" r="420" style="stroke:var(--deep-teal)" stroke-opacity=".09" stroke-width="1.2"/>'
        . '<ellipse cx="42" cy="430" rx="58" ry="18" transform="rotate(-18 42 430)" style="fill:var(--mint)" fill-opacity=".18"/>'
        . '<ellipse cx="18" cy="472" rx="48" ry="16" transform="rotate(-32 18 472)" style="fill:var(--deep-teal)" fill-opacity=".12"/>'
        . '<ellipse cx="110" cy="495" rx="74" ry="28" style="fill:var(--soft-blue)" fill-opacity=".5"/>'
        . '</svg>'
        . '<div class="wrap home-contact-grid">'
        . '<div class="home-contact-intro">'
        . '<div class="enquiry-eyebrow-row"><span class="enquiry-eyebrow-line" aria-hidden="true"></span><p class="eyebrow">' . h($eyebrow) . '</p></div>'
        . '<h2 id="' . h($headingId) . '">Start a project or <em>request an audit.</em></h2>'
        . '<p class="lead">' . h($lead) . '</p>'
        . '<div class="home-contact-cards">' . $cardsHtml . '</div>'
        . '<div class="enquiry-next-box">'
        . '<p class="enquiry-next-title">What happens next</p>'
        . '<ul class="enquiry-next-list">'
        . '<li><span>01</span> We review your website, search visibility, and ad account structure personally.</li>'
        . '<li><span>02</span> You receive a clear, prioritized audit &amp; roadmap within 24 hours.</li>'
        . '<li><span>03</span> Scope and timeline are agreed in writing before any work begins.</li>'
        . '</ul>'
        . '</div>'
        . '<div class="enquiry-sig"><span class="enquiry-sig-bar" aria-hidden="true"></span><a class="enquiry-official-mail" href="mailto:' . h($officialEmail) . '">' . h($officialEmail) . '</a><span class="enquiry-sig-sep" aria-hidden="true">&middot;</span><em>Let&rsquo;s grow together</em><span class="enquiry-sig-line" aria-hidden="true"></span></div>'
        . '</div>'
        . '<div class="home-contact-form-card">' . contact_form_html($state, $action, true) . '</div>'
        . '</div></section>';
}

function author($key) {
    $norm = strtolower(trim((string)$key));
    $who = ($norm === 'ahsan' || $norm === 'ahsan jannat') ? 'ahsan' : 'siam';
    $pre = $who === 'ahsan' ? 'ahsan_' : 'author_';
    $defaults = $who === 'ahsan'
        ? ['name' => 'Ahsan Jannat', 'job' => 'SEO · AEO · GEO · Meta Ads', 'expertise_line' => 'SEO · AEO · GEO · Meta Ads', 'url' => 'https://ahsan-jannat.netlify.app/', 'linkedin' => 'https://www.linkedin.com/in/ahsan-jannat/']
        : ['name' => 'Siam', 'job' => 'SEO · AEO · GEO', 'expertise_line' => 'SEO · AEO · GEO', 'url' => 'https://siamsamin.com/', 'linkedin' => ''];
    $a = [];
    foreach (['name', 'job', 'bio', 'url', 'linkedin', 'photo'] as $k) {
        $v = cfg($pre . $k);
        $a[$k] = $v !== '' ? $v : ($defaults[$k] ?? '');
    }
    $a['key'] = $who;
    $a['expertise_line'] = $a['job'];
    $slug = trim((string)cfg($pre . 'slug'));
    $a['slug'] = $slug !== '' ? $slug : ($who === 'ahsan' ? 'ahsan-jannat' : 'siam-samin');
    $a['page'] = '/about/' . $a['slug'];
    if (preg_match('~^(/assets/img/[\w.-]+)\.png$~', (string)$a['photo'], $m) && is_file(__DIR__ . '/..' . $m[1] . '.webp')) $a['photo'] = $m[1] . '.webp';
    return $a;
}

/* ---------- Case Study Helpers ---------- */

function cs_categories($only_published = false) {
    if ($only_published) {
        return q("SELECT DISTINCT c.* FROM case_study_categories c INNER JOIN case_studies s ON s.category_id=c.id WHERE c.is_active=1 AND s.status='published' AND s.published_at<=? ORDER BY c.display_order ASC, c.name ASC", [date('Y-m-d H:i')])->fetchAll();
    }
    return q("SELECT * FROM case_study_categories WHERE is_active=1 ORDER BY display_order ASC, name ASC")->fetchAll();
}

function cs_category_map() {
    $map = [];
    foreach (q("SELECT * FROM case_study_categories ORDER BY display_order ASC, name ASC")->fetchAll() as $c) $map[(int)$c['id']] = $c;
    return $map;
}

function live_case_studies() {
    return q("SELECT s.*, c.name AS category_name, c.slug AS category_slug FROM case_studies s LEFT JOIN case_study_categories c ON c.id=s.category_id WHERE s.status='published' AND s.published_at<=? ORDER BY s.is_featured DESC, s.display_order ASC, s.published_at DESC", [date('Y-m-d H:i')])->fetchAll();
}

function cs_metrics($cs) {
    $raw = json_decode((string)($cs['metrics_json'] ?? ''), true);
    if (!is_array($raw)) return [];
    $out = [];
    foreach ($raw as $m) {
        if (!is_array($m)) continue;
        $label = trim((string)($m['label'] ?? ''));
        $value = trim((string)($m['value'] ?? ''));
        if ($label === '' || $value === '') continue;
        $out[] = [
            'label' => $label,
            'value' => $value,
            'context' => trim((string)($m['context'] ?? '')),
            'period' => trim((string)($m['period'] ?? '')),
            'source' => trim((string)($m['source'] ?? '')),
            'show_on_card' => !empty($m['show_on_card']),
        ];
    }
    return $out;
}

function cs_blocks($cs) {
    $raw = json_decode((string)($cs['content_blocks_json'] ?? ''), true);
    if (!is_array($raw)) return [];
    $allowed = ['rich_text', 'image', 'gallery', 'metrics', 'chart', 'quote', 'comparison', 'table', 'video_embed', 'list'];
    $out = [];
    foreach ($raw as $i => $b) {
        if (!is_array($b)) continue;
        $type = (string)($b['type'] ?? '');
        if (!in_array($type, $allowed, true)) continue;
        $payload = is_array($b['payload'] ?? null) ? $b['payload'] : [];
        $out[] = [
            'id' => preg_replace('~[^a-zA-Z0-9_-]~', '', (string)($b['id'] ?? ('blk_' . $i))),
            'type' => $type,
            'payload' => $payload,
        ];
    }
    return $out;
}

function approved_embed_url($url) {
    $url = trim((string)$url);
    if (preg_match('~^https://(www\.)?youtube\.com/watch\?v=([a-zA-Z0-9_-]{6,})~', $url, $m)) {
        return 'https://www.youtube-nocookie.com/embed/' . $m[2];
    }
    if (preg_match('~^https://youtu\.be/([a-zA-Z0-9_-]{6,})~', $url, $m)) {
        return 'https://www.youtube-nocookie.com/embed/' . $m[1];
    }
    if (preg_match('~^https://vimeo\.com/(\d+)~', $url, $m)) {
        return 'https://player.vimeo.com/video/' . $m[1];
    }
    if (preg_match('~^https://(www\.)?(youtube(-nocookie)?\.com/embed/|player\.vimeo\.com/video/|loom\.com/embed/)[a-zA-Z0-9_/?=&%-]+$~', $url)) {
        return $url;
    }
    return '';
}

function render_cs_blocks(array $blocks) {
    $html = '';
    foreach ($blocks as $b) {
        $p = $b['payload'];
        switch ($b['type']) {
            case 'rich_text':
                $content = (string)($p['content'] ?? $p['html'] ?? '');
                if (trim(strip_tags($content)) !== '') {
                    $html .= '<div class="cs-block-richtext">' . render($content) . '</div>';
                }
                break;

            case 'image':
                $src = safe_url($p['src'] ?? '');
                if ($src !== '') {
                    $alt = (string)($p['alt'] ?? '');
                    $cap = trim((string)($p['caption'] ?? ''));
                    $credit = trim((string)($p['credit'] ?? ''));
                    $html .= '<figure class="cs-block-figure">' . img($src, $alt);
                    if ($cap !== '' || $credit !== '') {
                        $html .= '<figcaption>' . h($cap) . ($cap && $credit ? ' — ' : '') . ($credit ? h($credit) : '') . '</figcaption>';
                    }
                    $html .= '</figure>';
                }
                break;

            case 'gallery':
                $items = is_array($p['items'] ?? null) ? $p['items'] : [];
                $figs = '';
                foreach ($items as $it) {
                    if (!is_array($it)) continue;
                    $src = safe_url($it['src'] ?? '');
                    if ($src === '') continue;
                    $cap = trim((string)($it['caption'] ?? ''));
                    $figs .= '<figure>' . img($src, (string)($it['alt'] ?? '')) . ($cap !== '' ? '<figcaption>' . h($cap) . '</figcaption>' : '') . '</figure>';
                }
                if ($figs !== '') $html .= '<div class="cs-block-gallery">' . $figs . '</div>';
                break;

            case 'metrics':
                $items = is_array($p['items'] ?? null) ? $p['items'] : [];
                $cells = '';
                foreach ($items as $m) {
                    if (!is_array($m)) continue;
                    $lbl = trim((string)($m['label'] ?? ''));
                    $val = trim((string)($m['value'] ?? ''));
                    if ($lbl === '' || $val === '') continue;
                    $ctx = trim((string)($m['context'] ?? ''));
                    $per = trim((string)($m['period'] ?? ''));
                    $srcNote = trim((string)($m['source'] ?? ''));
                    $cells .= '<div class="metric-item"><strong>' . h($val) . '</strong><span>' . h($lbl) . '</span>'
                        . ($ctx || $per ? '<small>' . h(trim("$ctx" . ($ctx && $per ? ' · ' : '') . "$per")) . '</small>' : '')
                        . ($srcNote ? '<small>' . h($srcNote) . '</small>' : '') . '</div>';
                }
                if ($cells !== '') $html .= '<div class="cs-results-panel"><div class="cs-metrics">' . $cells . '</div></div>';
                break;

            case 'chart':
                $title = trim((string)($p['title'] ?? ''));
                $series = is_array($p['series'] ?? null) ? $p['series'] : [];
                $source = trim((string)($p['source'] ?? ''));
                $summary = trim((string)($p['summary'] ?? ''));
                $max = 0.0;
                $rows = [];
                foreach ($series as $row) {
                    if (!is_array($row)) continue;
                    $lbl = trim((string)($row['label'] ?? ''));
                    $valNum = is_numeric($row['numeric'] ?? null) ? (float)$row['numeric'] : (float)preg_replace('~[^0-9.-]~', '', (string)($row['value'] ?? '0'));
                    $display = trim((string)($row['value'] ?? (string)$valNum));
                    if ($lbl === '' || $display === '') continue;
                    if ($valNum > $max) $max = $valNum;
                    $rows[] = [$lbl, $valNum, $display];
                }
                if ($rows) {
                    $html .= '<figure class="cs-chart-card" aria-label="' . h($title ?: 'Data chart') . '">';
                    if ($title !== '') $html .= '<strong>' . h($title) . '</strong>';
                    $html .= '<div class="cs-chart-bars">';
                    foreach ($rows as [$lbl, $num, $disp]) {
                        $pct = $max > 0 ? max(4, min(100, (int)round(($num / $max) * 100))) : 50;
                        $html .= '<div class="cs-chart-row"><span>' . h($lbl) . '</span><div class="cs-chart-track"><div class="cs-chart-fill" style="width:' . $pct . '%"></div></div><strong>' . h($disp) . '</strong></div>';
                    }
                    $html .= '</div>';
                    if ($summary !== '' || $source !== '') {
                        $html .= '<figcaption style="margin-top:.85rem;font-size:.85rem;color:var(--muted)">' . h($summary) . ($summary && $source ? ' · ' : '') . ($source ? 'Source: ' . h($source) : '') . '</figcaption>';
                    }
                    $html .= '</figure>';
                }
                break;

            case 'quote':
                $txt = trim((string)($p['text'] ?? ''));
                if ($txt !== '') {
                    $attr = trim((string)($p['attribution'] ?? ''));
                    $html .= '<div class="cs-callout"><blockquote>' . h($txt) . '</blockquote>' . ($attr !== '' ? '<cite>— ' . h($attr) . '</cite>' : '') . '</div>';
                }
                break;

            case 'comparison':
                $bl = trim((string)($p['before_label'] ?? 'Before'));
                $bv = trim((string)($p['before_value'] ?? ''));
                $al = trim((string)($p['after_label'] ?? 'After'));
                $av = trim((string)($p['after_value'] ?? ''));
                $exp = trim((string)($p['explanation'] ?? ''));
                if ($bv !== '' || $av !== '') {
                    $html .= '<div><div class="cs-comparison">'
                        . '<div class="cs-comp-col"><span class="eyebrow">' . h($bl) . '</span><strong>' . h($bv) . '</strong></div>'
                        . '<div class="cs-comp-col is-after"><span class="eyebrow">' . h($al) . '</span><strong>' . h($av) . '</strong></div>'
                        . '</div>' . ($exp !== '' ? '<p style="margin-top:.6rem;color:var(--muted);font-size:.92rem">' . h($exp) . '</p>' : '') . '</div>';
                }
                break;

            case 'table':
                $headers = is_array($p['headers'] ?? null) ? $p['headers'] : [];
                $rows = is_array($p['rows'] ?? null) ? $p['rows'] : [];
                $cap = trim((string)($p['caption'] ?? ''));
                if ($headers || $rows) {
                    $html .= '<div class="cs-table-wrap"><table>';
                    if ($cap !== '') $html .= '<caption>' . h($cap) . '</caption>';
                    if ($headers) {
                        $html .= '<thead><tr>';
                        foreach ($headers as $th) $html .= '<th scope="col">' . h((string)$th) . '</th>';
                        $html .= '</tr></thead>';
                    }
                    if ($rows) {
                        $html .= '<tbody>';
                        foreach ($rows as $row) {
                            if (!is_array($row)) continue;
                            $html .= '<tr>';
                            foreach ($row as $td) $html .= '<td>' . h((string)$td) . '</td>';
                            $html .= '</tr>';
                        }
                        $html .= '</tbody>';
                    }
                    $html .= '</table></div>';
                }
                break;

            case 'video_embed':
                $embed = approved_embed_url($p['url'] ?? '');
                if ($embed !== '') {
                    $cap = trim((string)($p['caption'] ?? ''));
                    $html .= '<figure class="cs-block-figure cs-video"><iframe src="' . h($embed) . '" title="' . h($cap ?: 'Embedded case study video') . '" loading="lazy" allowfullscreen></iframe>'
                        . ($cap !== '' ? '<figcaption>' . h($cap) . '</figcaption>' : '') . '</figure>';
                }
                break;

            case 'list':
                $items = is_array($p['items'] ?? null) ? $p['items'] : [];
                $ordered = !empty($p['ordered']);
                $cleanItems = array_values(array_filter(array_map(function ($v) { return trim((string)$v); }, $items), function ($v) { return $v !== ''; }));
                if ($cleanItems) {
                    $tag = $ordered ? 'ol' : 'ul';
                    $html .= "<$tag>";
                    foreach ($cleanItems as $li) $html .= '<li>' . h($li) . '</li>';
                    $html .= "</$tag>";
                }
                break;
        }
    }
    return $html;
}

function render_cs_owner_chip(array $cs, bool $linkable = true): string {
    $leadKey = ($cs['lead_specialist'] ?? 'ahsan') === 'siam' ? 'siam' : 'ahsan';
    $lead = author($leadKey);
    $init = $leadKey === 'ahsan' ? 'AJ' : 'SS';
    $avatar = $lead['photo']
        ? img($lead['photo'], $lead['name'], 'class="cs-owner-avatar" loading="lazy"')
        : '<span class="cs-owner-avatar cs-owner-avatar--init" aria-hidden="true">' . h($init) . '</span>';
    $inner = $avatar . '<span class="cs-owner-meta"><strong>' . h($lead['name']) . '</strong><small>' . h($lead['expertise_line']) . '</small></span>';
    if ($linkable) {
        return '<a class="cs-owner-chip cs-owner-chip--' . h($leadKey) . '" href="' . h($lead['page']) . '" aria-label="Case study by ' . h($lead['name']) . '">' . $inner . '</a>';
    }
    return '<span class="cs-owner-chip cs-owner-chip--' . h($leadKey) . '">' . $inner . '</span>';
}

function render_cs_owner_banner(string $who, int $count = 0): string {
    $key = $who === 'siam' ? 'siam' : 'ahsan';
    $sp = author($key);
    $init = $key === 'ahsan' ? 'AJ' : 'SS';
    $avatar = $sp['photo']
        ? img($sp['photo'], $sp['name'], 'class="cs-owner-banner-avatar" loading="lazy"')
        : '<div class="cs-owner-banner-avatar cs-owner-banner-avatar--init" aria-hidden="true">' . h($init) . '</div>';
    $links = '<a class="text-link" href="' . h($sp['page']) . '">Full Profile</a>'
        . '<a class="text-link" href="/case-studies/?specialist=' . h($key) . '">' . ($count > 0 ? $count . ' Case Studies' : 'Case Studies') . ' ↗</a>';
    if (!empty($sp['url'])) {
        $links .= '<a class="text-link" href="' . h($sp['url']) . '" target="_blank" rel="noopener">Portfolio ↗</a>';
    }
    if (!empty($sp['linkedin'])) {
        $links .= '<a class="text-link" href="' . h($sp['linkedin']) . '" target="_blank" rel="noopener">LinkedIn ↗</a>';
    }
    return '<div class="cs-owner-banner cs-owner-banner--' . h($key) . '">'
        . $avatar
        . '<div class="cs-owner-banner-info">'
        . '<div class="cs-owner-banner-head"><h3>' . h($sp['name']) . '</h3><span class="pill">' . h($sp['expertise_line']) . '</span></div>'
        . (!empty($sp['bio']) ? '<p>' . h($sp['bio']) . '</p>' : '')
        . '<div class="cs-owner-banner-links">' . $links . '</div>'
        . '</div></div>';
}

function render_cs_card(array $cs, $variant = 'default', $indexNum = null) {
    $metrics = cs_metrics($cs);
    $cardMetric = null;
    foreach ($metrics as $m) {
        if ($m['show_on_card']) { $cardMetric = $m; break; }
    }
    if (!$cardMetric && $metrics) $cardMetric = $metrics[0];
    $imgSrc = $cs['card_image'] ?: $cs['hero_image'];
    $imgAlt = $cs['card_image'] ? $cs['card_image_alt'] : $cs['hero_image_alt'];
    $catName = $cs['category_name'] ?? '';
    $leadKey = ($cs['lead_specialist'] ?? 'ahsan') === 'siam' ? 'siam' : 'ahsan';
    $cls = 'cs-card cs-card--' . $leadKey;
    if ($variant === 'lead') $cls .= ' cs-card--lead';
    elseif ($variant === 'compact') $cls .= ' cs-card--compact';

    $out = '<article class="' . $cls . '">';
    $out .= '<div class="cs-card-top">';
    $out .= ($indexNum !== null ? '<span>' . sprintf('%02d', $indexNum) . '</span>' : '<span>' . h($catName ?: 'Case Study') . '</span>');
    if ($catName && $indexNum !== null) $out .= '<span class="pill">' . h($catName) . '</span>';
    $out .= '</div>';
    $out .= render_cs_owner_chip($cs, true);
    $out .= '<h3><a href="/case-studies/' . h($cs['slug']) . '">' . h($cs['title']) . '</a></h3>';
    if (!empty($cs['summary'])) $out .= '<p class="cs-card-summary">' . h($cs['summary']) . '</p>';
    if ($imgSrc && ($variant === 'lead' || $variant === 'hub')) {
        $out .= '<figure>' . img($imgSrc, (string)$imgAlt) . '</figure>';
    }
    $out .= '<div class="cs-card-metric"><div>';
    if ($cardMetric) {
        $out .= '<strong>' . h($cardMetric['value']) . '</strong><span>' . h($cardMetric['label'] . ($cardMetric['context'] ? ' · ' . $cardMetric['context'] : '')) . '</span>';
    } else {
        $lead = author($leadKey);
        $out .= '<span>Lead: ' . h($lead['name']) . '</span>';
    }
    $out .= '</div><span class="cs-arrow" aria-hidden="true">→</span></div>';
    $out .= '</article>';
    return $out;
}

function store_media_upload($key, &$err = '') {
    if (empty($_FILES[$key]['tmp_name']) || !is_string($_FILES[$key]['tmp_name'])) {
        if (!empty($_FILES[$key]['name'])) $err = 'Image skipped: it is larger than the server allows.';
        return '';
    }
    if (($_FILES[$key]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $err = 'Image upload failed.';
        return '';
    }
    $f = $_FILES[$key]['tmp_name'];
    if (!is_uploaded_file($f)) {
        $err = 'Invalid upload source.';
        return '';
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/avif' => 'avif'];
    $imgTypes = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $size = @filesize($f);
    $mime = @mime_content_type($f);
    if (!$size || $size > 4000000 || !isset($types[$mime])) {
        $err = 'Image skipped: use JPG, PNG, WebP or AVIF under 4 MB.';
        return '';
    }
    if ($types[$mime] !== 'avif') {
        $info = @getimagesize($f);
        if (!$info || !isset($imgTypes[$info[2]]) || $imgTypes[$info[2]] !== $types[$mime]) {
            $err = 'Image skipped: file contents do not match a valid image.';
            return '';
        }
    } else {
        $head = @file_get_contents($f, false, null, 0, 16);
        if (!is_string($head) || strpos($head, 'ftypavif') === false && strpos($head, 'ftypavis') === false) {
            $err = 'Image skipped: invalid AVIF container.';
            return '';
        }
    }
    $dir = __DIR__ . '/uploads';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $origName = is_string($_FILES[$key]['name'] ?? null) ? $_FILES[$key]['name'] : 'image';
    $name = (make_slug(pathinfo($origName, PATHINFO_FILENAME)) ?: 'image') . '-' . bin2hex(random_bytes(4)) . '.' . $types[$mime];
    $dest = $dir . '/' . $name;
    if (move_uploaded_file($f, $dest)) {
        @chmod($dest, 0644);
        return '/blog/uploads/' . $name;
    }
    $err = 'Could not save uploaded image.';
    return '';
}

function image_refs($file) {
    $like = "%$file%"; $n = 0;
    $columns = ['pages' => ['body'], 'posts' => ['image', 'body'], 'settings' => ['v'],
        'case_studies' => ['hero_image', 'card_image', 'og_image', 'challenge', 'objectives', 'strategy', 'implementation', 'results', 'takeaways', 'content_blocks_json']];
    foreach ($columns as $table => $cols) {
        $where = implode(' OR ', array_map(function ($c) { return "$c LIKE ?"; }, $cols));
        $n += (int)q("SELECT COUNT(*) FROM $table WHERE $where", array_fill(0, count($cols), $like))->fetchColumn();
    }
    return $n;
}

function admin_actor_label(): string {
    if (!empty($_SESSION['admin_email'])) return (string)$_SESSION['admin_email'];
    return cfg('admin_email') ?: 'admin';
}

function audit_log($action, $entity_type, $entity_id = null, $detail = '') {
    $actor = admin_actor_label();
    try {
        q('INSERT INTO admin_audit_log (action, entity_type, entity_id, detail, actor, created_at) VALUES (?,?,?,?,?,?)', [
            substr((string)$action, 0, 64),
            substr((string)$entity_type, 0, 64),
            $entity_id ? (int)$entity_id : null,
            (string)$detail,
            substr((string)$actor, 0, 120),
            date('Y-m-d H:i:s'),
        ]);
    } catch (Throwable $e) {
        // Non-fatal so admin flows never fail if log write encounters an issue.
    }
}

maintenance_enforce();
