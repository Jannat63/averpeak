<?php
require __DIR__ . '/blog/lib.php';
$slug = (string)($_GET['slug'] ?? '');
$p = q("SELECT * FROM pages WHERE slug=? AND status='published'", [$slug])->fetch();
if (!$p) { http_response_code(404); readfile(__DIR__ . '/404.html'); exit; }
$note = ''; $sent = isset($_GET['sent']); $in = ['name' => '', 'email' => '', 'subject' => '', 'message' => '', 'website' => ''];
if ($slug === 'contact') {
    if (!cfg('form_secret')) q('REPLACE INTO settings VALUES (?,?)', ['form_secret', bin2hex(random_bytes(16))]);
    $sign = function ($t) { return hash_hmac('sha256', (string)$t, cfg('form_secret')); };
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        foreach ($in as $k => $v) $in[$k] = is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
        $t = (int)($_POST['t'] ?? 0); $ip = hash('sha256', cfg('form_secret') . ($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($in['website'] !== '') { header('Location: /contact?sent=1'); exit; } // spam trap
        if (!hash_equals($sign($t), (string)($_POST['sig'] ?? '')) || time() - $t < 3 || time() - $t > 86400) $note = 'Please wait a few seconds and send again.';
        elseif (!$in['name'] || !filter_var($in['email'], FILTER_VALIDATE_EMAIL) || !$in['message']) $note = 'Add your name, a valid email and a message.';
        elseif (strlen($in['name']) > 120 || strlen($in['subject']) > 180 || strlen($in['message']) > 5000) $note = 'That text is too long.';
        elseif ((int)q('SELECT COUNT(*) FROM messages WHERE ip=? AND created_at>?', [$ip, date('Y-m-d H:i:s', time() - 3600)])->fetchColumn() >= 3) $note = 'Too many messages. Try again in an hour.';
        else {
            q('INSERT INTO messages (name, email, subject, message, ip, created_at) VALUES (?,?,?,?,?,?)', [$in['name'], $in['email'], $in['subject'], $in['message'], $ip, date('Y-m-d H:i:s')]);
            if ($to = cfg('contact_email')) @mail($to, 'New website message', "From: {$in['name']} <{$in['email']}>\nSubject: {$in['subject']}\n\n{$in['message']}", "From: no-reply@averpeak.com\r\nReply-To: {$in['email']}\r\nContent-Type: text/plain; charset=UTF-8");
            header('Location: /contact?sent=1'); exit;
        }
    }
}
$url = SITE . '/' . $slug;
$type = ['about' => 'AboutPage', 'contact' => 'ContactPage'][$slug] ?? 'WebPage';
$desc = $p['meta_description'] ?: ($p['intro'] ?: substr(trim(strip_tags((string)$p['body'])), 0, 155));
$ld = ['@context' => 'https://schema.org', '@type' => $type, 'name' => $p['title'], 'url' => $url, 'description' => $desc];
page_top($p['seo_title'] ?: $p['title'] . ' | Averpeak', $desc, $url, '<script type="application/ld+json">' . json_encode($ld, JSON_HEX_TAG | JSON_HEX_AMP) . '</script>');
echo '<div class="wrap page"><header class="head"><h1>' . h($p['title']) . '</h1>' . ($p['intro'] ? '<p class="deck">' . h($p['intro']) . '</p>' : '') . '</header><div class="post">' . render($p['body']) . '</div>';
if ($slug === 'about') {
    echo '<div class="specialists-grid">';
    foreach ([author('ahsan'), author('siam')] as $a) echo '<article class="person-card">' . ($a['photo'] ? img($a['photo'], $a['name'], 'class="person-avatar"') : '') . '<div><h3><a href="' . h($a['page']) . '">' . h($a['name']) . '</a></h3><p class="expertise">' . h($a['job']) . '</p><p>' . h($a['bio']) . '</p></div></article>';
    echo '</div>';
}
if ($slug === 'contact') {
    echo '<div class="contact"><div>';
    if ($sent) echo '<p class="notice" role="status">Thank you. Your message has been received.</p>';
    else {
        $t = time(); if ($note) echo '<p class="notice" role="alert">' . h($note) . '</p>';
        echo '<form method="post" action="/contact"><input type="hidden" name="t" value="' . $t . '"><input type="hidden" name="sig" value="' . $sign($t) . '"><label class="trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>';
        foreach (['name' => ['Name', 'text', 'required'], 'email' => ['Email', 'email', 'required'], 'subject' => ['Subject', 'text', '']] as $k => $f) echo "<label>$f[0]<input type=\"$f[1]\" name=\"$k\" value=\"" . h($in[$k]) . "\" $f[2]></label>";
        echo '<label>Message<textarea name="message" rows="6" maxlength="5000" required>' . h($in['message']) . '</textarea></label><button class="btn btn-primary">Send message</button><p><small>See our <a href="' . privacy_url() . '">privacy information</a>.</small></p></form>';
    }
    echo '</div><aside>';
    if ($e = cfg('contact_email')) echo '<h2>Email</h2><p><a href="mailto:' . h($e) . '">' . h($e) . '</a></p>';
    foreach (['contact_phone' => 'Phone', 'contact_location' => 'Location'] as $k => $l) if (cfg($k)) echo "<h2>$l</h2><p>" . h(cfg($k)) . '</p>';
    echo '</aside></div>';
}
echo '</div>';
page_end();
