<?php
/**
 * Averpeak AI Chat Assistant API (/api/chat)
 * - Powers the floating Averpeak AI assistant using Gemini v1 Interactions API (gemini-4-hydrogen)
 *   with an automatic built-in FAQ fallback.
 * - Saves every conversation session and message into chat_sessions / chat_messages for Admin > Conversations.
 * - Optionally forwards lead alerts to Telegram if TELEGRAM_BOT_TOKEN & TELEGRAM_CHAT_ID are set.
 */
define('MAINTENANCE_JSON_RESPONSE', true);
require __DIR__ . '/../blog/lib.php';
require __DIR__ . '/../blog/gemini.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Robots-Tag: noindex, nofollow');

function chat_json(int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function chat_clip(string $s, int $max): string {
    $s = trim((string)preg_replace('~[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+~', '', $s));
    return function_exists('mb_substr') ? mb_substr($s, 0, $max) : substr($s, 0, $max);
}

function chat_origin_ok(): bool {
    $src = (string)($_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '');
    if ($src === '') return false;
    $host = strtolower((string)(parse_url($src, PHP_URL_HOST) ?? ''));
    if ($host === '') return false;
    $own = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $ownHost = strtolower((string)(parse_url('https://' . $own, PHP_URL_HOST) ?? $own));
    $siteHost = strtolower((string)(parse_url(SITE, PHP_URL_HOST) ?? 'averpeak.com'));
    return $host === $ownHost
        || $host === $siteHost
        || $host === 'www.' . $siteHost
        || $host === 'localhost'
        || $host === '127.0.0.1';
}

function chat_faq_fallback(string $question): string {
    $q = strtolower($question);
    $isBn = (bool)preg_match('~[\x{0980}-\x{09FF}]~u', $question);

    $rules = [
        [['price', 'pricing', 'cost', 'how much', 'package', 'rate', 'fee', 'budget', 'দাম', 'খরচ', 'মূল্য', 'প্যাকেজ'],
         'Averpeak SEO, AEO, and GEO packages start from $299 (Starter), $599 (Growth), and $999 (Authority) over 3 or 6 months. Meta Ads management starts from $299 + ad spend, and one-time Technical SEO audits start from $299. Share your website URL or email and we will scope the best fit.',
         'Averpeak-এর SEO, AEO ও GEO প্যাকেজ শুরু $299 (Starter), $599 (Growth) এবং $999 (Authority) থেকে। Meta Ads ম্যানেজমেন্ট শুরু $299 + অ্যাড খরচ, আর Technical SEO অডিট $299 থেকে। আপনার ওয়েবসাইট বা ইমেইল দিলে আমরা সঠিক প্রস্তাব পাঠাবো।'],
        [['aeo', 'geo', 'ai overview', 'chatgpt', 'perplexity', 'gemini', 'snippet'],
         'AEO (Answer Engine Optimization) structures content and schema for Google Featured Snippets and People Also Ask. GEO (Generative Engine Optimization) strengthens entity clarity and citable proof so ChatGPT, Gemini, Perplexity, and AI Overviews cite your brand.',
         'AEO আপনার কনটেন্টকে Google Featured Snippets ও সরাসরি উত্তরের জন্য তৈরি করে, আর GEO ChatGPT, Gemini, Perplexity ও AI Overviews-এ ব্র্যান্ড সাইটেশন বাড়াতে কাজ করে।'],
        [['meta', 'facebook', 'instagram', 'ads', 'roas', 'capi', 'pixel'],
         'Ahsan Jannat leads Meta Ads & Attribution at Averpeak — covering Cold/Warm/Hot funnels, Pixel + Conversions API deduplication, and ROAS optimization (e.g. 4.2x ROAS in our fashion e-commerce case study). Packages start from $299 + ad spend.',
         'Averpeak-এ Ahsan Jannat Meta Ads ও Conversions API পরিচালনা করেন। আমাদের ফ্যাশন ই-কমার্স কেস স্টাডিতে 4.2x ROAS পাওয়া গেছে।'],
        [['local', 'map pack', 'gbp', 'google business', 'maps'],
         'Local SEO focuses on Google Business Profile optimization, NAP citations, LocalBusiness schema, and review signals to rank in the Google Map Pack — led across our dental, clinic, and automotive case studies.',
         'Local SEO-তে Google Business Profile, NAP সাইটেশন ও LocalBusiness স্কিমা দিয়ে Google Map Pack-এ র‍্যাঙ্কিং বাড়ানো হয়।'],
        [['technical', 'crawl', 'speed', 'core web vitals', 'schema', 'security'],
         'Technical & Security-Aware SEO covers Screaming Frog crawl audits, Core Web Vitals, JSON-LD schema, indexing fixes, HTTPS/CSP headers, and malware hygiene. One-time audits start from $299.',
         'Technical ও Security-Aware SEO-তে ক্রল অডিট, Core Web Vitals, JSON-LD স্কিমা, ইনডেক্সিং ও সাইট সিকিউরিটি ঠিক করা হয়।'],
        [['contact', 'email', 'whatsapp', 'phone', 'call', 'book', 'consult', 'audit', 'যোগাযোগ', 'ফোন', 'ইমেইল'],
         'You can reach the Averpeak desk at hello@averpeak.com, message Ahsan (+880 1643-644550) or Siam (+880 1701-336464), or use the Contact page at /contact. Leave your email or WhatsApp here and we will follow up within 24 hours.',
         'আপনি hello@averpeak.com ইমেইলে বা /contact পেজে যোগাযোগ করতে পারেন, অথবা আপনার ইমেইল/হোয়াটসঅ্যাপ এখানে দিলে আমরা ২৪ ঘণ্টার মধ্যে যোগাযোগ করবো।'],
        [['ahsan', 'siam', 'team', 'who', 'specialist', 'about'],
         'Averpeak is led by Ahsan Jannat (Technical SEO, AEO, GEO, Security-Aware SEO & Meta Ads) and Siam Samin (Organic SEO, AEO, GEO & Local SEO). We work remotely with clients in Bangladesh, Australia, the UK, North America, and the Middle East.',
         'Averpeak পরিচালনা করেন Ahsan Jannat (Technical SEO, AEO, GEO, Meta Ads) এবং Siam Samin (SEO, AEO, GEO, Local SEO)।'],
    ];

    foreach ($rules as [$keys, $en, $bn]) {
        foreach ($keys as $k) {
            if (strpos($q, $k) !== false) return ($isBn && $bn) ? $bn : $en;
        }
    }

    return $isBn
        ? 'ধন্যবাদ! আপনার প্রশ্নটি আমরা নোট করেছি। Averpeak টিম (Ahsan বা Siam) SEO, AEO, GEO বা Meta Ads নিয়ে সরাসরি পরামর্শ দিতে পারবে — আপনার ইমেইল বা হোয়াটসঅ্যাপ নম্বর শেয়ার করুন, অথবা /contact পেজ থেকে মেসেজ পাঠান।'
        : 'Thanks for asking! Averpeak specializes in SEO, AEO, GEO, Local SEO, Technical SEO, and Meta Ads (packages from $299). Share your website URL and email or WhatsApp here and Ahsan or Siam will follow up with specific recommendations.';
}

function chat_system_prompt(array $lead, string $page): string {
    $ctx = "VISITOR CONTEXT\n"
        . "- Name: " . ($lead['name'] ?: 'Unknown') . "\n"
        . "- Service Interest: " . ($lead['need'] ?: 'Unknown') . "\n"
        . "- Website: " . ($lead['site'] ?: 'Not shared yet') . "\n"
        . "- Contact: " . ($lead['contact'] ?: 'Not shared yet') . "\n"
        . "- Current Page: " . ($page ?: SITE . '/') . "\n";

    return "You are Averpeak AI, the helpful website growth assistant for Averpeak Digital Growth Consultancy (led by Ahsan Jannat and Siam Samin).\n"
        . "Speak clearly, warmly, and concisely on behalf of Averpeak. You are an AI assistant, not Ahsan or Siam personally.\n\n"
        . "CONSULTANCY FACTS (ONLY USE THESE FACTS)\n"
        . "- Specialists: Ahsan Jannat (Technical SEO, AEO, GEO, Security-Aware SEO, Meta Ads) and Siam Samin (Organic SEO, AEO, GEO, Local SEO).\n"
        . "- Core Services: SEO, Answer Engine Optimization (AEO), Generative Engine Optimization (GEO), Local SEO & GBP, Technical & Security-Aware SEO, Meta Ads & Conversions API.\n"
        . "- Starting Pricing (USD, 3 or 6-month scopes, negotiable after free consultation): Starter $299, Growth $599, Authority $999. Meta Ads management starts from $299 + ad spend. One-time Technical SEO audit starts from $299.\n"
        . "- Verified Case Studies: Furniture e-commerce (76% page-1 keywords), Migration & Education Sydney/Parramatta (5.08K clicks, 205K impressions, 94% site health), Fashion e-commerce Meta Ads (4.2x ROAS), AEO Featured Snippets (8 snippets), Local Map Pack #1.\n"
        . "- Contact: hello@averpeak.com | /contact | Ahsan (+880 1643-644550) | Siam (+880 1701-336464). Works globally (Bangladesh, Australia, UK, US, Middle East).\n"
        . "- Rules: Never guarantee rankings or ROAS. Reply in the visitor's language (English or Bangla). Keep replies under 110 words, plain text without markdown. If they ask for a quote or audit, invite them to share their email or WhatsApp right in the chat.\n\n"
        . $ctx;
}

function chat_upsert_session(string $sessionKey, array $lead, string $pageUrl, string $ipHash, int $turns, string $status): int {
    $now = date('Y-m-d H:i:s');
    $row = q('SELECT id, visitor_name, need, website, contact, status FROM chat_sessions WHERE session_key=?', [$sessionKey])->fetch();
    if ($row) {
        $name = $lead['name'] !== '' ? $lead['name'] : (string)$row['visitor_name'];
        $need = $lead['need'] !== '' ? $lead['need'] : (string)$row['need'];
        $site = $lead['site'] !== '' ? $lead['site'] : (string)$row['website'];
        $contact = $lead['contact'] !== '' ? $lead['contact'] : (string)$row['contact'];
        $newStatus = ($contact !== '' || $row['status'] === 'lead') ? 'lead' : ($status === 'closed' ? 'closed' : $row['status']);
        q('UPDATE chat_sessions SET visitor_name=?, need=?, website=?, contact=?, page_url=?, turns=?, status=?, updated_at=? WHERE id=?', [
            $name, $need, $site, $contact, $pageUrl ?: '/', max($turns, 0), $newStatus, $now, (int)$row['id'],
        ]);
        return (int)$row['id'];
    }
    $st = $lead['contact'] !== '' ? 'lead' : ($status === 'closed' ? 'closed' : 'active');
    q('INSERT INTO chat_sessions (session_key, visitor_name, need, website, contact, page_url, ip_hash, turns, status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)', [
        $sessionKey, $lead['name'], $lead['need'], $lead['site'], $lead['contact'], $pageUrl ?: '/', $ipHash, max($turns, 0), $st, $now, $now,
    ]);
    return (int)db()->lastInsertId();
}

function chat_sync_transcript(int $sessionId, array $items): void {
    if (!$sessionId || !$items) return;
    $existing = q('SELECT role, message FROM chat_messages WHERE session_id=? ORDER BY id ASC', [$sessionId])->fetchAll();
    $seen = [];
    foreach ($existing as $ex) {
        $seen[] = ($ex['role'] ?? '') . '|' . ($ex['message'] ?? '');
    }
    $now = date('Y-m-d H:i:s');
    foreach (array_slice($items, -50) as $it) {
        $role = ($it['role'] ?? '') === 'visitor' ? 'visitor' : 'bot';
        $text = chat_clip((string)($it['text'] ?? ''), 1500);
        $source = chat_clip((string)($it['source'] ?? 'script'), 24);
        if ($text === '') continue;
        $sig = $role . '|' . $text;
        if (in_array($sig, $seen, true)) continue;
        $seen[] = $sig;
        q('INSERT INTO chat_messages (session_id, role, message, source, created_at) VALUES (?,?,?,?,?)', [
            $sessionId, $role, $text, $source ?: 'script', $now,
        ]);
    }
}

function chat_maybe_telegram(array $lead, string $reason, string $page, array $items): void {
    $bot = trim((string)(getenv('TELEGRAM_BOT_TOKEN') ?: cfg('telegram_bot_token')));
    $cid = trim((string)(getenv('TELEGRAM_CHAT_ID') ?: cfg('telegram_chat_id')));
    if ($bot === '' || $cid === '' || !function_exists('curl_init')) return;
    $lines = [
        'Averpeak AI Chat (' . $reason . ')',
        'Name: ' . ($lead['name'] ?: '-'),
        'Need: ' . ($lead['need'] ?: '-'),
        'Site: ' . ($lead['site'] ?: '-'),
        'Contact: ' . ($lead['contact'] ?: '-'),
        'Page: ' . $page,
    ];
    foreach (array_slice($items, -6) as $it) {
        $lines[] = (($it['role'] ?? '') === 'visitor' ? 'Visitor: ' : 'AI: ') . chat_clip((string)($it['text'] ?? ''), 220);
    }
    $ch = curl_init('https://api.telegram.org/bot' . rawurlencode($bot) . '/sendMessage');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_POSTFIELDS => http_build_query(['chat_id' => $cid, 'text' => implode("\n", $lines)]),
    ]);
    @curl_exec($ch);
    @curl_close($ch);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    chat_json(405, ['ok' => false, 'error' => 'Method not allowed.']);
}
if (!chat_origin_ok()) {
    chat_json(403, ['ok' => false, 'error' => 'Origin not allowed.']);
}
$raw = file_get_contents('php://input');
if (!is_string($raw) || strlen($raw) > 65000) {
    chat_json(400, ['ok' => false, 'error' => 'Payload too large.']);
}
$body = json_decode($raw, true);
if (!is_array($body)) {
    chat_json(400, ['ok' => false, 'error' => 'Invalid JSON body.']);
}

// Initialize DB & tables
db();

$secret = cfg('form_secret') ?: __FILE__;
$ipHash = hash('sha256', $secret . ($_SERVER['REMOTE_ADDR'] ?? ''));
$nowTs = time();
if ((int)q('SELECT COUNT(*) FROM contact_guard WHERE kind=? AND k_hash=? AND created_at>?', ['chat', $ipHash, $nowTs - 600])->fetchColumn() >= 35) {
    chat_json(429, ['ok' => false, 'error' => 'Too many chat requests. Please wait a few minutes.']);
}
contact_guard_hit('chat', $ipHash, false);

$sessionKey = preg_replace('~[^a-zA-Z0-9_-]~', '', (string)($body['session_key'] ?? ''));
if (strlen($sessionKey) < 12 || strlen($sessionKey) > 64) {
    $sessionKey = bin2hex(random_bytes(16));
}

$leadIn = is_array($body['lead'] ?? null) ? $body['lead'] : [];
$lead = [
    'name' => chat_clip((string)($leadIn['name'] ?? ''), 80),
    'need' => chat_clip((string)($leadIn['need'] ?? ''), 120),
    'site' => chat_clip((string)($leadIn['site'] ?? ''), 200),
    'contact' => chat_clip((string)($leadIn['contact'] ?? ''), 160),
];
$page = chat_clip((string)($body['page'] ?? ''), 240);
$turns = (int)($body['turns'] ?? 0);
$action = (string)($body['action'] ?? 'chat');
$transcript = is_array($body['transcript'] ?? null) ? $body['transcript'] : [];

if ($action === 'sync' || $action === 'notify') {
    $reason = chat_clip((string)($body['reason'] ?? 'sync'), 24);
    $sid = chat_upsert_session($sessionKey, $lead, $page, $ipHash, $turns, $reason === 'closed' ? 'closed' : 'active');
    chat_sync_transcript($sid, $transcript);
    if ($reason === 'lead' || $reason === 'closed') {
        chat_maybe_telegram($lead, $reason, $page, $transcript);
    }
    chat_json(200, ['ok' => true, 'session_key' => $sessionKey]);
}

$rawMsgs = is_array($body['messages'] ?? null) ? $body['messages'] : [];
$history = [];
foreach (array_slice($rawMsgs, -20) as $m) {
    if (!is_array($m)) continue;
    $r = ($m['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
    $c = chat_clip((string)($m['content'] ?? ''), 800);
    if ($c !== '') $history[] = ['role' => $r, 'content' => $c];
}
if (!$history) {
    chat_json(400, ['ok' => false, 'error' => 'Message is required.']);
}

$latestUser = '';
for ($i = count($history) - 1; $i >= 0; $i--) {
    if ($history[$i]['role'] === 'user') { $latestUser = $history[$i]['content']; break; }
}

$err = '';
$reply = gemini_chat_reply(chat_system_prompt($lead, $page), $history, $err);
$source = 'gemini';
if ($reply === null || $reply === '') {
    $reply = chat_faq_fallback($latestUser);
    $source = 'faq';
}

$sid = chat_upsert_session($sessionKey, $lead, $page, $ipHash, max($turns, 1), 'active');
$toSave = $transcript ?: [];
$toSave[] = ['role' => 'visitor', 'text' => $latestUser, 'source' => 'visitor'];
$toSave[] = ['role' => 'bot', 'text' => $reply, 'source' => $source];
chat_sync_transcript($sid, $toSave);

chat_json(200, [
    'ok' => true,
    'session_key' => $sessionKey,
    'reply' => $reply,
    'source' => $source,
]);
