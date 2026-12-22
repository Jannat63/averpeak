<?php
// Schema templates: tick a box in the admin and the matching structured data is built from the page's own content.

function schema_template_registry($table) {
    $all = [
        'faq'     => ['FAQ (FAQPage)', 'Uses the questions and answers already on this page: headings that end with "?" or lines that start with a bold question.'],
        'howto'   => ['How-to guide (HowTo)', 'Builds the steps from the first numbered list on the page.'],
        'video'   => ['Video (VideoObject)', 'Adds an entry for each YouTube video embedded in the content.'],
        'service' => ['Service', 'Describes the service this page is about, with Averpeak as the provider.'],
    ];
    $allowed = ['posts' => ['faq', 'howto', 'video'], 'case_studies' => ['faq', 'howto', 'service', 'video'], 'pages' => ['faq', 'howto', 'service', 'video']];
    return array_intersect_key($all, array_flip($allowed[$table] ?? []));
}
function schema_selected($row, $table = 'posts') {
    $keys = array_filter(array_map('trim', explode(',', (string)($row['schema_types'] ?? ''))));
    return array_values(array_intersect($keys, array_keys(schema_template_registry($table))));
}
function schema_dom_root($html) {
    $d = new DOMDocument();
    @$d->loadHTML('<?xml encoding="utf-8"?><div id="schema-root">' . $html . '</div>');
    foreach ($d->getElementsByTagName('div') as $div) if ($div->getAttribute('id') === 'schema-root') return $div;
    return null;
}
function schema_node_text($n) { return trim(preg_replace('~\s+~u', ' ', (string)$n->textContent)); }
function schema_trim_answer($s, $max = 1200) {
    if (strlen($s) <= $max) return $s;
    $cut = substr($s, 0, $max); $p = strrpos($cut, '. ');
    return $p !== false && $p > $max * 0.5 ? substr($cut, 0, $p + 1) : rtrim($cut) . '…';
}
// Questions and answers that are visible on the page.
function schema_extract_qa($html) {
    $root = schema_dom_root($html); if (!$root) return [];
    $kids = []; foreach ($root->childNodes as $n) if ($n->nodeType === XML_ELEMENT_NODE) $kids[] = $n;
    $start = 0; foreach ($kids as $i => $n) if (preg_match('~^h[2-4]$~', $n->nodeName) && preg_match('~frequently asked|\bfaq\b~i', $n->textContent)) { $start = $i + 1; break; }
    $pairs = []; $cur = null; $flush = function () use (&$cur, &$pairs) {
        if ($cur && $cur[1]) { $a = schema_trim_answer(trim(implode(' ', $cur[1]))); if ($a !== '') $pairs[] = [$cur[0], $a]; }
        $cur = null;
    };
    for ($i = $start; $i < count($kids); $i++) {
        $n = $kids[$i]; $tag = $n->nodeName;
        if (preg_match('~^h[2-4]$~', $tag)) { $flush(); $t = schema_node_text($n); if (substr($t, -1) === '?') $cur = [$t, []]; continue; }
        if ($tag === 'p') {
            $first = null; foreach ($n->childNodes as $c) { if ($c->nodeType === XML_TEXT_NODE && trim($c->textContent) === '') continue; $first = $c; break; }
            if ($first && $first->nodeName === 'strong') { $q = schema_node_text($first); if (substr($q, -1) === '?') { $flush(); $rest = trim(substr(schema_node_text($n), strlen($q))); if ($rest !== '') $pairs[] = [$q, schema_trim_answer($rest)]; continue; } }
        }
        if ($cur && in_array($tag, ['p', 'ul', 'ol', 'blockquote', 'table'], true)) $cur[1][] = schema_node_text($n);
    }
    $flush();
    $seen = []; $out = []; foreach ($pairs as $p) { if (isset($seen[$p[0]])) continue; $seen[$p[0]] = 1; $out[] = $p; if (count($out) >= 20) break; }
    return $out;
}
// Steps from the best numbered list (3 or more items).
function schema_extract_howto($html, $title) {
    $root = schema_dom_root($html); if (!$root) return null;
    $best = null; $head = '';
    foreach ($root->childNodes as $n) {
        if ($n->nodeType !== XML_ELEMENT_NODE) continue;
        if (preg_match('~^h[2-4]$~', $n->nodeName)) { $head = schema_node_text($n); continue; }
        if ($n->nodeName === 'ol') {
            $items = []; foreach ($n->childNodes as $li) if ($li->nodeName === 'li') $items[] = $li;
            if (count($items) < 3) continue;
            $score = preg_match('~how|step|set ?up|fix|process|checklist|validate~i', $head) ? 2 : 1;
            if (!$best || $score > $best[0]) $best = [$score, $items, $head];
        }
    }
    if (!$best) return null;
    $steps = [];
    foreach ($best[1] as $li) {
        $text = schema_node_text($li); if ($text === '') continue; $name = '';
        foreach ($li->childNodes as $c) if ($c->nodeName === 'strong') { $name = rtrim(schema_node_text($c), '.:'); break; }
        if ($name === '') { $name = preg_split('~(?<=[.:])\s~', $text)[0]; $name = rtrim(strlen($name) > 90 ? substr($name, 0, 87) . '…' : $name, '.:'); }
        $steps[] = ['@type' => 'HowToStep', 'name' => $name, 'text' => $text];
    }
    $name = preg_match('~how|step|set ?up|fix~i', $best[2]) && $best[2] !== '' ? $best[2] : $title;
    return count($steps) >= 3 ? ['name' => $name, 'steps' => $steps] : null;
}
function schema_extract_videos($html) {
    $ids = [];
    if (preg_match_all('~<iframe[^>]+src="https://(?:www\.)?youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{11})~i', $html, $m)) $ids = array_values(array_unique($m[1]));
    return $ids;
}
function schema_split_services($s) { return array_values(array_filter(array_map('trim', preg_split('~[·,|/]+~u', (string)$s)))); }

function schema_parse_custom($json, &$err) {
    $err = ''; $json = trim((string)$json); if ($json === '') return [];
    if (strlen($json) > 20000) { $err = 'Custom schema is too long (limit 20,000 characters).'; return []; }
    $d = json_decode($json, true);
    if (!is_array($d)) { $err = 'Custom schema is not valid JSON: ' . json_last_error_msg() . '.'; return []; }
    $nodes = isset($d['@graph']) && is_array($d['@graph']) ? $d['@graph'] : (array_keys($d) === range(0, count($d) - 1) ? $d : [$d]);
    $clean = [];
    foreach ($nodes as $n) {
        if (!is_array($n) || empty($n['@type'])) { $err = 'Every custom schema item needs an "@type" (for example "Product").'; return []; }
        unset($n['@context']); $clean[] = $n;
    }
    return $clean;
}
function schema_build_extras($table, $row, $html, $url, $title) {
    $out = []; $sel = schema_selected($row, $table);
    if (in_array('faq', $sel, true) && ($n = schema_faq_node(schema_extract_qa($html), $url . '#faq'))) $out[] = $n;
    if (in_array('howto', $sel, true) && ($h = schema_extract_howto($html, $title))) {
        $out[] = ['@type' => 'HowTo', '@id' => $url . '#howto', 'name' => $h['name'], 'step' => array_map(function ($s, $i) use ($url) { $s['position'] = $i + 1; return $s; }, $h['steps'], array_keys($h['steps']))];
    }
    if (in_array('video', $sel, true)) foreach (schema_extract_videos($html) as $i => $vid) {
        $up = !empty($row['published_at']) ? date('c', strtotime($row['published_at'])) : date('c');
        $out[] = ['@type' => 'VideoObject', '@id' => $url . '#video-' . ($i + 1), 'name' => $title, 'description' => $title, 'thumbnailUrl' => 'https://i.ytimg.com/vi/' . $vid . '/hqdefault.jpg', 'uploadDate' => $up, 'embedUrl' => 'https://www.youtube-nocookie.com/embed/' . $vid, 'contentUrl' => 'https://www.youtube.com/watch?v=' . $vid];
    }
    if (in_array('service', $sel, true)) {
        $types = schema_split_services($row['services'] ?? '');
        $desc = trim((string)($row['summary'] ?? $row['intro'] ?? $row['meta_description'] ?? ''));
        $out[] = array_filter(['@type' => 'Service', '@id' => $url . '#service', 'name' => $title, 'serviceType' => $types ? (count($types) === 1 ? $types[0] : $types) : null, 'description' => $desc ?: null, 'url' => $url, 'provider' => ['@id' => SITE . '/#org']]);
    }
    $custom = schema_parse_custom($row['schema_custom'] ?? '', $e); foreach ($custom as $n) $out[] = $n;
    return $out;
}
// Adds the ticked templates to a page's schema graph (never duplicates a type that is already there).
function schema_apply($table, $row, $html, $url, $title, array $graph) {
    $have = []; foreach ($graph as $g) if (is_array($g) && isset($g['@type'])) foreach ((array)$g['@type'] as $t) $have[$t] = true;
    foreach (schema_build_extras($table, $row, $html, $url, $title) as $n) {
        $t = is_array($n['@type']) ? ($n['@type'][0] ?? '') : $n['@type'];
        if (in_array($t, ['FAQPage', 'HowTo'], true) && isset($have[$t])) continue;
        $graph[] = $n; $have[$t] = true;
    }
    return $graph;
}
function cs_schema_html($cs) {
    $h = ''; foreach (['challenge', 'objectives', 'strategy', 'implementation', 'results', 'takeaways'] as $f) $h .= render((string)($cs[$f] ?? '')) . "\n";
    return $h;
}
// Saves the ticked templates for a row that already exists. Returns a message only when something needs attention.
function schema_save_selection($table, $id) {
    if (!in_array($table, ['posts', 'case_studies', 'pages'], true) || !$id) return '';
    $types = array_values(array_intersect(array_keys(schema_template_registry($table)), array_map('strval', (array)($_POST['schema_types'] ?? []))));
    $custom = trim((string)($_POST['schema_custom'] ?? '')); $err = '';
    schema_parse_custom($custom, $err);
    if ($err) { $custom = (string)q("SELECT schema_custom FROM $table WHERE id=?", [$id])->fetchColumn(); $err .= ' Your previous custom schema was kept.'; }
    q("UPDATE $table SET schema_types=?, schema_custom=? WHERE id=?", [implode(',', $types), $custom, $id]);
    audit_log('schema', $table, $id, $types ? implode(', ', $types) : 'none');
    return $err;
}
function schema_ensure_columns(PDO $db) {
    foreach (['posts', 'case_studies', 'pages'] as $t) foreach (['schema_types', 'schema_custom'] as $c) {
        try { $db->query("SELECT $c FROM $t LIMIT 0"); }
        catch (Throwable $e) { try { $db->exec("ALTER TABLE $t ADD COLUMN $c TEXT"); } catch (Throwable $e2) { /* table missing */ } }
    }
}
function schema_admin_box($table, $row, $html, $url = '') {
    $posted = $_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['save']) || isset($_POST['save_cs']) || isset($_POST['save_page']));
    $sel = $posted ? array_map('strval', (array)($_POST['schema_types'] ?? [])) : schema_selected($row, $table);
    $custom = $posted ? (string)($_POST['schema_custom'] ?? '') : (string)($row['schema_custom'] ?? '');
    $saved = !empty($row['id']) && trim($html) !== '';
    $found = ['faq' => $saved ? count(schema_extract_qa($html)) : null, 'howto' => $saved ? (schema_extract_howto($html, 'x') ? 1 : 0) : null, 'video' => $saved ? count(schema_extract_videos($html)) : null];
    $base = $table === 'posts' ? 'BlogPosting' : ($table === 'case_studies' ? 'Article' : 'WebPage');
    $o = '<section class="schema-box"><h2>Schema (structured data)</h2><p class="hint">Always added automatically: <strong>' . $base . '</strong>, author, publisher, website and breadcrumbs. Tick anything extra below. It is built from the page content when it is saved.</p>';
    foreach (schema_template_registry($table) as $k => [$label, $hint]) {
        $status = '';
        if ($saved && $k === 'faq') $status = $found['faq'] ? '<span class="schema-ok">' . $found['faq'] . ' question' . ($found['faq'] === 1 ? '' : 's') . ' found</span>' : '<span class="schema-miss">no questions found yet</span>';
        if ($saved && $k === 'howto') $status = $found['howto'] ? '<span class="schema-ok">numbered steps found</span>' : '<span class="schema-miss">no numbered list found</span>';
        if ($saved && $k === 'video') $status = $found['video'] ? '<span class="schema-ok">' . $found['video'] . ' video' . ($found['video'] === 1 ? '' : 's') . ' found</span>' : '<span class="schema-miss">no YouTube video found</span>';
        $o .= '<label class="check schema-opt"><input type="checkbox" name="schema_types[]" value="' . h($k) . '"' . (in_array($k, $sel, true) ? ' checked' : '') . '> <span><strong>' . h($label) . '</strong> ' . $status . '<small>' . h($hint) . '</small></span></label>';
    }
    $o .= '<details><summary>Custom JSON-LD (advanced)</summary><p class="hint">Paste your own schema, for example a Product or Event. Leave out the script tags. It is checked before saving.</p><textarea name="schema_custom" rows="7" spellcheck="false" placeholder=\'{"@type": "Product", "name": "…"}\'>' . h($custom) . '</textarea></details>';
    if ($saved) {
        $extras = schema_build_extras($table, ['schema_types' => implode(',', $sel), 'schema_custom' => $custom, 'published_at' => $row['published_at'] ?? '', 'services' => $row['services'] ?? '', 'summary' => $row['summary'] ?? '', 'intro' => $row['intro'] ?? '', 'meta_description' => $row['meta_description'] ?? ''], $html, $url ?: SITE . '/', (string)($row['title'] ?? ''));
        $o .= '<details><summary>Preview the extra markup (' . count($extras) . ')</summary><pre class="schema-pre">' . ($extras ? h(json_encode(count($extras) === 1 ? $extras[0] : $extras, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) : 'Nothing extra yet. Tick a template and save.') . '</pre></details>';
        if ($url) $o .= '<p class="hint"><a href="https://search.google.com/test/rich-results?url=' . h(urlencode($url)) . '" target="_blank" rel="noopener">Test this page in Google’s Rich Results Test ↗</a></p>';
    } else $o .= '<p class="hint">Save once, and this box will show what was found on the page.</p>';
    $o .= '<p class="hint">Note: Google now shows FAQ and how-to rich results only rarely. The markup still helps search engines and AI tools understand the page.</p></section>';
    return $o;
}
