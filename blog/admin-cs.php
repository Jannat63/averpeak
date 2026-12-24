<?php
function cs_state($r, $now) {
    if ($r['status'] === 'archived') return 'Archived';
    if ($r['status'] !== 'published') return 'Draft';
    return $r['published_at'] > $now ? 'Scheduled' : 'Published';
}

function cs_sanitize_metrics($json) {
    $arr = json_decode((string)$json, true);
    if (!is_array($arr)) return '[]';
    $out = [];
    foreach ($arr as $m) {
        if (!is_array($m)) continue;
        $label = trim((string)($m['label'] ?? ''));
        $value = trim((string)($m['value'] ?? ''));
        if ($label === '' && $value === '') continue;
        $out[] = [
            'label' => substr($label, 0, 120),
            'value' => substr($value, 0, 60),
            'context' => substr(trim((string)($m['context'] ?? '')), 0, 120),
            'period' => substr(trim((string)($m['period'] ?? '')), 0, 80),
            'source' => substr(trim((string)($m['source'] ?? '')), 0, 160),
            'show_on_card' => !empty($m['show_on_card']),
        ];
    }
    return json_encode($out, JSON_UNESCAPED_UNICODE);
}

function cs_sanitize_blocks($json) {
    $arr = json_decode((string)$json, true);
    if (!is_array($arr)) return '[]';
    $allowed = ['rich_text', 'image', 'gallery', 'metrics', 'chart', 'quote', 'comparison', 'table', 'video_embed', 'list'];
    $out = [];
    foreach ($arr as $i => $b) {
        if (!is_array($b)) continue;
        $type = (string)($b['type'] ?? '');
        if (!in_array($type, $allowed, true)) continue;
        $p = is_array($b['payload'] ?? null) ? $b['payload'] : [];
        $cleanPayload = [];
        switch ($type) {
            case 'rich_text':
                $cleanPayload['content'] = clean((string)($p['content'] ?? ''));
                break;
            case 'image':
                $cleanPayload['src'] = safe_url($p['src'] ?? '');
                $cleanPayload['alt'] = trim((string)($p['alt'] ?? ''));
                $cleanPayload['caption'] = trim((string)($p['caption'] ?? ''));
                $cleanPayload['credit'] = trim((string)($p['credit'] ?? ''));
                break;
            case 'gallery':
                $items = [];
                foreach ((array)($p['items'] ?? []) as $it) {
                    if (!is_array($it)) continue;
                    $src = safe_url($it['src'] ?? '');
                    if ($src === '') continue;
                    $items[] = ['src' => $src, 'alt' => trim((string)($it['alt'] ?? '')), 'caption' => trim((string)($it['caption'] ?? ''))];
                }
                $cleanPayload['items'] = $items;
                break;
            case 'metrics':
                $items = [];
                foreach ((array)($p['items'] ?? []) as $m) {
                    if (!is_array($m)) continue;
                    $lbl = trim((string)($m['label'] ?? ''));
                    $val = trim((string)($m['value'] ?? ''));
                    if ($lbl === '' && $val === '') continue;
                    $items[] = ['label' => $lbl, 'value' => $val, 'context' => trim((string)($m['context'] ?? '')), 'period' => trim((string)($m['period'] ?? '')), 'source' => trim((string)($m['source'] ?? ''))];
                }
                $cleanPayload['items'] = $items;
                break;
            case 'chart':
                $series = [];
                foreach ((array)($p['series'] ?? []) as $row) {
                    if (!is_array($row)) continue;
                    $lbl = trim((string)($row['label'] ?? ''));
                    $val = trim((string)($row['value'] ?? ''));
                    if ($lbl === '' && $val === '') continue;
                    $series[] = ['label' => $lbl, 'value' => $val, 'numeric' => is_numeric($row['numeric'] ?? null) ? (float)$row['numeric'] : (float)preg_replace('~[^0-9.-]~', '', $val)];
                }
                $cleanPayload['title'] = trim((string)($p['title'] ?? ''));
                $cleanPayload['series'] = $series;
                $cleanPayload['source'] = trim((string)($p['source'] ?? ''));
                $cleanPayload['summary'] = trim((string)($p['summary'] ?? ''));
                break;
            case 'quote':
                $cleanPayload['text'] = trim((string)($p['text'] ?? ''));
                $cleanPayload['attribution'] = trim((string)($p['attribution'] ?? ''));
                break;
            case 'comparison':
                $cleanPayload['before_label'] = trim((string)($p['before_label'] ?? 'Before'));
                $cleanPayload['before_value'] = trim((string)($p['before_value'] ?? ''));
                $cleanPayload['after_label'] = trim((string)($p['after_label'] ?? 'After'));
                $cleanPayload['after_value'] = trim((string)($p['after_value'] ?? ''));
                $cleanPayload['explanation'] = trim((string)($p['explanation'] ?? ''));
                break;
            case 'table':
                $cleanPayload['caption'] = trim((string)($p['caption'] ?? ''));
                $cleanPayload['headers'] = array_values(array_map(function ($x) { return trim((string)$x); }, (array)($p['headers'] ?? [])));
                $rows = [];
                foreach ((array)($p['rows'] ?? []) as $r) {
                    if (is_array($r)) $rows[] = array_values(array_map(function ($x) { return trim((string)$x); }, $r));
                }
                $cleanPayload['rows'] = $rows;
                break;
            case 'video_embed':
                $cleanPayload['url'] = safe_url($p['url'] ?? '');
                $cleanPayload['caption'] = trim((string)($p['caption'] ?? ''));
                break;
            case 'list':
                $cleanPayload['ordered'] = !empty($p['ordered']);
                $cleanPayload['items'] = array_values(array_filter(array_map(function ($x) { return trim((string)$x); }, (array)($p['items'] ?? [])), function ($x) { return $x !== ''; }));
                break;
        }
        $out[] = [
            'id' => preg_replace('~[^a-zA-Z0-9_-]~', '', (string)($b['id'] ?? ('blk_' . $i))),
            'type' => $type,
            'payload' => $cleanPayload,
        ];
    }
    return json_encode($out, JSON_UNESCAPED_UNICODE);
}

function handle_cs_admin_actions(&$msg, $post) {
    if (isset($_GET['preview_cs'])) {
        $pid = (int)$_GET['preview_cs'];
        $row = q("SELECT s.*, c.name AS category_name, c.slug AS category_slug FROM case_studies s LEFT JOIN case_study_categories c ON c.id=s.category_id WHERE s.id=?", [$pid])->fetch();
        if ($row) {
            require_once __DIR__ . '/../case-studies/render.php';
            page_top('Preview: ' . $row['title'] . ' | Averpeak', (string)$row['summary'], SITE . '/case-studies/' . $row['slug'], '<meta name="robots" content="noindex">', 'case-studies');
            render_case_study_detail($row, live_case_studies(), live(), true);
            page_end();
            exit;
        }
    }

    if (!$post) return;

    if (isset($_POST['save_cat'])) {
        $cid = (int)($_POST['cat_id'] ?? 0);
        $name = trim((string)($_POST['cat_name'] ?? ''));
        $slug = make_slug(trim((string)($_POST['cat_slug'] ?? '')) ?: $name);
        $desc = trim((string)($_POST['cat_desc'] ?? ''));
        $order = (int)($_POST['cat_order'] ?? 0);
        $active = isset($_POST['cat_active']) ? 1 : 0;
        if ($name === '' || $slug === '') { $msg = 'Category name is required.'; return; }
        try {
            if ($cid) {
                q('UPDATE case_study_categories SET name=?, slug=?, description=?, display_order=?, is_active=? WHERE id=?', [$name, $slug, $desc, $order, $active, $cid]);
                audit_log('update_category', 'case_study_category', $cid, $name);
            } else {
                q('INSERT INTO case_study_categories (name, slug, description, display_order, is_active) VALUES (?,?,?,?,?)', [$name, $slug, $desc, $order, $active]);
                audit_log('create_category', 'case_study_category', (int)db()->lastInsertId(), $name);
            }
            $msg = 'Category saved.';
        } catch (PDOException $e) {
            $msg = 'Category slug already exists.';
        }
    }

    if (isset($_POST['toggle_cs_status'])) {
        $id = (int)($_POST['id'] ?? 0);
        $target = (string)($_POST['target_status'] ?? 'draft');
        if (!in_array($target, ['draft', 'published', 'archived'], true)) $target = 'draft';
        if ($id) {
            $cur = q('SELECT title, published_at FROM case_studies WHERE id=?', [$id])->fetch();
            $pub = $cur && $cur['published_at'] ? $cur['published_at'] : date('Y-m-d H:i');
            q('UPDATE case_studies SET status=?, published_at=?, updated_at=? WHERE id=?', [$target, $pub, date('Y-m-d H:i'), $id]);
            audit_log('status_' . $target, 'case_study', $id, $cur['title'] ?? '');
            discovery_sync_static();
            $msg = 'Case study status updated to ' . ucfirst($target) . '.';
        }
    }

    if (isset($_POST['duplicate_cs'])) {
        $id = (int)($_POST['id'] ?? 0);
        $orig = $id ? q('SELECT * FROM case_studies WHERE id=?', [$id])->fetch() : false;
        if ($orig) {
            $base = $orig['slug'] . '-copy';
            $slug = $base;
            for ($n = 2; q('SELECT 1 FROM case_studies WHERE slug=?', [$slug])->fetch(); $n++) $slug = "$base-$n";
            $now = date('Y-m-d H:i');
            q('INSERT INTO case_studies (title, slug, summary, category_id, lead_specialist, collaborators, industry, duration, project_date, services, hero_image, hero_image_alt, card_image, card_image_alt, metrics_json, challenge, objectives, strategy, implementation, results, takeaways, content_blocks_json, related_case_study_ids, related_post_ids, seo_title, meta_description, og_image, canonical_url, noindex, is_featured, is_homepage_featured, display_order, status, old_slugs, published_at, updated_at, created_by, updated_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
                $orig['title'] . ' (Copy)', $slug, $orig['summary'], $orig['category_id'], $orig['lead_specialist'], $orig['collaborators'],
                $orig['industry'], $orig['duration'], $orig['project_date'], $orig['services'], $orig['hero_image'], $orig['hero_image_alt'],
                $orig['card_image'], $orig['card_image_alt'], $orig['metrics_json'], $orig['challenge'], $orig['objectives'], $orig['strategy'],
                $orig['implementation'], $orig['results'], $orig['takeaways'], $orig['content_blocks_json'], $orig['related_case_study_ids'],
                $orig['related_post_ids'], $orig['seo_title'], $orig['meta_description'], $orig['og_image'], '', 0, 0, 0,
                (int)$orig['display_order'], 'draft', '', $now, $now, cfg('admin_email') ?: 'admin', cfg('admin_email') ?: 'admin'
            ]);
            $newId = (int)db()->lastInsertId();
            audit_log('duplicate', 'case_study', $newId, 'Duplicated from #' . $id);
            header('Location: /admin?view=write-case-study&id=' . $newId);
            exit;
        }
    }

    if (isset($_POST['delete_cs'])) {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $row = q('SELECT title, slug FROM case_studies WHERE id=?', [$id])->fetch();
            q('DELETE FROM case_studies WHERE id=?', [$id]);
            audit_log('delete', 'case_study', $id, ($row['title'] ?? '') . ' (' . ($row['slug'] ?? '') . ')');
            discovery_sync_static();
            header('Location: /admin?view=case-studies');
            exit;
        }
    }

    if (isset($_POST['save_cs'])) {
        $id = (int)($_POST['id'] ?? 0);
        $existing = $id ? q('SELECT * FROM case_studies WHERE id=?', [$id])->fetch() : false;
        $title = trim((string)($_POST['title'] ?? ''));
        if ($title === '') { $msg = 'Title is required.'; return; }

        $beforeSlug = $existing ? (string)$existing['slug'] : '';
        $oldSlugs = $existing ? (string)$existing['old_slugs'] : '';
        $base = make_slug(trim((string)($_POST['slug'] ?? '')) ?: $title) ?: 'case-study-' . time();
        $slug = $base;
        for ($n = 2; q('SELECT 1 FROM case_studies WHERE slug=? AND id<>?', [$slug, $id])->fetch(); $n++) $slug = "$base-$n";
        if ($beforeSlug !== '' && $beforeSlug !== $slug && !in_array($beforeSlug, explode(' ', $oldSlugs), true)) {
            $oldSlugs = trim("$oldSlugs $beforeSlug");
        }

        $status = (string)($_POST['status'] ?? 'draft');
        if (!in_array($status, ['draft', 'published', 'archived'], true)) $status = 'draft';
        $lead = (string)($_POST['lead_specialist'] ?? 'ahsan');
        if (!in_array($lead, ['ahsan', 'siam'], true)) $lead = 'ahsan';

        $catId = (int)($_POST['category_id'] ?? 0) ?: null;
        $summary = trim((string)($_POST['summary'] ?? ''));
        if ($status === 'published' && ($summary === '' || !$catId)) {
            $msg = 'Published case studies require a title, summary, category, and lead specialist.';
            return;
        }

        $heroImg = safe_url($_POST['hero_image'] ?? '');
        $cardImg = safe_url($_POST['card_image'] ?? '');
        $ogImg = safe_url($_POST['og_image'] ?? '');
        $uploadErr = '';
        if ($u = store_media_upload('hero_upload', $uploadErr)) $heroImg = $u;
        elseif ($uploadErr) $msg .= $uploadErr . ' ';
        $uploadErr2 = '';
        if ($u = store_media_upload('card_upload', $uploadErr2)) $cardImg = $u;
        elseif ($uploadErr2) $msg .= $uploadErr2 . ' ';
        $uploadErr3 = '';
        if ($u = store_media_upload('og_upload', $uploadErr3)) $ogImg = $u;
        elseif ($uploadErr3) $msg .= $uploadErr3 . ' ';

        $pubAt = str_replace('T', ' ', trim((string)($_POST['published_at'] ?? ''))) ?: date('Y-m-d H:i');
        $updAt = date('Y-m-d H:i');
        $actor = cfg('admin_email') ?: 'admin';
        $metricsJson = cs_sanitize_metrics($_POST['metrics_json'] ?? '[]');
        $blocksJson = cs_sanitize_blocks($_POST['content_blocks_json'] ?? '[]');
        $relCs = implode(',', array_unique(array_filter(array_map('intval', (array)($_POST['related_cs'] ?? [])))));
        $relPosts = implode(',', array_unique(array_filter(array_map('intval', (array)($_POST['related_posts'] ?? [])))));

        // Only two case studies can be featured on the Case Studies page.
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
        if ($isFeatured) {
            $others = q('SELECT title FROM case_studies WHERE is_featured=1 AND id<>?', [(int)$id])->fetchAll();
            $was = $id ? (int)q('SELECT is_featured FROM case_studies WHERE id=?', [$id])->fetchColumn() : 0;
            if (!$was && count($others) >= 2) {
                $isFeatured = 0;
                $msg .= ' Not featured: two already are (' . implode('; ', array_column($others, 'title')) . '). Untick one first.';
            }
        }

        $data = [
            $title,
            $slug,
            $summary,
            $catId,
            $lead,
            trim((string)($_POST['collaborators'] ?? '')),
            trim((string)($_POST['industry'] ?? '')),
            trim((string)($_POST['duration'] ?? '')),
            trim((string)($_POST['project_date'] ?? '')),
            trim((string)($_POST['services'] ?? '')),
            $heroImg,
            trim((string)($_POST['hero_image_alt'] ?? '')),
            $cardImg,
            trim((string)($_POST['card_image_alt'] ?? '')),
            $metricsJson,
            clean((string)($_POST['challenge'] ?? '')),
            clean((string)($_POST['objectives'] ?? '')),
            clean((string)($_POST['strategy'] ?? '')),
            clean((string)($_POST['implementation'] ?? '')),
            clean((string)($_POST['results'] ?? '')),
            clean((string)($_POST['takeaways'] ?? '')),
            $blocksJson,
            $relCs,
            $relPosts,
            trim((string)($_POST['seo_title'] ?? '')),
            trim((string)($_POST['meta_description'] ?? '')),
            $ogImg,
            safe_url($_POST['canonical_url'] ?? ''),
            isset($_POST['noindex']) ? 1 : 0,
            $isFeatured,
            isset($_POST['is_homepage_featured']) ? 1 : 0,
            (int)($_POST['display_order'] ?? 0),
            $status,
            $oldSlugs,
            $pubAt,
            $updAt,
        ];

        if ($id) {
            q('UPDATE case_studies SET title=?, slug=?, summary=?, category_id=?, lead_specialist=?, collaborators=?, industry=?, duration=?, project_date=?, services=?, hero_image=?, hero_image_alt=?, card_image=?, card_image_alt=?, metrics_json=?, challenge=?, objectives=?, strategy=?, implementation=?, results=?, takeaways=?, content_blocks_json=?, related_case_study_ids=?, related_post_ids=?, seo_title=?, meta_description=?, og_image=?, canonical_url=?, noindex=?, is_featured=?, is_homepage_featured=?, display_order=?, status=?, old_slugs=?, published_at=?, updated_at=?, updated_by=? WHERE id=?', array_merge($data, [$actor, $id]));
            if ($beforeSlug !== '' && $beforeSlug !== $slug) audit_log('slug_change', 'case_study', $id, "$beforeSlug -> $slug");
            if (($existing['status'] ?? '') !== $status) audit_log('status_' . $status, 'case_study', $id, $title);
            else audit_log('update', 'case_study', $id, $title);
        } else {
            q('INSERT INTO case_studies (title, slug, summary, category_id, lead_specialist, collaborators, industry, duration, project_date, services, hero_image, hero_image_alt, card_image, card_image_alt, metrics_json, challenge, objectives, strategy, implementation, results, takeaways, content_blocks_json, related_case_study_ids, related_post_ids, seo_title, meta_description, og_image, canonical_url, noindex, is_featured, is_homepage_featured, display_order, status, old_slugs, published_at, updated_at, created_by, updated_by) VALUES (' . implode(',', array_fill(0, 38, '?')) . ')', array_merge($data, [$actor, $actor]));
            $id = (int)db()->lastInsertId();
            audit_log('create', 'case_study', $id, "$title ($status)");
        }
        $schemaErr = schema_save_selection('case_studies', $id);
        $_SESSION['flash'] = trim($msg . ' Case study saved. ' . $schemaErr);
        discovery_sync_static();
        header('Location: /admin?view=write-case-study&id=' . $id . '&saved=1');
        exit;
    }
}

function render_cs_list_view($token, $now) {
    $qFind = trim((string)($_GET['q'] ?? ''));
    $fStatus = (string)($_GET['status'] ?? '');
    $fCat = (int)($_GET['cat'] ?? 0);
    $fSpec = (string)($_GET['spec'] ?? '');
    $sort = (string)($_GET['sort'] ?? 'updated');

    $sql = 'SELECT s.*, c.name AS category_name FROM case_studies s LEFT JOIN case_study_categories c ON c.id=s.category_id WHERE 1=1';
    $args = [];
    if ($qFind !== '') { $sql .= ' AND (s.title LIKE ? OR s.slug LIKE ?)'; $args[] = "%$qFind%"; $args[] = "%$qFind%"; }
    if ($fCat > 0) { $sql .= ' AND s.category_id=?'; $args[] = $fCat; }
    if (in_array($fSpec, ['ahsan', 'siam'], true)) { $sql .= ' AND s.lead_specialist=?'; $args[] = $fSpec; }
    if ($fStatus === 'draft') $sql .= " AND s.status='draft'";
    elseif ($fStatus === 'archived') $sql .= " AND s.status='archived'";
    elseif ($fStatus === 'published') { $sql .= " AND s.status='published' AND s.published_at<=?"; $args[] = $now; }
    elseif ($fStatus === 'scheduled') { $sql .= " AND s.status='published' AND s.published_at>?"; $args[] = $now; }

    $orderSql = 's.updated_at DESC, s.id DESC';
    if ($sort === 'published') $orderSql = 's.published_at DESC, s.id DESC';
    elseif ($sort === 'order') $orderSql = 's.display_order ASC, s.id DESC';
    $rows = q("$sql ORDER BY $orderSql", $args)->fetchAll();
    $cats = cs_categories(false);

    echo '<section><form class="find" action="/admin"><input type="hidden" name="view" value="case-studies">'
        . '<input type="search" name="q" value="' . h($qFind) . '" placeholder="Search title or slug" aria-label="Search case studies">'
        . '<select name="status" aria-label="Filter by status"><option value="">All statuses</option>';
    foreach (['published' => 'Published', 'scheduled' => 'Scheduled', 'draft' => 'Draft', 'archived' => 'Archived'] as $k => $lbl) {
        echo '<option value="' . $k . '"' . ($fStatus === $k ? ' selected' : '') . '>' . $lbl . '</option>';
    }
    echo '</select><select name="cat" aria-label="Filter by category"><option value="0">All categories</option>';
    foreach ($cats as $c) echo '<option value="' . (int)$c['id'] . '"' . ($fCat === (int)$c['id'] ? ' selected' : '') . '>' . h($c['name']) . '</option>';
    echo '</select><select name="spec" aria-label="Filter by specialist"><option value="">All specialists</option>'
        . '<option value="ahsan"' . ($fSpec === 'ahsan' ? ' selected' : '') . '>Ahsan Jannat</option>'
        . '<option value="siam"' . ($fSpec === 'siam' ? ' selected' : '') . '>Siam Samin</option></select>'
        . '<select name="sort" aria-label="Sort by"><option value="updated"' . ($sort === 'updated' ? ' selected' : '') . '>Sort: Updated</option>'
        . '<option value="published"' . ($sort === 'published' ? ' selected' : '') . '>Sort: Published</option>'
        . '<option value="order"' . ($sort === 'order' ? ' selected' : '') . '>Sort: Manual Order</option></select>'
        . '<button>Apply</button></form>';

    if (!$rows) {
        echo '<div class="none"><p>No case studies found.</p><a class="btn" href="/admin?view=write-case-study">Create case study</a></div></section>';
        return;
    }

    echo '<div class="scroll"><table><thead><tr><th>Title</th><th>Category</th><th>Lead</th><th>Status</th><th>Updated</th><th>Flags</th><th>Actions</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $st = cs_state($r, $now);
        $lead = author($r['lead_specialist'] ?? 'ahsan');
        $flags = [];
        if ($r['is_featured']) $flags[] = 'Hub Featured';
        if ($r['is_homepage_featured']) $flags[] = 'Homepage';
        echo '<tr>'
            . '<td><a href="/admin?view=write-case-study&amp;id=' . (int)$r['id'] . '"><strong>' . h($r['title']) . '</strong></a><br><small>/case-studies/' . h($r['slug']) . '</small></td>'
            . '<td>' . h($r['category_name'] ?: '—') . '</td>'
            . '<td>' . h($lead['name']) . '</td>'
            . '<td><span class="tag ' . $st . '">' . $st . '</span></td>'
            . '<td>' . h(substr((string)$r['updated_at'], 0, 10)) . '</td>'
            . '<td>' . ($flags ? h(implode(', ', $flags)) : '—') . '</td>'
            . '<td><div class="row-actions">'
            . '<a href="/admin?view=write-case-study&amp;id=' . (int)$r['id'] . '">Edit</a>'
            . '<a href="/admin?preview_cs=' . (int)$r['id'] . '" target="_blank">Preview</a>'
            . ($st === 'Published' ? '<a href="/case-studies/' . h($r['slug']) . '" target="_blank">Live</a>' : '')
            . '<form method="post" action="/admin?view=case-studies">' . $token . '<input type="hidden" name="id" value="' . (int)$r['id'] . '">';
        if ($r['status'] !== 'published') {
            echo '<input type="hidden" name="target_status" value="published"><button class="btn-sm" name="toggle_cs_status">Publish</button>';
        } else {
            echo '<input type="hidden" name="target_status" value="draft"><button class="btn-sm" name="toggle_cs_status">Unpublish</button>';
        }
        echo '</form>'
            . '<form method="post" action="/admin?view=case-studies">' . $token . '<input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn-sm" name="duplicate_cs">Duplicate</button></form>'
            . '<form method="post" action="/admin?view=case-studies" onsubmit="return confirm(\'Delete this case study permanently? This cannot be undone.\')">' . $token . '<input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="danger btn-sm" name="delete_cs">Delete</button></form>'
            . '</div></td></tr>';
    }
    echo '</tbody></table></div></section>';
}

function render_cs_categories_view($token) {
    $editId = (int)($_GET['edit_cat'] ?? 0);
    $edit = $editId ? q('SELECT * FROM case_study_categories WHERE id=?', [$editId])->fetch() : false;
    $cats = q('SELECT c.*, (SELECT COUNT(*) FROM case_studies s WHERE s.category_id=c.id) AS total_cs FROM case_study_categories c ORDER BY c.display_order ASC, c.name ASC')->fetchAll();

    echo '<section><h2>' . ($edit ? 'Edit Category' : 'Add Category') . '</h2>'
        . '<form class="cat-form" method="post" action="/admin?view=cs-categories">' . $token
        . '<input type="hidden" name="cat_id" value="' . (int)($edit['id'] ?? 0) . '">'
        . '<label>Name<input name="cat_name" required value="' . h($edit['name'] ?? '') . '"></label>'
        . '<label>Slug<input name="cat_slug" value="' . h($edit['slug'] ?? '') . '" placeholder="auto-from-name"></label>'
        . '<label>Description<input name="cat_desc" value="' . h($edit['description'] ?? '') . '"></label>'
        . '<label>Order<input type="number" name="cat_order" value="' . (int)($edit['display_order'] ?? 0) . '"></label>'
        . '<label class="check"><input type="checkbox" name="cat_active"' . (!$edit || !empty($edit['is_active']) ? ' checked' : '') . '> Active</label>'
        . '<div style="display:flex;gap:.5rem;align-items:center"><button class="btn" name="save_cat">' . ($edit ? 'Update' : 'Add category') . '</button>'
        . ($edit ? '<a href="/admin?view=cs-categories">Cancel</a>' : '') . '</div>'
        . '</form></section>';

    echo '<section><h2>All Categories</h2><div class="scroll"><table><thead><tr><th>Order</th><th>Name</th><th>Slug</th><th>Case Studies</th><th>State</th><th>Action</th></tr></thead><tbody>';
    foreach ($cats as $c) {
        echo '<tr><td>' . (int)$c['display_order'] . '</td><td><strong>' . h($c['name']) . '</strong><br><small>' . h($c['description']) . '</small></td><td>' . h($c['slug']) . '</td><td>' . (int)$c['total_cs'] . '</td><td>' . ($c['is_active'] ? 'Active' : 'Inactive') . '</td>'
            . '<td><a href="/admin?view=cs-categories&amp;edit_cat=' . (int)$c['id'] . '">Edit</a></td></tr>';
    }
    echo '</tbody></table></div></section>';
}

function render_cs_editor_view($token) {
    $id = (int)($_GET['id'] ?? 0);
    $cs = $id ? q('SELECT * FROM case_studies WHERE id=?', [$id])->fetch() : false;
    $defaults = [
        'id' => 0, 'title' => '', 'slug' => '', 'summary' => '', 'category_id' => 0,
        'lead_specialist' => 'ahsan', 'collaborators' => '', 'industry' => '', 'duration' => '',
        'project_date' => '', 'services' => '', 'hero_image' => '', 'hero_image_alt' => '',
        'card_image' => '', 'card_image_alt' => '', 'metrics_json' => '[]',
        'challenge' => '', 'objectives' => '', 'strategy' => '', 'implementation' => '',
        'results' => '', 'takeaways' => '', 'content_blocks_json' => '[]',
        'related_case_study_ids' => '', 'related_post_ids' => '',
        'seo_title' => '', 'meta_description' => '', 'og_image' => '', 'canonical_url' => '',
        'noindex' => 0, 'is_featured' => 0, 'is_homepage_featured' => 0, 'display_order' => 0,
        'status' => 'draft', 'published_at' => date('Y-m-d\TH:i'),
    ];
    $cs = $cs ? array_merge($defaults, $cs) : $defaults;
    // A save that reaches this point was rejected (success redirects), so show what was typed.
    if (isset($_POST['save_cs'])) {
        foreach (array_keys($defaults) as $k) if (isset($_POST[$k]) && is_string($_POST[$k])) $cs[$k] = $_POST[$k];
        foreach (['noindex', 'is_featured', 'is_homepage_featured'] as $k) $cs[$k] = isset($_POST[$k]) ? 1 : 0;
        $cs['related_case_study_ids'] = implode(',', (array)($_POST['related_cs'] ?? []));
        $cs['related_post_ids'] = implode(',', (array)($_POST['related_posts'] ?? []));
        $id = (int)$cs['id'];
    }
    $cats = cs_categories(false);
    $otherCs = q('SELECT id, title FROM case_studies WHERE id<>? ORDER BY id DESC', [$id])->fetchAll();
    $allPosts = q('SELECT id, title FROM posts ORDER BY id DESC')->fetchAll();
    $selRelCs = array_map('intval', array_filter(explode(',', (string)$cs['related_case_study_ids'])));
    $selRelPosts = array_map('intval', array_filter(explode(',', (string)$cs['related_post_ids'])));

    echo '<form class="editor cs-editor" method="post" action="/admin?view=write-case-study" enctype="multipart/form-data">' . $token
        . '<input type="hidden" name="id" value="' . (int)$cs['id'] . '">'
        . '<input type="hidden" name="metrics_json" id="metrics_json" value="' . h($cs['metrics_json'] ?: '[]') . '">'
        . '<input type="hidden" name="content_blocks_json" id="content_blocks_json" value="' . h($cs['content_blocks_json'] ?: '[]') . '">';

    /* Left Main Column */
    echo '<div>';
    echo '<section><h2>Core Project Details</h2>';
    echo '<label>Project Title *<input name="title" id="cs_title" required value="' . h($cs['title']) . '"></label>';
    echo '<label>Short Summary (1–2 lines for cards &amp; hero) *<textarea name="summary" id="cs_summary" rows="3">' . h($cs['summary']) . '</textarea></label>';
    echo '<div class="grid-2col">'
        . '<label>Industry<input name="industry" value="' . h($cs['industry']) . '" placeholder="e.g. Healthcare / SaaS"></label>'
        . '<label>Duration<input name="duration" value="' . h($cs['duration']) . '" placeholder="e.g. 4 Months"></label>'
        . '<label>Project Date / Period<input name="project_date" value="' . h($cs['project_date']) . '" placeholder="e.g. Q1–Q2 2026"></label>'
        . '<label>Services Displayed<input name="services" value="' . h($cs['services']) . '" placeholder="e.g. SEO · Technical SEO · Content SEO"></label>'
        . '</div>';
    echo '<label>Collaborators (optional — never imply dual lead unless accurate)<input name="collaborators" value="' . h($cs['collaborators']) . '"></label>';
    echo '</section>';

    /* Repeatable Metrics */
    echo '<section><h2>Verified Key Metrics</h2>'
        . '<p style="margin-top:0;color:var(--muted);font-size:.9rem">Only add verified outcomes approved for publication. Leave blank for qualitative projects.</p>'
        . '<div id="metrics-list" class="repeater-list"></div>'
        . '<button type="button" id="add-metric-btn">+ Add Metric Row</button></section>';

    /* Narrative Sections */
    echo '<section><h2>Case Study Narrative</h2>';
    foreach ([
        'challenge' => '01. The Challenge',
        'objectives' => '02. Objectives',
        'strategy' => '03. The Strategy',
        'implementation' => '04. Implementation (supports Markdown or HTML)',
        'results' => '05. The Results',
        'takeaways' => '06. Key Takeaways',
    ] as $col => $lbl) {
        echo '<label>' . $lbl . '<textarea name="' . $col . '" rows="4">' . h($cs[$col]) . '</textarea></label>';
    }
    echo '</section>';

    /* Dynamic Content Blocks */
    echo '<section><h2>Flexible Content Blocks</h2>'
        . '<p style="margin-top:0;color:var(--muted);font-size:.9rem">Add, reorder, or remove modular content blocks rendered after the narrative sections.</p>'
        . '<div id="blocks-list" class="repeater-list"></div>'
        . '<div class="block-toolbar">';
    foreach ([
        'rich_text' => '+ Rich Text',
        'image' => '+ Image',
        'gallery' => '+ Gallery',
        'metrics' => '+ Metric Group',
        'chart' => '+ Chart',
        'quote' => '+ Quote / Callout',
        'comparison' => '+ Comparison',
        'table' => '+ Table',
        'video_embed' => '+ Video Embed',
        'list' => '+ List',
    ] as $bt => $bl) {
        echo '<button type="button" class="add-block-btn" data-type="' . $bt . '">' . $bl . '</button>';
    }
    echo '</div></section>';

    /* SEO */
    echo '<section><h2>SEO &amp; Search Preview</h2>'
        . '<div class="serp"><small id="cs_su"></small><b id="cs_st"></b><p id="cs_sd"></p></div>'
        . '<label>URL Slug (blank = auto from title)<input name="slug" id="cs_slug" value="' . h($cs['slug']) . '"></label>'
        . '<label>SEO Title (optional override)<input name="seo_title" id="cs_seo_title" maxlength="75" value="' . h($cs['seo_title']) . '"></label>'
        . '<label>Meta Description (optional override)<textarea name="meta_description" id="cs_meta_desc" rows="3" maxlength="170">' . h($cs['meta_description']) . '</textarea></label>'
        . '<label>Canonical URL (blank = default case study URL)<input type="url" name="canonical_url" value="' . h($cs['canonical_url']) . '"></label>'
        . '<label class="check"><input type="checkbox" name="noindex"' . ($cs['noindex'] ? ' checked' : '') . '> Hide from search engines (noindex)</label>'
        . '</section>';
    echo schema_admin_box('case_studies', $cs, !empty($cs['id']) ? cs_schema_html($cs) : '', !empty($cs['id']) && !empty($cs['slug']) ? SITE . '/case-studies/' . $cs['slug'] : '');
    echo '</div>';

    /* Right Sidebar Column */
    echo '<div>';
    echo '<section><h2>Publish &amp; Attribution</h2>'
        . '<label>Category *<select name="category_id" required><option value="">Select category…</option>';
    foreach ($cats as $c) {
        echo '<option value="' . (int)$c['id'] . '"' . ((int)$cs['category_id'] === (int)$c['id'] ? ' selected' : '') . '>' . h($c['name']) . '</option>';
    }
    echo '</select></label>'
        . '<label>Lead Specialist *<select name="lead_specialist">'
        . '<option value="ahsan"' . ($cs['lead_specialist'] === 'ahsan' ? ' selected' : '') . '>Ahsan Jannat (SEO · AEO · GEO · Meta Ads)</option>'
        . '<option value="siam"' . ($cs['lead_specialist'] === 'siam' ? ' selected' : '') . '>Siam Samin (SEO · AEO · GEO)</option>'
        . '</select></label>'
        . '<label>Status<select name="status">'
        . '<option value="draft"' . ($cs['status'] === 'draft' ? ' selected' : '') . '>Draft</option>'
        . '<option value="published"' . ($cs['status'] === 'published' ? ' selected' : '') . '>Published</option>'
        . '<option value="archived"' . ($cs['status'] === 'archived' ? ' selected' : '') . '>Archived</option>'
        . '</select></label>'
        . '<label>Publish Date (Dhaka time; future = Scheduled)<input type="datetime-local" name="published_at" value="' . h(str_replace(' ', 'T', (string)$cs['published_at'])) . '"></label>'
        . '<label>Manual Display Order<input type="number" name="display_order" value="' . (int)$cs['display_order'] . '"></label>'
        . '<label class="check"><input type="checkbox" name="is_featured"' . ($cs['is_featured'] ? ' checked' : '') . '> Featured on Case Studies page (maximum 2)</label>'
        . '<label class="check"><input type="checkbox" name="is_homepage_featured"' . ($cs['is_homepage_featured'] ? ' checked' : '') . '> Show in Homepage Selected Work</label>'
        . '<button class="btn" name="save_cs" style="margin-top:1rem;width:100%">Save Case Study</button>'
        . ($cs['id'] ? '<p style="margin-bottom:0"><a href="/admin?preview_cs=' . (int)$cs['id'] . '" target="_blank">Preview saved draft ↗</a></p>' : '')
        . '</section>';

    echo '<section><h2>Media</h2>';
    if ($cs['hero_image']) echo '<img class="thumb" src="' . h($cs['hero_image']) . '" alt="">';
    echo '<label>Hero Image Upload<span class="upload-spec">Recommended: <strong>1200 &times; 900 px</strong> (4:3 landscape) &middot; under 4 MB</span><input type="file" name="hero_upload" accept="image/*"></label>'
        . '<label>Or Hero Image Path / URL<input name="hero_image" value="' . h($cs['hero_image']) . '"></label>'
        . '<label>Hero Alt Text<input name="hero_image_alt" value="' . h($cs['hero_image_alt']) . '"></label><hr style="border:0;border-top:1px solid var(--line);margin:1rem 0">';
    if ($cs['card_image']) echo '<img class="thumb" src="' . h($cs['card_image']) . '" alt="">';
    echo '<label>Card Thumbnail Upload (optional)<span class="upload-spec">Recommended: <strong>1280 &times; 720 px</strong> (16:9 landscape) &middot; under 4 MB</span><input type="file" name="card_upload" accept="image/*"></label>'
        . '<label>Or Card Image Path / URL<input name="card_image" value="' . h($cs['card_image']) . '"></label>'
        . '<label>Card Alt Text<input name="card_image_alt" value="' . h($cs['card_image_alt']) . '"></label><hr style="border:0;border-top:1px solid var(--line);margin:1rem 0">'
        . '<label>Social Share (OG) Image Upload<span class="upload-spec">Recommended: <strong>1200 &times; 630 px</strong> (1.91:1 social) &middot; under 4 MB</span><input type="file" name="og_upload" accept="image/*"></label>'
        . '<label>Or OG Image Path / URL<input name="og_image" value="' . h($cs['og_image']) . '"></label>'
        . '</section>';

    echo '<section><h2>Related Content</h2>';
    echo '<p style="margin-top:0;font-weight:600;font-size:.88rem">Related Case Studies</p><div class="rel-list">';
    if (!$otherCs) echo '<small>No other case studies yet.</small>';
    foreach ($otherCs as $oc) {
        echo '<label class="check"><input type="checkbox" name="related_cs[]" value="' . (int)$oc['id'] . '"' . (in_array((int)$oc['id'], $selRelCs, true) ? ' checked' : '') . '> ' . h($oc['title']) . '</label>';
    }
    echo '</div><p style="font-weight:600;font-size:.88rem;margin-top:1rem">Related Blog Posts</p><div class="rel-list">';
    if (!$allPosts) echo '<small>No blog posts yet.</small>';
    foreach ($allPosts as $bp) {
        echo '<label class="check"><input type="checkbox" name="related_posts[]" value="' . (int)$bp['id'] . '"' . (in_array((int)$bp['id'], $selRelPosts, true) ? ' checked' : '') . '> ' . h($bp['title']) . '</label>';
    }
    echo '</div></section>';
    echo '</div></form>';

    echo <<<'JS'
<script>
(function(){
  const form = document.querySelector('.cs-editor');
  const mInput = document.getElementById('metrics_json');
  const bInput = document.getElementById('content_blocks_json');
  const mList = document.getElementById('metrics-list');
  const bList = document.getElementById('blocks-list');
  const csrf = form.querySelector('[name=csrf]').value;

  let metrics = [];
  let blocks = [];
  try { metrics = JSON.parse(mInput.value || '[]') || []; } catch(e) { metrics = []; }
  try { blocks = JSON.parse(bInput.value || '[]') || []; } catch(e) { blocks = []; }

  function esc(s) {
    return String(s == null ? '' : s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }
  function syncHidden() {
    mInput.value = JSON.stringify(metrics);
    bInput.value = JSON.stringify(blocks);
  }

  function renderMetrics() {
    mList.innerHTML = '';
    if (!metrics.length) {
      mList.innerHTML = '<p style="margin:0;color:var(--muted);font-size:.9rem">No metrics added yet.</p>';
      syncHidden();
      return;
    }
    metrics.forEach((m, idx) => {
      const div = document.createElement('div');
      div.className = 'repeater-item';
      div.innerHTML = `
        <div class="repeater-head">
          <strong>Metric #${idx + 1}</strong>
          <div class="repeater-controls">
            <button type="button" class="btn-sm" data-m-act="up">↑</button>
            <button type="button" class="btn-sm" data-m-act="down">↓</button>
            <button type="button" class="btn-sm danger" data-m-act="del">Remove</button>
          </div>
        </div>
        <div class="grid-2col">
          <label>Value *<input data-m-k="value" value="${esc(m.value)}" placeholder="e.g. +145%"></label>
          <label>Label *<input data-m-k="label" value="${esc(m.label)}" placeholder="e.g. Qualified Leads"></label>
          <label>Context<input data-m-k="context" value="${esc(m.context)}" placeholder="e.g. Organic Non-Brand"></label>
          <label>Period<input data-m-k="period" value="${esc(m.period)}" placeholder="e.g. 6 Months"></label>
        </div>
        <label>Evidence / Source note<input data-m-k="source" value="${esc(m.source)}" placeholder="e.g. GA4 & Search Console"></label>
        <label class="check"><input type="checkbox" data-m-k="show_on_card" ${m.show_on_card ? 'checked' : ''}> Feature this metric on hub/homepage card</label>
      `;
      div.querySelectorAll('[data-m-k]').forEach(el => {
        el.addEventListener('input', () => {
          const k = el.getAttribute('data-m-k');
          metrics[idx][k] = el.type === 'checkbox' ? el.checked : el.value;
          syncHidden();
        });
        if (el.type === 'checkbox') el.addEventListener('change', () => { metrics[idx][el.getAttribute('data-m-k')] = el.checked; syncHidden(); });
      });
      div.querySelectorAll('[data-m-act]').forEach(btn => {
        btn.addEventListener('click', () => {
          const act = btn.getAttribute('data-m-act');
          if (act === 'del') metrics.splice(idx, 1);
          else if (act === 'up' && idx > 0) [metrics[idx-1], metrics[idx]] = [metrics[idx], metrics[idx-1]];
          else if (act === 'down' && idx < metrics.length - 1) [metrics[idx+1], metrics[idx]] = [metrics[idx], metrics[idx+1]];
          renderMetrics();
        });
      });
      mList.appendChild(div);
    });
    syncHidden();
  }

  document.getElementById('add-metric-btn').addEventListener('click', () => {
    metrics.push({ value: '', label: '', context: '', period: '', source: '', show_on_card: metrics.length === 0 });
    renderMetrics();
  });

  function defaultPayload(type) {
    switch(type) {
      case 'rich_text': return { content: '' };
      case 'image': return { src: '', alt: '', caption: '', credit: '' };
      case 'gallery': return { items: [{ src: '', alt: '', caption: '' }] };
      case 'metrics': return { items: [{ value: '', label: '', context: '', period: '', source: '' }] };
      case 'chart': return { title: '', series: [{ label: '', value: '', numeric: 0 }], summary: '', source: '' };
      case 'quote': return { text: '', attribution: '' };
      case 'comparison': return { before_label: 'Before', before_value: '', after_label: 'After', after_value: '', explanation: '' };
      case 'table': return { caption: '', headers: ['Metric', 'Outcome'], rows: [['', '']] };
      case 'video_embed': return { url: '', caption: '' };
      case 'list': return { ordered: false, items: [''] };
      default: return {};
    }
  }

  async function uploadFile(file, cb) {
    const fd = new FormData();
    fd.append('csrf', csrf);
    fd.append('inline', file);
    const res = await fetch('/admin', { method: 'POST', body: fd });
    const data = await res.json();
    if (data && data.url) cb(data.url);
    else alert('Upload failed. Use JPG, PNG, WebP or AVIF under 4 MB.');
  }

  function renderBlocks() {
    bList.innerHTML = '';
    if (!blocks.length) {
      bList.innerHTML = '<p style="margin:0;color:var(--muted);font-size:.9rem">No content blocks added yet. Use the buttons below to insert blocks.</p>';
      syncHidden();
      return;
    }
    blocks.forEach((b, idx) => {
      const p = b.payload || (b.payload = {});
      const card = document.createElement('div');
      card.className = 'repeater-item';
      const head = document.createElement('div');
      head.className = 'repeater-head';
      head.innerHTML = `<strong>#${idx + 1} · ${esc(b.type)}</strong>
        <div class="repeater-controls">
          <button type="button" class="btn-sm" data-b-act="up">↑</button>
          <button type="button" class="btn-sm" data-b-act="down">↓</button>
          <button type="button" class="btn-sm danger" data-b-act="del">Remove</button>
        </div>`;
      card.appendChild(head);

      const body = document.createElement('div');
      if (b.type === 'rich_text') {
        body.innerHTML = `<label>Content (HTML or Markdown)<textarea rows="4" data-k="content">${esc(p.content)}</textarea></label>`;
      } else if (b.type === 'image') {
        body.innerHTML = `
          <label>Image URL / Path<input data-k="src" value="${esc(p.src)}"></label>
          <label>Or Upload Image<span class="upload-spec">Recommended: <strong>1200 &times; 675 px</strong> (16:9, min 800 px wide) &middot; under 4 MB</span><input type="file" accept="image/*" class="blk-upload"></label>
          <div class="grid-2col">
            <label>Alt text<input data-k="alt" value="${esc(p.alt)}"></label>
            <label>Caption<input data-k="caption" value="${esc(p.caption)}"></label>
          </div>
          <label>Credit (optional)<input data-k="credit" value="${esc(p.credit)}"></label>`;
        const up = body.querySelector('.blk-upload');
        up.addEventListener('change', () => { if (up.files[0]) uploadFile(up.files[0], u => { p.src = u; renderBlocks(); }); });
      } else if (b.type === 'quote') {
        body.innerHTML = `<label>Quote / Key Insight<textarea rows="3" data-k="text">${esc(p.text)}</textarea></label><label>Attribution (optional)<input data-k="attribution" value="${esc(p.attribution)}"></label>`;
      } else if (b.type === 'comparison') {
        body.innerHTML = `<div class="grid-2col">
          <label>Before Label<input data-k="before_label" value="${esc(p.before_label || 'Before')}"></label>
          <label>Before Value<input data-k="before_value" value="${esc(p.before_value)}"></label>
          <label>After Label<input data-k="after_label" value="${esc(p.after_label || 'After')}"></label>
          <label>After Value<input data-k="after_value" value="${esc(p.after_value)}"></label>
        </div><label>Explanation<input data-k="explanation" value="${esc(p.explanation)}"></label>`;
      } else if (b.type === 'video_embed') {
        body.innerHTML = `<label>Approved Video URL (YouTube, Vimeo, or Loom)<input type="url" data-k="url" value="${esc(p.url)}"></label><label>Caption<input data-k="caption" value="${esc(p.caption)}"></label>`;
      } else if (b.type === 'list') {
        body.innerHTML = `<label class="check"><input type="checkbox" data-k="ordered" ${p.ordered ? 'checked' : ''}> Numbered list</label>
          <label>Items (one per line)<textarea rows="4" class="blk-lines">${esc((p.items || []).join('\n'))}</textarea></label>`;
        body.querySelector('.blk-lines').addEventListener('input', e => { p.items = e.target.value.split('\n'); syncHidden(); });
      } else if (b.type === 'gallery') {
        const lines = (p.items || []).map(it => `${it.src || ''} | ${it.alt || ''} | ${it.caption || ''}`).join('\n');
        body.innerHTML = `<label>Gallery Images (one per line: <code>url | alt | caption</code>)<textarea rows="4" class="blk-gal">${esc(lines)}</textarea></label>
          <label>Upload &amp; Append Image<span class="upload-spec">Recommended: <strong>1200 &times; 750 px</strong> (16:10 landscape) &middot; under 4 MB</span><input type="file" accept="image/*" class="blk-upload"></label>`;
        body.querySelector('.blk-gal').addEventListener('input', e => {
          p.items = e.target.value.split('\n').map(l => l.split('|').map(x => x.trim())).filter(a => a[0]).map(a => ({ src: a[0], alt: a[1] || '', caption: a[2] || '' }));
          syncHidden();
        });
        const up = body.querySelector('.blk-upload');
        up.addEventListener('change', () => { if (up.files[0]) uploadFile(up.files[0], u => { p.items = p.items || []; p.items.push({ src: u, alt: '', caption: '' }); renderBlocks(); }); });
      } else if (b.type === 'metrics') {
        const lines = (p.items || []).map(m => `${m.value || ''} | ${m.label || ''} | ${m.context || ''} | ${m.period || ''}`).join('\n');
        body.innerHTML = `<label>Metrics (one per line: <code>value | label | context | period</code>)<textarea rows="4" class="blk-met">${esc(lines)}</textarea></label>`;
        body.querySelector('.blk-met').addEventListener('input', e => {
          p.items = e.target.value.split('\n').map(l => l.split('|').map(x => x.trim())).filter(a => a[0] || a[1]).map(a => ({ value: a[0] || '', label: a[1] || '', context: a[2] || '', period: a[3] || '', source: '' }));
          syncHidden();
        });
      } else if (b.type === 'chart') {
        const lines = (p.series || []).map(s => `${s.label || ''} | ${s.value || ''} | ${s.numeric ?? ''}`).join('\n');
        body.innerHTML = `<label>Chart Title<input data-k="title" value="${esc(p.title)}"></label>
          <label>Data Series (one per line: <code>label | display value | numeric value</code>)<textarea rows="4" class="blk-ch">${esc(lines)}</textarea></label>
          <div class="grid-2col"><label>Accessible Summary<input data-k="summary" value="${esc(p.summary)}"></label><label>Source Note<input data-k="source" value="${esc(p.source)}"></label></div>`;
        body.querySelector('.blk-ch').addEventListener('input', e => {
          p.series = e.target.value.split('\n').map(l => l.split('|').map(x => x.trim())).filter(a => a[0]).map(a => ({ label: a[0], value: a[1] || '', numeric: parseFloat(a[2] || a[1]) || 0 }));
          syncHidden();
        });
      } else if (b.type === 'table') {
        const hdr = (p.headers || []).join(' | ');
        const rws = (p.rows || []).map(r => r.join(' | ')).join('\n');
        body.innerHTML = `<label>Table Caption<input data-k="caption" value="${esc(p.caption)}"></label>
          <label>Headers (separated by <code>|</code>)<input class="blk-th" value="${esc(hdr)}"></label>
          <label>Rows (one row per line, cells separated by <code>|</code>)<textarea rows="4" class="blk-tr">${esc(rws)}</textarea></label>`;
        body.querySelector('.blk-th').addEventListener('input', e => { p.headers = e.target.value.split('|').map(x => x.trim()); syncHidden(); });
        body.querySelector('.blk-tr').addEventListener('input', e => { p.rows = e.target.value.split('\n').filter(l => l.trim()).map(l => l.split('|').map(x => x.trim())); syncHidden(); });
      }

      body.querySelectorAll('[data-k]').forEach(el => {
        const handler = () => {
          const k = el.getAttribute('data-k');
          p[k] = el.type === 'checkbox' ? el.checked : el.value;
          syncHidden();
        };
        el.addEventListener('input', handler);
        if (el.type === 'checkbox') el.addEventListener('change', handler);
      });

      head.querySelectorAll('[data-b-act]').forEach(btn => {
        btn.addEventListener('click', () => {
          const act = btn.getAttribute('data-b-act');
          if (act === 'del') blocks.splice(idx, 1);
          else if (act === 'up' && idx > 0) [blocks[idx-1], blocks[idx]] = [blocks[idx], blocks[idx-1]];
          else if (act === 'down' && idx < blocks.length - 1) [blocks[idx+1], blocks[idx]] = [blocks[idx], blocks[idx+1]];
          renderBlocks();
        });
      });

      card.appendChild(body);
      bList.appendChild(card);
    });
    syncHidden();
  }

  document.querySelectorAll('.add-block-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const t = btn.getAttribute('data-type');
      blocks.push({ id: 'blk_' + Date.now() + '_' + blocks.length, type: t, payload: defaultPayload(t) });
      renderBlocks();
    });
  });

  function updateSerp() {
    const title = document.getElementById('cs_seo_title').value || document.getElementById('cs_title').value || 'Case Study Title';
    const slug = document.getElementById('cs_slug').value || 'your-case-study';
    const desc = document.getElementById('cs_meta_desc').value || document.getElementById('cs_summary').value || 'Add a summary or meta description.';
    document.getElementById('cs_st').textContent = title;
    document.getElementById('cs_su').textContent = 'averpeak.com/case-studies/' + slug;
    document.getElementById('cs_sd').textContent = desc;
  }
  ['cs_title', 'cs_slug', 'cs_seo_title', 'cs_meta_desc', 'cs_summary'].forEach(id => {
    document.getElementById(id).addEventListener('input', updateSerp);
  });

  renderMetrics();
  renderBlocks();
  updateSerp();
})();
</script>
JS;
}
