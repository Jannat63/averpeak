<?php
const SITE = 'https://averpeak.com';
date_default_timezone_set('Asia/Dhaka');

function config() { static $c; if ($c === null) $c = is_file(__DIR__ . '/data/config.php') ? require __DIR__ . '/data/config.php' : []; return $c; }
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
        return $db;
    }
        $db = new PDO('sqlite:' . __DIR__ . '/data/blog.sqlite', null, null, $opts);
        $db->exec("CREATE TABLE IF NOT EXISTS posts (id INTEGER PRIMARY KEY, title TEXT, slug TEXT UNIQUE, excerpt TEXT, body TEXT, seo_title TEXT, meta_description TEXT, keyword TEXT, category TEXT, tags TEXT, old_slugs TEXT, canonical TEXT, image TEXT, image_alt TEXT, author TEXT, noindex INTEGER, status TEXT, published_at TEXT, updated_at TEXT)");
        $db->exec("CREATE TABLE IF NOT EXISTS settings (k TEXT PRIMARY KEY, v TEXT)");
        if (!in_array('featured', array_column($db->query('PRAGMA table_info(posts)')->fetchAll(), 'name'))) $db->exec('ALTER TABLE posts ADD COLUMN featured INTEGER DEFAULT 0');
    return $db;
}
function q($sql, $args = []) { $s = db()->prepare($sql); $s->execute($args); return $s; }
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function live() { return q("SELECT * FROM posts WHERE status='published' AND published_at<=? ORDER BY published_at DESC", [date('Y-m-d H:i')])->fetchAll(); }

function cfg($k) {
    $d = ['banner_title' => 'SEO & digital marketing insights', 'banner_text' => 'Practical guides to help your business get found.', 'author_name' => 'Siam Samin', 'author_job' => 'SEO Expert & Digital Marketing Consultant', 'author_url' => 'https://siamsamin.com/'];
    $v = q('SELECT v FROM settings WHERE k=?', [$k])->fetchColumn();
    return $v === false ? ($d[$k] ?? '') : $v;
}
function absolute($u) { return strpos($u, '/') === 0 ? SITE . $u : $u; }
function minutes($text) { return max(1, (int)ceil(count(preg_split('~\s+~u', trim(strip_tags((string)$text)), -1, PREG_SPLIT_NO_EMPTY)) / 200)); }
function img($src, $alt, $extra = 'loading="lazy"') {
    $size = preg_match('~^/blog/uploads/[\w.-]+$~', $src) && is_file(__DIR__ . '/..' . $src) ? getimagesize(__DIR__ . '/..' . $src) : false;
    return '<img src="' . h($src) . '" alt="' . h($alt) . '" ' . ($size ? $size[3] . ' ' : '') . $extra . '>';
}
function make_slug($text) {
    $words = preg_split('~[^a-z0-9]+~', strtolower(str_replace(["'", "’"], '', $text)), -1, PREG_SPLIT_NO_EMPTY);
    $words = array_diff($words, ['a', 'an', 'the', 'of', 'to', 'in', 'on', 'for', 'and', 'or', 'is', 'are', 'your', 'with']);
    return rtrim(substr(implode('-', $words), 0, 60), '-');
}

// Simple writing format: ## heading, ### subheading, "- " list, **bold**, [text](url), ![alt](url)
function clean($html) {
    $allow = array_flip(explode(' ', 'p br h2 h3 h4 h5 h6 strong b em i u s sub sup a ul ol li blockquote pre code hr img figure figcaption table thead tbody tfoot tr th td caption colgroup col span div iframe video source'));
    $attrs = array_flip(explode(' ', 'href src alt title width height class style target rel colspan rowspan id controls allowfullscreen'));
    $d = new DOMDocument();
    @$d->loadHTML('<?xml encoding="utf-8"?><div id="root">' . $html . '</div>');
    foreach (iterator_to_array($d->getElementsByTagName('*')) as $el) {
        $tag = $el->nodeName;
        if ($tag === 'html' || $tag === 'body' || $el->getAttribute('id') === 'root' || !$el->parentNode) continue;
        if (in_array($tag, ['script', 'style', 'object', 'embed', 'form'])) { $el->parentNode->removeChild($el); continue; }
        if (!isset($allow[$tag])) { while ($el->firstChild) $el->parentNode->insertBefore($el->firstChild, $el); $el->parentNode->removeChild($el); continue; }
        foreach (iterator_to_array($el->attributes) as $a) {
            if (!isset($attrs[$a->name]) || (in_array($a->name, ['href', 'src']) && !preg_match('~^(https?://|/|#|mailto:|tel:)~i', trim($a->value)))) $el->removeAttribute($a->name);
        }
        if ($tag === 'iframe' && !preg_match('~^https://(www\.)?(youtube(-nocookie)?\.com/embed/|player\.vimeo\.com/)~', $el->getAttribute('src'))) $el->parentNode->removeChild($el);
        elseif ($tag === 'img') $el->setAttribute('loading', 'lazy');
        elseif ($tag === 'a' && $el->getAttribute('target') === '_blank') $el->setAttribute('rel', 'noopener');
    }
    $out = ''; foreach ($d->getElementsByTagName('div')->item(0)->childNodes as $n) $out .= $d->saveHTML($n);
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
        if (preg_match('~^(##|###) (.+)$~', $b, $m)) { $n = strlen($m[1]); $out .= "<h$n>" . $inline($m[2]) . "</h$n>"; }
        elseif (strpos($b, '- ') === 0) { $out .= '<ul>'; foreach (explode("\n", $b) as $l) $out .= '<li>' . $inline(preg_replace('~^- ~', '', $l)) . '</li>'; $out .= '</ul>'; }
        else $out .= '<p>' . nl2br($inline($b)) . '</p>';
    }
    return $out;
}

function page_top($title, $desc, $canonical, $head = '') { ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($title) ?></title><meta name="description" content="<?= h($desc) ?>"><link rel="canonical" href="<?= h($canonical) ?>">
<meta property="og:title" content="<?= h($title) ?>"><meta property="og:description" content="<?= h($desc) ?>"><meta property="og:url" content="<?= h($canonical) ?>">
<link rel="icon" href="/assets/img/favicon.svg"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Newsreader:ital,wght@0,500;0,600;1,400&display=swap"><link rel="stylesheet" href="/assets/css/ds.css?v=1"><link rel="alternate" type="application/rss+xml" title="Averpeak Blog" href="/blog/feed.xml"></head>
<body><header class="wrap top"><a class="logo" href="/">Averpeak</a><nav aria-label="Main"><a href="/blog/">Blog</a><details class="menu"><summary aria-label="Menu">≡</summary><div><a href="/">Home</a><a href="/blog/author?who=ahsan">Ahsan Jannat</a><a href="/blog/author">Siam</a><a href="/#privacy">Privacy</a></div></details></nav></header><main>
<?php }
function page_end() { echo '</main><footer class="foot"><div class="wrap"><div class="row"><strong>Averpeak</strong><span>A shared portfolio by Ahsan Jannat and Siam.</span><a href="/blog/">Blog</a><a href="/blog/feed.xml">RSS</a><a href="/#privacy">Privacy</a></div><p class="credit">Designed and developed by Ahsan Jannat<a href="https://www.linkedin.com/in/ahsan-jannat/" target="_blank" rel="noopener" aria-label="Ahsan Jannat on LinkedIn" title="LinkedIn"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M4 9h4v12H4zM6 3a2.3 2.3 0 110 4.600A2.300 2.300 0 016 3zM10 9h3.800v1.700c.600-1 1.900-2 3.800-2 3 0 3.900 1.900 3.900 4.800V21h-4v-6.600c0-1.500-.300-2.600-1.800-2.600-1.600 0-1.900 1.200-1.900 2.700V21h-3.800z"/></svg></a><a href="https://ahsan-jannat.netlify.app/" target="_blank" rel="noopener" aria-label="Ahsan Jannat portfolio" title="Portfolio"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/></svg></a></p></div></footer></body></html>'; }
function author($key) {
    $who = $key === 'ahsan' ? 'ahsan' : 'siam'; $pre = $who === 'ahsan' ? 'ahsan_' : 'author_';
    $d = $who === 'ahsan' ? ['name' => 'Ahsan Jannat', 'job' => 'SEO · AEO · GEO · Meta Ads', 'url' => 'https://ahsan-jannat.netlify.app/', 'linkedin' => 'https://www.linkedin.com/in/ahsan-jannat/'] : [];
    $a = []; foreach (['name', 'job', 'bio', 'url', 'linkedin', 'photo'] as $k) $a[$k] = cfg($pre . $k) ?: ($d[$k] ?? '');
    $a['page'] = '/blog/author' . ($who === 'ahsan' ? '?who=ahsan' : '');
    return $a;
}
