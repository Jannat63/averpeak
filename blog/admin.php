<?php
require __DIR__ . '/lib.php';
require __DIR__ . '/admin-cs.php';
require __DIR__ . '/admin-pages.php';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https']);
session_start();
header('X-Robots-Tag: noindex');
if (strpos($_SERVER['REQUEST_URI'], '/blog/admin.php') === 0) { header('Location: /admin', true, 301); exit; }
$local = PHP_SAPI === 'cli-server';
$ready = config() || $local;
$hash = $ready ? cfg('admin_hash') : '';
function set_value($k, $v) { q('REPLACE INTO settings VALUES (?,?)', [$k, $v]); }
$_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(16));
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post && !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) exit('Session expired. Go back and reload.');
$token = '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
$msg = '';
$lock = __DIR__ . '/data/fails-' . substr(hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . __DIR__), 0, 12);
$fails = is_file($lock) && filemtime($lock) > time() - 900 ? (int)file_get_contents($lock) : 0;
if ($post && isset($_POST['login']) && $ready) {
    $email = strtolower(trim($_POST['email'] ?? '')); $pw = (string)($_POST['password'] ?? '');
    $ok = false;
    if ($fails >= 5) $msg = 'Too many attempts. Try again in 15 minutes.';
    elseif ($hash) { $ok = hash_equals(cfg('admin_email'), $email) && password_verify($pw, $hash); if (!$ok) $msg = 'Email or password is incorrect.'; }
    elseif (!$local && (strlen(config()['setup_key'] ?? '') < 12 || !hash_equals(config()['setup_key'], (string)($_POST['setup_key'] ?? '')))) $msg = 'Setup key is incorrect (it needs 12+ characters in config.php).';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 10) $msg = 'Enter a valid email and a password of 10+ characters.';
    else { set_value('admin_email', $email); set_value('admin_hash', password_hash($pw, PASSWORD_DEFAULT)); $ok = true; }
    if ($ok) { session_regenerate_id(true); $_SESSION['in'] = true; @unlink($lock); header('Location: /admin'); exit; }
    if ($fails < 5) { file_put_contents($lock, $fails + 1); sleep(1); }
}
if (empty($_SESSION['in'])) {
    $setup = $ready && !$hash;
    $mailIco = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6" stroke-linecap="round"/></svg>';
    $lockIco = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 018 0v3" stroke-linecap="round"/></svg>';
    $eyeIco = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6z"/><circle cx="12" cy="12" r="2.8"/></svg>';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Admin sign in | Averpeak</title><link rel="icon" href="/assets/img/favicon.svg"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Newsreader:ital,wght@0,500;0,600;1,400;1,500&display=swap"><link rel="stylesheet" href="/blog/admin.css?v=10"><script src="/assets/js/theme.js?v=2"></script><script src="/assets/js/motion.js?v=6" defer></script></head><body class="login">';
    echo '<div class="login-art" role="complementary" aria-label="Averpeak Digital Growth Consultancy">';
    echo '<svg class="login-art-bg" viewBox="0 0 640 800" fill="none" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><circle cx="480" cy="140" r="220" fill="#9bd6c9" fill-opacity=".11"/><circle cx="490" cy="640" r="260" fill="#286f64" fill-opacity=".28"/><polygon points="270,800 450,210 640,340 640,800" fill="#0d221c" fill-opacity=".72"/><polygon points="450,210 640,340 640,800 450,800" fill="#173830" fill-opacity=".68"/><g stroke="#f6f4ee" stroke-opacity=".12" stroke-width="1.5"><line x1="450" y1="210" x2="450" y2="800"/><line x1="350" y1="490" x2="640" y2="610"/><line x1="310" y1="620" x2="640" y2="730"/><line x1="535" y1="270" x2="535" y2="800"/></g></svg>';
    echo '<a class="login-brand" href="/"><svg viewBox="0 0 28 28" width="28" height="28" aria-hidden="true"><rect width="28" height="28" rx="6" fill="#f6f4ee"/><path d="M6.5 20L14 7.5L21.5 20H17.8L14 13.5L10.2 20H6.5Z" fill="#142e27"/><circle cx="14" cy="18.5" r="2" fill="#286f64"/></svg><span>Averpeak</span></a>';
    echo '<div class="login-art-copy"><h2>Strategies, experiments and <em>real growth.</em></h2><span class="login-art-rule" aria-hidden="true"></span><p>A digital growth consultancy helping businesses grow sustainably through SEO, AEO, GEO and paid acquisition.</p></div>';
    echo '<div class="login-pillars">';
    echo '<div class="login-pillar"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M4 19h16M7 16v-4M12 16V9M17 16V6" stroke-linecap="round"/><path d="M6 10l5-4 4 2 4-4" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Data-Driven Strategy</span></div>';
    echo '<div class="login-pillar"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3.5"/><path d="M12 4v2M20 12h-2" stroke-linecap="round"/></svg><span>Performance Focused</span></div>';
    echo '<div class="login-pillar"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M7 13l3 3 7-7" stroke-linecap="round" stroke-linejoin="round"/><rect x="3" y="4" width="18" height="16" rx="3"/></svg><span>Long-Term Partnership</span></div>';
    echo '</div></div>';
    echo '<div class="login-stage"><svg class="login-stage-arc" viewBox="0 0 500 500" fill="none" aria-hidden="true"><circle cx="420" cy="70" r="240" stroke="currentColor" stroke-width="1"/><circle cx="80" cy="460" r="200" stroke="currentColor" stroke-width="1"/></svg>';
    echo '<div class="login-topbar"><a class="login-home-top" href="/">← Back to Home</a></div>';
    echo '<main class="login-card"><h1>' . ($setup ? 'Create your account' : 'Welcome back') . '</h1><p class="login-sub">' . ($setup ? 'This is done once.' : 'Sign in to manage your website and projects.') . '</p>';
    if ($msg) echo '<p class="alert" role="alert">' . h($msg) . '</p>';
    if (!$ready) echo '<p class="alert">Database not set up. Create blog/data/config.php on the server (see README).</p>';
    else {
        echo '<form method="post">' . $token;
        echo '<label>Email<span class="login-field"><span class="login-field-ico">' . $mailIco . '</span><input type="email" name="email" placeholder="you@domain.com" autocomplete="username" required></span></label>';
        echo '<label>Password<span class="login-field"><span class="login-field-ico">' . $lockIco . '</span><input type="password" name="password" id="pw" placeholder="Enter your password" autocomplete="' . ($setup ? 'new' : 'current') . '-password" required><button type="button" class="pw-eye" aria-label="Show password" aria-pressed="false" onclick="var i=document.getElementById(\'pw\'),c=document.getElementById(\'pw-chk\'),s=i.type===\'password\';i.type=s?\'text\':\'password\';if(c)c.checked=s;this.setAttribute(\'aria-pressed\',s?\'true\':\'false\');">' . $eyeIco . '</button></span></label>';
        echo '<div class="login-meta-row"><label class="check"><input type="checkbox" id="pw-chk" onchange="var i=document.getElementById(\'pw\');i.type=this.checked?\'text\':\'password\';var e=document.querySelector(\'.pw-eye\');if(e)e.setAttribute(\'aria-pressed\',this.checked?\'true\':\'false\');"> Show password</label></div>';
        if ($setup && !$local) echo '<label>Setup key<span class="login-field"><span class="login-field-ico">' . $lockIco . '</span><input type="password" name="setup_key" placeholder="12+ character setup key" required></span></label>';
        echo '<button class="btn login-submit" name="login">' . ($setup ? 'Create account' : 'Sign In') . ' <span aria-hidden="true">→</span></button></form>';
    }
    echo '<a class="login-back-bottom" href="/">← Back to the website</a></main></div></body></html>'; exit;
}
if ($post && isset($_POST['password_change'])) {
    $curOk = !$hash || password_verify((string)($_POST['current'] ?? ''), $hash);
    if ($curOk && strlen((string)($_POST['new'] ?? '')) >= 10) {
        $newHash = password_hash($_POST['new'], PASSWORD_DEFAULT);
        set_value('admin_hash', $newHash);
        $hash = $newHash;
        audit_log('password_change', 'security');
        $msg = 'Password changed.';
    } else {
        $msg = 'Password not changed: check the current one; the new one needs 10+ characters.';
    }
}
function store_image($key) {
    $err = '';
    return store_media_upload($key, $err);
}
if ($post && isset($_FILES['inline'])) { header('Content-Type: application/json'); echo json_encode(['url' => store_image('inline')]); exit; }
handle_cs_admin_actions($msg, $post);
handle_page_actions($msg, $post);
if (isset($_GET['done']) && !$msg) $msg = 'Page saved.';
if (isset($_GET['post_saved']) && !$msg) { $msg = $_SESSION['flash'] ?? 'Post saved.'; unset($_SESSION['flash']); }
if (isset($_GET['saved']) && !$msg) { $msg = $_SESSION['flash'] ?? 'Case study saved.'; unset($_SESSION['flash']); }
if ($post && isset($_POST['settings'])) {
    foreach (['author_name', 'author_job', 'author_bio', 'ahsan_name', 'ahsan_job', 'ahsan_bio', 'ahsan_url', 'ahsan_linkedin', 'ahsan_facebook', 'ahsan_x', 'ahsan_about', 'ahsan_expertise', 'ahsan_seo_title', 'ahsan_meta', 'author_url', 'author_linkedin', 'author_facebook', 'author_x', 'author_about', 'author_expertise', 'author_seo_title', 'author_meta'] as $k) q('REPLACE INTO settings VALUES (?,?)', [$k, trim($_POST[$k] ?? '')]);
    $imgErr = '';
    foreach (['author_photo', 'ahsan_photo'] as $k) {
        $oneErr = '';
        if ($u = store_media_upload($k, $oneErr)) q('REPLACE INTO settings VALUES (?,?)', [$k, $u]);
        elseif ($oneErr) $imgErr .= $oneErr . ' ';
    }
    audit_log('update', 'settings', null, 'Author profiles updated');
    discovery_sync_static();
    $msg = trim($imgErr . 'Settings saved.');
}
if ($post && isset($_POST['logout'])) { session_destroy(); header('Location: /admin'); exit; }
if ($post && isset($_POST['remove'])) { $f = __DIR__ . '/uploads/' . basename($_POST['remove']); if (preg_match('~\.(jpg|png|webp|avif)$~', $f) && is_file($f)) { unlink($f); audit_log('delete_media', 'media', null, basename($f)); } header('Location: /admin?view=media'); exit; }
if ($post && isset($_POST['delete'])) { q('DELETE FROM posts WHERE id=?', [$_POST['id']]); audit_log('delete', 'post', (int)$_POST['id']); discovery_sync_static(); header('Location: /admin?view=posts'); exit; }
$fields = ['title', 'slug', 'excerpt', 'body', 'seo_title', 'meta_description', 'keyword', 'category', 'tags', 'old_slugs', 'canonical', 'image', 'image_alt', 'author', 'status', 'published_at'];
$id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
$p = $id ? q('SELECT * FROM posts WHERE id=?', [$id])->fetch() : false;
$p = $p ?: array_fill_keys($fields, '') + ['noindex' => 0, 'featured' => 0];
if (isset($_GET['preview']) && $id && $p) { page_top('Preview', '', SITE . '/blog/'); echo '<div class="wrap page"><p><a class="text-link" href="/admin?view=write&amp;id=' . $id . '">← Back to editor</a></p><h1>' . h($p['title']) . '</h1>' . ($p['image'] ? '<img src="' . h($p['image']) . '" alt="' . h($p['image_alt']) . '">' : '') . render($p['body']) . '</div>'; page_end(); exit; }
if ($post && isset($_POST['save'])) {
    $before = $p['slug']; $old = (string)$p['old_slugs'];
    foreach ($fields as $f) $p[$f] = trim($_POST[$f] ?? '');
    $p['old_slugs'] = $old;
    $p['noindex'] = isset($_POST['noindex']) ? 1 : 0;
    $base = make_slug($p['slug'] ?: $p['title']) ?: 'post-' . time();
    $p['slug'] = $base;
    for ($n = 2; $p['slug'] === 'author' || q('SELECT 1 FROM posts WHERE slug=? AND id<>?', [$p['slug'], $id])->fetch(); $n++) $p['slug'] = "$base-$n";
    $p['featured'] = isset($_POST['featured']) ? 1 : 0;
    if ($before && $before !== $p['slug']) $p['old_slugs'] = trim("$old $before");
    $p['status'] = $p['status'] === 'published' ? 'published' : 'draft';
    $p['published_at'] = str_replace('T', ' ', $p['published_at']) ?: date('Y-m-d H:i');
    $uploadErr = '';
    if (!empty($_FILES['upload']['name'])) {
        if ($u = store_media_upload('upload', $uploadErr)) $p['image'] = $u;
        else $msg = ($uploadErr ?: 'Image skipped: JPG, PNG, WebP or AVIF under 4 MB only.') . ' ';
    }
    $cols = array_merge($fields, ['noindex', 'featured', 'updated_at']);
    $p['updated_at'] = date('Y-m-d H:i');
    $vals = array_map(function ($c) use ($p) { return $p[$c]; }, $cols);
    try {
        if ($id) {
            q('UPDATE posts SET ' . implode('=?,', $cols) . '=? WHERE id=?', array_merge($vals, [$id]));
            audit_log('update', 'post', $id, $p['title']);
        } else {
            q('INSERT INTO posts (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', $vals);
            $id = (int)db()->lastInsertId();
            audit_log('create', 'post', $id, $p['title']);
        }
        $_SESSION['flash'] = trim($msg . ' Post saved.');
        discovery_sync_static();
        header('Location: /admin?view=write&id=' . $id . '&post_saved=1');
        exit;
    } catch (PDOException $e) { $msg = 'Not saved: that URL slug is already used.'; }
}
function field($label, $name, $p, $extra = '') { echo "<label>$label<input name=\"$name\" value=\"" . h($p[$name]) . "\" $extra></label>"; }
function area($label, $name, $p, $extra = '') { echo "<label>$label<textarea name=\"$name\" $extra>" . h($p[$name]) . '</textarea></label>'; }
$now = date('Y-m-d H:i');
$views = [
    'dashboard' => 'Dashboard',
    'case-studies' => 'Case Studies',
    'write-case-study' => 'New Case Study',
    'cs-categories' => 'CS Categories',
    'posts' => 'Blog Posts',
    'write' => 'Write Post',
    'appearance' => 'Authors',
    'media' => 'Media',
    'pages' => 'Pages',
    'messages' => 'Messages',
    'activity' => 'Activity',
    'security' => 'Security',
];
$view = isset($views[$_GET['view'] ?? '']) ? $_GET['view'] : ($id ? 'write' : 'dashboard');
function state($r, $now) { return $r['status'] !== 'published' ? 'Draft' : ($r['published_at'] > $now ? 'Scheduled' : 'Published'); }
function table($rows, $token, $now) {
    if (!$rows) { echo '<div class="none"><p>No posts here yet.</p><a class="btn" href="/admin?view=write">Write a post</a></div>'; return; }
    echo '<div class="scroll"><table><thead><tr><th>Title</th><th>Author</th><th>Category</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead><tbody>';
    foreach ($rows as $r) { $s = state($r, $now); $au = author($r['author'] ?? 'ahsan');
        echo '<tr><td><a href="/admin?view=write&amp;id=' . $r['id'] . '"><strong>' . h($r['title']) . '</strong></a></td><td>' . h($au['name']) . '</td><td>' . h($r['category'] ?: '—') . '</td><td><span class="tag ' . $s . '">' . $s . '</span></td><td>' . h(substr((string)$r['published_at'], 0, 10)) . '</td><td><form method="post" action="/admin?view=posts" onsubmit="return confirm(\'Delete this post? This cannot be undone.\')">' . $token . '<input type="hidden" name="id" value="' . $r['id'] . '">'
            . ($s === 'Published' ? '<a href="/blog/' . h($r['slug']) . '" target="_blank">View</a>' : '<a href="/admin?preview=1&amp;id=' . $r['id'] . '" target="_blank">Preview</a>') . '<button class="danger" name="delete">Delete</button></form></td></tr>';
    }
    echo '</tbody></table></div>';
}
echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . $views[$view] . ' | Averpeak admin</title><link rel="icon" href="/assets/img/favicon.svg"><link rel="stylesheet" href="/blog/admin.css?v=10"><script src="/assets/js/theme.js?v=2"></script><script src="/assets/js/motion.js?v=6" defer></script></head><body class="dash"><aside><a class="brand" href="/admin">averpeak</a><nav>';
$groups = ['case-studies' => 'Case studies', 'posts' => 'Blog', 'appearance' => 'Site', 'activity' => 'System'];
foreach ($views as $k => $l) echo (isset($groups[$k]) ? '<span class="group">' . $groups[$k] . '</span>' : '') . '<a href="/admin?view=' . $k . '"' . ($k === $view ? ' aria-current="page"' : '') . '>' . $l . '</a>';
echo '</nav><a href="/">View site ↗</a><a href="/services">View services ↗</a><a href="/case-studies/">View case studies ↗</a><a href="/blog/">View blog ↗</a><form method="post">' . $token . '<button name="logout">Sign out</button></form></aside><main><header><h1>' . ($view === 'write' && $id ? 'Edit post' : ($view === 'write-case-study' && !empty($_GET['id']) ? 'Edit case study' : $views[$view])) . '</h1><div class="head-actions">' . ($view === 'write-case-study' ? '' : '<a class="btn" href="/admin?view=write-case-study">New case study</a>') . ($view === 'write' ? '' : '<a class="btn" href="/admin?view=write">New post</a>') . '</div></header>';
if ($msg) echo '<p class="alert" role="status">' . h($msg) . '</p>';
$list = 'SELECT id,title,slug,author,category,status,published_at FROM posts';
if ($view === 'dashboard') {
    $count = function ($w, $a = []) { return (int)q("SELECT COUNT(*) FROM posts WHERE $w", $a)->fetchColumn(); };
    $csCount = function ($w, $a = []) { return (int)q("SELECT COUNT(*) FROM case_studies WHERE $w", $a)->fetchColumn(); };
    $msgCount = (int)q('SELECT COUNT(*) FROM messages')->fetchColumn();
    $pgCount = (int)q("SELECT COUNT(*) FROM pages WHERE status='published'")->fetchColumn();
    echo '<div class="stats">';
    foreach ([
        'CS Published' => $csCount("status='published' AND published_at<=?", [$now]),
        'CS Drafts' => $csCount("status='draft'"),
        'Blog Published' => $count("status='published' AND published_at<=?", [$now]),
        'Blog Scheduled' => $count("status='published' AND published_at>?", [$now]),
        'Blog Drafts' => $count("status='draft'"),
        'Pages Live' => $pgCount,
        'Messages' => $msgCount,
    ] as $l => $n) echo "<div><strong>$n</strong>$l</div>";
    echo '</div><section><h2>Recent Case Studies</h2>';
    $recentCs = q("SELECT s.*, c.name AS category_name FROM case_studies s LEFT JOIN case_study_categories c ON c.id=s.category_id ORDER BY s.id DESC LIMIT 5")->fetchAll();
    if (!$recentCs) echo '<div class="none"><p>No case studies yet.</p><a class="btn" href="/admin?view=write-case-study">Create your first case study</a></div>';
    else {
        echo '<div class="scroll"><table><thead><tr><th>Title</th><th>Lead</th><th>Category</th><th>Status</th><th>Updated</th><th>Action</th></tr></thead><tbody>';
        foreach ($recentCs as $rc) { $cst = cs_state($rc, $now); $ldSp = author($rc['lead_specialist'] ?? 'ahsan'); echo '<tr><td><a href="/admin?view=write-case-study&amp;id=' . (int)$rc['id'] . '"><strong>' . h($rc['title']) . '</strong></a></td><td>' . h($ldSp['name']) . '</td><td>' . h($rc['category_name'] ?: '—') . '</td><td><span class="tag ' . $cst . '">' . $cst . '</span></td><td>' . h(substr((string)$rc['updated_at'], 0, 10)) . '</td><td><a href="/admin?view=write-case-study&amp;id=' . (int)$rc['id'] . '">Edit</a></td></tr>'; }
        echo '</tbody></table></div>';
    }
    echo '</section><section><h2>Recent Blog Posts</h2>'; table(q("$list ORDER BY id DESC LIMIT 5")->fetchAll(), $token, $now); echo '</section>';
} elseif ($view === 'case-studies') {
    render_cs_list_view($token, $now);
} elseif ($view === 'write-case-study') {
    render_cs_editor_view($token);
} elseif ($view === 'cs-categories') {
    render_cs_categories_view($token);
} elseif ($view === 'pages') {
    render_pages_view($token);
} elseif ($view === 'messages') {
    render_messages_view($token);
} elseif ($view === 'activity') {
    echo '<section><div class="scroll"><table><thead><tr><th>When</th><th>Who</th><th>Action</th><th>Item</th><th>Detail</th></tr></thead><tbody>';
    foreach (q('SELECT * FROM admin_audit_log ORDER BY id DESC LIMIT 100') as $r) echo '<tr><td>' . h($r['created_at']) . '</td><td>' . h($r['actor']) . '</td><td>' . h(str_replace('_', ' ', $r['action'])) . '</td><td>' . h(str_replace('_', ' ', $r['entity_type'])) . '</td><td>' . h($r['detail']) . '</td></tr>';
    echo '</tbody></table></div></section>';
} elseif ($view === 'posts') {
    $find = trim((string)($_GET['q'] ?? ''));
    echo '<section><form class="find" action="/admin"><input type="hidden" name="view" value="posts"><input type="search" name="q" value="' . h($find) . '" placeholder="Search by title" aria-label="Search by title"><button>Search</button></form>';
    table(q("$list WHERE title LIKE ? ORDER BY id DESC", ["%$find%"])->fetchAll(), $token, $now); echo '</section>';
} elseif ($view === 'write') {
    echo '<form class="editor" method="post" action="/admin?view=write" enctype="multipart/form-data">' . $token . '<input type="hidden" name="id" value="' . $id . '"><div><section>';
    field('Title', 'title', $p, 'required');
    echo '<label>Content<textarea name="body" id="body" rows="24">' . h($p['body'] === '' ? '' : render($p['body'])) . '</textarea></label>';
    area('Excerpt (shown on blog cards)', 'excerpt', $p, 'rows="3"');
    echo '</section><section><h2>Search engine preview</h2><div class="serp"><small id="su"></small><b id="st"></b><p id="sd"></p></div>';
    field('URL slug (blank = from title)', 'slug', $p);
    field('SEO title (aim for about 60 characters)', 'seo_title', $p, 'maxlength="70"');
    area('Meta description (aim for about 155 characters)', 'meta_description', $p, 'maxlength="170" rows="3"');
    echo '<details><summary>Advanced</summary>';
    field('Focus keyword (your own note)', 'keyword', $p);
    field('Canonical URL (blank = this post)', 'canonical', $p, 'type="url"');
    echo '<label class="check"><input type="checkbox" name="noindex"' . ($p['noindex'] ? ' checked' : '') . '> Hide from search engines</label></details></section></div><div><section><h2>SEO checklist</h2><ul id="checks"></ul><p id="words"></p></section><section><h2>Publish</h2><label>Author<select name="author"><option value="ahsan"' . ($p['author'] !== 'siam' ? ' selected' : '') . '>Ahsan Jannat</option><option value="siam"' . ($p['author'] === 'siam' ? ' selected' : '') . '>Siam Samin</option></select></label><label>Status<select name="status"><option value="draft">Draft</option><option value="published"' . ($p['status'] === 'published' ? ' selected' : '') . '>Published</option></select></label><label>Date, Dhaka time (future = scheduled)<input type="datetime-local" name="published_at" value="' . h(str_replace(' ', 'T', (string)$p['published_at'])) . '"></label><label class="check"><input type="checkbox" name="featured"' . ($p['featured'] ? ' checked' : '') . '> Show first on blog hub</label><button class="btn" name="save">Save post</button>' . ($id ? '<p><a href="/admin?preview=1&amp;id=' . $id . '">Preview saved version</a></p>' : '') . '</section><section><h2>Feature image</h2>' . ($p['image'] ? '<img class="thumb" src="' . h($p['image']) . '" alt="">' : '');
    echo '<label>Upload (under 4 MB)<input type="file" name="upload" accept="image/*"></label>';
    field('Or image path or URL', 'image', $p);
    field('Alt text', 'image_alt', $p);
    echo '</section><section><h2>Organise</h2>';
    field('Category', 'category', $p, 'list="cats"');
    echo '<datalist id="cats">'; foreach (q("SELECT DISTINCT category FROM posts WHERE category<>''") as $c) echo '<option value="' . h($c['category']) . '">'; echo '</datalist>';
    field('Tags (comma separated)', 'tags', $p);
    echo '</section></div></form>';
    echo <<<'JS'
<script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.6/tinymce.min.js" referrerpolicy="origin"></script>
<script>
const form = document.querySelector('.editor'), f = n => form.querySelector('[name=' + n + ']');
let dirty = false;
function update() {
  const ed = window.tinymce && tinymce.get('body');
  const doc = new DOMParser().parseFromString(ed ? ed.getContent() : f('body').value, 'text/html');
  const words = (doc.body.textContent.trim().match(/\S+/g) || []).length;
  const title = f('seo_title').value || f('title').value, desc = f('meta_description').value, key = f('keyword').value.trim().toLowerCase();
  const stEl = document.getElementById('st'), suEl = document.getElementById('su'), sdEl = document.getElementById('sd'), checksEl = document.getElementById('checks');
  stEl.textContent = title || 'Post title';
  suEl.textContent = 'averpeak.com/blog/' + (f('slug').value || 'your-post');
  sdEl.textContent = desc || f('excerpt').value || 'Add a meta description.';
  checksEl.replaceChildren(...[
    ['SEO title is 30 to 60 characters', title.length >= 30 && title.length <= 60],
    ['Meta description is 120 to 160 characters', desc.length >= 120 && desc.length <= 160],
    ['Focus keyword is in the title', key && title.toLowerCase().includes(key)],
    ['Content has a subheading', doc.querySelector('h2,h3')],
    ['Content has an internal link', doc.querySelector('a[href^="/"],a[href*="averpeak.com"]')],
    ['All content images have alt text', !doc.querySelector('img:not([alt]),img[alt=""]')],
    ['Feature image has alt text', f('image_alt').value]
  ].map(([text, ok]) => { const li = document.createElement('li'); li.className = ok ? 'ok' : ''; li.textContent = (ok ? '✓ ' : '○ ') + text; return li; }));
  document.getElementById('words').textContent = words + ' words · ' + Math.max(1, Math.ceil(words / 200)) + ' min read';
}
const changed = () => { dirty = true; update(); };
form.addEventListener('input', changed); form.addEventListener('submit', () => dirty = false);
addEventListener('beforeunload', e => { if (dirty) e.preventDefault(); });
addEventListener('keydown', e => { if ((e.ctrlKey || e.metaKey) && e.key === 's') { e.preventDefault(); form.querySelector('[name=save]').click(); } });
if (window.tinymce) tinymce.init({ skin: document.documentElement.dataset.theme === 'dark' ? 'oxide-dark' : 'oxide',
  selector: '#body', height: 680, menubar: 'file edit view insert format tools table help', branding: false, promotion: false,
  plugins: 'advlist anchor autolink autosave charmap code codesample emoticons fullscreen help image insertdatetime link lists media nonbreaking preview quickbars searchreplace table visualblocks wordcount',
  toolbar: 'undo redo restoredraft | blocks | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | blockquote hr | link anchor image media table | statsrow stepslist | codesample emoticons charmap | removeformat | searchreplace visualblocks code preview fullscreen help',
  toolbar_mode: 'wrap',  block_formats: 'Paragraph=p; Heading 2=h2; Heading 3=h3; Heading 4=h4; Preformatted=pre',
  relative_urls: false, remove_script_host: true, convert_urls: false, image_caption: true, image_advtab: true, autosave_interval: '20s', autosave_retention: '1440m',
  autosave_prefix: 'post-' + f('id').value + '-',
  content_style: (document.documentElement.dataset.theme === 'dark' ? 'body{background:#1a1e1b;color:#eaede7}a{color:#6cc0ae}' : '') + '.stats-row{display:flex;gap:2rem;background:#f1f0e9;padding:1rem}.steps li{background:#f1f0e9;margin:.4rem 0;padding:.5rem}body{font:17px/1.75 system-ui,sans-serif;max-width:720px;margin:1rem auto;padding:0 1rem}img{max-width:100%;height:auto}',
  images_upload_handler: async blob => {
    const data = new FormData(); data.append('csrf', f('csrf').value); data.append('inline', blob.blob(), blob.filename());
    const url = (await (await fetch('/admin', { method: 'POST', body: data })).json()).url;
    if (!url) throw 'Use a JPG, PNG or WebP under 4 MB.';
    return url;
  },
  setup: ed => { ed.ui.registry.addButton('statsrow', { text: 'Stats box', onAction: () => ed.insertContent('<div class="stats-row"><div><strong>Value</strong><br>Label</div><div><strong>Value</strong><br>Label</div><div><strong>Value</strong><br>Label</div></div><p></p>') }); ed.ui.registry.addButton('stepslist', { text: 'Step cards', onAction: () => ed.insertContent('<ol class="steps"><li>First step</li><li>Second step</li></ol><p></p>') }); ed.on('input change undo redo', changed); ed.on('init', update); }
});
update();
</script>
JS;
} elseif ($view === 'appearance') {
    echo '<form method="post" action="/admin?view=appearance" enctype="multipart/form-data">' . $token;
    $group = function ($title, $items) { echo "<section><h2>$title</h2>"; foreach ($items as $k => $l) echo "<label>$l<input name=\"$k\" value=\"" . h(cfg($k)) . '"></label>'; };
    $group('Ahsan Jannat', ['ahsan_name' => 'Name', 'ahsan_job' => 'Expertise line (shown on homepage)', 'ahsan_bio' => 'Short bio', 'ahsan_expertise' => 'Expertise (comma separated)', 'ahsan_url' => 'Portfolio URL', 'ahsan_linkedin' => 'LinkedIn URL', 'ahsan_facebook' => 'Facebook URL', 'ahsan_x' => 'X URL', 'ahsan_seo_title' => 'SEO title', 'ahsan_meta' => 'Meta description']);
    echo '<label>Photo<input type="file" name="ahsan_photo" accept="image/*"></label><label>Author page content<textarea name="ahsan_about" rows="8">' . h(cfg('ahsan_about')) . '</textarea></label><p><a href="/blog/author?who=ahsan">View author page</a></p></section>';
    $group('Siam Samin', ['author_name' => 'Name', 'author_job' => 'Expertise line (shown on homepage)', 'author_bio' => 'Short bio', 'author_expertise' => 'Expertise (comma separated)']);
    echo '<label>Photo<input type="file" name="author_photo" accept="image/*"></label><label>Author page content<textarea name="author_about" rows="8">' . h(cfg('author_about')) . '</textarea></label><p><a href="/blog/author">View author page</a></p></section>';
    $group('Siam Samin — Links &amp; SEO', ['author_url' => 'Website URL', 'author_linkedin' => 'LinkedIn URL', 'author_facebook' => 'Facebook URL', 'author_x' => 'X URL', 'author_seo_title' => 'SEO title', 'author_meta' => 'Meta description']);
    echo '</section><button class="btn" name="settings">Save changes</button></form>';
} elseif ($view === 'media') {
    echo '<section><div class="media">';
    $files = glob(__DIR__ . '/uploads/*.{jpg,png,webp,avif}', GLOB_BRACE) ?: [];
    foreach ($files as $file) { $n = basename($file); $u = '/blog/uploads/' . $n;
        $refs = image_refs($n);
        echo '<figure><img src="' . h($u) . '" alt="" loading="lazy"><input readonly aria-label="Image path" value="' . h($u) . '" onclick="this.select()"><p class="media-note">' . ($refs ? "Used in $refs item(s)" : 'Not referenced') . '</p><form method="post" action="/admin?view=media" onsubmit="return confirm(\'' . ($refs ? "Warning: this image is referenced in $refs item(s). Delete anyway?" : 'Delete this image?') . '\')">' . $token . '<button class="danger" name="remove" value="' . h($n) . '">Delete</button></form></figure>';
    }
    echo '</div>' . ($files ? '' : '<div class="none"><p>No images yet. Add one while writing a post or case study.</p></div>') . '</section>';
} else {
    echo '<section><h2>Change password</h2><form method="post" action="/admin?view=security">' . $token . '<label>Current password<input type="password" name="current" autocomplete="current-password" required></label><label>New password (10+ characters)<input type="password" name="new" minlength="10" autocomplete="new-password" required></label><button class="btn" name="password_change">Change password</button></form></section>';
}
echo '</main></body></html>';
