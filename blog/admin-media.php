<?php
// Media library (uploads, site design files, videos) and Branding (logo and favicon).

const MEDIA_IMG_EXT = ['jpg', 'jpeg', 'png', 'webp', 'avif', 'gif'];
function media_human_size($b) { return $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : max(1, round($b / 1024)) . ' KB'; }

// Saves one uploaded file from $_FILES[$key]; $kind: 'library' (images + PDF), 'logo', 'favicon'. Returns the public path or ''.
function media_store_file($file, $kind, &$err) {
    $err = '';
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return '';
    if (($file['error'] ?? 0) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) { $err = ($file['name'] ?? 'File') . ': larger than the server allows, or the upload failed.'; return ''; }
    $tmp = $file['tmp_name']; $size = (int)@filesize($tmp); $mime = (string)@mime_content_type($tmp); $name = $file['name'] ?? 'file';
    $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/avif' => 'avif', 'image/gif' => 'gif'];
    $ext = ''; $limit = 4000000;
    if ($kind === 'favicon') {
        $isIco = in_array($mime, ['image/vnd.microsoft.icon', 'image/x-icon'], true) || substr((string)file_get_contents($tmp, false, null, 0, 4), 0, 4) === "\0\0\1\0";
        if ($isIco) { $ext = 'ico'; $limit = 200000; }
        elseif ($mime === 'image/png') { $ext = 'png'; $limit = 1000000; $i = @getimagesize($tmp); if (!$i || $i[0] !== $i[1] || $i[0] < 48) { $err = 'Favicon must be a square PNG of at least 48×48 pixels (192×192 or 512×512 is best).'; return ''; } }
        else { $err = 'Favicon must be a PNG or ICO file.'; return ''; }
    } elseif ($kind === 'logo') {
        if (!isset($map[$mime]) || $mime === 'image/gif') { $err = 'Logo must be a PNG, WebP, JPG or AVIF image.'; return ''; }
        $ext = $map[$mime]; $limit = 2000000;
    } else {
        if ($mime === 'application/pdf' && substr((string)file_get_contents($tmp, false, null, 0, 5), 0, 5) === '%PDF-') { $ext = 'pdf'; $limit = 10000000; }
        elseif (isset($map[$mime])) $ext = $map[$mime];
        else { $err = $name . ': use JPG, PNG, WebP, AVIF, GIF or PDF.'; return ''; }
    }
    if (in_array($ext, ['jpg', 'png', 'webp', 'gif', 'avif', 'ico'], true) && preg_match('~<\?(php|=)|<script~i', (string)file_get_contents($tmp, false, null, 0, 200000))) { $err = $name . ': the file contains code and was rejected.'; return ''; }
    if (!$size || $size > $limit) { $err = $name . ': file is too large (limit ' . media_human_size($limit) . ').'; return ''; }
    if (in_array($ext, ['jpg', 'png', 'webp', 'gif'], true)) {
        $info = @getimagesize($tmp); $ok = ['jpg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG, 'webp' => IMAGETYPE_WEBP, 'gif' => IMAGETYPE_GIF];
        if (!$info || $info[2] !== $ok[$ext]) { $err = $name . ': file contents do not match a valid image.'; return ''; }
    }
    $base = make_slug(pathinfo($name, PATHINFO_FILENAME)) ?: ($kind === 'library' ? 'file' : $kind);
    $final = ($kind === 'library' ? '' : $kind . '-') . $base . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
    if (!is_dir(__DIR__ . '/uploads')) @mkdir(__DIR__ . '/uploads', 0755, true);
    return move_uploaded_file($tmp, __DIR__ . '/uploads/' . $final) ? '/blog/uploads/' . $final : '';
}
function media_upload_list($key) { // normalises a multiple-file input into single entries
    $out = []; $f = $_FILES[$key] ?? null; if (!$f || !is_array($f['name'])) return $out;
    foreach ($f['name'] as $i => $n) $out[] = ['name' => $n, 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    return $out;
}
function handle_media_actions(&$msg) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    if (isset($_POST['media_upload'])) {
        $ok = 0; $bad = [];
        foreach (media_upload_list('media_files') as $f) { $e = ''; $p = media_store_file($f, 'library', $e); if ($p) { $ok++; audit_log('upload', 'media', null, basename($p)); } elseif ($e) $bad[] = $e; }
        $_SESSION['flash'] = trim(($ok ? "$ok file" . ($ok === 1 ? '' : 's') . ' uploaded. ' : 'No files uploaded. ') . implode(' ', $bad));
        header('Location: /admin?view=media&saved=1'); exit;
    }
}
function handle_branding_actions(&$msg) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['brand_action'])) return;
    $act = (string)$_POST['brand_action']; $keys = ['logo' => 'site_logo', 'logo_dark' => 'site_logo_dark', 'favicon' => 'site_favicon']; $notes = [];
    if (strpos($act, 'remove_') === 0 && isset($keys[substr($act, 7)])) { q('DELETE FROM settings WHERE k=?', [$keys[substr($act, 7)]]); audit_log('update', 'branding', null, 'reset ' . substr($act, 7)); $notes[] = 'Reset to the default.'; }
    if ($act === 'save') {
        foreach (['logo' => ['logo', 'logo'], 'logo_dark' => ['logo', 'logo_dark'], 'favicon' => ['favicon', 'favicon']] as $field => [$kind, $k]) {
            if (empty($_FILES[$field]['name'])) continue;
            $e = ''; $p = media_store_file($_FILES[$field], $kind, $e);
            if ($p) { q('REPLACE INTO settings VALUES (?,?)', [$keys[$k], $p]); audit_log('update', 'branding', null, $k); $notes[] = ucfirst(str_replace('_', ' ', $k)) . ' updated.'; } elseif ($e) $notes[] = $e;
        }
        if (!$notes) $notes[] = 'Choose a file to upload.';
    }
    $_SESSION['flash'] = trim(implode(' ', $notes)); header('Location: /admin?view=branding&saved=1'); exit;
}

// ---- Where each file is used ----
function media_usage_map(array $needles) { // key => needle string; returns key => [[label, adminUrl], ...]
    $sources = [];
    foreach (q('SELECT id, title, image, body FROM posts')->fetchAll() as $r) $sources[] = ['Post: ' . $r['title'], '/admin?view=write&id=' . $r['id'], $r['image'] . ' ' . $r['body']];
    foreach (q('SELECT * FROM case_studies')->fetchAll() as $r) { $t = ''; foreach (['hero_image', 'card_image', 'og_image', 'summary', 'challenge', 'objectives', 'strategy', 'implementation', 'results', 'takeaways', 'content_blocks_json'] as $c) $t .= ' ' . ($r[$c] ?? ''); $sources[] = ['Case study: ' . $r['title'], '/admin?view=write-case-study&id=' . $r['id'], $t]; }
    foreach (q('SELECT id, title, body FROM pages')->fetchAll() as $r) $sources[] = ['Page: ' . $r['title'], '/admin?view=pages&id=' . $r['id'], $r['body']];
    $names = ['site_logo' => 'Site logo', 'site_logo_dark' => 'Dark logo', 'site_favicon' => 'Favicon', 'author_photo' => 'Siam’s profile photo', 'ahsan_photo' => 'Ahsan’s profile photo'];
    foreach (q("SELECT k, v FROM settings WHERE v LIKE '%/%'")->fetchAll() as $r) $sources[] = [($names[$r['k']] ?? 'Setting: ' . $r['k']), in_array($r['k'], ['site_logo', 'site_logo_dark', 'site_favicon'], true) ? '/admin?view=branding' : '/admin?view=appearance', (string)$r['v']];
    $out = [];
    foreach ($needles as $key => $needle) { $out[$key] = []; foreach ($sources as [$label, $url, $text]) if (strpos((string)$text, $needle) !== false) $out[$key][] = [$label, $url]; }
    return $out;
}
function media_collect() {
    $items = [];
    foreach (glob(__DIR__ . '/uploads/*') ?: [] as $f) {
        $n = basename($f); if ($n === '.htaccess' || !is_file($f)) continue; $ext = strtolower(pathinfo($n, PATHINFO_EXTENSION));
        $isDoc = $ext === 'pdf'; $isImg = in_array($ext, MEDIA_IMG_EXT, true) || $ext === 'ico'; if (!$isDoc && !$isImg) continue;
        $d = ($isImg && $ext !== 'avif') ? @getimagesize($f) : null;
        $items[] = ['kind' => $isDoc ? 'doc' : 'image', 'name' => $n, 'url' => '/blog/uploads/' . $n, 'size' => filesize($f), 'dim' => $d ? $d[0] . '×' . $d[1] : '', 'time' => filemtime($f), 'own' => true];
    }
    $base = dirname(__DIR__) . '/assets/img';
    if (is_dir($base)) foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS)) as $f) {
        $ext = strtolower($f->getExtension()); if (!in_array($ext, array_merge(MEDIA_IMG_EXT, ['svg', 'ico']), true)) continue;
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen(dirname(__DIR__)))); $d = in_array($ext, ['svg', 'ico', 'avif'], true) ? null : @getimagesize($f->getPathname());
        $items[] = ['kind' => 'site', 'name' => ltrim(substr($rel, strlen('/assets/img/')), '/'), 'url' => $rel, 'size' => $f->getSize(), 'dim' => $d ? $d[0] . '×' . $d[1] : '', 'time' => $f->getMTime(), 'own' => false];
    }
    foreach (q('SELECT * FROM videos ORDER BY sort_order, id')->fetchAll() as $v) $items[] = ['kind' => 'video', 'name' => $v['title'], 'url' => 'https://www.youtube.com/watch?v=' . $v['youtube_id'], 'thumb' => 'https://i.ytimg.com/vi/' . $v['youtube_id'] . '/mqdefault.jpg', 'size' => 0, 'dim' => $v['tag'], 'time' => strtotime((string)$v['created_at']) ?: 0, 'own' => false, 'active' => (int)$v['is_active']];
    return $items;
}
function render_media_view($token) {
    $items = media_collect(); $needles = [];
    foreach ($items as $i => $it) if ($it['kind'] !== 'video') $needles[$i] = $it['own'] ? $it['name'] : $it['url'];
    $usage = media_usage_map($needles); $counts = ['all' => count($items), 'image' => 0, 'doc' => 0, 'video' => 0, 'site' => 0]; foreach ($items as $it) $counts[$it['kind']]++;
    usort($items, function ($a, $b) { return $b['time'] <=> $a['time']; });
    echo '<section><h2>Upload files</h2><form method="post" enctype="multipart/form-data" action="/admin?view=media" class="media-up">' . $token . '<input type="file" name="media_files[]" multiple accept="image/*,application/pdf" required><button class="btn" name="media_upload">Upload</button></form><p class="hint">JPG, PNG, WebP, AVIF, GIF (up to 4 MB each) and PDF (up to 10 MB). Select several files at once.</p></section>';
    echo '<section><div class="media-tools"><div class="media-chips" role="group" aria-label="Filter by type">';
    foreach (['all' => 'All', 'image' => 'Images', 'doc' => 'Documents', 'video' => 'Videos', 'site' => 'Site files'] as $k => $l) echo '<button type="button" class="chip' . ($k === 'all' ? ' on' : '') . '" data-f="' . $k . '">' . $l . ' <span>' . $counts[$k] . '</span></button>';
    echo '</div><input type="search" id="media-q" placeholder="Search by name" aria-label="Search media"></div><div class="media-lib" id="media-lib">';
    foreach ($items as $i => $it) {
        $use = $usage[$i] ?? []; $kind = $it['kind']; $label = ['image' => 'Image', 'doc' => 'PDF', 'video' => 'YouTube', 'site' => 'Site file'][$kind];
        echo '<article class="mcard" data-kind="' . $kind . '" data-name="' . h(strtolower($it['name'])) . '"><a class="mthumb" href="' . h($it['url']) . '" target="_blank" rel="noopener">';
        if ($kind === 'doc') echo '<span class="mdoc">PDF</span>'; elseif ($kind === 'video') echo '<img src="' . h($it['thumb']) . '" alt="" loading="lazy">'; else echo '<img src="' . h($it['url']) . '" alt="" loading="lazy">';
        echo '</a><div class="mbody"><strong title="' . h($it['name']) . '">' . h($it['name']) . '</strong><span class="mmeta"><span class="tag">' . $label . '</span> ' . ($it['size'] ? media_human_size($it['size']) : '') . ($it['dim'] ? ' · ' . h($it['dim']) : '') . '</span>';
        if ($kind === 'video') echo '<span class="mmeta">' . ($it['active'] ? 'Visible on the homepage' : 'Hidden') . ' · <a href="/admin?view=videos">Manage in Videos</a></span>';
        elseif ($use) { echo '<details class="muse"><summary>Used in ' . count($use) . ' place' . (count($use) === 1 ? '' : 's') . '</summary><ul>'; foreach ($use as [$l, $u]) echo '<li><a href="' . h($u) . '">' . h($l) . '</a></li>'; echo '</ul></details>'; }
        else echo '<span class="mmeta">' . ($it['own'] ? 'Not used yet' : 'Part of the site design') . '</span>';
        if ($kind !== 'video') echo '<div class="mact"><button type="button" class="btn-sm" data-copy="' . h($it['url']) . '">Copy link</button>';
        if ($it['own']) echo '<form method="post" action="/admin?view=media" onsubmit="return confirm(\'' . ($use ? 'This file is used in ' . count($use) . ' place(s). Deleting it will break those. Delete anyway?' : 'Delete this file?') . '\')">' . $token . '<button class="danger btn-sm" name="remove" value="' . h($it['name']) . '">Delete</button></form>';
        if ($kind !== 'video') echo '</div>';
        echo '</div></article>';
    }
    echo '</div><p class="none" id="media-none" hidden>No files match.</p></section>';
    echo <<<'JS'
<script>
(function () {
  var lib = document.getElementById('media-lib'), cards = [].slice.call(lib.children), q = document.getElementById('media-q'), kind = 'all';
  function apply() { var t = q.value.trim().toLowerCase(), n = 0; cards.forEach(function (c) { var show = (kind === 'all' || c.dataset.kind === kind) && (!t || c.dataset.name.indexOf(t) > -1); c.hidden = !show; if (show) n++; }); document.getElementById('media-none').hidden = n > 0; }
  document.querySelectorAll('.chip').forEach(function (b) { b.onclick = function () { document.querySelectorAll('.chip').forEach(function (x) { x.classList.remove('on'); }); b.classList.add('on'); kind = b.dataset.f; apply(); }; });
  q.oninput = apply;
  lib.addEventListener('click', function (e) { var b = e.target.closest('[data-copy]'); if (!b) return; var u = location.origin + b.dataset.copy; (navigator.clipboard ? navigator.clipboard.writeText(u) : Promise.reject()).then(function () { b.textContent = 'Copied'; setTimeout(function () { b.textContent = 'Copy link'; }, 1500); }, function () { prompt('Copy this link', u); }); });
})();
</script>
JS;
}
function render_branding_view($token) {
    $row = function ($k, $title, $hint, $field, $bg, $accept) {
        $cur = cfg($k); $o = '<section class="brand-card"><h2>' . $title . '</h2><p class="hint">' . $hint . '</p>';
        $o .= '<div class="brand-preview ' . $bg . '">' . ($cur ? '<img src="' . h($cur) . '" alt="Current ' . h(strtolower($title)) . '">' : '<span>Using the default</span>') . '</div>';
        $o .= '<label>Upload a new file<input type="file" name="' . $field . '" accept="' . $accept . '"></label>';
        if ($cur) $o .= '<button type="submit" class="danger btn-sm" name="brand_action" value="remove_' . $field . '" formnovalidate onclick="return confirm(\'Go back to the default?\')">Remove and use the default</button>';
        return $o . '</section>';
    };
    echo '<form method="post" enctype="multipart/form-data" action="/admin?view=branding">' . $token;
    echo $row('site_logo', 'Logo', 'Shown in the website header. Transparent PNG or WebP, at least 80 px tall, up to 2 MB.', 'logo', 'on-light', 'image/png,image/webp,image/jpeg,image/avif');
    echo $row('site_logo_dark', 'Logo for dark mode (optional)', 'Shown when a visitor uses dark mode and in the footer. If you skip it, the main logo is used (turned white in the footer).', 'logo_dark', 'on-dark', 'image/png,image/webp,image/jpeg,image/avif');
    echo $row('site_favicon', 'Favicon', 'The small icon in browser tabs and Google results. A square PNG of 192×192 or 512×512, or an .ico file.', 'favicon', 'on-light', 'image/png,.ico,image/x-icon');
    echo '<button class="btn" name="brand_action" value="save">Save branding</button></form>';
    echo '<p class="hint">Browsers keep favicons for a long time, so a new icon can take a while to appear. Google updates its own copy after it next visits the site.</p>';
}

// ---- Public side ----
function favicon_links() {
    $f = cfg('site_favicon');
    if ($f && preg_match('~^/blog/uploads/[\w.-]+$~', $f) && is_file(dirname(__DIR__) . $f)) {
        $v = '?v=' . filemtime(dirname(__DIR__) . $f); $png = substr($f, -4) === '.png';
        return '<link rel="icon" href="' . h($f . $v) . '" type="' . ($png ? 'image/png' : 'image/x-icon') . '">' . '<link rel="apple-touch-icon" href="' . h($png ? $f . $v : '/assets/img/apple-touch-icon.png') . '">';
    }
    return '<link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="/assets/img/apple-touch-icon.png">';
}
function brand_logo_inner($where = 'header') {
    $l = cfg('site_logo'); $d = cfg('site_logo_dark'); $ok = function ($p) { return $p && preg_match('~^/blog/uploads/[\w.-]+$~', $p) && is_file(dirname(__DIR__) . $p); };
    if (!$ok($l) && !$ok($d)) return null;
    $img = function ($p, $cls) { $s = @getimagesize(dirname(__DIR__) . $p); return '<img class="' . $cls . '" src="' . h($p) . '" alt="Averpeak"' . ($s ? ' width="' . $s[0] . '" height="' . $s[1] . '"' : '') . '>'; };
    if ($where === 'footer') return $ok($d) ? $img($d, 'brand-img') : $img($l, 'brand-img brand-img--invert');
    if ($ok($l) && $ok($d)) return $img($l, 'brand-img brand-img--light has-dark') . $img($d, 'brand-img brand-img--dark');
    return $img($ok($l) ? $l : $d, 'brand-img');
}
