<?php
// Editable site pages and contact messages.
const RESERVED_SLUGS = ['admin', 'blog', 'case-studies', 'assets', 'sitemap', 'index'];
function seed_pages(PDO $db) {
    $id = config() ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY';
    $cs = config() ? ' DEFAULT CHARSET=utf8mb4' : '';
    $db->exec("CREATE TABLE IF NOT EXISTS pages (id $id, slug VARCHAR(191) UNIQUE, title VARCHAR(255), intro TEXT, body MEDIUMTEXT, seo_title VARCHAR(255), meta_description TEXT, status VARCHAR(20), in_menu INT, in_footer INT, sort_order INT, updated_at VARCHAR(16))$cs");
    $db->exec("CREATE TABLE IF NOT EXISTS messages (id $id, name VARCHAR(120), email VARCHAR(190), subject VARCHAR(190), message TEXT, ip VARCHAR(64), created_at VARCHAR(19))$cs");
    if ((int)$db->query('SELECT COUNT(*) FROM pages')->fetchColumn()) return;
    $todo = function (...$heads) { return implode('', array_map(function ($h) { return "<h2>$h</h2><p>[Add your text here]</p>"; }, $heads)); };
    $privacy = '<h2>What we collect</h2><p>If you use the contact form, we store your name, email address, subject and message, with a scrambled form of your IP address to limit spam. We use these only to reply to you.</p><h2>Cookies and third parties</h2><p>Visitors get no advertising or analytics cookies. The private admin area uses one essential cookie. Fonts load from Google Fonts, and the hosting provider may keep standard server logs.</p><h2>Your choices</h2><p>Contact us to see or delete the information you sent. [Add your contact email and how long you keep messages]</p>';
    $rows = [
        ['about', 'About', 'Who we are and how we work.', $todo('Our story', 'How we work together'), 1, 1],
        ['services', 'Services', 'SEO, AEO, GEO and Meta Ads.', $todo('SEO', 'AEO', 'GEO', 'Meta Ads', 'How to start'), 1, 1],
        ['contact', 'Contact', 'Tell us about your project.', '', 1, 1],
        ['privacy-policy', 'Privacy Policy', 'How this website handles information.', $privacy, 0, 1],
        ['terms', 'Terms and Disclaimer', '', $todo('Using this website', 'Results disclaimer'), 0, 1],
        ['editorial-policy', 'Editorial Policy', '', $todo('How we write', 'Fact checking', 'Updates and corrections'), 0, 1],
        ['faq', 'FAQ', 'Common questions.', $todo('First question', 'Second question'), 0, 1],
        ['testimonials', 'Testimonials', '', $todo('Client name'), 0, 0],
    ];
    $s = $db->prepare("INSERT INTO pages (slug, title, intro, body, in_menu, in_footer, sort_order, status, seo_title, meta_description) VALUES (?,?,?,?,?,?,?,'draft','','')");
    foreach ($rows as $i => $r) $s->execute(array_merge($r, [$i + 1]));
}
function nav_pages($flag) {
    $flag = $flag === 'in_menu' ? 'in_menu' : 'in_footer';
    return q("SELECT slug, title FROM pages WHERE status='published' AND $flag=1 ORDER BY sort_order, id")->fetchAll();
}
function privacy_url() { return q("SELECT 1 FROM pages WHERE slug='privacy-policy' AND status='published'")->fetch() ? '/privacy-policy' : '/#privacy'; }
