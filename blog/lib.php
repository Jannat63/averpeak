<?php
const SITE = 'https://averpeak.com';
date_default_timezone_set('Asia/Dhaka');

function db() {
    static $db;
    if (!$db) {
        $db = new PDO('sqlite:' . __DIR__ . '/data/blog.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $db->exec("CREATE TABLE IF NOT EXISTS posts (id INTEGER PRIMARY KEY, title TEXT, slug TEXT UNIQUE, excerpt TEXT, body TEXT, seo_title TEXT, meta_description TEXT, keyword TEXT, category TEXT, tags TEXT, old_slugs TEXT, canonical TEXT, image TEXT, image_alt TEXT, author TEXT, noindex INTEGER, status TEXT, published_at TEXT, updated_at TEXT)");
    }
    return $db;
}
function q($sql, $args = []) { $s = db()->prepare($sql); $s->execute($args); return $s; }
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function live() { return q("SELECT * FROM posts WHERE status='published' AND published_at<=? ORDER BY published_at DESC", [date('Y-m-d H:i')])->fetchAll(); }

// Simple writing format: ## heading, ### subheading, "- " list, **bold**, [text](url), ![alt](url)
function render($text) {
    $inline = function ($s) {
        $s = h($s);
        $url = '((?:https?://|/)[^\s)]+)';
        $s = preg_replace("~!\[([^\]]*)\]\($url\)~", '<img src="$2" alt="$1" loading="lazy">', $s);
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
<meta property="og:title" content="<?= h($title) ?>"><meta property="og:description" content="<?= h($desc) ?>"><meta property="og:url" content="<?= h($canonical) ?>"><?= $head ?>
<link rel="icon" href="/assets/img/favicon.svg"><link rel="stylesheet" href="/assets/css/styles.css"><link rel="stylesheet" href="/blog/blog.css"><link rel="alternate" type="application/rss+xml" title="Averpeak Blog" href="/blog/feed.xml"></head>
<body><header class="blog-bar wrap"><a href="/">averpeak</a><nav><a href="/blog/">Blog</a> <a href="https://siamsamin.com/">Portfolio ↗</a></nav></header><main class="wrap blog">
<?php }
function page_end() { echo '</main></body></html>'; }
