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
            } elseif (in_array($p['slug'], ['privacy-policy', 'editorial-policy', 'terms'], true)) {
                require_once __DIR__ . '/policy_page.php';
                render_policy_page($p['slug'], $p);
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
    if (isset($_POST['video_action'])) { handle_video_action($msg); }
    if (!isset($_POST['save_page'])) return;
    $v = []; foreach (['title', 'slug', 'intro', 'body', 'seo_title', 'meta_description', 'status'] as $k) $v[$k] = trim((string)($_POST[$k] ?? ''));
    $id = (int)($_POST['id'] ?? 0);
    $v['slug'] = trim(preg_replace('~[^a-z0-9]+~', '-', strtolower($v['slug'] ?: $v['title'])), '-');
    if (!$v['title'] || !$v['slug'] || in_array($v['slug'], RESERVED_SLUGS, true)) { $msg = 'Not saved: add a title and an unused web address.'; return; }
    if (q('SELECT 1 FROM pages WHERE slug=? AND id<>?', [$v['slug'], $id])->fetch()) { $msg = 'Not saved: that web address is taken.'; return; }
    $v['body'] = clean($v['body']); $v['status'] = $v['status'] === 'published' ? 'published' : 'draft';
    if ($v['status'] === 'published' && strpos($v['body'], '[Add') !== false) { $msg = 'Not published: replace every [Add ...] placeholder first.'; return; }
    $v += ['in_menu' => isset($_POST['in_menu']) ? 1 : 0, 'in_footer' => isset($_POST['in_footer']) ? 1 : 0, 'sort_order' => (int)($_POST['sort_order'] ?? 0), 'updated_at' => date('Y-m-d H:i')];
    if ($v['slug'] === 'contact') {
        contact_acc_save();
        foreach (['contact_email', 'contact_phone', 'contact_location'] as $k) {
            $val = is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
            if ($k === 'contact_email' && $val !== '' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
                $msg = 'Not saved: enter a valid contact email address.';
                return;
            }
            q('REPLACE INTO settings VALUES (?,?)', [$k, str_replace(["\r", "\n", "\0"], '', $val)]);
        }
    }
    if ($id) q('UPDATE pages SET ' . implode('=?,', array_keys($v)) . '=? WHERE id=?', array_merge(array_values($v), [$id]));
    else { q('INSERT INTO pages (' . implode(',', array_keys($v)) . ') VALUES (' . implode(',', array_fill(0, count($v), '?')) . ')', array_values($v)); $id = (int)db()->lastInsertId(); }
    $schemaErr = schema_save_selection('pages', $id);
    audit_log('save', 'page', $id, $v['title']);
    if ($schemaErr) { $_SESSION['flash'] = 'Page saved. ' . $schemaErr; discovery_sync_static(); header('Location: /admin?view=pages&id=' . $id . '&saved=1'); exit; }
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
    if (in_array($p['slug'], ['services', 'about', 'faq', 'privacy-policy', 'editorial-policy', 'terms'], true)) {
        $tpl = in_array($p['slug'], ['privacy-policy', 'editorial-policy', 'terms'], true) ? 'policy_page.php' : ($p['slug'] . '_page.php');
        echo '<p class="alert">Note: <strong>/' . h($p['slug']) . '</strong> renders a structured Averpeak template (<code>blog/' . h($tpl) . '</code>). Title, Short introduction, SEO title, and Meta description edited here update its metadata and hero copy.</p>';
    }
    $in('Title', 'title', $p['title'], 'required'); $in('Web address (after averpeak.com/)', 'slug', $p['slug']); $in('Short introduction', 'intro', $p['intro']);
    echo '<label>Content<textarea id="pagebody" name="body" rows="18">' . h($p['body']) . '</textarea></label></section>';
    if ($p['slug'] === 'contact') { echo '<section><h2>Contact details</h2>'; foreach (['contact_email' => 'Email (shown, and receives messages)', 'contact_phone' => 'Phone', 'contact_location' => 'Location'] as $k => $l) $in($l, $k, $_POST[$k] ?? cfg($k)); echo '</section>'; }

    if ($p['slug'] === 'contact') {
        $items = isset($_POST['save_page']) ? array_map(function ($q, $a) { return ['q' => (string)$q, 'a' => (string)$a]; }, (array)($_POST['acc_q'] ?? []), (array)($_POST['acc_a'] ?? [])) : contact_acc_items();
        echo '<section><h2>Expandable sections (SEO text)</h2><p class="hint">Shown under the form as click-to-open sections. Write plain text; use [text](/page) for links.</p>';
        echo '<label>Heading above the sections<input name="acc_heading" value="' . h(isset($_POST['save_page']) ? ($_POST['acc_heading'] ?? '') : (cfg('contact_acc_heading') ?: 'Before you get in touch')) . '" maxlength="120"></label>';
        echo '<label class="check"><input type="checkbox" name="acc_open"' . ((isset($_POST['save_page']) ? isset($_POST['acc_open']) : cfg('contact_acc_open') === '1') ? ' checked' : '') . '> Open the first section by default</label><div id="acc-list" class="repeater-list">';
        foreach ($items as $it) echo '<div class="repeater-item"><div class="repeater-head"><strong>Section</strong><span class="row-actions"><button type="button" class="btn-sm" data-act="up">↑</button><button type="button" class="btn-sm" data-act="down">↓</button><button type="button" class="danger btn-sm" data-act="del">Remove</button></span></div><label>Title<input name="acc_q[]" value="' . h($it['q']) . '" maxlength="200"></label><label>Text<textarea name="acc_a[]" rows="4" maxlength="4000">' . h($it['a']) . '</textarea></label></div>';
        echo '</div><button type="button" id="acc-add">+ Add section</button></section>';
        echo <<<'JS'
<script>
(function () {
  var list = document.getElementById('acc-list');
  function row() { var d = document.createElement('div'); d.className = 'repeater-item'; d.innerHTML = '<div class="repeater-head"><strong>Section</strong><span class="row-actions"><button type="button" class="btn-sm" data-act="up">↑</button><button type="button" class="btn-sm" data-act="down">↓</button><button type="button" class="danger btn-sm" data-act="del">Remove</button></span></div><label>Title<input name="acc_q[]" maxlength="200"></label><label>Text<textarea name="acc_a[]" rows="4" maxlength="4000"></textarea></label>'; return d; }
  document.getElementById('acc-add').onclick = function () { var r = row(); list.appendChild(r); r.querySelector('input').focus(); };
  list.addEventListener('click', function (e) {
    var b = e.target.closest('[data-act]'); if (!b) return; var item = b.closest('.repeater-item');
    if (b.dataset.act === 'del') item.remove();
    else if (b.dataset.act === 'up' && item.previousElementSibling) list.insertBefore(item, item.previousElementSibling);
    else if (b.dataset.act === 'down' && item.nextElementSibling) list.insertBefore(item.nextElementSibling, item);
  });
})();
</script>
JS;
    }
    echo schema_admin_box('pages', $p + ['id' => $id], $id ? render((string)$p['body']) : '', $id && !empty($p['slug']) ? SITE . '/' . $p['slug'] : '');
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
    $spamBlocked = (int)cfg('spam_blocked_count');
    $spamBadge = '<span class="gemini-badge" title="Dual honeypot, one-time HMAC nonce, rate limits, duplicate &amp; link/content filter">Spam shield active · ' . $spamBlocked . ' blocked</span>';
    $rows = q('SELECT * FROM messages ORDER BY id DESC LIMIT 200')->fetchAll();
    if (!$rows) {
        echo '<section class="msg-empty"><p>' . $spamBadge . '</p><p>No enquiry messages yet. Submissions from Home, Services, About, and Contact forms will appear here.</p></section>';
        return;
    }
    $msgIco = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M8 10h8M8 14h5" stroke-linecap="round"/></svg>';
    $calIco = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18" stroke-linecap="round"/></svg>';
    $clkIco = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2" stroke-linecap="round"/></svg>';
    $chevIco = '<svg viewBox="0 0 16 16" width="15" height="15" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M6 4l4 4-4 4"/></svg>';

    $prepared = [];
    foreach ($rows as $r) {
        $rawDt = (string)($r['created_at'] ?? '');
        $ts = $rawDt !== '' ? strtotime($rawDt) : false;
        $dateLabel = $ts ? date('M j, Y', $ts) : substr($rawDt, 0, 10);
        $timeLabel = $ts ? date('g:i A', $ts) : '';
        $codeDate = $ts ? date('YmdHis', $ts) : preg_replace('~\D+~', '', $rawDt);
        $preview = trim((string)preg_replace('~\s+~', ' ', (string)($r['message'] ?? '')));
        $prepared[] = [
            'id' => (int)$r['id'],
            'code' => '#MSG-' . ($codeDate ?: (string)$r['id']) . '-' . (int)$r['id'],
            'name' => (string)($r['name'] ?? ''),
            'email' => (string)($r['email'] ?? ''),
            'subject' => (string)($r['subject'] ?? ''),
            'message' => (string)($r['message'] ?? ''),
            'preview' => $preview,
            'date' => $dateLabel,
            'time' => $timeLabel,
            'ts' => $ts ? (int)$ts : 0,
        ];
    }

    echo '<div class="msg-shell">';
    echo '<div class="msg-toolbar">'
        . '<div class="msg-filter-group">' . $spamBadge
        . '<select id="msg-filter-mode" aria-label="Filter messages">'
        . '<option value="all">All Messages (' . count($prepared) . ')</option>'
        . '<option value="subject">With Subject / URL</option>'
        . '<option value="week">Last 7 Days</option>'
        . '</select>'
        . '<input type="search" id="msg-search" placeholder="Filter by sender, email or keyword..." aria-label="Filter messages">'
        . '</div>'
        . '<div class="msg-pager" id="msg-pager">'
        . '<span id="msg-range"></span>'
        . '<button type="button" class="msg-pg-btn" id="msg-prev" aria-label="Previous page">‹</button>'
        . '<span class="msg-pg-nums" id="msg-pg-nums"></span>'
        . '<button type="button" class="msg-pg-btn" id="msg-next" aria-label="Next page">›</button>'
        . '</div>'
        . '</div>';

    echo '<div class="msg-stage">';
    echo '<div class="msg-list" id="msg-list" role="listbox" aria-label="Enquiry messages">';
    foreach ($prepared as $idx => $item) {
        $titleLine = $item['name'] ?: ($item['subject'] ?: $item['email']);
        $subSnippet = ($item['subject'] ? $item['subject'] . ' · ' : '') . $item['preview'];
        $searchBlob = strtolower($item['name'] . ' ' . $item['email'] . ' ' . $item['subject'] . ' ' . $item['message'] . ' ' . $item['code']);
        echo '<button type="button" class="msg-row' . ($idx === 0 ? ' is-active' : '') . '"'
            . ' data-msg-id="' . $item['id'] . '"'
            . ' data-msg-search="' . h($searchBlob) . '"'
            . ' data-msg-subject="' . ($item['subject'] !== '' ? '1' : '0') . '"'
            . ' data-msg-ts="' . $item['ts'] . '"'
            . ' role="option" aria-selected="' . ($idx === 0 ? 'true' : 'false') . '">'
            . '<span class="msg-row-ico">' . $msgIco . '</span>'
            . '<span class="msg-row-main">'
            . '<strong>' . h($titleLine) . '</strong>'
            . '<small>' . h($subSnippet) . '</small>'
            . '</span>'
            . '<span class="msg-row-time"><b>' . h($item['date']) . '</b><small>' . h($item['time']) . '</small></span>'
            . '<span class="msg-row-chev">' . $chevIco . '</span>'
            . '</button>';
    }
    echo '</div>';

    $first = $prepared[0];
    echo '<aside class="msg-reader" id="msg-reader" aria-label="Selected message details">'
        . '<div class="msg-reader-head">'
        . '<span class="msg-row-ico">' . $msgIco . '</span>'
        . '<div class="msg-reader-title">'
        . '<h2 id="mr-name">' . h($first['name'] ?: 'Enquiry') . '</h2>'
        . '<div class="msg-reader-dt">'
        . '<span>' . $calIco . '<span id="mr-date">' . h($first['date']) . '</span></span>'
        . '<span>' . $clkIco . '<span id="mr-time">' . h($first['time']) . '</span></span>'
        . '</div></div>'
        . '<button type="button" class="msg-close" id="mr-close" aria-label="Close message details">×</button>'
        . '</div>'
        . '<div class="msg-reader-subject" id="mr-subject-wrap"' . ($first['subject'] === '' ? ' hidden' : '') . '><span>Subject / URL:</span> <strong id="mr-subject">' . h($first['subject']) . '</strong></div>'
        . '<div class="msg-reader-box"><p id="mr-body">' . h($first['message']) . '</p></div>'
        . '<dl class="msg-reader-meta">'
        . '<div><dt># Message ID</dt><dd id="mr-code">' . h($first['code']) . '</dd></div>'
        . '<div><dt>@ Sender Email</dt><dd><a id="mr-email" href="mailto:' . h($first['email']) . '">' . h($first['email']) . '</a></dd></div>'
        . '</dl>'
        . '<div class="msg-reader-actions">'
        . '<a class="btn btn-sm" id="mr-reply" href="mailto:' . h($first['email']) . '?subject=' . rawurlencode('Re: ' . ($first['subject'] ?: 'Averpeak enquiry')) . '">Reply via Email →</a>'
        . '<button type="button" class="btn btn-sm btn-ghost" id="mr-ai-btn">✨ Draft Reply with Gemini</button>'
        . '<form method="post" action="/admin?view=messages" onsubmit="return confirm(\'Delete this message?\')">' . $token . '<input type="hidden" name="id" id="mr-del-id" value="' . $first['id'] . '"><button class="danger btn-sm" name="delete_msg">Delete</button></form>'
        . '</div>'
        . '<div class="gemini-triage-box" id="mr-ai-box" hidden>'
        . '<div class="gemini-head"><strong>Gemini Triage &amp; Reply Draft</strong><span class="gemini-badge">gemini-4-hydrogen</span></div>'
        . '<p class="gemini-status" id="mr-ai-status" hidden></p>'
        . '<div class="gemini-chips" id="mr-ai-chips"></div>'
        . '<ul class="gemini-checklist" id="mr-ai-checks"></ul>'
        . '<label class="gemini-draft-lbl">Suggested Reply<textarea class="gemini-draft-area" id="mr-ai-draft" rows="6"></textarea></label>'
        . '<div class="head-actions"><button type="button" class="btn btn-sm btn-ghost" id="mr-ai-copy">Copy Reply</button></div>'
        . '</div>'
        . '</aside>';
    echo '</div></div>';

    echo '<script>window.__ADMIN_MSGS=' . json_encode($prepared, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) . ';window.__ADMIN_CSRF=' . json_encode($_SESSION['csrf']) . ';</script>';
    echo <<<'JS'
<script>
(function(){
  var data = Array.isArray(window.__ADMIN_MSGS) ? window.__ADMIN_MSGS : [];
  if (!data.length) return;
  var byId = {};
  data.forEach(function(m){ byId[String(m.id)] = m; });

  var listEl = document.getElementById('msg-list');
  var rows = Array.prototype.slice.call(listEl.querySelectorAll('.msg-row'));
  var reader = document.getElementById('msg-reader');
  var modeSel = document.getElementById('msg-filter-mode');
  var searchInp = document.getElementById('msg-search');
  var rangeEl = document.getElementById('msg-range');
  var numsEl = document.getElementById('msg-pg-nums');
  var prevBtn = document.getElementById('msg-prev');
  var nextBtn = document.getElementById('msg-next');
  var closeBtn = document.getElementById('mr-close');
  var aiBtn = document.getElementById('mr-ai-btn');
  var aiBox = document.getElementById('mr-ai-box');
  var aiStatus = document.getElementById('mr-ai-status');
  var aiChips = document.getElementById('mr-ai-chips');
  var aiChecks = document.getElementById('mr-ai-checks');
  var aiDraft = document.getElementById('mr-ai-draft');
  var aiCopy = document.getElementById('mr-ai-copy');
  var currentMsg = data[0] || null;

  var perPage = 6;
  var page = 1;
  var filtered = rows.slice();

  function openMessage(id) {
    var m = byId[String(id)];
    if (!m || !reader) return;
    rows.forEach(function(r){
      var active = r.getAttribute('data-msg-id') === String(id);
      r.classList.toggle('is-active', active);
      r.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    document.getElementById('mr-name').textContent = m.name || 'Enquiry';
    document.getElementById('mr-date').textContent = m.date || '';
    document.getElementById('mr-time').textContent = m.time || '';
    var subWrap = document.getElementById('mr-subject-wrap');
    document.getElementById('mr-subject').textContent = m.subject || '';
    subWrap.hidden = !m.subject;
    document.getElementById('mr-body').textContent = m.message || '';
    document.getElementById('mr-code').textContent = m.code || '';
    var emailEl = document.getElementById('mr-email');
    emailEl.textContent = m.email || '';
    emailEl.href = m.email ? 'mailto:' + m.email : '#';
    document.getElementById('mr-reply').href = m.email ? ('mailto:' + m.email + '?subject=' + encodeURIComponent('Re: ' + (m.subject || 'Averpeak enquiry'))) : '#';
    document.getElementById('mr-del-id').value = m.id;
    currentMsg = m;
    if (aiBox) aiBox.hidden = true;
    reader.hidden = false;
  }

  function renderPage() {
    var total = filtered.length;
    var pages = Math.max(1, Math.ceil(total / perPage));
    if (page > pages) page = pages;
    var start = (page - 1) * perPage;
    var end = Math.min(total, start + perPage);

    rows.forEach(function(r){ r.hidden = true; });
    filtered.slice(start, end).forEach(function(r){ r.hidden = false; });

    rangeEl.textContent = total ? ('Showing ' + (start + 1) + '–' + end + ' of ' + total) : '0 messages';
    prevBtn.disabled = page <= 1;
    nextBtn.disabled = page >= pages;
    numsEl.textContent = '';
    for (var p = 1; p <= pages; p++) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'msg-pg-btn' + (p === page ? ' is-cur' : '');
      b.textContent = p;
      b.setAttribute('data-page', p);
      b.addEventListener('click', function(){ page = parseInt(this.getAttribute('data-page'), 10); renderPage(); });
      numsEl.appendChild(b);
    }
  }

  function applyFilters() {
    var q = (searchInp.value || '').trim().toLowerCase();
    var mode = modeSel.value;
    var cutoff = Math.floor(Date.now() / 1000) - (7 * 86400);
    filtered = rows.filter(function(r){
      if (mode === 'subject' && r.getAttribute('data-msg-subject') !== '1') return false;
      if (mode === 'week' && parseInt(r.getAttribute('data-msg-ts') || '0', 10) < cutoff) return false;
      if (q && (r.getAttribute('data-msg-search') || '').indexOf(q) === -1) return false;
      return true;
    });
    page = 1;
    if (aiBtn) {
    aiBtn.addEventListener('click', async function(){
      if (!currentMsg || !aiBox) return;
      aiBox.hidden = false;
      aiStatus.hidden = false;
      aiStatus.textContent = 'Analyzing enquiry with Gemini...';
      aiChips.textContent = '';
      aiChecks.textContent = '';
      aiDraft.value = '';
      aiBtn.classList.add('busy'); aiBtn.disabled = true;
      try {
        var fd = new FormData();
        fd.append('csrf', window.__ADMIN_CSRF || '');
        fd.append('gemini_action', 'triage_enquiry');
        fd.append('name', currentMsg.name || '');
        fd.append('subject', currentMsg.subject || '');
        fd.append('message', currentMsg.message || '');
        var res = await (await fetch('/admin', { method: 'POST', body: fd })).json();
        if (!res.ok) { aiStatus.textContent = res.error || 'Gemini request failed.'; return; }
        var d = res.data || {};
        aiStatus.hidden = true;
        [d.recommended_service, d.recommended_lead ? ('Lead: ' + d.recommended_lead) : '', d.urgency ? ('Urgency: ' + d.urgency) : ''].filter(Boolean).forEach(function(txt){
          var span = document.createElement('span');
          span.className = 'gemini-chip';
          span.textContent = txt;
          aiChips.appendChild(span);
        });
        (Array.isArray(d.audit_checklist) ? d.audit_checklist : []).forEach(function(item){
          var li = document.createElement('li');
          li.textContent = item;
          aiChecks.appendChild(li);
        });
        aiDraft.value = d.reply_draft || '';
        if (currentMsg.email) {
          document.getElementById('mr-reply').href = 'mailto:' + currentMsg.email
            + '?subject=' + encodeURIComponent(d.reply_subject || ('Re: ' + (currentMsg.subject || 'Averpeak enquiry')))
            + '&body=' + encodeURIComponent(d.reply_draft || '');
        }
      } catch (err) {
        aiStatus.textContent = 'Network error calling Gemini.';
      } finally {
        aiBtn.classList.remove('busy'); aiBtn.disabled = false;
      }
    });
  }
  if (aiCopy) {
    aiCopy.addEventListener('click', function(){
      if (!aiDraft.value) return;
      navigator.clipboard && navigator.clipboard.writeText(aiDraft.value);
      aiCopy.textContent = 'Copied!';
      setTimeout(function(){ aiCopy.textContent = 'Copy Reply'; }, 1600);
    });
  }
  renderPage();
  }

  rows.forEach(function(r){
    r.addEventListener('click', function(){ openMessage(r.getAttribute('data-msg-id')); });
  });
  modeSel.addEventListener('change', applyFilters);
  searchInp.addEventListener('input', applyFilters);
  prevBtn.addEventListener('click', function(){ if (page > 1) { page--; renderPage(); } });
  nextBtn.addEventListener('click', function(){ page++; renderPage(); });
  if (closeBtn) {
    closeBtn.addEventListener('click', function(){
      reader.hidden = true;
      rows.forEach(function(r){ r.classList.remove('is-active'); r.setAttribute('aria-selected', 'false'); });
    });
  }
  if (aiBtn) {
    aiBtn.addEventListener('click', async function(){
      if (!currentMsg || !aiBox) return;
      aiBox.hidden = false;
      aiStatus.hidden = false;
      aiStatus.textContent = 'Analyzing enquiry with Gemini...';
      aiChips.textContent = '';
      aiChecks.textContent = '';
      aiDraft.value = '';
      aiBtn.classList.add('busy'); aiBtn.disabled = true;
      try {
        var fd = new FormData();
        fd.append('csrf', window.__ADMIN_CSRF || '');
        fd.append('gemini_action', 'triage_enquiry');
        fd.append('name', currentMsg.name || '');
        fd.append('subject', currentMsg.subject || '');
        fd.append('message', currentMsg.message || '');
        var res = await (await fetch('/admin', { method: 'POST', body: fd })).json();
        if (!res.ok) { aiStatus.textContent = res.error || 'Gemini request failed.'; return; }
        var d = res.data || {};
        aiStatus.hidden = true;
        [d.recommended_service, d.recommended_lead ? ('Lead: ' + d.recommended_lead) : '', d.urgency ? ('Urgency: ' + d.urgency) : ''].filter(Boolean).forEach(function(txt){
          var span = document.createElement('span');
          span.className = 'gemini-chip';
          span.textContent = txt;
          aiChips.appendChild(span);
        });
        (Array.isArray(d.audit_checklist) ? d.audit_checklist : []).forEach(function(item){
          var li = document.createElement('li');
          li.textContent = item;
          aiChecks.appendChild(li);
        });
        aiDraft.value = d.reply_draft || '';
        if (currentMsg.email) {
          document.getElementById('mr-reply').href = 'mailto:' + currentMsg.email
            + '?subject=' + encodeURIComponent(d.reply_subject || ('Re: ' + (currentMsg.subject || 'Averpeak enquiry')))
            + '&body=' + encodeURIComponent(d.reply_draft || '');
        }
      } catch (err) {
        aiStatus.textContent = 'Network error calling Gemini.';
      } finally {
        aiBtn.classList.remove('busy'); aiBtn.disabled = false;
      }
    });
  }
  if (aiCopy) {
    aiCopy.addEventListener('click', function(){
      if (!aiDraft.value) return;
      navigator.clipboard && navigator.clipboard.writeText(aiDraft.value);
      aiCopy.textContent = 'Copied!';
      setTimeout(function(){ aiCopy.textContent = 'Copy Reply'; }, 1600);
    });
  }
  renderPage();
  var openId = new URLSearchParams(location.search).get('open');
  if (openId && byId[openId]) openMessage(openId);
})();
</script>
JS;
}

function handle_video_action(&$msg) {
    $act = (string)$_POST['video_action']; $id = (int)($_POST['video_id'] ?? 0);
    $flash = function ($text) { $_SESSION['flash'] = $text; header('Location: /admin?view=videos&saved=1'); exit; };
    if ($act === 'save') {
        $yt = youtube_id($_POST['video_url'] ?? '');
        $tag = trim(preg_replace('~\s+~', ' ', (string)($_POST['video_tag'] ?? ''))); $title = trim(preg_replace('~\s+~', ' ', (string)($_POST['video_title'] ?? '')));
        if ($yt === '') { $msg = 'That does not look like a YouTube link. Paste a Shorts, watch or youtu.be link.'; return; }
        if ($title === '') { $msg = 'Add a title for the video.'; return; }
        $tag = str_cut($tag !== '' ? $tag : 'Growth Reel', 120); $title = str_cut($title, 200);
        if (q('SELECT 1 FROM videos WHERE youtube_id=? AND id<>?', [$yt, $id])->fetch()) { $msg = 'That video is already in the list.'; return; }
        if ($id) { q('UPDATE videos SET youtube_id=?, tag=?, title=? WHERE id=?', [$yt, $tag, $title, $id]); audit_log('update', 'video', $id, $title); $flash('Video saved.'); }
        if ((int)q('SELECT COUNT(*) FROM videos')->fetchColumn() >= 24) { $msg = 'You can keep up to 24 videos. Delete one first.'; return; }
        $next = (int)q('SELECT COALESCE(MAX(sort_order),0)+1 FROM videos')->fetchColumn();
        q('INSERT INTO videos (youtube_id, tag, title, sort_order, is_active, created_at) VALUES (?,?,?,?,1,?)', [$yt, $tag, $title, $next, date('Y-m-d H:i:s')]);
        audit_log('create', 'video', (int)db()->lastInsertId(), $title); $flash('Video added. It now appears on the homepage.');
    }
    if (!$id) return;
    if ($act === 'delete') { q('DELETE FROM videos WHERE id=?', [$id]); audit_log('delete', 'video', $id); $flash('Video deleted.'); }
    if ($act === 'toggle') { q('UPDATE videos SET is_active = 1 - is_active WHERE id=?', [$id]); $flash('Visibility updated.'); }
    if ($act === 'up' || $act === 'down') {
        $ids = array_map('intval', array_column(q('SELECT id FROM videos ORDER BY sort_order, id')->fetchAll(), 'id')); $i = array_search($id, $ids, true);
        $j = $act === 'up' ? $i - 1 : $i + 1;
        if ($i !== false && isset($ids[$j])) { [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]]; foreach ($ids as $n => $vid) q('UPDATE videos SET sort_order=? WHERE id=?', [$n + 1, $vid]); }
        $flash('Order updated.');
    }
}
function render_videos_view($token) {
    $rows = q('SELECT * FROM videos ORDER BY sort_order, id')->fetchAll(); $shown = 0;
    echo '<section><h2>Add a YouTube video</h2><p class="hint">Paste a YouTube Shorts, watch or youtu.be link. The thumbnail loads automatically. The homepage shows the first 8 visible videos, in the order below.</p>';
    echo '<form method="post" action="/admin?view=videos" class="video-add">' . $token . '<input type="hidden" name="video_action" value="save"><input type="hidden" name="video_id" value="0">';
    echo '<label>YouTube link<input name="video_url" placeholder="https://www.youtube.com/shorts/…" required></label><label>Label (small tag on the video)<input name="video_tag" maxlength="120" placeholder="e.g. SEO &amp; Growth Strategy"></label><label>Title<input name="video_title" maxlength="200" required placeholder="e.g. Search Visibility Reel"></label><button class="btn">Add video</button></form></section>';
    echo '<section><h2>Videos (' . count($rows) . ')</h2>';
    if (!$rows) echo '<div class="none"><p>No videos yet. The videos section is hidden on the homepage until you add one.</p></div>';
    foreach ($rows as $v) {
        if ($v['is_active'] && $shown < 8) $shown++;
        $live = $v['is_active'] ? 'Visible' : 'Hidden';
        echo '<form method="post" action="/admin?view=videos" class="video-row' . ($v['is_active'] ? '' : ' is-off') . '">' . $token . '<input type="hidden" name="video_id" value="' . (int)$v['id'] . '">';
        echo '<a class="video-thumb" href="https://www.youtube.com/watch?v=' . h($v['youtube_id']) . '" target="_blank" rel="noopener" aria-label="Watch on YouTube"><img src="https://i.ytimg.com/vi/' . h($v['youtube_id']) . '/mqdefault.jpg" alt="" loading="lazy" width="90" height="160"></a>';
        echo '<div class="video-fields"><label>YouTube link<input name="video_url" value="https://www.youtube.com/shorts/' . h($v['youtube_id']) . '"></label><label>Label<input name="video_tag" value="' . h($v['tag']) . '" maxlength="120"></label><label>Title<input name="video_title" value="' . h($v['title']) . '" maxlength="200"></label>';
        echo '<div class="video-actions"><span class="tag ' . ($v['is_active'] ? 'Published' : '') . '">' . $live . '</span><button class="btn-sm" name="video_action" value="save">Save</button><button type="submit" class="btn-sm" name="video_action" value="up" formnovalidate aria-label="Move up">↑</button><button type="submit" class="btn-sm" name="video_action" value="down" formnovalidate aria-label="Move down">↓</button><button type="submit" class="btn-sm" name="video_action" value="toggle" formnovalidate>' . ($v['is_active'] ? 'Hide' : 'Show') . '</button><button type="submit" class="danger btn-sm" name="video_action" value="delete" formnovalidate onclick="return confirm(\'Delete this video?\')">Delete</button></div></div></form>';
    }
    echo '</section>';
}

function render_conversations_view($token) {
    $sessions = q('SELECT * FROM chat_sessions ORDER BY updated_at DESC, id DESC LIMIT 200')->fetchAll();
    if (!$sessions) {
        echo '<section class="msg-empty"><p>No AI chat conversations yet. Once visitors chat with the Averpeak AI assistant on the website, full transcripts and lead details will appear here.</p></section>';
        return;
    }

    $msgsBySession = [];
    $ids = array_map(function ($s) { return (int)$s['id']; }, $sessions);
    if ($ids) {
        $in = implode(',', $ids);
        foreach (q("SELECT * FROM chat_messages WHERE session_id IN ($in) ORDER BY id ASC")->fetchAll() as $m) {
            $msgsBySession[(int)$m['session_id']][] = $m;
        }
    }

    $prepared = [];
    foreach ($sessions as $s) {
        $sid = (int)$s['id'];
        $thread = $msgsBySession[$sid] ?? [];
        $lastText = '';
        foreach (array_reverse($thread) as $tm) {
            if (trim((string)$tm['message']) !== '') { $lastText = trim((string)$tm['message']); break; }
        }
        $ts = !empty($s['updated_at']) ? strtotime((string)$s['updated_at']) : false;
        $prepared[] = [
            'id' => $sid,
            'name' => (string)($s['visitor_name'] ?: 'Website Visitor'),
            'need' => (string)($s['need'] ?? ''),
            'website' => (string)($s['website'] ?? ''),
            'contact' => (string)($s['contact'] ?? ''),
            'page_url' => (string)($s['page_url'] ?? '/'),
            'status' => (string)($s['status'] ?? 'active'),
            'turns' => (int)($s['turns'] ?? 0),
            'date' => $ts ? date('M j, Y', $ts) : '',
            'time' => $ts ? date('g:i A', $ts) : '',
            'ts' => $ts ? (int)$ts : 0,
            'preview' => $lastText ?: ((string)($s['need'] ?: 'Started onboarding')),
            'messages' => array_map(function ($m) {
                return [
                    'role' => (string)$m['role'],
                    'message' => (string)$m['message'],
                    'source' => (string)($m['source'] ?? 'script'),
                    'time' => !empty($m['created_at']) ? date('g:i A', strtotime((string)$m['created_at'])) : '',
                ];
            }, $thread),
        ];
    }

    $first = $prepared[0];
    $chatIco = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 6h16v10H8l-4 4V6z" stroke-linejoin="round"/></svg>';
    $chevIco = '<svg viewBox="0 0 16 16" width="15" height="15" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M6 4l4 4-4 4"/></svg>';

    echo '<div class="msg-shell">';
    echo '<div class="msg-toolbar">'
        . '<div class="msg-filter-group">'
        . '<span class="gemini-badge">' . count($prepared) . ' conversations</span>'
        . '<select id="chat-filter-mode" aria-label="Filter conversations"><option value="all">All Conversations</option><option value="leads">With Contact Details</option><option value="week">This Week</option></select>'
        . '<input type="search" id="chat-search" placeholder="Search name, need, website, or message..." aria-label="Search conversations">'
        . '</div>'
        . '<div class="msg-pager"><span id="chat-range"></span></div>'
        . '</div>';

    echo '<div class="msg-stage"><div class="msg-list" id="chat-list" role="listbox" aria-label="Visitor chat sessions">';
    foreach ($prepared as $idx => $c) {
        $activeCls = $idx === 0 ? ' is-active' : '';
        $hasContact = $c['contact'] !== '' ? '1' : '0';
        $searchBlob = strtolower($c['name'] . ' ' . $c['need'] . ' ' . $c['website'] . ' ' . $c['contact'] . ' ' . $c['preview']);
        echo '<button type="button" class="msg-row' . $activeCls . '" role="option" aria-selected="' . ($idx === 0 ? 'true' : 'false') . '" data-chat-id="' . $c['id'] . '" data-chat-lead="' . $hasContact . '" data-chat-ts="' . $c['ts'] . '" data-chat-search="' . h($searchBlob) . '">'
            . '<span class="msg-row-ico">' . $chatIco . '</span>'
            . '<span class="msg-row-main"><span class="msg-row-head"><strong>' . h($c['name']) . '</strong>' . ($c['contact'] !== '' ? '<span class="msg-row-tag">' . h($c['contact']) . '</span>' : ($c['need'] !== '' ? '<span class="msg-row-tag">' . h($c['need']) . '</span>' : '')) . '</span><span class="msg-row-preview">' . h($c['preview']) . '</span></span>'
            . '<span class="msg-row-dt"><strong>' . h($c['date']) . '</strong><small>' . h($c['time']) . '</small></span>'
            . '<span class="msg-row-chev">' . $chevIco . '</span>'
            . '</button>';
    }
    echo '</div>';

    echo '<aside class="msg-reader" id="chat-reader" aria-live="polite">'
        . '<div class="msg-reader-head"><span class="msg-row-ico">' . $chatIco . '</span>'
        . '<div class="msg-reader-title"><h2 id="cr-name">' . h($first['name']) . '</h2><div class="msg-reader-dt"><span id="cr-date">' . h($first['date']) . '</span><span id="cr-time">' . h($first['time']) . '</span></div></div>'
        . '<button type="button" class="msg-close" id="cr-close" aria-label="Close conversation">&times;</button></div>'
        . '<dl class="msg-reader-meta">'
        . '<div><dt>Service Need</dt><dd id="cr-need">' . h($first['need'] ?: '—') . '</dd></div>'
        . '<div><dt>Website</dt><dd id="cr-site">' . h($first['website'] ?: '—') . '</dd></div>'
        . '<div><dt>Contact</dt><dd id="cr-contact">' . h($first['contact'] ?: 'Not shared') . '</dd></div>'
        . '<div><dt>Page</dt><dd id="cr-page">' . h($first['page_url']) . '</dd></div>'
        . '</dl>'
        . '<div class="chat-thread-box" id="cr-thread">';
    foreach ($first['messages'] as $tm) {
        $isV = $tm['role'] === 'visitor';
        echo '<div class="chat-msg ' . ($isV ? 'is-visitor' : 'is-bot') . '">'
            . '<div class="chat-msg-meta"><strong>' . ($isV ? 'Visitor' : 'Averpeak AI') . '</strong><span>' . h($tm['source']) . ($tm['time'] ? ' · ' . h($tm['time']) : '') . '</span></div>'
            . '<p>' . h($tm['message']) . '</p></div>';
    }
    echo '</div>'
        . '<div class="msg-reader-actions">'
        . '<form method="post" action="/admin?view=conversations" onsubmit="return confirm(\'Delete this conversation?\')">' . $token . '<input type="hidden" name="id" id="cr-del-id" value="' . $first['id'] . '"><button class="danger btn-sm" name="delete_chat">Delete Conversation</button></form>'
        . '</div></aside>';

    echo '</div></div>';
    echo '<script>window.__ADMIN_CHATS=' . json_encode($prepared, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) . ';</script>';
    echo <<<'JS'
<script>
(function(){
  var data = Array.isArray(window.__ADMIN_CHATS) ? window.__ADMIN_CHATS : [];
  if (!data.length) return;
  var byId = {}; data.forEach(function(c){ byId[String(c.id)] = c; });
  var listEl = document.getElementById('chat-list');
  var rows = [].slice.call(listEl.querySelectorAll('.msg-row'));
  var reader = document.getElementById('chat-reader');
  var modeSel = document.getElementById('chat-filter-mode');
  var searchInp = document.getElementById('chat-search');
  var rangeEl = document.getElementById('chat-range');
  var closeBtn = document.getElementById('cr-close');

  function openChat(id) {
    var c = byId[String(id)];
    if (!c || !reader) return;
    rows.forEach(function(r){
      var on = r.getAttribute('data-chat-id') === String(id);
      r.classList.toggle('is-active', on);
      r.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    document.getElementById('cr-name').textContent = c.name || 'Website Visitor';
    document.getElementById('cr-date').textContent = c.date || '';
    document.getElementById('cr-time').textContent = c.time || '';
    document.getElementById('cr-need').textContent = c.need || '—';
    document.getElementById('cr-site').textContent = c.website || '—';
    document.getElementById('cr-contact').textContent = c.contact || 'Not shared';
    document.getElementById('cr-page').textContent = c.page_url || '/';
    document.getElementById('cr-del-id').value = c.id;
    var box = document.getElementById('cr-thread');
    box.textContent = '';
    (c.messages || []).forEach(function(m){
      var wrap = document.createElement('div');
      wrap.className = 'chat-msg ' + (m.role === 'visitor' ? 'is-visitor' : 'is-bot');
      var meta = document.createElement('div');
      meta.className = 'chat-msg-meta';
      var strong = document.createElement('strong');
      strong.textContent = m.role === 'visitor' ? 'Visitor' : 'Averpeak AI';
      var sp = document.createElement('span');
      sp.textContent = (m.source || 'script') + (m.time ? ' · ' + m.time : '');
      meta.appendChild(strong); meta.appendChild(sp);
      var p = document.createElement('p');
      p.textContent = m.message || '';
      wrap.appendChild(meta); wrap.appendChild(p);
      box.appendChild(wrap);
    });
    reader.hidden = false;
  }

  function applyFilters() {
    var q = (searchInp.value || '').trim().toLowerCase();
    var mode = modeSel.value;
    var cutoff = Math.floor(Date.now() / 1000) - (7 * 86400);
    var shown = 0;
    rows.forEach(function(r){
      var ok = true;
      if (mode === 'leads' && r.getAttribute('data-chat-lead') !== '1') ok = false;
      if (mode === 'week' && parseInt(r.getAttribute('data-chat-ts') || '0', 10) < cutoff) ok = false;
      if (q && (r.getAttribute('data-chat-search') || '').indexOf(q) === -1) ok = false;
      r.hidden = !ok;
      if (ok) shown++;
    });
    if (rangeEl) rangeEl.textContent = 'Showing ' + shown + ' of ' + rows.length;
  }

  rows.forEach(function(r){ r.addEventListener('click', function(){ openChat(r.getAttribute('data-chat-id')); }); });
  modeSel.addEventListener('change', applyFilters);
  searchInp.addEventListener('input', applyFilters);
  if (closeBtn) closeBtn.addEventListener('click', function(){ reader.hidden = true; });
  applyFilters();
  var openId = new URLSearchParams(location.search).get('open');
  if (openId && byId[openId]) openChat(openId);
})();
</script>
JS;
}
