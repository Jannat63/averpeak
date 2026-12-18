<?php
function handle_page_actions(&$msg, $post) {
    if (isset($_GET['preview_page'])) {
        $p = q('SELECT * FROM pages WHERE id=?', [(int)$_GET['preview_page']])->fetch();
        if ($p) {
            page_top('Preview: ' . $p['title'], '', SITE . '/' . $p['slug'], '<meta name="robots" content="noindex">', $p['slug']);
            if ($p['slug'] === 'services') {
                require_once __DIR__ . '/services_page.php';
                render_services_page($p);
            } elseif ($p['slug'] === 'about') {
                require_once __DIR__ . '/about_page.php';
                render_about_page($p);
            } elseif ($p['slug'] === 'faq') {
                require_once __DIR__ . '/faq_page.php';
                render_faq_page($p);
            } else {
                echo '<div class="wrap page"><p><a class="text-link" href="/admin?view=pages&amp;id=' . (int)$p['id'] . '">← Back to editor</a></p><h1>' . h($p['title']) . '</h1><p class="deck">' . h($p['intro']) . '</p><div class="post">' . render($p['body']) . '</div></div>';
            }
            page_end();
            exit;
        }
    }
    if (!$post) return;
    if (isset($_POST['delete_msg'])) { q('DELETE FROM messages WHERE id=?', [(int)$_POST['id']]); audit_log('delete', 'message', (int)$_POST['id']); $msg = 'Message deleted.'; }
    if (isset($_POST['delete_page'])) { q('DELETE FROM pages WHERE id=?', [(int)$_POST['id']]); audit_log('delete', 'page', (int)$_POST['id']); discovery_sync_static(); header('Location: /admin?view=pages'); exit; }
    if (!isset($_POST['save_page'])) return;
    $v = []; foreach (['title', 'slug', 'intro', 'body', 'seo_title', 'meta_description', 'status'] as $k) $v[$k] = trim((string)($_POST[$k] ?? ''));
    $id = (int)($_POST['id'] ?? 0);
    $v['slug'] = trim(preg_replace('~[^a-z0-9]+~', '-', strtolower($v['slug'] ?: $v['title'])), '-');
    if (!$v['title'] || !$v['slug'] || in_array($v['slug'], RESERVED_SLUGS, true)) { $msg = 'Not saved: add a title and an unused web address.'; return; }
    if (q('SELECT 1 FROM pages WHERE slug=? AND id<>?', [$v['slug'], $id])->fetch()) { $msg = 'Not saved: that web address is taken.'; return; }
    $v['body'] = clean($v['body']); $v['status'] = $v['status'] === 'published' ? 'published' : 'draft';
    if ($v['status'] === 'published' && strpos($v['body'], '[Add') !== false) { $msg = 'Not published: replace every [Add ...] placeholder first.'; return; }
    $v += ['in_menu' => isset($_POST['in_menu']) ? 1 : 0, 'in_footer' => isset($_POST['in_footer']) ? 1 : 0, 'sort_order' => (int)($_POST['sort_order'] ?? 0), 'updated_at' => date('Y-m-d H:i')];
    if ($v['slug'] === 'contact') foreach (['contact_email', 'contact_phone', 'contact_location'] as $k) q('REPLACE INTO settings VALUES (?,?)', [$k, trim((string)($_POST[$k] ?? ''))]);
    if ($id) q('UPDATE pages SET ' . implode('=?,', array_keys($v)) . '=? WHERE id=?', array_merge(array_values($v), [$id]));
    else { q('INSERT INTO pages (' . implode(',', array_keys($v)) . ') VALUES (' . implode(',', array_fill(0, count($v), '?')) . ')', array_values($v)); $id = (int)db()->lastInsertId(); }
    audit_log('save', 'page', $id, $v['title']);
    discovery_sync_static();
    header('Location: /admin?view=pages&id=' . $id . '&done=1'); exit;
}
function render_pages_view($token) {
    if (!isset($_GET['id']) && !isset($_POST['save_page'])) {
        echo '<section><p><a class="btn" href="/admin?view=pages&amp;id=0">New page</a></p><div class="scroll"><table><thead><tr><th>Page</th><th>Address</th><th>Status</th></tr></thead><tbody>';
        foreach (q('SELECT * FROM pages ORDER BY sort_order, id') as $r) echo '<tr><td><a href="/admin?view=pages&amp;id=' . $r['id'] . '"><strong>' . h($r['title']) . '</strong></a></td><td>/' . h($r['slug']) . '</td><td><span class="tag ' . ($r['status'] === 'published' ? 'Published' : '') . '">' . ucfirst($r['status']) . '</span></td></tr>';
        echo '</tbody></table></div></section>'; return;
    }
    $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
    $p = ($id ? q('SELECT * FROM pages WHERE id=?', [$id])->fetch() : false) ?: ['title' => '', 'slug' => '', 'intro' => '', 'body' => '', 'seo_title' => '', 'meta_description' => '', 'status' => 'draft', 'in_menu' => 0, 'in_footer' => 1, 'sort_order' => 20];
    if (isset($_POST['save_page'])) { foreach (['title', 'slug', 'intro', 'body', 'seo_title', 'meta_description', 'status', 'sort_order'] as $k) $p[$k] = (string)($_POST[$k] ?? ''); $p['in_menu'] = isset($_POST['in_menu']); $p['in_footer'] = isset($_POST['in_footer']); }
    $in = function ($label, $k, $val, $extra = '') { echo "<label>$label<input name=\"$k\" value=\"" . h($val) . "\" $extra></label>"; };
    echo '<form method="post" action="/admin?view=pages">' . $token . '<input type="hidden" name="id" value="' . $id . '"><section>';
    if ($p['slug'] === 'services' || $p['slug'] === 'about' || $p['slug'] === 'faq') {
        echo '<p class="alert">Note: <strong>/' . h($p['slug']) . '</strong> renders a structured consultancy template (<code>blog/' . h($p['slug']) . '_page.php</code>). Title, Short introduction, SEO title, and Meta description edited here update its metadata and hero copy.</p>';
    }
    $in('Title', 'title', $p['title'], 'required'); $in('Web address (after averpeak.com/)', 'slug', $p['slug']); $in('Short introduction', 'intro', $p['intro']);
    echo '<label>Content<textarea id="pagebody" name="body" rows="18">' . h($p['body']) . '</textarea></label></section>';
    if ($p['slug'] === 'contact') { echo '<section><h2>Contact details</h2>'; foreach (['contact_email' => 'Email (shown, and receives messages)', 'contact_phone' => 'Phone', 'contact_location' => 'Location'] as $k => $l) $in($l, $k, $_POST[$k] ?? cfg($k)); echo '</section>'; }
    echo '<section><h2>Search and publishing</h2>'; $in('SEO title', 'seo_title', $p['seo_title'], 'maxlength="70"'); $in('Meta description', 'meta_description', $p['meta_description'], 'maxlength="170"'); $in('Menu order', 'sort_order', $p['sort_order'], 'type="number"');
    echo '<label><input type="checkbox" name="in_menu"' . ($p['in_menu'] ? ' checked' : '') . '> Show in menu</label><label><input type="checkbox" name="in_footer"' . ($p['in_footer'] ? ' checked' : '') . '> Show in footer</label><label>Status<select name="status"><option value="draft">Draft (hidden)</option><option value="published"' . ($p['status'] === 'published' ? ' selected' : '') . '>Published</option></select></label><button class="btn" name="save_page">Save page</button> ';
    if ($id) echo '<a href="/admin?preview_page=' . $id . '">Preview saved version</a> <button class="danger" name="delete_page" formnovalidate onclick="return confirm(\'Delete this page?\')">Delete</button>';
    echo '</section></form>';
    echo <<<'JS'
<script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.6/tinymce.min.js" referrerpolicy="origin"></script>
<script>
if (window.tinymce) tinymce.init({ skin: document.documentElement.dataset.theme === 'dark' ? 'oxide-dark' : 'oxide', content_css: document.documentElement.dataset.theme === 'dark' ? 'dark' : 'default', selector: '#pagebody', height: 520, menubar: false, branding: false, promotion: false, convert_urls: false, image_caption: true,
  plugins: 'lists link image table code fullscreen autolink', toolbar: 'undo redo | blocks | bold italic | bullist numlist blockquote | link image table | code fullscreen',
  block_formats: 'Paragraph=p; Heading 2=h2; Heading 3=h3',
  images_upload_handler: async blob => {
    const data = new FormData(); data.append('csrf', document.querySelector('[name=csrf]').value); data.append('inline', blob.blob(), blob.filename());
    const url = (await (await fetch('/admin', { method: 'POST', body: data })).json()).url;
    if (!url) throw 'Use a JPG, PNG or WebP under 4 MB.';
    return url;
  } });
</script>
JS;
}
function render_messages_view($token) {
    $rows = q('SELECT * FROM messages ORDER BY id DESC LIMIT 100')->fetchAll();
    if (!$rows) echo '<section><p>No messages yet.</p></section>';
    foreach ($rows as $m) echo '<section><h2>' . h($m['subject'] ?: 'Message') . '</h2><p><strong>' . h($m['name']) . '</strong> · <a href="mailto:' . h($m['email']) . '">' . h($m['email']) . '</a> · ' . h($m['created_at']) . '</p><p>' . nl2br(h($m['message'])) . '</p><form method="post" action="/admin?view=messages" onsubmit="return confirm(\'Delete this message?\')">' . $token . '<input type="hidden" name="id" value="' . (int)$m['id'] . '"><button class="danger" name="delete_msg">Delete</button></form></section>';
}
