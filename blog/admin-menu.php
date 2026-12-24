<?php
// Admin > Mega menu. Saved as one JSON row in settings; CSRF is checked in admin.php.
function handle_menu_actions(&$msg) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['save_menu'])) return;
    $str = function ($v) { return trim(is_string($v) ? $v : ''); };
    // Only site paths and https/mail links are accepted.
    $url = function ($v) use ($str) { $v = $str($v); return preg_match('~^(/(?!/)|#|https?://|mailto:)~i', $v) ? $v : '/'; };
    $c = nav_config();
    $c['hidden'] = [];
    foreach ($c['menus'] as $k => $m) {
        foreach ([0, 1, 2, 3] as $i) $c['menus'][$k][$i] = $str($_POST['menu'][$k][$i] ?? '') ?: $m[$i];
        $c['order'][$k] = (int)($_POST['order'][$k] ?? 0);
        if (empty($_POST['show'][$k])) $c['hidden'][] = $k;
        $c['featured'][$k] = (int)($_POST['featured'][$k] ?? 0);
    }
    $rows = [];
    foreach ((array)($_POST['svc'] ?? []) as $r) {
        if ($str($r['title'] ?? '') === '') continue;
        $rows[] = ['title' => $str($r['title']), 'desc' => $str($r['desc'] ?? ''), 'url' => $url($r['url'] ?? ''), 'icon' => $str($r['icon'] ?? ''), 'order' => (int)($r['order'] ?? 0), 'hidden' => empty($r['show'])];
    }
    usort($rows, function ($a, $b) { return $a['order'] <=> $b['order']; });
    $c['services'] = $rows;
    $c['links'] = [];
    foreach (preg_split('/\R/', $str($_POST['links'] ?? '')) as $line) {
        $p = array_map('trim', explode('|', $line, 2));
        if (count($p) === 2 && $p[0] !== '') $c['links'][] = [$p[0], $url($p[1])];
    }
    $c['strip'] = [$str($_POST['strip'][0] ?? ''), $str($_POST['strip'][1] ?? ''), $url($_POST['strip'][2] ?? '')];
    q('REPLACE INTO settings VALUES (?,?)', ['mega_menu', json_encode($c)]);
    audit_log('update', 'mega_menu', null, 'saved');
    header('Location: /admin?view=menu&saved=1'); exit;
}
function render_menu_view($token) {
    $c = nav_config(); $list = nav_mega_data()['cs'];
    $in = function ($name, $val, $label, $type = 'text') { return '<label>' . h($label) . '<input type="' . $type . '" name="' . $name . '" value="' . h($val) . '"></label>'; };
    $check = function ($name, $on) { return '<label><input type="checkbox" name="' . $name . '" value="1"' . ($on ? ' checked' : '') . '> Visible</label>'; };
    echo (isset($_GET['saved']) ? '<p role="status">Menu saved.</p>' : '') . '<form method="post" action="/admin?view=menu">' . $token;
    foreach ($c['menus'] as $k => $m) {
        echo '<div class="card brand-card"><h2>' . h($m[0]) . ' menu</h2>' . $check('show[' . $k . ']', !in_array($k, $c['hidden'], true)) . $in('order[' . $k . ']', $c['order'][$k], 'Position', 'number');
        foreach ([0 => 'Menu name', 2 => 'Heading', 3 => 'Intro'] as $i => $label) echo $in('menu[' . $k . '][' . $i . ']', $m[$i], $label);
        if ($k !== 'cases' && $k !== 'blog') { echo '</div>'; continue; }
        echo '<label>Featured ' . ($k === 'blog' ? 'post' : 'case study') . '<select name="featured[' . $k . ']"><option value="0">Automatic</option>';
        foreach ($k === 'blog' ? nav_mega_data()['posts'] : $list as $s) echo '<option value="' . (int)$s['id'] . '"' . ((int)($c['featured'][$k] ?? 0) === (int)$s['id'] ? ' selected' : '') . '>' . h($s['title']) . '</option>';
        echo '</select></label></div>';
    }
    $rows = array_merge($c['services'], [[], []]);
    foreach ($rows as $i => $r) {
        $n = 'svc[' . $i . ']';
        echo '<div class="card brand-card"><h2>' . h($r['title'] ?? 'New service') . '</h2>' . $check($n . '[show]', empty($r['hidden'])) . $in($n . '[order]', $i + 1, 'Position', 'number')
            . $in($n . '[title]', $r['title'] ?? '', 'Title (leave empty to remove)') . $in($n . '[desc]', $r['desc'] ?? '', 'Short description') . $in($n . '[url]', $r['url'] ?? '', 'Link')
            . '<label>Icon<select name="' . $n . '[icon]">';
        foreach (['search', 'chart', 'code', 'people', 'page', 'question', 'spark', 'pin', 'target'] as $icon) echo '<option' . (($r['icon'] ?? '') === $icon ? ' selected' : '') . '>' . $icon . '</option>';
        echo '</select></label></div>';
    }
    $links = implode("\n", array_map(function ($l) { return $l[0] . ' | ' . $l[1]; }, $c['links']));
    echo '<div class="card brand-card"><h2>Links and bottom strip</h2><label>Services links, one per line: Label | URL<textarea name="links" rows="4">' . h($links) . '</textarea></label>'
        . $in('strip[0]', $c['strip'][0], 'Strip text') . $in('strip[1]', $c['strip'][1], 'Strip link label') . $in('strip[2]', $c['strip'][2], 'Strip link')
        . '</div><button class="btn" name="save_menu" value="1">Save menu</button></form>';
}
