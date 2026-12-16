<?php
require __DIR__ . '/lib.php';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
header('X-Robots-Tag: noindex');
$hashFile = __DIR__ . '/data/hash';
$plain = __DIR__ . '/data/password.txt';
if (is_file($plain) && strlen($pw = trim(file_get_contents($plain))) >= 10) { file_put_contents($hashFile, password_hash($pw, PASSWORD_DEFAULT)); unlink($plain); }
$_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(16));
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post && !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) exit('Session expired. Go back and reload.');
$token = '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
$msg = '';
if ($post && isset($_POST['login'])) {
    if (is_file($hashFile) && password_verify($_POST['password'], file_get_contents($hashFile))) { session_regenerate_id(true); $_SESSION['in'] = true; header('Location: admin.php'); exit; }
    sleep(2); $msg = 'Wrong password.';
}
if (empty($_SESSION['in'])) {
    page_top('Blog admin', '', SITE . '/blog/admin.php');
    echo '<h1>Sign in</h1><p>' . (is_file($hashFile) ? h($msg) : 'First run: create blog/data/password.txt on the server with a password of 10+ characters, then reload.') . '</p><form method="post">' . $token . '<label>Password<input type="password" name="password" required></label><button name="login">Sign in</button></form>';
    page_end(); exit;
}
if ($post && isset($_POST['logout'])) { session_destroy(); header('Location: admin.php'); exit; }
if ($post && isset($_POST['delete'])) { q('DELETE FROM posts WHERE id=?', [$_POST['id']]); header('Location: admin.php'); exit; }
$fields = ['title', 'slug', 'excerpt', 'body', 'seo_title', 'meta_description', 'keyword', 'category', 'tags', 'old_slugs', 'canonical', 'image', 'image_alt', 'author', 'status', 'published_at'];
$id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
$p = $id ? q('SELECT * FROM posts WHERE id=?', [$id])->fetch() : false;
$p = $p ?: array_fill_keys($fields, '') + ['noindex' => 0];
if ($post && isset($_POST['password_change'])) {
    if (password_verify($_POST['current'], file_get_contents($hashFile)) && strlen($_POST['new']) >= 10) { file_put_contents($hashFile, password_hash($_POST['new'], PASSWORD_DEFAULT)); $msg = 'Password changed.'; }
    else $msg = 'Password not changed: check the current one; the new one needs 10+ characters.';
}
if (isset($_GET['preview']) && $p) { page_top('Preview', '', SITE . '/blog/'); echo '<p><a href="admin.php?id=' . $id . '">Back to editor</a></p><h1>' . h($p['title']) . '</h1>' . ($p['image'] ? '<img src="' . h($p['image']) . '" alt="' . h($p['image_alt']) . '">' : '') . render($p['body']); page_end(); exit; }
if ($post && isset($_POST['save'])) {
    $before = $p['slug']; $old = (string)$p['old_slugs'];
    foreach ($fields as $f) $p[$f] = trim($_POST[$f] ?? '');
    $p['old_slugs'] = $old;
    $p['noindex'] = isset($_POST['noindex']) ? 1 : 0;
    $p['slug'] = trim(preg_replace('~[^a-z0-9]+~', '-', strtolower($p['slug'] ?: $p['title'])), '-') ?: 'post-' . time();
    if ($before && $before !== $p['slug']) $p['old_slugs'] = trim("$old $before");
    $p['status'] = $p['status'] === 'published' ? 'published' : 'draft';
    $p['published_at'] = str_replace('T', ' ', $p['published_at']) ?: date('Y-m-d H:i');
    $p['author'] = $p['author'] ?: 'Siam Samin';
    if (!empty($_FILES['upload']['tmp_name'])) {
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $type = mime_content_type($_FILES['upload']['tmp_name']);
        if (isset($types[$type])) { $name = bin2hex(random_bytes(8)) . '.' . $types[$type]; if (move_uploaded_file($_FILES['upload']['tmp_name'], __DIR__ . '/uploads/' . $name)) $p['image'] = '/blog/uploads/' . $name; }
        else $msg = 'Image skipped: use JPG, PNG or WebP. ';
    }
    $cols = array_merge($fields, ['noindex', 'updated_at']);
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
page_top('Blog admin', '', SITE . '/blog/admin.php');
echo '<form method="post">' . $token . '<a href="admin.php">New post</a> <button name="logout">Sign out</button></form><p>' . h($msg) . '</p>';
echo '<form method="post" action="admin.php" enctype="multipart/form-data">' . $token . '<input type="hidden" name="id" value="' . $id . '">';
field('Title', 'title', $p, 'required');
field('URL slug (blank = from title)', 'slug', $p);
area('Excerpt', 'excerpt', $p);
area('Content (## heading, - list, **bold**, [text](url))', 'body', $p, 'rows="18" required');
field('Category', 'category', $p);
field('Tags (comma separated)', 'tags', $p);
echo '<h2>SEO</h2>';
field('SEO title (about 60 characters)', 'seo_title', $p, 'maxlength="70"');
area('Meta description (about 155 characters)', 'meta_description', $p, 'maxlength="170"');
field('Focus keyword (your own note)', 'keyword', $p);
field('Canonical URL (blank = this post)', 'canonical', $p, 'type="url"');
field('Featured image path or URL', 'image', $p);
echo '<label>Or upload an image<input type="file" name="upload" accept="image/*"></label>';
field('Image alt text', 'image_alt', $p);
field('Author', 'author', $p);
echo '<label><input type="checkbox" name="noindex"' . ($p['noindex'] ? ' checked' : '') . '> Hide from search engines (noindex)</label>';
echo '<h2>Publish</h2><label>Status<select name="status"><option value="draft">Draft</option><option value="published"' . ($p['status'] === 'published' ? ' selected' : '') . '>Published</option></select></label>';
echo '<label>Publish date, Dhaka time (future = scheduled)<input type="datetime-local" name="published_at" value="' . h(str_replace(' ', 'T', $p['published_at'])) . '"></label><button name="save">Save</button></form>';
if ($id) echo '<p><a href="admin.php?preview=1&amp;id=' . $id . '">Preview saved version</a></p>';
echo '<h2>All posts</h2>';
foreach (q('SELECT id,title,status,published_at FROM posts ORDER BY id DESC') as $r) {
    $state = $r['status'] === 'published' && $r['published_at'] > date('Y-m-d H:i') ? 'scheduled' : $r['status'];
    echo '<form method="post" onsubmit="return confirm(\'Delete this post?\')">' . $token . '<input type="hidden" name="id" value="' . $r['id'] . '"><a href="admin.php?id=' . $r['id'] . '">' . h($r['title']) . "</a> ($state) <button name=\"delete\">Delete</button></form>";
}
echo '<h2>Media library</h2>';
foreach (glob(__DIR__ . '/uploads/*.{jpg,png,webp}', GLOB_BRACE) as $file) { $u = '/blog/uploads/' . basename($file); echo '<p><img src="' . $u . '" alt="" width="120"><br><code>![description](' . $u . ')</code></p>'; }
echo '<h2>Change password</h2><form method="post">' . $token . '<label>Current<input type="password" name="current" required></label><label>New<input type="password" name="new" minlength="10" required></label><button name="password_change">Change</button></form>';
page_end();
