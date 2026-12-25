<?php
define('NO_ANALYTICS', true); // never track the admin area
require __DIR__ . '/lib.php';
require __DIR__ . '/admin-cs.php';
require __DIR__ . '/admin-pages.php';
require_once __DIR__ . '/admin-media.php';
require_once __DIR__ . '/admin-menu.php';
require __DIR__ . '/gemini.php';
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
define('ADMIN_SESSION_IDLE_TTL', 3600);  // 60 minutes idle timeout
define('ADMIN_SESSION_MAX_TTL', 28800);  // 8 hours absolute session limit
@ini_set('session.use_strict_mode', '1');
@ini_set('session.use_only_cookies', '1');
@ini_set('session.gc_maxlifetime', (string)ADMIN_SESSION_MAX_TTL);
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Strict', 'secure' => $isHttps]);
session_start();
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, no-cache, must-revalidate, private');
header('Pragma: no-cache');
header('Expires: 0');
header('X-Frame-Options: DENY');
if (strpos($_SERVER['REQUEST_URI'], '/blog/admin.php') === 0) { header('Location: /admin', true, 301); exit; }
$local = PHP_SAPI === 'cli-server';
$ready = config() || $local;
$hash = $ready ? cfg('admin_hash') : '';
function set_value($k, $v) { q('REPLACE INTO settings VALUES (?,?)', [$k, $v]); }
function admin_session_expired_message(string $code): string {
    if ($code === 'idle') return 'Your session timed out after 60 minutes of inactivity. Please sign in again.';
    if ($code === 'max') return 'Your 8-hour session limit has been reached. Please sign in again.';
    return 'Your admin session has expired. Please sign in again.';
}
function admin_session_evaluate(array $sess, int $now): array {
    if (empty($sess['in'])) {
        return ['active' => false, 'code' => 'none', 'idle_remaining' => 0, 'abs_remaining' => 0];
    }
    $loginAt = (int)($sess['login_at'] ?? 0);
    $lastActive = (int)($sess['last_active'] ?? 0);
    if ($loginAt <= 0 || $lastActive <= 0) {
        return ['active' => false, 'code' => 'expired', 'idle_remaining' => 0, 'abs_remaining' => 0];
    }
    $absAt = $loginAt + ADMIN_SESSION_MAX_TTL;
    $idleAt = $lastActive + ADMIN_SESSION_IDLE_TTL;
    if ($now >= $absAt || $now >= $idleAt) {
        $code = ($absAt <= $idleAt && $now >= $absAt) ? 'max' : 'idle';
        return ['active' => false, 'code' => $code, 'idle_remaining' => 0, 'abs_remaining' => 0];
    }
    $absLeft = max(0, $absAt - $now);
    $idleLeft = min($absLeft, max(0, $idleAt - $now));
    return ['active' => true, 'code' => 'ok', 'idle_remaining' => $idleLeft, 'abs_remaining' => $absLeft];
}
$nowTs = time();
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$postedCsrf = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';
$isAjaxReq = isset($_GET['session_ping']) || ($post && (isset($_POST['notif_mark_read']) || isset($_POST['gemini_action']) || isset($_FILES['inline']) || isset($_POST['session_touch'])));
$csrfOk = !$post || (!empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $postedCsrf));
$sessionState = admin_session_evaluate($_SESSION, $nowTs);
$expiredCode = '';
$msg = '';
if (!empty($_SESSION['in']) && !$sessionState['active']) {
    $expiredCode = $sessionState['code'];
    audit_log('session_expired', 'security', null, 'Session ended (' . $expiredCode . ')');
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
    $msg = admin_session_expired_message($expiredCode);
    if ($isAjaxReq) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'expired' => true, 'code' => $expiredCode, 'error' => $msg]);
        exit;
    }
    if ($post && !isset($_POST['login'])) {
        http_response_code(401);
    }
} elseif ($post && !$csrfOk) {
    if ($isAjaxReq) {
        http_response_code(empty($_SESSION['in']) ? 401 : 403);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'expired' => empty($_SESSION['in']), 'code' => 'expired', 'error' => 'Session expired. Please sign in again.']);
        exit;
    }
    if (empty($_SESSION['in']) && !isset($_POST['login'])) {
        http_response_code(401);
        $_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(16));
        $msg = admin_session_expired_message('expired');
    } else {
        http_response_code(403);
        exit('Session expired. Go back and reload.');
    }
}
$_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(16));
$token = '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
if (isset($_GET['session_ping'])) {
    header('Content-Type: application/json');
    if (empty($_SESSION['in']) || !$sessionState['active']) {
        http_response_code(401);
        $code = $expiredCode ?: 'expired';
        echo json_encode(['ok' => false, 'expired' => true, 'code' => $code, 'error' => admin_session_expired_message($code)]);
    } else {
        echo json_encode(['ok' => true, 'idle_remaining' => $sessionState['idle_remaining'], 'abs_remaining' => $sessionState['abs_remaining']]);
    }
    exit;
}
$lockSalt = cfg('form_secret') ?: __DIR__;
$lock = __DIR__ . '/data/fails-' . substr(hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . $lockSalt), 0, 16);
$fails = is_file($lock) && filemtime($lock) > time() - 900 ? (int)file_get_contents($lock) : 0;
if ($post && isset($_POST['login']) && $ready) {
    $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
    $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $setupKeyInput = is_string($_POST['setup_key'] ?? null) ? $_POST['setup_key'] : '';
    $ok = false;
    if ($fails >= 5) $msg = 'Too many attempts. Try again in 15 minutes.';
    elseif ($hash) { $ok = hash_equals((string)cfg('admin_email'), $email) && password_verify($pw, $hash); if (!$ok) $msg = 'Email or password is incorrect.'; }
    elseif (!$local && (strlen(config()['setup_key'] ?? '') < 12 || !hash_equals((string)config()['setup_key'], $setupKeyInput))) $msg = 'Setup key is incorrect (it needs 12+ characters in config.php).';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 10) $msg = 'Enter a valid email and a password of 10+ characters.';
    else { set_value('admin_email', $email); set_value('admin_hash', password_hash($pw, PASSWORD_DEFAULT)); $ok = true; }
    if ($ok) {
        session_regenerate_id(true);
        $_SESSION['in'] = true;
        $_SESSION['login_at'] = $nowTs;
        $_SESSION['last_active'] = $nowTs;
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
        @unlink($lock);
        audit_log('login', 'security');
        header('Location: /admin');
        exit;
    }
    if ($fails < 5) { file_put_contents($lock, (string)($fails + 1), LOCK_EX); sleep(1); }
}
if (empty($_SESSION['in'])) {
    if (!$msg && isset($_GET['expired'])) {
        $msg = admin_session_expired_message((string)$_GET['expired']);
    }
    $setup = $ready && !$hash;
    $mailIco = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6" stroke-linecap="round"/></svg>';
    $lockIco = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 018 0v3" stroke-linecap="round"/></svg>';
    $eyeIco = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6z"/><circle cx="12" cy="12" r="2.8"/></svg>';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Admin sign in | Averpeak</title>' . favicon_links() . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Newsreader:ital,wght@0,500;0,600;1,400;1,500&display=swap"><link rel="stylesheet" href="/blog/admin.css?v=21"><script src="/assets/js/theme.js?v=3"></script><script src="/assets/js/motion.js?v=9" defer></script></head><body class="login">';
    echo '<div class="login-art" role="complementary" aria-label="Averpeak Digital Growth Consultancy">';
    echo '<svg class="login-art-bg" viewBox="0 0 640 800" fill="none" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><circle cx="480" cy="140" r="220" fill="#53D6B0" fill-opacity=".12"/><circle cx="490" cy="640" r="260" fill="#024950" fill-opacity=".35"/><polygon points="270,800 450,210 640,340 640,800" fill="#0B1922" fill-opacity=".75"/><polygon points="450,210 640,340 640,800 450,800" fill="#142B3A" fill-opacity=".68"/><g stroke="#DCE8EF" stroke-opacity=".14" stroke-width="1.5"><line x1="450" y1="210" x2="450" y2="800"/><line x1="350" y1="490" x2="640" y2="610"/><line x1="310" y1="620" x2="640" y2="730"/><line x1="535" y1="270" x2="535" y2="800"/></g></svg>';
    echo '<a class="login-brand" href="/"><svg viewBox="0 0 28 28" width="28" height="28" aria-hidden="true"><rect width="28" height="28" rx="6" fill="#F6F4EF"/><path d="M6.5 20L14 7.5L21.5 20H17.8L14 13.5L10.2 20H6.5Z" fill="#142B3A"/><circle cx="14" cy="18.5" r="2" fill="#53D6B0"/></svg><span>Averpeak</span></a>';
    echo '<div class="login-art-copy"><h2>Strategies, experiments and <em>real growth.</em></h2><span class="login-art-rule" aria-hidden="true"></span><p>A digital growth consultancy helping businesses grow sustainably through SEO, AEO, GEO and paid acquisition.</p></div>';
    echo '<div class="login-pillars">';
    echo '<div class="login-pillar"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M4 19h16M7 16v-4M12 16V9M17 16V6" stroke-linecap="round"/><path d="M6 10l5-4 4 2 4-4" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Data-Driven Strategy</span></div>';
    echo '<div class="login-pillar"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3.5"/><path d="M12 4v2M20 12h-2" stroke-linecap="round"/></svg><span>Performance Focused</span></div>';
    echo '<div class="login-pillar"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M7 13l3 3 7-7" stroke-linecap="round" stroke-linejoin="round"/><rect x="3" y="4" width="18" height="16" rx="3"/></svg><span>Long-Term Partnership</span></div>';
    echo '</div></div>';
    echo '<div class="login-stage"><svg class="login-stage-arc" viewBox="0 0 500 500" fill="none" aria-hidden="true"><circle cx="420" cy="70" r="240" stroke="currentColor" stroke-width="1"/><circle cx="80" cy="460" r="200" stroke="currentColor" stroke-width="1"/></svg>';
    echo '<div class="login-topbar"><a class="login-home-top" href="/">← Back to website</a></div>';
    echo '<main class="login-card"><h1>' . ($setup ? 'Create your account' : 'Welcome back') . '</h1><p class="login-sub">' . ($setup ? 'This is done once.' : 'Sign in to manage your website and projects.') . '</p>';
    if ($msg) echo '<p class="alert" role="alert">' . h($msg) . '</p>';
    if (!$ready) echo '<p class="alert">Database not set up. Create blog/data/config.php on the server (see README).</p>';
    else {
        echo '<form method="post">' . $token;
        echo '<label>Email<span class="login-field"><span class="login-field-ico">' . $mailIco . '</span><input type="email" name="email" placeholder="you@domain.com" autocomplete="username" autofocus required></span></label>';
        echo '<label>Password<span class="login-field"><span class="login-field-ico">' . $lockIco . '</span><input type="password" name="password" id="pw" placeholder="Enter your password" autocomplete="' . ($setup ? 'new' : 'current') . '-password" required><button type="button" class="pw-eye" aria-label="Show password" aria-pressed="false" onclick="var i=document.getElementById(\'pw\'),c=document.getElementById(\'pw-chk\'),s=i.type===\'password\';i.type=s?\'text\':\'password\';if(c)c.checked=s;this.setAttribute(\'aria-pressed\',s?\'true\':\'false\');">' . $eyeIco . '</button></span></label>';
        if ($setup && !$local) echo '<label>Setup key<span class="login-field"><span class="login-field-ico">' . $lockIco . '</span><input type="password" name="setup_key" placeholder="12+ character setup key" required></span></label>';
        echo '<button class="btn login-submit" name="login">' . ($setup ? 'Create account' : 'Sign In') . ' <span aria-hidden="true">→</span></button></form>';
    }
    echo '</main></div></body></html>'; exit;
}
if ($post && isset($_POST['session_touch'])) {
    $_SESSION['last_active'] = $nowTs;
    $touched = admin_session_evaluate($_SESSION, $nowTs);
    header('Content-Type: application/json');
    echo json_encode(['ok' => true, 'idle_remaining' => $touched['idle_remaining'], 'abs_remaining' => $touched['abs_remaining']]);
    exit;
}
$_SESSION['last_active'] = $nowTs;
$sessionState = admin_session_evaluate($_SESSION, $nowTs);
if ($post && isset($_POST['password_change'])) {
    $curPw = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
    $newPw = is_string($_POST['new'] ?? null) ? $_POST['new'] : '';
    $curOk = !$hash || password_verify($curPw, $hash);
    if ($curOk && strlen($newPw) >= 10) {
        $newHash = password_hash($newPw, PASSWORD_DEFAULT);
        set_value('admin_hash', $newHash);
        $hash = $newHash;
        session_regenerate_id(true);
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
if ($post && isset($_POST['notif_mark_read'])) {
    header('Content-Type: application/json');
    $readKeys = json_decode((string)cfg('notif_read_keys'), true);
    if (!is_array($readKeys)) $readKeys = [];
    $allKeys = $_POST['keys'] ?? null;
    if (is_string($allKeys) && $allKeys !== '') {
        foreach (explode(',', $allKeys) as $k) {
            $k = trim($k);
            if ($k !== '' && preg_match('~^(msg|chat):\d+$~', $k) && !in_array($k, $readKeys, true)) $readKeys[] = $k;
        }
    } else {
        $one = trim((string)($_POST['key'] ?? ''));
        if ($one !== '' && preg_match('~^(msg|chat):\d+$~', $one) && !in_array($one, $readKeys, true)) $readKeys[] = $one;
    }
    $readKeys = array_slice($readKeys, -150);
    set_value('notif_read_keys', json_encode(array_values($readKeys)));
    echo json_encode(['ok' => true, 'count' => count($readKeys)]);
    exit;
}
if ($post && isset($_FILES['inline'])) { header('Content-Type: application/json'); echo json_encode(['url' => store_image('inline')]); exit; }
if ($post && isset($_POST['gemini_action'])) {
    header('Content-Type: application/json');
    $act = (string)$_POST['gemini_action'];
    $err = '';
    if ($act === 'optimize_post') {
        $res = gemini_optimize_post([
            'title' => (string)($_POST['title'] ?? ''),
            'body' => (string)($_POST['body'] ?? ''),
            'keyword' => (string)($_POST['keyword'] ?? ''),
            'has_image' => !empty($_POST['has_image']),
        ], $err);
        echo json_encode($res ? ['ok' => true, 'data' => $res] : ['ok' => false, 'error' => $err]);
    } elseif ($act === 'triage_enquiry') {
        $res = gemini_triage_enquiry([
            'name' => (string)($_POST['name'] ?? ''),
            'subject' => (string)($_POST['subject'] ?? ''),
            'message' => (string)($_POST['message'] ?? ''),
        ], $err);
        echo json_encode($res ? ['ok' => true, 'data' => $res] : ['ok' => false, 'error' => $err]);
    } else {
        echo json_encode(['ok' => false, 'error' => 'Unknown Gemini action.']);
    }
    exit;
}
if ($post && isset($_POST['gemini_save_key'])) {
    $newKey = trim(is_string($_POST['gemini_api_key'] ?? null) ? $_POST['gemini_api_key'] : '');
    if (isset($_POST['gemini_clear_key'])) {
        q("DELETE FROM settings WHERE k='gemini_api_key'");
        audit_log('update', 'security', null, 'Cleared Gemini API key');
        $msg = 'Saved Gemini API key removed.';
    } elseif ($newKey === '') {
        $msg = 'Paste a Gemini API key first, or click Remove saved key.';
    } else {
        set_value('gemini_api_key', $newKey);
        audit_log('update', 'security', null, 'Updated Gemini API key');
        $msg = 'Gemini API key saved securely.';
    }
}
if ($post && isset($_POST['gemini_test'])) {
    $gErr = '';
    if (gemini_test_connection($gErr)) {
        $msg = 'Gemini API connected cleanly (model: gemini-4-hydrogen).';
    } else {
        $msg = $gErr ?: 'Gemini connection test failed.';
    }
}
handle_cs_admin_actions($msg, $post);
handle_page_actions($msg, $post);
handle_media_actions($msg);
handle_branding_actions($msg);
handle_menu_actions($msg);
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
    // profile web addresses: letters, numbers and hyphens; one per person; old addresses keep redirecting
    $slugNote = '';
    foreach (['ahsan' => 'ahsan_', 'siam' => 'author_'] as $who => $pre) {
        $want = trim(preg_replace('~[^a-z0-9]+~', '-', strtolower((string)($_POST[$pre . 'slug'] ?? ''))), '-');
        $cur = author($who)['slug']; $otherWho = $who === 'ahsan' ? 'siam' : 'ahsan';
        if ($want === '' || $want === $cur) continue;
        if (strlen($want) > 60 || $want === author($otherWho)['slug']) { $slugNote .= ' Profile address for ' . author($who)['name'] . ' not changed: use a different address for each person.'; continue; }
        $old = trim((string)cfg($pre . 'old_slugs'));
        q('REPLACE INTO settings VALUES (?,?)', [$pre . 'old_slugs', trim($old . ' ' . $cur)]);
        q('REPLACE INTO settings VALUES (?,?)', [$pre . 'slug', $want]);
    }
    $msg = trim($imgErr . 'Settings saved.' . $slugNote);
}
if ($post && isset($_POST['logout'])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $sp = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $sp['path'] ?: '/', $sp['domain'] ?? '', !empty($sp['secure']), !empty($sp['httponly']));
    }
    session_destroy();
    header('Location: /admin');
    exit;
}
if ($post && isset($_POST['remove'])) {
    $rawRem = is_string($_POST['remove'] ?? null) ? basename($_POST['remove']) : '';
    $f = __DIR__ . '/uploads/' . $rawRem;
    if (preg_match('~^[a-z0-9._-]+\.(jpg|jpeg|png|webp|avif|gif|pdf|ico)$~i', $rawRem) && is_file($f)) { unlink($f); audit_log('delete_media', 'media', null, $rawRem); }
    header('Location: /admin?view=media'); exit;
}
if ($post && isset($_POST['delete_chat'])) {
    $cid = (int)($_POST['id'] ?? 0);
    if ($cid > 0) {
        q('DELETE FROM chat_messages WHERE session_id=?', [$cid]);
        q('DELETE FROM chat_sessions WHERE id=?', [$cid]);
        audit_log('delete', 'chat_session', $cid);
    }
    header('Location: /admin?view=conversations');
    exit;
}
if ($post && isset($_POST['delete'])) { $delId = (int)($_POST['id'] ?? 0); if ($delId > 0) { q('DELETE FROM posts WHERE id=?', [$delId]); audit_log('delete', 'post', $delId); discovery_sync_static(); } header('Location: /admin?view=posts'); exit; }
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
        $schemaErr = schema_save_selection('posts', $id);
        $_SESSION['flash'] = trim($msg . ' Post saved. ' . $schemaErr);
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
    'appearance' => 'Specialist profiles',
    'branding' => 'Branding',
    'menu' => 'Mega menu',
    'media' => 'Media library',
    'pages' => 'Pages',
    'videos' => 'Videos',
    'messages' => 'Messages',
    'conversations' => 'Conversations',
    'activity' => 'Activity',
    'security' => 'Security',
];
$view = isset($views[$_GET['view'] ?? '']) ? $_GET['view'] : ($id ? 'write' : 'dashboard');
$msgCount = (int)q('SELECT COUNT(*) FROM messages')->fetchColumn();
$chatCount = (int)q('SELECT COUNT(*) FROM chat_sessions')->fetchColumn();

$notifReadRaw = json_decode((string)cfg('notif_read_keys'), true);
if (!is_array($notifReadRaw)) $notifReadRaw = [];
$openNotifId = isset($_GET['open']) ? (int)$_GET['open'] : 0;
if ($openNotifId > 0 && ($view === 'messages' || $view === 'conversations')) {
    $openNotifKey = ($view === 'messages' ? 'msg:' : 'chat:') . $openNotifId;
    if (!in_array($openNotifKey, $notifReadRaw, true)) {
        $notifReadRaw[] = $openNotifKey;
        $notifReadRaw = array_slice($notifReadRaw, -150);
        set_value('notif_read_keys', json_encode(array_values($notifReadRaw)));
    }
}
$notifReadMap = array_flip($notifReadRaw);
$notifs = [];
try {
    foreach (q('SELECT id, name, subject, message, created_at FROM messages ORDER BY id DESC LIMIT 8')->fetchAll() as $nm) {
        $k = 'msg:' . (int)$nm['id'];
        $ts = !empty($nm['created_at']) ? (int)strtotime((string)$nm['created_at']) : 0;
        $notifs[] = [
            'key' => $k,
            'kind' => 'Message',
            'title' => (string)($nm['name'] ?: 'Contact enquiry'),
            'snippet' => trim((string)($nm['subject'] ?: $nm['message'])),
            'url' => '/admin?view=messages&open=' . (int)$nm['id'],
            'time' => $ts ? date('M j, g:i A', $ts) : '',
            'ts' => $ts,
            'read' => isset($notifReadMap[$k]),
        ];
    }
} catch (Throwable $e) {}
try {
    foreach (q('SELECT id, visitor_name, need, contact, updated_at FROM chat_sessions ORDER BY updated_at DESC, id DESC LIMIT 8')->fetchAll() as $nc) {
        $k = 'chat:' . (int)$nc['id'];
        $ts = !empty($nc['updated_at']) ? (int)strtotime((string)$nc['updated_at']) : 0;
        $snip = trim((string)(($nc['need'] ?: 'AI Chat') . ($nc['contact'] ? ' · ' . $nc['contact'] : '')));
        $notifs[] = [
            'key' => $k,
            'kind' => 'AI Chat',
            'title' => (string)($nc['visitor_name'] ?: 'Website Visitor'),
            'snippet' => $snip,
            'url' => '/admin?view=conversations&open=' . (int)$nc['id'],
            'time' => $ts ? date('M j, g:i A', $ts) : '',
            'ts' => $ts,
            'read' => isset($notifReadMap[$k]),
        ];
    }
} catch (Throwable $e) {}
usort($notifs, function ($a, $b) { return $b['ts'] <=> $a['ts']; });
$notifs = array_slice($notifs, 0, 12);
$unreadNotifs = count(array_filter($notifs, function ($n) { return empty($n['read']); }));

function admin_ico($k) {
    $icons = [
        'videos' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M10 9.5l5 2.5-5 2.5z"/></svg>',
        'dashboard' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6h-6v6H4a1 1 0 01-1-1v-9.5z" stroke-linejoin="round"/></svg>',
        'case-studies' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 012-2h4a2 2 0 012 2v2M3 12h18"/></svg>',
        'write-case-study' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M12 8v8M8 12h8" stroke-linecap="round"/></svg>',
        'cs-categories' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5 5-2z"/></svg>',
        'posts' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 4h8l4 4v12H7V4z"/><path d="M15 4v4h4M10 13h6M10 17h4" stroke-linecap="round"/></svg>',
        'write' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4L16.5 3.5z" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'branding' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3"/></svg>',
        'appearance' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M3 19c0-3 2.7-5 6-5s6 2 6 5" stroke-linecap="round"/><circle cx="17" cy="9.5" r="2.5"/><path d="M17.5 14c2.1.4 3.5 2 3.5 4.5" stroke-linecap="round"/></svg>',
        'media' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10" r="1.5"/><path d="M4 17l5-4 4 3 3-2.5 4 3.5" stroke-linejoin="round"/></svg>',
        'pages' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="5" y="4" width="14" height="16" rx="2"/><path d="M9 9h6M9 13h6M9 17h4" stroke-linecap="round"/></svg>',
        'messages' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6" stroke-linecap="round"/></svg>',
        'conversations' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 6h16v10H8l-4 4V6z" stroke-linejoin="round"/><path d="M8 10h8M8 13h5" stroke-linecap="round"/></svg>',
        'activity' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 12h4l2.5-6 3 12 2.5-6H20" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'security' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="M9.5 12l1.8 1.8 3.7-3.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'ext' => '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3.5 12h17M12 3c2.6 2.8 2.6 15.2 0 18M12 3c-2.6 2.8-2.6 15.2 0 18"/></svg>',
    ];
    return $icons[$k] ?? $icons['pages'];
}
function admin_date($raw) {
    $ts = $raw ? strtotime((string)$raw) : false;
    return $ts ? date('M j, Y', $ts) : '—';
}
function state($r, $now) { return $r['status'] !== 'published' ? 'Draft' : ($r['published_at'] > $now ? 'Scheduled' : 'Published'); }
function table($rows, $token, $now) {
    if (!$rows) { echo '<div class="none"><p>No posts here yet.</p><a class="btn" href="/admin?view=write">Write a post</a></div>'; return; }
    echo '<div class="scroll"><table><thead><tr><th>Title</th><th>Author</th><th>Category</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $s = state($r, $now); $au = author($r['author'] ?? 'ahsan');
        $thumb = !empty($r['image'])
            ? '<img class="tbl-thumb" src="' . h($r['image']) . '" alt="" loading="lazy">'
            : '<span class="tbl-thumb tbl-thumb-empty" aria-hidden="true">' . admin_ico('posts') . '</span>';
        echo '<tr><td><a class="tbl-title-link" href="/admin?view=write&amp;id=' . $r['id'] . '">' . $thumb . '<strong>' . h($r['title']) . '</strong></a></td>'
            . '<td>' . h($au['name']) . '</td>'
            . '<td>' . ($r['category'] ? '<span class="cat-pill">' . h($r['category']) . '</span>' : '—') . '</td>'
            . '<td><span class="tag ' . $s . '">' . $s . '</span></td>'
            . '<td class="tbl-date">' . h(admin_date($r['published_at'] ?? '')) . '</td>'
            . '<td><form method="post" action="/admin?view=posts" onsubmit="return confirm(\'Delete this post? This cannot be undone.\')">' . $token . '<input type="hidden" name="id" value="' . $r['id'] . '">'
            . ($s === 'Published' ? '<a href="/blog/' . h($r['slug']) . '" target="_blank">View</a>' : '<a href="/admin?preview=1&amp;id=' . $r['id'] . '" target="_blank">Preview</a>') . '<button class="danger" name="delete">Delete</button></form></td></tr>';
    }
    echo '</tbody></table></div>';
}

$quickIndex = [];
foreach ($views as $vk => $vl) $quickIndex[] = ['type' => 'Section', 'title' => $vl, 'url' => '/admin?view=' . $vk];
foreach (q("SELECT id, title FROM case_studies ORDER BY id DESC LIMIT 40")->fetchAll() as $qcs) $quickIndex[] = ['type' => 'Case Study', 'title' => $qcs['title'], 'url' => '/admin?view=write-case-study&id=' . (int)$qcs['id']];
foreach (q("SELECT id, title FROM posts ORDER BY id DESC LIMIT 40")->fetchAll() as $qp) $quickIndex[] = ['type' => 'Blog Post', 'title' => $qp['title'], 'url' => '/admin?view=write&id=' . (int)$qp['id']];
foreach (q("SELECT id, title FROM pages ORDER BY sort_order, id LIMIT 25")->fetchAll() as $qpg) $quickIndex[] = ['type' => 'Page', 'title' => $qpg['title'], 'url' => '/admin?view=pages&id=' . (int)$qpg['id']];

echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . $views[$view] . ' | Averpeak admin</title>' . favicon_links() . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Newsreader:ital,wght@0,500;0,600;1,400;1,500&display=swap"><link rel="stylesheet" href="/blog/admin.css?v=21"><script src="/assets/js/theme.js?v=3"></script><script src="/assets/js/motion.js?v=9" defer></script></head><body class="dash">';
echo '<aside><svg class="dash-side-bg" viewBox="0 0 260 260" fill="none" aria-hidden="true"><circle cx="40" cy="240" r="170" fill="#024950" fill-opacity=".35"/><circle cx="150" cy="260" r="110" stroke="#53D6B0" stroke-opacity=".18" stroke-width="1.5"/></svg>';
echo '<a class="brand" href="/admin"><svg viewBox="0 0 28 28" width="26" height="26" aria-hidden="true"><rect width="28" height="28" rx="6" fill="#F6F4EF"/><path d="M6.5 20L14 7.5L21.5 20H17.8L14 13.5L10.2 20H6.5Z" fill="#142B3A"/><circle cx="14" cy="18.5" r="2" fill="#53D6B0"/></svg><span>Averpeak</span></a><nav>';
$groups = ['case-studies' => 'Case studies', 'posts' => 'Blog', 'appearance' => 'Site', 'activity' => 'System'];
foreach ($views as $k => $l) {
    $badge = ($k === 'messages' && $msgCount > 0) ? '<span class="nav-badge">' . $msgCount . '</span>' : (($k === 'conversations' && $chatCount > 0) ? '<span class="nav-badge">' . $chatCount . '</span>' : '');
    echo (isset($groups[$k]) ? '<span class="group">' . $groups[$k] . '</span>' : '')
        . '<a href="/admin?view=' . $k . '"' . ($k === $view ? ' aria-current="page"' : '') . '>' . admin_ico($k) . '<span>' . $l . '</span>' . $badge . '</a>';
}
echo '<span class="group">Live site</span>';
echo '<a href="/" target="_blank">' . admin_ico('ext') . '<span>View site ↗</span></a>';
echo '<a href="/services" target="_blank">' . admin_ico('ext') . '<span>View services ↗</span></a>';
echo '<a href="/case-studies/" target="_blank">' . admin_ico('ext') . '<span>View case studies ↗</span></a>';
echo '<a href="/blog/" target="_blank">' . admin_ico('ext') . '<span>View blog ↗</span></a>';
echo '</nav><form class="side-logout" method="post">' . $token . '<button name="logout"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Sign out</span></button></form></aside>';

echo '<main><svg class="dash-bg-deco" viewBox="0 0 600 320" fill="none" aria-hidden="true"><circle cx="480" cy="40" r="220" fill="#024950" fill-opacity=".06"/><circle cx="330" cy="-20" r="170" stroke="#024950" stroke-opacity=".09" stroke-width="1.2"/></svg>';
echo '<div class="dash-topbar"><div class="dash-search-wrap"><svg class="dash-search-ico" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M16.5 16.5L21 21" stroke-linecap="round"/></svg><input type="search" id="dash-quick-search" placeholder="Search anything..." autocomplete="off" aria-label="Quick search admin"><kbd>Ctrl + K</kbd><div class="dash-search-results" id="dash-search-results" hidden></div></div>';
echo '<div class="dash-top-actions"><div class="notif-wrap"><button type="button" class="dash-bell" id="notif-toggle" aria-expanded="false" aria-controls="notif-pop" title="Notifications (' . $unreadNotifs . ' unread)" aria-label="Notifications (' . $unreadNotifs . ' unread)"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 01-3.4 0" stroke-linecap="round" stroke-linejoin="round"/></svg>' . ($unreadNotifs > 0 ? '<span class="bell-dot" id="notif-dot" aria-hidden="true"></span>' : '<span class="bell-dot" id="notif-dot" hidden aria-hidden="true"></span>') . '</button><div class="notif-pop" id="notif-pop" role="region" aria-label="Notifications" hidden><div class="notif-pop-head"><div><strong>Notifications</strong><span class="notif-unread-pill' . ($unreadNotifs ? '' : ' is-done') . '" id="notif-unread-lbl">' . ($unreadNotifs ? ($unreadNotifs . ' unread') : 'All read') . '</span></div><button type="button" class="notif-mark-all" id="notif-mark-all"' . ($unreadNotifs ? '' : ' hidden') . '>Mark all read</button></div><div class="notif-list" id="notif-list">';
if (!$notifs) {
    echo '<p class="notif-empty">No notifications yet.</p>';
} else {
    foreach ($notifs as $nf) {
        $cls = $nf['read'] ? 'is-read' : 'is-unread';
        echo '<a class="notif-item ' . $cls . '" href="' . h($nf['url']) . '" data-notif-key="' . h($nf['key']) . '">'
            . '<span class="notif-item-dot" aria-hidden="true"></span>'
            . '<span class="notif-item-body"><span class="notif-item-top"><strong>' . h($nf['title']) . '</strong><span class="notif-kind">' . h($nf['kind']) . '</span></span>'
            . '<span class="notif-snippet">' . h($nf['snippet']) . '</span>'
            . '<small>' . h($nf['time']) . '<span class="notif-state-tag"> · Read</span></small></span></a>';
    }
}
echo '</div><div class="notif-pop-foot"><a href="/admin?view=messages">All Messages</a><a href="/admin?view=conversations">All Conversations</a></div></div></div>' . ($view === 'write-case-study' ? '' : '<a class="btn btn-sm" href="/admin?view=write-case-study">+ New case study</a>') . ($view === 'write' ? '' : '<a class="btn btn-sm btn-ghost" href="/admin?view=write">+ New post</a>') . '</div></div>';

if ($view === 'dashboard') {
    echo '<header class="dash-hero"><div><h1>Welcome back, <span aria-hidden="true">👋</span></h1><p class="dash-sub">Here\'s what\'s happening with your content and projects.</p></div></header>';
} else {
    echo '<header class="dash-page-head"><h1>' . ($view === 'write' && $id ? 'Edit post' : ($view === 'write-case-study' && !empty($_GET['id']) ? 'Edit case study' : $views[$view])) . '</h1></header>';
}
if ($msg) echo '<p class="alert" role="status">' . h($msg) . '</p>';
$list = 'SELECT id,title,slug,author,category,image,status,published_at FROM posts';
if ($view === 'dashboard') {
    $count = function ($w, $a = []) { return (int)q("SELECT COUNT(*) FROM posts WHERE $w", $a)->fetchColumn(); };
    $csCount = function ($w, $a = []) { return (int)q("SELECT COUNT(*) FROM case_studies WHERE $w", $a)->fetchColumn(); };
    $pgCount = (int)q("SELECT COUNT(*) FROM pages WHERE status='published'")->fetchColumn();
    $statItems = [
        ['CS Published', $csCount("status='published' AND published_at<=?", [$now]), 'Live on site', 'posts', 'M4,24 Q14,18 24,20 T42,10 T60,6'],
        ['CS Drafts', $csCount("status='draft'"), 'In progress', 'write', 'M4,22 Q16,22 26,18 T44,20 T60,16'],
        ['Blog Published', $count("status='published' AND published_at<=?", [$now]), 'Active articles', 'activity', 'M4,25 Q18,20 28,15 T46,12 T60,5'],
        ['Blog Scheduled', $count("status='published' AND published_at>?", [$now]), 'Queued', 'cs-categories', 'M4,22 Q20,21 32,20 T48,18 T60,17'],
        ['Blog Drafts', $count("status='draft'"), 'In progress', 'pages', 'M4,23 Q18,19 30,22 T46,16 T60,18'],
        ['Pages Live', $pgCount, 'Published CMS', 'security', 'M4,24 Q16,17 28,16 T44,10 T60,7'],
    ];
    echo '<div class="stats">';
    foreach ($statItems as [$lbl, $num, $note, $icoKey, $sparkPts]) {
        echo '<div class="stat-card">'
            . '<div class="stat-card-top"><span class="stat-ico">' . admin_ico($icoKey) . '</span><span class="stat-dots" aria-hidden="true">⋮</span></div>'
            . '<div class="stat-card-body"><div><strong>' . (int)$num . '</strong><span class="stat-lbl">' . h($lbl) . '</span><span class="stat-note">' . h($note) . '</span></div>'
            . '<svg class="stat-spark" viewBox="0 0 64 30" fill="none" aria-hidden="true"><path d="' . h($sparkPts) . '" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>'
            . '</div></div>';
    }
    echo '</div>';

    echo '<section><div class="panel-head"><h2><span class="panel-ico">' . admin_ico('case-studies') . '</span>Recent Case Studies</h2><a class="panel-more" href="/admin?view=case-studies">View all →</a></div>';
    $recentCs = q("SELECT s.*, c.name AS category_name FROM case_studies s LEFT JOIN case_study_categories c ON c.id=s.category_id ORDER BY s.id DESC LIMIT 5")->fetchAll();
    if (!$recentCs) echo '<div class="none"><p>No case studies yet.</p><a class="btn" href="/admin?view=write-case-study">Create your first case study</a></div>';
    else {
        echo '<div class="scroll"><table><thead><tr><th>Title</th><th>Lead</th><th>Category</th><th>Status</th><th>Updated</th><th>Action</th></tr></thead><tbody>';
        foreach ($recentCs as $rc) {
            $cst = cs_state($rc, $now); $ldSp = author($rc['lead_specialist'] ?? 'ahsan');
            $csThumbSrc = $rc['card_image'] ?: ($rc['hero_image'] ?? '');
            $csThumb = $csThumbSrc
                ? '<img class="tbl-thumb" src="' . h($csThumbSrc) . '" alt="" loading="lazy">'
                : '<span class="tbl-thumb tbl-thumb-empty" aria-hidden="true">' . admin_ico('case-studies') . '</span>';
            echo '<tr><td><a class="tbl-title-link" href="/admin?view=write-case-study&amp;id=' . (int)$rc['id'] . '">' . $csThumb . '<strong>' . h($rc['title']) . '</strong></a></td><td>' . h($ldSp['name']) . '</td><td>' . ($rc['category_name'] ? '<span class="cat-pill">' . h($rc['category_name']) . '</span>' : '—') . '</td><td><span class="tag ' . $cst . '">' . $cst . '</span></td><td class="tbl-date">' . h(admin_date($rc['updated_at'] ?: ($rc['published_at'] ?? ''))) . '</td><td><div class="row-actions"><a href="/admin?view=write-case-study&amp;id=' . (int)$rc['id'] . '">Edit</a>' . ($cst === 'Published' ? '<a href="/case-studies/' . h($rc['slug']) . '" target="_blank">View</a>' : '') . '</div></td></tr>';
        }
        echo '</tbody></table></div>';
    }
    echo '</section><section><div class="panel-head"><h2><span class="panel-ico">' . admin_ico('write') . '</span>Recent Blog Posts</h2><a class="panel-more" href="/admin?view=posts">View all →</a></div>';
    table(q("$list ORDER BY id DESC LIMIT 5")->fetchAll(), $token, $now);
    echo '</section>';
} elseif ($view === 'case-studies') {
    render_cs_list_view($token, $now);
} elseif ($view === 'write-case-study') {
    render_cs_editor_view($token);
} elseif ($view === 'cs-categories') {
    render_cs_categories_view($token);
} elseif ($view === 'pages') {
    render_pages_view($token);
} elseif ($view === 'videos') {
    render_videos_view($token);
} elseif ($view === 'messages') {
    render_messages_view($token);
} elseif ($view === 'conversations') {
    render_conversations_view($token);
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
    echo '<label class="check"><input type="checkbox" name="noindex"' . ($p['noindex'] ? ' checked' : '') . '> Hide from search engines</label></details></section></div><div><section class="gemini-card"><div class="gemini-head"><h2>Gemini SEO &amp; AEO</h2><span class="gemini-badge">gemini-4-hydrogen</span></div><p class="gemini-note">Generate SEO title, meta description, excerpt, keyword, tags, image alt, and an answer-first AEO summary from your draft.</p>';
    if (gemini_api_key() !== '') {
        echo '<button type="button" class="btn btn-sm" id="gemini-opt-btn">✨ Generate SEO &amp; AEO</button><p class="gemini-status" id="gemini-opt-status" hidden></p><div class="gemini-aeo-box" id="gemini-aeo-box" hidden><strong>AEO Direct Answer</strong><p id="gemini-aeo-text"></p><button type="button" class="btn btn-sm btn-ghost" id="gemini-insert-aeo">Insert at top of post</button></div>';
    } else {
        echo '<p class="gemini-note">Add your Gemini API key in <a href="/admin?view=security#gemini-ai">Security &amp; Integrations</a> to enable AI optimization.</p>';
    }
    echo '</section><section><h2>SEO checklist</h2><ul id="checks"></ul><p id="words"></p></section><section><h2>Publish</h2><label>Author<select name="author"><option value="ahsan"' . ($p['author'] !== 'siam' ? ' selected' : '') . '>Ahsan Jannat</option><option value="siam"' . ($p['author'] === 'siam' ? ' selected' : '') . '>Siam Samin</option></select></label><label>Status<select name="status"><option value="draft">Draft</option><option value="published"' . ($p['status'] === 'published' ? ' selected' : '') . '>Published</option></select></label><label>Date, Dhaka time (future = scheduled)<input type="datetime-local" name="published_at" value="' . h(str_replace(' ', 'T', (string)$p['published_at'])) . '"></label><label class="check"><input type="checkbox" name="featured"' . ($p['featured'] ? ' checked' : '') . '> Show first on blog hub</label><button class="btn" name="save">Save post</button>' . ($id ? '<p><a href="/admin?preview=1&amp;id=' . $id . '">Preview saved version</a></p>' : '') . '</section><section><h2>Feature image</h2>' . ($p['image'] ? '<img class="thumb" src="' . h($p['image']) . '" alt="">' : '');
    echo '<label>Upload (under 4 MB)<span class="upload-spec">Recommended: <strong>1200 &times; 600 px</strong> (2:1 landscape) &middot; JPG, PNG, WebP or AVIF</span><input type="file" name="upload" accept="image/*"></label>';
    field('Or image path or URL', 'image', $p);
    field('Alt text', 'image_alt', $p);
    echo '</section><section><h2>Organise</h2>';
    field('Category', 'category', $p, 'list="cats"');
    echo '<datalist id="cats">'; foreach (q("SELECT DISTINCT category FROM posts WHERE category<>''") as $c) echo '<option value="' . h($c['category']) . '">'; echo '</datalist>';
    field('Tags (comma separated)', 'tags', $p);
    echo '</section>' . schema_admin_box('posts', $p, $id ? render((string)$p['body']) : '', $id && !empty($p['slug']) ? SITE . '/blog/' . $p['slug'] : '') . '</div></form>';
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
  content_style: (document.documentElement.dataset.theme === 'dark' ? 'body{background:#152532;color:#F1F5F8}a{color:#53D6B0}' : 'body{color:#142B3A}a{color:#024950}') + '.stats-row{display:flex;gap:2rem;background:#DCE8EF;padding:1rem;border-radius:6px}.steps li{background:#DCE8EF;margin:.4rem 0;padding:.5rem;border-radius:6px}body{font:17px/1.75 system-ui,sans-serif;max-width:720px;margin:1rem auto;padding:0 1rem}img{max-width:100%;height:auto}',
  images_upload_handler: async blob => {
    const data = new FormData(); data.append('csrf', f('csrf').value); data.append('inline', blob.blob(), blob.filename());
    const url = (await (await fetch('/admin', { method: 'POST', body: data })).json()).url;
    if (!url) throw 'Use a JPG, PNG or WebP under 4 MB.';
    return url;
  },
  setup: ed => { ed.ui.registry.addButton('statsrow', { text: 'Stats box', onAction: () => ed.insertContent('<div class="stats-row"><div><strong>Value</strong><br>Label</div><div><strong>Value</strong><br>Label</div><div><strong>Value</strong><br>Label</div></div><p></p>') }); ed.ui.registry.addButton('stepslist', { text: 'Step cards', onAction: () => ed.insertContent('<ol class="steps"><li>First step</li><li>Second step</li></ol><p></p>') }); ed.on('input change undo redo', changed); ed.on('init', update); }
});
update();
(function(){
  var btn = document.getElementById('gemini-opt-btn');
  var statusEl = document.getElementById('gemini-opt-status');
  var aeoBox = document.getElementById('gemini-aeo-box');
  var aeoText = document.getElementById('gemini-aeo-text');
  var insertBtn = document.getElementById('gemini-insert-aeo');
  if (!btn) return;
  btn.addEventListener('click', async function(){
    var ed = window.tinymce && tinymce.get('body');
    var bodyVal = ed ? ed.getContent() : f('body').value;
    btn.classList.add('busy'); btn.disabled = true;
    statusEl.hidden = false; statusEl.textContent = 'Analyzing draft with Gemini...';
    try {
      var fd = new FormData();
      fd.append('csrf', f('csrf').value);
      fd.append('gemini_action', 'optimize_post');
      fd.append('title', f('title').value);
      fd.append('body', bodyVal);
      fd.append('keyword', f('keyword').value);
      fd.append('has_image', f('image').value ? '1' : '');
      var res = await (await fetch('/admin', { method: 'POST', body: fd })).json();
      if (!res.ok) { statusEl.textContent = res.error || 'Gemini request failed.'; return; }
      var d = res.data || {};
      if (d.seo_title) f('seo_title').value = d.seo_title;
      if (d.meta_description) f('meta_description').value = d.meta_description;
      if (d.excerpt) f('excerpt').value = d.excerpt;
      if (d.keyword && !f('keyword').value.trim()) f('keyword').value = d.keyword;
      if (d.tags) f('tags').value = d.tags;
      if (d.image_alt && !f('image_alt').value.trim()) f('image_alt').value = d.image_alt;
      if (d.aeo_summary) { aeoText.textContent = d.aeo_summary; aeoBox.hidden = false; }
      changed();
      statusEl.textContent = 'Applied SEO metadata & AEO summary. Review and save.';
    } catch (err) {
      statusEl.textContent = 'Network error calling Gemini.';
    } finally {
      btn.classList.remove('busy'); btn.disabled = false;
    }
  });
  if (insertBtn) {
    insertBtn.addEventListener('click', function(){
      var txt = aeoText.textContent.trim();
      if (!txt) return;
      var safe = txt.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
      var block = '<p><strong>Quick Answer:</strong> ' + safe + '</p>';
      var ed = window.tinymce && tinymce.get('body');
      if (ed) ed.setContent(block + ed.getContent());
      else f('body').value = block + '\n' + f('body').value;
      changed();
      statusEl.textContent = 'Inserted AEO Quick Answer at top of post.';
    });
  }
})();
</script>
JS;
} elseif ($view === 'menu') {
    render_menu_view($token);
} elseif ($view === 'appearance') {
    echo '<form method="post" action="/admin?view=appearance" enctype="multipart/form-data">' . $token;
    $group = function ($title, $items) { echo "<section><h2>$title</h2>"; foreach ($items as $k => $l) echo "<label>$l<input name=\"$k\" value=\"" . h(cfg($k)) . '"></label>'; };
    $group('Ahsan Jannat', ['ahsan_slug' => 'Profile web address: averpeak.com/about/…', 'ahsan_name' => 'Name', 'ahsan_job' => 'Expertise line (shown on homepage)', 'ahsan_bio' => 'Short bio', 'ahsan_expertise' => 'Expertise (comma separated)', 'ahsan_url' => 'Portfolio URL', 'ahsan_linkedin' => 'LinkedIn URL', 'ahsan_facebook' => 'Facebook URL', 'ahsan_x' => 'X URL', 'ahsan_seo_title' => 'SEO title', 'ahsan_meta' => 'Meta description']);
    echo '<label>Photo<span class="upload-spec">Recommended: <strong>900 &times; 1000 px</strong> (9:10 portrait) &middot; under 4 MB</span><input type="file" name="ahsan_photo" accept="image/*"></label><label>Author page content<textarea name="ahsan_about" rows="8">' . h(cfg('ahsan_about')) . '</textarea></label><p><a href="' . h(author('ahsan')['page']) . '">View profile page</a></p></section>';
    $group('Siam Samin', ['author_slug' => 'Profile web address: averpeak.com/about/…', 'author_name' => 'Name', 'author_job' => 'Expertise line (shown on homepage)', 'author_bio' => 'Short bio', 'author_expertise' => 'Expertise (comma separated)']);
    echo '<label>Photo<span class="upload-spec">Recommended: <strong>900 &times; 1000 px</strong> (9:10 portrait) &middot; under 4 MB</span><input type="file" name="author_photo" accept="image/*"></label><label>Author page content<textarea name="author_about" rows="8">' . h(cfg('author_about')) . '</textarea></label><p><a href="' . h(author('siam')['page']) . '">View profile page</a></p></section>';
    $group('Siam Samin — Links &amp; SEO', ['author_url' => 'Website URL', 'author_linkedin' => 'LinkedIn URL', 'author_facebook' => 'Facebook URL', 'author_x' => 'X URL', 'author_seo_title' => 'SEO title', 'author_meta' => 'Meta description']);
    echo '</section><button class="btn" name="settings">Save changes</button></form>';
} elseif ($view === 'media') {
    render_media_view($token);
} elseif ($view === 'branding') {
    render_branding_view($token);
} else {
    echo '<section><h2>Change password</h2><form method="post" action="/admin?view=security">' . $token . '<label>Current password<input type="password" name="current" autocomplete="current-password" required></label><label>New password (10+ characters)<input type="password" name="new" minlength="10" autocomplete="new-password" required></label><button class="btn" name="password_change">Change password</button></form></section>';
    $keySrc = gemini_key_source();
    $keyMask = gemini_api_key();
    $tail = $keyMask !== '' ? substr($keyMask, -4) : '';
    echo '<section id="gemini-ai"><div class="gemini-head"><h2>Gemini AI Integration</h2><span class="gemini-badge">gemini-4-hydrogen</span></div>'
        . '<p class="gemini-note">Powers the <strong>SEO &amp; AEO Optimizer</strong> in the blog editor and <strong>AI Enquiry Triage &amp; Reply Drafter</strong> in Messages using the Gemini v1 Interactions API.</p>'
        . '<p class="gemini-key-state">Status: '
        . ($keySrc === 'env' ? '<strong class="ok">Configured via server GEMINI_API_KEY</strong>' : ($keySrc === 'db' ? '<strong class="ok">Saved in database (••••' . h($tail) . ')</strong>' : '<span class="muted">Not configured</span>'))
        . '</p>'
        . '<form method="post" action="/admin?view=security#gemini-ai">' . $token
        . '<label>Gemini API key<input type="password" name="gemini_api_key" placeholder="AIza..." autocomplete="off"></label>'
        . '<div class="head-actions">'
        . '<button class="btn" name="gemini_save_key">Save Gemini key</button>'
        . ($keySrc !== 'none' ? '<button class="btn btn-ghost" name="gemini_test" formnovalidate>Test connection</button>' : '')
        . ($keySrc === 'db' ? '<button class="danger" name="gemini_save_key" value="1" formnovalidate onclick="var f=this.form;var h=document.createElement(\'input\');h.type=\'hidden\';h.name=\'gemini_clear_key\';h.value=\'1\';f.appendChild(h);">Remove saved key</button>' : '')
        . '</div></form></section>';
}
echo '</main>';
echo '<script>window.__ADMIN_INDEX=' . json_encode($quickIndex, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) . ';window.__ADMIN_CSRF=' . json_encode($_SESSION['csrf']) . ';window.__ADMIN_SESSION=' . json_encode(['idleLeft' => $sessionState['idle_remaining'], 'absLeft' => $sessionState['abs_remaining'], 'idleTtl' => ADMIN_SESSION_IDLE_TTL, 'maxTtl' => ADMIN_SESSION_MAX_TTL]) . ';</script>';
echo <<<'JS'
<script>
(function(){
  var s = window.__ADMIN_SESSION;
  if (!s) return;
  var now0 = Date.now();
  var absDeadline = now0 + Math.max(0, Number(s.absLeft) || 0) * 1000;
  var idleDeadline = Math.min(absDeadline, now0 + Math.max(0, Number(s.idleLeft) || 0) * 1000);
  var idleTtlMs = Math.max(1000, (Number(s.idleTtl) || 3600) * 1000);
  var lastTouchAt = now0;
  var lastPingAt = 0;
  var redirecting = false;

  function forceSignIn(code) {
    if (redirecting) return;
    redirecting = true;
    var mainEl = document.querySelector('.dash main');
    if (mainEl) mainEl.style.visibility = 'hidden';
    location.replace('/admin?expired=' + encodeURIComponent(code || 'expired'));
  }

  function verifyWithServer() {
    var t = Date.now();
    if (t >= absDeadline) { forceSignIn('max'); return; }
    if (t >= idleDeadline) { forceSignIn('idle'); return; }
    if (t - lastPingAt < 4000) return;
    lastPingAt = t;
    fetch('/admin?session_ping=1', { credentials: 'same-origin', cache: 'no-store' })
      .then(function(r){ return r.json().then(function(d){ return { status: r.status, data: d }; }); })
      .then(function(res){
        if (res.status === 401 || !res.data || !res.data.ok) {
          forceSignIn((res.data && res.data.code) || 'expired');
          return;
        }
        var cur = Date.now();
        absDeadline = cur + (Number(res.data.abs_remaining) || 0) * 1000;
        idleDeadline = Math.min(absDeadline, cur + (Number(res.data.idle_remaining) || 0) * 1000);
      })
      .catch(function(){});
  }

  function recordActivity() {
    if (redirecting) return;
    var t = Date.now();
    if (t >= absDeadline) { forceSignIn('max'); return; }
    if (t >= idleDeadline) { forceSignIn('idle'); return; }
    idleDeadline = Math.min(absDeadline, t + idleTtlMs);
    if (t - lastTouchAt >= 240000) {
      lastTouchAt = t;
      var fd = new FormData();
      fd.append('csrf', window.__ADMIN_CSRF || '');
      fd.append('session_touch', '1');
      fetch('/admin', { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function(r){ return r.json().then(function(d){ return { status: r.status, data: d }; }); })
        .then(function(res){
          if (res.status === 401 || !res.data || !res.data.ok) {
            forceSignIn((res.data && res.data.code) || 'expired');
            return;
          }
          var cur = Date.now();
          absDeadline = cur + (Number(res.data.abs_remaining) || 0) * 1000;
          idleDeadline = Math.min(absDeadline, cur + (Number(res.data.idle_remaining) || 0) * 1000);
        })
        .catch(function(){});
    }
  }

  ['pointerdown', 'keydown', 'input', 'change', 'scroll'].forEach(function(ev){
    document.addEventListener(ev, recordActivity, { passive: true, capture: true });
  });
  function bindTiny(ed) {
    if (!ed || typeof ed.on !== 'function') return;
    ed.on('keydown input pointerdown change', recordActivity);
  }
  if (window.tinymce) {
    if (Array.isArray(window.tinymce.editors)) window.tinymce.editors.forEach(bindTiny);
    if (typeof window.tinymce.on === 'function') {
      window.tinymce.on('AddEditor', function(e){ bindTiny(e && e.editor); });
    }
  }
  window.addEventListener('pageshow', function(){ verifyWithServer(); });
  document.addEventListener('visibilitychange', function(){
    if (document.visibilityState === 'visible') verifyWithServer();
  });
  window.addEventListener('focus', verifyWithServer);
  setInterval(function(){
    var t = Date.now();
    if (t >= absDeadline) forceSignIn('max');
    else if (t >= idleDeadline) forceSignIn('idle');
  }, 15000);
})();
</script>
JS;
echo <<<'JS'
<script>
(function(){
  var btn = document.getElementById('notif-toggle');
  var pop = document.getElementById('notif-pop');
  var list = document.getElementById('notif-list');
  var dot = document.getElementById('notif-dot');
  var lbl = document.getElementById('notif-unread-lbl');
  var markAll = document.getElementById('notif-mark-all');
  if (!btn || !pop) return;

  function updateUnreadUI() {
    var left = list ? list.querySelectorAll('.notif-item.is-unread').length : 0;
    if (dot) dot.hidden = left === 0;
    if (lbl) {
      lbl.textContent = left === 0 ? 'All read' : (left + ' unread');
      lbl.classList.toggle('is-done', left === 0);
    }
    if (markAll) markAll.hidden = left === 0;
    btn.setAttribute('aria-label', 'Notifications (' + left + ' unread)');
    btn.setAttribute('title', 'Notifications (' + left + ' unread)');
  }

  function postRead(params) {
    var fd = new FormData();
    fd.append('csrf', window.__ADMIN_CSRF || '');
    fd.append('notif_mark_read', '1');
    Object.keys(params).forEach(function(k){ fd.append(k, params[k]); });
    return fetch('/admin', { method: 'POST', body: fd, credentials: 'same-origin', keepalive: true }).catch(function(){});
  }

  btn.addEventListener('click', function(e){
    e.stopPropagation();
    var next = pop.hidden;
    pop.hidden = !next;
    btn.setAttribute('aria-expanded', next ? 'true' : 'false');
  });

  if (list) {
    list.addEventListener('click', function(e){
      var item = e.target.closest('.notif-item');
      if (!item) return;
      var k = item.getAttribute('data-notif-key');
      if (item.classList.contains('is-unread') && k) {
        item.classList.remove('is-unread');
        item.classList.add('is-read');
        updateUnreadUI();
        postRead({ key: k });
      }
    });
  }

  if (markAll) {
    markAll.addEventListener('click', function(){
      var items = list ? [].slice.call(list.querySelectorAll('.notif-item.is-unread')) : [];
      if (!items.length) return;
      var keys = items.map(function(el){
        el.classList.remove('is-unread');
        el.classList.add('is-read');
        return el.getAttribute('data-notif-key');
      }).filter(Boolean);
      updateUnreadUI();
      if (keys.length) postRead({ keys: keys.join(',') });
    });
  }

  document.addEventListener('click', function(e){
    if (!pop.hidden && !e.target.closest('.notif-wrap')) {
      pop.hidden = true;
      btn.setAttribute('aria-expanded', 'false');
    }
  });
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape' && !pop.hidden) {
      pop.hidden = true;
      btn.setAttribute('aria-expanded', 'false');
    }
  });
})();
</script>
JS;
echo <<<'JS'
<script>
(function(){
  var inp = document.getElementById('dash-quick-search');
  var box = document.getElementById('dash-search-results');
  if (!inp || !box || !Array.isArray(window.__ADMIN_INDEX)) return;
  function renderResults(q) {
    var s = q.trim().toLowerCase();
    if (!s) { box.hidden = true; box.textContent = ''; return; }
    var hits = window.__ADMIN_INDEX.filter(function(it){
      return it.title.toLowerCase().indexOf(s) !== -1 || it.type.toLowerCase().indexOf(s) !== -1;
    }).slice(0, 8);
    box.textContent = '';
    if (!hits.length) {
      var empty = document.createElement('div');
      empty.className = 'dash-search-empty';
      empty.textContent = 'No matching content or sections.';
      box.appendChild(empty);
    } else {
      hits.forEach(function(h){
        var a = document.createElement('a');
        a.href = h.url;
        var tag = document.createElement('small');
        tag.textContent = h.type;
        var txt = document.createElement('span');
        txt.textContent = h.title;
        a.appendChild(tag);
        a.appendChild(txt);
        box.appendChild(a);
      });
    }
    box.hidden = false;
  }
  inp.addEventListener('input', function(){ renderResults(inp.value); });
  inp.addEventListener('focus', function(){ if (inp.value.trim()) renderResults(inp.value); });
  document.addEventListener('click', function(e){ if (!e.target.closest('.dash-search-wrap')) box.hidden = true; });
  document.addEventListener('keydown', function(e){
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      e.preventDefault();
      inp.focus();
      inp.select();
    } else if (e.key === 'Escape' && document.activeElement === inp) {
      box.hidden = true;
      inp.blur();
    }
  });
})();
</script>
JS;
echo '</body></html>';
