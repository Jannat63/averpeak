<?php
require __DIR__ . '/lib.php';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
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
$lock = __DIR__ . '/data/fails';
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
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Admin sign in | Averpeak</title><link rel="icon" href="/assets/img/favicon.svg"><link rel="stylesheet" href="/assets/css/styles.css"><link rel="stylesheet" href="/blog/admin.css"></head><body class="login"><main class="login-card"><a class="brand" href="/">averpeak</a><h1>' . ($setup ? 'Create your admin account' : 'Welcome back') . '</h1><p>' . ($setup ? 'This is done once.' : 'Sign in to manage your blog.') . '</p>';
    if ($msg) echo '<p class="alert" role="alert">' . h($msg) . '</p>';
    if (!$ready) echo '<p class="alert">Database not set up. Create blog/data/config.php on the server (see README).</p>';
    else {
        echo '<form method="post">' . $token . '<label>Email<input type="email" name="email" autocomplete="username" required></label><label>Password<input type="password" name="password" id="pw" autocomplete="' . ($setup ? 'new' : 'current') . '-password" required></label><label class="check"><input type="checkbox" onchange="document.getElementById(\'pw\').type=this.checked?\'text\':\'password\'"> Show password</label>';
        if ($setup && !$local) echo '<label>Setup key<input type="password" name="setup_key" required></label>';
        echo '<button class="btn" name="login">' . ($setup ? 'Create account' : 'Sign in') . '</button></form>';
    }
    echo '<a href="/blog/">Back to the blog</a></main></body></html>'; exit;
}
if ($post && isset($_POST['password_change'])) {
    if (password_verify($_POST['current'], $hash) && strlen($_POST['new']) >= 10) { set_value('admin_hash', password_hash($_POST['new'], PASSWORD_DEFAULT)); $msg = 'Password changed.'; }
    else $msg = 'Password not changed: check the current one; the new one needs 10+ characters.';
}
function store_image($key) {
    $f = $_FILES[$key]['tmp_name'] ?? '';
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!$f || filesize($f) > 2000000 || !isset($types[$type = mime_content_type($f)])) return '';
    $name = (make_slug(pathinfo($_FILES[$key]['name'], PATHINFO_FILENAME)) ?: 'image') . '-' . bin2hex(random_bytes(3)) . '.' . $types[$type];
    return move_uploaded_file($f, __DIR__ . '/uploads/' . $name) ? '/blog/uploads/' . $name : '';
}
if ($post && isset($_FILES['inline'])) { header('Content-Type: application/json'); echo json_encode(['url' => store_image('inline')]); exit; }
if ($post && isset($_POST['settings'])) {
    foreach (['banner_title', 'banner_text', 'author_name', 'author_job', 'author_bio', 'author_url', 'author_linkedin', 'author_facebook', 'author_x', 'author_about', 'author_expertise', 'author_seo_title', 'author_meta'] as $k) q('REPLACE INTO settings VALUES (?,?)', [$k, trim($_POST[$k] ?? '')]);
    foreach (['banner_image', 'author_photo'] as $k) if ($u = store_image($k)) q('REPLACE INTO settings VALUES (?,?)', [$k, $u]);
    $msg = 'Settings saved. Images must be JPG, PNG or WebP under 2 MB.';
}
if ($post && isset($_POST['logout'])) { session_destroy(); header('Location: /admin'); exit; }
if ($post && isset($_POST['delete'])) { q('DELETE FROM posts WHERE id=?', [$_POST['id']]); header('Location: /admin'); exit; }
$fields = ['title', 'slug', 'excerpt', 'body', 'seo_title', 'meta_description', 'keyword', 'category', 'tags', 'old_slugs', 'canonical', 'image', 'image_alt', 'status', 'published_at'];
$id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
$p = $id ? q('SELECT * FROM posts WHERE id=?', [$id])->fetch() : false;
$p = $p ?: array_fill_keys($fields, '') + ['noindex' => 0, 'featured' => 0];
if (isset($_GET['preview']) && $p) { page_top('Preview', '', SITE . '/blog/'); echo '<p><a href="/admin?id=' . $id . '">Back to editor</a></p><h1>' . h($p['title']) . '</h1>' . ($p['image'] ? '<img src="' . h($p['image']) . '" alt="' . h($p['image_alt']) . '">' : '') . render($p['body']); page_end(); exit; }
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
    if (!empty($_FILES['upload']['name'])) { if ($u = store_image('upload')) $p['image'] = $u; else $msg = 'Image skipped: JPG, PNG or WebP under 2 MB only. '; }
    $cols = array_merge($fields, ['noindex', 'featured', 'updated_at']);
    $p['updated_at'] = date('Y-m-d H:i');
    $vals = array_map(function ($c) use ($p) { return $p[$c]; }, $cols);
    try {
        if ($id) q('UPDATE posts SET ' . implode('=?,', $cols) . '=? WHERE id=?', array_merge($vals, [$id]));
        else { q('INSERT INTO posts (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', $vals); $id = (int)db()->lastInsertId(); }
        $msg .= 'Saved.';
    } catch (PDOException $e) { $msg = 'Not saved: that URL slug is already used.'; }
}
function field($label, $name, $p, $extra = '') { echo "<label>$label<input name=\"$name\" value=\"" . h($p[$name]) . "\" $extra></label>"; }
function area($label, $name, $p, $extra = '') { echo "<label>$label<textarea name=\"$name\" $extra>" . h($p[$name]) . '</textarea></label>'; }
$now = date('Y-m-d H:i');
$count = function ($sql, $a = []) { return (int)q("SELECT COUNT(*) FROM posts WHERE $sql", $a)->fetchColumn(); };
echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Dashboard | Averpeak</title><link rel="icon" href="/assets/img/favicon.svg"><link rel="stylesheet" href="/assets/css/styles.css"><link rel="stylesheet" href="/blog/admin.css"></head><body class="dash"><aside><a class="brand" href="/admin">averpeak</a><a href="#editor">Write</a><a href="#posts">Posts</a><a href="#profile">Banner and author</a><a href="#media">Media</a><a href="#security">Security</a><a href="/blog/">View blog ↗</a><form method="post">' . $token . '<button name="logout">Sign out</button></form></aside><main>';
if ($msg) echo '<p class="alert" role="status">' . h($msg) . '</p>';
echo '<div class="stats">';
foreach (['Published' => $count("status='published' AND published_at<=?", [$now]), 'Scheduled' => $count("status='published' AND published_at>?", [$now]), 'Drafts' => $count("status='draft'")] as $l => $n) echo "<div><strong>$n</strong>$l</div>";
echo '</div><section id="editor"><h2>' . ($id ? 'Edit post' : 'New post') . '</h2>' . ($id ? '<p><a href="/admin">Start a new post</a></p>' : '');
echo '<form method="post" action="/admin" enctype="multipart/form-data">' . $token . '<input type="hidden" name="id" value="' . $id . '">';
field('Title', 'title', $p, 'required');
field('URL slug (blank = from title)', 'slug', $p);
area('Excerpt', 'excerpt', $p);
area('Content (## heading, - list, **bold**, [text](url))', 'body', $p, 'rows="18" required');
field('Category', 'category', $p);
field('Tags (comma separated)', 'tags', $p);
echo '<label>Insert image into content (at cursor)<input type="file" id="inline" accept="image/*"></label>';
echo '<label><input type="checkbox" name="featured"' . ($p['featured'] ? ' checked' : '') . '> Feature on blog hub (newest 3 show)</label>';
echo '<h2>SEO</h2>';
field('SEO title (about 60 characters)', 'seo_title', $p, 'maxlength="70"');
area('Meta description (about 155 characters)', 'meta_description', $p, 'maxlength="170"');
field('Focus keyword (your own note)', 'keyword', $p);
field('Canonical URL (blank = this post)', 'canonical', $p, 'type="url"');
field('Featured image path or URL', 'image', $p);
echo '<label>Or upload an image<input type="file" name="upload" accept="image/*"></label>';
field('Image alt text', 'image_alt', $p);
echo '<label><input type="checkbox" name="noindex"' . ($p['noindex'] ? ' checked' : '') . '> Hide from search engines (noindex)</label>';
echo '<h2>Publish</h2><label>Status<select name="status"><option value="draft">Draft</option><option value="published"' . ($p['status'] === 'published' ? ' selected' : '') . '>Published</option></select></label>';
echo '<label>Publish date, Dhaka time (future = scheduled)<input type="datetime-local" name="published_at" value="' . h(str_replace(' ', 'T', $p['published_at'])) . '"></label><button name="save">Save</button></form>';
if ($id) echo '<p><a href="/admin?preview=1&amp;id=' . $id . '">Preview saved version</a></p>';
echo '</section><section id="posts"><h2>All posts</h2>';
foreach (q('SELECT id,title,status,published_at FROM posts ORDER BY id DESC') as $r) {
    $state = $r['status'] === 'published' && $r['published_at'] > date('Y-m-d H:i') ? 'scheduled' : $r['status'];
    echo '<form method="post" onsubmit="return confirm(\'Delete this post?\')">' . $token . '<input type="hidden" name="id" value="' . $r['id'] . '"><a href="/admin?id=' . $r['id'] . '">' . h($r['title']) . "</a> ($state) <button name=\"delete\">Delete</button></form>";
}
echo <<<'JS'
<script>
document.getElementById('inline').onchange = async function () {
  if (!this.files[0]) return;
  const data = new FormData(); data.append('csrf', document.querySelector('[name=csrf]').value); data.append('inline', this.files[0]);
  try {
    const url = (await (await fetch('/admin', { method: 'POST', body: data })).json()).url;
    if (!url) throw 0;
    const alt = (prompt('Describe the image (alt text)') || '').replace(/[\[\]]/g, '');
    const box = document.querySelector('[name=body]');
    box.setRangeText('\n\n![' + alt + '](' + url + ')\n\n', box.selectionStart, box.selectionEnd, 'end');
  } catch (e) { alert('Upload failed: JPG, PNG or WebP under 2 MB only.'); }
  this.value = '';
};
</script>
JS;
echo '</section><section id="profile"><h2>Banner and author</h2><form method="post" enctype="multipart/form-data">' . $token;
foreach (['banner_title' => 'Banner title', 'banner_text' => 'Banner text', 'author_name' => 'Author name', 'author_job' => 'Job title', 'author_bio' => 'Bio', 'author_url' => 'Personal website URL', 'author_linkedin' => 'LinkedIn URL', 'author_facebook' => 'Facebook URL', 'author_x' => 'X URL', 'author_expertise' => 'Expertise (comma separated)', 'author_seo_title' => 'Author page SEO title', 'author_meta' => 'Author page meta description'] as $k => $l) echo "<label>$l<input name=\"$k\" value=\"" . h(cfg($k)) . '"></label>';
echo '<label>Author page content (## heading, - list, **bold**, [text](url))<textarea name="author_about" rows="10">' . h(cfg('author_about')) . '</textarea></label><p><a href="/blog/author">View author page</a></p>';
echo '<label>Banner image (1600×600)<input type="file" name="banner_image" accept="image/*"></label><label>Author photo<input type="file" name="author_photo" accept="image/*"></label><button name="settings">Save settings</button></form>';
echo '</section><section id="media"><h2>Media library</h2>';
foreach (glob(__DIR__ . '/uploads/*.{jpg,png,webp}', GLOB_BRACE) as $file) { $u = '/blog/uploads/' . basename($file); echo '<p><img src="' . $u . '" alt="" width="120"><br><code>![description](' . $u . ')</code></p>'; }
echo '</section><section id="security"><h2>Change password</h2><form method="post">' . $token . '<label>Current<input type="password" name="current" required></label><label>New<input type="password" name="new" minlength="10" required></label><button name="password_change">Change</button></form>';
echo '</section></main></body></html>';

